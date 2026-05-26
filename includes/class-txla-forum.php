<?php
/**
 * Legal Professionals Forum — subscribed-attorneys-only board.
 *
 * Threads live as `txla_forum_thread` CPT posts and replies live as WP comments
 * with `comment_type = txla_forum_reply`. Categories use the
 * `txla_forum_category` taxonomy (admin-managed). Attachments live in a
 * custom table + private uploads directory and are streamed through a gated
 * REST endpoint so file URLs can never leak to non-subscribers.
 *
 * Authorship rules:
 *   - Authors can edit/delete their own posts for 15 minutes after creation.
 *   - Admins (`manage_options` || `delete_others_posts`) can edit/delete any
 *     post at any time.
 *   - Every edit stamps `txla_edited_at` + `txla_edited_by_user_id` so the
 *     "Edited by [name] on [date] at [time]" provenance line is always
 *     accurate.
 *
 * Routes are registered by TXLA_Rest::register_routes() which delegates to
 * the static handlers below so we keep one consistent REST surface.
 */

if (! defined('ABSPATH')) {
	exit;
}

class TXLA_Forum {
	const REPLY_COMMENT_TYPE = 'txla_forum_reply';
	const META_WINDOW        = 'txla_forum_window_expires_at';
	const META_EDITED_AT     = 'txla_edited_at';
	const META_EDITED_BY     = 'txla_edited_by_user_id';
	const META_ATTORNEY_POST = 'txla_forum_attorney_post_id';

	const MAX_ATTACHMENTS_PER_POST = 5;
	const TITLE_MAX_LENGTH         = 180;
	const BODY_MIN_LENGTH          = 5;
	const BODY_MAX_LENGTH          = 20000;

	/* -----------------------------------------------------------------
	 * Cron — daily orphan-attachment sweeper
	 * ----------------------------------------------------------------- */

