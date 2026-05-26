<?php

if (! defined('ABSPATH')) {
	exit;
}

class TXLA_Rest {
	public function register_routes(): void {
		register_rest_route(
			'txla/v1',
			'/pins',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'permission_callback' => '__return_true',
				'callback'            => array($this, 'get_pins'),
			)
		);

		register_rest_route(
			'txla/v1',
			'/list',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'permission_callback' => '__return_true',
				'callback'            => array($this, 'get_list'),
			)
		);

		register_rest_route(
			'txla/v1',
			'/claim',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'permission_callback' => array($this, 'must_be_logged_in'),
				'callback'            => array($this, 'submit_claim'),
			)
		);

		register_rest_route(
			'txla/v1',
			'/reviews',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'permission_callback' => '__return_true',
					'callback'            => array($this, 'get_reviews'),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'permission_callback' => '__return_true',
					'callback'            => array($this, 'submit_review'),
				),
			)
		);

		register_rest_route(
			'txla/v1',
			'/checkout',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'permission_callback' => array($this, 'must_be_logged_in'),
				'callback'            => array($this, 'create_checkout'),
			)
		);

		register_rest_route(
			'txla/v1',
			'/profile',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'permission_callback' => array($this, 'must_be_logged_in'),
				'callback'            => array($this, 'update_profile'),
			)
		);

		register_rest_route(
			'txla/v1',
			'/webhook',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'permission_callback' => '__return_true',
				'callback'            => array($this, 'handle_webhook'),
			)
		);

		register_rest_route(
			'txla/v1',
			'/register',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'permission_callback' => '__return_true',
				'callback'            => array($this, 'register_account'),
			)
		);

		register_rest_route(
			'txla/v1',
			'/login',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'permission_callback' => '__return_true',
				'callback'            => array($this, 'login_account'),
			)
		);

		register_rest_route(
			'txla/v1',
			'/billing-portal',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'permission_callback' => array($this, 'must_be_logged_in'),
				'callback'            => array($this, 'create_billing_portal'),
			)
		);

		register_rest_route(
			'txla/v1',
			'/search-claim',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'permission_callback' => array($this, 'must_be_logged_in'),
				'callback'            => array($this, 'search_claim_targets'),
			)
		);

		register_rest_route(
			'txla/v1',
			'/inquiry',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'permission_callback' => '__return_true',
				'callback'            => array($this, 'submit_inquiry'),
			)
		);

		register_rest_route(
			'txla/v1',
			'/inquiries',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'permission_callback' => array($this, 'must_be_logged_in'),
				'callback'            => array($this, 'list_inquiries'),
			)
		);

		register_rest_route(
			'txla/v1',
			'/inquiries/(?P<id>\d+)/status',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'permission_callback' => array($this, 'must_be_logged_in'),
				'callback'            => array($this, 'update_inquiry_status'),
			)
		);

		register_rest_route(
			'txla/v1',
			'/reviews/(?P<id>\d+)/reply',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'permission_callback' => array($this, 'must_be_logged_in'),
				'callback'            => array($this, 'submit_review_reply'),
			)
		);

		register_rest_route(
			'txla/v1',
			'/reviews/(?P<id>\d+)/report',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'permission_callback' => '__return_true',
				'callback'            => array($this, 'submit_review_report'),
			)
		);

		register_rest_route(
			'txla/v1',
			'/resend-verification',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'permission_callback' => '__return_true',
				'callback'            => array($this, 'resend_verification_email'),
			)
		);

		// Password reset (request a link).
		register_rest_route(
			'txla/v1',
			'/password/request',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'permission_callback' => '__return_true',
				'callback'            => array($this, 'request_password_reset'),
			)
		);

		// Password reset (validate the link before showing the new-password form).
		register_rest_route(
			'txla/v1',
			'/password/validate-key',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'permission_callback' => '__return_true',
				'callback'            => array($this, 'validate_password_reset_key'),
			)
		);

		// Password reset (set the new password).
		register_rest_route(
			'txla/v1',
			'/password/reset',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'permission_callback' => '__return_true',
				'callback'            => array($this, 'complete_password_reset'),
			)
		);

		// ----- Q&A -----
		register_rest_route(
			'txla/v1',
			'/qa/topics',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'permission_callback' => '__return_true',
				'callback'            => array('TXLA_QA', 'rest_topics'),
			)
		);
		register_rest_route(
			'txla/v1',
			'/qa/questions',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'permission_callback' => '__return_true',
					'callback'            => array('TXLA_QA', 'rest_list_questions'),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'permission_callback' => '__return_true',
					'callback'            => array('TXLA_QA', 'rest_create_question'),
				),
			)
		);
		register_rest_route(
			'txla/v1',
			'/qa/questions/(?P<id>\d+)/answer',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'permission_callback' => array($this, 'must_be_logged_in'),
				'callback'            => array('TXLA_QA', 'rest_post_answer'),
			)
		);
		register_rest_route(
			'txla/v1',
			'/qa/questions/(?P<id>\d+)',
			array(
				'methods'             => WP_REST_Server::DELETABLE,
				'permission_callback' => array($this, 'must_be_logged_in'),
				'callback'            => array('TXLA_QA', 'rest_delete_question'),
			)
		);

		// ----- Messaging -----
		register_rest_route(
			'txla/v1',
			'/messages',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'permission_callback' => array($this, 'must_be_logged_in'),
					'callback'            => array('TXLA_Messaging', 'rest_list_threads'),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'permission_callback' => array($this, 'must_be_logged_in'),
					'callback'            => array('TXLA_Messaging', 'rest_send_message'),
				),
			)
		);
		register_rest_route(
			'txla/v1',
			'/messages/thread',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'permission_callback' => array($this, 'must_be_logged_in'),
				'callback'            => array('TXLA_Messaging', 'rest_get_thread'),
			)
		);

		// ----- Endorsements -----
		register_rest_route(
			'txla/v1',
			'/endorse',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'permission_callback' => array($this, 'must_be_logged_in'),
				'callback'            => array('TXLA_Endorsements', 'rest_create'),
			)
		);

		// ----- Favorites -----
		register_rest_route(
			'txla/v1',
			'/favorites/toggle',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'permission_callback' => array($this, 'must_be_logged_in'),
				'callback'            => array('TXLA_Favorites', 'rest_toggle'),
			)
		);

		register_rest_route(
			'txla/v1',
			'/favorites',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'permission_callback' => array($this, 'must_be_logged_in'),
				'callback'            => array('TXLA_Favorites', 'rest_list'),
			)
		);

		// Profile resume sections (work experience, honors, etc.).
		register_rest_route(
			'txla/v1',
			'/profile/resume',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'permission_callback' => array($this, 'must_be_logged_in'),
				'callback'            => array($this, 'update_profile_resume'),
			)
		);

		register_rest_route(
			'txla/v1',
			'/profile/firm',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'permission_callback' => array($this, 'must_be_logged_in'),
				'callback'            => array($this, 'update_profile_firm_name'),
			)
		);

		// ----- Legal Professionals Forum -----
		register_rest_route(
			'txla/v1',
			'/forum/categories',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'permission_callback' => array($this, 'must_be_logged_in'),
				'callback'            => array('TXLA_Forum', 'rest_categories'),
			)
		);
		register_rest_route(
			'txla/v1',
			'/forum/threads',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'permission_callback' => array($this, 'must_be_logged_in'),
					'callback'            => array('TXLA_Forum', 'rest_list_threads'),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'permission_callback' => array($this, 'must_be_logged_in'),
					'callback'            => array('TXLA_Forum', 'rest_create_thread'),
				),
			)
		);
		register_rest_route(
			'txla/v1',
			'/forum/threads/(?P<id>\d+)',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'permission_callback' => array($this, 'must_be_logged_in'),
					'callback'            => array('TXLA_Forum', 'rest_get_thread'),
				),
				array(
					'methods'             => array('PATCH', 'PUT'),
					'permission_callback' => array($this, 'must_be_logged_in'),
					'callback'            => array('TXLA_Forum', 'rest_update_thread'),
				),
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'permission_callback' => array($this, 'must_be_logged_in'),
					'callback'            => array('TXLA_Forum', 'rest_delete_thread'),
				),
			)
		);
		register_rest_route(
			'txla/v1',
			'/forum/threads/(?P<id>\d+)/replies',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'permission_callback' => array($this, 'must_be_logged_in'),
				'callback'            => array('TXLA_Forum', 'rest_create_reply'),
			)
		);
		register_rest_route(
			'txla/v1',
			'/forum/replies/(?P<id>\d+)',
			array(
				array(
					'methods'             => array('PATCH', 'PUT'),
					'permission_callback' => array($this, 'must_be_logged_in'),
					'callback'            => array('TXLA_Forum', 'rest_update_reply'),
				),
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'permission_callback' => array($this, 'must_be_logged_in'),
					'callback'            => array('TXLA_Forum', 'rest_delete_reply'),
				),
			)
		);
		register_rest_route(
			'txla/v1',
			'/forum/attachments',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'permission_callback' => array($this, 'must_be_logged_in'),
				'callback'            => array('TXLA_Forum', 'rest_upload_attachment'),
			)
		);
		register_rest_route(
			'txla/v1',
			'/forum/attachments/(?P<id>\d+)',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'permission_callback' => array($this, 'must_be_logged_in'),
				'callback'            => array('TXLA_Forum', 'rest_download_attachment'),
			)
		);
	}

	public function must_be_logged_in(): bool {
		return is_user_logged_in();
	}

	public function get_pins(WP_REST_Request $request): WP_REST_Response {
		$filters   = $this->parse_filters($request);
		$cache_key = 'txla_pins_' . md5(wp_json_encode($filters));
		$cached    = get_transient($cache_key);

		if (false !== $cached) {
			return rest_ensure_response($cached);
		}

		$attorneys = $this->cached_attorney_ids($filters);
		$pins      = array_map(
			static function ($post_id) {
				$data = TXLA_Utils::attorney_card_data($post_id);
				return array(
					'id'                   => $data['id'],
					'name'                 => $data['name'],
					'permalink'            => $data['permalink'],
					'phone'                => $data['phone'],
					'city'                 => $data['city'],
					'state'                => $data['state'],
					'rating'               => $data['rating'],
					'latitude'             => $data['latitude'],
					'longitude'            => $data['longitude'],
					'featured'             => $data['featured'],
					'tier'                 => $data['tier'],
					'is_pro'               => $data['is_pro'],
					'is_verified'          => $data['is_verified'],
					'is_board_certified'   => $data['is_board_certified'],
					'logo_url'             => $data['logo_url'],
					'listing_photo_url'    => $data['listing_photo_url'] ?? $data['logo_url'],
					'pin_url'              => $data['pin_url'],
					'practice_areas'       => $data['practice_areas'],
				);
			},
			$attorneys
		);

		set_transient($cache_key, $pins, 15 * MINUTE_IN_SECONDS);

		return rest_ensure_response($pins);
	}

	public function get_list(WP_REST_Request $request): WP_REST_Response {
		$filters   = $this->parse_filters($request);
		$page      = max(1, (int) $request->get_param('page'));
		$per_page  = max(1, min(24, (int) ($request->get_param('per_page') ?: 12)));
		$attorneys = $this->cached_attorney_ids($filters);
		$total     = count($attorneys);
		$offset    = ($page - 1) * $per_page;
		$ids       = array_slice($attorneys, $offset, $per_page);

		// Warm the meta + term cache for the slice in one shot.
		if (! empty($ids)) {
			update_post_caches($ids, 'txla_attorney', true, true); // phpcs:ignore WordPressVIPMinimum.Functions.RestrictedFunctions.cache_update_post_caches
		}

		$items = array_map(
			static function ($post_id) {
				return TXLA_Utils::attorney_card_data($post_id);
			},
			$ids
		);

		return rest_ensure_response(
			array(
				'items'    => $items,
				'total'    => $total,
				'page'     => $page,
				'per_page' => $per_page,
				'pages'    => (int) ceil($total / $per_page),
			)
		);
	}

	/**
	 * Cached pipeline: heavy filtering + sorting runs at most once per filter signature per 15 minutes.
	 * Returns just the sorted ID array; downstream callers slice + hydrate.
	 */
	protected function cached_attorney_ids(array $filters): array {
		$cache_key = 'txla_ids_' . md5(wp_json_encode($filters));
		$cached    = get_transient($cache_key);

		if (is_array($cached)) {
			return $cached;
		}

		$ids = $this->query_attorneys($filters, 0);
		set_transient($cache_key, $ids, 15 * MINUTE_IN_SECONDS);

		return $ids;
	}

	public function submit_claim(WP_REST_Request $request) {
		$post_id = (int) $request->get_param('attorney_id');
		$user_id = get_current_user_id();

		if (! $post_id || 'txla_attorney' !== get_post_type($post_id)) {
			return new WP_Error('txla_invalid_attorney', __('Invalid attorney profile.', 'tx-law-advisor'), array('status' => 404));
		}

		$current_status = (string) get_post_meta($post_id, 'claim_status', true);
		if (in_array($current_status, array('pending_verification', 'approved'), true)) {
			return new WP_Error('txla_claim_exists', __('This profile already has an active claim flow.', 'tx-law-advisor'), array('status' => 409));
		}

		$credentials = $request->get_param('credentials');
		if (! is_array($credentials) || empty($credentials)) {
			return new WP_Error('txla_credentials_required', __('Please upload supporting credentials.', 'tx-law-advisor'), array('status' => 400));
		}

		$upload_ids = $this->store_private_credentials($credentials, $post_id, $user_id);
		if (is_wp_error($upload_ids)) {
			return $upload_ids;
		}

		update_post_meta($post_id, 'claim_status', 'pending_verification');
		update_post_meta($post_id, 'claimed_by_user_id', $user_id);
		update_post_meta($post_id, 'credentials_upload_ids', $upload_ids);
		$this->append_claim_log($post_id, sprintf('Claim submitted by user %d.', $user_id));

		$user     = wp_get_current_user();
		$settings = TXLA_Utils::get_settings();
		if ($user && $user->user_email) {
			wp_mail(
				$user->user_email,
				(string) $settings['email_claim_pending_subject'],
				wp_kses_post((string) $settings['email_claim_pending_body'])
			);
		}

		return rest_ensure_response(array('success' => true));
	}

	public function get_reviews(WP_REST_Request $request): WP_REST_Response {
		$post_id = (int) $request->get_param('attorney_id');
		$comments = get_comments(
			array(
				'post_id' => $post_id,
				'status'  => 'approve',
				'type'    => 'txla_review',
				'number'  => 200,
				'order'   => 'ASC',
				'orderby' => 'comment_date_gmt',
			)
		);

		// Build a parent → children reply map so each top-level review carries its
		// owner-authored responses inline. Reply rows are stored with comment_parent
		// pointing at the original review.
		$replies_map = array();
		$top_level   = array();
		foreach ($comments as $comment) {
			if (! ($comment instanceof WP_Comment)) {
				continue;
			}
			$parent = (int) $comment->comment_parent;
			if ($parent > 0) {
				$replies_map[$parent][] = $comment;
				continue;
			}
			$top_level[] = $comment;
		}

		$shape_reply = static function (WP_Comment $comment) {
			return array(
				'id'        => (int) $comment->comment_ID,
				'author'    => $comment->comment_author,
				'date'      => mysql2date('F j, Y', $comment->comment_date_gmt ?: $comment->comment_date),
				'content'   => wpautop($comment->comment_content),
				'is_owner'  => (bool) get_comment_meta($comment->comment_ID, 'txla_owner_response', true),
			);
		};

		$can_reply  = $post_id ? TXLA_Utils::attorney_can_respond_to_reviews($post_id) : false;
		$can_report = ! empty(TXLA_Utils::get_settings()['enable_review_reports']);

		$items = array_map(
			function (WP_Comment $comment) use ($replies_map, $shape_reply) {
				$id = (int) $comment->comment_ID;
				$replies = isset($replies_map[$id]) ? array_map($shape_reply, $replies_map[$id]) : array();
				return array(
					'id'         => $id,
					'author'     => $comment->comment_author,
					'date'       => mysql2date('F j, Y', $comment->comment_date_gmt ?: $comment->comment_date),
					'content'    => wpautop($comment->comment_content),
					'star_rating'=> (int) get_comment_meta($id, 'txla_star_rating', true),
					'replies'    => $replies,
				);
			},
			$top_level
		);

		return rest_ensure_response(array(
			'items'      => $items,
			'can_reply'  => (bool) $can_reply,
			'can_report' => (bool) $can_report,
		));
	}

	/**
	 * Owner response endpoint. Inserts a child comment (comment_parent = review id)
	 * tagged with `txla_owner_response = 1` so the front-end can style it as a
	 * verified response from the firm. Eligibility is gated by
	 * `TXLA_Utils::attorney_can_respond_to_reviews()`.
	 */
	public function submit_review_reply(WP_REST_Request $request) {
		$comment_id = (int) $request->get_param('id');
		$parent     = $comment_id ? get_comment($comment_id) : null;

		if (! $parent || 'txla_review' !== $parent->comment_type || ! (int) $parent->comment_approved) {
			return new WP_Error('txla_review_not_found', __('That review could not be found.', 'tx-law-advisor'), array('status' => 404));
		}

		$post_id = (int) $parent->comment_post_ID;
		$user_id = get_current_user_id();

		if (! TXLA_Utils::attorney_can_respond_to_reviews($post_id, $user_id)) {
			return new WP_Error(
				'txla_review_reply_forbidden',
				__('Responding to reviews is available to claimed attorneys with an active subscription or Featured purchase.', 'tx-law-advisor'),
				array('status' => 403)
			);
		}

		$content = wp_kses(
			(string) $request->get_param('content'),
			array(
				'a'      => array('href' => array(), 'rel' => array(), 'target' => array()),
				'br'     => array(),
				'em'     => array(),
				'strong' => array(),
				'p'      => array(),
			)
		);

		if (! $content || strlen(wp_strip_all_tags($content)) < 5) {
			return new WP_Error('txla_review_reply_empty', __('Please write a response of at least a few words.', 'tx-law-advisor'), array('status' => 400));
		}

		$user = wp_get_current_user();
		$author_name = (string) get_post_meta($post_id, 'firm_name', true);
		if ('' === $author_name) {
			$author_name = (string) get_the_title($post_id);
		}
		if ('' === $author_name) {
			$author_name = $user->display_name;
		}

		$reply_id = wp_insert_comment(array(
			'comment_post_ID'      => $post_id,
			'comment_parent'       => $comment_id,
			'comment_type'         => 'txla_review',
			'comment_content'      => $content,
			'comment_author'       => $author_name,
			'comment_author_email' => $user->user_email,
			'comment_author_IP'    => $this->client_ip(),
			'comment_agent'        => isset($_SERVER['HTTP_USER_AGENT']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_USER_AGENT'])) : '',
			'user_id'              => (int) $user->ID,
			'comment_approved'     => 1,
		));

		if (! $reply_id) {
			return new WP_Error('txla_review_reply_failed', __('Could not save response.', 'tx-law-advisor'), array('status' => 500));
		}

		update_comment_meta($reply_id, 'txla_owner_response', 1);

		return rest_ensure_response(array(
			'success' => true,
			'reply'   => array(
				'id'       => (int) $reply_id,
				'author'   => $author_name,
				'date'     => mysql2date('F j, Y', current_time('mysql')),
				'content'  => wpautop($content),
				'is_owner' => true,
			),
		));
	}

	/**
	 * Public abuse-report endpoint. Anyone (logged in or not) can flag a review.
	 * Throttled per IP to deter mass-flagging campaigns. Reports land in the
	 * `txla_review_reports` table; admins triage them under TX Law Advisor →
	 * Review Reports in wp-admin.
	 */
	public function submit_review_report(WP_REST_Request $request) {
		$settings = TXLA_Utils::get_settings();
		if (empty($settings['enable_review_reports'])) {
			return new WP_Error('txla_review_reports_disabled', __('Review reporting is currently disabled.', 'tx-law-advisor'), array('status' => 403));
		}

		$throttle = $this->throttle('review_report', 5, HOUR_IN_SECONDS);
		if (is_wp_error($throttle)) {
			return $throttle;
		}

		$comment_id = (int) $request->get_param('id');
		$comment    = $comment_id ? get_comment($comment_id) : null;
		if (! $comment || 'txla_review' !== $comment->comment_type) {
			return new WP_Error('txla_review_not_found', __('That review could not be found.', 'tx-law-advisor'), array('status' => 404));
		}

		$reasons = TXLA_Utils::review_report_reasons();
		$reason  = sanitize_key((string) $request->get_param('reason'));
		if (! isset($reasons[$reason])) {
			return new WP_Error('txla_review_report_reason', __('Please choose a reason for this report.', 'tx-law-advisor'), array('status' => 400));
		}

		$details = wp_strip_all_tags((string) $request->get_param('details'));
		if (mb_strlen($details) > 2000) {
			$details = mb_substr($details, 0, 2000);
		}

		$user_id        = get_current_user_id();
		$reporter_name  = sanitize_text_field((string) $request->get_param('reporter_name'));
		$reporter_email = sanitize_email((string) $request->get_param('reporter_email'));

		if ($user_id) {
			$user = wp_get_current_user();
			$reporter_name  = $reporter_name ?: $user->display_name;
			$reporter_email = $reporter_email ?: $user->user_email;
		}

		global $wpdb;
		$table = TXLA_Utils::table('review_reports');
		$inserted = $wpdb->insert(
			$table,
			array(
				'comment_id'       => $comment_id,
				'post_id'          => (int) $comment->comment_post_ID,
				'reporter_user_id' => (int) $user_id,
				'reporter_name'    => $reporter_name,
				'reporter_email'   => $reporter_email,
				'reason'           => $reason,
				'details'          => $details,
				'status'           => 'open',
				'ip'               => $this->client_ip(),
				'user_agent'       => isset($_SERVER['HTTP_USER_AGENT']) ? substr(sanitize_text_field(wp_unslash($_SERVER['HTTP_USER_AGENT'])), 0, 255) : '',
				'created_at'       => current_time('mysql', true),
			),
			array('%d', '%d', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s')
		);

		if (! $inserted) {
			return new WP_Error('txla_review_report_failed', __('Could not submit report.', 'tx-law-advisor'), array('status' => 500));
		}

		// Optional admin notification — keeps moderators in the loop without
		// requiring them to refresh wp-admin.
		if (! empty($settings['review_report_admin_notify'])) {
			$admin_email = get_option('admin_email');
			if ($admin_email) {
				$post_title = get_the_title((int) $comment->comment_post_ID);
				$reasons    = TXLA_Utils::review_report_reasons();
				wp_mail(
					$admin_email,
					sprintf(
						/* translators: %s firm/post title */
						__('[TX Law Advisor] Review reported on %s', 'tx-law-advisor'),
						$post_title
					),
					sprintf(
						"A site review was reported.\n\nFirm: %s\nReason: %s\nReporter: %s\n\nReview excerpt:\n%s\n\nDetails from reporter:\n%s\n\nReview reports: %s",
						$post_title,
						$reasons[$reason] ?? $reason,
						$reporter_name ? $reporter_name . ' <' . $reporter_email . '>' : ($reporter_email ?: __('(anonymous)', 'tx-law-advisor')),
						wp_strip_all_tags($comment->comment_content),
						$details ?: __('(none provided)', 'tx-law-advisor'),
						admin_url('admin.php?page=txla-review-reports')
					)
				);
			}
		}

		return rest_ensure_response(array('success' => true));
	}

	/**
	 * Resends the email verification link. Always returns success-shaped data so
	 * the endpoint can't be used as an account-existence oracle.
	 */
	public function resend_verification_email(WP_REST_Request $request) {
		$throttle = $this->throttle('resend_verification', 3, 30 * MINUTE_IN_SECONDS);
		if (is_wp_error($throttle)) {
			return $throttle;
		}

		$email = sanitize_email((string) $request->get_param('email'));
		if (! $email || ! is_email($email)) {
			return new WP_Error('txla_resend_invalid_email', __('Please provide a valid email address.', 'tx-law-advisor'), array('status' => 400));
		}

		$user = get_user_by('email', $email);
		if ($user && ! TXLA_Utils::user_email_is_verified((int) $user->ID)) {
			TXLA_Utils::send_email_verification((int) $user->ID);
		}

		return rest_ensure_response(array(
			'success' => true,
			'message' => __('If an unverified account matches that email, we just sent a fresh confirmation link.', 'tx-law-advisor'),
		));
	}

	/**
	 * Step 1 of the password-reset flow — accept an email address and trigger
	 * the WordPress core `retrieve_password` routine. Always returns a
	 * success-shaped response so the endpoint can't be used as an
	 * account-existence oracle. Rate-limited per IP to slow down enumeration.
	 */
	public function request_password_reset(WP_REST_Request $request) {
		$throttle = $this->throttle('password_reset_request', 5, 30 * MINUTE_IN_SECONDS);
		if (is_wp_error($throttle)) {
			return $throttle;
		}

		$turnstile = TXLA_Utils::verify_turnstile(
			(string) $request->get_param('cf_turnstile_token'),
			$this->client_ip()
		);
		if (is_wp_error($turnstile)) {
			return $turnstile;
		}

		$email = sanitize_email((string) $request->get_param('email'));
		if (! $email || ! is_email($email)) {
			return new WP_Error('txla_pw_invalid_email', __('Please provide a valid email address.', 'tx-law-advisor'), array('status' => 400));
		}

		$user = get_user_by('email', $email);
		if ($user instanceof WP_User) {
			// retrieve_password() handles key generation, email body filters
			// (which we've already rewritten to point at our front-end page),
			// and dispatch. We intentionally ignore its return so the response
			// shape doesn't leak whether the email exists.
			$result = retrieve_password($user->user_login);
			if (is_wp_error($result)) {
				// Surface explicit "blocked" / "no rest" errors so the user
				// understands why no email arrived. Generic failures (e.g.
				// SMTP) are swallowed because the user can't act on them.
				$code = $result->get_error_code();
				if (in_array($code, array('retrieve_password_email_failure', 'no_password_reset'), true)) {
					return new WP_Error('txla_pw_send_failed', __('We could not send the reset email. Please contact support.', 'tx-law-advisor'), array('status' => 500));
				}
			}
		}

		return rest_ensure_response(array(
			'success' => true,
			'message' => __('If an account matches that email, we just sent a password-reset link. Check your inbox (and spam folder) in the next few minutes.', 'tx-law-advisor'),
		));
	}

	/**
	 * Step 2 (optional) — verify a reset key without consuming it. Used so
	 * the front-end can show a friendly "this link expired" message instead
	 * of letting the user fill out the new-password form and then fail.
	 */
	public function validate_password_reset_key(WP_REST_Request $request) {
		$key   = sanitize_text_field((string) $request->get_param('key'));
		$login = sanitize_text_field((string) $request->get_param('login'));

		if ('' === $key || '' === $login) {
			return new WP_Error('txla_pw_missing_key', __('Missing reset token.', 'tx-law-advisor'), array('status' => 400));
		}

		$user = check_password_reset_key($key, $login);
		if (is_wp_error($user)) {
			return new WP_Error(
				$user->get_error_code(),
				__('This password reset link is invalid or has expired. Please request a new one.', 'tx-law-advisor'),
				array('status' => 410)
			);
		}

		return rest_ensure_response(array(
			'success' => true,
			'login'   => $user instanceof WP_User ? $user->user_login : $login,
		));
	}

	/**
	 * Step 3 — consume the reset key, set the new password, and (optionally)
	 * sign the user in so they don't have to type their fresh password again.
	 */
	public function complete_password_reset(WP_REST_Request $request) {
		$throttle = $this->throttle('password_reset_complete', 10, 30 * MINUTE_IN_SECONDS);
		if (is_wp_error($throttle)) {
			return $throttle;
		}

		$key      = sanitize_text_field((string) $request->get_param('key'));
		$login    = sanitize_text_field((string) $request->get_param('login'));
		$password = (string) $request->get_param('password');
		$confirm  = (string) $request->get_param('password_confirm');

		if ('' === $key || '' === $login) {
			return new WP_Error('txla_pw_missing_key', __('Missing reset token. Please use the link from your email.', 'tx-law-advisor'), array('status' => 400));
		}

		if ('' === $password || strlen($password) < 8) {
			return new WP_Error('txla_pw_weak', __('Choose a password that is at least 8 characters long.', 'tx-law-advisor'), array('status' => 400));
		}

		if ($confirm !== '' && $password !== $confirm) {
			return new WP_Error('txla_pw_mismatch', __('The two passwords do not match.', 'tx-law-advisor'), array('status' => 400));
		}

		$user = check_password_reset_key($key, $login);
		if (is_wp_error($user)) {
			return new WP_Error(
				'txla_pw_invalid_key',
				__('This password reset link is invalid or has expired. Please request a new one.', 'tx-law-advisor'),
				array('status' => 410)
			);
		}

		// reset_password() takes care of the actual update + sessions clearing.
		reset_password($user, $password);

		// Sign the user in straight away so the success state can deep-link to
		// their account. If anything goes wrong we still consider the reset
		// successful — they can sign in from the login page.
		$signed_in = wp_signon(
			array(
				'user_login'    => $user->user_login,
				'user_password' => $password,
				'remember'      => true,
			),
			is_ssl()
		);

		// If email verification is required and the user hasn't confirmed,
		// undo the auto sign-in but still report success on the reset itself —
		// they can verify, then sign in normally.
		if (! is_wp_error($signed_in)
			&& TXLA_Utils::email_verification_required()
			&& ! TXLA_Utils::user_email_is_verified((int) $user->ID)) {
			wp_logout();
			$signed_in = new WP_Error('txla_email_unverified', '');
		}

		$redirect = is_wp_error($signed_in) ? TXLA_Utils::login_url() : TXLA_Utils::account_url();

		return rest_ensure_response(array(
			'success'   => true,
			'signed_in' => ! is_wp_error($signed_in),
			'redirect'  => $redirect,
			'message'   => is_wp_error($signed_in)
				? __('Your password has been updated. Please sign in with your new password.', 'tx-law-advisor')
				: __('Your password has been updated. Redirecting you to your account…', 'tx-law-advisor'),
		));
	}

	public function submit_review(WP_REST_Request $request) {
		$post_id = (int) $request->get_param('attorney_id');
		$rating  = max(1, min(5, (int) $request->get_param('rating')));
		$content = wp_kses_post((string) $request->get_param('content'));
		$email   = sanitize_email((string) $request->get_param('email'));
		$name    = sanitize_text_field((string) $request->get_param('name'));

		// Honeypot: real users never fill this field; bots almost always do.
		if ('' !== trim((string) $request->get_param('website'))) {
			return rest_ensure_response(array('success' => true, 'comment_id' => 0));
		}

		// Render-time guard: fail submissions that arrive too quickly (likely bot).
		$rendered_at = (int) $request->get_param('rendered_at');
		if ($rendered_at > 0 && (time() - $rendered_at) < 4) {
			return new WP_Error('txla_review_too_fast', __('Please take a moment to write your review.', 'tx-law-advisor'), array('status' => 400));
		}

		if (! $post_id || 'txla_attorney' !== get_post_type($post_id)) {
			return new WP_Error('txla_invalid_attorney', __('Invalid attorney profile.', 'tx-law-advisor'), array('status' => 404));
		}

		if (! $content || strlen(wp_strip_all_tags($content)) < 10) {
			return new WP_Error('txla_review_empty', __('Please write at least a short review.', 'tx-law-advisor'), array('status' => 400));
		}

		$duplicate_check = $this->find_existing_review($post_id, $email);
		if ($duplicate_check) {
			return new WP_Error('txla_duplicate_review', __('Only one review per person is allowed for each attorney.', 'tx-law-advisor'), array('status' => 409));
		}

		$is_logged_in = is_user_logged_in();

		if ($is_logged_in) {
			$user    = wp_get_current_user();
			$name    = $name ?: $user->display_name;
			$email   = $email ?: $user->user_email;
			$user_id = $user->ID;
		} else {
			$user_id = 0;
			if (! $email || ! $name) {
				return new WP_Error('txla_guest_review_fields', __('Name and email are required for guest reviews.', 'tx-law-advisor'), array('status' => 400));
			}
		}

		$ip         = $this->client_ip();
		$user_agent = isset($_SERVER['HTTP_USER_AGENT']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_USER_AGENT'])) : '';

		// Logged-in subscribers + admins auto-approve; everyone else lands in moderation.
		$auto_approve = $is_logged_in && (user_can($user_id, 'manage_options') || user_can($user_id, 'txla_attorney_owner'));

		// WordPress disallowed-comments / blocklist hook — respect it for both states.
		if (function_exists('wp_check_comment_disallowed_list')) {
			$flagged = wp_check_comment_disallowed_list($name, $email, '', $content, $ip, $user_agent);
			if ($flagged) {
				$auto_approve = false;
			}
		}

		$comment_id = wp_insert_comment(
			array(
				'comment_post_ID'      => $post_id,
				'comment_type'         => 'txla_review',
				'comment_content'      => $content,
				'comment_author'       => $name,
				'comment_author_email' => $email,
				'comment_author_IP'    => $ip,
				'comment_agent'        => $user_agent,
				'user_id'              => $user_id,
				'comment_approved'     => $auto_approve ? 1 : 0,
			)
		);

		if (! $comment_id) {
			return new WP_Error('txla_review_failed', __('Could not save review.', 'tx-law-advisor'), array('status' => 500));
		}

		update_comment_meta($comment_id, 'txla_star_rating', $rating);
		update_comment_meta($comment_id, 'txla_reviewer_hash', $this->reviewer_hash($email));

		if ($auto_approve) {
			TXLA_Utils::recalculate_review_aggregates($post_id);
			TXLA_Utils::clear_directory_cache();
		}

		return rest_ensure_response(array(
			'success'    => true,
			'comment_id' => $comment_id,
			'pending'    => ! $auto_approve,
			'message'    => $auto_approve
				? __('Review published.', 'tx-law-advisor')
				: __('Thanks! Your review will appear once a moderator approves it.', 'tx-law-advisor'),
		));
	}

	public function create_checkout(WP_REST_Request $request) {
		$post_id      = (int) $request->get_param('attorney_id');
		$product_type = sanitize_key((string) $request->get_param('product_type'));
		$payload      = array(
			'placement'    => sanitize_text_field((string) $request->get_param('placement')),
			'amount_cents' => (int) $request->get_param('amount_cents'),
			'tier'         => sanitize_key((string) ($request->get_param('tier') ?: 'standard')),
			'interval'     => sanitize_key((string) ($request->get_param('interval') ?: 'monthly')),
		);

		$result = TXLA_Billing::create_checkout_session($post_id, $product_type, $payload);
		return is_wp_error($result) ? $result : rest_ensure_response($result);
	}

	/**
	 * Save the firm/law-office name on a claimed attorney profile. Subscribed
	 * + claimed only (we reuse user_can_manage_profile for the gate).
	 */
	public function update_profile_firm_name(WP_REST_Request $request) {
		$post_id = (int) $request->get_param('attorney_id');
		if (! TXLA_Utils::user_can_manage_profile($post_id)) {
			return new WP_Error('txla_edit_forbidden', __('You are not allowed to edit this profile.', 'tx-law-advisor'), array('status' => 403));
		}
		$firm_name = sanitize_text_field((string) $request->get_param('firm_name'));
		update_post_meta($post_id, 'firm_name', $firm_name);
		TXLA_Utils::clear_directory_cache();
		return rest_ensure_response(array('success' => true));
	}

	/**
	 * Save one resume section (work_experience | honors | associations |
	 * education | publications) — subscribed attorneys only.
	 */
	public function update_profile_resume(WP_REST_Request $request) {
		$post_id = (int) $request->get_param('attorney_id');
		$section = sanitize_key((string) $request->get_param('section'));

		if (! TXLA_Utils::user_can_manage_profile($post_id)) {
			return new WP_Error('txla_edit_forbidden', __('You are not allowed to edit this profile.', 'tx-law-advisor'), array('status' => 403));
		}

		if (! TXLA_Utils::attorney_has_active_engagement($post_id, get_current_user_id())) {
			return new WP_Error(
				'txla_resume_subscription_required',
				__('Adding biography sections requires an active Standard ($30/mo) or Featured subscription.', 'tx-law-advisor'),
				array('status' => 402, 'subscribe_url' => get_permalink($post_id))
			);
		}

		$rows_raw = $request->get_param('rows');
		if (is_string($rows_raw) && '' !== $rows_raw) {
			$decoded = json_decode($rows_raw, true);
			$rows_raw = is_array($decoded) ? $decoded : array();
		}
		if (! is_array($rows_raw)) {
			$rows_raw = array();
		}

		TXLA_Utils::set_attorney_resume_section($post_id, $section, $rows_raw);

		return rest_ensure_response(array(
			'success' => true,
			'section' => $section,
			'rows'    => TXLA_Utils::get_attorney_resume_section($post_id, $section),
		));
	}

	public function update_profile(WP_REST_Request $request) {
		// JSON saves use the REST body; multipart FormData populates $_POST in PHP.
		if (! empty($_POST) && is_array($_POST)) {
			if (isset($_POST['attorney_id'])) {
				$request->set_param('attorney_id', (int) wp_unslash($_POST['attorney_id']));
			}
			foreach (array('editable_about', 'phone', 'site', 'firm_name', 'texas_bar_profile_url', 'tbls_profile_url') as $key) {
				if (array_key_exists($key, $_POST)) {
					$request->set_param($key, wp_unslash($_POST[ $key ]));
				}
			}
			if (array_key_exists('practice_areas', $_POST)) {
				$request->set_param('practice_areas', wp_unslash($_POST['practice_areas']));
			}
		}

		$post_id = (int) $request->get_param('attorney_id');

		if (! TXLA_Utils::user_can_manage_profile($post_id)) {
			return new WP_Error('txla_edit_forbidden', __('You are not allowed to edit this profile.', 'tx-law-advisor'), array('status' => 403));
		}

		$about                 = wp_kses_post((string) $request->get_param('editable_about'));
		$phone                 = sanitize_text_field((string) $request->get_param('phone'));
		$site                  = esc_url_raw((string) $request->get_param('site'));
		$firm_name             = sanitize_text_field((string) $request->get_param('firm_name'));
		$texas_bar_profile_url = esc_url_raw((string) $request->get_param('texas_bar_profile_url'));
		$tbls_profile_url      = esc_url_raw((string) $request->get_param('tbls_profile_url'));
		$practice_areas        = $request->get_param('practice_areas');
		if (is_string($practice_areas) && '' !== $practice_areas) {
			$decoded = json_decode($practice_areas, true);
			$practice_areas = is_array($decoded) ? $decoded : array();
		}

		update_post_meta($post_id, 'editable_about', $about);

		// Keep the canonical WordPress post body in sync with the front-end
		// rich-text editor so admins editing the post in wp-admin see (and
		// can edit) the same bio that visitors see. We only mirror the value
		// when the request actually carried `editable_about` — silent skips
		// (e.g. older forms that don't include this field) leave the body
		// untouched.
		if ($request->has_param('editable_about') || isset($_POST['editable_about'])) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			wp_update_post(array(
				'ID'           => $post_id,
				'post_content' => $about,
			));
		}

		if ($phone) {
			update_post_meta($post_id, 'phone', $phone);
		}

		if ($site) {
			update_post_meta($post_id, 'site', $site);
		}

		// Save firm name even if empty so users can clear a stale value. If it
		// was never sent (older form), leave the existing meta untouched.
		if ($request->has_param('firm_name') || (isset($_POST['firm_name']))) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			update_post_meta($post_id, 'firm_name', $firm_name);
		}

		// Profile URL fields — same rule as firm_name: write only when the
		// request actually included the key (so older clients don't blank the
		// values), but allow saving an empty string when explicitly cleared.
		if ($request->has_param('texas_bar_profile_url') || isset($_POST['texas_bar_profile_url'])) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			update_post_meta($post_id, 'texas_bar_profile_url', $texas_bar_profile_url);
		}
		if ($request->has_param('tbls_profile_url') || isset($_POST['tbls_profile_url'])) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			update_post_meta($post_id, 'tbls_profile_url', $tbls_profile_url);
		}

		if (is_array($practice_areas)) {
			$term_ids = array_map('intval', $practice_areas);
			wp_set_post_terms($post_id, $term_ids, 'txla_practice_area', false);
		}

		$this->handle_profile_uploads($post_id);
		TXLA_Utils::clear_directory_cache();

		return rest_ensure_response(array('success' => true));
	}

	public function handle_webhook(WP_REST_Request $request) {
		$signature = (string) $request->get_header('stripe-signature');
		$payload   = $request->get_body();
		$result    = TXLA_Billing::handle_webhook($payload, $signature);

		return is_wp_error($result) ? $result : rest_ensure_response($result);
	}

	public function register_account(WP_REST_Request $request) {
		$settings = TXLA_Utils::get_settings();
		if (empty($settings['enable_registration'])) {
			return new WP_Error('txla_registration_disabled', __('Self-serve registration is disabled.', 'tx-law-advisor'), array('status' => 403));
		}

		if (is_user_logged_in()) {
			return new WP_Error('txla_already_logged_in', __('You are already signed in.', 'tx-law-advisor'), array('status' => 400));
		}

		$throttle = $this->throttle('register', 5, 10 * MINUTE_IN_SECONDS);
		if (is_wp_error($throttle)) {
			return $throttle;
		}

		// Cloudflare Turnstile gate (front-end bot challenge).
		$turnstile = TXLA_Utils::verify_turnstile(
			(string) $request->get_param('cf_turnstile_token'),
			$this->client_ip()
		);
		if (is_wp_error($turnstile)) {
			return $turnstile;
		}

		$display_name = sanitize_text_field((string) $request->get_param('display_name'));
		$email        = sanitize_email((string) $request->get_param('email'));
		$password     = (string) $request->get_param('password');
		$bar_number   = sanitize_text_field((string) $request->get_param('bar_number'));
		$firm_name    = sanitize_text_field((string) $request->get_param('firm_name'));
		$city         = sanitize_text_field((string) $request->get_param('city'));
		$state        = strtoupper(sanitize_text_field((string) $request->get_param('state')));
		$account_type = sanitize_key((string) $request->get_param('account_type'));
		if (! in_array($account_type, array('member', 'attorney'), true)) {
			$account_type = 'member';
		}

		if (! $display_name || ! $email || ! $password) {
			return new WP_Error('txla_register_missing', __('Name, email, and password are required.', 'tx-law-advisor'), array('status' => 400));
		}

		if (! is_email($email)) {
			return new WP_Error('txla_register_invalid_email', __('Please provide a valid email address.', 'tx-law-advisor'), array('status' => 400));
		}

		if (strlen($password) < 10) {
			return new WP_Error('txla_register_weak_password', __('Password must be at least 10 characters.', 'tx-law-advisor'), array('status' => 400));
		}

		if (! $city || ! $state) {
			return new WP_Error('txla_register_missing_location', __('City and state are required.', 'tx-law-advisor'), array('status' => 400));
		}

		if ('attorney' === $account_type && ! $bar_number) {
			return new WP_Error('txla_register_bar_required', __('Texas bar number is required for attorney accounts.', 'tx-law-advisor'), array('status' => 400));
		}

		if (email_exists($email) || username_exists($email)) {
			return new WP_Error('txla_register_exists', __('An account with that email already exists. Please log in.', 'tx-law-advisor'), array('status' => 409));
		}

		$user_id = wp_create_user($email, $password, $email);
		if (is_wp_error($user_id)) {
			return $user_id;
		}

		// Role assignment: members get the public-facing txla_member role;
		// attorneys keep the default "subscriber" until they claim a profile
		// and an admin upgrades them to txla_attorney_owner — exactly how the
		// onboarding flow worked previously.
		if ('member' === $account_type) {
			$user_obj = new WP_User($user_id);
			$user_obj->set_role('txla_member');
		}

		wp_update_user(array(
			'ID'           => $user_id,
			'display_name' => $display_name,
			'first_name'   => $display_name,
		));

		if ($bar_number) {
			update_user_meta($user_id, 'txla_bar_number', $bar_number);
		}

		if ($firm_name) {
			update_user_meta($user_id, 'txla_firm_name', $firm_name);
		}

		update_user_meta($user_id, 'txla_account_type', $account_type);
		update_user_meta($user_id, 'txla_city', $city);
		update_user_meta($user_id, 'txla_state', $state);
		update_user_meta($user_id, 'txla_registered_at', current_time('mysql', true));

		$user = get_userdata($user_id);

		// Email verification gate: when on, hold the new account in an unverified
		// state, dispatch the confirmation email, and DO NOT issue an auth cookie.
		// The user clicks the link in the email which signs them in via the init
		// handler in TXLA_Plugin::maybe_handle_email_verification().
		if (TXLA_Utils::email_verification_required()) {
			update_user_meta($user_id, 'txla_email_verified', 0);
			TXLA_Utils::send_email_verification($user_id);

			do_action('txla_user_registered', $user_id);

			return rest_ensure_response(array(
				'success'              => true,
				'user_id'              => $user_id,
				'pending_verification' => true,
				'email'                => $email,
				'message'              => __('Account created. Check your email for a confirmation link to finish signing in.', 'tx-law-advisor'),
			));
		}

		// Email verification disabled — original behavior, sign the user in immediately.
		update_user_meta($user_id, 'txla_email_verified', 1);

		wp_set_current_user($user_id);
		wp_set_auth_cookie($user_id, true, is_ssl());

		if ($user) {
			do_action('wp_login', $user->user_login, $user);
		}

		do_action('txla_user_registered', $user_id);

		return rest_ensure_response(array(
			'success'  => true,
			'user_id'  => $user_id,
			'redirect' => TXLA_Utils::account_url(),
		));
	}

	public function login_account(WP_REST_Request $request) {
		if (is_user_logged_in()) {
			return rest_ensure_response(array('success' => true, 'redirect' => TXLA_Utils::account_url()));
		}

		$throttle = $this->throttle('login', 8, 10 * MINUTE_IN_SECONDS);
		if (is_wp_error($throttle)) {
			return $throttle;
		}

		$turnstile = TXLA_Utils::verify_turnstile(
			(string) $request->get_param('cf_turnstile_token'),
			$this->client_ip()
		);
		if (is_wp_error($turnstile)) {
			return $turnstile;
		}

		$email    = sanitize_email((string) $request->get_param('email'));
		$password = (string) $request->get_param('password');
		$remember = (bool) $request->get_param('remember');

		if (! $email || ! $password) {
			return new WP_Error('txla_login_missing', __('Email and password are required.', 'tx-law-advisor'), array('status' => 400));
		}

		$user = wp_signon(
			array(
				'user_login'    => $email,
				'user_password' => $password,
				'remember'      => $remember,
			),
			is_ssl()
		);

		if (is_wp_error($user)) {
			return new WP_Error('txla_login_failed', __('Invalid email or password.', 'tx-law-advisor'), array('status' => 401));
		}

		// Block sign-in for accounts that haven't confirmed their email yet. We
		// successfully authenticated above so we know the password is correct;
		// reverse the auth cookie + current-user state and surface a recoverable
		// error so the front-end can offer "resend verification email".
		if (TXLA_Utils::email_verification_required() && ! TXLA_Utils::user_email_is_verified((int) $user->ID)) {
			wp_logout();
			return new WP_Error(
				'txla_email_unverified',
				__('Please confirm your email address before signing in. Check your inbox for the verification link.', 'tx-law-advisor'),
				array(
					'status' => 403,
					'email'  => $user->user_email,
				)
			);
		}

		return rest_ensure_response(array(
			'success'  => true,
			'user_id'  => (int) $user->ID,
			'redirect' => TXLA_Utils::account_url(),
		));
	}

	public function create_billing_portal(WP_REST_Request $request) {
		$return_url = esc_url_raw((string) $request->get_param('return_url')) ?: TXLA_Utils::account_url();
		$result     = TXLA_Billing::create_billing_portal_session(get_current_user_id(), $return_url);

		return is_wp_error($result) ? $result : rest_ensure_response($result);
	}

	public function search_claim_targets(WP_REST_Request $request) {
		$search = TXLA_Utils::normalize_text((string) $request->get_param('search'));

		if (strlen($search) < 3) {
			return rest_ensure_response(array('items' => array()));
		}

		$query = new WP_Query(
			array(
				'post_type'              => 'txla_attorney',
				'post_status'            => 'publish',
				'posts_per_page'         => 25,
				'fields'                 => 'ids',
				'no_found_rows'          => true,
				'update_post_meta_cache' => true,
				'update_post_term_cache' => false,
				's'                      => $search,
			)
		);

		$ids = array_map('intval', $query->posts);

		if (empty($ids)) {
			$query = new WP_Query(
				array(
					'post_type'              => 'txla_attorney',
					'post_status'            => 'publish',
					'posts_per_page'         => 50,
					'fields'                 => 'ids',
					'no_found_rows'          => true,
					'update_post_meta_cache' => true,
					'update_post_term_cache' => false,
					'meta_query'             => array(
						'relation' => 'OR',
						array('key' => 'city', 'value' => $search, 'compare' => 'LIKE'),
						array('key' => 'phone', 'value' => $search, 'compare' => 'LIKE'),
						array('key' => 'postal_code', 'value' => $search, 'compare' => 'LIKE'),
						array('key' => 'place_id', 'value' => $search, 'compare' => 'LIKE'),
					),
				)
			);
			$ids = array_map('intval', $query->posts);
		}

		$items = array_map(
			static function ($post_id) {
				return array(
					'id'           => $post_id,
					'name'         => get_the_title($post_id),
					'permalink'    => get_permalink($post_id),
					'city'         => (string) get_post_meta($post_id, 'city', true),
					'state'        => (string) get_post_meta($post_id, 'state', true),
					'phone'        => (string) get_post_meta($post_id, 'phone', true),
					'claim_status' => (string) get_post_meta($post_id, 'claim_status', true) ?: 'unclaimed',
					'address'      => (string) get_post_meta($post_id, 'full_address', true),
				);
			},
			$ids
		);

		return rest_ensure_response(array('items' => $items));
	}

	/**
	 * POST /inquiry — public lead capture endpoint with rate limit, honeypot,
	 * render-time guard, ACR consent, and minimum content length.
	 */
	public function submit_inquiry(WP_REST_Request $request) {
		if (! TXLA_Utils::inquiry_form_enabled()) {
			return new WP_Error('txla_inquiry_disabled', __('Inquiries are not currently being accepted.', 'tx-law-advisor'), array('status' => 403));
		}

		$throttle = $this->throttle('inquiry', 5, 10 * MINUTE_IN_SECONDS);
		if (is_wp_error($throttle)) {
			return $throttle;
		}

		// Honeypot — if filled, lie back with a success response so the bot doesn't retry.
		$website = (string) $request->get_param('website');
		if ('' !== trim($website)) {
			return rest_ensure_response(array(
				'success' => true,
				'message' => __('Thanks — your inquiry was received.', 'tx-law-advisor'),
			));
		}

		// Render-time guard — reject submissions faster than 4 seconds after page render.
		$rendered_at = (int) $request->get_param('rendered_at');
		if ($rendered_at <= 0 || (time() - $rendered_at) < 4) {
			return new WP_Error('txla_too_fast', __('Please take a moment to review your inquiry before submitting.', 'tx-law-advisor'), array('status' => 400));
		}

		$attorney_id = (int) $request->get_param('attorney_id');
		if ($attorney_id <= 0 || 'txla_attorney' !== get_post_type($attorney_id)) {
			return new WP_Error('txla_invalid_attorney', __('That attorney profile could not be found.', 'tx-law-advisor'), array('status' => 404));
		}

		$consent = filter_var((string) $request->get_param('acr_consent'), FILTER_VALIDATE_BOOLEAN);
		if (! $consent) {
			return new WP_Error('txla_consent_required', __('Please confirm you understand that submitting this inquiry does not create an attorney-client relationship.', 'tx-law-advisor'), array('status' => 400));
		}

		$name    = sanitize_text_field((string) $request->get_param('name'));
		$email   = sanitize_email((string) $request->get_param('email'));
		$phone   = sanitize_text_field((string) $request->get_param('phone'));
		$message = wp_kses_post((string) $request->get_param('message'));

		if ('' === $name || '' === $email || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
			return new WP_Error('txla_inquiry_invalid', __('Please provide your name and a valid email address.', 'tx-law-advisor'), array('status' => 400));
		}
		if (mb_strlen(wp_strip_all_tags($message)) < 25) {
			return new WP_Error('txla_inquiry_short', __('Please describe what you need help with — at least 25 characters.', 'tx-law-advisor'), array('status' => 400));
		}

		$id = TXLA_Inquiry::create(array(
			'attorney_post_id' => $attorney_id,
			'claimant_user_id' => get_current_user_id(),
			'name'             => $name,
			'email'            => $email,
			'phone'            => $phone,
			'location'         => sanitize_text_field((string) $request->get_param('location')),
			'case_type'        => sanitize_text_field((string) $request->get_param('case_type')),
			'urgency'          => sanitize_key((string) $request->get_param('urgency')),
			'message'          => $message,
			'source'           => 'profile',
			'ip'               => $this->client_ip(),
			'user_agent'       => isset($_SERVER['HTTP_USER_AGENT']) ? sanitize_text_field((string) wp_unslash($_SERVER['HTTP_USER_AGENT'])) : '',
		));

		if (! $id) {
			return new WP_Error('txla_inquiry_failed', __('We couldn\'t save your inquiry. Please try again.', 'tx-law-advisor'), array('status' => 500));
		}

		return rest_ensure_response(array(
			'success'    => true,
			'inquiry_id' => $id,
			'message'    => __('Your inquiry was sent. The firm will respond directly to your email; you\'ll also get a confirmation copy in a moment.', 'tx-law-advisor'),
		));
	}

	/**
	 * GET /inquiries — attorney-facing inbox. Owner of the claimed firm OR
	 * a manage_inquiries capability holder can read.
	 */
	public function list_inquiries(WP_REST_Request $request) {
		$attorney_id = (int) $request->get_param('attorney_id');
		if ($attorney_id <= 0) {
			$attorney_id = TXLA_Utils::find_attorney_for_user(get_current_user_id());
		}

		if (! $attorney_id) {
			return rest_ensure_response(array('rows' => array(), 'total' => 0, 'counts' => array()));
		}

		if (! $this->user_can_manage_inquiries($attorney_id)) {
			return new WP_Error('txla_forbidden', __('You are not allowed to view these inquiries.', 'tx-law-advisor'), array('status' => 403));
		}

		$status = sanitize_key((string) $request->get_param('status'));
		$result = TXLA_Inquiry::query(array(
			'post_id' => $attorney_id,
			'status'  => $status,
			'limit'   => max(1, min(50, (int) ($request->get_param('limit') ?: 25))),
			'offset'  => max(0, (int) $request->get_param('offset')),
		));

		// Strip privacy fields from the customer-facing response.
		$result['rows'] = array_map(static function ($row) {
			unset($row['ip'], $row['user_agent']);
			return $row;
		}, $result['rows']);

		$result['counts'] = TXLA_Inquiry::counts_for_attorney($attorney_id);

		return rest_ensure_response($result);
	}

	public function update_inquiry_status(WP_REST_Request $request) {
		$id      = (int) $request['id'];
		$inquiry = TXLA_Inquiry::get($id);

		if (! $inquiry) {
			return new WP_Error('txla_inquiry_missing', __('Inquiry not found.', 'tx-law-advisor'), array('status' => 404));
		}

		if (! $this->user_can_manage_inquiries((int) $inquiry['attorney_post_id'])) {
			return new WP_Error('txla_forbidden', __('You are not allowed to modify this inquiry.', 'tx-law-advisor'), array('status' => 403));
		}

		$status = sanitize_key((string) $request->get_param('status'));
		if (! TXLA_Inquiry::update_status($id, $status)) {
			return new WP_Error('txla_inquiry_invalid_status', __('Invalid status value.', 'tx-law-advisor'), array('status' => 400));
		}

		return rest_ensure_response(array('success' => true, 'status' => $status));
	}

	protected function user_can_manage_inquiries(int $attorney_post_id): bool {
		if (current_user_can('manage_options') || current_user_can('txla_manage_inquiries')) {
			return true;
		}

		$user_id    = get_current_user_id();
		$claimed_by = (int) get_post_meta($attorney_post_id, 'claimed_by_user_id', true);

		return $user_id && $user_id === $claimed_by;
	}

	protected function parse_filters(WP_REST_Request $request): array {
		$flags = array();
		foreach (array_keys(TXLA_Utils::flag_meta_keys()) as $slug) {
			$param = $request->get_param('flag_' . $slug);
			if (null !== $param && '' !== $param) {
				$flags[$slug] = filter_var($param, FILTER_VALIDATE_BOOLEAN);
			}
		}

		// Board certified is admin-verified, not the importer hint, so we filter on
		// the canonical meta directly.
		$board = $request->get_param('board_certified');

		return array(
			'practice_area'    => sanitize_title((string) $request->get_param('practice_area')),
			'search'           => sanitize_text_field((string) $request->get_param('search')),
			'featured_only'    => (bool) $request->get_param('featured_only'),
			'pro_only'         => (bool) $request->get_param('pro_only'),
			'board_certified'  => (null !== $board && '' !== $board) ? filter_var($board, FILTER_VALIDATE_BOOLEAN) : false,
			'flags'            => $flags,
		);
	}

	protected function query_attorneys(array $filters, int $limit = 0): array {
		// We used to gate the directory list on having a non-empty city / lat-lng /
		// full_address. That nested OR-of-AND meta_query produced incorrect joins on
		// some MariaDB versions and silently excluded valid TBLS rows whose city was
		// missing but whose phone + practice area were perfectly good directory data.
		// Every importer-touched row gets `claim_status` set ('unclaimed' by default),
		// so we use that as the "this is a real directory record, not a ghost post"
		// gate instead — cheap, single meta condition, no nested logic.
		$meta_query = array(
			'relation' => 'AND',
			array(
				'key'     => 'claim_status',
				'compare' => 'EXISTS',
			),
		);

		// Boolean flag filters: only apply when explicitly true so a "false"
		// param doesn't penalize attorneys whose import row was missing the column.
		$flag_keys = TXLA_Utils::flag_meta_keys();
		foreach (($filters['flags'] ?? array()) as $slug => $on) {
			if (! $on || ! isset($flag_keys[$slug])) {
				continue;
			}
			$meta_query[] = array(
				'key'   => $flag_keys[$slug],
				'value' => '1',
			);
		}

		if (! empty($filters['board_certified'])) {
			$meta_query[] = array(
				'key'     => 'board_certifications',
				'compare' => 'EXISTS',
			);
			$meta_query[] = array(
				'key'     => 'board_certifications',
				'value'   => 'a:0:{}',
				'compare' => '!=',
			);
		}

		$args = array(
			'post_type'              => 'txla_attorney',
			'post_status'            => 'publish',
			'posts_per_page'         => $limit > 0 ? $limit : -1,
			'fields'                 => 'ids',
			'no_found_rows'          => true,
			'update_post_meta_cache' => true,
			'update_post_term_cache' => true,
			'meta_query'             => $meta_query,
		);

		if (! empty($filters['practice_area'])) {
			$args['tax_query'] = array(
				array(
					'taxonomy' => 'txla_practice_area',
					'field'    => 'slug',
					'terms'    => array($filters['practice_area']),
				),
			);
		}

		$query = new WP_Query($args);
		$ids   = array_map('intval', $query->posts);

		if (! empty($filters['search'])) {
			$needle = TXLA_Utils::normalize_text($filters['search']);
			$ids    = array_values(
				array_filter(
					$ids,
					static function ($post_id) use ($needle) {
						$haystack = implode(
							' ',
							array(
								get_the_title($post_id),
								get_post_meta($post_id, 'city', true),
								get_post_meta($post_id, 'postal_code', true),
								get_post_meta($post_id, 'phone', true),
							)
						);

						return str_contains(TXLA_Utils::normalize_text($haystack), $needle);
					}
				)
			);
		}

		if (! empty($filters['featured_only'])) {
			$ids = array_values(array_filter($ids, array('TXLA_Utils', 'is_featured_active')));
		}

		if (! empty($filters['pro_only'])) {
			$ids = array_values(array_filter($ids, static function ($post_id) {
				return 'pro' === TXLA_Utils::current_tier((int) $post_id);
			}));
		}

		usort(
			$ids,
			static function ($a, $b) {
				// Pro tier > Featured > Standard active > unsubscribed, then rating,
				// then review count, then alphabetical title.
				$rank = static function (int $post_id): int {
					$tier = TXLA_Utils::current_tier($post_id);
					if ('pro' === $tier) return 4;
					if (TXLA_Utils::is_featured_active($post_id)) return 3;
					if ('standard' === $tier) return 2;
					if ('approved' === (string) get_post_meta($post_id, 'claim_status', true)) return 1;
					return 0;
				};

				$a_rank = $rank($a);
				$b_rank = $rank($b);

				if ($a_rank !== $b_rank) {
					return $b_rank <=> $a_rank;
				}

				$a_rating = TXLA_Utils::public_rating_data($a);
				$b_rating = TXLA_Utils::public_rating_data($b);

				if ($a_rating['sort_rating'] !== $b_rating['sort_rating']) {
					return $b_rating['sort_rating'] <=> $a_rating['sort_rating'];
				}

				if ($a_rating['sort_reviews'] !== $b_rating['sort_reviews']) {
					return $b_rating['sort_reviews'] <=> $a_rating['sort_reviews'];
				}

				return strcasecmp(get_the_title($a), get_the_title($b));
			}
		);

		return $ids;
	}

	protected function store_private_credentials(array $credentials, int $post_id, int $user_id) {
		$max_files       = 5;
		$max_bytes       = 8 * 1024 * 1024;          // 8 MB per file
		$max_payload     = 12 * 1024 * 1024;         // 12 MB base64 ceiling per item
		$max_total_bytes = 24 * 1024 * 1024;         // 24 MB total per submission

		if (count($credentials) > $max_files) {
			return new WP_Error(
				'txla_too_many_uploads',
				/* translators: %d: max files */
				sprintf(__('You can upload at most %d credential files at a time.', 'tx-law-advisor'), $max_files),
				array('status' => 413)
			);
		}

		$private_dir  = TXLA_Utils::get_private_upload_dir();
		$stored       = array();
		$running_size = 0;

		foreach ($credentials as $index => $credential) {
			$filename = sanitize_file_name((string) ($credential['filename'] ?? ('credential-' . $index . '.bin')));
			$data     = (string) ($credential['data'] ?? '');

			if (strlen($data) > $max_payload) {
				return new WP_Error('txla_upload_too_large', __('One of your files is too large. The limit is 8 MB.', 'tx-law-advisor'), array('status' => 413));
			}

			if (! preg_match('/^data:([a-zA-Z0-9\/\-\.\+]+);base64,(.*)$/', $data, $matches)) {
				return new WP_Error('txla_invalid_upload', __('Credential uploads must be base64 data URLs.', 'tx-law-advisor'), array('status' => 400));
			}

			$mime    = $matches[1];
			$binary  = base64_decode($matches[2], true);
			$allowed = array('application/pdf', 'image/jpeg', 'image/png');

			if (false === $binary || ! in_array($mime, $allowed, true)) {
				return new WP_Error('txla_invalid_file_type', __('Only PDF, JPG, and PNG uploads are allowed.', 'tx-law-advisor'), array('status' => 400));
			}

			$size = strlen($binary);
			if ($size > $max_bytes) {
				return new WP_Error('txla_upload_too_large', __('One of your files is too large. The limit is 8 MB.', 'tx-law-advisor'), array('status' => 413));
			}

			$running_size += $size;
			if ($running_size > $max_total_bytes) {
				return new WP_Error('txla_upload_total_too_large', __('Total upload size exceeds the 24 MB limit.', 'tx-law-advisor'), array('status' => 413));
			}

			$destination = trailingslashit($private_dir['path']) . uniqid('claim-' . $user_id . '-' . $post_id . '-', true) . '-' . $filename;
			$written     = @file_put_contents($destination, $binary);

			if (false === $written) {
				return new WP_Error('txla_upload_write_failed', __('Could not save the credential file. Please try again.', 'tx-law-advisor'), array('status' => 500));
			}

			$stored[] = array(
				'path'     => $destination,
				'filename' => $filename,
				'mime'     => $mime,
				'size'     => $size,
			);
		}

		return $stored;
	}

	protected function append_claim_log(int $post_id, string $message): void {
		$existing   = get_post_meta($post_id, 'claim_audit_log', true);
		$existing   = is_array($existing) ? $existing : array();
		$existing[] = array(
			'timestamp' => current_time('mysql'),
			'message'   => $message,
		);
		update_post_meta($post_id, 'claim_audit_log', $existing);
	}

	protected function reviewer_hash(string $email): string {
		// Hash email only — IP-mixing previously let the same person re-review by switching networks
		// and blocked legitimate reviewers who shared a NAT (e.g., office wifi).
		return hash('sha256', strtolower(trim($email)));
	}

	protected function find_existing_review(int $post_id, string $email): int {
		if (is_user_logged_in()) {
			$existing = get_comments(
				array(
					'post_id' => $post_id,
					'user_id' => get_current_user_id(),
					'type'    => 'txla_review',
					'number'  => 1,
					'fields'  => 'ids',
				)
			);

			if ($existing) {
				return (int) $existing[0];
			}
		}

		if ($email) {
			$hash     = $this->reviewer_hash($email);
			$existing = get_comments(
				array(
					'post_id'    => $post_id,
					'type'       => 'txla_review',
					'number'     => 1,
					'fields'     => 'ids',
					'meta_query' => array(
						array(
							'key'   => 'txla_reviewer_hash',
							'value' => $hash,
						),
					),
				)
			);

			return $existing ? (int) $existing[0] : 0;
		}

		return 0;
	}

	/**
	 * Simple per-IP rolling-window throttle. Returns WP_Error 429 when the cap is hit.
	 *
	 * Public so subsystems (TXLA_QA, TXLA_Messaging) that share the rest helper
	 * shape can reuse the same rate-limiting infrastructure rather than each
	 * shipping their own slightly-different implementation.
	 */
	public function throttle(string $bucket, int $max_attempts, int $window_seconds) {
		$ip = $this->client_ip() ?: 'unknown';
		$key = 'txla_rl_' . $bucket . '_' . md5($ip);

		$attempts = (int) get_transient($key);
		if ($attempts >= $max_attempts) {
			return new WP_Error(
				'txla_rate_limited',
				__('Too many attempts. Please wait a few minutes and try again.', 'tx-law-advisor'),
				array('status' => 429)
			);
		}

		set_transient($key, $attempts + 1, $window_seconds);
		return true;
	}

	public function client_ip(): string {
		$candidates = array();

		if (! empty($_SERVER['HTTP_CF_CONNECTING_IP'])) {
			$candidates[] = $_SERVER['HTTP_CF_CONNECTING_IP'];
		}
		if (! empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
			$forwarded    = explode(',', (string) $_SERVER['HTTP_X_FORWARDED_FOR']);
			$candidates[] = trim((string) reset($forwarded));
		}
		if (! empty($_SERVER['REMOTE_ADDR'])) {
			$candidates[] = $_SERVER['REMOTE_ADDR'];
		}

		foreach ($candidates as $ip) {
			$ip = sanitize_text_field(wp_unslash((string) $ip));
			if (filter_var($ip, FILTER_VALIDATE_IP)) {
				return $ip;
			}
		}

		return '';
	}

	protected function handle_profile_uploads(int $post_id): void {
		if (empty($_FILES['logo']) || empty($_FILES['logo']['tmp_name'])) {
			return;
		}

		if (! is_uploaded_file((string) $_FILES['logo']['tmp_name'])) {
			return;
		}

		// Hard cap at 4 MB to keep memory + storage predictable.
		if ((int) ($_FILES['logo']['size'] ?? 0) > 4 * 1024 * 1024) {
			return;
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$allowed_mimes = array(
			'jpg|jpeg|jpe' => 'image/jpeg',
			'png'          => 'image/png',
			'webp'         => 'image/webp',
			'gif'          => 'image/gif',
		);

		$attachment_id = media_handle_upload(
			'logo',
			$post_id,
			array(),
			array(
				'mimes'     => $allowed_mimes,
				'test_form' => false,
			)
		);

		if (! is_wp_error($attachment_id)) {
			$attachment_id = (int) $attachment_id;
			update_post_meta($post_id, 'logo_attachment_id', $attachment_id);
			set_post_thumbnail($post_id, $attachment_id);
		}
	}
}
