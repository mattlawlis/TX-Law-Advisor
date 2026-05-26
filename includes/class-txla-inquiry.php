<?php

if (! defined('ABSPATH')) {
	exit;
}

/**
 * Domain class for client inquiries (lead capture). Wraps the wp_txla_inquiries
 * table so callers don't have to think about wpdb prepared statements or status
 * vocab. Notifications are dispatched via TXLA_Inquiry::notify() and the
 * caller receives an int row id (or 0 on failure).
 */
class TXLA_Inquiry {
	const STATUS_NEW         = 'new';
	const STATUS_IN_PROGRESS = 'in_progress';
	const STATUS_CLOSED      = 'closed';
	const STATUS_SPAM        = 'spam';

	const URGENCY_NORMAL    = 'normal';
	const URGENCY_THIS_WEEK = 'this_week';
	const URGENCY_URGENT    = 'urgent';

	public static function statuses(): array {
		return array(
			self::STATUS_NEW         => __('New', 'tx-law-advisor'),
			self::STATUS_IN_PROGRESS => __('In Progress', 'tx-law-advisor'),
			self::STATUS_CLOSED      => __('Closed', 'tx-law-advisor'),
			self::STATUS_SPAM        => __('Spam', 'tx-law-advisor'),
		);
	}

	public static function urgencies(): array {
		return array(
			self::URGENCY_NORMAL    => __('When it works', 'tx-law-advisor'),
			self::URGENCY_THIS_WEEK => __('Within the week', 'tx-law-advisor'),
			self::URGENCY_URGENT    => __('Urgent — within 24 hours', 'tx-law-advisor'),
		);
	}

	/**
	 * Create a new inquiry row + dispatch notifications. Returns the new row id,
	 * or 0 on failure. Callers are responsible for input sanitization; this method
	 * normalizes again as a defense-in-depth measure.
	 *
	 * @param array{
	 *   attorney_post_id: int,
	 *   claimant_user_id?: int,
	 *   name: string,
	 *   email: string,
	 *   phone?: string,
	 *   location?: string,
	 *   case_type?: string,
	 *   urgency?: string,
	 *   message: string,
	 *   source?: string,
	 *   ip?: string,
	 *   user_agent?: string,
	 * } $args
	 */
	public static function create(array $args): int {
		global $wpdb;

		$attorney_post_id = (int) ($args['attorney_post_id'] ?? 0);
		if ($attorney_post_id <= 0 || 'txla_attorney' !== get_post_type($attorney_post_id)) {
			return 0;
		}

		$now = current_time('mysql', true);

		$row = array(
			'attorney_post_id' => $attorney_post_id,
			'claimant_user_id' => max(0, (int) ($args['claimant_user_id'] ?? 0)),
			'name'             => sanitize_text_field((string) ($args['name'] ?? '')),
			'email'            => sanitize_email((string) ($args['email'] ?? '')),
			'phone'            => sanitize_text_field((string) ($args['phone'] ?? '')),
			'location'         => sanitize_text_field((string) ($args['location'] ?? '')),
			'case_type'        => sanitize_text_field((string) ($args['case_type'] ?? '')),
			'urgency'          => self::sanitize_urgency((string) ($args['urgency'] ?? '')),
			'message'          => wp_kses_post((string) ($args['message'] ?? '')),
			'status'           => self::STATUS_NEW,
			'source'           => sanitize_key((string) ($args['source'] ?? 'profile')),
			'ip'               => sanitize_text_field((string) ($args['ip'] ?? '')),
			'user_agent'       => mb_substr(sanitize_text_field((string) ($args['user_agent'] ?? '')), 0, 255),
			'created_at'       => $now,
			'updated_at'       => $now,
		);

		$inserted = $wpdb->insert(
			TXLA_Utils::table('inquiries'),
			$row,
			array('%d', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s')
		);

		if (! $inserted) {
			return 0;
		}

		$id = (int) $wpdb->insert_id;

		// Mirror to the analytics events stream so dashboards can compute conversion rate.
		TXLA_Utils::log_profile_event($attorney_post_id, 'inquiry');

		// Notifications fail silently (mail server unavailable, etc.) — never block the
		// success response, but log for the operator.
		try {
			self::notify($id);
		} catch (Throwable $e) {
			error_log('[txla] inquiry notify failed for #' . $id . ': ' . $e->getMessage());
		}

		do_action('txla_inquiry_created', $id, $row);

		return $id;
	}

	public static function get(int $id): ?array {
		global $wpdb;

		$row = $wpdb->get_row( // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$wpdb->prepare(
				'SELECT * FROM `' . TXLA_Utils::table('inquiries') . '` WHERE id = %d', // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$id
			),
			ARRAY_A
		);

		return $row ?: null;
	}

