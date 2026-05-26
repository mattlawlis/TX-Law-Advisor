<?php

if (! defined('ABSPATH')) {
	exit;
}

if (! defined('WP_CLI') || ! WP_CLI) {
	return;
}

/**
 * TX Law Advisor CLI commands.
 *
 * Runs the same importer pipeline as the admin Import screen, but free of browser/PHP-FPM
 * timeouts, with live row-by-row progress and bulk-friendly object cache hygiene.
 */
class TXLA_CLI {

	/**
	 * Preview a CSV import without writing anything.
	 *
	 * ## OPTIONS
	 *
	 * <file>
	 * : Path to the CSV file (Outscraper or TBLS schema). Relative paths resolve from the current shell directory.
	 *
	 * [--allow-non-texas]
	 * : Include rows whose state is not Texas in the preview counts.
	 *
	 * ## EXAMPLES
	 *
	 *     wp txla import-preview ~/Desktop/tbls_attorneys_2026-05-21.csv
	 *     wp txla import-preview ./outscraper.csv --allow-non-texas
	 *
	 * @when after_wp_load
	 */
	public function import_preview($args, $assoc_args): void {
		$file = $this->resolve_file_arg($args[0] ?? '');

		$allow_non_texas = (bool) \WP_CLI\Utils\get_flag_value($assoc_args, 'allow-non-texas', false);

		\WP_CLI::log(sprintf('Previewing %s ...', $file));

		$result = TXLA_Importer::preview_file($file, $allow_non_texas);

		if (empty($result['valid'])) {
			$this->print_validation_error($result);
			\WP_CLI::error('Preview failed (see above).');
		}

		\WP_CLI::log('Detected schema: ' . (string) ($result['schema'] ?? '(unknown)'));
		\WP_CLI::log('');
		$this->print_kv(array(
			'Rows scanned'    => (int) ($result['total_rows'] ?? 0),
			'Would create'    => (int) ($result['create_rows'] ?? 0),
			'Would update'    => (int) ($result['update_rows'] ?? 0),
			'Invalid rows'    => (int) ($result['invalid_rows'] ?? 0),
			'Non-Texas rows'  => (int) ($result['skipped_non_tx'] ?? 0),
		));

		\WP_CLI::success('Preview complete (no changes written).');
	}

