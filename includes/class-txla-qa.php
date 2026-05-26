<?php
/**
 * Q&A subsystem for TX Law Advisor.
 *
 * Owns the public legal-question flow:
 *   - Anonymous question creation (logged-in not required to ask, but
 *     prompted to register afterward).
 *   - Auto-categorization fallback when the asker doesn't pick a topic.
 *   - Subscribed-attorney-only answers stored as comments of type
 *     `txla_answer` on the question post.
 *   - Email notifications to the asker on submission + when answered.
 *
 * Routes are registered by TXLA_Rest::register_routes() which delegates to
 * the static handlers below so we keep one consistent REST surface.
 */

if (! defined('ABSPATH')) {
	exit;
}

class TXLA_QA {
	const ANSWER_COMMENT_TYPE = 'txla_answer';

	/**
	 * Resolve the topic the question should be tagged with. Honors a manual
	 * override from the form when present; otherwise auto-categorizes via
	 * keyword scoring against the seed library.
	 */
	public static function resolve_topic_term(string $manual_slug, string $title, string $body): ?WP_Term {
		$manual_slug = sanitize_title($manual_slug);
		if ($manual_slug) {
			$term = TXLA_Utils::legal_topic_term($manual_slug);
			if ($term) {
				return $term;
			}
		}
		$autoslug = TXLA_Utils::autocategorize_question($title, $body);
		return TXLA_Utils::legal_topic_term($autoslug);
	}

	/**
	 * One-time backfill: if a question has no `txla_legal_topic` term assigned
	 * (e.g. it was created before the seed migration ran, or the auto-classifier
	 * mapped to a slug whose term didn't exist yet), classify the question now
	 * and tag it. Safe to call from the single-question template — subsequent
	 * loads see the assigned term and short-circuit immediately.
	 */
	public static function ensure_topic_for_question(int $post_id): ?WP_Term {
		$post = get_post($post_id);
		if (! $post instanceof WP_Post || 'txla_question' !== $post->post_type) {
			return null;
		}

		$existing = wp_get_post_terms($post_id, 'txla_legal_topic');
		if (is_array($existing) && ! empty($existing) && $existing[0] instanceof WP_Term) {
			return $existing[0];
		}

		$term = self::resolve_topic_term(
			'',
			(string) $post->post_title,
			wp_strip_all_tags((string) $post->post_content)
		);
		if (! $term instanceof WP_Term) {
			// Final fallback — guarantee a "General Practice" tag exists and use it.
			$term = TXLA_Utils::legal_topic_term('general');
		}
		if ($term instanceof WP_Term) {
			wp_set_post_terms($post_id, array((int) $term->term_id), 'txla_legal_topic', false);
			return $term;
		}
		return null;
	}

	/**
	 * Hydrate a single question for REST/template rendering. Anonymous-by-default
	 * — author identity is never returned to the public.
	 */
	public static function format_question(int $post_id): array {
		$post = get_post($post_id);
		if (! $post instanceof WP_Post || 'txla_question' !== $post->post_type) {
			return array();
		}

		$terms = wp_get_post_terms($post_id, 'txla_legal_topic');
		$topic = is_array($terms) && !empty($terms) ? $terms[0] : null;

		return array(
			'id'             => $post_id,
			'title'          => get_the_title($post_id),
			'body'           => apply_filters('the_content', $post->post_content),
			'body_plain'     => wp_strip_all_tags($post->post_content),
			'permalink'      => get_permalink($post_id),
			'created_at'     => get_post_time('c', true, $post_id),
			'created_human'  => human_time_diff(get_post_time('U', true, $post_id), time()) . ' ' . __('ago', 'tx-law-advisor'),
			'asker_city'     => (string) get_post_meta($post_id, 'txla_asker_city', true),
			'asker_state'    => (string) get_post_meta($post_id, 'txla_asker_state', true),
			'topic'          => $topic ? array(
				'slug' => $topic->slug,
				'name' => $topic->name,
				'link' => get_term_link($topic),
			) : null,
			'answer_count'   => self::answer_count($post_id),
		);
	}

	public static function answer_count(int $post_id): int {
		$comments = get_comments(array(
			'post_id' => $post_id,
			'type'    => self::ANSWER_COMMENT_TYPE,
			'status'  => 'approve',
			'count'   => true,
		));
		return (int) $comments;
	}

