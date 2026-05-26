<?php
/**
 * Direct messaging between consumers and subscribed attorneys.
 *
 * Storage:
 *   wp_txla_messages — flat append-only log; each row is a single message.
 *   thread_id is a deterministic hash of (attorney_post_id|sender_user_id).
 *
 * Gates (mirrors Q&A answers + review replies):
 *   - Inbound:  any logged-in user (member or attorney) can start a thread to
 *               an attorney whose subscription is active.
 *   - Outbound: an attorney may only respond when their subscription remains
 *               active. A lapsed subscription returns 402 with a subscribe_url
 *               so the front-end can render a "Resubscribe to reply" prompt.
 *   - The "Send Message" button is conditionally rendered server-side only on
 *               attorney profiles that pass the active-subscription gate.
 */

if (! defined('ABSPATH')) {
	exit;
}

class TXLA_Messaging {

	/**
	 * Stable thread id for a (consumer, attorney) pair. We hash so the id is
	 * URL-safe and short, but never collides for distinct pairs.
	 */
	public static function thread_id(int $consumer_user_id, int $attorney_post_id): string {
		return substr(hash('sha256', 'txla|' . $consumer_user_id . '|' . $attorney_post_id), 0, 32);
	}

	public static function table(): string {
		return TXLA_Utils::table('messages');
	}

	/**
	 * Insert a message row and notify the recipient.
	 */
	public static function insert(array $row): int {
		global $wpdb;

		$defaults = array(
			'thread_id'         => '',
			'attorney_post_id'  => 0,
			'sender_user_id'    => 0,
			'recipient_user_id' => 0,
			'sender_role'       => 'member',
			'subject'           => '',
			'body'              => '',
			'created_at'        => current_time('mysql', true),
			'ip'                => '',
		);
		$row = wp_parse_args($row, $defaults);

		$wpdb->insert(self::table(), $row); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$id = (int) $wpdb->insert_id;

		if ($id) {
			self::send_email_notification($id);
		}

		return $id;
	}