	/**
	 * Import attorneys from a CSV (Outscraper schema or TBLS schema, auto-detected).
	 *
	 * ## OPTIONS
	 *
	 * <file>
	 * : Path to the CSV file. Relative paths resolve from the current shell directory.
	 *
	 * [--allow-non-texas]
	 * : Import rows whose state is not Texas. By default only Texas rows are imported.
	 *
	 * [--download-media]
	 * : Queue logo/photo downloads into the Media Library (Outscraper only). Requires WP-Cron.
	 *
	 * [--start-at-row=<n>]
	 * : Skip CSV rows before row N (1-indexed; row 1 is the header). Use to resume after a partial run — e.g. --start-at-row=3128 starts at the 3127th data row.
	 *
	 * [--limit=<n>]
	 * : Only process N rows from where the stream starts. Combine with --start-at-row to import in chunks (recommended on shared hosts that throttle long-running PHP processes).
	 *
	 * [--quiet]
	 * : Suppress per-row output and show only the final summary.
	 *
	 * [--yes]
	 * : Skip the confirmation prompt.
	 *
	 * ## EXAMPLES
	 *
	 *     wp txla import ~/Desktop/tbls_attorneys_2026-05-21.csv --yes
	 *     wp txla import ./outscraper.csv --allow-non-texas --download-media --yes
	 *
	 *     # Resume from where a crashed run left off
	 *     wp txla import ./tbls.csv --start-at-row=3128 --yes
	 *
	 *     # Chunked import: 500 rows at a time
	 *     for s in 2 502 1002 1502 2002; do
	 *       wp txla import ./tbls.csv --start-at-row=$s --limit=500 --yes
	 *       sleep 5
	 *     done
	 *
	 * @when after_wp_load
	 */
	public function import($args, $assoc_args): void {
		$file = $this->resolve_file_arg($args[0] ?? '');

		$allow_non_texas = (bool) \WP_CLI\Utils\get_flag_value($assoc_args, 'allow-non-texas', false);
		$download_media  = (bool) \WP_CLI\Utils\get_flag_value($assoc_args, 'download-media', false);
		$quiet           = (bool) \WP_CLI\Utils\get_flag_value($assoc_args, 'quiet', false);
		$start_at_row    = max(0, (int) \WP_CLI\Utils\get_flag_value($assoc_args, 'start-at-row', 0));
		$limit           = max(0, (int) \WP_CLI\Utils\get_flag_value($assoc_args, 'limit', 0));

		\WP_CLI::confirm(sprintf(
			'About to import "%s" (allow_non_texas=%s, download_media=%s, start_at_row=%d, limit=%s). Continue?',
			$file,
			$allow_non_texas ? 'yes' : 'no',
			$download_media ? 'yes' : 'no',
			$start_at_row,
			$limit > 0 ? (string) $limit : 'unlimited'
		), $assoc_args);

		$total_rows = $this->count_data_rows($file);

		// When a window is specified, scale the progress bar to just the window
		// so the percentage reflects actual progress in this run.
		if ($limit > 0) {
			$progress_total = min($limit, max(0, $total_rows - max(0, $start_at_row - 1)));
		} elseif ($start_at_row > 1) {
			$progress_total = max(0, $total_rows - ($start_at_row - 1));
		} else {
			$progress_total = $total_rows;
		}

		\WP_CLI::log(sprintf(
			'Detected %d data rows total. This run will process up to %d rows%s.',
			$total_rows,
			$progress_total,
			$start_at_row > 1 ? sprintf(' starting at row %d', $start_at_row) : ''
		));

		// Bulk import hygiene: avoid memory bloat from the object cache and
		// term-count recomputation for every row.
		wp_suspend_cache_addition(true);
		wp_defer_term_counting(true);
		wp_defer_comment_counting(true);

		$progress = $progress_total > 0
			? \WP_CLI\Utils\make_progress_bar('Importing attorneys', $progress_total)
			: null;

		$started     = microtime(true);
		$last_log_at = 0.0;
		$rows_done   = 0;

		// Every N rows we drop the WordPress object cache, free the wpdb query
		// log, and force PHP garbage collection. Without this, a 6.7k-row
		// import on cPanel-style hosts climbs into hundreds of MB and MariaDB
		// eventually drops the long-lived connection ("Error establishing a
		// database connection"). 100 strikes a good balance — frequent enough
		// to keep RSS flat, infrequent enough that cache flushes don't dominate
		// the per-row budget.
		$flush_every = 100;

		$flush_caches = static function () use (&$rows_done): void {
			global $wpdb;

			// Drop accumulated query log + the post/meta/term object caches
			// that grow on every row, then collect garbage. Without this, a
			// long-running CLI import can consume hundreds of MB and eventually
			// have its DB connection killed by cPanel/MariaDB.
			if (isset($wpdb->queries) && is_array($wpdb->queries)) {
				$wpdb->queries = array();
			}
			if (method_exists($wpdb, 'flush')) {
				$wpdb->flush();
			}

			wp_cache_flush();

			if (function_exists('gc_collect_cycles')) {
				gc_collect_cycles();
			}

			$rows_done = 0;
		};

		$on_row = function (int $row_number, string $action, array $context) use ($progress, $quiet, &$last_log_at, &$rows_done, $flush_every, $flush_caches): void {
			if ($progress) {
				$progress->tick();
			}

			$rows_done++;
			if ($rows_done >= $flush_every) {
				$flush_caches();
			}

			if ($quiet) {
				return;
			}

			$now = microtime(true);
			$verbose_actions = array('error', 'invalid');
			$is_verbose      = in_array($action, $verbose_actions, true);

			// Throttle non-error logs so we don't spam stdout, but always log errors.
			if (! $is_verbose && ($now - $last_log_at) < 0.5) {
				return;
			}
			$last_log_at = $now;

			$label = strtoupper($action);
			$msg   = sprintf('row %d: %s', $row_number, $label);

			if (! empty($context['name'])) {
				$msg .= ' — ' . (string) $context['name'];
			}
			if (! empty($context['post_id'])) {
				$msg .= ' (#' . (int) $context['post_id'] . ')';
			}
			if (! empty($context['error'])) {
				$msg .= ' :: ' . (string) $context['error'];
			}
			if (! empty($context['reason'])) {
				$msg .= ' :: ' . (string) $context['reason'];
			}

			if ('error' === $action || 'invalid' === $action) {
				\WP_CLI::warning($msg);
			} else {
				\WP_CLI::log($msg);
			}
		};

		$result = TXLA_Importer::import_file($file, $allow_non_texas, $download_media, $on_row, $start_at_row, $limit);

		if ($progress) {
			$progress->finish();
		}

		wp_defer_term_counting(false);
		wp_defer_comment_counting(false);
		wp_suspend_cache_addition(false);

		$elapsed = microtime(true) - $started;

		if (empty($result['valid'])) {
			$this->print_validation_error($result);
			\WP_CLI::error('Import failed (see above).');
		}

		\WP_CLI::log('');
		\WP_CLI::log('Schema:  ' . (string) ($result['schema'] ?? '(unknown)'));
		$this->print_kv(array(
			'Rows processed'    => (int) ($result['processed_rows'] ?? 0),
			'Created'           => (int) ($result['created'] ?? 0),
			'Updated'           => (int) ($result['updated'] ?? 0),
			'Skipped (non-TX)'  => (int) ($result['skipped'] ?? 0),
			'Errors'            => (int) ($result['errors'] ?? 0),
			'Media jobs queued' => (int) ($result['media_queued'] ?? 0),
			'Elapsed'           => $this->format_duration($elapsed),
		));

		if (! empty($result['error_csv'])) {
			\WP_CLI::log('Error CSV: ' . (string) $result['error_csv']);
		}
		if (! empty($result['log_id'])) {
			\WP_CLI::log('Import log id: ' . (int) $result['log_id']);
		}

		if ((int) ($result['errors'] ?? 0) > 0) {
			\WP_CLI::warning('Import finished with row-level errors. See the error CSV for details.');
		} else {
			\WP_CLI::success('Import complete.');
		}
	}