	/**
	 * Hydrate an answer comment with the attorney attribution panel data
	 * (headshot, name, firm, address, etc.) the front-end needs to render
	 * the "answered by" card next to each response.
	 */
	public static function format_answer(WP_Comment $comment): array {
		$attorney_id = (int) get_comment_meta($comment->comment_ID, 'txla_attorney_id', true);
		$user_id     = (int) $comment->user_id;

		$attorney = $attorney_id ? TXLA_Utils::attorney_card_data($attorney_id) : null;

		$firm_name = $attorney_id ? (string) get_post_meta($attorney_id, 'firm_name', true) : '';
		if ('' === $firm_name && $attorney) {
			$firm_name = (string) ($attorney['name'] ?? '');
		}

		return array(
			'id'             => (int) $comment->comment_ID,
			'content'        => wpautop(wp_kses_post($comment->comment_content)),
			'created_at'     => mysql2date('c', $comment->comment_date_gmt, false),
			'created_human'  => human_time_diff(strtotime($comment->comment_date_gmt . ' UTC'), time()) . ' ' . __('ago', 'tx-law-advisor'),
			'attorney'       => $attorney ? array(
				'id'             => $attorney_id,
				'name'           => $attorney['name'] ?? '',
				'firm_name'      => $firm_name,
				'permalink'      => $attorney['permalink'] ?? '',
				'photo_url'      => $attorney['logo_url'] ?? '',
				'phone'          => $attorney['phone'] ?? '',
				'address'        => $attorney['address'] ?? '',
				'city'           => $attorney['city'] ?? '',
				'state'          => $attorney['state'] ?? '',
				'practice_areas' => $attorney['practice_areas'] ?? array(),
				'is_pro'         => ! empty($attorney['is_pro']),
				'featured'       => ! empty($attorney['featured']),
			) : array(
				'id'        => 0,
				'name'      => $comment->comment_author,
				'firm_name' => '',
				'permalink' => '',
				'photo_url' => '',
				'phone'     => '',
				'address'   => '',
				'city'      => '',
				'state'     => '',
				'practice_areas' => array(),
			),
		);
	}

	/* ---------------- REST handlers ---------------- */

	public static function rest_topics(WP_REST_Request $request) {
		$out = array();
		foreach (TXLA_Utils::legal_topic_seed() as $slug => $topic) {
			$parent = get_term_by('slug', $slug, 'txla_legal_topic');
			$entry = array(
				'slug'     => $slug,
				'name'     => $topic['name'],
				'link'     => $parent ? get_term_link($parent) : '',
				'children' => array(),
			);
			foreach ((array) ($topic['children'] ?? array()) as $child_slug => $child_label) {
				$child = get_term_by('slug', $child_slug, 'txla_legal_topic');
				$entry['children'][] = array(
					'slug' => $child_slug,
					'name' => $child_label,
					'link' => $child ? get_term_link($child) : '',
				);
			}
			$out[] = $entry;
		}
		return rest_ensure_response($out);
	}

	public static function rest_list_questions(WP_REST_Request $request) {
		$topic    = sanitize_title((string) $request->get_param('topic'));
		$page     = max(1, (int) $request->get_param('page'));
		$per_page = max(1, min(20, (int) ($request->get_param('per_page') ?: 10)));

		$args = array(
			'post_type'      => 'txla_question',
			'post_status'    => 'publish',
			'posts_per_page' => $per_page,
			'paged'          => $page,
			'orderby'        => 'date',
			'order'          => 'DESC',
		);

		if ($topic) {
			$args['tax_query'] = array(
				array(
					'taxonomy' => 'txla_legal_topic',
					'field'    => 'slug',
					'terms'    => $topic,
				),
			);
		}

		$query = new WP_Query($args);
		$items = array();
		foreach ($query->posts as $post) {
			$items[] = self::format_question((int) $post->ID);
		}

		return rest_ensure_response(array(
			'items'    => $items,
			'total'    => (int) $query->found_posts,
			'page'     => $page,
			'per_page' => $per_page,
			'pages'    => (int) $query->max_num_pages,
		));
	}