	public static function cleanup_orphan_attachments(): void {
		global $wpdb;

		$table = TXLA_Utils::table('forum_attachments');
		$cutoff = gmdate('Y-m-d H:i:s', time() - DAY_IN_SECONDS);

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, stored_path FROM {$table} WHERE owner_type = %s AND created_at < %s LIMIT 200",
				'orphan',
				$cutoff
			),
			ARRAY_A
		);

		if (! $rows) {
			return;
		}

		foreach ($rows as $row) {
			$path = (string) ($row['stored_path'] ?? '');
			if ($path && self::path_is_inside_private_dir($path) && file_exists($path)) {
				@unlink($path);
			}
			$wpdb->delete($table, array('id' => (int) $row['id']), array('%d'));
		}
	}

	/* -----------------------------------------------------------------
	 * Hydrators
	 * ----------------------------------------------------------------- */

	public static function format_category(WP_Term $term): array {
		$thread_count = (int) $term->count;
		return array(
			'slug'         => $term->slug,
			'name'         => $term->name,
			'description'  => wp_strip_all_tags((string) $term->description),
			'thread_count' => $thread_count,
		);
	}

	public static function format_thread(int $thread_id, bool $include_body = true): array {
		$post = get_post($thread_id);
		if (! $post instanceof WP_Post || 'txla_forum_thread' !== $post->post_type) {
			return array();
		}

		$created_ts = (int) get_post_time('U', true, $thread_id);
		$category   = self::category_for_thread($thread_id);
		$reply_count = self::reply_count($thread_id);
		$last_activity_ts = self::last_activity_ts($thread_id, $created_ts);

		$author_user_id = (int) $post->post_author;
		$edited_at      = (int) get_post_meta($thread_id, self::META_EDITED_AT, true);
		$edited_by      = (int) get_post_meta($thread_id, self::META_EDITED_BY, true);
		$window_expires = (int) get_post_meta($thread_id, self::META_WINDOW, true);

		$payload = array(
			'id'                => $thread_id,
			'title'             => get_the_title($thread_id),
			'permalink'         => TXLA_Utils::forum_thread_url($thread_id),
			'created_at'        => $created_ts,
			'created_iso'       => get_post_time('c', true, $thread_id),
			'created_human'     => self::relative_time($created_ts),
			'last_activity_iso' => $last_activity_ts ? wp_date('c', $last_activity_ts) : '',
			'last_activity_human' => $last_activity_ts ? self::relative_time($last_activity_ts) : '',
			'reply_count'       => $reply_count,
			'category'          => $category,
			'author'            => self::format_author($author_user_id, (int) get_post_meta($thread_id, self::META_ATTORNEY_POST, true)),
			'edited_at'         => $edited_at,
			'edited_by'         => $edited_by,
			'edited_line'       => TXLA_Utils::format_edited_line($edited_at, $edited_by),
			'window_expires_at' => $window_expires,
			'attachments'       => self::attachments_for('thread', $thread_id),
			'can_edit'          => self::current_user_can_edit_owner($author_user_id, $window_expires),
			'can_delete'        => self::current_user_can_delete_owner($author_user_id, $window_expires),
		);

		if ($include_body) {
			$body_raw = (string) $post->post_content;
			$payload['body_html']  = wpautop(wp_kses_post($body_raw));
			$payload['body_plain'] = wp_strip_all_tags($body_raw);
		} else {
			$payload['excerpt'] = wp_trim_words(wp_strip_all_tags((string) $post->post_content), 32);
		}

		return $payload;
	}

	public static function format_reply(WP_Comment $comment): array {
		$reply_id   = (int) $comment->comment_ID;
		$thread_id  = (int) $comment->comment_post_ID;
		$author_id  = (int) $comment->user_id;
		$attorney_id = (int) get_comment_meta($reply_id, self::META_ATTORNEY_POST, true);
		$edited_at  = (int) get_comment_meta($reply_id, self::META_EDITED_AT, true);
		$edited_by  = (int) get_comment_meta($reply_id, self::META_EDITED_BY, true);
		$window     = (int) get_comment_meta($reply_id, self::META_WINDOW, true);

		$created_ts = (int) strtotime($comment->comment_date_gmt . ' UTC');

		return array(
			'id'                => $reply_id,
			'thread_id'         => $thread_id,
			'body_html'         => wpautop(wp_kses_post($comment->comment_content)),
			'body_plain'        => wp_strip_all_tags($comment->comment_content),
			'created_at'        => $created_ts,
			'created_iso'       => mysql2date('c', $comment->comment_date_gmt, false),
			'created_human'     => self::relative_time($created_ts),
			'author'            => self::format_author($author_id, $attorney_id),
			'edited_at'         => $edited_at,
			'edited_by'         => $edited_by,
			'edited_line'       => TXLA_Utils::format_edited_line($edited_at, $edited_by),
			'window_expires_at' => $window,
			'attachments'       => self::attachments_for('reply', $reply_id),
			'can_edit'          => self::current_user_can_edit_owner($author_id, $window),
			'can_delete'        => self::current_user_can_delete_owner($author_id, $window),
		);
	}

	/**
	 * Author identity surfaced to the forum UI. Includes the linked attorney
	 * CPT's firm name + photo + permalink when available so each post shows
	 * "Jane Doe — Acme Law Firm" with a clickable profile.
	 */
	protected static function format_author(int $user_id, int $attorney_id): array {
		$base = array(
			'user_id'        => $user_id,
			'display_name'   => '',
			'attorney_id'    => $attorney_id,
			'firm_name'      => '',
			'photo_url'      => '',
			'profile_url'    => '',
		);

		if ($user_id) {
			$user = get_userdata($user_id);
			if ($user) {
				$base['display_name'] = $user->display_name ?: $user->user_login;
			}
		}

		if ($attorney_id) {
			$card = TXLA_Utils::attorney_card_data($attorney_id);
			$firm = (string) get_post_meta($attorney_id, 'firm_name', true);
			if ('' === $firm) {
				$firm = (string) ($card['name'] ?? '');
			}
			$base['firm_name']   = $firm;
			$base['photo_url']   = (string) ($card['logo_url'] ?? '');
			$base['profile_url'] = (string) ($card['permalink'] ?? '');
			if ('' === $base['display_name']) {
				$base['display_name'] = (string) ($card['name'] ?? '');
			}
		}

		return $base;
	}

	protected static function relative_time(int $ts): string {
		if ($ts <= 0) {
			return '';
		}
		$now = time();
		if ($ts > $now - 10) {
			return __('just now', 'tx-law-advisor');
		}
		return human_time_diff($ts, $now) . ' ' . __('ago', 'tx-law-advisor');
	}

	protected static function category_for_thread(int $thread_id): ?array {
		$terms = wp_get_post_terms($thread_id, 'txla_forum_category');
		if (! is_array($terms) || empty($terms) || ! ($terms[0] instanceof WP_Term)) {
			return null;
		}
		return self::format_category($terms[0]);
	}

	protected static function reply_count(int $thread_id): int {
		$count = get_comments(array(
			'post_id' => $thread_id,
			'type'    => self::REPLY_COMMENT_TYPE,
			'status'  => 'approve',
			'count'   => true,
		));
		return (int) $count;
	}

	protected static function last_activity_ts(int $thread_id, int $fallback): int {
		$comments = get_comments(array(
			'post_id' => $thread_id,
			'type'    => self::REPLY_COMMENT_TYPE,
			'status'  => 'approve',
			'number'  => 1,
			'orderby' => 'comment_date_gmt',
			'order'   => 'DESC',
		));
		if (is_array($comments) && ! empty($comments) && $comments[0] instanceof WP_Comment) {
			$ts = (int) strtotime($comments[0]->comment_date_gmt . ' UTC');
			if ($ts > 0) {
				return $ts;
			}
		}
		return $fallback;
	}

	/* -----------------------------------------------------------------
	 * Authorization
	 * ----------------------------------------------------------------- */

	protected static function current_user_can_edit_owner(int $owner_user_id, int $window_expires): bool {
		$user_id = get_current_user_id();
		if (! $user_id) {
			return false;
		}
		if (TXLA_Utils::user_can_moderate_forum($user_id)) {
			return true;
		}
		if ($owner_user_id !== $user_id) {
			return false;
		}
		return time() < $window_expires;
	}

	protected static function current_user_can_delete_owner(int $owner_user_id, int $window_expires): bool {
		// Symmetric with edit for v1 — both rights flip on the same gates.
		return self::current_user_can_edit_owner($owner_user_id, $window_expires);
	}

	/* -----------------------------------------------------------------
	 * REST handlers
	 * ----------------------------------------------------------------- */

	public static function rest_categories(WP_REST_Request $request) {
		$gate = self::gate();
		if (is_wp_error($gate)) {
			return $gate;
		}

		$terms = get_terms(array(
			'taxonomy'   => 'txla_forum_category',
			'hide_empty' => false,
			'orderby'    => 'name',
			'order'      => 'ASC',
		));

		$out = array();
		if (is_array($terms)) {
			foreach ($terms as $term) {
				if (! $term instanceof WP_Term) continue;
				$out[] = self::format_category($term);
			}
		}

		return rest_ensure_response(array('items' => $out));
	}

	public static function rest_list_threads(WP_REST_Request $request) {
		$gate = self::gate();
		if (is_wp_error($gate)) {
			return $gate;
		}

		$category = sanitize_title((string) $request->get_param('category'));
		$q        = sanitize_text_field((string) $request->get_param('q'));
		$page     = max(1, (int) $request->get_param('page'));
		$per_page = max(1, min(50, (int) ($request->get_param('per_page') ?: 20)));

		$args = array(
			'post_type'      => 'txla_forum_thread',
			'post_status'    => 'publish',
			'posts_per_page' => $per_page,
			'paged'          => $page,
			'orderby'        => 'date',
			'order'          => 'DESC',
		);

		if ($category) {
			$args['tax_query'] = array(
				array(
					'taxonomy' => 'txla_forum_category',
					'field'    => 'slug',
					'terms'    => $category,
				),
			);
		}

		if ('' !== $q) {
			$args['s'] = $q;
		}

		$query = new WP_Query($args);
		$items = array();
		foreach ($query->posts as $post) {
			$items[] = self::format_thread((int) $post->ID, false);
		}

		return rest_ensure_response(array(
			'items'    => $items,
			'total'    => (int) $query->found_posts,
			'page'     => $page,
			'per_page' => $per_page,
			'pages'    => (int) $query->max_num_pages,
		));
	}

	public static function rest_create_thread(WP_REST_Request $request) {
		$gate = self::gate();
		if (is_wp_error($gate)) {
			return $gate;
		}

		$user_id     = get_current_user_id();
		$attorney_id = TXLA_Utils::attorney_post_for_user($user_id);

		$title = self::sanitize_title_input((string) $request->get_param('title'));
		$body  = self::sanitize_body_input((string) $request->get_param('body'));
		$category_slug = sanitize_title((string) $request->get_param('category'));
		$attachment_ids = self::sanitize_attachment_ids((array) $request->get_param('attachment_ids'));

		$validation = self::validate_title_body($title, $body);
		if (is_wp_error($validation)) {
			return $validation;
		}

		$term = $category_slug ? get_term_by('slug', $category_slug, 'txla_forum_category') : null;
		if (! ($term instanceof WP_Term)) {
			return new WP_Error('txla_forum_category_required', __('Please choose a category for your thread.', 'tx-law-advisor'), array('status' => 400));
		}

		$post_id = wp_insert_post(array(
			'post_type'      => 'txla_forum_thread',
			'post_status'    => 'publish',
			'post_title'     => $title,
			'post_content'   => $body,
			'post_author'    => $user_id,
			'comment_status' => 'open',
			'ping_status'    => 'closed',
		), true);

		if (is_wp_error($post_id)) {
			return $post_id;
		}

		wp_set_post_terms($post_id, array((int) $term->term_id), 'txla_forum_category', false);

		$window_expires = time() + TXLA_Utils::forum_edit_window_seconds();
		update_post_meta($post_id, self::META_WINDOW, $window_expires);
		if ($attorney_id) {
			update_post_meta($post_id, self::META_ATTORNEY_POST, $attorney_id);
		}

		$attach_result = self::attach_uploads_to('thread', (int) $post_id, $attachment_ids, $user_id);
		if (is_wp_error($attach_result)) {
			wp_delete_post((int) $post_id, true);
			return $attach_result;
		}

		do_action('txla_forum_thread_created', (int) $post_id, $user_id);

		return rest_ensure_response(array(
			'success' => true,
			'thread'  => self::format_thread((int) $post_id),
			'message' => __('Thread posted. You have 15 minutes to edit or delete it.', 'tx-law-advisor'),
		));
	}

	public static function rest_get_thread(WP_REST_Request $request) {
		$gate = self::gate();
		if (is_wp_error($gate)) {
			return $gate;
		}

		$thread_id = (int) $request->get_param('id');
		$post = get_post($thread_id);
		if (! $post instanceof WP_Post || 'txla_forum_thread' !== $post->post_type) {
			return new WP_Error('txla_forum_not_found', __('Thread not found.', 'tx-law-advisor'), array('status' => 404));
		}

		$replies_raw = get_comments(array(
			'post_id' => $thread_id,
			'type'    => self::REPLY_COMMENT_TYPE,
			'status'  => 'approve',
			'orderby' => 'comment_date_gmt',
			'order'   => 'ASC',
		));

		$replies = array();
		foreach ((array) $replies_raw as $c) {
			if ($c instanceof WP_Comment) {
				$replies[] = self::format_reply($c);
			}
		}

		return rest_ensure_response(array(
			'thread'  => self::format_thread($thread_id),
			'replies' => $replies,
		));
	}

	public static function rest_update_thread(WP_REST_Request $request) {
		$gate = self::gate();
		if (is_wp_error($gate)) {
			return $gate;
		}

		$thread_id = (int) $request->get_param('id');
		$post = get_post($thread_id);
		if (! $post instanceof WP_Post || 'txla_forum_thread' !== $post->post_type) {
			return new WP_Error('txla_forum_not_found', __('Thread not found.', 'tx-law-advisor'), array('status' => 404));
		}

		$window = (int) get_post_meta($thread_id, self::META_WINDOW, true);
		if (! self::current_user_can_edit_owner((int) $post->post_author, $window)) {
			return self::forbidden_response();
		}

		$title = self::sanitize_title_input((string) $request->get_param('title'));
		$body  = self::sanitize_body_input((string) $request->get_param('body'));

		$validation = self::validate_title_body($title, $body);
		if (is_wp_error($validation)) {
			return $validation;
		}

		$updated = wp_update_post(array(
			'ID'           => $thread_id,
			'post_title'   => $title,
			'post_content' => $body,
		), true);
		if (is_wp_error($updated)) {
			return $updated;
		}

		update_post_meta($thread_id, self::META_EDITED_AT, time());
		update_post_meta($thread_id, self::META_EDITED_BY, get_current_user_id());

		do_action('txla_forum_thread_updated', $thread_id, get_current_user_id());

		return rest_ensure_response(array(
			'success' => true,
			'thread'  => self::format_thread($thread_id),
		));
	}

	public static function rest_delete_thread(WP_REST_Request $request) {
		$gate = self::gate();
		if (is_wp_error($gate)) {
			return $gate;
		}

		$thread_id = (int) $request->get_param('id');
		$post = get_post($thread_id);
		if (! $post instanceof WP_Post || 'txla_forum_thread' !== $post->post_type) {
			return new WP_Error('txla_forum_not_found', __('Thread not found.', 'tx-law-advisor'), array('status' => 404));
		}

		$window  = (int) get_post_meta($thread_id, self::META_WINDOW, true);
		$is_admin = TXLA_Utils::user_can_moderate_forum();
		if (! $is_admin && ! self::current_user_can_delete_owner((int) $post->post_author, $window)) {
			return self::forbidden_response();
		}

		// Cascade attachments + replies. wp_delete_post(true) drops the comments
		// and their meta automatically; we just need to scrub the private files
		// + custom-table rows we manage ourselves.
		self::delete_attachments_for_thread($thread_id);

		if ($is_admin && get_current_user_id() !== (int) $post->post_author) {
			// Admin moderation — soft delete (trash) so it can be restored.
			$deleted = wp_trash_post($thread_id);
		} else {
			$deleted = wp_delete_post($thread_id, true);
		}

		if (! $deleted) {
			return new WP_Error('txla_forum_delete_failed', __('Could not delete the thread. Please try again.', 'tx-law-advisor'), array('status' => 500));
		}

		do_action('txla_forum_thread_deleted', $thread_id, get_current_user_id());

		return rest_ensure_response(array(
			'success'     => true,
			'redirect_to' => TXLA_Utils::forum_index_url(),
		));
	}

	public static function rest_create_reply(WP_REST_Request $request) {
		$gate = self::gate();
		if (is_wp_error($gate)) {
			return $gate;
		}

		$thread_id = (int) $request->get_param('id');
		$post = get_post($thread_id);
		if (! $post instanceof WP_Post || 'txla_forum_thread' !== $post->post_type || 'publish' !== $post->post_status) {
			return new WP_Error('txla_forum_not_found', __('Thread not found.', 'tx-law-advisor'), array('status' => 404));
		}

		$body = self::sanitize_body_input((string) $request->get_param('body'));
		$attachment_ids = self::sanitize_attachment_ids((array) $request->get_param('attachment_ids'));
		$parent_id = (int) $request->get_param('parent_comment_id');

		if ('' === trim(wp_strip_all_tags($body)) && empty($attachment_ids)) {
			return new WP_Error('txla_forum_reply_empty', __('Please write a reply or attach a file.', 'tx-law-advisor'), array('status' => 400));
		}

		if (mb_strlen(wp_strip_all_tags($body)) > self::BODY_MAX_LENGTH) {
			return new WP_Error('txla_forum_reply_long', __('Reply is too long.', 'tx-law-advisor'), array('status' => 400));
		}

		$user_id     = get_current_user_id();
		$attorney_id = TXLA_Utils::attorney_post_for_user($user_id);
		$user        = wp_get_current_user();
		$rest        = new TXLA_Rest();

		$comment_data = array(
			'comment_post_ID'      => $thread_id,
			'comment_type'         => self::REPLY_COMMENT_TYPE,
			'comment_content'      => $body,
			'comment_author'       => $user->display_name ?: $user->user_login,
			'comment_author_email' => $user->user_email,
			'comment_author_IP'    => $rest->client_ip(),
			'comment_agent'        => isset($_SERVER['HTTP_USER_AGENT']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_USER_AGENT'])) : '',
			'user_id'              => (int) $user_id,
			'comment_approved'     => 1,
		);

		if ($parent_id) {
			$parent_comment = get_comment($parent_id);
			if ($parent_comment instanceof WP_Comment && (int) $parent_comment->comment_post_ID === $thread_id) {
				$comment_data['comment_parent'] = $parent_id;
			}
		}

		$comment_id = wp_insert_comment($comment_data);
		if (! $comment_id) {
			return new WP_Error('txla_forum_reply_save_failed', __('Could not post your reply. Please try again.', 'tx-law-advisor'), array('status' => 500));
		}

		$window_expires = time() + TXLA_Utils::forum_edit_window_seconds();
		update_comment_meta($comment_id, self::META_WINDOW, $window_expires);
		if ($attorney_id) {
			update_comment_meta($comment_id, self::META_ATTORNEY_POST, $attorney_id);
		}

		$attach_result = self::attach_uploads_to('reply', (int) $comment_id, $attachment_ids, $user_id);
		if (is_wp_error($attach_result)) {
			wp_delete_comment((int) $comment_id, true);
			return $attach_result;
		}

		do_action('txla_forum_reply_created', (int) $comment_id, $thread_id, $user_id);

		$comment = get_comment($comment_id);
		return rest_ensure_response(array(
			'success' => true,
			'reply'   => $comment instanceof WP_Comment ? self::format_reply($comment) : null,
			'message' => __('Reply posted. You have 15 minutes to edit or delete it.', 'tx-law-advisor'),
		));
	}

	public static function rest_update_reply(WP_REST_Request $request) {
		$gate = self::gate();
		if (is_wp_error($gate)) {
			return $gate;
		}

		$reply_id = (int) $request->get_param('id');
		$comment  = get_comment($reply_id);
		if (! $comment instanceof WP_Comment || self::REPLY_COMMENT_TYPE !== $comment->comment_type) {
			return new WP_Error('txla_forum_not_found', __('Reply not found.', 'tx-law-advisor'), array('status' => 404));
		}

		$window = (int) get_comment_meta($reply_id, self::META_WINDOW, true);
		if (! self::current_user_can_edit_owner((int) $comment->user_id, $window)) {
			return self::forbidden_response();
		}

		$body = self::sanitize_body_input((string) $request->get_param('body'));
		if ('' === trim(wp_strip_all_tags($body))) {
			return new WP_Error('txla_forum_reply_empty', __('Reply cannot be empty.', 'tx-law-advisor'), array('status' => 400));
		}
		if (mb_strlen(wp_strip_all_tags($body)) > self::BODY_MAX_LENGTH) {
			return new WP_Error('txla_forum_reply_long', __('Reply is too long.', 'tx-law-advisor'), array('status' => 400));
		}

		$ok = wp_update_comment(array(
			'comment_ID'      => $reply_id,
			'comment_content' => $body,
		));
		if (false === $ok || is_wp_error($ok)) {
			return is_wp_error($ok)
				? $ok
				: new WP_Error('txla_forum_reply_save_failed', __('Could not save your reply.', 'tx-law-advisor'), array('status' => 500));
		}

		update_comment_meta($reply_id, self::META_EDITED_AT, time());
		update_comment_meta($reply_id, self::META_EDITED_BY, get_current_user_id());

		$refreshed = get_comment($reply_id);
		return rest_ensure_response(array(
			'success' => true,
			'reply'   => $refreshed instanceof WP_Comment ? self::format_reply($refreshed) : null,
		));
	}

	public static function rest_delete_reply(WP_REST_Request $request) {
		$gate = self::gate();
		if (is_wp_error($gate)) {
			return $gate;
		}

		$reply_id = (int) $request->get_param('id');
		$comment  = get_comment($reply_id);
		if (! $comment instanceof WP_Comment || self::REPLY_COMMENT_TYPE !== $comment->comment_type) {
			return new WP_Error('txla_forum_not_found', __('Reply not found.', 'tx-law-advisor'), array('status' => 404));
		}

		$window   = (int) get_comment_meta($reply_id, self::META_WINDOW, true);
		$is_admin = TXLA_Utils::user_can_moderate_forum();
		if (! $is_admin && ! self::current_user_can_delete_owner((int) $comment->user_id, $window)) {
			return self::forbidden_response();
		}

		self::delete_attachments_for('reply', $reply_id);

		if ($is_admin && get_current_user_id() !== (int) $comment->user_id) {
			// Soft delete on admin moderation so it can be restored from WP admin.
			$deleted = wp_set_comment_status($reply_id, 'trash');
		} else {
			$deleted = wp_delete_comment($reply_id, true);
		}

		if (! $deleted) {
			return new WP_Error('txla_forum_delete_failed', __('Could not delete the reply.', 'tx-law-advisor'), array('status' => 500));
		}

		do_action('txla_forum_reply_deleted', $reply_id, get_current_user_id());

		return rest_ensure_response(array('success' => true));
	}

	/* -----------------------------------------------------------------
	 * Attachments — upload / download
	 * ----------------------------------------------------------------- */

	public static function rest_upload_attachment(WP_REST_Request $request) {
		$gate = self::gate();
		if (is_wp_error($gate)) {
			return $gate;
		}

		$rest = new TXLA_Rest();
		$throttle = $rest->throttle('forum_upload', 30, 10 * MINUTE_IN_SECONDS);
		if (is_wp_error($throttle)) {
			return $throttle;
		}

		$files = $request->get_file_params();
		if (empty($files['file']) || ! is_array($files['file'])) {
			return new WP_Error('txla_forum_no_file', __('No file received.', 'tx-law-advisor'), array('status' => 400));
		}

		$file = $files['file'];
		if (! empty($file['error'])) {
			return new WP_Error('txla_forum_upload_failed', __('Upload failed. Please try again.', 'tx-law-advisor'), array('status' => 400));
		}

		$max_bytes = TXLA_Utils::forum_attachment_max_bytes();
		if ((int) $file['size'] > $max_bytes) {
			return new WP_Error('txla_forum_upload_too_large', __('Attachments are limited to 10 MB.', 'tx-law-advisor'), array('status' => 413));
		}

		$filename = sanitize_file_name((string) $file['name']);
		$tmp_path = (string) $file['tmp_name'];

		if (! is_uploaded_file($tmp_path) || ! is_readable($tmp_path)) {
			return new WP_Error('txla_forum_upload_failed', __('Upload failed. Please try again.', 'tx-law-advisor'), array('status' => 400));
		}

		$allowed_mimes = TXLA_Utils::allowed_forum_mimes();
		$check = wp_check_filetype_and_ext($tmp_path, $filename, $allowed_mimes);

		$ext  = (string) ($check['ext'] ?? '');
		$mime = (string) ($check['type'] ?? '');

		if (! $ext || ! $mime || ! in_array($mime, $allowed_mimes, true)) {
			return new WP_Error('txla_forum_bad_filetype', __('Only PDF, DOC, DOCX, JPG, JPEG, PNG, and HEIC files are allowed.', 'tx-law-advisor'), array('status' => 400));
		}

		// Magic-byte sanity check. WordPress's wp_check_filetype_and_ext()
		// already calls finfo internally on most installs, but we re-verify
		// here for the HEIC case which is sniffed via the ftyp box and not
		// always reliably surfaced.
		if (function_exists('finfo_open')) {
			$finfo = finfo_open(FILEINFO_MIME_TYPE);
			$sniff = $finfo ? finfo_file($finfo, $tmp_path) : '';
			if ($finfo) finfo_close($finfo);
			if ($sniff && ! self::mime_matches($sniff, $mime, $ext, $tmp_path)) {
				return new WP_Error('txla_forum_bad_filetype', __('File content does not match its extension.', 'tx-law-advisor'), array('status' => 400));
			}
		}

		$private = TXLA_Utils::get_private_upload_dir();
		$base_dir = trailingslashit($private['path']) . 'forum/orphan';
		if (! file_exists($base_dir)) {
			wp_mkdir_p($base_dir);
			@file_put_contents(trailingslashit($base_dir) . 'index.php', "<?php\n");
		}

		// Resolve a primary extension we want to store on disk. wp_check_filetype_and_ext
		// returns things like "jpg|jpeg" for shared mimes — pick the actual file's ext.
		$primary_ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
		if (! $primary_ext || ! self::ext_is_allowed($primary_ext, $ext)) {
			$primary_ext = strtolower(strtok($ext, '|'));
		}

		$user_id = get_current_user_id();
		$stored_basename = uniqid('forum-' . $user_id . '-', true) . '.' . $primary_ext;
		$destination = trailingslashit($base_dir) . $stored_basename;

		if (! @move_uploaded_file($tmp_path, $destination)) {
			return new WP_Error('txla_forum_upload_write_failed', __('Could not save the file. Please try again.', 'tx-law-advisor'), array('status' => 500));
		}
		@chmod($destination, 0640);

		global $wpdb;
		$wpdb->insert(
			TXLA_Utils::table('forum_attachments'),
			array(
				'owner_type' => 'orphan',
				'owner_id'   => 0,
				'user_id'    => $user_id,
				'file_name'  => $filename,
				'stored_path' => $destination,
				'mime_type'  => $mime,
				'byte_size'  => (int) $file['size'],
				'created_at' => current_time('mysql', true),
			),
			array('%s', '%d', '%d', '%s', '%s', '%s', '%d', '%s')
		);

		$attachment_id = (int) $wpdb->insert_id;
		if (! $attachment_id) {
			@unlink($destination);
			return new WP_Error('txla_forum_upload_write_failed', __('Could not save the file. Please try again.', 'tx-law-advisor'), array('status' => 500));
		}

		return rest_ensure_response(array(
			'success' => true,
			'attachment' => array(
				'id'           => $attachment_id,
				'file_name'    => $filename,
				'mime_type'    => $mime,
				'byte_size'    => (int) $file['size'],
				'download_url' => self::attachment_download_url($attachment_id),
			),
		));
	}

	public static function rest_download_attachment(WP_REST_Request $request) {
		$gate = self::gate();
		if (is_wp_error($gate)) {
			return $gate;
		}

		$attachment_id = (int) $request->get_param('id');
		$row = self::find_attachment($attachment_id);
		if (! $row) {
			return new WP_Error('txla_forum_attachment_not_found', __('Attachment not found.', 'tx-law-advisor'), array('status' => 404));
		}

		$path = (string) ($row['stored_path'] ?? '');
		if (! $path || ! self::path_is_inside_private_dir($path) || ! file_exists($path)) {
			return new WP_Error('txla_forum_attachment_missing_file', __('Attachment file is missing.', 'tx-law-advisor'), array('status' => 410));
		}

		// Stream the file with a strict Content-Disposition header. Doing this
		// inside the REST handler bypasses the JSON serializer entirely.
		nocache_headers();
		header('Content-Type: ' . (string) $row['mime_type']);
		header('Content-Length: ' . (int) $row['byte_size']);
		header('Content-Disposition: attachment; filename="' . rawurlencode((string) $row['file_name']) . '"');
		header('X-Content-Type-Options: nosniff');

		readfile($path);
		exit;
	}

	protected static function find_attachment(int $id): ?array {
		global $wpdb;
		if ($id <= 0) {
			return null;
		}
		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM " . TXLA_Utils::table('forum_attachments') . " WHERE id = %d LIMIT 1",
				$id
			),
			ARRAY_A
		);
		return $row ?: null;
	}

	protected static function attach_uploads_to(string $owner_type, int $owner_id, array $attachment_ids, int $user_id) {
		if (empty($attachment_ids)) {
			return true;
		}
		if (! in_array($owner_type, array('thread', 'reply'), true)) {
			return new WP_Error('txla_forum_bad_owner', 'Invalid owner', array('status' => 500));
		}
		if (count($attachment_ids) > self::MAX_ATTACHMENTS_PER_POST) {
			return new WP_Error(
				'txla_forum_too_many_files',
				sprintf(
					/* translators: %d: max attachments */
					__('You can attach at most %d files per post.', 'tx-law-advisor'),
					self::MAX_ATTACHMENTS_PER_POST
				),
				array('status' => 400)
			);
		}

		global $wpdb;
		$table = TXLA_Utils::table('forum_attachments');
		$is_admin = TXLA_Utils::user_can_moderate_forum();

		foreach ($attachment_ids as $aid) {
			$row = self::find_attachment((int) $aid);
			if (! $row) {
				return new WP_Error('txla_forum_attachment_missing', __('One of your attachments could not be found.', 'tx-law-advisor'), array('status' => 400));
			}
			if ('orphan' !== (string) $row['owner_type']) {
				return new WP_Error('txla_forum_attachment_already_used', __('One of your attachments is already attached to another post.', 'tx-law-advisor'), array('status' => 400));
			}
			if (! $is_admin && (int) $row['user_id'] !== $user_id) {
				return new WP_Error('txla_forum_attachment_forbidden', __('You can only attach files you uploaded.', 'tx-law-advisor'), array('status' => 403));
			}

			// Move the stored file from /forum/orphan/ into /forum/{owner_type}/{owner_id}/.
			$private = TXLA_Utils::get_private_upload_dir();
			$dir = trailingslashit($private['path']) . 'forum/' . $owner_type . '/' . $owner_id;
			if (! file_exists($dir)) {
				wp_mkdir_p($dir);
				@file_put_contents(trailingslashit($dir) . 'index.php', "<?php\n");
			}
			$new_path = trailingslashit($dir) . basename((string) $row['stored_path']);
			if (file_exists((string) $row['stored_path']) && (string) $row['stored_path'] !== $new_path) {
				@rename((string) $row['stored_path'], $new_path);
			}

			$wpdb->update(
				$table,
				array(
					'owner_type'  => $owner_type,
					'owner_id'    => $owner_id,
					'stored_path' => $new_path,
				),
				array('id' => (int) $row['id']),
				array('%s', '%d', '%s'),
				array('%d')
			);
		}

		return true;
	}

	protected static function attachments_for(string $owner_type, int $owner_id): array {
		global $wpdb;
		if ($owner_id <= 0) {
			return array();
		}
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, file_name, mime_type, byte_size FROM " . TXLA_Utils::table('forum_attachments') . " WHERE owner_type = %s AND owner_id = %d ORDER BY id ASC",
				$owner_type,
				$owner_id
			),
			ARRAY_A
		);
		$out = array();
		foreach ((array) $rows as $row) {
			$out[] = array(
				'id'           => (int) $row['id'],
				'file_name'    => (string) $row['file_name'],
				'mime_type'    => (string) $row['mime_type'],
				'byte_size'    => (int) $row['byte_size'],
				'download_url' => self::attachment_download_url((int) $row['id']),
			);
		}
		return $out;
	}

	protected static function attachment_download_url(int $attachment_id): string {
		return esc_url_raw(rest_url('txla/v1/forum/attachments/' . $attachment_id));
	}

	protected static function delete_attachments_for(string $owner_type, int $owner_id): void {
		global $wpdb;
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, stored_path FROM " . TXLA_Utils::table('forum_attachments') . " WHERE owner_type = %s AND owner_id = %d",
				$owner_type,
				$owner_id
			),
			ARRAY_A
		);
		foreach ((array) $rows as $row) {
			$path = (string) ($row['stored_path'] ?? '');
			if ($path && self::path_is_inside_private_dir($path) && file_exists($path)) {
				@unlink($path);
			}
			$wpdb->delete(TXLA_Utils::table('forum_attachments'), array('id' => (int) $row['id']), array('%d'));
		}
	}

	protected static function delete_attachments_for_thread(int $thread_id): void {
		self::delete_attachments_for('thread', $thread_id);

		$replies = get_comments(array(
			'post_id' => $thread_id,
			'type'    => self::REPLY_COMMENT_TYPE,
			'status'  => 'any',
			'fields'  => 'ids',
		));
		foreach ((array) $replies as $rid) {
			self::delete_attachments_for('reply', (int) $rid);
		}
	}

	protected static function path_is_inside_private_dir(string $path): bool {
		$private = TXLA_Utils::get_private_upload_dir();
		$base    = wp_normalize_path(trailingslashit($private['path']));
		$norm    = wp_normalize_path($path);
		return 0 === strpos($norm, $base);
	}

	protected static function mime_matches(string $sniffed, string $declared, string $ext, string $path): bool {
		$sniffed  = strtolower($sniffed);
		$declared = strtolower($declared);

		if ($sniffed === $declared) return true;

		// HEIC: finfo often reports application/octet-stream or image/heif.
		if ('image/heic' === $declared && in_array($sniffed, array('image/heif', 'application/octet-stream'), true)) {
			return self::looks_like_heic($path);
		}

		// DOC: legacy MS Office sniff often returns application/vnd.ms-office or application/CDFV2.
		if ('application/msword' === $declared && in_array($sniffed, array('application/vnd.ms-office', 'application/cdfv2', 'application/octet-stream'), true)) {
			return true;
		}

		// DOCX: sniff usually returns application/zip — that's expected (OOXML is a zip).
		if ('application/vnd.openxmlformats-officedocument.wordprocessingml.document' === $declared && 'application/zip' === $sniffed) {
			return true;
		}

		return false;
	}

	protected static function looks_like_heic(string $path): bool {
		$fp = @fopen($path, 'rb');
		if (! $fp) return false;
		$head = (string) @fread($fp, 32);
		@fclose($fp);
		return false !== strpos($head, 'ftypheic')
			|| false !== strpos($head, 'ftypheix')
			|| false !== strpos($head, 'ftypmif1')
			|| false !== strpos($head, 'ftypheis');
	}

	protected static function ext_is_allowed(string $primary, string $allowed_pattern): bool {
		$parts = explode('|', strtolower($allowed_pattern));
		return in_array(strtolower($primary), $parts, true);
	}

	/* -----------------------------------------------------------------
	 * Shared validation + permission scaffolding
	 * ----------------------------------------------------------------- */

	protected static function gate() {
		if (! TXLA_Utils::forum_enabled()) {
			return new WP_Error('txla_forum_disabled', __('The forum is currently disabled.', 'tx-law-advisor'), array('status' => 403));
		}
		if (! is_user_logged_in()) {
			return new WP_Error(
				'txla_forum_login_required',
				__('Please sign in to use the forum.', 'tx-law-advisor'),
				array('status' => 401, 'login_url' => TXLA_Utils::login_url())
			);
		}
		if (! TXLA_Utils::user_can_use_forum()) {
			$user_id     = get_current_user_id();
			$attorney_id = TXLA_Utils::attorney_post_for_user($user_id);
			$subscribe_url = $attorney_id ? get_permalink($attorney_id) : TXLA_Utils::account_url();
			return new WP_Error(
				'txla_forum_subscription_required',
				__('The Legal Professionals Forum is for verified Texas attorneys with an active subscription.', 'tx-law-advisor'),
				array(
					'status'        => 402,
					'subscribe_url' => (string) $subscribe_url,
				)
			);
		}
		return true;
	}

	public static function permission_callback() {
		// REST permission_callback wants a bool/WP_Error — gate() returns
		// the right shape so we delegate.
		return self::gate();
	}

	protected static function forbidden_response() {
		return new WP_Error('txla_forum_forbidden', __('You are not allowed to edit or delete this post.', 'tx-law-advisor'), array('status' => 403));
	}

	protected static function sanitize_title_input(string $raw): string {
		$title = sanitize_text_field($raw);
		if (mb_strlen($title) > self::TITLE_MAX_LENGTH) {
			$title = mb_substr($title, 0, self::TITLE_MAX_LENGTH);
		}
		return $title;
	}

	protected static function sanitize_body_input(string $raw): string {
		// Same allow-list as Q&A answers so the forum body matches the rest of
		// the plugin's "rich-text-but-not-too-rich" voice.
		return wp_kses(
			$raw,
			array(
				'a'      => array('href' => array(), 'title' => array(), 'rel' => array(), 'target' => array()),
				'br'     => array(),
				'em'     => array(),
				'strong' => array(),
				'p'      => array(),
				'ul'     => array(),
				'ol'     => array(),
				'li'     => array(),
				'blockquote' => array(),
				'code'   => array(),
				'pre'    => array(),
			)
		);
	}

	/**
	 * @param mixed $raw
	 * @return int[]
	 */
	protected static function sanitize_attachment_ids($raw): array {
		if (! is_array($raw)) {
			return array();
		}
		$ids = array();
		foreach ($raw as $value) {
			$id = (int) $value;
			if ($id > 0) {
				$ids[] = $id;
			}
		}
		return array_values(array_unique($ids));
	}

	protected static function validate_title_body(string $title, string $body) {
		if ('' === trim($title)) {
			return new WP_Error('txla_forum_title_required', __('Please give your thread a title.', 'tx-law-advisor'), array('status' => 400));
		}
		$plain = trim(wp_strip_all_tags($body));
		if (mb_strlen($plain) < self::BODY_MIN_LENGTH) {
			return new WP_Error('txla_forum_body_required', __('Please share at least a sentence.', 'tx-law-advisor'), array('status' => 400));
		}
		if (mb_strlen($plain) > self::BODY_MAX_LENGTH) {
			return new WP_Error('txla_forum_body_long', __('That post is too long. Please trim it down a bit.', 'tx-law-advisor'), array('status' => 400));
		}
		return true;
	}
}