	/**
	 * Stream-counts data rows (lines minus the header). Cheap pre-pass so the
	 * progress bar has a real total — the importer itself still streams.
	 */
	protected function count_data_rows(string $file): int {
		$handle = @fopen($file, 'r');
		if (! $handle) {
			return 0;
		}

		$rows = 0;
		while (false !== fgets($handle)) {
			$rows++;
		}
		fclose($handle);

		return max(0, $rows - 1);
	}

	protected function resolve_file_arg(string $arg): string {
		if ('' === $arg) {
			\WP_CLI::error('Missing required <file> argument.');
		}

		if ('~' === substr($arg, 0, 1) && ($home = getenv('HOME'))) {
			$arg = $home . substr($arg, 1);
		}

		$resolved = realpath($arg);
		if (false === $resolved) {
			\WP_CLI::error(sprintf('CSV file not found: %s', $arg));
		}

		if (! is_readable($resolved)) {
			\WP_CLI::error(sprintf('CSV file is not readable: %s', $resolved));
		}

		return (string) $resolved;
	}

	protected function print_validation_error(array $result): void {
		if (! empty($result['error'])) {
			\WP_CLI::log((string) $result['error']);
		}

		if (! empty($result['validation']['outscraper']['missing'])) {
			\WP_CLI::log('Outscraper schema — missing: ' . implode(', ', (array) $result['validation']['outscraper']['missing']));
		}
		if (! empty($result['validation']['outscraper']['extra'])) {
			\WP_CLI::log('Outscraper schema — unexpected: ' . implode(', ', (array) $result['validation']['outscraper']['extra']));
		}
		if (! empty($result['validation']['tbls']['missing'])) {
			\WP_CLI::log('TBLS schema — missing: ' . implode(', ', (array) $result['validation']['tbls']['missing']));
		}
		if (! empty($result['validation']['missing'])) {
			\WP_CLI::log('Missing headers: ' . implode(', ', (array) $result['validation']['missing']));
		}
	}

	protected function print_kv(array $pairs): void {
		$width = 0;
		foreach (array_keys($pairs) as $label) {
			$width = max($width, strlen((string) $label));
		}
		foreach ($pairs as $label => $value) {
			\WP_CLI::log(sprintf('  %-' . $width . 's : %s', $label, (string) $value));
		}
	}

	protected function format_duration(float $seconds): string {
		if ($seconds < 1) {
			return sprintf('%.2fs', $seconds);
		}
		if ($seconds < 60) {
			return sprintf('%.1fs', $seconds);
		}
		$m = floor($seconds / 60);
		$s = $seconds - ($m * 60);
		return sprintf('%dm %ds', $m, $s);
	}
}

WP_CLI::add_command('txla', 'TXLA_CLI');

// Hyphenated alias — WP-CLI uses underscored method names verbatim when
// registering a class, so `wp txla import-preview` would otherwise fail with
// "is not a registered subcommand". The class registration above already
// exposes `wp txla import_preview` (underscore) and `wp txla import`; this
// extra line adds the natural hyphen form for the preview subcommand too.
WP_CLI::add_command('txla import-preview', array('TXLA_CLI', 'import_preview'));