	public static function rest_create_question(WP_REST_Request $request) {
		if (! TXLA_Utils::qa_enabled()) {
			return new WP_Error('txla_qa_disabled', __('Q&A is currently disabled.', 'tx-law-advisor'), array('status' => 403));
		}

		$rest = new TXLA_Rest();
		$throttle = $rest->throttle('qa_question', 5, 30 * MINUTE_IN_SECONDS);
		if (is_wp_error($throttle)) {
			return $throttle;
		}

		$turnstile = TXLA_Utils::verify_turnstile(
			(string) $request->get_param('cf_turnstile_token'),
			$rest->client_ip()
		);
		if (is_wp_error($turnstile)) {
			return $turnstile;
		}

		$title  = sanitize_text_field((string) $request->get_param('title'));
		$body   = wp_kses_post((string) $request->get_param('body'));
		$topic  = sanitize_title((string) $request->get_param('topic'));
		$city   = sanitize_text_field((string) $request->get_param('city'));
		$state  = sanitize_text_field((string) $request->get_param('state'));
		$email  = sanitize_email((string) $request->get_param('email'));

		if (! $title || ! $body) {
			return new WP_Error('txla_qa_question_invalid', __('Please write a question and explain your situation.', 'tx-law-advisor'), array('status' => 400));
		}

		// Cap title length so the listing UI stays readable.
		if (mb_strlen($title) > 200) {
			$title = mb_substr($title, 0, 200);
		}

		$body_plain = wp_strip_all_tags($body);
		if (mb_strlen($body_plain) < 30) {
			return new WP_Error('txla_qa_question_short', __('Please add more detail to your situation (at least 30 characters).', 'tx-law-advisor'), array('status' => 400));
		}

		$current_user_id = get_current_user_id();

		// Email is optional when logged in (we have user record), required otherwise
		// because we need to send the confirmation + future answer notifications.
		if (! $current_user_id) {
			if (! $email || ! is_email($email)) {
				return new WP_Error('txla_qa_email_required', __('Please provide an email so we can let you know when your question gets answered.', 'tx-law-advisor'), array('status' => 400));
			}
		} else {
			$user_obj = get_userdata($current_user_id);
			$email = $email ?: ($user_obj ? (string) $user_obj->user_email : '');
		}

		$post_id = wp_insert_post(array(
			'post_type'    => 'txla_question',
			'post_status'  => 'publish',
			'post_title'   => $title,
			'post_content' => $body,
			// Anonymous in public — never expose author identity. We set author=0
			// even when logged in so leaking through theme templates is impossible.
			'post_author'  => 0,
			'comment_status' => 'open',
			'ping_status'  => 'closed',
		), true);

		if (is_wp_error($post_id)) {
			return $post_id;
		}

		// Owner pointer so we can let them manage the question from the account
		// dashboard later. Stored as user meta, not as post_author, so the public
		// theme can never accidentally surface the asker's identity.
		if ($current_user_id) {
			update_post_meta($post_id, 'txla_asker_user_id', $current_user_id);
		}
		update_post_meta($post_id, 'txla_asker_email', $email);
		update_post_meta($post_id, 'txla_asker_city', $city);
		update_post_meta($post_id, 'txla_asker_state', $state);
		update_post_meta($post_id, 'txla_asker_ip', $rest->client_ip());

		// Topic assignment.
		$term = self::resolve_topic_term($topic, $title, $body_plain);
		if ($term instanceof WP_Term) {
			wp_set_post_terms($post_id, array((int) $term->term_id), 'txla_legal_topic', false);
		}

		// Confirmation email.
		self::send_question_confirmation($post_id);

		do_action('txla_qa_question_submitted', $post_id);

		$response = array(
			'success'     => true,
			'question_id' => $post_id,
			'permalink'   => get_permalink($post_id),
			'message'     => __('Your question has been posted. We sent a confirmation to your email.', 'tx-law-advisor'),
		);

		// Surface a "create an account to manage your questions" CTA to anonymous askers.
		if (! $current_user_id) {
			$response['register_prompt'] = true;
			$response['register_url']    = TXLA_Utils::register_url();
			$response['email']           = $email;
		}

		return rest_ensure_response($response);
	}