	/**
	 * Mark all messages in a thread that were addressed to $user as read.
	 */
	public static function mark_thread_read(string $thread_id, int $user_id): void {
		global $wpdb;
		$wpdb->query( // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				'UPDATE ' . self::table() . ' SET read_at=%s WHERE thread_id=%s AND recipient_user_id=%d AND read_at IS NULL',
				current_time('mysql', true),
				$thread_id,
				$user_id
			)
		);
	}

	/**
	 * List all threads visible to a user (either as sender or recipient),
	 * with latest message preview and unread count.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public static function list_threads_for_user(int $user_id): array {
		global $wpdb;
		$table = self::table();

		// Distinct thread ids the user has appeared in.
		$thread_ids = $wpdb->get_col( // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"SELECT DISTINCT thread_id FROM $table WHERE sender_user_id=%d OR recipient_user_id=%d ORDER BY id DESC",
				$user_id,
				$user_id
			)
		);

		$threads = array();
		foreach ($thread_ids as $tid) {
			$tid = (string) $tid;

			$last = $wpdb->get_row( // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery
				$wpdb->prepare("SELECT * FROM $table WHERE thread_id=%s ORDER BY id DESC LIMIT 1", $tid)
			);
			if (! $last) {
				continue;
			}

			$unread = (int) $wpdb->get_var( // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery
				$wpdb->prepare("SELECT COUNT(*) FROM $table WHERE thread_id=%s AND recipient_user_id=%d AND read_at IS NULL", $tid, $user_id)
			);

			$threads[] = array(
				'thread_id'         => $tid,
				'attorney_post_id'  => (int) $last->attorney_post_id,
				'attorney_name'     => $last->attorney_post_id ? get_the_title((int) $last->attorney_post_id) : '',
				'attorney_url'      => $last->attorney_post_id ? get_permalink((int) $last->attorney_post_id) : '',
				'attorney_photo'    => $last->attorney_post_id ? TXLA_Utils::attorney_photo_url((int) $last->attorney_post_id) : '',
				'last_subject'      => (string) $last->subject,
				'last_body_excerpt' => wp_trim_words(wp_strip_all_tags((string) $last->body), 25),
				'last_at'           => (string) $last->created_at,
				'unread'            => $unread,
				'last_sender_role'  => (string) $last->sender_role,
			);
		}

		return $threads;
	}

	public static function fetch_thread(string $thread_id, int $user_id): array {
		global $wpdb;
		$table = self::table();
		$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"SELECT * FROM $table WHERE thread_id=%s AND (sender_user_id=%d OR recipient_user_id=%d) ORDER BY id ASC",
				$thread_id,
				$user_id,
				$user_id
			)
		);

		$out = array();
		foreach ((array) $rows as $row) {
			$sender = get_userdata((int) $row->sender_user_id);
			$out[] = array(
				'id'            => (int) $row->id,
				'thread_id'     => (string) $row->thread_id,
				'subject'       => (string) $row->subject,
				'body'          => wpautop(wp_kses_post((string) $row->body)),
				'created_at'    => (string) $row->created_at,
				'sender_role'   => (string) $row->sender_role,
				'sender_name'   => $sender ? $sender->display_name : __('Unknown', 'tx-law-advisor'),
				'sender_email'  => $sender ? $sender->user_email : '',
				'is_mine'       => (int) $row->sender_user_id === $user_id,
				'attorney_post_id' => (int) $row->attorney_post_id,
				'unread'        => empty($row->read_at) && (int) $row->recipient_user_id === $user_id,
			);
		}
		return $out;
	}

	/* ---------------- REST handlers ---------------- */

	public static function rest_list_threads(WP_REST_Request $request) {
		$user_id = get_current_user_id();
		$threads = self::list_threads_for_user($user_id);
		return rest_ensure_response(array('threads' => $threads));
	}

	public static function rest_get_thread(WP_REST_Request $request) {
		$user_id   = get_current_user_id();
		$thread_id = sanitize_text_field((string) $request->get_param('thread'));
		if (! $thread_id) {
			return new WP_Error('txla_msg_thread_required', __('Thread id required.', 'tx-law-advisor'), array('status' => 400));
		}
		$messages = self::fetch_thread($thread_id, $user_id);
		self::mark_thread_read($thread_id, $user_id);
		return rest_ensure_response(array('messages' => $messages));
	}

	public static function rest_send_message(WP_REST_Request $request) {
		if (! TXLA_Utils::messaging_enabled()) {
			return new WP_Error('txla_msg_disabled', __('Messaging is currently disabled.', 'tx-law-advisor'), array('status' => 403));
		}

		$user_id = get_current_user_id();
		if (! $user_id) {
			return new WP_Error('txla_msg_login_required', __('Please sign in to send a message.', 'tx-law-advisor'), array('status' => 401));
		}

		$rest = new TXLA_Rest();
		$throttle = $rest->throttle('messaging', 20, 10 * MINUTE_IN_SECONDS);
		if (is_wp_error($throttle)) {
			return $throttle;
		}

		$attorney_id = (int) $request->get_param('attorney_id');
		$thread_id   = sanitize_text_field((string) $request->get_param('thread_id'));
		$subject     = sanitize_text_field((string) $request->get_param('subject'));
		$body        = wp_kses_post((string) $request->get_param('body'));

		if (! $attorney_id || 'txla_attorney' !== get_post_type($attorney_id)) {
			return new WP_Error('txla_msg_invalid_attorney', __('Invalid attorney.', 'tx-law-advisor'), array('status' => 404));
		}

		if (! $body || strlen(wp_strip_all_tags($body)) < 10) {
			return new WP_Error('txla_msg_body_short', __('Please write a message of at least a few sentences.', 'tx-law-advisor'), array('status' => 400));
		}

		// Engagement gate. If the sender is the attorney themselves answering a
		// prior message, they need an active subscription. If the sender is a
		// member starting a thread, the recipient (attorney) must be subscribed
		// (so the thread is actually answerable).
		$sender_attorney_id = TXLA_Utils::attorney_post_for_user($user_id);
		$is_attorney_responding = ($sender_attorney_id === $attorney_id);

		if ($is_attorney_responding) {
			if (! TXLA_Utils::attorney_has_active_engagement($attorney_id, $user_id)) {
				return new WP_Error(
					'txla_msg_subscription_lapsed',
					__('Your subscription has lapsed. Resubscribe to send replies.', 'tx-law-advisor'),
					array(
						'status'        => 402,
						'subscribe_url' => get_permalink($attorney_id),
					)
				);
			}
		} else {
			// Member-to-attorney: the attorney *profile owner* must be
			// subscribed/featured. We have to check the owner's subscription
			// (not the viewer's), so we use the owner-centric helper.
			if (! TXLA_Utils::attorney_profile_is_engageable($attorney_id)) {
				return new WP_Error(
					'txla_msg_attorney_unavailable',
					__('This attorney is not currently accepting messages.', 'tx-law-advisor'),
					array('status' => 403)
				);
			}
		}

		// Resolve participants. The "consumer" side is whichever party isn't the attorney.
		if ($is_attorney_responding) {
			$recipient_user_id = (int) $request->get_param('recipient_user_id');
			if (! $recipient_user_id) {
				// Replying — derive recipient from existing thread.
				if ($thread_id) {
					global $wpdb;
					$other = (int) $wpdb->get_var( // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery
						$wpdb->prepare("SELECT sender_user_id FROM " . self::table() . " WHERE thread_id=%s AND sender_user_id<>%d ORDER BY id ASC LIMIT 1", $thread_id, $user_id)
					);
					$recipient_user_id = $other;
				}
			}
			if (! $recipient_user_id) {
				return new WP_Error('txla_msg_no_recipient', __('Unable to determine the message recipient.', 'tx-law-advisor'), array('status' => 400));
			}
			$thread_id = $thread_id ?: self::thread_id($recipient_user_id, $attorney_id);
			$sender_role = 'attorney';
		} else {
			// Member starting / continuing a thread to attorney.
			$attorney_owner_id = (int) get_post_meta($attorney_id, 'claimed_by_user_id', true);
			if (! $attorney_owner_id) {
				return new WP_Error('txla_msg_no_owner', __('This attorney profile is not yet claimed and cannot receive messages.', 'tx-law-advisor'), array('status' => 403));
			}
			$recipient_user_id = $attorney_owner_id;
			$thread_id = self::thread_id($user_id, $attorney_id);
			$sender_role = current_user_can('txla_edit_claimed_profile') ? 'attorney' : 'member';
		}

		$id = self::insert(array(
			'thread_id'         => $thread_id,
			'attorney_post_id'  => $attorney_id,
			'sender_user_id'    => $user_id,
			'recipient_user_id' => $recipient_user_id,
			'sender_role'       => $sender_role,
			'subject'           => $subject ?: __('(no subject)', 'tx-law-advisor'),
			'body'              => $body,
			'ip'                => $rest->client_ip(),
		));

		if (! $id) {
			return new WP_Error('txla_msg_save_failed', __('Could not send message. Please try again.', 'tx-law-advisor'), array('status' => 500));
		}

		do_action('txla_message_sent', $id);

		return rest_ensure_response(array(
			'success'   => true,
			'thread_id' => $thread_id,
			'id'        => $id,
			'thread_url' => add_query_arg('thread', $thread_id, TXLA_Utils::messages_url()),
		));
	}

	/* ---------------- email helper ---------------- */

	public static function send_email_notification(int $message_id): void {
		global $wpdb;
		$table = self::table();
		$row = $wpdb->get_row( // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare("SELECT * FROM $table WHERE id=%d", $message_id)
		);
		if (! $row) {
			return;
		}

		$recipient = get_userdata((int) $row->recipient_user_id);
		$sender    = get_userdata((int) $row->sender_user_id);
		if (! $recipient || ! $sender) {
			return;
		}

		$settings = TXLA_Utils::get_settings();
		$subject  = (string) ($settings['messaging_email_subject'] ?? '');
		$body     = (string) ($settings['messaging_email_body'] ?? '');

		$firm_name = (string) get_post_meta((int) $row->attorney_post_id, 'firm_name', true) ?: get_the_title((int) $row->attorney_post_id);
		$thread_url = add_query_arg('thread', (string) $row->thread_id, TXLA_Utils::messages_url());

		$replacements = array(
			'{firm_name}'    => $firm_name,
			'{sender_name}'  => $sender->display_name,
			'{thread_url}'   => $thread_url,
			'{message_body}' => wp_strip_all_tags((string) $row->body),
			'{site_name}'    => get_bloginfo('name'),
		);

		$subject = strtr($subject, $replacements);
		$body    = strtr($body, $replacements);

		wp_mail($recipient->user_email, $subject, $body);
	}

	/**
	 * Count unread messages addressed to a user. Used by the dashboard badge.
	 */
	public static function unread_count(int $user_id): int {
		if (! $user_id) return 0;
		global $wpdb;
		$table = self::table();
		return (int) $wpdb->get_var( // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare("SELECT COUNT(*) FROM $table WHERE recipient_user_id=%d AND read_at IS NULL", $user_id)
		);
	}
}
