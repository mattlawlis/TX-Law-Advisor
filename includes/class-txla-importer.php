<?php

if (! defined('ABSPATH')) {
	exit;
}

class TXLA_Importer {
	public static function schema_headers(): array {
		return array(
			'query',
			'name',
			'name_for_emails',
			'site',
			'subtypes',
			'category',
			'type',
			'phone',
			'phone_1',
			'phone_2',
			'phone_3',
			'full_address',
			'borough',
			'street',
			'city',
			'postal_code',
			'state',
			'us_state',
			'country',
			'country_code',
			'latitude',
			'longitude',
			'h3',
			'plus_code',
			'time_zone',
			'rating',
			'reviews',
			'reviews_link',
			'reviews_per_score_1',
			'reviews_per_score_2',
			'reviews_per_score_3',
			'reviews_per_score_4',
			'reviews_per_score_5',
			'photos_count',
			'photo',
			'street_view',
			'located_in',
			'working_hours',
			'business_status',
			'about',
			'range',
			'posts',
			'logo',
			'description',
			'typical_time_spent',
			'verified',
			'owner_id',
			'owner_title',
			'booking_appointment_link',
			'reservation_links',
			'menu_link',
			'order_links',
			'location_link',
			'location_reviews_link',
			'place_id',
			'google_id',
			'cid',
			'reviews_id',
			'located_google_id',
			'can_claim',
			'owner',
			'place_topics',
			'emails',
			'email_1',
			'email_1_title',
			'email_1_phone',
			'email_2',
			'email_2_title',
			'email_2_phone',
			'email_3',
			'email_3_title',
			'email_3_phone',
			'facebook',
			'instagram',
			'linkedin',
			'twitter',
			'youtube',
			'github',
			'tiktok',
			'pinterest',
			'reddit',
			'snapchat',
			'telegram',
			'whatsapp',
			'website_title',
			'website_generator',
			'website_description',
			'website_keywords',
			'website_has_fb_pixel',
			'website_has_google_tag',
			'website_has_google_analytics',
			'website_has_schema_org',
			'website_mentions_free_consultation',
			'website_mentions_spanish',
			'website_mentions_board_certified',
			'website_mentions_personal_injury',
			'website_mentions_family_law',
			'website_mentions_criminal_defense',
			'website_mentions_business_law',
			'website_mentions_estate_planning',
			'website_has_chat',
			'website_has_booking',
			'primary_image_url',
			'tags',
		);
	}

	public static function validate_headers(array $headers): array {
		$headers = array_map('trim', $headers);
		$schema  = self::schema_headers();

		$missing = array_values(array_diff($schema, $headers));
		$extra   = array_values(array_diff($headers, $schema));

		return array(
			'valid'   => empty($missing) && empty($extra),
			'missing' => $missing,
			'extra'   => $extra,
		);
	}

	/**
	 * TBLS scrape CSV — required columns (extras allowed).
	 *
	 * @return string[]
	 */
	public static function tbls_required_headers(): array {
		return array(
			'mid',
			'bar_id',
			'full_name',
			'certifications',
		);
	}

	/**
	 * @param string[] $headers
	 * @return array{valid:bool,missing:string[]}
	 */
	public static function validate_tbls_headers(array $headers): array {
		$headers = array_map('trim', $headers);
		$need    = self::tbls_required_headers();
		$missing = array_values(array_diff($need, $headers));

		return array(
			'valid'   => empty($missing),
			'missing' => $missing,
		);
	}

	/**
	 * @return array{handle:resource,headers:string[]}|WP_Error
	 */
	protected static function open_csv_handle(string $file_path) {
		if (! file_exists($file_path)) {
			return new WP_Error('txla_missing_file', __('CSV file not found.', 'tx-law-advisor'));
		}

		$handle = fopen($file_path, 'r');
		if (! $handle) {
			return new WP_Error('txla_csv_open_failed', __('Could not open CSV file.', 'tx-law-advisor'));
		}

		$headers = fgetcsv($handle);
		if (! is_array($headers)) {
			fclose($handle);
			return new WP_Error('txla_csv_headers_missing', __('CSV file is missing a header row.', 'tx-law-advisor'));
		}

		$headers = array_map(static function ($header) {
			$header = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header);
			return trim((string) $header);
		}, $headers);