	public static function rest_post_answer(WP_REST_Request $request) {
		if (! TXLA_Utils::qa_enabled()) {
			return new WP_Error('txla_qa_disabled', __('Q&A is currently disabled.', 'tx-law-advisor'), array('status' => 403));
		}

		$question_id = (int) $request->get_param('id');
		$post = get_post($question_id);
		if (! $post instanceof WP_Post || 'txla_question' !== $post->post_type) {
			return new WP_Error('txla_qa_not_found', __('Question not found.', 'tx-law-advisor'), array('status' => 404));
		}

		$user_id     = get_current_user_id();
		$attorney_id = TXLA_Utils::attorney_post_for_user($user_id);

		if (! $attorney_id) {
			return new WP_Error('txla_qa_no_profile', __('You must have a claimed attorney profile to answer questions.', 'tx-law-advisor'), array('status' => 403));
		}

		// Same gate as review replies / messaging — only paying engaged attorneys.
		if (! TXLA_Utils::attorney_has_active_engagement($attorney_id, $user_id)) {
			return new WP_Error(
				'txla_qa_subscription_required',
				__('Answering questions requires an active Standard ($30/mo) or Featured subscription.', 'tx-law-advisor'),
				array(
					'status'        => 402,
					'subscribe_url' => get_permalink($attorney_id),
				)
			);
		}

		$content = wp_kses(
			(string) $request->get_param('content'),
			array(
				'a'      => array('href' => array(), 'title' => array(), 'rel' => array()),
				'br'     => array(),
				'em'     => array(),
				'strong' => array(),
				'p'      => array(),
				'ul'     => array(),
				'ol'     => array(),
				'li'     => array(),
			)
		);

		if (! $content || strlen(wp_strip_all_tags($content)) < 30) {
			return new WP_Error('txla_qa_answer_short', __('Please write a substantive answer (at least 30 characters).', 'tx-law-advisor'), array('status' => 400));
		}

		$user = wp_get_current_user();
		$author_name = (string) get_post_meta($attorney_id, 'firm_name', true) ?: get_the_title($attorney_id);
		$author_name = $author_name ?: $user->display_name;

		$rest = new TXLA_Rest();
		$comment_id = wp_insert_comment(array(
			'comment_post_ID'      => $question_id,
			'comment_type'         => self::ANSWER_COMMENT_TYPE,
			'comment_content'      => $content,
			'comment_author'       => $author_name,
			'comment_author_email' => $user->user_email,
			'comment_author_IP'    => $rest->client_ip(),
			'comment_agent'        => isset($_SERVER['HTTP_USER_AGENT']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_USER_AGENT'])) : '',
			'user_id'              => (int) $user->ID,
			'comment_approved'     => 1,
		));

		if (! $comment_id) {
			return new WP_Error('txla_qa_answer_save_failed', __('Could not post your answer. Please try again.', 'tx-law-advisor'), array('status' => 500));
		}

		update_comment_meta($comment_id, 'txla_attorney_id', $attorney_id);

		// Notify the asker.
		self::send_question_answered_notice($question_id, $attorney_id);

		do_action('txla_qa_answer_submitted', $comment_id, $question_id, $attorney_id);

		$comment = get_comment($comment_id);
		return rest_ensure_response(array(
			'success' => true,
			'answer'  => $comment ? self::format_answer($comment) : null,
		));
	}

	/**
	 * Delete a question. Allowed when:
	 *   1. The current user is the original asker (matched on `txla_asker_user_id`
	 *      post meta — anonymous askers without an account cannot delete since
	 *      we have no way to authenticate them after the fact).
	 *   2. OR the current user has `delete_others_posts` capability (admins/editors).
	 *
	 * `wp_delete_post($id, true)` cascades the delete through Q&A answer comments,
	 * comment meta, post meta, and term relationships, so no follow-up cleanup
	 * is needed.
	 */
	public static function rest_delete_question(WP_REST_Request $request) {
		$question_id = (int) $request->get_param('id');
		$post = get_post($question_id);
		if (! $post instanceof WP_Post || 'txla_question' !== $post->post_type) {
			return new WP_Error('txla_qa_not_found', __('Question not found.', 'tx-law-advisor'), array('status' => 404));
		}

		$user_id = get_current_user_id();
		if (! $user_id) {
			return new WP_Error('txla_qa_login_required', __('Please sign in to delete your question.', 'tx-law-advisor'), array('status' => 401));
		}

		$asker_id = (int) get_post_meta($question_id, 'txla_asker_user_id', true);
		$is_owner = ($asker_id && $asker_id === $user_id);
		$is_admin = current_user_can('delete_others_posts');

		if (! $is_owner && ! $is_admin) {
			return new WP_Error(
				'txla_qa_delete_forbidden',
				__('You can only delete a question you asked while signed in. Anonymous questions cannot be deleted by the asker after the fact — please contact support.', 'tx-law-advisor'),
				array('status' => 403)
			);
		}

		$deleted = wp_delete_post($question_id, true);
		if (! $deleted) {
			return new WP_Error('txla_qa_delete_failed', __('Could not delete the question. Please try again.', 'tx-law-advisor'), array('status' => 500));
		}

		do_action('txla_qa_question_deleted', $question_id, $user_id);

		return rest_ensure_response(array(
			'success'     => true,
			'redirect_to' => TXLA_Utils::qa_index_url() ?: home_url('/'),
		));
	}

	/* ---------------- email helpers ---------------- */

	public static function send_question_confirmation(int $post_id): void {
		$email = (string) get_post_meta($post_id, 'txla_asker_email', true);
		if (! $email || ! is_email($email)) {
			return;
		}

		$settings = TXLA_Utils::get_settings();
		$subject = (string) ($settings['qa_email_question_received_subject'] ?? 'Your legal question has been posted');
		$body    = (string) ($settings['qa_email_question_received_body'] ?? '');

		$replacements = array(
			'{site_name}'      => get_bloginfo('name'),
			'{question_title}' => get_the_title($post_id),
			'{question_url}'   => get_permalink($post_id),
			'{account_url}'    => TXLA_Utils::account_url(),
		);

		$subject = strtr($subject, $replacements);
		$body    = strtr($body, $replacements);

		wp_mail($email, $subject, $body);
	}

	public static function send_question_answered_notice(int $post_id, int $attorney_id): void {
		$email = (string) get_post_meta($post_id, 'txla_asker_email', true);
		if (! $email || ! is_email($email)) {
			return;
		}

		$settings = TXLA_Utils::get_settings();
		$subject  = (string) ($settings['qa_email_question_answered_subject'] ?? 'A Texas attorney answered your question');
		$body     = (string) ($settings['qa_email_question_answered_body'] ?? '');

		$attorney_name = (string) get_post_meta($attorney_id, 'firm_name', true) ?: get_the_title($attorney_id);

		$replacements = array(
			'{site_name}'       => get_bloginfo('name'),
			'{question_title}'  => get_the_title($post_id),
			'{question_url}'    => get_permalink($post_id),
			'{attorney_name}'   => $attorney_name,
		);

		$subject = strtr($subject, $replacements);
		$body    = strtr($body, $replacements);

		wp_mail($email, $subject, $body);
	}

	/**
	 * Get the latest answers for a list of attorney post IDs. Used on
	 * attorney profile pages to surface a small "Recent Q&A answers" feed.
	 *
	 * @return array<int, array<string,mixed>>
	 */
	public static function recent_answers_by_attorney(int $attorney_id, int $limit = 5): array {
		$comments = get_comments(array(
			'type'       => self::ANSWER_COMMENT_TYPE,
			'status'     => 'approve',
			'meta_key'   => 'txla_attorney_id',
			'meta_value' => $attorney_id,
			'number'     => $limit,
			'orderby'    => 'comment_date_gmt',
			'order'      => 'DESC',
		));

		$out = array();
		foreach ($comments as $comment) {
			if (! $comment instanceof WP_Comment) continue;
			$question_id = (int) $comment->comment_post_ID;
			$out[] = array(
				'comment_id'   => (int) $comment->comment_ID,
				'question_id'  => $question_id,
				'question_title' => get_the_title($question_id),
				'question_url' => get_permalink($question_id),
				'excerpt'      => wp_trim_words(wp_strip_all_tags($comment->comment_content), 30),
				'created_at'   => mysql2date('c', $comment->comment_date_gmt, false),
			);
		}
		return $out;
	}

	/**
	 * List of questions the given user has authored (matched on
	 * txla_asker_user_id post meta). Used by the account dashboard.
	 */
	public static function questions_for_user(int $user_id, int $limit = 25): array {
		if (! $user_id) {
			return array();
		}

		$query = new WP_Query(array(
			'post_type'      => 'txla_question',
			'post_status'    => 'publish',
			'posts_per_page' => $limit,
			'meta_key'       => 'txla_asker_user_id',
			'meta_value'     => $user_id,
			'orderby'        => 'date',
			'order'          => 'DESC',
		));

		$out = array();
		foreach ($query->posts as $post) {
			$out[] = self::format_question((int) $post->ID);
		}
		return $out;
	}
}