	public static function update_status(int $id, string $status): bool {
		global $wpdb;

		$status = sanitize_key($status);
		if (! array_key_exists($status, self::statuses())) {
			return false;
		}

		$updated = $wpdb->update(
			TXLA_Utils::table('inquiries'),
			array('status' => $status, 'updated_at' => current_time('mysql', true)),
			array('id' => $id),
			array('%s', '%s'),
			array('%d')
		);

		if (false !== $updated) {
			do_action('txla_inquiry_status_changed', $id, $status);
		}

		return false !== $updated;
	}

	public static function delete(int $id): bool {
		global $wpdb;
		return (bool) $wpdb->delete(TXLA_Utils::table('inquiries'), array('id' => $id), array('%d'));
	}

	/**
	 * Paginated query — used by both the admin Inquiries page and the
	 * attorney-facing inbox endpoint.
	 *
	 * @return array{rows: array<int, array<string, mixed>>, total: int}
	 */
	public static function query(array $args = array()): array {
		global $wpdb;

		$defaults = array(
			'post_id'  => 0,
			'status'   => '',
			'search'   => '',
			'date_from'=> '',
			'date_to'  => '',
			'limit'    => 25,
			'offset'   => 0,
			'orderby'  => 'created_at',
			'order'    => 'DESC',
		);
		$args = array_merge($defaults, $args);

		$where  = array('1=1');
		$values = array();

		if ($args['post_id']) {
			$where[]  = 'attorney_post_id = %d';
			$values[] = (int) $args['post_id'];
		}
		if ($args['status'] && array_key_exists($args['status'], self::statuses())) {
			$where[]  = 'status = %s';
			$values[] = (string) $args['status'];
		}
		if ($args['search']) {
			$like     = '%' . $wpdb->esc_like((string) $args['search']) . '%';
			$where[]  = '(name LIKE %s OR email LIKE %s OR message LIKE %s)';
			$values[] = $like;
			$values[] = $like;
			$values[] = $like;
		}
		if ($args['date_from']) {
			$where[]  = 'created_at >= %s';
			$values[] = (string) $args['date_from'];
		}
		if ($args['date_to']) {
			$where[]  = 'created_at <= %s';
			$values[] = (string) $args['date_to'];
		}

		$where_sql = implode(' AND ', $where);
		$orderby   = in_array($args['orderby'], array('created_at', 'updated_at', 'status'), true) ? $args['orderby'] : 'created_at';
		$order     = 'ASC' === strtoupper((string) $args['order']) ? 'ASC' : 'DESC';
		$limit     = max(1, min(200, (int) $args['limit']));
		$offset    = max(0, (int) $args['offset']);

		$table = TXLA_Utils::table('inquiries');

		$total = (int) $wpdb->get_var( // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$values
				? $wpdb->prepare("SELECT COUNT(*) FROM `{$table}` WHERE {$where_sql}", $values) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				: "SELECT COUNT(*) FROM `{$table}` WHERE {$where_sql}" // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		);

		$rows_sql = "SELECT * FROM `{$table}` WHERE {$where_sql} ORDER BY {$orderby} {$order} LIMIT %d OFFSET %d";
		$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$wpdb->prepare($rows_sql, array_merge($values, array($limit, $offset))), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			ARRAY_A
		);

		return array(
			'rows'  => is_array($rows) ? $rows : array(),
			'total' => $total,
		);
	}