		return array(
			'handle'  => $handle,
			'headers' => $headers,
		);
	}

	/**
	 * @param resource $handle
	 * @param string[] $headers
	 * @param callable $callback Receives ($row, $row_number). May return false
	 *                           to short-circuit the stream (used by --limit).
	 *                           Callbacks that return nothing (void) continue
	 *                           streaming unchanged — preserves the legacy
	 *                           contract for preview_file() / read_csv().
	 */
	protected static function foreach_csv_data_row($handle, array $headers, callable $callback): void {
		$row_number = 1;
		while (($data = fgetcsv($handle)) !== false) {
			$row_number++;

			if (1 === count($data) && '' === trim((string) $data[0])) {
				continue;
			}

			$row = array();
			foreach ($headers as $index => $header) {
				$row[ $header ] = isset($data[ $index ]) ? trim((string) $data[ $index ]) : '';
			}

			$keep_going = $callback($row, $row_number);
			if (false === $keep_going) {
				return;
			}
		}
	}

	public static function preview_file(string $file_path, bool $allow_non_texas = false): array {
		$counts = array(
			'total_rows'     => 0,
			'create_rows'    => 0,
			'update_rows'    => 0,
			'invalid_rows'   => 0,
			'skipped_non_tx' => 0,
			'valid'          => false,
			'schema'         => '',
		);

		$opened = self::open_csv_handle($file_path);
		if (is_wp_error($opened)) {
			$counts['valid'] = false;
			$counts['error'] = $opened->get_error_message();
			return $counts;
		}

		$handle   = $opened['handle'];
		$headers  = $opened['headers'];
		$v_out    = self::validate_headers($headers);
		$v_tbls   = self::validate_tbls_headers($headers);

		if ($v_out['valid']) {
			$counts['schema'] = 'outscraper';
			self::foreach_csv_data_row(
				$handle,
				$headers,
				function (array $row) use (&$counts, $allow_non_texas): void {
					$counts['total_rows']++;

					if (empty($row['place_id']) || empty($row['name'])) {
						$counts['invalid_rows']++;
						return;
					}

					if (! $allow_non_texas && ! self::row_is_texas($row)) {
						$counts['skipped_non_tx']++;
						return;
					}

					if (self::match_existing_post($row)) {
						$counts['update_rows']++;
					} else {
						$counts['create_rows']++;
					}
				}
			);
			fclose($handle);
			$counts['validation'] = $v_out;
			$counts['valid']      = true;
			return $counts;
		}

		if ($v_tbls['valid']) {
			$counts['schema'] = 'tbls';
			self::foreach_csv_data_row(
				$handle,
				$headers,
				function (array $row) use (&$counts, $allow_non_texas): void {
					$counts['total_rows']++;

					if (! self::tbls_row_has_required_identity($row)) {
						$counts['invalid_rows']++;
						return;
					}

					if (! $allow_non_texas && ! self::tbls_row_is_texas($row)) {
						$counts['skipped_non_tx']++;
						return;
					}

					if (self::match_tbls_existing_post($row)) {
						$counts['update_rows']++;
					} else {
						$counts['create_rows']++;
					}
				}
			);
			fclose($handle);
			$counts['validation'] = $v_tbls;
			$counts['valid']      = true;
			return $counts;
		}

		fclose($handle);
		$counts['validation'] = array(
			'outscraper' => $v_out,
			'tbls'       => $v_tbls,
		);
		$counts['valid'] = false;
		$counts['error'] = __('CSV headers do not match the supported Outscraper or TBLS attorney schema.', 'tx-law-advisor');
		return $counts;
	}

	public static function import_file(string $file_path, bool $allow_non_texas = false, bool $download_media = false, ?callable $progress = null, int $start_at_row = 0, int $limit = 0): array {
		$result = array(
			'valid'          => true,
			'created'        => 0,
			'updated'        => 0,
			'skipped'        => 0,
			'errors'         => 0,
			'error_rows'     => array(),
			'media_queued'   => 0,
			'processed_rows' => 0,
			'schema'         => '',
		);

		$opened = self::open_csv_handle($file_path);
		if (is_wp_error($opened)) {
			return array('valid' => false, 'error' => $opened->get_error_message());
		}

		$handle  = $opened['handle'];
		$headers = $opened['headers'];
		$v_out   = self::validate_headers($headers);
		$v_tbls  = self::validate_tbls_headers($headers);

		// Resume / chunk window. Row numbers match what's surfaced to the
		// CLI: the header row is row 1, the first data row is row 2. Both
		// bounds are inclusive; 0 = unbounded. `$processed_in_window` is
		// independent of `$result['processed_rows']` so we can stop the
		// stream after exactly `$limit` rows were actually upserted.
		$window_start         = $start_at_row > 0 ? $start_at_row : 0;
		$window_max           = $limit > 0 ? $limit : PHP_INT_MAX;
		$processed_in_window  = 0;
		$stop_stream          = false;

		$within_window = static function (int $row_number) use ($window_start, &$processed_in_window, $window_max, &$stop_stream): bool {
			if ($window_start > 0 && $row_number < $window_start) {
				return false;
			}
			if ($processed_in_window >= $window_max) {
				$stop_stream = true;
				return false;
			}
			$processed_in_window++;
			return true;
		};

		$emit = static function (?callable $cb, int $row_number, string $action, array $context = array()) {
			if ($cb) {
				$cb($row_number, $action, $context);
			}
		};

		if ($v_out['valid']) {
			$result['schema'] = 'outscraper';
			self::foreach_csv_data_row(
				$handle,
				$headers,
				function (array $row, int $row_number) use (&$result, $allow_non_texas, $download_media, $progress, $emit, $within_window, &$stop_stream): bool {
					if ($stop_stream) {
						return false;
					}
					if (! $within_window($row_number)) {
						return ! $stop_stream;
					}

					$result['processed_rows']++;

					if (empty($row['place_id']) || empty($row['name'])) {
						$result['errors']++;
						$err = 'Missing required place_id or name.';
						$result['error_rows'][] = array('row' => $row_number, 'error' => $err);
						$emit($progress, $row_number, 'invalid', array('error' => $err));
						return true;
					}

					if (! $allow_non_texas && ! self::row_is_texas($row)) {
						$result['skipped']++;
						$emit($progress, $row_number, 'skipped', array('reason' => 'non_texas'));
						return true;
					}

					$post_id = self::upsert_attorney($row);

					if (is_wp_error($post_id)) {
						$result['errors']++;
						$err = $post_id->get_error_message();
						$result['error_rows'][] = array('row' => $row_number, 'error' => $err);
						$emit($progress, $row_number, 'error', array('error' => $err));
						return true;
					}

					$action = ('created' === get_post_meta($post_id, '_txla_last_import_action', true)) ? 'created' : 'updated';
					$result[ $action ]++;

					if ($download_media) {
						$result['media_queued'] += self::queue_remote_media($post_id, $row);
					}

					$emit($progress, $row_number, $action, array('post_id' => (int) $post_id, 'name' => (string) ($row['name'] ?? '')));
					return true;
				}
			);
			fclose($handle);

			$error_csv = self::write_error_csv($result['error_rows']);
			$log_id    = TXLA_Utils::log_import(
				array(
					'type'         => 'attorney-import',
					'result'       => $result,
					'error_csv'    => $error_csv,
					'uploaded_at'  => current_time('mysql', true),
					'schema_count' => count(self::schema_headers()),
				)
			);

			$result['log_id']    = $log_id;
			$result['error_csv'] = $error_csv;

			TXLA_Utils::clear_directory_cache();

			return $result;
		}

		if ($v_tbls['valid']) {
			$result['schema'] = 'tbls';
			self::foreach_csv_data_row(
				$handle,
				$headers,
				function (array $row, int $row_number) use (&$result, $allow_non_texas, $progress, $emit, $within_window, &$stop_stream): bool {
					if ($stop_stream) {
						return false;
					}
					if (! $within_window($row_number)) {
						return ! $stop_stream;
					}

					$result['processed_rows']++;

					if (! self::tbls_row_has_required_identity($row)) {
						$result['errors']++;
						$err = 'Missing TBLS mid, bar_id, or full_name.';
						$result['error_rows'][] = array('row' => $row_number, 'error' => $err);
						$emit($progress, $row_number, 'invalid', array('error' => $err));
						return true;
					}

					if (! $allow_non_texas && ! self::tbls_row_is_texas($row)) {
						$result['skipped']++;
						$emit($progress, $row_number, 'skipped', array('reason' => 'non_texas'));
						return true;
					}

					$post_id = self::upsert_tbls_attorney($row);

					if (is_wp_error($post_id)) {
						$result['errors']++;
						$err = $post_id->get_error_message();
						$result['error_rows'][] = array('row' => $row_number, 'error' => $err);
						$emit($progress, $row_number, 'error', array('error' => $err));
						return true;
					}

					$action = ('created' === get_post_meta($post_id, '_txla_last_import_action', true)) ? 'created' : 'updated';
					$result[ $action ]++;

					$emit($progress, $row_number, $action, array('post_id' => (int) $post_id, 'name' => (string) ($row['full_name'] ?? '')));
					return true;
				}
			);
			fclose($handle);

			$error_csv = self::write_error_csv($result['error_rows']);
			$log_id    = TXLA_Utils::log_import(
				array(
					'type'         => 'tbls-attorney-import',
					'result'       => $result,
					'error_csv'    => $error_csv,
					'uploaded_at'  => current_time('mysql', true),
					'schema_count' => count($headers),
				)
			);

			$result['log_id']    = $log_id;
			$result['error_csv'] = $error_csv;

			TXLA_Utils::clear_directory_cache();

			return $result;
		}

		fclose($handle);

		return array(
			'valid'      => false,
			'validation' => array(
				'outscraper' => $v_out,
				'tbls'       => $v_tbls,
			),
			'error'      => __('CSV headers do not match the supported Outscraper or TBLS attorney schema.', 'tx-law-advisor'),
		);
	}

	/**
	 * Loads an entire CSV into memory. Prefer streaming via import_file() for large datasets.
	 *
	 * @return array{headers:string[],rows:array<int,array<string,string>>,validation?:array}|WP_Error
	 */
	public static function read_csv(string $file_path) {
		$rows = array();

		$opened = self::open_csv_handle($file_path);
		if (is_wp_error($opened)) {
			return $opened;
		}

		$handle  = $opened['handle'];
		$headers = $opened['headers'];
		$v_out   = self::validate_headers($headers);
		$v_tbls  = self::validate_tbls_headers($headers);

		if ($v_out['valid']) {
			self::foreach_csv_data_row(
				$handle,
				$headers,
				static function (array $row) use (&$rows): void {
					$rows[] = $row;
				}
			);
			fclose($handle);

			return array(
				'headers' => $headers,
				'rows'    => $rows,
			);
		}

		if ($v_tbls['valid']) {
			self::foreach_csv_data_row(
				$handle,
				$headers,
				static function (array $row) use (&$rows): void {
					$rows[] = $row;
				}
			);
			fclose($handle);

			return array(
				'headers' => $headers,
				'rows'    => $rows,
			);
		}

		fclose($handle);

		return array(
			'headers'    => $headers,
			'rows'       => array(),
			'validation' => array(
				'outscraper' => $v_out,
				'tbls'       => $v_tbls,
			),
		);
	}

	public static function row_is_texas(array $row): bool {
		$state    = TXLA_Utils::normalize_text((string) ($row['state'] ?? ''));
		$us_state = TXLA_Utils::normalize_text((string) ($row['us_state'] ?? ''));

		return in_array($state, array('texas', 'tx'), true) || 'texas' === $us_state;
	}

	public static function match_existing_post(array $row): int {
		$place_id = sanitize_text_field($row['place_id'] ?? '');

		if ($place_id) {
			$found = self::find_post_by_meta('place_id', $place_id);
			if ($found) {
				return $found;
			}
		}

		$cid = sanitize_text_field($row['cid'] ?? '');
		if ($cid) {
			$found = self::find_post_by_meta('cid', $cid);
			if ($found) {
				return $found;
			}
		}

		$name    = TXLA_Utils::normalize_text((string) ($row['name'] ?? ''));
		$address = TXLA_Utils::normalize_address((string) ($row['full_address'] ?? ''));

		if ($name && $address) {
			$found = self::find_post_by_meta('txla_match_address_name', $name . '|' . $address);
			if ($found) {
				return $found;
			}
		}

		$phone = TXLA_Utils::normalize_phone((string) ($row['phone'] ?? ''));
		if ($name && $phone) {
			$found = self::find_post_by_meta('txla_match_phone_name', $name . '|' . $phone);
			if ($found) {
				return $found;
			}
		}

		return 0;
	}

	public static function tbls_row_has_required_identity(array $row): bool {
		$mid  = trim((string) ($row['mid'] ?? ''));
		$bar  = trim((string) ($row['bar_id'] ?? ''));
		$name = trim((string) ($row['full_name'] ?? ''));

		return '' !== $mid && '' !== $bar && '' !== $name;
	}

	public static function tbls_row_is_texas(array $row): bool {
		$state = TXLA_Utils::normalize_text((string) ($row['state'] ?? ''));

		return in_array($state, array('texas', 'tx'), true);
	}

	public static function sanitize_tbls_display_name(string $full_name): string {
		$full_name = trim($full_name);
		if ('' === $full_name) {
			return '';
		}

		return trim((string) preg_replace('/^(Mrs?\.|Ms\.|Miss\.|Mr\.|Hon\.|Judge|Justice)\s+/iu', '', $full_name));
	}

	public static function sanitize_tbls_phone(string $phone): string {
		$phone = trim($phone);
		if ('' === $phone || preg_match('/^(n\/a|none|null)$/i', $phone)) {
			return '';
		}

		return sanitize_text_field($phone);
	}

	protected static function sanitize_tbls_website(string $url): string {
		$url = trim($url);
		if ('' === $url) {
			return '';
		}

		while (0 === stripos($url, 'http://https://')) {
			$url = substr($url, 7);
		}
		while (0 === stripos($url, 'https://https://')) {
			$url = substr($url, 8);
		}
		while (0 === stripos($url, 'http://http://')) {
			$url = substr($url, 7);
		}

		if (! preg_match('#^https?://#i', $url)) {
			$url = 'https://' . $url;
		}

		return esc_url_raw($url);
	}

	protected static function tbls_lookup_row_for_match(array $tbls_row): array {
		$name         = self::sanitize_tbls_display_name((string) ($tbls_row['full_name'] ?? ''));
		$a1           = trim((string) ($tbls_row['address_1'] ?? ''));
		$a2           = trim((string) ($tbls_row['address_2'] ?? ''));
		$street_parts = array_filter(array( $a1, $a2 ));
		$full_address = implode(', ', $street_parts);
		$phone        = self::sanitize_tbls_phone((string) ($tbls_row['phone'] ?? ''));

		return array(
			'place_id'      => '',
			'cid'           => '',
			'name'          => $name,
			'full_address'  => $full_address,
			'phone'         => $phone,
			'city'          => trim((string) ($tbls_row['city'] ?? '')),
			'state'         => trim((string) ($tbls_row['state'] ?? '')),
			'postal_code'   => trim((string) ($tbls_row['zip'] ?? '')),
			'us_state'      => '',
			'country'       => '',
			'country_code'  => '',
		);
	}

	public static function match_tbls_existing_post(array $tbls_row): int {
		$mid = trim((string) ($tbls_row['mid'] ?? ''));
		if ('' !== $mid) {
			$found = self::find_post_by_meta('tbls_mid', $mid);
			if ($found) {
				return $found;
			}
		}

		$bar_digits = preg_replace('/\D+/', '', (string) ($tbls_row['bar_id'] ?? ''));
		if ('' !== $bar_digits) {
			$found = self::find_post_by_meta('texas_bar_number', $bar_digits);
			if ($found) {
				return $found;
			}
		}

		return self::match_existing_post(self::tbls_lookup_row_for_match($tbls_row));
	}

	protected static function normalize_tbls_cert_key(string $label): string {
		$label = strtolower(trim($label));
		$label = html_entity_decode($label, ENT_QUOTES | ENT_HTML5);
		$label = str_replace('&', ' and ', $label);
		$label = str_replace('-', ' ', $label);
		$label = preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $label);
		$label = preg_replace('/\s+/u', ' ', $label);

		return trim((string) $label);
	}

	/**
	 * Maps scraped TBLS specialty fragments to canonical directory labels (same strings as admin TBLS checkboxes).
	 *
	 * @return array<string,string> normalized_key => canonical label
	 */
	protected static function tbls_cert_label_lookup_map(): array {
		static $map = null;

		if (null !== $map) {
			return $map;
		}

		$map = array();

		foreach (TXLA_Plugin::tbls_specialty_choices() as $label) {
			$map[ self::normalize_tbls_cert_key($label) ] = $label;
		}

		$aliases = array(
			'Labor and Employment Law'      => 'Labor & Employment Law',
			'Oil, Gas and Mineral Law'      => 'Oil, Gas & Mineral Law',
			'Estate Planning and Probate Law' => 'Estate Planning & Probate Law',
			'Consumer and Commercial Law'   => 'Consumer & Commercial Law',
			'Immigration and Nationality Law' => 'Immigration & Nationality Law',
			'Bankruptcy Law - Business'     => 'Business Bankruptcy Law',
			'Bankruptcy Law - Consumer'     => 'Consumer Bankruptcy Law',
			'Real Estate Law - Commercial' => 'Commercial Real Estate Law',
			'Real Estate Law - Residential' => 'Residential Real Estate Law',
			'Workers Compensation Law'      => 'Workers\' Compensation Law',
			'Workers\' Compensation Law'    => 'Workers\' Compensation Law',
		);

		foreach ($aliases as $from => $to) {
			$map[ self::normalize_tbls_cert_key($from) ] = $to;
		}

		return $map;
	}

	protected static function map_tbls_cert_fragment(string $fragment): string {
		$fragment = trim((string) preg_replace('/^\d{4}\s+/u', '', trim($fragment)));
		if ('' === $fragment) {
			return '';
		}

		$lookup = self::tbls_cert_label_lookup_map();
		$key    = self::normalize_tbls_cert_key($fragment);

		if (isset($lookup[ $key ])) {
			return $lookup[ $key ];
		}

		return $fragment;
	}

	/**
	 * @param array<string,string> $tbls_row
	 * @return string[]
	 */
	protected static function parse_tbls_board_certifications_from_row(array $tbls_row): array {
		$labels = array();
		$lookup = self::tbls_cert_label_lookup_map();

		foreach (array( 'certifications', 'specialty_areas' ) as $column) {
			$blob = trim((string) ($tbls_row[ $column ] ?? ''));
			if ('' === $blob) {
				continue;
			}

			foreach (preg_split('/\|+/u', $blob) as $segment) {
				$segment = trim((string) $segment);
				if ('' === $segment) {
					continue;
				}

				$mapped = self::map_tbls_cert_fragment($segment);
				if ('' !== $mapped) {
					$labels[] = $mapped;
				}
			}
		}

		$primary = trim((string) ($tbls_row['primary_specialty'] ?? ''));
		if ('' !== $primary) {
			$stripped_primary = trim((string) preg_replace('/^\d{4}\s+/u', '', $primary));
			$whole_key        = self::normalize_tbls_cert_key($stripped_primary);

			if (isset($lookup[ $whole_key ])) {
				$labels[] = $lookup[ $whole_key ];
			} else {
				foreach (array_map('trim', explode(',', $primary)) as $segment) {
					if ('' === $segment) {
						continue;
					}

					$mapped = self::map_tbls_cert_fragment($segment);
					if ('' !== $mapped) {
						$labels[] = $mapped;
					}
				}
			}
		}

		return array_values(array_unique(array_filter($labels)));
	}

	/**
	 * @param array<string,string> $tbls_row
	 */
	protected static function tbls_row_to_importer_row(array $tbls_row, int $matched_post_id): array {
		$mid          = trim((string) ($tbls_row['mid'] ?? ''));
		$display_name = self::sanitize_tbls_display_name((string) ($tbls_row['full_name'] ?? ''));

		$existing_place = '';
		if ($matched_post_id > 0) {
			$existing_place = (string) get_post_meta($matched_post_id, 'place_id', true);
		}

		$place_id = '' !== $existing_place ? $existing_place : ( 'tbls:' . $mid );

		$a1           = trim((string) ($tbls_row['address_1'] ?? ''));
		$a2           = trim((string) ($tbls_row['address_2'] ?? ''));
		$street_parts = array_filter(array( $a1, $a2 ));
		$full_address = implode(', ', $street_parts);

		return array(
			'place_id'                         => $place_id,
			'name'                             => $display_name,
			'phone'                            => self::sanitize_tbls_phone((string) ($tbls_row['phone'] ?? '')),
			'site'                             => self::sanitize_tbls_website((string) ($tbls_row['website'] ?? '')),
			'full_address'                     => $full_address,
			'street'                           => $a1,
			'city'                             => trim((string) ($tbls_row['city'] ?? '')),
			'state'                            => trim((string) ($tbls_row['state'] ?? '')),
			'postal_code'                      => trim((string) ($tbls_row['zip'] ?? '')),
			'latitude'                         => trim((string) ($tbls_row['latitude'] ?? '')),
			'longitude'                        => trim((string) ($tbls_row['longitude'] ?? '')),
			'query'                            => 'TBLS directory',
			'category'                         => trim((string) ($tbls_row['primary_specialty'] ?? '')),
			'subtypes'                         => trim((string) ($tbls_row['specialty_areas'] ?? '')),
			'website_mentions_board_certified' => '1',
		);
	}

	/**
	 * Map a TBLS `primary_area_id` two-letter code to one of the directory's
	 * `txla_practice_area` term slugs. Codes without a 1:1 directory analogue
	 * fall back to a closest-fit slug (e.g. Workers' Compensation → personal-injury,
	 * Aviation → general-litigation).
	 */
	public static function tbls_area_code_to_practice_area_slug(string $code): string {
		$code = strtoupper(trim($code));

		$map = array(
			'AD' => 'government-law',
			'AP' => 'appellate',
			'AV' => 'general-litigation',
			'BB' => 'bankruptcy-law',
			'CA' => 'appellate',
			'CB' => 'bankruptcy-law',
			'CO' => 'construction-law',
			'CR' => 'criminal-defense',
			'CS' => 'business-law',
			'CT' => 'civil-litigation',
			'CW' => 'family-law',
			'EP' => 'estate-planning',
			'FM' => 'family-law',
			'HE' => 'healthcare-law',
			'IL' => 'insurance-law',
			'IM' => 'immigration-law',
			'JA' => 'government-law',
			'JV' => 'criminal-defense',
			'LB' => 'employment-law',
			'LC' => 'government-law',
			'OG' => 'oil-gas-energy-law',
			'PI' => 'personal-injury',
			'RC' => 'real-estate-law',
			'RF' => 'real-estate-law',
			'RP' => 'real-estate-law',
			'RR' => 'real-estate-law',
			'TX' => 'tax-law',
			'WC' => 'personal-injury',
		);

		return $map[ $code ] ?? '';
	}

	/**
	 * Assign the practice-area term corresponding to a TBLS `primary_area_id`
	 * code, replacing whatever the default importer step set. Respects the
	 * owner-managed lock so a claimed + subscribed firm's manual category
	 * choices are never clobbered.
	 *
	 * @return bool True if a specific term was applied; false on no-op.
	 */
	public static function assign_practice_area_from_tbls_code(int $post_id, string $code): bool {
		$slug = self::tbls_area_code_to_practice_area_slug($code);
		if ('' === $slug) {
			return false;
		}

		if (self::is_owner_managed($post_id)) {
			return false;
		}

		$term = get_term_by('slug', $slug, 'txla_practice_area');
		if (! $term instanceof WP_Term) {
			return false;
		}

		wp_set_post_terms($post_id, array((int) $term->term_id), 'txla_practice_area', false);
		return true;
	}

	/**
	 * @param array<string,string> $tbls_row
	 */
	protected static function apply_tbls_import_meta(int $post_id, array $tbls_row): void {
		$mid = trim((string) ($tbls_row['mid'] ?? ''));
		if ('' !== $mid) {
			update_post_meta($post_id, 'tbls_mid', $mid);
		}

		$bar_digits = preg_replace('/\D+/', '', (string) ($tbls_row['bar_id'] ?? ''));
		if ('' !== $bar_digits) {
			update_post_meta($post_id, 'texas_bar_number', $bar_digits);
		}

		$owner_managed = self::is_owner_managed($post_id);

		// Profile URLs are now first-class owner-editable fields, so we only
		// seed them from TBLS for un-owned listings. Owner-edited values stick.
		if (! $owner_managed) {
			$tbls_url = esc_url_raw(trim((string) ($tbls_row['tbls_profile_url'] ?? '')));
			if ('' !== $tbls_url) {
				update_post_meta($post_id, 'tbls_profile_url', $tbls_url);
			}

			$tx_url = esc_url_raw(trim((string) ($tbls_row['texas_bar_profile_url'] ?? '')));
			if ('' !== $tx_url) {
				update_post_meta($post_id, 'texas_bar_profile_url', $tx_url);
			}
		}

		$contact_id = trim((string) ($tbls_row['contact_id'] ?? ''));
		if ('' !== $contact_id) {
			update_post_meta($post_id, 'texas_bar_contact_id', sanitize_text_field($contact_id));
		}

		if (! $owner_managed) {
			$firm = sanitize_text_field((string) ($tbls_row['firm_name'] ?? ''));
			if ('' !== $firm) {
				update_post_meta($post_id, 'firm_name', $firm);
			}
		}

		// `selected_email` is the cleaned, validated email surfaced by the v2
		// TBLS scrape. Only write when it parses as a real address and the
		// profile isn't owner-managed (mirrors update_meta_from_row()'s
		// protected-key rule). Empty cells are ignored so an empty row never
		// wipes a previously-saved email.
		if (! $owner_managed && isset($tbls_row['selected_email'])) {
			$candidate = sanitize_email(trim((string) $tbls_row['selected_email']));
			if ('' !== $candidate && is_email($candidate)) {
				update_post_meta($post_id, 'email_1', $candidate);
			}
		}

		if (! $owner_managed) {
			$labels = self::parse_tbls_board_certifications_from_row($tbls_row);
			if (! empty($labels)) {
				update_post_meta($post_id, 'board_certifications', $labels);
			}
		}

		update_post_meta($post_id, 'txla_import_raw', wp_json_encode($tbls_row));
	}

	public static function upsert_tbls_attorney(array $tbls_row) {
		$matched = self::match_tbls_existing_post($tbls_row);
		$row     = self::tbls_row_to_importer_row($tbls_row, $matched);

		$post_id = self::upsert_attorney($row, $matched);

		if (is_wp_error($post_id)) {
			return $post_id;
		}

		self::apply_tbls_import_meta($post_id, $tbls_row);

		// Replace the default practice-area assignment (which always falls back
		// to "General Litigation") with the term that matches the attorney's
		// TBLS board-certified primary area. Owner-managed profiles are left
		// alone so admins / claimed owners keep their manual category picks.
		self::assign_practice_area_from_tbls_code(
			$post_id,
			(string) ($tbls_row['primary_area_id'] ?? '')
		);

		return $post_id;
	}

	public static function upsert_attorney(array $row, int $forced_match_post_id = 0) {
		$post_id = $forced_match_post_id > 0 ? $forced_match_post_id : self::match_existing_post($row);
		$slug    = TXLA_Utils::attorney_permalink_slug($row);

		$postarr = array(
			'post_type'   => 'txla_attorney',
			'post_status' => 'publish',
			'post_title'  => sanitize_text_field($row['name']),
			'post_name'   => $slug,
		);

		$action = 'created';

		if ($post_id) {
			$postarr['ID'] = $post_id;
			$action        = 'updated';

			// Don't churn slug/title once an owner is managing the profile — they may have edited them through other tooling.
			if (self::is_owner_managed($post_id)) {
				$existing = get_post($post_id);
				if ($existing) {
					$postarr['post_title'] = $existing->post_title;
					$postarr['post_name']  = $existing->post_name;
				}
			}

			$result = wp_update_post(wp_slash($postarr), true);
		} else {
			$result  = wp_insert_post(wp_slash($postarr), true);
			$post_id = is_wp_error($result) ? 0 : (int) $result;
		}

		if (is_wp_error($result)) {
			return $result;
		}

		$post_id = $post_id ?: (int) $result;

		self::update_meta_from_row($post_id, $row);
		self::assign_default_practice_area($post_id);

		if (! metadata_exists('post', $post_id, 'claim_status')) {
			update_post_meta($post_id, 'claim_status', 'unclaimed');
		}

		if (! metadata_exists('post', $post_id, 'featured_purchase_status')) {
			update_post_meta($post_id, 'featured_purchase_status', 'none');
		}

		update_post_meta($post_id, '_txla_last_import_action', $action);

		return $post_id;
	}

	/**
	 * Meta keys an approved + subscribed attorney owner can manage themselves.
	 * On re-imports we never overwrite these once the profile is owner-managed.
	 */
	public static function owner_managed_meta_keys(): array {
		return array(
			'phone',
			'site',
			'about',
			'description',
			'email_1',
			'email_2',
			'email_3',
			'facebook',
			'instagram',
			'linkedin',
			'twitter',
			'youtube',
			'tiktok',
			'pinterest',
			'whatsapp',
			'booking_appointment_link',
			'texas_bar_profile_url',
			'tbls_profile_url',
		);
	}

	protected static function is_owner_managed(int $post_id): bool {
		$claim = (string) get_post_meta($post_id, 'claim_status', true);
		$sub   = (string) get_post_meta($post_id, 'subscription_status', true);

		return 'approved' === $claim && 'active' === $sub;
	}

	public static function update_meta_from_row(int $post_id, array $row): void {
		$owner_managed = self::is_owner_managed($post_id);
		$protected     = $owner_managed ? self::owner_managed_meta_keys() : array();

		$seed_map = array(
			'query'           => 'seed_query',
			'name'            => 'seed_name',
			'name_for_emails' => 'seed_name_for_emails',
			'site'            => 'seed_site',
			'subtypes'        => 'seed_subtypes',
			'category'        => 'seed_category',
			'type'            => 'seed_type',
			'rating'          => 'seed_rating',
			'reviews'         => 'seed_reviews',
		);

		$passthrough = array(
			'phone',
			'phone_1',
			'phone_2',
			'phone_3',
			'full_address',
			'street',
			'city',
			'postal_code',
			'state',
			'us_state',
			'country',
			'country_code',
			'latitude',
			'longitude',
			'plus_code',
			'time_zone',
			'reviews_link',
			'photos_count',
			'photo',
			'logo',
			'street_view',
			'about',
			'description',
			'business_status',
			'verified',
			'booking_appointment_link',
			'reservation_links',
			'menu_link',
			'order_links',
			'location_link',
			'location_reviews_link',
			'place_id',
			'google_id',
			'cid',
			'reviews_id',
			'located_google_id',
			'email_1',
			'email_2',
			'email_3',
			'email_1_title',
			'email_2_title',
			'email_3_title',
			'email_1_phone',
			'email_2_phone',
			'email_3_phone',
			'facebook',
			'instagram',
			'linkedin',
			'twitter',
			'youtube',
			'github',
			'tiktok',
			'pinterest',
			'reddit',
			'snapchat',
			'telegram',
			'whatsapp',
			'website_title',
			'website_description',
			'website_keywords',
			'website_generator',
			'tags',
		);

		foreach ($seed_map as $source => $target) {
			if (! array_key_exists($source, $row)) {
				continue;
			}
			update_post_meta($post_id, $target, sanitize_text_field((string) $row[$source]));
		}

		// Boolean flag columns get normalized to '1' / '0' so meta_query filters
		// work without per-row PHP loops in the directory pipeline.
		$flag_columns = array(
			'website_mentions_free_consultation',
			'website_mentions_spanish',
			'website_mentions_board_certified',
			'website_mentions_personal_injury',
			'website_mentions_family_law',
			'website_mentions_criminal_defense',
			'website_mentions_business_law',
			'website_mentions_estate_planning',
			'website_has_chat',
			'website_has_booking',
			'website_has_schema_org',
			'website_has_fb_pixel',
			'website_has_google_tag',
			'website_has_google_analytics',
			'verified',
		);
		$flag_set = array_flip($flag_columns);

		foreach ($passthrough as $meta_key) {
			if (in_array($meta_key, $protected, true)) {
				continue;
			}

			// Only write keys the row actually carried. The Outscraper schema
			// validator enforces that every column exists in each row (even if
			// blank), so Outscraper behavior is unchanged. For partial-schema
			// imports (TBLS), absent keys must not wipe existing meta.
			if (! array_key_exists($meta_key, $row)) {
				continue;
			}

			$raw_value = (string) $row[$meta_key];

			if (isset($flag_set[$meta_key])) {
				update_post_meta($post_id, $meta_key, TXLA_Utils::is_truthy($raw_value) ? '1' : '0');
				continue;
			}

			update_post_meta($post_id, $meta_key, wp_kses_post($raw_value));
		}

		// Advisory only: importer-detected board-certified mention is a hint, not a verified
		// TBLS certification. We mirror it so the admin can see the source signal, but
		// directory's "Board Certified" filter and the public badge use the
		// admin-managed `board_certifications` array exclusively.
		if (isset($row['website_mentions_board_certified'])) {
			update_post_meta(
				$post_id,
				'mentions_board_certified',
				TXLA_Utils::is_truthy((string) $row['website_mentions_board_certified']) ? '1' : '0'
			);
		}

		if (! in_array('site', $protected, true)) {
			update_post_meta($post_id, 'site', esc_url_raw((string) ($row['site'] ?? '')));
		}

		update_post_meta($post_id, 'txla_import_raw', wp_json_encode($row));
		update_post_meta($post_id, 'txla_match_address_name', TXLA_Utils::normalize_text((string) ($row['name'] ?? '')) . '|' . TXLA_Utils::normalize_address((string) ($row['full_address'] ?? '')));
		update_post_meta($post_id, 'txla_match_phone_name', TXLA_Utils::normalize_text((string) ($row['name'] ?? '')) . '|' . TXLA_Utils::normalize_phone((string) ($row['phone'] ?? '')));
	}

	public static function assign_default_practice_area(int $post_id): void {
		$term = get_term_by('slug', 'general-litigation', 'txla_practice_area');
		if (! $term) {
			$inserted = wp_insert_term('General Litigation', 'txla_practice_area', array('slug' => 'general-litigation'));
			if (is_wp_error($inserted)) {
				return;
			}
			$term_id = (int) $inserted['term_id'];
		} else {
			$term_id = (int) $term->term_id;
		}

		$claim_status        = (string) get_post_meta($post_id, 'claim_status', true);
		$subscription_status = (string) get_post_meta($post_id, 'subscription_status', true);
		$current_terms       = wp_get_post_terms($post_id, 'txla_practice_area', array('fields' => 'ids'));

		// Preserve upgraded categorization once the profile is approved and subscribed.
		if ('approved' === $claim_status && 'active' === $subscription_status && ! empty($current_terms)) {
			return;
		}

		wp_set_post_terms($post_id, array($term_id), 'txla_practice_area', false);
	}

	public static function queue_remote_media(int $post_id, array $row): int {
		$queued = 0;
		$items  = array(
			'logo'  => $row['logo'] ?? '',
			'photo' => $row['photo'] ?? '',
		);

		foreach ($items as $type => $url) {
			$url = esc_url_raw((string) $url);
			if (! $url) {
				continue;
			}

			wp_schedule_single_event(
				time() + 30,
				'txla_download_remote_media',
				array(
					$post_id,
					$url,
					$type,
				)
			);
			$queued++;
		}

		return $queued;
	}

	public static function download_remote_media(int $post_id, string $url, string $type): void {
		if (! function_exists('media_sideload_image')) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
			require_once ABSPATH . 'wp-admin/includes/media.php';
			require_once ABSPATH . 'wp-admin/includes/image.php';
		}

		$tmp = download_url($url, 20);
		if (is_wp_error($tmp)) {
			return;
		}

		$file = array(
			'name'     => wp_basename(parse_url($url, PHP_URL_PATH) ?: $type . '.jpg'),
			'type'     => mime_content_type($tmp),
			'tmp_name' => $tmp,
			'error'    => 0,
			'size'     => filesize($tmp),
		);

		$attachment_id = media_handle_sideload($file, $post_id, $type . ' import');
		if (is_wp_error($attachment_id)) {
			@unlink($tmp);
			return;
		}

		update_post_meta($post_id, $type . '_attachment_id', (int) $attachment_id);
	}

	public static function write_error_csv(array $errors): string {
		$upload = wp_upload_dir();
		$dir    = trailingslashit($upload['basedir']) . 'txla-imports';
		$url    = trailingslashit($upload['baseurl']) . 'txla-imports';

		if (! file_exists($dir)) {
			wp_mkdir_p($dir);
		}

		$filename = 'txla-import-errors-' . gmdate('Ymd-His') . '.csv';
		$path     = trailingslashit($dir) . $filename;

		$handle = fopen($path, 'w');
		if (! $handle) {
			return '';
		}

		fputcsv($handle, array('row', 'error'));
		foreach ($errors as $error) {
			fputcsv($handle, array($error['row'] ?? '', $error['error'] ?? ''));
		}
		fclose($handle);

		return trailingslashit($url) . $filename;
	}

	/**
	 * Hot-path lookup used by every import row. We bypass WP_Query / WP_Meta_Query
	 * because they pollute the object cache (causing unbounded memory growth over
	 * thousands of rows) and add ~5-10× overhead per call vs. a direct prepared
	 * statement against the `postmeta` + `posts` tables. Returns 0 when no match.
	 */
	protected static function find_post_by_meta(string $meta_key, string $meta_value): int {
		global $wpdb;

		$post_id = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT pm.post_id
				   FROM {$wpdb->postmeta} pm
				   INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
				  WHERE pm.meta_key = %s
				    AND pm.meta_value = %s
				    AND p.post_type = 'txla_attorney'
				    AND p.post_status <> 'trash'
				  LIMIT 1",
				$meta_key,
				$meta_value
			)
		);

		return $post_id;
	}
}