	/**
	 * Per-status counts for an attorney's inbox card.
	 */
	public static function counts_for_attorney(int $post_id): array {
		global $wpdb;

		$counts = array_fill_keys(array_keys(self::statuses()), 0);
		$counts['total'] = 0;

		$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$wpdb->prepare(
				'SELECT status, COUNT(*) AS total FROM `' . TXLA_Utils::table('inquiries') . '` WHERE attorney_post_id = %d GROUP BY status', // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$post_id
			),
			ARRAY_A
		);

		foreach ((array) $rows as $row) {
			$status = (string) $row['status'];
			$total  = (int) $row['total'];
			$counts['total'] += $total;
			if (isset($counts[$status])) {
				$counts[$status] = $total;
			}
		}

		return $counts;
	}

	/**
	 * Send the attorney-facing notification + a copy to the client. Both bodies
	 * are token-replaced from the operator-editable templates in Settings.
	 */
	public static function notify(int $inquiry_id): void {
		$inquiry = self::get($inquiry_id);
		if (! $inquiry) {
			return;
		}

		$post_id   = (int) $inquiry['attorney_post_id'];
		$firm_name = (string) get_the_title($post_id);
		$settings  = TXLA_Utils::get_settings();

		$tokens = array(
			'firm_name'       => $firm_name,
			'profile_url'     => (string) get_permalink($post_id),
			'account_url'     => TXLA_Utils::account_url(),
			'client_name'     => (string) $inquiry['name'],
			'client_email'    => (string) $inquiry['email'],
			'client_phone'    => (string) $inquiry['phone'] ?: '—',
			'client_location' => (string) $inquiry['location'] ?: '—',
			'case_type'       => (string) $inquiry['case_type'] ?: '—',
			'urgency'         => self::urgencies()[$inquiry['urgency']] ?? '—',
			'message'         => wp_strip_all_tags((string) $inquiry['message']),
		);

		$attorney_email = self::resolve_attorney_email($post_id);
		if ($attorney_email) {
			$subject = TXLA_Utils::replace_email_tokens((string) $settings['inquiry_email_attorney_subject'], $tokens);
			$body    = TXLA_Utils::replace_email_tokens((string) $settings['inquiry_email_attorney_body'], $tokens);

			$headers = array();
			if (filter_var($inquiry['email'], FILTER_VALIDATE_EMAIL)) {
				$headers[] = 'Reply-To: ' . sanitize_text_field((string) $inquiry['name']) . ' <' . $inquiry['email'] . '>';
			}

			wp_mail($attorney_email, wp_strip_all_tags($subject), $body, $headers);
		}

		if (filter_var($inquiry['email'], FILTER_VALIDATE_EMAIL)) {
			$client_subject = TXLA_Utils::replace_email_tokens((string) $settings['inquiry_email_client_subject'], $tokens);
			$client_body    = TXLA_Utils::replace_email_tokens((string) $settings['inquiry_email_client_body'], $tokens);
			wp_mail($inquiry['email'], wp_strip_all_tags($client_subject), $client_body);
		}
	}

	protected static function resolve_attorney_email(int $post_id): string {
		// Prefer the claimed owner's account email (always real + monitored), then fall back
		// to the imported `email_1` column, then the post author.
		$claimed_by = (int) get_post_meta($post_id, 'claimed_by_user_id', true);
		if ($claimed_by) {
			$user = get_userdata($claimed_by);
			if ($user && filter_var($user->user_email, FILTER_VALIDATE_EMAIL)) {
				return (string) $user->user_email;
			}
		}

		foreach (array('email_1', 'email_2', 'email_3') as $key) {
			$candidate = (string) get_post_meta($post_id, $key, true);
			if (filter_var($candidate, FILTER_VALIDATE_EMAIL)) {
				return $candidate;
			}
		}

		$author_id = (int) get_post_field('post_author', $post_id);
		if ($author_id) {
			$author = get_userdata($author_id);
			if ($author && filter_var($author->user_email, FILTER_VALIDATE_EMAIL)) {
				return (string) $author->user_email;
			}
		}

		return '';
	}

	protected static function sanitize_urgency(string $value): string {
		$value = sanitize_key($value);
		return array_key_exists($value, self::urgencies()) ? $value : self::URGENCY_NORMAL;
	}
}
