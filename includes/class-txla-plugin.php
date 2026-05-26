<?php

if (! defined('ABSPATH')) {
	exit;
}

class TXLA_Plugin {
	protected TXLA_Rest $rest;
	protected TXLA_SEO $seo;

	public function __construct() {
		$this->rest = new TXLA_Rest();
		$this->seo  = new TXLA_SEO();
	}

	public function boot(): void {
		$this->seo->boot();

		add_action('init', array($this, 'load_textdomain'), 1);
		add_action('init', array($this, 'register_post_types'));
		add_action('init', array($this, 'register_taxonomy'));
		add_action('init', array($this, 'register_shortcodes'));
		add_action('add_meta_boxes', array($this, 'register_metaboxes'));
		add_action('save_post_txla_attorney', array($this, 'save_attorney_metaboxes'), 10, 2);
		add_action('admin_notices', array($this, 'render_attorney_link_admin_notices'));
		add_action('restrict_manage_posts', array($this, 'render_attorney_unlinked_filter'));
		add_action('pre_get_posts', array($this, 'maybe_filter_attorney_unlinked'));
		add_filter('manage_txla_attorney_posts_columns', array($this, 'attorney_admin_columns'));
		add_action('manage_txla_attorney_posts_custom_column', array($this, 'attorney_admin_column_value'), 10, 2);
		add_action('wp_footer', array($this, 'render_disclaimer_bar'), 9);
		add_action('rest_api_init', array($this->rest, 'register_routes'));
		add_action('wp_enqueue_scripts', array($this, 'enqueue_assets'), 99);
		add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_assets'));
		add_action('admin_menu', array($this, 'register_admin_menu'));
		add_action('admin_init', array($this, 'register_settings'));
		add_action('admin_post_txla_save_settings', array($this, 'handle_save_settings'));
		add_action('admin_post_txla_import', array($this, 'handle_import_action'));
		add_action('admin_post_txla_claim_action', array($this, 'handle_claim_action'));
		add_action('admin_action_txla_claim_action', array($this, 'handle_claim_action'));
		add_action('admin_post_txla_purchase_action', array($this, 'handle_purchase_action'));
		add_action('admin_action_txla_purchase_action', array($this, 'handle_purchase_action'));
		add_action('admin_post_txla_download_credential', array($this, 'handle_download_credential'));
		add_action('admin_action_txla_download_credential', array($this, 'handle_download_credential'));
		add_action('admin_post_txla_inquiry_status', array($this, 'handle_inquiry_status_action'));
		add_action('admin_post_txla_review_report_action', array($this, 'handle_review_report_action'));
		add_action('admin_post_txla_inquiry_export', array($this, 'handle_inquiry_export'));
		add_action('admin_post_txla_test_stripe', array($this, 'handle_test_stripe_connection'));
		add_action('admin_action_txla_test_stripe', array($this, 'handle_test_stripe_connection'));
		add_action('admin_post_txla_test_webhook', array($this, 'handle_test_webhook_connection'));
		add_action('admin_action_txla_test_webhook', array($this, 'handle_test_webhook_connection'));
		add_action('template_redirect', array($this, 'maybe_log_profile_view'));
		add_action('template_redirect', array($this, 'maybe_redirect_practice_area_root'), 1);
		add_action('init', array($this, 'maybe_handle_email_verification'), 5);
		add_action('wp_footer', array($this, 'render_cookie_banner'), 11);
		add_action('wp_footer', array($this, 'render_coming_soon_popup'), 12);
		add_action('txla_download_remote_media', array('TXLA_Importer', 'download_remote_media'), 10, 3);
		add_action('txla_prune_webhook_logs', array('TXLA_Utils', 'prune_webhook_logs'));
		add_action('txla_prune_profile_events', array('TXLA_Utils', 'prune_profile_events'));
		add_action('txla_forum_cleanup_orphans', array('TXLA_Forum', 'cleanup_orphan_attachments'));
		add_action('init', array('TXLA_Install', 'schedule_cron'), 20);
		add_action('init', array('TXLA_Install', 'maybe_run_migrations'), 5);
		add_filter('template_include', array($this, 'load_templates'));
		add_filter('manage_txla_question_posts_columns', array($this, 'qa_admin_columns'));
		add_action('manage_txla_question_posts_custom_column', array($this, 'qa_admin_column_value'), 10, 2);
		add_action('edited_txla_practice_area', array($this, 'save_practice_area_icon'));
		add_action('create_txla_practice_area', array($this, 'save_practice_area_icon'));
		add_action('edited_txla_practice_area', array($this, 'clear_cache_on_change'));
		add_action('created_txla_practice_area', array($this, 'clear_cache_on_change'));
		add_action('delete_txla_practice_area', array($this, 'clear_cache_on_change'));
		add_action('txla_practice_area_add_form_fields', array($this, 'render_term_add_fields'));
		add_action('txla_practice_area_edit_form_fields', array($this, 'render_term_edit_fields'));
		add_action('save_post_txla_attorney', array($this, 'clear_cache_on_change'));
		add_action('delete_post', array($this, 'clear_cache_on_change'));
		add_action('wp_insert_comment', array($this, 'clear_cache_on_change'));
		add_action('transition_comment_status', array($this, 'recalculate_on_comment_transition'), 10, 3);
		add_action('wp_head', array($this, 'render_seo_head'), 5);
		add_filter('wp_robots', array($this, 'filter_robots'));
		add_filter('show_admin_bar', array($this, 'maybe_hide_admin_bar'));
		add_action('init', array($this, 'maybe_hide_admin_bar_for_role'));

		// Route WordPress core password-reset flows through our custom front-end
		// page so users never see the bare wp-login.php screen.
		add_filter('lostpassword_url', array($this, 'filter_lostpassword_url'), 10, 2);
		add_filter('retrieve_password_message', array($this, 'filter_retrieve_password_message'), 10, 4);
		add_filter('retrieve_password_title', array($this, 'filter_retrieve_password_title'), 10, 3);
		add_action('login_form_rp', array($this, 'redirect_core_password_reset'));
		add_action('login_form_resetpass', array($this, 'redirect_core_password_reset'));
		add_action('login_form_lostpassword', array($this, 'redirect_core_lostpassword'));
	}

	/**
	 * Send `wp_lostpassword_url()` and any plugin/theme code that calls it to
	 * our [txla_reset_password] page instead of wp-login.php?action=lostpassword.
	 */
	public function filter_lostpassword_url(string $url, string $redirect): string {
		$custom = TXLA_Utils::reset_password_url();
		if ('' === $custom) {
			return $url;
		}
		if ('' !== $redirect) {
			$custom = add_query_arg('redirect_to', rawurlencode($redirect), $custom);
		}
		return $custom;
	}

	/**
	 * Rewrite the link that ships in the WordPress password-reset email to point
	 * at our front-end page (with the same key + login query args core uses).
	 * Title is filtered separately so we can keep the site name consistent.
	 */
	public function filter_retrieve_password_message(string $message, string $key, string $user_login, $user_data): string {
		$reset_url = TXLA_Utils::reset_password_url(array(
			'key'   => $key,
			'login' => $user_login,
		));
		if ('' === $reset_url) {
			return $message;
		}

		$site_name = wp_specialchars_decode((string) get_bloginfo('name'), ENT_QUOTES);
		$display   = is_object($user_data) && ! empty($user_data->display_name)
			? (string) $user_data->display_name
			: $user_login;

		return sprintf(
			/* translators: 1: display name, 2: site name, 3: reset URL */
			__("Hi %1\$s,\n\nSomeone requested a password reset for your account at %2\$s. If this wasn't you, you can safely ignore this email — your password won't change.\n\nTo choose a new password, click the link below:\n\n%3\$s\n\nThis link expires in 24 hours.\n\n— %2\$s", 'tx-law-advisor'),
			$display,
			$site_name,
			$reset_url
		);
	}

	public function filter_retrieve_password_title(string $title, string $user_login, $user_data): string {
		$site_name = wp_specialchars_decode((string) get_bloginfo('name'), ENT_QUOTES);
		/* translators: %s: site name */
		return sprintf(__('Reset your %s password', 'tx-law-advisor'), $site_name);
	}

	/**
	 * If someone lands on wp-login.php?action=lostpassword (e.g. via an old
	 * link), bounce them to our front-end reset page. Preserves any redirect_to
	 * the original URL carried so logged-in flows keep working.
	 */
	public function redirect_core_lostpassword(): void {
		$custom = TXLA_Utils::reset_password_url();
		if ('' === $custom) {
			return;
		}
		$redirect_to = isset($_REQUEST['redirect_to']) ? esc_url_raw(wp_unslash((string) $_REQUEST['redirect_to'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ($redirect_to) {
			$custom = add_query_arg('redirect_to', rawurlencode($redirect_to), $custom);
		}
		wp_safe_redirect($custom);
		exit;
	}

	/**
	 * Bounce wp-login.php?action=rp|resetpass (the "choose your new password"
	 * screen reached from password-reset emails) to our front-end page,
	 * forwarding the key + login query args so the form still works.
	 */
	public function redirect_core_password_reset(): void {
		$key   = isset($_REQUEST['key'])   ? (string) wp_unslash($_REQUEST['key'])   : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$login = isset($_REQUEST['login']) ? (string) wp_unslash($_REQUEST['login']) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ('' === $key || '' === $login) {
			return;
		}
		$custom = TXLA_Utils::reset_password_url(array(
			'key'   => $key,
			'login' => $login,
		));
		if ('' === $custom) {
			return;
		}
		wp_safe_redirect($custom);
		exit;
	}

	/**
	 * Hide the WP admin bar for the entire txla_attorney_owner role and for visitors
	 * landing on functional account pages — they shouldn't see the toolbar at all.
	 */
	public function maybe_hide_admin_bar_for_role(): void {
		if (is_admin()) {
			return;
		}

		$user = wp_get_current_user();
		if (! $user || ! $user->ID) {
			return;
		}

		// Admins keep their toolbar.
		if (user_can($user, 'manage_options')) {
			return;
		}

		// Attorney owners and standard subscribers don't need the WP toolbar on the front-end.
		$roles = (array) $user->roles;
		if (array_intersect($roles, array('txla_attorney_owner', 'subscriber'))) {
			add_filter('show_admin_bar', '__return_false');
		}
	}

	public function maybe_hide_admin_bar(bool $show): bool {
		if (! $show) {
			return false;
		}

		if (is_admin()) {
			return $show;
		}

		// Always hide on functional account pages, even for admins, so attorneys reviewing the flow see what users see.
		if ($this->current_page_is_functional_account_page()) {
			return false;
		}

		return $show;
	}

	public function render_seo_head(): void {
		if (! is_singular('txla_attorney')) {
			return;
		}

		$schema = TXLA_Utils::attorney_jsonld((int) get_queried_object_id());
		echo "\n<script type=\"application/ld+json\">" . wp_json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "</script>\n";
	}

	public function filter_robots(array $robots): array {
		if ($this->current_page_is_functional_account_page()) {
			$robots['noindex']  = true;
			$robots['nofollow'] = false;
			$robots['follow']   = true;
		}

		return $robots;
	}

	protected function current_page_is_functional_account_page(): bool {
		if (! is_singular()) {
			return false;
		}

		$post = get_queried_object();
		if (! $post instanceof WP_Post) {
			return false;
		}

		$tags = array('txla_login', 'txla_register', 'txla_reset_password', 'txla_account_dashboard', 'txla_claim_search');
		foreach ($tags as $tag) {
			if (has_shortcode((string) $post->post_content, $tag)) {
				return true;
			}
		}

		return false;
	}

	public function load_textdomain(): void {
		load_plugin_textdomain(
			'tx-law-advisor',
			false,
			dirname(plugin_basename(TXLA_FILE)) . '/languages'
		);
	}

	public function register_post_types(): void {
		$settings = TXLA_Utils::get_settings();

		register_post_type(
			'txla_attorney',
			array(
				'labels' => array(
					'name'          => __('Attorneys', 'tx-law-advisor'),
					'singular_name' => __('Attorney', 'tx-law-advisor'),
				),
				'public'             => true,
				'show_ui'            => true,
				'show_in_menu'       => false,
				'show_in_rest'       => true,
				'has_archive'        => false,
				'rewrite'            => array('slug' => trim((string) $settings['rewrite_base'], '/')),
				'menu_icon'          => 'dashicons-businessperson',
				'supports'           => array('title', 'editor', 'thumbnail', 'excerpt', 'author'),
			)
		);

		register_post_type(
			'txla_ad',
			array(
				'labels' => array(
					'name'          => __('Ads', 'tx-law-advisor'),
					'singular_name' => __('Ad', 'tx-law-advisor'),
				),
				'public'             => false,
				'show_ui'            => true,
				'show_in_menu'       => false,
				'show_in_rest'       => false,
				'supports'           => array('title', 'thumbnail'),
			)
		);

		register_post_type(
			'txla_question',
			array(
				'labels' => array(
					'name'          => __('Legal Questions', 'tx-law-advisor'),
					'singular_name' => __('Legal Question', 'tx-law-advisor'),
				),
				'public'             => true,
				'show_ui'            => true,
				'show_in_menu'       => false,
				'show_in_rest'       => true,
				'has_archive'        => false,
				'rewrite'            => array('slug' => 'legal-question'),
				'menu_icon'          => 'dashicons-format-chat',
				'supports'           => array('title', 'editor', 'author', 'custom-fields'),
			)
		);

		register_post_type(
			'txla_forum_thread',
			array(
				'labels' => array(
					'name'          => __('Forum Threads', 'tx-law-advisor'),
					'singular_name' => __('Forum Thread', 'tx-law-advisor'),
				),
				// `public=false` keeps it out of search and feeds; the rewrite
				// still resolves to our template_include override so members
				// can be linked to single threads from the index UI.
				'public'             => false,
				'publicly_queryable' => true,
				'exclude_from_search' => true,
				'show_ui'            => true,
				'show_in_menu'       => false,
				'show_in_rest'       => false,
				'has_archive'        => false,
				'rewrite'            => array('slug' => 'legal-forum/thread', 'with_front' => false),
				'menu_icon'          => 'dashicons-groups',
				'supports'           => array('title', 'editor', 'author'),
			)
		);
	}

	public function register_taxonomy(): void {
		register_taxonomy(
			'txla_practice_area',
			array('txla_attorney'),
			array(
				'labels' => array(
					'name'          => __('Practice Areas', 'tx-law-advisor'),
					'singular_name' => __('Practice Area', 'tx-law-advisor'),
				),
				'public'             => true,
				'hierarchical'       => true,
				'show_ui'            => true,
				'show_in_menu'       => false,
				'show_in_rest'       => true,
				'show_admin_column'  => true,
				'rewrite'            => array('slug' => 'practice-area'),
			)
		);

		register_taxonomy(
			'txla_legal_topic',
			array('txla_question'),
			array(
				'labels' => array(
					'name'          => __('Legal Topics', 'tx-law-advisor'),
					'singular_name' => __('Legal Topic', 'tx-law-advisor'),
				),
				'public'             => true,
				'hierarchical'       => true,
				'show_ui'            => true,
				'show_in_menu'       => false,
				'show_in_rest'       => true,
				'show_admin_column'  => true,
				'rewrite'            => array('slug' => 'legal-topic'),
			)
		);

		register_taxonomy(
			'txla_forum_category',
			array('txla_forum_thread'),
			array(
				'labels' => array(
					'name'          => __('Forum Categories', 'tx-law-advisor'),
					'singular_name' => __('Forum Category', 'tx-law-advisor'),
				),
				'public'             => false,
				'hierarchical'       => false,
				'show_ui'            => true,
				'show_in_menu'       => false,
				'show_in_rest'       => false,
				'show_admin_column'  => true,
				'rewrite'            => false,
			)
		);
	}

	public function register_shortcodes(): void {
		add_shortcode('txla_directory', array($this, 'render_directory_shortcode'));
		add_shortcode('txla_featured_attorneys', array($this, 'render_featured_shortcode'));
		add_shortcode('txla_practice_area_index', array($this, 'render_practice_area_index_shortcode'));
		add_shortcode('txla_login', array($this, 'render_login_shortcode'));
		add_shortcode('txla_register', array($this, 'render_register_shortcode'));
		add_shortcode('txla_reset_password', array($this, 'render_reset_password_shortcode'));
		add_shortcode('txla_account_dashboard', array($this, 'render_account_dashboard_shortcode'));
		add_shortcode('txla_claim_search', array($this, 'render_claim_search_shortcode'));
		add_shortcode('txla_qa_index', array($this, 'render_qa_index_shortcode'));
		add_shortcode('txla_qa_ask', array($this, 'render_qa_ask_shortcode'));
		add_shortcode('txla_messages', array($this, 'render_messages_shortcode'));
		add_shortcode('txla_forum', array($this, 'render_forum_shortcode'));
		add_shortcode('txla_benefits', array($this, 'render_benefits_shortcode'));
	}

	public function enqueue_assets(): void {
		// Google Maps clustering library (UMD bundle attaches `markerClusterer` global).
		wp_register_script(
			'txla-marker-clusterer',
			'https://unpkg.com/@googlemaps/markerclusterer@2.5.3/dist/index.min.js',
			array(),
			'2.5.3',
			true
		);

		// Cloudflare Turnstile widget loader (always registered; only enqueued
		// alongside the frontend bundle so we don't slow pages that don't need it).
		wp_register_script(
			'txla-turnstile',
			'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit',
			array(),
			null,
			true
		);

		wp_register_style('txla-frontend', TXLA_URL . 'assets/css/frontend.css', array(), TXLA_VERSION);

		$txla_fe_deps = array('wp-api-fetch', 'txla-marker-clusterer');
		if (is_singular('txla_attorney') && is_user_logged_in()) {
			$aid = (int) get_queried_object_id();
			if ($aid && class_exists('TXLA_Utils') && TXLA_Utils::user_can_manage_profile($aid)) {
				wp_enqueue_editor();
				$txla_fe_deps[] = 'editor';
			}
		}

		if (TXLA_Utils::turnstile_enabled()) {
			$txla_fe_deps[] = 'txla-turnstile';
		}

		wp_register_script('txla-frontend', TXLA_URL . 'assets/js/frontend.js', $txla_fe_deps, TXLA_VERSION, true);

		$settings = TXLA_Utils::get_settings();
		$gmaps_api_key = (string) ($settings['google_maps_api_key'] ?? '');
		$gmaps_styles = array(
			array('featureType' => 'landscape.man_made', 'elementType' => 'geometry', 'stylers' => array(array('color' => '#f7f1df'))),
			array('featureType' => 'landscape.natural', 'elementType' => 'geometry', 'stylers' => array(array('color' => '#d0e3b4'))),
			array('featureType' => 'landscape.natural.terrain', 'elementType' => 'geometry', 'stylers' => array(array('visibility' => 'off'))),
			array('featureType' => 'poi', 'elementType' => 'labels', 'stylers' => array(array('visibility' => 'off'))),
			array('featureType' => 'poi.business', 'elementType' => 'all', 'stylers' => array(array('visibility' => 'off'))),
			array('featureType' => 'poi.medical', 'elementType' => 'geometry', 'stylers' => array(array('color' => '#fbd3da'))),
			array('featureType' => 'poi.park', 'elementType' => 'geometry', 'stylers' => array(array('color' => '#bde6ab'))),
			array('featureType' => 'road', 'elementType' => 'geometry.stroke', 'stylers' => array(array('visibility' => 'off'))),
			array('featureType' => 'road', 'elementType' => 'labels', 'stylers' => array(array('visibility' => 'off'))),
			array('featureType' => 'road.highway', 'elementType' => 'geometry.fill', 'stylers' => array(array('color' => '#ffe15f'))),
			array('featureType' => 'road.highway', 'elementType' => 'geometry.stroke', 'stylers' => array(array('color' => '#efd151'))),
			array('featureType' => 'road.arterial', 'elementType' => 'geometry.fill', 'stylers' => array(array('color' => '#ffffff'))),
			array('featureType' => 'road.local', 'elementType' => 'geometry.fill', 'stylers' => array(array('color' => 'black'))),
			array('featureType' => 'transit.station.airport', 'elementType' => 'geometry.fill', 'stylers' => array(array('color' => '#cfb2db'))),
			array('featureType' => 'water', 'elementType' => 'geometry', 'stylers' => array(array('color' => '#a2daf2'))),
		);

		wp_localize_script(
			'txla-frontend',
			'txlaConfig',
			array(
				'restBase'           => esc_url_raw(rest_url('txla/v1/')),
				'nonce'              => wp_create_nonce('wp_rest'),
				'isLoggedIn'         => is_user_logged_in(),
				'userIsLoggedIn'     => is_user_logged_in(),
				'loginUrl'           => TXLA_Utils::login_url(),
				'registerUrl'        => TXLA_Utils::register_url(),
				'resetPasswordUrl'   => TXLA_Utils::reset_password_url(),
				'accountUrl'         => TXLA_Utils::account_url(),
				'claimUrl'           => TXLA_Utils::claim_url(),
				'logoutUrl'          => wp_logout_url(TXLA_Utils::login_url()),
				'enableRegistration' => ! empty($settings['enable_registration']),
				'gmapsApiKey'        => $gmaps_api_key,
				'gmapsStyles'        => $gmaps_styles,
				'gmapsClusterIconUrl' => TXLA_URL . 'assets/img/map-pin.png',
				'turnstileEnabled'   => (bool) TXLA_Utils::turnstile_enabled(),
				'turnstileSiteKey'   => TXLA_Utils::turnstile_site_key(),
				'requireEmailVerification' => (bool) TXLA_Utils::email_verification_required(),
				'enableReviewReplies' => ! empty($settings['enable_review_replies']),
				'enableReviewReports' => ! empty($settings['enable_review_reports']),
				'reviewReportReasons' => TXLA_Utils::review_report_reasons(),
				'qaEnabled'          => (bool) TXLA_Utils::qa_enabled(),
				'qaIndexUrl'         => TXLA_Utils::qa_index_url(),
				'qaAskUrl'           => TXLA_Utils::qa_ask_url(),
				'messagingEnabled'   => (bool) TXLA_Utils::messaging_enabled(),
				'messagesUrl'        => TXLA_Utils::messages_url(),
				'forumEnabled'       => (bool) TXLA_Utils::forum_enabled(),
				'forumIndexUrl'      => TXLA_Utils::forum_index_url(),
				'forumEditWindowSec' => TXLA_Utils::forum_edit_window_seconds(),
				'forumMaxFileBytes'  => TXLA_Utils::forum_attachment_max_bytes(),
				'forumAllowedExts'   => array('pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png', 'heic'),
				'forumMaxAttachments' => TXLA_Forum::MAX_ATTACHMENTS_PER_POST,
				'currentUserId'      => (int) get_current_user_id(),
			)
		);
	}

	public function enqueue_admin_assets(string $hook): void {
		$is_txla_screen = str_contains($hook, 'txla') || str_contains($hook, 'tx-law-advisor');

		$screen = function_exists('get_current_screen') ? get_current_screen() : null;
		if ($screen && in_array($screen->taxonomy ?? '', array('txla_practice_area'), true)) {
			$is_txla_screen = true;
		}
		if ($screen && in_array($screen->post_type ?? '', array('txla_attorney', 'txla_ad'), true)) {
			$is_txla_screen = true;
		}

		if (! $is_txla_screen) {
			return;
		}

		wp_enqueue_media();
		wp_enqueue_style('txla-admin', TXLA_URL . 'assets/css/admin.css', array(), TXLA_VERSION);
		wp_enqueue_script('txla-admin', TXLA_URL . 'assets/js/admin.js', array('jquery'), TXLA_VERSION, true);
		wp_localize_script(
			'txla-admin',
			'txlaAdmin',
			array(
				'mediaTitle'  => __('Select Icon', 'tx-law-advisor'),
				'mediaButton' => __('Use Icon', 'tx-law-advisor'),
			)
		);
	}

	public function qa_admin_columns(array $columns): array {
		$new = array();
		foreach ($columns as $key => $label) {
			$new[$key] = $label;
			if ('title' === $key) {
				$new['txla_topic']    = __('Topic', 'tx-law-advisor');
				$new['txla_answers']  = __('Answers', 'tx-law-advisor');
				$new['txla_location'] = __('Location', 'tx-law-advisor');
			}
		}
		return $new;
	}

	public function qa_admin_column_value(string $column, int $post_id): void {
		switch ($column) {
			case 'txla_topic':
				$terms = get_the_terms($post_id, 'txla_legal_topic');
				if (is_array($terms) && ! empty($terms)) {
					$names = wp_list_pluck($terms, 'name');
					echo esc_html(implode(', ', $names));
				} else {
					echo '—';
				}
				break;
			case 'txla_answers':
				echo (int) (class_exists('TXLA_QA') ? TXLA_QA::answer_count($post_id) : 0);
				break;
			case 'txla_location':
				$city  = (string) get_post_meta($post_id, 'txla_asker_city', true);
				$state = (string) get_post_meta($post_id, 'txla_asker_state', true);
				echo esc_html(trim($city . ', ' . $state, ', ')) ?: '—';
				break;
		}
	}

	public function register_admin_menu(): void {
		// ----------------------------------------------------------------
		// 1) TX Law Advisor — directory operations + business config.
		// ----------------------------------------------------------------
		add_menu_page(
			__('TX Law Advisor', 'tx-law-advisor'),
			__('TX Law Advisor', 'tx-law-advisor'),
			'txla_manage_directory',
			'txla-dashboard',
			array($this, 'render_dashboard_page'),
			'dashicons-location-alt',
			26
		);

		add_submenu_page('txla-dashboard', __('Dashboard', 'tx-law-advisor'), __('Dashboard', 'tx-law-advisor'), 'txla_manage_directory', 'txla-dashboard', array($this, 'render_dashboard_page'));
		add_submenu_page('txla-dashboard', __('Import', 'tx-law-advisor'), __('Import', 'tx-law-advisor'), 'txla_manage_imports', 'txla-import', array($this, 'render_import_page'));
		add_submenu_page('txla-dashboard', __('Payments', 'tx-law-advisor'), __('Payments', 'tx-law-advisor'), 'txla_manage_payments', 'txla-payments', array($this, 'render_payments_page'));
		add_submenu_page('txla-dashboard', __('Ads', 'tx-law-advisor'), __('Ads', 'tx-law-advisor'), 'txla_manage_ads', 'txla-ads', array($this, 'render_ads_page'));
		add_submenu_page('txla-dashboard', __('Settings', 'tx-law-advisor'), __('Settings', 'tx-law-advisor'), 'txla_manage_settings', 'txla-settings', array($this, 'render_settings_page'));

		// ----------------------------------------------------------------
		// 2) Attorneys — everything that's a profile / claim / category.
		// ----------------------------------------------------------------
		add_menu_page(
			__('Attorneys', 'tx-law-advisor'),
			__('Attorneys', 'tx-law-advisor'),
			'txla_manage_directory',
			'txla-attorneys',
			array($this, 'render_attorneys_page'),
			'dashicons-businessperson',
			27
		);

		add_submenu_page('txla-attorneys', __('All Attorneys', 'tx-law-advisor'), __('All Attorneys', 'tx-law-advisor'), 'txla_manage_directory', 'txla-attorneys', array($this, 'render_attorneys_page'));
		// Link straight to WordPress's native "Add New" post screen for txla_attorney
		// — saves a redirect hop and surfaces the correct breadcrumb in the editor.
		add_submenu_page('txla-attorneys', __('Add Attorney', 'tx-law-advisor'), __('Add Attorney', 'tx-law-advisor'), 'txla_manage_directory', 'post-new.php?post_type=txla_attorney');
		add_submenu_page('txla-attorneys', __('Practice Areas', 'tx-law-advisor'), __('Practice Areas', 'tx-law-advisor'), 'txla_manage_settings', 'edit-tags.php?taxonomy=txla_practice_area&post_type=txla_attorney');
		add_submenu_page('txla-attorneys', __('Claims', 'tx-law-advisor'), __('Claims', 'tx-law-advisor'), 'txla_manage_claims', 'txla-claims', array($this, 'render_claims_page'));

		// ----------------------------------------------------------------
		// 3) Engagement — inbound conversations + community signals.
		// ----------------------------------------------------------------
		add_menu_page(
			__('Engagement', 'tx-law-advisor'),
			__('Engagement', 'tx-law-advisor'),
			'txla_manage_inquiries',
			'txla-inquiries',
			array($this, 'render_inquiries_page'),
			'dashicons-format-chat',
			28
		);

		add_submenu_page('txla-inquiries', __('Inquiries', 'tx-law-advisor'), __('Inquiries', 'tx-law-advisor'), 'txla_manage_inquiries', 'txla-inquiries', array($this, 'render_inquiries_page'));
		add_submenu_page('txla-inquiries', __('Review Reports', 'tx-law-advisor'), __('Review Reports', 'tx-law-advisor'), 'txla_manage_directory', 'txla-review-reports', array($this, 'render_review_reports_page'));
		add_submenu_page('txla-inquiries', __('Legal Questions', 'tx-law-advisor'), __('Legal Questions', 'tx-law-advisor'), 'txla_manage_directory', 'edit.php?post_type=txla_question');
		add_submenu_page('txla-inquiries', __('Legal Topics', 'tx-law-advisor'), __('Legal Topics', 'tx-law-advisor'), 'txla_manage_settings', 'edit-tags.php?taxonomy=txla_legal_topic&post_type=txla_question');
	}

	public function register_settings(): void {
		register_setting(TXLA_Utils::option_key(), TXLA_Utils::option_key());
	}

	public function handle_save_settings(): void {
		if (! current_user_can('txla_manage_settings')) {
			wp_die(esc_html__('You are not allowed to do that.', 'tx-law-advisor'));
		}

		check_admin_referer('txla_save_settings');

		$current = TXLA_Utils::get_settings();
		$posted  = wp_unslash($_POST);

		$rewrite_base = trim((string) ($posted['rewrite_base'] ?? $current['rewrite_base']), '/');
		$rewrite_base = preg_replace('#[^a-z0-9/_-]+#i', '', $rewrite_base);
		$rewrite_base = $rewrite_base ?: 'dir/texas';

		$tier_standard_monthly = max(0, (int) ($posted['tier_standard_monthly_cents'] ?? $current['tier_standard_monthly_cents']));

		$settings = array(
			'stripe_publishable_key'         => sanitize_text_field($posted['stripe_publishable_key'] ?? $current['stripe_publishable_key']),
			'stripe_secret_key'              => sanitize_text_field($posted['stripe_secret_key'] ?? $current['stripe_secret_key']),
			'stripe_webhook_secret'          => sanitize_text_field($posted['stripe_webhook_secret'] ?? $current['stripe_webhook_secret']),

			// Sprint 2 tier table.
			'tier_standard_label'            => sanitize_text_field($posted['tier_standard_label'] ?? $current['tier_standard_label']),
			'tier_standard_tagline'          => sanitize_text_field($posted['tier_standard_tagline'] ?? $current['tier_standard_tagline']),
			'tier_standard_monthly_cents'    => $tier_standard_monthly,
			'tier_standard_annual_cents'    => max(0, (int) ($posted['tier_standard_annual_cents'] ?? $current['tier_standard_annual_cents'])),
			'tier_pro_label'                 => sanitize_text_field($posted['tier_pro_label'] ?? $current['tier_pro_label']),
			'tier_pro_tagline'               => sanitize_text_field($posted['tier_pro_tagline'] ?? $current['tier_pro_tagline']),
			'tier_pro_monthly_cents'         => max(0, (int) ($posted['tier_pro_monthly_cents'] ?? $current['tier_pro_monthly_cents'])),
			'tier_pro_annual_cents'          => max(0, (int) ($posted['tier_pro_annual_cents'] ?? $current['tier_pro_annual_cents'])),
			'enable_annual_billing'          => empty($posted['enable_annual_billing']) ? 0 : 1,

			// Mirror Standard/monthly into the legacy field so any old code still works.
			'subscription_price_cents'       => $tier_standard_monthly,
			'featured_price_cents'           => (int) ($posted['featured_price_cents'] ?? $current['featured_price_cents']),
			'allow_non_texas_rows'           => empty($posted['allow_non_texas_rows']) ? 0 : 1,
			'download_remote_media'          => empty($posted['download_remote_media']) ? 0 : 1,
			'rewrite_base'                   => $rewrite_base,
			'email_claim_pending_subject'    => sanitize_text_field($posted['email_claim_pending_subject'] ?? ''),
			'email_claim_pending_body'       => wp_kses_post($posted['email_claim_pending_body'] ?? ''),
			'email_claim_approved_subject'   => sanitize_text_field($posted['email_claim_approved_subject'] ?? ''),
			'email_claim_approved_body'      => wp_kses_post($posted['email_claim_approved_body'] ?? ''),
			'email_claim_rejected_subject'   => sanitize_text_field($posted['email_claim_rejected_subject'] ?? ''),
			'email_claim_rejected_body'      => wp_kses_post($posted['email_claim_rejected_body'] ?? ''),
			'email_purchase_pending_subject' => sanitize_text_field($posted['email_purchase_pending_subject'] ?? ''),
			'email_purchase_pending_body'    => wp_kses_post($posted['email_purchase_pending_body'] ?? ''),
			'ad_inventory_json'              => wp_json_encode(json_decode((string) ($posted['ad_inventory_json'] ?? '[]'), true) ?: array()),
			'enable_registration'            => empty($posted['enable_registration']) ? 0 : 1,
			'account_page_id'                => (int) ($posted['account_page_id'] ?? 0),
			'login_page_id'                  => (int) ($posted['login_page_id'] ?? 0),
			'register_page_id'               => (int) ($posted['register_page_id'] ?? 0),
			'reset_password_page_id'         => (int) ($posted['reset_password_page_id'] ?? 0),
			'claim_page_id'                  => (int) ($posted['claim_page_id'] ?? 0),
			'delete_data_on_uninstall'       => empty($posted['delete_data_on_uninstall']) ? 0 : 1,
			'webhook_log_retention_days'     => max(7, min(365, (int) ($posted['webhook_log_retention_days'] ?? 90))),

			// Sprint 1 polish — TX Bar disclaimer.
			'enable_disclaimer_bar'           => empty($posted['enable_disclaimer_bar']) ? 0 : 1,
			'disclaimer_responsible_attorney' => sanitize_text_field($posted['disclaimer_responsible_attorney'] ?? ''),
			'disclaimer_office_address'       => sanitize_text_field($posted['disclaimer_office_address'] ?? ''),
			'disclaimer_short_text'           => wp_kses_post($posted['disclaimer_short_text'] ?? ''),
			'disclaimer_full_text'            => wp_kses_post($posted['disclaimer_full_text'] ?? ''),

			// Sprint 4 — SEO metadata, share image, breadcrumb toggle.
			'seo_directory_meta_title'        => sanitize_text_field($posted['seo_directory_meta_title'] ?? $current['seo_directory_meta_title']),
			'seo_directory_meta_description'  => sanitize_textarea_field($posted['seo_directory_meta_description'] ?? $current['seo_directory_meta_description']),
			'seo_attorney_meta_title_pattern' => sanitize_text_field($posted['seo_attorney_meta_title_pattern'] ?? $current['seo_attorney_meta_title_pattern']),
			'seo_taxonomy_meta_title_pattern' => sanitize_text_field($posted['seo_taxonomy_meta_title_pattern'] ?? $current['seo_taxonomy_meta_title_pattern']),
			'seo_default_share_image_id'      => max(0, (int) ($posted['seo_default_share_image_id'] ?? 0)),
			'seo_twitter_handle'              => sanitize_text_field($posted['seo_twitter_handle'] ?? ''),
			'seo_organization_name'           => sanitize_text_field($posted['seo_organization_name'] ?? ''),
			'seo_render_breadcrumbs'          => empty($posted['seo_render_breadcrumbs']) ? 0 : 1,

			// Sprint 3 — Lead capture, analytics, cookie consent.
			'enable_inquiry_form'             => empty($posted['enable_inquiry_form']) ? 0 : 1,
			'inquiry_email_attorney_subject'  => sanitize_text_field($posted['inquiry_email_attorney_subject'] ?? $current['inquiry_email_attorney_subject']),
			'inquiry_email_attorney_body'     => wp_kses_post($posted['inquiry_email_attorney_body'] ?? $current['inquiry_email_attorney_body']),
			'inquiry_email_client_subject'    => sanitize_text_field($posted['inquiry_email_client_subject'] ?? $current['inquiry_email_client_subject']),
			'inquiry_email_client_body'       => wp_kses_post($posted['inquiry_email_client_body'] ?? $current['inquiry_email_client_body']),
			'enable_cookie_banner'            => empty($posted['enable_cookie_banner']) ? 0 : 1,
			'cookie_banner_text'              => wp_kses_post($posted['cookie_banner_text'] ?? $current['cookie_banner_text']),
			'analytics_event_retention_days'  => max(7, min(2000, (int) ($posted['analytics_event_retention_days'] ?? 395))),

			// Launch / Coming Soon popup.
			'enable_coming_soon_popup'        => empty($posted['enable_coming_soon_popup']) ? 0 : 1,
			'coming_soon_eyebrow'             => sanitize_text_field($posted['coming_soon_eyebrow'] ?? $current['coming_soon_eyebrow']),
			'coming_soon_title'               => sanitize_text_field($posted['coming_soon_title'] ?? $current['coming_soon_title']),
			'coming_soon_message'             => wp_kses_post($posted['coming_soon_message'] ?? $current['coming_soon_message']),
			'coming_soon_cta_label'           => sanitize_text_field($posted['coming_soon_cta_label'] ?? $current['coming_soon_cta_label']),
			'coming_soon_cta_url'             => esc_url_raw($posted['coming_soon_cta_url'] ?? $current['coming_soon_cta_url']),
			'coming_soon_secondary_label'     => sanitize_text_field($posted['coming_soon_secondary_label'] ?? $current['coming_soon_secondary_label']),

			// Cloudflare Turnstile + email verification + review moderation.
			'enable_turnstile'                => empty($posted['enable_turnstile']) ? 0 : 1,
			'turnstile_site_key'              => sanitize_text_field($posted['turnstile_site_key'] ?? $current['turnstile_site_key']),
			'turnstile_secret_key'            => sanitize_text_field($posted['turnstile_secret_key'] ?? $current['turnstile_secret_key']),
			'require_email_verification'      => empty($posted['require_email_verification']) ? 0 : 1,
			'email_verification_subject'      => sanitize_text_field($posted['email_verification_subject'] ?? $current['email_verification_subject']),
			'email_verification_body'         => wp_kses_post($posted['email_verification_body'] ?? $current['email_verification_body']),
			'enable_review_replies'           => empty($posted['enable_review_replies']) ? 0 : 1,
			'enable_review_reports'           => empty($posted['enable_review_reports']) ? 0 : 1,
			'review_report_admin_notify'      => empty($posted['review_report_admin_notify']) ? 0 : 1,

			// Q&A + messaging feature flags + email templates.
			'enable_qa'                       => empty($posted['enable_qa']) ? 0 : 1,
			'enable_messaging'                => empty($posted['enable_messaging']) ? 0 : 1,
			'qa_email_question_received_subject' => sanitize_text_field($posted['qa_email_question_received_subject'] ?? $current['qa_email_question_received_subject']),
			'qa_email_question_received_body' => wp_kses_post($posted['qa_email_question_received_body'] ?? $current['qa_email_question_received_body']),
			'qa_email_question_answered_subject' => sanitize_text_field($posted['qa_email_question_answered_subject'] ?? $current['qa_email_question_answered_subject']),
			'qa_email_question_answered_body' => wp_kses_post($posted['qa_email_question_answered_body'] ?? $current['qa_email_question_answered_body']),
			'messaging_email_subject'         => sanitize_text_field($posted['messaging_email_subject'] ?? $current['messaging_email_subject']),
			'messaging_email_body'            => wp_kses_post($posted['messaging_email_body'] ?? $current['messaging_email_body']),
			'endorsement_email_subject'       => sanitize_text_field($posted['endorsement_email_subject'] ?? $current['endorsement_email_subject']),
			'endorsement_email_body'          => wp_kses_post($posted['endorsement_email_body'] ?? $current['endorsement_email_body']),
		);

		TXLA_Utils::update_settings(wp_parse_args($settings, $current));

		wp_safe_redirect(add_query_arg('updated', '1', menu_page_url('txla-settings', false)));
		exit;
	}

	public function handle_import_action(): void {
		if (! current_user_can('txla_manage_imports')) {
			wp_die(esc_html__('You are not allowed to import.', 'tx-law-advisor'));
		}

		check_admin_referer('txla_import_csv');

		$tmp_name = isset($_FILES['csv_file']['tmp_name']) ? (string) $_FILES['csv_file']['tmp_name'] : '';
		if (! $tmp_name || ! is_uploaded_file($tmp_name)) {
			$this->redirect_with_notice(
				'txla-import',
				array('type' => 'error', 'message' => __('Please upload a CSV file.', 'tx-law-advisor'))
			);
			return;
		}

		$allow_non_texas = ! empty($_POST['allow_non_texas_rows']);
		$download_media  = ! empty($_POST['download_remote_media']);
		$action          = sanitize_key((string) ($_POST['txla_import_action'] ?? 'preview'));

		$result = 'import' === $action
			? TXLA_Importer::import_file($tmp_name, $allow_non_texas, $download_media)
			: TXLA_Importer::preview_file($tmp_name, $allow_non_texas);

		set_transient('txla_import_notice_' . get_current_user_id(), $result, 5 * MINUTE_IN_SECONDS);

		wp_safe_redirect(menu_page_url('txla-import', false));
		exit;
	}

	public function handle_claim_action(): void {
		if (! current_user_can('txla_manage_claims')) {
			wp_die(esc_html__('You are not allowed to moderate claims.', 'tx-law-advisor'));
		}

		check_admin_referer('txla_claim_action');

		$post_id = (int) ($_REQUEST['post_id'] ?? 0);
		$action  = sanitize_key((string) ($_REQUEST['claim_decision'] ?? ''));
		$settings = TXLA_Utils::get_settings();

		if (! $post_id || 'txla_attorney' !== get_post_type($post_id)) {
			wp_safe_redirect(menu_page_url('txla-claims', false) ?: admin_url('admin.php?page=txla-claims'));
			exit;
		}

		$user_id = (int) get_post_meta($post_id, 'claimed_by_user_id', true);

		if ('approve' === $action) {
			update_post_meta($post_id, 'claim_status', 'approved');
			$this->append_claim_note($post_id, 'Claim approved by admin.');

			if ($user_id) {
				$user = get_userdata($user_id);
				if ($user) {
					$user->set_role('txla_attorney_owner');
					$this->maybe_send_claim_email($user->user_email, (string) $settings['email_claim_approved_subject'], (string) $settings['email_claim_approved_body']);
				}
			}
		}

		if ('reject' === $action) {
			update_post_meta($post_id, 'claim_status', 'rejected');
			$this->append_claim_note($post_id, 'Claim rejected by admin.');
			if ($user_id) {
				$user = get_userdata($user_id);
				if ($user) {
					$this->maybe_send_claim_email($user->user_email, (string) $settings['email_claim_rejected_subject'], (string) $settings['email_claim_rejected_body']);
				}
			}
		}

		TXLA_Utils::clear_directory_cache();

		$claims_url = menu_page_url('txla-claims', false);
		wp_safe_redirect($claims_url ? $claims_url : admin_url('admin.php?page=txla-claims'));
		exit;
	}

	public function handle_purchase_action(): void {
		if (! current_user_can('txla_manage_payments')) {
			wp_die(esc_html__('You are not allowed to moderate purchases.', 'tx-law-advisor'));
		}

		check_admin_referer('txla_purchase_action');

		$type    = sanitize_key((string) ($_REQUEST['purchase_type'] ?? ''));
		$post_id = (int) ($_REQUEST['post_id'] ?? 0);
		$action  = sanitize_key((string) ($_REQUEST['decision'] ?? ''));

		if ('featured' === $type) {
			update_post_meta($post_id, 'featured_purchase_status', 'approve' === $action ? 'active' : 'rejected');
			update_post_meta($post_id, 'featured_admin_approved', 'approve' === $action ? 1 : 0);
			if ('approve' === $action && ! get_post_meta($post_id, 'featured_until_ts', true)) {
				update_post_meta($post_id, 'featured_until_ts', strtotime('+1 year'));
			}
		}

		if ('ad' === $type) {
			update_post_meta($post_id, 'purchase_status', 'approve' === $action ? 'active' : 'rejected');
		}

		TXLA_Utils::clear_directory_cache();

		wp_safe_redirect(wp_get_referer() ?: menu_page_url('txla-payments', false));
		exit;
	}

	public function handle_download_credential(): void {
		if (! current_user_can('txla_review_credentials')) {
			wp_die(esc_html__('You are not allowed to review credentials.', 'tx-law-advisor'));
		}

		check_admin_referer('txla_download_credential');

		$post_id = (int) ($_REQUEST['post_id'] ?? 0);
		$index   = (int) ($_REQUEST['file_index'] ?? 0);
		$files   = get_post_meta($post_id, 'credentials_upload_ids', true);
		$file    = is_array($files) && isset($files[$index]) ? $files[$index] : null;

		if (! $file || empty($file['path']) || ! file_exists($file['path'])) {
			wp_die(esc_html__('Credential file not found.', 'tx-law-advisor'));
		}

		header('Content-Type: ' . ($file['mime'] ?? 'application/octet-stream'));
		header('Content-Disposition: attachment; filename="' . basename((string) $file['filename']) . '"');
		header('Content-Length: ' . filesize($file['path']));
		readfile($file['path']);
		exit;
	}

	public function render_dashboard_page(): void {
		$counts           = wp_count_posts('txla_attorney');
		$claims           = $this->pending_claims();
		$featured_pending = $this->featured_pending_ids();
		$import_logs      = $this->get_import_logs(5);

		$published = (int) ($counts->publish ?? 0);
		$drafts    = (int) ($counts->draft ?? 0);

		echo '<div class="wrap"><div class="txla-page">';
		$this->render_page_header(
			__('Dashboard', 'tx-law-advisor'),
			__('Operational overview of the directory, claim queue, and revenue events.', 'tx-law-advisor'),
			'<a class="button button-primary" href="' . esc_url(menu_page_url('txla-import', false)) . '">' . esc_html__('Import CSV', 'tx-law-advisor') . '</a>'
		);

		echo '<div class="txla-admin-grid">';
		$this->render_stat_card(__('Published Attorneys', 'tx-law-advisor'), (string) $published, sprintf(
			/* translators: %d: drafts */
			_n('%d draft pending', '%d drafts pending', $drafts, 'tx-law-advisor'),
			$drafts
		), 'is-primary');
		$this->render_stat_card(__('Claims to Review', 'tx-law-advisor'), (string) count($claims), __('Pending verification', 'tx-law-advisor'), count($claims) > 0 ? 'is-warning' : 'is-success');
		$this->render_stat_card(__('Featured Pending', 'tx-law-advisor'), (string) count($featured_pending), __('Awaiting admin activation', 'tx-law-advisor'), count($featured_pending) > 0 ? 'is-warning' : 'is-success');
		$this->render_stat_card(__('Recent Imports', 'tx-law-advisor'), (string) count($import_logs), __('Logs available', 'tx-law-advisor'));
		echo '</div>';

		echo '<div class="txla-section">';
		echo '<div class="txla-section__head"><h2 style="margin:0;">' . esc_html__('Recent Import Logs', 'tx-law-advisor') . '</h2>';
		echo '<a class="button" href="' . esc_url(menu_page_url('txla-import', false)) . '">' . esc_html__('Open Importer', 'tx-law-advisor') . '</a></div>';

		if (empty($import_logs)) {
			echo '<div class="txla-empty"><strong>' . esc_html__('No imports yet', 'tx-law-advisor') . '</strong>' . esc_html__('Run a CSV import to populate this log.', 'tx-law-advisor') . '</div>';
		} else {
			echo '<table class="widefat striped"><thead><tr><th>' . esc_html__('Timestamp', 'tx-law-advisor') . '</th><th>' . esc_html__('Payload Summary', 'tx-law-advisor') . '</th></tr></thead><tbody>';
			foreach ($import_logs as $log) {
				$payload = json_decode((string) $log['payload'], true);
				$summary = is_array($payload) && isset($payload['result'])
					? sprintf(
						/* translators: 1: created, 2: updated, 3: skipped, 4: errors */
						__('Created %1$d · Updated %2$d · Skipped %3$d · Errors %4$d', 'tx-law-advisor'),
						(int) ($payload['result']['created'] ?? 0),
						(int) ($payload['result']['updated'] ?? 0),
						(int) ($payload['result']['skipped'] ?? 0),
						(int) ($payload['result']['errors'] ?? 0)
					)
					: '—';
				echo '<tr>';
				echo '<td>' . esc_html((string) $log['created_at']) . '</td>';
				echo '<td>' . esc_html($summary) . '</td>';
				echo '</tr>';
			}
			echo '</tbody></table>';
		}
		echo '</div>';

		echo '</div></div>';
	}

	public function render_attorneys_page(): void {
		// Pull query parameters straight off the URL — this page does GET-only
		// browsing so we don't need a nonce. `per_page` is bounded to keep the
		// table snappy on accounts with thousands of attorneys.
		$search   = isset($_GET['s']) ? sanitize_text_field(wp_unslash((string) $_GET['s'])) : '';        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$paged    = max(1, (int) ($_GET['paged'] ?? 1));                                                  // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$per_page = max(10, min(200, (int) ($_GET['per_page'] ?? 25)));                                   // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$claim    = isset($_GET['claim']) ? sanitize_key((string) $_GET['claim']) : '';                   // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		$args = array(
			'post_type'      => 'txla_attorney',
			'post_status'    => array('publish', 'pending', 'draft'),
			'posts_per_page' => $per_page,
			'paged'          => $paged,
			'orderby'        => 'title',
			'order'          => 'ASC',
		);

		if ('' !== $search) {
			// Search across post title (firm name) + a handful of high-signal
			// meta keys. The meta `txla_search_haystack` doesn't exist, so we
			// fall back to a custom WHERE via the `posts_search` filter.
			$args['s'] = $search;
			add_filter('posts_search', array($this, 'attorneys_admin_search_filter'), 10, 2);
		}

		if (in_array($claim, array('unclaimed', 'pending_verification', 'approved', 'rejected'), true)) {
			$args['meta_query'] = array(
				array('key' => 'claim_status', 'value' => $claim),
			);
		}

		$query = new WP_Query($args);

		if ('' !== $search) {
			remove_filter('posts_search', array($this, 'attorneys_admin_search_filter'), 10);
		}

		$total       = (int) $query->found_posts;
		$total_pages = (int) $query->max_num_pages;

		echo '<div class="wrap"><div class="txla-page">';
		$this->render_page_header(
			__('All Attorneys', 'tx-law-advisor'),
			sprintf(
				/* translators: %s: total attorneys in the system (formatted) */
				esc_html__('%s attorneys total. Click any name to edit the underlying profile.', 'tx-law-advisor'),
				number_format_i18n($total)
			),
			'<a class="button button-primary" href="' . esc_url(admin_url('post-new.php?post_type=txla_attorney')) . '">' . esc_html__('Add Attorney', 'tx-law-advisor') . '</a>'
		);

		// ---- Search + filter toolbar ------------------------------------
		echo '<form method="get" class="txla-attorneys-toolbar">';
		echo '<input type="hidden" name="page" value="txla-attorneys" />';

		echo '<label class="screen-reader-text" for="txla-attorneys-search">' . esc_html__('Search attorneys', 'tx-law-advisor') . '</label>';
		echo '<input type="search" id="txla-attorneys-search" name="s" value="' . esc_attr($search) . '" placeholder="' . esc_attr__('Search firm, city, ZIP, or phone…', 'tx-law-advisor') . '" class="regular-text" />';

		echo '<select name="claim" aria-label="' . esc_attr__('Filter by claim status', 'tx-law-advisor') . '">';
		echo '<option value="">' . esc_html__('Any claim status', 'tx-law-advisor') . '</option>';
		foreach (array(
			'unclaimed'            => __('Unclaimed', 'tx-law-advisor'),
			'pending_verification' => __('Pending verification', 'tx-law-advisor'),
			'approved'             => __('Approved', 'tx-law-advisor'),
			'rejected'             => __('Rejected', 'tx-law-advisor'),
		) as $value => $label) {
			echo '<option value="' . esc_attr($value) . '" ' . selected($claim, $value, false) . '>' . esc_html($label) . '</option>';
		}
		echo '</select>';

		echo '<select name="per_page" aria-label="' . esc_attr__('Rows per page', 'tx-law-advisor') . '">';
		foreach (array(25, 50, 100, 200) as $opt) {
			echo '<option value="' . esc_attr((string) $opt) . '" ' . selected($per_page, $opt, false) . '>' . esc_html(sprintf(/* translators: %d: rows per page count */ __('%d per page', 'tx-law-advisor'), $opt)) . '</option>';
		}
		echo '</select>';

		echo '<button type="submit" class="button">' . esc_html__('Filter', 'tx-law-advisor') . '</button>';
		if ('' !== $search || '' !== $claim) {
			echo ' <a class="button button-link" href="' . esc_url(admin_url('admin.php?page=txla-attorneys')) . '">' . esc_html__('Clear', 'tx-law-advisor') . '</a>';
		}
		echo '</form>';

		// ---- Results table ----------------------------------------------
		echo '<div class="txla-section txla-section--flush">';

		$count_label = $total > 0
			? sprintf(
				/* translators: 1: first row of page, 2: last row of page, 3: total rows */
				__('Showing %1$s–%2$s of %3$s', 'tx-law-advisor'),
				number_format_i18n(($paged - 1) * $per_page + 1),
				number_format_i18n(min($paged * $per_page, $total)),
				number_format_i18n($total)
			)
			: __('No results.', 'tx-law-advisor');
		echo '<p class="txla-attorneys-count">' . esc_html($count_label) . '</p>';

		echo '<table class="widefat striped"><thead><tr>';
		echo '<th>' . esc_html__('Attorney', 'tx-law-advisor') . '</th>';
		echo '<th>' . esc_html__('City', 'tx-law-advisor') . '</th>';
		echo '<th>' . esc_html__('Bar #', 'tx-law-advisor') . '</th>';
		echo '<th>' . esc_html__('Claim', 'tx-law-advisor') . '</th>';
		echo '<th>' . esc_html__('Subscription', 'tx-law-advisor') . '</th>';
		echo '<th>' . esc_html__('Featured', 'tx-law-advisor') . '</th>';
		echo '<th>' . esc_html__('Featured Until', 'tx-law-advisor') . '</th>';
		echo '</tr></thead><tbody>';

		if ($query->have_posts()) {
			while ($query->have_posts()) {
				$query->the_post();
				$post_id    = (int) get_the_ID();
				$claim_v    = (string) get_post_meta($post_id, 'claim_status', true) ?: 'unclaimed';
				$sub        = (string) get_post_meta($post_id, 'subscription_status', true) ?: 'none';
				$bar_no     = (string) get_post_meta($post_id, 'texas_bar_number', true);
				$is_feat    = TXLA_Utils::is_featured_active($post_id);
				$feat_until = (int) get_post_meta($post_id, 'featured_until_ts', true);

				echo '<tr>';
				echo '<td><strong><a href="' . esc_url((string) get_edit_post_link($post_id)) . '">' . esc_html(get_the_title()) . '</a></strong>';
				echo '<div class="row-actions"><span><a href="' . esc_url((string) get_permalink($post_id)) . '" target="_blank" rel="noopener">' . esc_html__('View public profile', 'tx-law-advisor') . '</a></span></div></td>';
				echo '<td>' . esc_html((string) get_post_meta($post_id, 'city', true)) . '</td>';
				echo '<td>' . ($bar_no ? esc_html($bar_no) : '<span class="txla-muted">—</span>') . '</td>';
				echo '<td>' . $this->status_pill($claim_v) . '</td>';
				echo '<td>' . $this->status_pill($sub) . '</td>';
				echo '<td>' . $this->status_pill($is_feat ? 'active' : 'none', $is_feat ? __('Featured', 'tx-law-advisor') : __('Standard', 'tx-law-advisor')) . '</td>';
				echo '<td>' . ($feat_until ? esc_html(date_i18n(get_option('date_format'), $feat_until)) : '<span class="txla-muted">—</span>') . '</td>';
				echo '</tr>';
			}
			wp_reset_postdata();
		} else {
			echo '<tr><td colspan="7"><div class="txla-empty"><strong>' . esc_html__('No attorneys found', 'tx-law-advisor') . '</strong>' . esc_html(
				'' !== $search || '' !== $claim
					? __('Try a different search or clear filters.', 'tx-law-advisor')
					: __('Run an import to populate the directory.', 'tx-law-advisor')
			) . '</div></td></tr>';
		}

		echo '</tbody></table>';

		// ---- Pagination -------------------------------------------------
		if ($total_pages > 1) {
			$base = admin_url('admin.php');
			$args = array_filter(array(
				'page'     => 'txla-attorneys',
				's'        => $search ?: null,
				'claim'    => $claim ?: null,
				'per_page' => 25 === $per_page ? null : $per_page,
			));

			$page_link = static function (int $p) use ($base, $args) {
				$args['paged'] = $p;
				return add_query_arg($args, $base);
			};

			echo '<nav class="tablenav txla-attorneys-pagination" aria-label="' . esc_attr__('Attorney pagination', 'tx-law-advisor') . '">';
			echo '<div class="tablenav-pages">';
			echo '<span class="displaying-num">' . esc_html(sprintf(/* translators: %s formatted total */ _n('%s item', '%s items', $total, 'tx-law-advisor'), number_format_i18n($total))) . '</span>';
			echo '<span class="pagination-links">';

			$prev = max(1, $paged - 1);
			$next = min($total_pages, $paged + 1);

			$first_disabled = $paged <= 1 ? 'disabled' : '';
			$prev_disabled  = $paged <= 1 ? 'disabled' : '';
			$next_disabled  = $paged >= $total_pages ? 'disabled' : '';
			$last_disabled  = $paged >= $total_pages ? 'disabled' : '';

			echo $first_disabled
				? '<span class="tablenav-pages-navspan button disabled" aria-hidden="true">«</span>'
				: '<a class="first-page button" href="' . esc_url($page_link(1)) . '"><span class="screen-reader-text">' . esc_html__('First page', 'tx-law-advisor') . '</span><span aria-hidden="true">«</span></a>';

			echo $prev_disabled
				? '<span class="tablenav-pages-navspan button disabled" aria-hidden="true">‹</span>'
				: '<a class="prev-page button" href="' . esc_url($page_link($prev)) . '"><span class="screen-reader-text">' . esc_html__('Previous page', 'tx-law-advisor') . '</span><span aria-hidden="true">‹</span></a>';

			echo '<span class="paging-input">';
			echo '<span class="tablenav-paging-text">' . sprintf(
				/* translators: 1: current page, 2: total pages */
				esc_html__('%1$s of %2$s', 'tx-law-advisor'),
				'<input class="current-page" type="number" min="1" max="' . esc_attr((string) $total_pages) . '" name="paged" value="' . esc_attr((string) $paged) . '" size="3" onchange="this.form.submit()" />',
				'<span class="total-pages">' . esc_html(number_format_i18n($total_pages)) . '</span>'
			);
			echo '</span></span>';

			echo $next_disabled
				? '<span class="tablenav-pages-navspan button disabled" aria-hidden="true">›</span>'
				: '<a class="next-page button" href="' . esc_url($page_link($next)) . '"><span class="screen-reader-text">' . esc_html__('Next page', 'tx-law-advisor') . '</span><span aria-hidden="true">›</span></a>';

			echo $last_disabled
				? '<span class="tablenav-pages-navspan button disabled" aria-hidden="true">»</span>'
				: '<a class="last-page button" href="' . esc_url($page_link($total_pages)) . '"><span class="screen-reader-text">' . esc_html__('Last page', 'tx-law-advisor') . '</span><span aria-hidden="true">»</span></a>';

			echo '</span></div></nav>';
		}

		echo '</div></div></div>';
	}

	/**
	 * Extends the WP_Query default title search to also look at the high-signal
	 * attorney meta keys (city, postal code, phone, bar #, firm name). Only
	 * attached for the admin "All Attorneys" search; detached right after.
	 *
	 * @param string   $search Current search SQL fragment.
	 * @param WP_Query $q      The query being modified.
	 */
	public function attorneys_admin_search_filter(string $search, WP_Query $q): string {
		global $wpdb;

		$term = (string) $q->get('s');
		$term = trim($term);
		if ('' === $term) {
			return $search;
		}

		$like = '%' . $wpdb->esc_like($term) . '%';

		// Build a small subquery that returns post_ids whose searchable meta matches.
		$meta_sub = $wpdb->prepare(
			"SELECT post_id FROM {$wpdb->postmeta}
			  WHERE meta_key IN ('city','postal_code','phone','firm_name','texas_bar_number')
			    AND meta_value LIKE %s",
			$like
		);

		// Replace the auto-generated title-only WHERE with a broader OR — keeps
		// the original title match and adds a post_id IN (...) for meta matches.
		return " AND (
			({$wpdb->posts}.post_title LIKE '" . esc_sql($like) . "')
			OR ({$wpdb->posts}.ID IN ({$meta_sub}))
		) ";
	}

	public function render_claims_page(): void {
		$claims = $this->pending_claims();

		echo '<div class="wrap"><div class="txla-page">';
		$this->render_page_header(
			__('Claim Verification Queue', 'tx-law-advisor'),
			__('Approve or reject pending profile claims. Approving promotes the claimant to an Attorney Owner role.', 'tx-law-advisor')
		);

		echo '<div class="txla-section">';

		if (empty($claims)) {
			echo '<div class="txla-empty"><strong>' . esc_html__('Inbox zero', 'tx-law-advisor') . '</strong>' . esc_html__('There are no claims awaiting verification.', 'tx-law-advisor') . '</div>';
		} else {
			echo '<table class="widefat striped"><thead><tr><th>' . esc_html__('Attorney', 'tx-law-advisor') . '</th><th>' . esc_html__('Claimant', 'tx-law-advisor') . '</th><th>' . esc_html__('Credentials', 'tx-law-advisor') . '</th><th>' . esc_html__('Actions', 'tx-law-advisor') . '</th></tr></thead><tbody>';

			foreach ($claims as $post_id) {
				$user_id = (int) get_post_meta($post_id, 'claimed_by_user_id', true);
				$user    = $user_id ? get_userdata($user_id) : null;
				$files   = get_post_meta($post_id, 'credentials_upload_ids', true);
				$files   = is_array($files) ? $files : array();

				echo '<tr>';
				echo '<td><strong><a href="' . esc_url((string) get_permalink($post_id)) . '">' . esc_html(get_the_title($post_id)) . '</a></strong></td>';

				if ($user) {
					echo '<td>' . esc_html($user->display_name) . '<br><span style="color:#5d6c84;font-size:12px;">' . esc_html($user->user_email) . '</span></td>';
				} else {
					echo '<td><span class="txla-pill is-muted">' . esc_html__('Unknown', 'tx-law-advisor') . '</span></td>';
				}

				echo '<td>';
				if (empty($files)) {
					echo '<span class="txla-pill is-warning">' . esc_html__('No files', 'tx-law-advisor') . '</span>';
				} else {
					echo '<div style="display:grid;gap:4px;">';
					foreach ($files as $index => $file) {
						$url = wp_nonce_url(
							add_query_arg(
								array(
									'action'     => 'txla_download_credential',
									'post_id'    => $post_id,
									'file_index' => $index,
								),
								admin_url('admin-post.php')
							),
							'txla_download_credential'
						);
						echo '<a href="' . esc_url($url) . '">' . esc_html((string) ($file['filename'] ?? 'Credential')) . '</a>';
					}
					echo '</div>';
				}
				echo '</td>';

				echo '<td><div class="txla-actions">';
				echo '<a class="button button-primary" href="' . esc_url($this->claim_action_url($post_id, 'approve')) . '">' . esc_html__('Approve', 'tx-law-advisor') . '</a>';
				echo '<a class="button" href="' . esc_url($this->claim_action_url($post_id, 'reject')) . '">' . esc_html__('Reject', 'tx-law-advisor') . '</a>';
				echo '</div></td>';
				echo '</tr>';
			}

			echo '</tbody></table>';
		}

		echo '</div></div></div>';
	}

	public function render_import_page(): void {
		$notice = get_transient('txla_import_notice_' . get_current_user_id());
		delete_transient('txla_import_notice_' . get_current_user_id());
		$settings = TXLA_Utils::get_settings();

		echo '<div class="wrap"><div class="txla-page">';
		$this->render_page_header(
			__('Import Attorneys', 'tx-law-advisor'),
			__('Upload an Outscraper attorney CSV (104-column schema) or a TBLS scrape export. The importer auto-detects which format you uploaded.', 'tx-law-advisor')
		);

		if ($notice) {
			$this->render_import_notice((array) $notice);
		}

		echo '<div class="txla-section">';
		echo '<h2 style="margin-top:0;">' . esc_html__('Upload CSV', 'tx-law-advisor') . '</h2>';
		echo '<form method="post" enctype="multipart/form-data" action="' . esc_url(admin_url('admin-post.php')) . '">';
		wp_nonce_field('txla_import_csv');
		echo '<input type="hidden" name="action" value="txla_import" />';
		echo '<table class="form-table">';
		echo '<tr><th scope="row">' . esc_html__('CSV File', 'tx-law-advisor') . '</th><td><input type="file" name="csv_file" accept=".csv" required /></td></tr>';
		echo '<tr><th scope="row">' . esc_html__('Allow non-Texas rows', 'tx-law-advisor') . '</th><td><label><input type="checkbox" name="allow_non_texas_rows" value="1" ' . checked(! empty($settings['allow_non_texas_rows']), true, false) . ' /> ' . esc_html__('Import rows outside Texas', 'tx-law-advisor') . '</label></td></tr>';
		echo '<tr><th scope="row">' . esc_html__('Download media', 'tx-law-advisor') . '</th><td><label><input type="checkbox" name="download_remote_media" value="1" ' . checked(! empty($settings['download_remote_media']), true, false) . ' /> ' . esc_html__('Queue logo/photo downloads into Media Library', 'tx-law-advisor') . '</label></td></tr>';
		echo '</table>';
		echo '<p style="margin-top:20px;"><button class="button" name="txla_import_action" value="preview">' . esc_html__('Dry Run Preview', 'tx-law-advisor') . '</button> <button class="button button-primary" name="txla_import_action" value="import">' . esc_html__('Run Import', 'tx-law-advisor') . '</button></p>';
		echo '</form>';
		echo '</div>';

		$this->render_import_cli_help();

		echo '<div class="txla-section">';
		echo '<h2 style="margin-top:0;">' . esc_html__('Supported Schema', 'tx-law-advisor') . '</h2>';
		echo '<p>' . sprintf(
			/* translators: %d: count */
			esc_html__('Outscraper: %d exact headers (no extras).', 'tx-law-advisor'),
			count(TXLA_Importer::schema_headers())
		) . '</p>';
		echo '<textarea readonly rows="6">' . esc_textarea(implode(',', TXLA_Importer::schema_headers())) . '</textarea>';
		echo '<p style="margin-top:16px;">' . esc_html__('TBLS scrape CSV: required columns (additional columns are ignored):', 'tx-law-advisor') . '</p>';
		echo '<textarea readonly rows="3">' . esc_textarea(implode(',', TXLA_Importer::tbls_required_headers())) . '</textarea>';
		echo '</div>';

		echo '</div></div>';
	}

	/**
	 * Renders the "Run from the command line (WP-CLI)" panel on the Import screen.
	 *
	 * This mirrors the admin upload flow but is the recommended path for files larger
	 * than a few hundred rows — it bypasses PHP-FPM / gateway timeouts and gives
	 * live row-by-row progress instead of a frozen browser tab.
	 */
	protected function render_import_cli_help(): void {
		$code_style = 'display:block;background:#0f172a;color:#e2e8f0;padding:14px 16px;border-radius:8px;font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:12.5px;line-height:1.55;white-space:pre;overflow-x:auto;margin:0;';
		$inline     = 'background:#eef2f7;border:1px solid #d6deea;padding:1px 6px;border-radius:4px;font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:12px;';
		$callout    = 'background:#fff8e1;border:1px solid #f1c878;padding:10px 12px;border-radius:8px;font-size:13px;';

		echo '<div class="txla-section">';
		echo '<h2 style="margin-top:0;">' . esc_html__('Run from the command line (WP-CLI)', 'tx-law-advisor') . '</h2>';

		echo '<p>' . esc_html__('For multi-thousand-row imports (the TBLS export is 6,000+ rows) the CLI is strongly recommended. It avoids browser upload timeouts, PHP-FPM request limits, and gateway timeouts, and streams live progress while the import runs.', 'tx-law-advisor') . '</p>';

		echo '<p style="margin:8px 0 14px;">' . sprintf(
			/* translators: 1: opening <code>, 2: closing </code> */
			esc_html__('Run the commands below from any shell that has %1$swp-cli%2$s installed and pointed at this WordPress install.', 'tx-law-advisor'),
			'<code style="' . esc_attr($inline) . '">',
			'</code>'
		) . '</p>';

		echo '<h3 style="margin:18px 0 6px;">' . esc_html__('1. Dry-run preview', 'tx-law-advisor') . '</h3>';
		echo '<p>' . esc_html__('Validates headers and counts how many rows would be created vs. updated. No database writes.', 'tx-law-advisor') . '</p>';
		echo '<pre style="' . esc_attr($code_style) . '">' . esc_html('wp txla import-preview /path/to/attorneys.csv') . '</pre>';

		echo '<h3 style="margin:18px 0 6px;">' . esc_html__('2. Run the import', 'tx-law-advisor') . '</h3>';
		echo '<p>' . esc_html__('Texas-only by default. Adds --yes to skip the confirmation prompt.', 'tx-law-advisor') . '</p>';
		echo '<pre style="' . esc_attr($code_style) . '">' . esc_html('wp txla import /path/to/attorneys.csv --yes') . '</pre>';

		echo '<h3 style="margin:18px 0 6px;">' . esc_html__('3. Common variants', 'tx-law-advisor') . '</h3>';
		echo '<pre style="' . esc_attr($code_style) . '">' . esc_html(
			"# Include non-Texas rows (e.g. out-of-state TBLS attorneys)\n" .
			"wp txla import /path/to/attorneys.csv --allow-non-texas --yes\n\n" .
			"# Queue logo/photo downloads into the Media Library (Outscraper only)\n" .
			"wp txla import /path/to/outscraper.csv --download-media --yes\n\n" .
			"# Quiet mode — only print the final summary (no per-row lines)\n" .
			"wp txla import /path/to/attorneys.csv --quiet --yes"
		) . '</pre>';

		echo '<h3 style="margin:22px 0 8px;">' . esc_html__('Commands', 'tx-law-advisor') . '</h3>';
		echo '<table class="widefat striped" style="max-width:780px;">';
		echo '<thead><tr><th>' . esc_html__('Command', 'tx-law-advisor') . '</th><th>' . esc_html__('Description', 'tx-law-advisor') . '</th></tr></thead><tbody>';
		echo '<tr><td><code>wp txla import-preview &lt;file&gt;</code></td><td>' . esc_html__('Validates the CSV and reports would-create / would-update / invalid / skipped counts without writing.', 'tx-law-advisor') . '</td></tr>';
		echo '<tr><td><code>wp txla import &lt;file&gt;</code></td><td>' . esc_html__('Runs the same importer the upload form uses, with a live progress bar and per-row status. Auto-detects Outscraper vs. TBLS schema.', 'tx-law-advisor') . '</td></tr>';
		echo '</tbody></table>';

		echo '<h3 style="margin:22px 0 8px;">' . esc_html__('Options', 'tx-law-advisor') . '</h3>';
		echo '<table class="widefat striped" style="max-width:780px;">';
		echo '<thead><tr><th style="width:200px;">' . esc_html__('Flag', 'tx-law-advisor') . '</th><th>' . esc_html__('Effect', 'tx-law-advisor') . '</th></tr></thead><tbody>';
		echo '<tr><td><code>&lt;file&gt;</code></td><td>' . esc_html__('Required. Path to the CSV. Relative paths resolve from the current shell directory; ~ is expanded to your home directory.', 'tx-law-advisor') . '</td></tr>';
		echo '<tr><td><code>--allow-non-texas</code></td><td>' . esc_html__('Import rows whose state is not Texas. Off by default (matches the admin checkbox).', 'tx-law-advisor') . '</td></tr>';
		echo '<tr><td><code>--download-media</code></td><td>' . esc_html__('Schedule background jobs to pull logo/photo URLs into the WordPress Media Library. Outscraper schema only. Requires WP-Cron.', 'tx-law-advisor') . '</td></tr>';
		echo '<tr><td><code>--quiet</code></td><td>' . esc_html__('Suppress per-row CREATED/UPDATED/SKIPPED lines. The progress bar and final summary still print.', 'tx-law-advisor') . '</td></tr>';
		echo '<tr><td><code>--yes</code></td><td>' . esc_html__('Skip the confirmation prompt. Required if you are running non-interactively (cron, nohup, CI).', 'tx-law-advisor') . '</td></tr>';
		echo '</tbody></table>';

		echo '<h3 style="margin:22px 0 8px;">' . esc_html__('Running disconnect-safe', 'tx-law-advisor') . '</h3>';
		echo '<p>' . esc_html__('For very large files you can detach the import so it survives an SSH disconnect:', 'tx-law-advisor') . '</p>';
		echo '<pre style="' . esc_attr($code_style) . '">' . esc_html(
			"nohup wp txla import /path/to/attorneys.csv --quiet --yes \\\n" .
			"  > /tmp/txla-import.log 2>&1 &\n\n" .
			"# Tail progress (Ctrl+C to detach without stopping the job)\n" .
			"tail -f /tmp/txla-import.log"
		) . '</pre>';
		echo '<p style="margin-top:8px;">' . sprintf(
			/* translators: 1: <code>tmux</code>, 2: <code>screen</code> */
			esc_html__('You can also run it inside %1$s or %2$s if you prefer an interactive session.', 'tx-law-advisor'),
			'<code style="' . esc_attr($inline) . '">tmux</code>',
			'<code style="' . esc_attr($inline) . '">screen</code>'
		) . '</p>';

		echo '<h3 style="margin:22px 0 8px;">' . esc_html__('What the CLI does differently', 'tx-law-advisor') . '</h3>';
		echo '<ul style="margin-left:18px;line-height:1.6;">';
		echo '<li>' . esc_html__('Runs in PHP\'s CLI SAPI — no max_execution_time, much higher memory_limit than PHP-FPM.', 'tx-law-advisor') . '</li>';
		echo '<li>' . esc_html__('Suspends object-cache addition and defers term + comment counting during the run to keep memory and write load flat across thousands of rows.', 'tx-law-advisor') . '</li>';
		echo '<li>' . esc_html__('Streams a progress bar plus per-row CREATED / UPDATED / SKIPPED status (throttled so it does not flood the terminal).', 'tx-law-advisor') . '</li>';
		echo '<li>' . esc_html__('Writes the same Imports history row + error CSV as the upload form — CLI runs show up under TX Law Advisor → Imports.', 'tx-law-advisor') . '</li>';
		echo '</ul>';

		echo '<div style="' . esc_attr($callout) . '"><strong>' . esc_html__('Tip:', 'tx-law-advisor') . '</strong> ' . esc_html__('Always run import-preview first on a new CSV. It catches schema mismatches and gives you accurate create vs. update counts before you touch the database.', 'tx-law-advisor') . '</div>';

		echo '</div>';
	}

	public function render_payments_page(): void {
		global $wpdb;

		$orders_table   = TXLA_Utils::table('orders');
		$webhooks_table = TXLA_Utils::table('webhook_logs');
		$orders         = $wpdb->get_results("SELECT * FROM `{$orders_table}` ORDER BY id DESC LIMIT 50", ARRAY_A); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$events         = $wpdb->get_results("SELECT * FROM `{$webhooks_table}` ORDER BY id DESC LIMIT 20", ARRAY_A); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$pending_featured = $this->featured_pending_ids();

		echo '<div class="wrap"><div class="txla-page">';
		$this->render_page_header(
			__('Payments', 'tx-law-advisor'),
			__('Approve featured placements, audit Stripe checkout orders, and trace webhook activity.', 'tx-law-advisor')
		);

		echo '<div class="txla-section">';
		echo '<h2 style="margin-top:0;">' . esc_html__('Pending Featured Activations', 'tx-law-advisor') . '</h2>';

		if (empty($pending_featured)) {
			echo '<div class="txla-empty"><strong>' . esc_html__('All caught up', 'tx-law-advisor') . '</strong>' . esc_html__('No featured placements waiting for approval.', 'tx-law-advisor') . '</div>';
		} else {
			echo '<table class="widefat striped"><thead><tr><th>' . esc_html__('Attorney', 'tx-law-advisor') . '</th><th>' . esc_html__('Status', 'tx-law-advisor') . '</th><th>' . esc_html__('Until', 'tx-law-advisor') . '</th><th>' . esc_html__('Actions', 'tx-law-advisor') . '</th></tr></thead><tbody>';
			foreach ($pending_featured as $post_id) {
				$status     = (string) get_post_meta($post_id, 'featured_purchase_status', true);
				$feat_until = (int) get_post_meta($post_id, 'featured_until_ts', true);
				echo '<tr>';
				echo '<td><strong>' . esc_html(get_the_title($post_id)) . '</strong></td>';
				echo '<td>' . $this->status_pill($status) . '</td>';
				echo '<td>' . ($feat_until ? esc_html(date_i18n(get_option('date_format'), $feat_until)) : '<span class="txla-muted">—</span>') . '</td>';
				echo '<td><div class="txla-actions"><a class="button button-primary" href="' . esc_url($this->purchase_action_url('featured', $post_id, 'approve')) . '">' . esc_html__('Approve', 'tx-law-advisor') . '</a> <a class="button" href="' . esc_url($this->purchase_action_url('featured', $post_id, 'reject')) . '">' . esc_html__('Reject', 'tx-law-advisor') . '</a></div></td>';
				echo '</tr>';
			}
			echo '</tbody></table>';
		}
		echo '</div>';

		echo '<div class="txla-section">';
		echo '<h2 style="margin-top:0;">' . esc_html__('Orders', 'tx-law-advisor') . '</h2>';
		if (empty($orders)) {
			echo '<div class="txla-empty"><strong>' . esc_html__('No orders yet', 'tx-law-advisor') . '</strong>' . esc_html__('Stripe Checkout orders will appear here once customers complete a purchase.', 'tx-law-advisor') . '</div>';
		} else {
			echo '<table class="widefat striped"><thead><tr><th>#</th><th>' . esc_html__('User', 'tx-law-advisor') . '</th><th>' . esc_html__('Attorney', 'tx-law-advisor') . '</th><th>' . esc_html__('Type', 'tx-law-advisor') . '</th><th>' . esc_html__('Status', 'tx-law-advisor') . '</th><th>' . esc_html__('Amount', 'tx-law-advisor') . '</th><th>' . esc_html__('Session', 'tx-law-advisor') . '</th></tr></thead><tbody>';
			foreach ($orders as $order) {
				$user = (int) $order['user_id'] ? get_userdata((int) $order['user_id']) : null;
				echo '<tr>';
				echo '<td>' . esc_html((string) $order['id']) . '</td>';
				echo '<td>' . esc_html($user ? $user->user_email : (string) $order['user_id']) . '</td>';
				echo '<td>' . esc_html(get_the_title((int) $order['attorney_post_id'])) . '</td>';
				echo '<td>' . $this->status_pill((string) $order['order_type']) . '</td>';
				echo '<td>' . $this->status_pill((string) $order['status']) . '</td>';
				echo '<td><strong>$' . esc_html(number_format(((int) $order['amount_cents']) / 100, 2)) . '</strong> <span style="color:#5d6c84;font-size:11px;">' . esc_html((string) $order['currency']) . '</span></td>';
				echo '<td><code>' . esc_html((string) $order['stripe_checkout_session_id']) . '</code></td>';
				echo '</tr>';
			}
			echo '</tbody></table>';
		}
		echo '</div>';

		echo '<div class="txla-section">';
		echo '<h2 style="margin-top:0;">' . esc_html__('Webhook Logs', 'tx-law-advisor') . '</h2>';
		if (empty($events)) {
			echo '<div class="txla-empty"><strong>' . esc_html__('No webhook events received', 'tx-law-advisor') . '</strong>' . esc_html__('Connect the Stripe webhook to /wp-json/txla/v1/webhook and events will be recorded here.', 'tx-law-advisor') . '</div>';
		} else {
			echo '<table class="widefat striped"><thead><tr><th>' . esc_html__('When', 'tx-law-advisor') . '</th><th>' . esc_html__('Event', 'tx-law-advisor') . '</th><th>' . esc_html__('ID', 'tx-law-advisor') . '</th></tr></thead><tbody>';
			foreach ($events as $event) {
				echo '<tr><td>' . esc_html((string) $event['created_at']) . '</td><td>' . $this->status_pill((string) $event['event_type']) . '</td><td><code>' . esc_html((string) $event['event_id']) . '</code></td></tr>';
			}
			echo '</tbody></table>';
		}
		echo '</div>';

		echo '</div></div>';
	}

	public function render_ads_page(): void {
		$ads = get_posts(
			array(
				'post_type'      => 'txla_ad',
				'posts_per_page' => 50,
				'post_status'    => 'publish',
			)
		);
		$settings  = TXLA_Utils::get_settings();
		$inventory = json_decode((string) ($settings['ad_inventory_json'] ?? '[]'), true);
		$inventory = is_array($inventory) ? $inventory : array();

		echo '<div class="wrap"><div class="txla-page">';
		$this->render_page_header(
			__('Ads', 'tx-law-advisor'),
			__('Manage ad placement inventory and approve advertiser purchases.', 'tx-law-advisor')
		);

		echo '<div class="txla-section">';
		echo '<h2 style="margin-top:0;">' . esc_html__('Placement Inventory', 'tx-law-advisor') . '</h2>';

		if (empty($inventory)) {
			echo '<div class="txla-empty"><strong>' . esc_html__('No ad placements configured', 'tx-law-advisor') . '</strong>' . esc_html__('Add JSON inventory in Settings → Ad Inventory JSON.', 'tx-law-advisor') . '</div>';
		} else {
			echo '<table class="widefat striped"><thead><tr><th>' . esc_html__('Placement', 'tx-law-advisor') . '</th><th>' . esc_html__('Label', 'tx-law-advisor') . '</th><th>' . esc_html__('Size', 'tx-law-advisor') . '</th><th>' . esc_html__('Price', 'tx-law-advisor') . '</th></tr></thead><tbody>';
			foreach ($inventory as $slot) {
				echo '<tr>';
				echo '<td><code>' . esc_html((string) ($slot['placement'] ?? '')) . '</code></td>';
				echo '<td>' . esc_html((string) ($slot['label'] ?? '')) . '</td>';
				echo '<td>' . esc_html((string) ($slot['size'] ?? '')) . '</td>';
				echo '<td><strong>$' . esc_html(number_format(((int) ($slot['price'] ?? 0)) / 100, 2)) . '</strong></td>';
				echo '</tr>';
			}
			echo '</tbody></table>';
		}
		echo '</div>';

		echo '<div class="txla-section">';
		echo '<h2 style="margin-top:0;">' . esc_html__('Ad Purchases', 'tx-law-advisor') . '</h2>';

		if (empty($ads)) {
			echo '<div class="txla-empty"><strong>' . esc_html__('No ad purchases yet', 'tx-law-advisor') . '</strong>' . esc_html__('Advertiser checkout sessions will appear here once completed.', 'tx-law-advisor') . '</div>';
		} else {
			echo '<table class="widefat striped"><thead><tr><th>' . esc_html__('Ad', 'tx-law-advisor') . '</th><th>' . esc_html__('Placement', 'tx-law-advisor') . '</th><th>' . esc_html__('Status', 'tx-law-advisor') . '</th><th>' . esc_html__('Actions', 'tx-law-advisor') . '</th></tr></thead><tbody>';
			foreach ($ads as $ad) {
				$status = (string) get_post_meta($ad->ID, 'purchase_status', true) ?: 'pending';
				echo '<tr>';
				echo '<td><strong>' . esc_html($ad->post_title) . '</strong></td>';
				echo '<td><code>' . esc_html((string) get_post_meta($ad->ID, 'placement', true)) . '</code></td>';
				echo '<td>' . $this->status_pill($status) . '</td>';
				echo '<td><div class="txla-actions"><a class="button button-primary" href="' . esc_url($this->purchase_action_url('ad', $ad->ID, 'approve')) . '">' . esc_html__('Approve', 'tx-law-advisor') . '</a> <a class="button" href="' . esc_url($this->purchase_action_url('ad', $ad->ID, 'reject')) . '">' . esc_html__('Reject', 'tx-law-advisor') . '</a></div></td>';
				echo '</tr>';
			}
			echo '</tbody></table>';
		}
		echo '</div>';

		echo '</div></div>';
	}

	public function render_settings_page(): void {
		$settings = TXLA_Utils::get_settings();

		echo '<div class="wrap"><div class="txla-page">';
		$this->render_page_header(
			__('Settings', 'tx-law-advisor'),
			__('Configure Stripe credentials, pricing, importer defaults, transactional emails, and ad inventory.', 'tx-law-advisor')
		);

		if (isset($_GET['updated'])) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__('Settings saved.', 'tx-law-advisor') . '</p></div>';
		}

		echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
		wp_nonce_field('txla_save_settings');
		echo '<input type="hidden" name="action" value="txla_save_settings" />';

		echo '<div class="txla-tabs" role="tablist">';
		$tabs = array(
			'stripe'     => __('Stripe & Pricing', 'tx-law-advisor'),
			'general'    => __('General', 'tx-law-advisor'),
			'security'   => __('Security & Verification', 'tx-law-advisor'),
			'reviews'    => __('Reviews', 'tx-law-advisor'),
			'seo'        => __('SEO', 'tx-law-advisor'),
			'emails'     => __('Email Templates', 'tx-law-advisor'),
			'compliance' => __('Compliance', 'tx-law-advisor'),
			'ads'        => __('Ad Inventory', 'tx-law-advisor'),
		);
		foreach ($tabs as $key => $label) {
			$is_active = 'stripe' === $key ? ' is-active' : '';
			echo '<button type="button" class="txla-tabs__tab' . esc_attr($is_active) . '" data-txla-tab="' . esc_attr($key) . '">' . esc_html($label) . '</button>';
		}
		echo '</div>';

		echo '<div class="txla-section txla-tab-panel is-active" data-txla-panel="stripe">';
		echo '<h2 style="margin-top:0;">' . esc_html__('Stripe Credentials', 'tx-law-advisor') . '</h2>';
		echo '<table class="form-table">';
		$this->settings_row(__('Stripe Publishable Key', 'tx-law-advisor'), 'stripe_publishable_key', $settings['stripe_publishable_key']);
		$this->settings_row(__('Stripe Secret Key', 'tx-law-advisor'), 'stripe_secret_key', $settings['stripe_secret_key'], 'password');
		$this->settings_row(__('Stripe Webhook Secret', 'tx-law-advisor'), 'stripe_webhook_secret', $settings['stripe_webhook_secret'], 'password');
		echo '</table>';

		$this->render_stripe_diagnostic_panel();

		echo '<h2 style="margin-top:32px;">' . esc_html__('Subscription Tiers', 'tx-law-advisor') . '</h2>';
		echo '<p class="description" style="max-width:760px;">' . esc_html__('Two tiers ship out of the box. Standard delivers verified profile + claim management; Pro adds permanent Featured placement, priority sort, and the Board-Certified badge surface. Annual billing is optional and computes the implied monthly savings automatically.', 'tx-law-advisor') . '</p>';
		echo '<table class="form-table">';
		echo '<tr><th scope="row">' . esc_html__('Enable Annual Billing', 'tx-law-advisor') . '</th><td><label><input type="checkbox" name="enable_annual_billing" value="1" ' . checked(! empty($settings['enable_annual_billing']), true, false) . ' /> ' . esc_html__('Allow attorneys to choose annual billing during checkout', 'tx-law-advisor') . '</label></td></tr>';

		$this->settings_row(__('Standard — Display Label', 'tx-law-advisor'), 'tier_standard_label', $settings['tier_standard_label']);
		$this->settings_row(__('Standard — Tagline', 'tx-law-advisor'), 'tier_standard_tagline', $settings['tier_standard_tagline']);
		$this->settings_row(__('Standard — Monthly Price (cents)', 'tx-law-advisor'), 'tier_standard_monthly_cents', $settings['tier_standard_monthly_cents'], 'number');
		$this->settings_row(__('Standard — Annual Price (cents)', 'tx-law-advisor'), 'tier_standard_annual_cents', $settings['tier_standard_annual_cents'], 'number');

		$this->settings_row(__('Pro — Display Label', 'tx-law-advisor'), 'tier_pro_label', $settings['tier_pro_label']);
		$this->settings_row(__('Pro — Tagline', 'tx-law-advisor'), 'tier_pro_tagline', $settings['tier_pro_tagline']);
		$this->settings_row(__('Pro — Monthly Price (cents)', 'tx-law-advisor'), 'tier_pro_monthly_cents', $settings['tier_pro_monthly_cents'], 'number');
		$this->settings_row(__('Pro — Annual Price (cents)', 'tx-law-advisor'), 'tier_pro_annual_cents', $settings['tier_pro_annual_cents'], 'number');

		$this->settings_row(__('One-Time Featured Price (cents, legacy)', 'tx-law-advisor'), 'featured_price_cents', $settings['featured_price_cents'], 'number');
		echo '</table>';
		echo '</div>';

		echo '<div class="txla-section txla-tab-panel" data-txla-panel="compliance">';
		echo '<h2 style="margin-top:0;">' . esc_html__('Texas Bar Advertising Disclaimer', 'tx-law-advisor') . '</h2>';
		echo '<p class="description" style="max-width:760px;">' . esc_html__('A small expandable banner is rendered in the site footer. The short text is always visible; clicking expands the full disclosure. Required when running paid placements under Tex. Disciplinary R. Prof. Conduct 7.04.', 'tx-law-advisor') . '</p>';
		echo '<table class="form-table">';
		echo '<tr><th scope="row">' . esc_html__('Show Disclaimer Bar', 'tx-law-advisor') . '</th><td><label><input type="checkbox" name="enable_disclaimer_bar" value="1" ' . checked(! empty($settings['enable_disclaimer_bar']), true, false) . ' /> ' . esc_html__('Render the persistent disclaimer in the site footer', 'tx-law-advisor') . '</label></td></tr>';
		$this->settings_row(__('Responsible Attorney', 'tx-law-advisor'), 'disclaimer_responsible_attorney', $settings['disclaimer_responsible_attorney']);
		$this->settings_row(__('Principal Office Address', 'tx-law-advisor'), 'disclaimer_office_address', $settings['disclaimer_office_address']);
		$this->settings_textarea_row(__('Short Disclaimer (always visible)', 'tx-law-advisor'), 'disclaimer_short_text', (string) $settings['disclaimer_short_text'], 3);
		$this->settings_textarea_row(__('Full Disclaimer (expanded view)', 'tx-law-advisor'), 'disclaimer_full_text', (string) $settings['disclaimer_full_text'], 6);
		echo '</table>';

		echo '<h2 style="margin-top:32px;">' . esc_html__('Lead Capture (Inquiries)', 'tx-law-advisor') . '</h2>';
		echo '<p class="description" style="max-width:760px;">' . esc_html__('When enabled, every attorney profile renders a contact form that creates an inquiry record + emails the firm AND a confirmation copy to the client. Email bodies support these tokens: {firm_name}, {profile_url}, {account_url}, {client_name}, {client_email}, {client_phone}, {client_location}, {case_type}, {urgency}, {message}.', 'tx-law-advisor') . '</p>';
		echo '<table class="form-table">';
		echo '<tr><th scope="row">' . esc_html__('Show Inquiry Form', 'tx-law-advisor') . '</th><td><label><input type="checkbox" name="enable_inquiry_form" value="1" ' . checked(! empty($settings['enable_inquiry_form']), true, false) . ' /> ' . esc_html__('Render the lead capture form on attorney profiles', 'tx-law-advisor') . '</label></td></tr>';
		$this->settings_row(__('Attorney Email — Subject', 'tx-law-advisor'), 'inquiry_email_attorney_subject', $settings['inquiry_email_attorney_subject']);
		$this->settings_textarea_row(__('Attorney Email — Body', 'tx-law-advisor'), 'inquiry_email_attorney_body', (string) $settings['inquiry_email_attorney_body'], 8);
		$this->settings_row(__('Client Confirmation — Subject', 'tx-law-advisor'), 'inquiry_email_client_subject', $settings['inquiry_email_client_subject']);
		$this->settings_textarea_row(__('Client Confirmation — Body', 'tx-law-advisor'), 'inquiry_email_client_body', (string) $settings['inquiry_email_client_body'], 8);
		echo '</table>';

		echo '<h2 style="margin-top:32px;">' . esc_html__('Cookie Consent Banner', 'tx-law-advisor') . '</h2>';
		echo '<p class="description" style="max-width:760px;">' . esc_html__('Persistent banner asking visitors to accept or decline cookies. Their preference is stored in the browser via localStorage, so this is a soft consent — no server-side state. A "Privacy Policy" link is appended automatically when one is configured in WordPress → Settings → Privacy.', 'tx-law-advisor') . '</p>';
		echo '<table class="form-table">';
		echo '<tr><th scope="row">' . esc_html__('Show Cookie Banner', 'tx-law-advisor') . '</th><td><label><input type="checkbox" name="enable_cookie_banner" value="1" ' . checked(! empty($settings['enable_cookie_banner']), true, false) . ' /> ' . esc_html__('Render the cookie consent banner until dismissed', 'tx-law-advisor') . '</label></td></tr>';
		$this->settings_textarea_row(__('Banner Text', 'tx-law-advisor'), 'cookie_banner_text', (string) $settings['cookie_banner_text'], 3);
		echo '</table>';

		echo '<h2 style="margin-top:32px;">' . esc_html__('Coming Soon / Launch Popup', 'tx-law-advisor') . '</h2>';
		echo '<p class="description" style="max-width:760px;">' . esc_html__('Floating modal that appears ~3 seconds after the first page load. A 7-day first-party cookie suppresses repeat impressions. Visitors close it via the × button, the backdrop, or the Escape key. Disable once the directory is fully public.', 'tx-law-advisor') . '</p>';
		echo '<table class="form-table">';
		echo '<tr><th scope="row">' . esc_html__('Enable Popup', 'tx-law-advisor') . '</th><td><label><input type="checkbox" name="enable_coming_soon_popup" value="1" ' . checked(! empty($settings['enable_coming_soon_popup']), true, false) . ' /> ' . esc_html__('Show the "Coming Soon / Under Construction" modal to first-time visitors', 'tx-law-advisor') . '</label></td></tr>';
		$this->settings_row(__('Eyebrow Label', 'tx-law-advisor'), 'coming_soon_eyebrow', (string) ($settings['coming_soon_eyebrow'] ?? ''));
		$this->settings_row(__('Headline', 'tx-law-advisor'), 'coming_soon_title', (string) ($settings['coming_soon_title'] ?? ''));
		$this->settings_textarea_row(__('Body Message', 'tx-law-advisor'), 'coming_soon_message', (string) ($settings['coming_soon_message'] ?? ''), 4);
		$this->settings_row(__('Primary Button Label', 'tx-law-advisor'), 'coming_soon_cta_label', (string) ($settings['coming_soon_cta_label'] ?? ''));
		$this->settings_row(__('Primary Button URL', 'tx-law-advisor'), 'coming_soon_cta_url', (string) ($settings['coming_soon_cta_url'] ?? ''), 'url');
		$this->settings_row(__('Dismiss Button Label', 'tx-law-advisor'), 'coming_soon_secondary_label', (string) ($settings['coming_soon_secondary_label'] ?? ''));
		echo '</table>';

		echo '<h2 style="margin-top:32px;">' . esc_html__('Profile Analytics', 'tx-law-advisor') . '</h2>';
		echo '<p class="description" style="max-width:760px;">' . esc_html__('Per-profile views and inquiries are stored in a dedicated events table. Bots are filtered, the attorney\'s own self-views are excluded, and the same visitor on the same day collapses to a single row (privacy-preserving hashing). Old rows are pruned daily.', 'tx-law-advisor') . '</p>';
		echo '<table class="form-table">';
		$this->settings_row(__('Event Retention (days)', 'tx-law-advisor'), 'analytics_event_retention_days', $settings['analytics_event_retention_days'], 'number');
		echo '</table>';
		echo '</div>';

		echo '<div class="txla-section txla-tab-panel" data-txla-panel="general">';
		echo '<h2 style="margin-top:0;">' . esc_html__('General', 'tx-law-advisor') . '</h2>';
		echo '<table class="form-table">';
		$this->settings_row(__('Rewrite Base', 'tx-law-advisor'), 'rewrite_base', $settings['rewrite_base']);
		echo '<tr><th scope="row">' . esc_html__('Texas-only Import', 'tx-law-advisor') . '</th><td><label><input type="checkbox" name="allow_non_texas_rows" value="1" ' . checked(! empty($settings['allow_non_texas_rows']), true, false) . ' /> ' . esc_html__('Override Texas-only import protection', 'tx-law-advisor') . '</label></td></tr>';
		echo '<tr><th scope="row">' . esc_html__('Remote Media', 'tx-law-advisor') . '</th><td><label><input type="checkbox" name="download_remote_media" value="1" ' . checked(! empty($settings['download_remote_media']), true, false) . ' /> ' . esc_html__('Queue remote logo/photo download jobs', 'tx-law-advisor') . '</label></td></tr>';
		echo '<tr><th scope="row">' . esc_html__('Self-Serve Registration', 'tx-law-advisor') . '</th><td><label><input type="checkbox" name="enable_registration" value="1" ' . checked(! empty($settings['enable_registration']), true, false) . ' /> ' . esc_html__('Allow attorneys to create accounts via [txla_register]', 'tx-law-advisor') . '</label></td></tr>';
		$this->settings_page_select(__('Account Page', 'tx-law-advisor'), 'account_page_id', (int) $settings['account_page_id'], __('Page containing [txla_account_dashboard].', 'tx-law-advisor'));
		$this->settings_page_select(__('Login Page', 'tx-law-advisor'), 'login_page_id', (int) $settings['login_page_id'], __('Page containing [txla_login]. Defaults to wp-login.php.', 'tx-law-advisor'));
		$this->settings_page_select(__('Register Page', 'tx-law-advisor'), 'register_page_id', (int) $settings['register_page_id'], __('Page containing [txla_register].', 'tx-law-advisor'));
		$this->settings_page_select(__('Reset Password Page', 'tx-law-advisor'), 'reset_password_page_id', (int) $settings['reset_password_page_id'], __('Page containing [txla_reset_password]. Replaces the wp-login.php reset flow.', 'tx-law-advisor'));
		$this->settings_page_select(__('Claim Page', 'tx-law-advisor'), 'claim_page_id', (int) $settings['claim_page_id'], __('Page containing [txla_claim_search]. Defaults to the account page.', 'tx-law-advisor'));
		$this->settings_row(__('Webhook Log Retention (days)', 'tx-law-advisor'), 'webhook_log_retention_days', $settings['webhook_log_retention_days'], 'number');
		echo '<tr><th scope="row">' . esc_html__('Delete Data on Uninstall', 'tx-law-advisor') . '</th><td><label><input type="checkbox" name="delete_data_on_uninstall" value="1" ' . checked(! empty($settings['delete_data_on_uninstall']), true, false) . ' /> ' . esc_html__('When the plugin is deleted (not just deactivated), drop attorney posts, ads, custom tables, options, and the Attorney Owner role. Leave OFF for safe re-installs.', 'tx-law-advisor') . '</label></td></tr>';
		echo '</table>';
		echo '</div>';

		echo '<div class="txla-section txla-tab-panel" data-txla-panel="security">';
		echo '<h2 style="margin-top:0;">' . esc_html__('Cloudflare Turnstile', 'tx-law-advisor') . '</h2>';
		echo '<p class="description" style="max-width:760px;">' . esc_html__('Bot challenge applied to the front-end login + registration forms. Tokens are server-verified against Cloudflare before any account is created or signed in. Get free site/secret keys at https://dash.cloudflare.com/?to=/:account/turnstile.', 'tx-law-advisor') . '</p>';
		echo '<table class="form-table">';
		echo '<tr><th scope="row">' . esc_html__('Enable Turnstile', 'tx-law-advisor') . '</th><td><label><input type="checkbox" name="enable_turnstile" value="1" ' . checked(! empty($settings['enable_turnstile']), true, false) . ' /> ' . esc_html__('Require Turnstile on [txla_login] and [txla_register].', 'tx-law-advisor') . '</label></td></tr>';
		$this->settings_row(__('Site Key', 'tx-law-advisor'), 'turnstile_site_key', (string) ($settings['turnstile_site_key'] ?? ''));
		$this->settings_row(__('Secret Key', 'tx-law-advisor'), 'turnstile_secret_key', (string) ($settings['turnstile_secret_key'] ?? ''), 'password');
		echo '</table>';

		echo '<h2 style="margin-top:32px;">' . esc_html__('Email Verification', 'tx-law-advisor') . '</h2>';
		echo '<p class="description" style="max-width:760px;">' . esc_html__('When enabled, new registrants receive a confirmation email with a one-time link. They can\'t sign in until they\'ve clicked the link. Email body supports {display_name}, {verify_url}, {site_name}.', 'tx-law-advisor') . '</p>';
		echo '<table class="form-table">';
		echo '<tr><th scope="row">' . esc_html__('Require Verification', 'tx-law-advisor') . '</th><td><label><input type="checkbox" name="require_email_verification" value="1" ' . checked(! empty($settings['require_email_verification']), true, false) . ' /> ' . esc_html__('Block sign-in until the new user confirms their email.', 'tx-law-advisor') . '</label></td></tr>';
		$this->settings_row(__('Verification Subject', 'tx-law-advisor'), 'email_verification_subject', (string) ($settings['email_verification_subject'] ?? ''));
		$this->settings_textarea_row(__('Verification Email Body', 'tx-law-advisor'), 'email_verification_body', (string) ($settings['email_verification_body'] ?? ''), 8);
		echo '</table>';
		echo '</div>';

		echo '<div class="txla-section txla-tab-panel" data-txla-panel="reviews">';
		echo '<h2 style="margin-top:0;">' . esc_html__('Owner Responses', 'tx-law-advisor') . '</h2>';
		echo '<p class="description" style="max-width:760px;">' . esc_html__('Approved attorneys with an active subscription (or a live Featured purchase) can post a single public response under each review. Disable this to hide the response form everywhere.', 'tx-law-advisor') . '</p>';
		echo '<table class="form-table">';
		echo '<tr><th scope="row">' . esc_html__('Allow Owner Responses', 'tx-law-advisor') . '</th><td><label><input type="checkbox" name="enable_review_replies" value="1" ' . checked(! empty($settings['enable_review_replies']), true, false) . ' /> ' . esc_html__('Render the "Respond as the firm" form on each approved review.', 'tx-law-advisor') . '</label></td></tr>';
		echo '</table>';

		echo '<h2 style="margin-top:32px;">' . esc_html__('Review Reports', 'tx-law-advisor') . '</h2>';
		echo '<p class="description" style="max-width:760px;">' . esc_html__('A "Report this review" link appears under every site review. Reports include a reason and optional details, are throttled per IP, and are queued for moderation in TX Law Advisor → Review Reports.', 'tx-law-advisor') . '</p>';
		echo '<table class="form-table">';
		echo '<tr><th scope="row">' . esc_html__('Enable Reporting', 'tx-law-advisor') . '</th><td><label><input type="checkbox" name="enable_review_reports" value="1" ' . checked(! empty($settings['enable_review_reports']), true, false) . ' /> ' . esc_html__('Show the "Report" link under each review.', 'tx-law-advisor') . '</label></td></tr>';
		echo '<tr><th scope="row">' . esc_html__('Email Admin on New Report', 'tx-law-advisor') . '</th><td><label><input type="checkbox" name="review_report_admin_notify" value="1" ' . checked(! empty($settings['review_report_admin_notify']), true, false) . ' /> ' . esc_html__('Send a notification to the WP admin email when a report comes in.', 'tx-law-advisor') . '</label></td></tr>';
		echo '</table>';

		echo '<h2 style="margin-top:32px;">' . esc_html__('Q&A and Messaging', 'tx-law-advisor') . '</h2>';
		echo '<p class="description" style="max-width:760px;">' . esc_html__('Avvo-style Q&A and direct messaging. Both surfaces require an active Standard ($30/mo) or Featured subscription on the attorney side.', 'tx-law-advisor') . '</p>';
		echo '<table class="form-table">';
		echo '<tr><th scope="row">' . esc_html__('Enable Q&A', 'tx-law-advisor') . '</th><td><label><input type="checkbox" name="enable_qa" value="1" ' . checked(! empty($settings['enable_qa']), true, false) . ' /> ' . esc_html__('Enable the legal-question system + [txla_qa_index] / [txla_qa_ask] shortcodes.', 'tx-law-advisor') . '</label></td></tr>';
		echo '<tr><th scope="row">' . esc_html__('Enable Messaging', 'tx-law-advisor') . '</th><td><label><input type="checkbox" name="enable_messaging" value="1" ' . checked(! empty($settings['enable_messaging']), true, false) . ' /> ' . esc_html__('Enable consumer ↔ attorney direct messaging.', 'tx-law-advisor') . '</label></td></tr>';
		echo '</table>';
		echo '</div>';

		echo '<div class="txla-section txla-tab-panel" data-txla-panel="emails">';
		echo '<h2 style="margin-top:0;">' . esc_html__('Email Templates', 'tx-law-advisor') . '</h2>';
		echo '<table class="form-table">';
		$this->settings_textarea_row(__('Claim Pending Subject', 'tx-law-advisor'), 'email_claim_pending_subject', $settings['email_claim_pending_subject'], 2);
		$this->settings_textarea_row(__('Claim Pending Body', 'tx-law-advisor'), 'email_claim_pending_body', $settings['email_claim_pending_body'], 5);
		$this->settings_textarea_row(__('Claim Approved Subject', 'tx-law-advisor'), 'email_claim_approved_subject', $settings['email_claim_approved_subject'], 2);
		$this->settings_textarea_row(__('Claim Approved Body', 'tx-law-advisor'), 'email_claim_approved_body', $settings['email_claim_approved_body'], 5);
		$this->settings_textarea_row(__('Claim Rejected Subject', 'tx-law-advisor'), 'email_claim_rejected_subject', $settings['email_claim_rejected_subject'], 2);
		$this->settings_textarea_row(__('Claim Rejected Body', 'tx-law-advisor'), 'email_claim_rejected_body', $settings['email_claim_rejected_body'], 5);
		$this->settings_textarea_row(__('Purchase Pending Subject', 'tx-law-advisor'), 'email_purchase_pending_subject', $settings['email_purchase_pending_subject'], 2);
		$this->settings_textarea_row(__('Purchase Pending Body', 'tx-law-advisor'), 'email_purchase_pending_body', $settings['email_purchase_pending_body'], 5);
		echo '</table>';
		echo '</div>';

		echo '<div class="txla-section txla-tab-panel" data-txla-panel="seo">';
		echo '<h2 style="margin-top:0;">' . esc_html__('Directory & Listing Metadata', 'tx-law-advisor') . '</h2>';
		echo '<p class="description" style="max-width:760px;">' . esc_html__('These fields control the meta description, OpenGraph, Twitter Card, and sitemap entries for the directory home, taxonomy archives, and attorney profiles. Title/description patterns support tokens: {firm_name}, {practice_area}, {city}, {site_name}.', 'tx-law-advisor') . '</p>';
		echo '<table class="form-table">';
		$this->settings_row(__('Directory Meta Title (override)', 'tx-law-advisor'), 'seo_directory_meta_title', $settings['seo_directory_meta_title']);
		$this->settings_textarea_row(__('Directory Meta Description', 'tx-law-advisor'), 'seo_directory_meta_description', (string) $settings['seo_directory_meta_description'], 3);
		$this->settings_row(__('Attorney Title Pattern', 'tx-law-advisor'), 'seo_attorney_meta_title_pattern', $settings['seo_attorney_meta_title_pattern']);
		$this->settings_row(__('Practice-Area Title Pattern', 'tx-law-advisor'), 'seo_taxonomy_meta_title_pattern', $settings['seo_taxonomy_meta_title_pattern']);
		echo '</table>';

		echo '<h2 style="margin-top:32px;">' . esc_html__('Social Sharing', 'tx-law-advisor') . '</h2>';
		echo '<p class="description" style="max-width:760px;">' . esc_html__('Used as fallbacks when an attorney profile has no logo or hero image. The default share image appears in OpenGraph and Twitter Card meta tags.', 'tx-law-advisor') . '</p>';
		echo '<table class="form-table">';

		$share_image_id  = (int) ($settings['seo_default_share_image_id'] ?? 0);
		$share_image_src = $share_image_id ? wp_get_attachment_image_url($share_image_id, 'medium') : '';
		echo '<tr><th scope="row"><label for="seo_default_share_image_id">' . esc_html__('Default Share Image', 'tx-law-advisor') . '</label></th><td>';
		echo '<input type="number" name="seo_default_share_image_id" id="seo_default_share_image_id" value="' . esc_attr((string) $share_image_id) . '" min="0" />';
		if ($share_image_src) {
			echo ' <img src="' . esc_url($share_image_src) . '" alt="" style="max-height:48px;vertical-align:middle;margin-left:8px;border-radius:6px;" />';
		}
		echo '<p class="description">' . esc_html__('Attachment ID. Upload to Media Library, then paste the ID here. 1200×630 px recommended.', 'tx-law-advisor') . '</p>';
		echo '</td></tr>';

		$this->settings_row(__('Twitter / X Handle', 'tx-law-advisor'), 'seo_twitter_handle', $settings['seo_twitter_handle']);
		$this->settings_row(__('Organization Name (Schema)', 'tx-law-advisor'), 'seo_organization_name', $settings['seo_organization_name']);
		echo '<tr><th scope="row">' . esc_html__('Render Breadcrumbs', 'tx-law-advisor') . '</th><td><label><input type="checkbox" name="seo_render_breadcrumbs" value="1" ' . checked(! empty($settings['seo_render_breadcrumbs']), true, false) . ' /> ' . esc_html__('Emit BreadcrumbList JSON-LD on attorney + practice-area pages', 'tx-law-advisor') . '</label></td></tr>';
		echo '</table>';

		echo '<h2 style="margin-top:32px;">' . esc_html__('Sitemap', 'tx-law-advisor') . '</h2>';
		echo '<p class="description" style="max-width:760px;">';
		printf(
			/* translators: 1: sitemap URL link, 2: tag name in code */
			esc_html__('WordPress core generates the sitemap index at %1$s. This plugin enriches per-attorney entries with custom priority (Pro 0.9 / Featured 0.85 / Standard 0.75 / Approved 0.6 / Other 0.5), adds %2$s timestamps, and excludes functional pages (account, login, register, claim) automatically.', 'tx-law-advisor'),
			'<a href="' . esc_url(home_url('/wp-sitemap.xml')) . '" target="_blank" rel="noopener"><code>/wp-sitemap.xml</code></a>',
			'<code>&lt;lastmod&gt;</code>'
		);
		echo '</p>';
		echo '</div>';

		echo '<div class="txla-section txla-tab-panel" data-txla-panel="ads">';
		echo '<h2 style="margin-top:0;">' . esc_html__('Ad Inventory JSON', 'tx-law-advisor') . '</h2>';
		echo '<p style="color:#5d6c84;margin-top:0;">' . esc_html__('Define ad slots as a JSON array. Each entry should include placement, label, size, and price (cents).', 'tx-law-advisor') . '</p>';
		echo '<textarea class="large-text" rows="10" name="ad_inventory_json">' . esc_textarea((string) $settings['ad_inventory_json']) . '</textarea>';
		echo '</div>';

		echo '<p style="margin-top:18px;">';
		submit_button(__('Save Settings', 'tx-law-advisor'), 'primary', 'submit', false);
		echo '</p>';
		echo '</form>';
		echo '</div></div>';
	}

	/**
	 * "Are you a Texas attorney?" call-out shown on the public directory.
	 *
	 * Auto-hidden for visitors who already have an active subscription on a
	 * linked attorney profile (no need to pitch them their own product). Other
	 * visitors — anonymous browsers, members, and attorneys with no active
	 * subscription — see a slim banner linking to the new /attorney-benefits/
	 * page.
	 *
	 * Uses inline SVG (not FontAwesome) so the directory page stays free of
	 * extra external stylesheet requests on every visit.
	 *
	 * @return string Fully-escaped HTML, or empty string when nothing should render.
	 */
	protected function render_directory_subscribe_callout(): string {
		$user_id = (int) get_current_user_id();

		if ($user_id) {
			$attorney_id = TXLA_Utils::attorney_post_for_user($user_id);
			if ($attorney_id) {
				$tier = TXLA_Utils::current_tier($attorney_id);
				if ('none' !== $tier) {
					return '';
				}
			}
		}

		// Resolve the benefits page (auto-provisioned at /attorney-benefits/)
		// with a defensive fallback in case an admin deleted/renamed it.
		$settings  = TXLA_Utils::get_settings();
		$page_id   = (int) ($settings['benefits_page_id'] ?? 0);
		$href      = $page_id ? (string) get_permalink($page_id) : '';
		if ('' === $href) {
			$page = get_page_by_path('attorney-benefits');
			if ($page instanceof WP_Post) {
				$href = (string) get_permalink($page->ID);
			}
		}
		if ('' === $href) {
			// No benefits page in the system yet — bail rather than render a broken link.
			return '';
		}

		ob_start();
		?>
		<aside class="txla-directory-subscribe-callout" role="complementary" aria-label="<?php esc_attr_e('Information for attorneys', 'tx-law-advisor'); ?>">
			<div class="txla-directory-subscribe-callout__icon" aria-hidden="true">
				<svg viewBox="0 0 24 24" width="36" height="36" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" focusable="false">
					<path d="M12 3v18" />
					<path d="M5 7h14" />
					<path d="M5 7l-2 5a4 4 0 0 0 8 0L9 7" />
					<path d="M19 7l-2 5a4 4 0 0 0 8 0l-2-5" />
					<path d="M8 21h8" />
				</svg>
			</div>
			<div class="txla-directory-subscribe-callout__body">
				<p class="txla-directory-subscribe-callout__eyebrow"><?php esc_html_e('For Texas-licensed attorneys', 'tx-law-advisor'); ?></p>
				<h3 class="txla-directory-subscribe-callout__title"><?php esc_html_e('Take control of your listing on TX Law Advisor', 'tx-law-advisor'); ?></h3>
				<p class="txla-directory-subscribe-callout__lede"><?php esc_html_e('Add a headshot and biography, respond to client reviews, message peers in the Legal Professionals Forum, and showcase your TBLS certifications — all from one membership.', 'tx-law-advisor'); ?></p>
				<ul class="txla-directory-subscribe-callout__points" aria-label="<?php esc_attr_e('Member benefits at a glance', 'tx-law-advisor'); ?>">
					<li>
						<svg aria-hidden="true" focusable="false" viewBox="0 0 16 16" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 8.5l3.2 3.2L13 5" /></svg>
						<?php esc_html_e('Headshot, biography & credentials', 'tx-law-advisor'); ?>
					</li>
					<li>
						<svg aria-hidden="true" focusable="false" viewBox="0 0 16 16" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 8.5l3.2 3.2L13 5" /></svg>
						<?php esc_html_e('Direct-message clients & peers', 'tx-law-advisor'); ?>
					</li>
					<li>
						<svg aria-hidden="true" focusable="false" viewBox="0 0 16 16" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 8.5l3.2 3.2L13 5" /></svg>
						<?php esc_html_e('Featured Attorney upgrades', 'tx-law-advisor'); ?>
					</li>
				</ul>
			</div>
			<div class="txla-directory-subscribe-callout__cta">
				<a class="txla-directory-subscribe-callout__btn" href="<?php echo esc_url($href); ?>">
					<?php esc_html_e('Why subscribe', 'tx-law-advisor'); ?>
					<svg aria-hidden="true" focusable="false" viewBox="0 0 16 16" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 8h10" /><path d="M9 4l4 4-4 4" /></svg>
				</a>
				<a class="txla-directory-subscribe-callout__link" href="<?php echo esc_url(TXLA_Utils::claim_url()); ?>">
					<?php esc_html_e('Claim my profile', 'tx-law-advisor'); ?>
				</a>
			</div>
		</aside>
		<?php
		return (string) ob_get_clean();
	}

	public function render_directory_shortcode(array $atts = array()): string {
		wp_enqueue_style('txla-frontend');
		wp_enqueue_script('txla-frontend');

		$atts = shortcode_atts(
			array(
				'practice_area' => '',
				'title'         => __('Texas Attorney Directory', 'tx-law-advisor'),
			),
			$atts,
			'txla_directory'
		);

		$terms       = TXLA_Utils::get_practice_area_terms();
		$spotlight   = $this->spotlight_attorney_cards(6, (string) $atts['practice_area']);
		$map_id      = 'txla-map-' . wp_generate_uuid4();
		$active_slug = (string) $atts['practice_area'];

		// Filter chips: imported flag facets + admin-managed board cert + Pro tier.
		$filter_chips = array(
			'pro_only'         => array('label' => __('Pro Spotlight', 'tx-law-advisor'),     'icon' => '✦'),
			'featured_only'    => array('label' => __('Featured', 'tx-law-advisor'),          'icon' => '★'),
			'board_certified'  => array('label' => __('Board Certified', 'tx-law-advisor'),   'icon' => '◆'),
			'free_consultation'=> array('label' => __('Free Consultation', 'tx-law-advisor'), 'icon' => '✓'),
			'spanish'          => array('label' => __('Habla Español', 'tx-law-advisor'),     'icon' => 'Es'),
			'online_booking'   => array('label' => __('Online Booking', 'tx-law-advisor'),    'icon' => '🗓'),
			'live_chat'        => array('label' => __('Live Chat', 'tx-law-advisor'),         'icon' => '💬'),
			'verified_google'  => array('label' => __('Google Verified', 'tx-law-advisor'),   'icon' => 'G'),
		);

		ob_start();
		?>
		<div class="txla-directory-shell" data-practice-area="<?php echo esc_attr($active_slug); ?>">
			<div class="txla-directory-hero">
				<div>
					<p class="txla-eyebrow"><?php esc_html_e('TX Law Advisor', 'tx-law-advisor'); ?></p>
					<h2><?php echo esc_html((string) $atts['title']); ?></h2>
					<p><?php esc_html_e('Map-first browsing for Texas attorneys, with featured placements, verified claims, and premium profile upgrades.', 'tx-law-advisor'); ?></p>
					<div class="txla-directory-search">
						<input type="search" class="txla-search-input" placeholder="<?php esc_attr_e('Search by firm, city, ZIP, or phone', 'tx-law-advisor'); ?>" aria-label="<?php esc_attr_e('Search attorneys', 'tx-law-advisor'); ?>" />
					</div>
				</div>
			</div>

			<?php if (! empty($spotlight)) : ?>
				<section class="txla-spotlight" aria-label="<?php esc_attr_e('Spotlight attorneys', 'tx-law-advisor'); ?>">
					<div class="txla-section-header">
						<div>
							<p class="txla-eyebrow"><?php esc_html_e('Spotlight', 'tx-law-advisor'); ?></p>
							<h3><?php esc_html_e('Pro & Featured Attorneys', 'tx-law-advisor'); ?></h3>
							<p class="txla-muted"><?php esc_html_e('Verified Pro members and admin-approved Featured firms appear here first.', 'tx-law-advisor'); ?></p>
						</div>
					</div>
					<div class="txla-spotlight-rail" role="list">
						<?php foreach ($spotlight as $card) : ?>
							<div role="listitem"><?php echo $this->render_spotlight_card_markup($card); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
						<?php endforeach; ?>
					</div>
				</section>
			<?php endif; ?>

			<section class="txla-map-panel">
				<div id="<?php echo esc_attr($map_id); ?>" class="txla-map" role="region" aria-label="<?php esc_attr_e('Attorney map', 'tx-law-advisor'); ?>"></div>
			</section>

			<?php if (! empty($terms)) : ?>
				<section class="txla-practice-filters" aria-label="<?php esc_attr_e('Filter by practice area', 'tx-law-advisor'); ?>">
					<?php foreach ($terms as $term) : ?>
						<?php $is_active = $active_slug && $active_slug === $term['slug'] ? ' is-active' : ''; ?>
						<a class="txla-practice-pill<?php echo esc_attr($is_active); ?>" href="<?php echo esc_url($term['link'] ?: '#'); ?>" data-practice-slug="<?php echo esc_attr($term['slug']); ?>">
							<?php if (! empty($term['icon_url'])) : ?>
								<img src="<?php echo esc_url($term['icon_url']); ?>" alt="" />
							<?php endif; ?>
							<span><?php echo esc_html($term['name']); ?></span>
						</a>
					<?php endforeach; ?>
				</section>
			<?php endif; ?>

			<section class="txla-facet-bar" aria-label="<?php esc_attr_e('Refine attorneys', 'tx-law-advisor'); ?>">
				<span class="txla-facet-bar__label"><?php esc_html_e('Filters', 'tx-law-advisor'); ?></span>
				<div class="txla-facet-chips">
					<?php foreach ($filter_chips as $key => $chip) : ?>
						<button type="button" class="txla-facet-chip" data-txla-facet="<?php echo esc_attr($key); ?>" aria-pressed="false">
							<span class="txla-facet-chip__icon" aria-hidden="true"><?php echo esc_html($chip['icon']); ?></span>
							<span><?php echo esc_html($chip['label']); ?></span>
						</button>
					<?php endforeach; ?>
				</div>
				<button type="button" class="txla-facet-clear" data-txla-facet-clear hidden><?php esc_html_e('Clear filters', 'tx-law-advisor'); ?></button>
			</section>

			<?php echo $this->render_directory_subscribe_callout(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped — fully escaped inside the helper ?>

			<section class="txla-list-shell">
				<div class="txla-list-header">
					<h3><?php esc_html_e('Browse Attorneys', 'tx-law-advisor'); ?></h3>
					<div class="txla-list-meta txla-muted"></div>
				</div>
				<div class="txla-list-results"></div>
				<div class="txla-list-pagination"></div>
			</section>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	public function render_featured_shortcode(array $atts = array()): string {
		$cards = $this->featured_attorney_cards((int) ($atts['limit'] ?? 6), '');
		if (empty($cards)) {
			return '';
		}

		ob_start();
		echo '<div class="txla-featured-grid">';
		foreach ($cards as $card) {
			echo $this->render_attorney_card_markup($card); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		echo '</div>';

		return (string) ob_get_clean();
	}

	/**
	 * Renders a grid of every practice-area term as clickable cards (icon + name +
	 * attorney count). Drives the "Browse by Practice Area" landing page reachable
	 * from the footer.
	 */
	public function render_practice_area_index_shortcode(array $atts = array()): string {
		wp_enqueue_style('txla-frontend');

		$atts = shortcode_atts(
			array(
				'title'       => __('Browse by Practice Area', 'tx-law-advisor'),
				'description' => __('Every practice area covered by verified Texas attorneys in our directory. Pick a category to filter the map and list to that specialty.', 'tx-law-advisor'),
			),
			$atts,
			'txla_practice_area_index'
		);

		$terms = TXLA_Utils::get_practice_area_terms();
		usort($terms, static function ($a, $b) {
			$an = (int) ($a['count'] ?? 0);
			$bn = (int) ($b['count'] ?? 0);
			if ($an === $bn) {
				return strcasecmp((string) ($a['name'] ?? ''), (string) ($b['name'] ?? ''));
			}
			return $bn - $an;
		});

		ob_start();
		?>
		<div class="txla-taxonomy-shell txla-practice-index">
			<header class="txla-directory-hero">
				<div>
					<p class="txla-eyebrow"><?php esc_html_e('Practice Areas', 'tx-law-advisor'); ?></p>
					<h1><?php echo esc_html((string) $atts['title']); ?></h1>
					<p><?php echo esc_html((string) $atts['description']); ?></p>
				</div>
			</header>

			<?php if (empty($terms)) : ?>
				<p class="txla-muted"><?php esc_html_e('No practice areas have been published yet.', 'tx-law-advisor'); ?></p>
			<?php else : ?>
				<div class="txla-practice-index-grid">
					<?php foreach ($terms as $term) :
						$count = (int) ($term['count'] ?? 0);
						?>
						<a class="txla-practice-index-card" href="<?php echo esc_url((string) ($term['link'] ?? '#')); ?>">
							<?php if (! empty($term['icon_url'])) : ?>
								<span class="txla-practice-index-card__icon" aria-hidden="true">
									<img src="<?php echo esc_url((string) $term['icon_url']); ?>" alt="" loading="lazy" />
								</span>
							<?php else : ?>
								<span class="txla-practice-index-card__icon txla-practice-index-card__icon--empty" aria-hidden="true"></span>
							<?php endif; ?>
							<span class="txla-practice-index-card__body">
								<span class="txla-practice-index-card__name"><?php echo esc_html((string) ($term['name'] ?? '')); ?></span>
								<span class="txla-practice-index-card__count">
									<?php
									printf(
										/* translators: %s attorney count */
										esc_html(_n('%s attorney', '%s attorneys', $count, 'tx-law-advisor')),
										esc_html(number_format_i18n($count))
									);
									?>
								</span>
							</span>
						</a>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Public "Why subscribe?" landing page for attorneys. Lists every benefit a
	 * paid subscription unlocks (Standard or Pro Spotlight) with FontAwesome
	 * icons and CTA buttons to the claim flow + register flow.
	 *
	 * Shortcode: [txla_benefits]
	 * Default permalink: /attorney-benefits/ (provisioned by TXLA_Install::ensure_benefits_page())
	 */
	public function render_benefits_shortcode(array $atts = array()): string {
		wp_enqueue_style('txla-frontend');

		// FontAwesome 6 Free — pulled from jsDelivr only on this page so we
		// don't bloat unrelated routes. WordPress dedupes by handle so other
		// pages that ever opt-in to FA later will share the same registration.
		if (! wp_style_is('txla-fontawesome', 'registered')) {
			wp_register_style(
				'txla-fontawesome',
				'https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.5.2/css/all.min.css',
				array(),
				'6.5.2'
			);
		}
		wp_enqueue_style('txla-fontawesome');

		$atts = shortcode_atts(
			array(
				'title'    => __('Why Texas attorneys subscribe to TX Law Advisor', 'tx-law-advisor'),
				'subtitle' => __('Claim your profile, get found by clients, and connect with the legal community — all from a single membership built specifically for Texas-licensed attorneys.', 'tx-law-advisor'),
			),
			$atts,
			'txla_benefits'
		);

		$catalog       = TXLA_Utils::tier_catalog();
		$standard_cents = (int) ($catalog['standard']['monthly_cents'] ?? 3000);
		$pro_cents      = (int) ($catalog['pro']['monthly_cents'] ?? 9900);
		$standard_label = (string) ($catalog['standard']['label'] ?? 'Standard');
		$pro_label      = (string) ($catalog['pro']['label'] ?? 'Pro Spotlight');

		$fmt = static function (int $cents): string {
			return '$' . number_format($cents / 100, ($cents % 100 === 0) ? 0 : 2);
		};

		$claim_url    = TXLA_Utils::claim_url();
		$register_url = TXLA_Utils::register_url();

		// Resolve the directory + forum landing pages portably. We prefer the
		// stored page IDs (admin can re-slug pages freely), and fall back to
		// the default slugs so the links never 404 in fresh installs.
		$settings = TXLA_Utils::get_settings();
		$directory_page_id = (int) ($settings['directory_page_id'] ?? 0);
		$directory = $directory_page_id ? (string) get_permalink($directory_page_id) : '';
		if ('' === $directory) {
			$directory = function_exists('home_url') ? home_url('/directory/') : '#';
		}
		$forum_page_id = (int) ($settings['forum_page_id'] ?? 0);
		$forum_url = $forum_page_id ? (string) get_permalink($forum_page_id) : '';
		if ('' === $forum_url) {
			$forum_url = function_exists('home_url') ? home_url('/legal-professionals-forum/') : '#';
		}

		// Benefit cards. Mark add-on / pro-only items so the badge label is
		// clear; everything else is included with any active subscription.
		$benefits = array(
			array(
				'icon'  => 'fa-solid fa-camera-retro',
				'title' => __('Add a professional headshot', 'tx-law-advisor'),
				'body'  => __('Upload your headshot directly to your attorney profile so potential clients see a real face — not a placeholder avatar — the moment they land on your listing.', 'tx-law-advisor'),
				'badge' => __('Included', 'tx-law-advisor'),
			),
			array(
				'icon'  => 'fa-solid fa-feather-pointed',
				'title' => __('Publish your biography', 'tx-law-advisor'),
				'body'  => __('Tell your story in your own words. Use the rich-text editor on your profile to share your experience, your approach to client work, and what makes your firm different.', 'tx-law-advisor'),
				'badge' => __('Included', 'tx-law-advisor'),
			),
			array(
				'icon'  => 'fa-solid fa-reply-all',
				'title' => __('Respond to client reviews', 'tx-law-advisor'),
				'body'  => __('Reply publicly to reviews left on your profile. Showcase how you handle feedback, thank happy clients, and clarify misunderstandings — all in your own voice.', 'tx-law-advisor'),
				'badge' => __('Included', 'tx-law-advisor'),
			),
			array(
				'icon'  => 'fa-solid fa-address-card',
				'title' => __('Keep your contact info current', 'tx-law-advisor'),
				'body'  => __('Update your phone number, office address, email, website, and listed practice areas any time — without waiting on an admin or filing a support ticket.', 'tx-law-advisor'),
				'badge' => __('Included', 'tx-law-advisor'),
			),
			array(
				'icon'  => 'fa-solid fa-award',
				'title' => __('Showcase your credentials', 'tx-law-advisor'),
				'body'  => __('Add Education, Work Experience, Associations, Honors, Publications, and TBLS Board Certifications. Build a complete résumé that signals real authority to prospects.', 'tx-law-advisor'),
				'badge' => __('Included', 'tx-law-advisor'),
			),
			array(
				'icon'  => 'fa-solid fa-circle-question',
				'title' => __('Answer Q&A questions', 'tx-law-advisor'),
				'body'  => __('Respond to free legal questions posted by Texans. Every answer you publish links back to your profile — durable promotion for your firm that compounds over time.', 'tx-law-advisor'),
				'badge' => __('Included', 'tx-law-advisor'),
			),
			array(
				'icon'  => 'fa-solid fa-comments',
				'title' => __('Direct message other attorneys', 'tx-law-advisor'),
				'body'  => __('Reach any other subscribed attorney privately — refer cases, ask for co-counsel, or just compare notes with peers in your practice area.', 'tx-law-advisor'),
				'badge' => __('Included', 'tx-law-advisor'),
			),
			array(
				'icon'  => 'fa-solid fa-paper-plane',
				'title' => __('Receive direct messages from clients', 'tx-law-advisor'),
				'body'  => __('Prospects can DM you straight from your profile. Conversations stay inside the platform until you decide to take them to email, phone, or a paid consultation.', 'tx-law-advisor'),
				'badge' => __('Included', 'tx-law-advisor'),
			),
			array(
				'icon'  => 'fa-solid fa-people-group',
				'title' => __('Access the Legal Professionals Forum', 'tx-law-advisor'),
				'body'  => __('A members-only message board for Texas attorneys, paralegals, and legal-team members. Talk shop, share resources, and build relationships across firms.', 'tx-law-advisor'),
				'badge' => __('Included', 'tx-law-advisor'),
				'link'  => $forum_url,
				'link_label' => __('See the forum', 'tx-law-advisor'),
			),
			array(
				'icon'  => 'fa-solid fa-star',
				'title' => __('Become a Featured Attorney', 'tx-law-advisor'),
				'body'  => sprintf(
					/* translators: %s: name of the Pro tier */
					__('Upgrade to %s and your profile pins to the top of the directory, every relevant practice-area page, and every search result that matches your specialties.', 'tx-law-advisor'),
					$pro_label
				),
				'badge' => $pro_label,
				'badge_style' => 'pro',
				'link'  => $directory,
				'link_label' => __('See the directory', 'tx-law-advisor'),
			),
			array(
				'icon'  => 'fa-solid fa-rectangle-ad',
				'title' => __('Purchase advertisement space', 'tx-law-advisor'),
				'body'  => __('Buy promoted placements across high-traffic pages on txlawadvisor.com — homepage, directory, practice-area pages, and individual attorney listings — billed monthly through your existing Stripe account.', 'tx-law-advisor'),
				'badge' => __('Add-on', 'tx-law-advisor'),
				'badge_style' => 'addon',
			),
		);

		ob_start();
		?>
		<div class="txla-taxonomy-shell txla-benefits-shell">
			<header class="txla-benefits-hero">
				<div class="txla-benefits-hero__copy">
					<p class="txla-eyebrow"><?php esc_html_e('For Attorneys', 'tx-law-advisor'); ?></p>
					<h1><?php echo esc_html((string) $atts['title']); ?></h1>
					<p class="txla-benefits-hero__lede"><?php echo esc_html((string) $atts['subtitle']); ?></p>

					<div class="txla-benefits-hero__cta">
						<a class="txla-benefits-btn txla-benefits-btn--primary" href="<?php echo esc_url($claim_url); ?>">
							<i class="fa-solid fa-id-badge" aria-hidden="true"></i>
							<?php esc_html_e('Claim my profile', 'tx-law-advisor'); ?>
						</a>
						<a class="txla-benefits-btn txla-benefits-btn--ghost" href="<?php echo esc_url($register_url); ?>">
							<i class="fa-solid fa-user-plus" aria-hidden="true"></i>
							<?php esc_html_e('Create an account', 'tx-law-advisor'); ?>
						</a>
					</div>

					<ul class="txla-benefits-hero__pricerow" aria-label="<?php esc_attr_e('Subscription tiers', 'tx-law-advisor'); ?>">
						<li>
							<strong><?php echo esc_html($standard_label); ?></strong>
							<span><?php echo esc_html(sprintf(/* translators: %s: monthly price */ __('%s/month', 'tx-law-advisor'), $fmt($standard_cents))); ?></span>
						</li>
						<li>
							<strong><?php echo esc_html($pro_label); ?></strong>
							<span><?php echo esc_html(sprintf(/* translators: %s: monthly price */ __('%s/month', 'tx-law-advisor'), $fmt($pro_cents))); ?></span>
						</li>
						<li class="txla-benefits-hero__cancel">
							<i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
							<?php esc_html_e('Cancel anytime', 'tx-law-advisor'); ?>
						</li>
					</ul>
				</div>

				<aside class="txla-benefits-hero__badge" aria-hidden="true">
					<div class="txla-benefits-hero__badgeRing">
						<i class="fa-solid fa-scale-balanced"></i>
					</div>
					<p><?php esc_html_e('Built for Texas-licensed attorneys', 'tx-law-advisor'); ?></p>
				</aside>
			</header>

			<section class="txla-benefits-grid" aria-label="<?php esc_attr_e('What you get with a subscription', 'tx-law-advisor'); ?>">
				<?php foreach ($benefits as $b) :
					$badge_class = 'txla-benefits-card__badge';
					$badge_style = (string) ($b['badge_style'] ?? '');
					if ('pro' === $badge_style) {
						$badge_class .= ' is-pro';
					} elseif ('addon' === $badge_style) {
						$badge_class .= ' is-addon';
					}
				?>
					<article class="txla-benefits-card">
						<span class="txla-benefits-card__icon" aria-hidden="true">
							<i class="<?php echo esc_attr((string) $b['icon']); ?>"></i>
						</span>
						<h3 class="txla-benefits-card__title"><?php echo esc_html((string) $b['title']); ?></h3>
						<p class="txla-benefits-card__body"><?php echo esc_html((string) $b['body']); ?></p>
						<div class="txla-benefits-card__footer">
							<span class="<?php echo esc_attr($badge_class); ?>"><?php echo esc_html((string) ($b['badge'] ?? '')); ?></span>
							<?php if (! empty($b['link'])) : ?>
								<a class="txla-benefits-card__link" href="<?php echo esc_url((string) $b['link']); ?>">
									<?php echo esc_html((string) ($b['link_label'] ?? __('Learn more', 'tx-law-advisor'))); ?>
									<i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
								</a>
							<?php endif; ?>
						</div>
					</article>
				<?php endforeach; ?>
			</section>

			<section class="txla-benefits-closer">
				<div class="txla-benefits-closer__copy">
					<h2><?php esc_html_e('Ready to take control of your listing?', 'tx-law-advisor'); ?></h2>
					<p>
						<?php
						printf(
							/* translators: 1: Standard tier name, 2: Standard price/mo, 3: Pro tier name, 4: Pro price/mo */
							esc_html__('Get started today. %1$s membership is %2$s/month; upgrade to %3$s at %4$s/month any time to add Featured placement across the entire directory.', 'tx-law-advisor'),
							esc_html($standard_label),
							esc_html($fmt($standard_cents)),
							esc_html($pro_label),
							esc_html($fmt($pro_cents))
						);
						?>
					</p>
				</div>
				<div class="txla-benefits-closer__cta">
					<a class="txla-benefits-btn txla-benefits-btn--primary" href="<?php echo esc_url($claim_url); ?>">
						<i class="fa-solid fa-id-badge" aria-hidden="true"></i>
						<?php esc_html_e('Claim my profile', 'tx-law-advisor'); ?>
					</a>
					<a class="txla-benefits-btn txla-benefits-btn--ghost" href="<?php echo esc_url($register_url); ?>">
						<i class="fa-solid fa-user-plus" aria-hidden="true"></i>
						<?php esc_html_e('Create an account', 'tx-law-advisor'); ?>
					</a>
				</div>
			</section>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Public Q&A landing — list of topics in mega-menu-style columns plus a
	 * featured-questions feed and a prominent "Ask a Free Question" CTA.
	 */
	public function render_qa_index_shortcode(array $atts = array()): string {
		wp_enqueue_style('txla-frontend');
		wp_enqueue_script('txla-frontend');

		$topics = TXLA_Utils::legal_topic_seed();
		$ask_url = TXLA_Utils::qa_ask_url();

		// Recent published questions (latest 6) — shown in the right rail.
		$recent_query = new WP_Query(array(
			'post_type'      => 'txla_question',
			'post_status'    => 'publish',
			'posts_per_page' => 6,
			'orderby'        => 'date',
			'order'          => 'DESC',
			'no_found_rows'  => true,
		));

		ob_start();
		?>
		<div class="txla-qa-shell">
			<header class="txla-qa-hero">
				<div>
					<p class="txla-eyebrow"><?php esc_html_e('Legal Topics & Q&A', 'tx-law-advisor'); ?></p>
					<h1><?php esc_html_e('Research Texas legal questions', 'tx-law-advisor'); ?></h1>
					<p><?php esc_html_e('Browse legal topics, read Q&A from licensed Texas attorneys, or ask your own free question.', 'tx-law-advisor'); ?></p>
				</div>
				<div class="txla-qa-hero__cta">
					<a class="txla-button" href="<?php echo esc_url($ask_url); ?>"><?php esc_html_e('Ask a Free Question', 'tx-law-advisor'); ?></a>
					<small class="txla-muted"><?php esc_html_e('Free • Anonymous • Texas-licensed attorneys', 'tx-law-advisor'); ?></small>
				</div>
			</header>

			<section class="txla-qa-topics">
				<h2><?php esc_html_e('Browse legal topics', 'tx-law-advisor'); ?></h2>
				<div class="txla-qa-topics__grid">
					<?php foreach ($topics as $slug => $topic) :
						$parent_term = get_term_by('slug', $slug, 'txla_legal_topic');
						$parent_link = $parent_term ? get_term_link($parent_term) : add_query_arg('topic', $slug, TXLA_Utils::qa_index_url());
						?>
						<div class="txla-qa-topic">
							<h3><a href="<?php echo esc_url((string) $parent_link); ?>"><?php echo esc_html((string) $topic['name']); ?></a></h3>
							<?php if (! empty($topic['children'])) : ?>
								<ul>
									<?php foreach ($topic['children'] as $child_slug => $child_label) :
										$child_term = get_term_by('slug', $child_slug, 'txla_legal_topic');
										$child_link = $child_term ? get_term_link($child_term) : add_query_arg('topic', $child_slug, TXLA_Utils::qa_index_url());
										?>
										<li><a href="<?php echo esc_url((string) $child_link); ?>"><?php echo esc_html((string) $child_label); ?></a></li>
									<?php endforeach; ?>
								</ul>
							<?php endif; ?>
						</div>
					<?php endforeach; ?>
				</div>
			</section>

			<?php if ($recent_query->have_posts()) : ?>
				<section class="txla-qa-recent">
					<h2><?php esc_html_e('Recently asked', 'tx-law-advisor'); ?></h2>
					<ul class="txla-qa-recent__list">
						<?php while ($recent_query->have_posts()) : $recent_query->the_post();
							$qid = get_the_ID();
							$terms = wp_get_post_terms($qid, 'txla_legal_topic');
							$topic_term = is_array($terms) && !empty($terms) ? $terms[0] : null;
							$count = TXLA_QA::answer_count((int) $qid);
						?>
							<li class="txla-qa-recent__item">
								<a class="txla-qa-recent__title" href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
								<div class="txla-qa-recent__meta">
									<?php if ($topic_term instanceof WP_Term) : ?>
										<a class="txla-qa-pill" href="<?php echo esc_url((string) get_term_link($topic_term)); ?>"><?php echo esc_html($topic_term->name); ?></a>
									<?php endif; ?>
									<span class="txla-muted"><?php echo esc_html(sprintf(_n('%d answer', '%d answers', $count, 'tx-law-advisor'), $count)); ?></span>
								</div>
							</li>
						<?php endwhile; wp_reset_postdata(); ?>
					</ul>
				</section>
			<?php endif; ?>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * The "Ask a Free Question" form — usable without a login. Posts via REST,
	 * shows a success state with a "Create an account" CTA after submission.
	 */
	public function render_qa_ask_shortcode(array $atts = array()): string {
		wp_enqueue_style('txla-frontend');
		wp_enqueue_script('txla-frontend');

		$logged_in = is_user_logged_in();
		$current_email = $logged_in ? wp_get_current_user()->user_email : '';

		ob_start();
		?>
		<div class="txla-qa-shell txla-qa-ask">
			<aside class="txla-qa-ask__intro">
				<span class="txla-qa-ask__icon" aria-hidden="true">💬</span>
				<h1><?php esc_html_e('Have a Legal Question? Get a Free Answer from a Licensed Texas Attorney', 'tx-law-advisor'); ?></h1>
				<p><?php esc_html_e('Submit your question in minutes and receive answers from experienced lawyers near you.', 'tx-law-advisor'); ?></p>
				<div class="txla-qa-ask__how">
					<h3><?php esc_html_e('How it works', 'tx-law-advisor'); ?></h3>
					<ul>
						<li><?php esc_html_e('Ask your question — it\'s free and anonymous.', 'tx-law-advisor'); ?></li>
						<li><?php esc_html_e('Get notified when a lawyer responds — usually within 12 hours.', 'tx-law-advisor'); ?></li>
						<li><?php esc_html_e('Ask follow-up questions to make sure you understand your options.', 'tx-law-advisor'); ?></li>
					</ul>
				</div>
			</aside>

			<form class="txla-qa-ask__form" data-txla-qa-ask>
				<label>
					<span><?php esc_html_e('Ask your question', 'tx-law-advisor'); ?> <em>*</em></span>
					<input type="text" name="title" maxlength="200" required placeholder="<?php esc_attr_e('Start with "how", "what", "why", "can I…"', 'tx-law-advisor'); ?>" />
				</label>
				<label>
					<span><?php esc_html_e('Explain your situation', 'tx-law-advisor'); ?> <em>*</em></span>
					<textarea name="body" rows="6" maxlength="3000" required placeholder="<?php esc_attr_e('Provide key details. No need to get it perfect — you can always ask follow-up questions later.', 'tx-law-advisor'); ?>"></textarea>
				</label>
				<label>
					<span><?php esc_html_e('Subject area', 'tx-law-advisor'); ?></span>
					<select name="topic">
						<option value=""><?php esc_html_e('Auto-detect — let us pick the best topic', 'tx-law-advisor'); ?></option>
						<?php foreach (TXLA_Utils::legal_topic_options() as $opt) : ?>
							<option value="<?php echo esc_attr($opt['value']); ?>"><?php echo esc_html($opt['label']); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
				<div class="txla-grid-2">
					<label>
						<span><?php esc_html_e('City', 'tx-law-advisor'); ?> <em>*</em></span>
						<input type="text" name="city" required />
					</label>
					<label>
						<span><?php esc_html_e('State', 'tx-law-advisor'); ?> <em>*</em></span>
						<select name="state" required>
							<option value=""><?php esc_html_e('Select state…', 'tx-law-advisor'); ?></option>
							<?php foreach (self::us_states() as $abbr => $name) : ?>
								<option value="<?php echo esc_attr($abbr); ?>" <?php selected('TX', $abbr); ?>><?php echo esc_html($name . ' (' . $abbr . ')'); ?></option>
							<?php endforeach; ?>
						</select>
					</label>
				</div>
				<label>
					<span><?php esc_html_e('Email address', 'tx-law-advisor'); ?> <?php if (! $logged_in) : ?><em>*</em><?php endif; ?></span>
					<input type="email" name="email" value="<?php echo esc_attr($current_email); ?>" <?php if (! $logged_in) : ?>required<?php endif; ?> />
					<small class="txla-muted"><?php esc_html_e('Your email is private. We use it to notify you when an attorney responds.', 'tx-law-advisor'); ?></small>
				</label>

				<div class="txla-form-message" role="status" aria-live="polite"></div>
				<button class="txla-button" type="submit"><?php esc_html_e('Submit Now', 'tx-law-advisor'); ?></button>
				<p class="txla-muted txla-qa-ask__legal"><?php esc_html_e('Questions are posted anonymously. Submitting a question does NOT create an attorney-client relationship.', 'tx-law-advisor'); ?></p>
			</form>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Messaging inbox + thread view. Logged-in only — anonymous users see a
	 * sign-in CTA (the "Send Message" button on attorney profiles is the entry
	 * point for unauthenticated visitors).
	 */
	public function render_messages_shortcode(array $atts = array()): string {
		wp_enqueue_style('txla-frontend');
		wp_enqueue_script('txla-frontend');

		if (! is_user_logged_in()) {
			return $this->render_login_shortcode(array('title' => __('Sign in to view your messages', 'tx-law-advisor')));
		}

		$user_id = get_current_user_id();
		$threads = TXLA_Messaging::list_threads_for_user($user_id);

		ob_start();
		?>
		<div class="txla-messages-shell" data-txla-messages>
			<aside class="txla-messages__sidebar">
				<header><h2><?php esc_html_e('Messages', 'tx-law-advisor'); ?></h2></header>
				<?php if (empty($threads)) : ?>
					<p class="txla-muted"><?php esc_html_e('No conversations yet.', 'tx-law-advisor'); ?></p>
				<?php else : ?>
					<ul class="txla-thread-list">
						<?php foreach ($threads as $t) : ?>
							<li>
								<button class="txla-thread-list__item<?php echo $t['unread'] ? ' is-unread' : ''; ?>" data-thread="<?php echo esc_attr($t['thread_id']); ?>">
									<?php if (! empty($t['attorney_photo'])) : ?>
										<img class="txla-thread-list__avatar" src="<?php echo esc_url($t['attorney_photo']); ?>" alt="" />
									<?php else : ?>
										<span class="txla-thread-list__avatar txla-thread-list__avatar--placeholder" aria-hidden="true"></span>
									<?php endif; ?>
									<span class="txla-thread-list__body">
										<span class="txla-thread-list__name"><?php echo esc_html((string) $t['attorney_name']); ?></span>
										<span class="txla-thread-list__excerpt"><?php echo esc_html((string) $t['last_body_excerpt']); ?></span>
									</span>
									<?php if ($t['unread']) : ?>
										<span class="txla-thread-list__badge"><?php echo (int) $t['unread']; ?></span>
									<?php endif; ?>
								</button>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</aside>

			<section class="txla-messages__thread" data-txla-thread>
				<div class="txla-messages__empty"><p class="txla-muted"><?php esc_html_e('Select a conversation to view messages.', 'tx-law-advisor'); ?></p></div>
			</section>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Legal Professionals Forum index — the gated landing page hosted at
	 * /legal-professionals-forum/. Branches:
	 *   1. Not logged in: show a sign-in prompt.
	 *   2. Logged in but not a subscribed attorney: show a subscribe CTA.
	 *   3. Subscribed attorney: render the category grid + recent activity +
	 *      a "Start a thread" button that mounts the composer.
	 */
	public function render_forum_shortcode(array $atts = array()): string {
		wp_enqueue_style('txla-frontend');
		wp_enqueue_script('txla-frontend');

		if (! TXLA_Utils::forum_enabled()) {
			return '<div class="txla-forum-shell"><div class="txla-forum-locked"><h2>' .
				esc_html__('Forum is temporarily unavailable.', 'tx-law-advisor') .
				'</h2><p class="txla-muted">' .
				esc_html__('Please check back soon.', 'tx-law-advisor') .
				'</p></div></div>';
		}

		if (! is_user_logged_in()) {
			ob_start();
			?>
			<div class="txla-forum-shell">
				<div class="txla-forum-locked">
					<p class="txla-eyebrow"><?php esc_html_e('Legal Professionals Forum', 'tx-law-advisor'); ?></p>
					<h1><?php esc_html_e('A private board for verified Texas attorneys', 'tx-law-advisor'); ?></h1>
					<p><?php esc_html_e('Sign in with your attorney account to access threads, post replies, and share resources with peers.', 'tx-law-advisor'); ?></p>
					<div class="txla-forum-locked__actions">
						<a class="txla-button" href="<?php echo esc_url(TXLA_Utils::login_url()); ?>"><?php esc_html_e('Sign in', 'tx-law-advisor'); ?></a>
						<a class="txla-button-secondary" href="<?php echo esc_url(TXLA_Utils::register_url()); ?>"><?php esc_html_e('Create an account', 'tx-law-advisor'); ?></a>
					</div>
				</div>
			</div>
			<?php
			return (string) ob_get_clean();
		}

		$user_id     = get_current_user_id();
		$can_use     = TXLA_Utils::user_can_use_forum($user_id);
		$attorney_id = TXLA_Utils::attorney_post_for_user($user_id);

		if (! $can_use) {
			$subscribe_url = $attorney_id ? get_permalink($attorney_id) : TXLA_Utils::account_url();
			ob_start();
			?>
			<div class="txla-forum-shell">
				<div class="txla-forum-locked">
					<p class="txla-eyebrow"><?php esc_html_e('Subscription required', 'tx-law-advisor'); ?></p>
					<h1><?php esc_html_e('Legal Professionals Forum', 'tx-law-advisor'); ?></h1>
					<p>
						<?php if ($attorney_id) : ?>
							<?php esc_html_e('The forum is open to attorneys with an active subscription. Resubscribe to rejoin the conversation.', 'tx-law-advisor'); ?>
						<?php else : ?>
							<?php esc_html_e('The forum is open to verified Texas attorneys. Claim your profile and start a subscription to join.', 'tx-law-advisor'); ?>
						<?php endif; ?>
					</p>
					<div class="txla-forum-locked__actions">
						<a class="txla-button" href="<?php echo esc_url((string) $subscribe_url); ?>">
							<?php echo esc_html($attorney_id ? __('Manage subscription', 'tx-law-advisor') : __('Claim your profile', 'tx-law-advisor')); ?>
						</a>
					</div>
				</div>
			</div>
			<?php
			return (string) ob_get_clean();
		}

		// Subscribed attorney — render the live forum UI.
		$categories = get_terms(array(
			'taxonomy'   => 'txla_forum_category',
			'hide_empty' => false,
			'orderby'    => 'name',
		));

		$recent_query = new WP_Query(array(
			'post_type'      => 'txla_forum_thread',
			'post_status'    => 'publish',
			'posts_per_page' => 10,
			'orderby'        => 'date',
			'order'          => 'DESC',
			'no_found_rows'  => true,
		));

		$category_options = array();
		if (is_array($categories)) {
			foreach ($categories as $term) {
				if ($term instanceof WP_Term) {
					$category_options[$term->slug] = $term->name;
				}
			}
		}

		ob_start();
		?>
		<div class="txla-forum-shell" data-txla-forum>
			<header class="txla-forum-hero">
				<div>
					<p class="txla-eyebrow"><?php esc_html_e('Legal Professionals Forum', 'tx-law-advisor'); ?></p>
					<h1><?php esc_html_e('For verified Texas attorneys, by verified Texas attorneys', 'tx-law-advisor'); ?></h1>
					<p><?php esc_html_e('Share questions, war stories, and resources with peers across the state. Posts here are private to subscribed attorneys.', 'tx-law-advisor'); ?></p>
				</div>
				<div class="txla-forum-hero__cta">
					<button type="button" class="txla-button" data-txla-forum-new-thread>
						<?php esc_html_e('Start a thread', 'tx-law-advisor'); ?>
					</button>
					<small class="txla-muted"><?php esc_html_e('Private · Attorneys only · 10 MB attachments', 'tx-law-advisor'); ?></small>
				</div>
			</header>

			<section class="txla-forum-categories" aria-label="<?php esc_attr_e('Categories', 'tx-law-advisor'); ?>">
				<h2><?php esc_html_e('Browse categories', 'tx-law-advisor'); ?></h2>
				<div class="txla-forum-categories__grid">
					<button type="button" class="txla-forum-category is-active" data-txla-forum-filter="">
						<span class="txla-forum-category__name"><?php esc_html_e('All threads', 'tx-law-advisor'); ?></span>
						<span class="txla-forum-category__count" data-txla-forum-count="all">—</span>
					</button>
					<?php foreach ($category_options as $slug => $name) :
						$term = get_term_by('slug', $slug, 'txla_forum_category');
						$count = $term instanceof WP_Term ? (int) $term->count : 0;
					?>
						<button type="button" class="txla-forum-category" data-txla-forum-filter="<?php echo esc_attr($slug); ?>">
							<span class="txla-forum-category__name"><?php echo esc_html($name); ?></span>
							<span class="txla-forum-category__count"><?php echo esc_html(number_format_i18n($count)); ?></span>
						</button>
					<?php endforeach; ?>
				</div>
			</section>

			<section class="txla-forum-threads" aria-label="<?php esc_attr_e('Threads', 'tx-law-advisor'); ?>">
				<header class="txla-forum-threads__header">
					<h2 data-txla-forum-threads-heading><?php esc_html_e('Recent activity', 'tx-law-advisor'); ?></h2>
					<label class="txla-forum-search">
						<span class="screen-reader-text"><?php esc_html_e('Search', 'tx-law-advisor'); ?></span>
						<input type="search" name="q" placeholder="<?php esc_attr_e('Search threads…', 'tx-law-advisor'); ?>" data-txla-forum-search />
					</label>
				</header>
				<div class="txla-forum-threads__list" data-txla-forum-threads role="list">
					<?php if ($recent_query->have_posts()) : while ($recent_query->have_posts()) : $recent_query->the_post();
						$tid    = (int) get_the_ID();
						$thread = TXLA_Forum::format_thread($tid, false);
						if (empty($thread)) continue;
					?>
						<a class="txla-forum-thread-card" href="<?php echo esc_url((string) $thread['permalink']); ?>" role="listitem">
							<div class="txla-forum-thread-card__head">
								<?php if (! empty($thread['category'])) : ?>
									<span class="txla-forum-thread-card__category"><?php echo esc_html((string) $thread['category']['name']); ?></span>
								<?php endif; ?>
								<span class="txla-forum-thread-card__time"><?php echo esc_html((string) ($thread['last_activity_human'] ?: $thread['created_human'])); ?></span>
							</div>
							<h3 class="txla-forum-thread-card__title"><?php echo esc_html((string) $thread['title']); ?></h3>
							<p class="txla-forum-thread-card__excerpt"><?php echo esc_html((string) ($thread['excerpt'] ?? '')); ?></p>
							<footer class="txla-forum-thread-card__meta">
								<span class="txla-forum-author">
									<?php if (! empty($thread['author']['photo_url'])) : ?>
										<img class="txla-forum-author__avatar" src="<?php echo esc_url((string) $thread['author']['photo_url']); ?>" alt="" />
									<?php else : ?>
										<span class="txla-forum-author__avatar txla-forum-author__avatar--placeholder" aria-hidden="true"></span>
									<?php endif; ?>
									<span class="txla-forum-author__name"><?php echo esc_html((string) ($thread['author']['display_name'] ?: __('Attorney', 'tx-law-advisor'))); ?></span>
									<?php if (! empty($thread['author']['firm_name'])) : ?>
										<span class="txla-forum-author__firm"><?php echo esc_html((string) $thread['author']['firm_name']); ?></span>
									<?php endif; ?>
								</span>
								<span class="txla-forum-thread-card__replies">
									<?php echo esc_html(sprintf(
										/* translators: %d: reply count */
										_n('%d reply', '%d replies', (int) $thread['reply_count'], 'tx-law-advisor'),
										(int) $thread['reply_count']
									)); ?>
								</span>
							</footer>
						</a>
					<?php endwhile; wp_reset_postdata(); else : ?>
						<div class="txla-forum-empty">
							<p><?php esc_html_e('No threads yet — be the first to start one.', 'tx-law-advisor'); ?></p>
						</div>
					<?php endif; ?>
				</div>
				<div class="txla-forum-threads__loadmore" data-txla-forum-loadmore hidden>
					<button type="button" class="txla-button-secondary"><?php esc_html_e('Load more', 'tx-law-advisor'); ?></button>
				</div>
			</section>

			<!-- Composer modal for creating a new thread. Hidden by default; opened
			     by the "Start a thread" button via data-txla-forum-new-thread. -->
			<div class="txla-forum-modal" data-txla-forum-modal hidden aria-hidden="true" role="dialog" aria-labelledby="txla-forum-new-title">
				<div class="txla-forum-modal__backdrop" data-txla-forum-close></div>
				<form class="txla-forum-modal__panel" data-txla-forum-new-form>
					<header class="txla-forum-modal__header">
						<h2 id="txla-forum-new-title"><?php esc_html_e('Start a new thread', 'tx-law-advisor'); ?></h2>
						<button type="button" class="txla-forum-modal__close" data-txla-forum-close aria-label="<?php esc_attr_e('Close', 'tx-law-advisor'); ?>">×</button>
					</header>
					<label>
						<span><?php esc_html_e('Title', 'tx-law-advisor'); ?> <em>*</em></span>
						<input type="text" name="title" maxlength="180" required placeholder="<?php esc_attr_e('Short, specific, and searchable…', 'tx-law-advisor'); ?>" />
					</label>
					<label>
						<span><?php esc_html_e('Category', 'tx-law-advisor'); ?> <em>*</em></span>
						<select name="category" required>
							<option value=""><?php esc_html_e('Choose a category…', 'tx-law-advisor'); ?></option>
							<?php foreach ($category_options as $slug => $name) : ?>
								<option value="<?php echo esc_attr($slug); ?>"><?php echo esc_html($name); ?></option>
							<?php endforeach; ?>
						</select>
					</label>
					<label>
						<span><?php esc_html_e('Your post', 'tx-law-advisor'); ?> <em>*</em></span>
						<textarea name="body" rows="8" required placeholder="<?php esc_attr_e('Share context, facts, citations — whatever helps peers respond.', 'tx-law-advisor'); ?>"></textarea>
					</label>
					<div class="txla-forum-attachments" data-txla-forum-attachments>
						<label class="txla-forum-attachments__drop">
							<input type="file" multiple accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.heic" data-txla-forum-file-input />
							<span>
								<strong><?php esc_html_e('Attach files', 'tx-law-advisor'); ?></strong>
								<small><?php esc_html_e('PDF, DOC, DOCX, JPG, PNG, HEIC · 10 MB each · 5 files max', 'tx-law-advisor'); ?></small>
							</span>
						</label>
						<ul class="txla-forum-attachments__list" data-txla-forum-attachments-list></ul>
					</div>
					<p class="txla-forum-modal__notice txla-muted">
						<?php esc_html_e('You will have 15 minutes to edit or delete your thread after posting.', 'tx-law-advisor'); ?>
					</p>
					<div class="txla-form-message" role="status" aria-live="polite" data-txla-forum-new-message></div>
					<footer class="txla-forum-modal__footer">
						<button type="button" class="txla-button-secondary" data-txla-forum-close><?php esc_html_e('Cancel', 'tx-law-advisor'); ?></button>
						<button type="submit" class="txla-button"><?php esc_html_e('Post thread', 'tx-law-advisor'); ?></button>
					</footer>
				</form>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	public function render_login_shortcode(array $atts = array()): string {
		wp_enqueue_style('txla-frontend');
		wp_enqueue_script('txla-frontend');

		$atts = shortcode_atts(
			array(
				'redirect' => '',
				'title'    => __('Sign In', 'tx-law-advisor'),
			),
			$atts,
			'txla_login'
		);

		if (is_user_logged_in()) {
			$account = TXLA_Utils::account_url();
			ob_start();
			?>
			<div class="txla-auth-shell">
				<div class="txla-auth-card">
					<p class="txla-eyebrow"><?php esc_html_e('Already signed in', 'tx-law-advisor'); ?></p>
					<h2><?php echo esc_html(wp_get_current_user()->display_name); ?></h2>
					<p><?php esc_html_e('You are already logged in.', 'tx-law-advisor'); ?></p>
					<div class="txla-auth-actions">
						<a class="txla-button" href="<?php echo esc_url($account); ?>"><?php esc_html_e('Go to My Account', 'tx-law-advisor'); ?></a>
						<a class="txla-button-secondary" href="<?php echo esc_url(wp_logout_url($account)); ?>"><?php esc_html_e('Log Out', 'tx-law-advisor'); ?></a>
					</div>
				</div>
			</div>
			<?php
			return (string) ob_get_clean();
		}

		$register_url = TXLA_Utils::register_url();
		$reset_url    = TXLA_Utils::reset_password_url();
		$redirect     = (string) $atts['redirect'];

		ob_start();
		?>
		<div class="txla-auth-shell">
			<div class="txla-auth-card">
				<h2><?php echo esc_html((string) $atts['title']); ?></h2>
				<p><?php esc_html_e('Sign in to ask questions, message attorneys, and manage your account.', 'tx-law-advisor'); ?></p>

				<form class="txla-login-form txla-form-grid" data-redirect="<?php echo esc_attr($redirect); ?>">
					<label>
						<?php esc_html_e('Email', 'tx-law-advisor'); ?>
						<input type="email" name="email" autocomplete="email" required />
					</label>
					<label>
						<?php esc_html_e('Password', 'tx-law-advisor'); ?>
						<input type="password" name="password" autocomplete="current-password" required />
					</label>
					<label class="txla-inline-check">
						<input type="checkbox" name="remember" value="1" /> <?php esc_html_e('Keep me signed in', 'tx-law-advisor'); ?>
					</label>
					<div class="txla-form-message" role="status" aria-live="polite"></div>
					<div class="txla-auth-actions">
						<button class="txla-button" type="submit"><?php esc_html_e('Sign In', 'tx-law-advisor'); ?></button>
						<a class="txla-button-secondary" href="<?php echo esc_url($register_url); ?>"><?php esc_html_e('Create Account', 'tx-law-advisor'); ?></a>
					</div>
					<p class="txla-muted"><a href="<?php echo esc_url($reset_url); ?>"><?php esc_html_e('Forgot your password?', 'tx-law-advisor'); ?></a></p>
				</form>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Custom front-end "Reset Password" experience. Replaces the bare
	 * wp-login.php reset screen with branded UI. Renders two states:
	 *
	 *  - Request mode (default): user enters their email, we send the reset
	 *    link via WordPress core (which our filters rewrite to point at this
	 *    same page with ?key=&login=).
	 *  - Set-new-password mode: triggered when ?key= and ?login= are present
	 *    in the URL. Validates the reset key, then lets the user choose a
	 *    new password and signs them in.
	 */
	public function render_reset_password_shortcode(array $atts = array()): string {
		wp_enqueue_style('txla-frontend');
		wp_enqueue_script('txla-frontend');

		$atts = shortcode_atts(
			array(
				'title' => __('Reset Password', 'tx-law-advisor'),
			),
			$atts,
			'txla_reset_password'
		);

		$login_url = TXLA_Utils::login_url();

		// Already signed in? Most people landing here just want to change
		// their password, so we route them to the account dashboard rather
		// than letting them request a reset email for themselves.
		if (is_user_logged_in() && empty($_GET['key'])) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$account = TXLA_Utils::account_url();
			ob_start();
			?>
			<div class="txla-auth-shell">
				<div class="txla-auth-card">
					<p class="txla-eyebrow"><?php esc_html_e('Already signed in', 'tx-law-advisor'); ?></p>
					<h2><?php echo esc_html(wp_get_current_user()->display_name); ?></h2>
					<p><?php esc_html_e('You are already signed in. You can change your password from your account profile.', 'tx-law-advisor'); ?></p>
					<div class="txla-auth-actions">
						<a class="txla-button" href="<?php echo esc_url($account); ?>"><?php esc_html_e('Go to My Account', 'tx-law-advisor'); ?></a>
						<a class="txla-button-secondary" href="<?php echo esc_url(wp_logout_url(TXLA_Utils::reset_password_url())); ?>"><?php esc_html_e('Sign out & reset password', 'tx-law-advisor'); ?></a>
					</div>
				</div>
			</div>
			<?php
			return (string) ob_get_clean();
		}

		$key       = isset($_GET['key'])   ? sanitize_text_field(wp_unslash((string) $_GET['key']))   : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$login_arg = isset($_GET['login']) ? sanitize_text_field(wp_unslash((string) $_GET['login'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		$mode             = '';
		$key_user_display = '';
		$key_error        = '';

		if ('' !== $key && '' !== $login_arg) {
			$mode = 'set';
			$user = check_password_reset_key($key, $login_arg);
			if (is_wp_error($user)) {
				$key_error = ('expired_key' === $user->get_error_code() || 'invalid_key' === $user->get_error_code())
					? __('This password reset link is invalid or has expired. Please request a new one below.', 'tx-law-advisor')
					: $user->get_error_message();
				$mode = 'request';
			} else {
				$key_user_display = (string) ($user instanceof WP_User ? $user->user_login : $login_arg);
			}
		} else {
			$mode = 'request';
		}

		ob_start();
		?>
		<div class="txla-auth-shell">
			<div class="txla-auth-card">
				<?php if ('set' === $mode) : ?>
					<p class="txla-eyebrow"><?php esc_html_e('Choose a new password', 'tx-law-advisor'); ?></p>
					<h2><?php echo esc_html((string) $atts['title']); ?></h2>
					<p><?php
						/* translators: %s: account username (escaped) */
						printf(
							esc_html__('Setting a new password for %s. Make it at least 8 characters and try to mix letters, numbers, and symbols.', 'tx-law-advisor'),
							'<strong>' . esc_html($key_user_display) . '</strong>'
						);
					?></p>

					<form class="txla-reset-password-form txla-form-grid" data-mode="set">
						<input type="hidden" name="key"   value="<?php echo esc_attr($key); ?>" />
						<input type="hidden" name="login" value="<?php echo esc_attr($login_arg); ?>" />
						<label>
							<?php esc_html_e('New password', 'tx-law-advisor'); ?>
							<input type="password" name="password" autocomplete="new-password" minlength="8" required />
						</label>
						<label>
							<?php esc_html_e('Confirm new password', 'tx-law-advisor'); ?>
							<input type="password" name="password_confirm" autocomplete="new-password" minlength="8" required />
						</label>
						<div class="txla-form-message" role="status" aria-live="polite"></div>
						<div class="txla-auth-actions">
							<button class="txla-button" type="submit"><?php esc_html_e('Save new password', 'tx-law-advisor'); ?></button>
							<a class="txla-button-secondary" href="<?php echo esc_url($login_url); ?>"><?php esc_html_e('Back to sign in', 'tx-law-advisor'); ?></a>
						</div>
					</form>
				<?php else : ?>
					<p class="txla-eyebrow"><?php esc_html_e('Account recovery', 'tx-law-advisor'); ?></p>
					<h2><?php echo esc_html((string) $atts['title']); ?></h2>
					<p><?php esc_html_e('Enter the email address on your account and we will email you a secure link to choose a new password.', 'tx-law-advisor'); ?></p>

					<?php if ('' !== $key_error) : ?>
						<div class="txla-form-message is-error" role="status" aria-live="polite"><?php echo esc_html($key_error); ?></div>
					<?php endif; ?>

					<form class="txla-reset-password-form txla-form-grid" data-mode="request">
						<label>
							<?php esc_html_e('Email', 'tx-law-advisor'); ?>
							<input type="email" name="email" autocomplete="email" required />
						</label>
						<div class="txla-form-message" role="status" aria-live="polite"></div>
						<div class="txla-auth-actions">
							<button class="txla-button" type="submit"><?php esc_html_e('Send reset link', 'tx-law-advisor'); ?></button>
							<a class="txla-button-secondary" href="<?php echo esc_url($login_url); ?>"><?php esc_html_e('Back to sign in', 'tx-law-advisor'); ?></a>
						</div>
						<p class="txla-muted"><?php esc_html_e('Tip: check your spam folder if the email doesn\'t arrive within a few minutes.', 'tx-law-advisor'); ?></p>
					</form>
				<?php endif; ?>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	public function render_register_shortcode(array $atts = array()): string {
		wp_enqueue_style('txla-frontend');
		wp_enqueue_script('txla-frontend');

		$settings = TXLA_Utils::get_settings();

		if (empty($settings['enable_registration'])) {
			return '<div class="txla-auth-shell"><div class="txla-auth-card"><h2>' . esc_html__('Registration is closed', 'tx-law-advisor') . '</h2><p>' . esc_html__('Self-serve registration is currently disabled. Please contact support.', 'tx-law-advisor') . '</p></div></div>';
		}

		if (is_user_logged_in()) {
			$account = TXLA_Utils::account_url();
			return '<div class="txla-auth-shell"><div class="txla-auth-card"><h2>' . esc_html__('Already registered', 'tx-law-advisor') . '</h2><p>' . esc_html__('You already have an account.', 'tx-law-advisor') . '</p><p><a class="txla-button" href="' . esc_url($account) . '">' . esc_html__('Go to My Account', 'tx-law-advisor') . '</a></p></div></div>';
		}

		$login_url = TXLA_Utils::login_url();
		$price     = (int) $settings['subscription_price_cents'];

		ob_start();
		?>
		<div class="txla-auth-shell">
			<div class="txla-auth-card">
				<p class="txla-eyebrow"><?php esc_html_e('Create your account', 'tx-law-advisor'); ?></p>
				<h2><?php esc_html_e('Join TX Law Advisor', 'tx-law-advisor'); ?></h2>
				<p><?php esc_html_e('Free to register. Members can ask legal questions and message attorneys; attorneys can claim their firm profile and manage it after verification.', 'tx-law-advisor'); ?></p>

				<div class="txla-account-type" role="tablist" aria-label="<?php esc_attr_e('Account type', 'tx-law-advisor'); ?>">
					<label class="txla-account-type__option is-active">
						<input type="radio" name="account_type_chooser" value="member" checked />
						<span class="txla-account-type__title"><?php esc_html_e('Normal account', 'tx-law-advisor'); ?></span>
						<span class="txla-account-type__desc"><?php esc_html_e('I\'m looking for legal help, want to ask a question, or message an attorney.', 'tx-law-advisor'); ?></span>
					</label>
					<label class="txla-account-type__option">
						<input type="radio" name="account_type_chooser" value="attorney" />
						<span class="txla-account-type__title"><?php esc_html_e('Attorney account', 'tx-law-advisor'); ?></span>
						<span class="txla-account-type__desc"><?php esc_html_e('I\'m a Texas attorney claiming a firm profile.', 'tx-law-advisor'); ?></span>
					</label>
				</div>

				<div class="txla-stepper" role="list" aria-label="<?php esc_attr_e('Onboarding steps', 'tx-law-advisor'); ?>" data-txla-attorney-only>
					<div class="txla-stepper__step" role="listitem"><i class="txla-stepper__num" aria-hidden="true">1</i><span class="txla-stepper__text"><?php esc_html_e('Create account', 'tx-law-advisor'); ?></span></div>
					<div class="txla-stepper__step" role="listitem"><i class="txla-stepper__num" aria-hidden="true">2</i><span class="txla-stepper__text"><?php esc_html_e('Find & claim your firm', 'tx-law-advisor'); ?></span></div>
					<div class="txla-stepper__step" role="listitem"><i class="txla-stepper__num" aria-hidden="true">3</i><span class="txla-stepper__text"><?php esc_html_e('Admin verifies credentials', 'tx-law-advisor'); ?></span></div>
					<div class="txla-stepper__step" role="listitem"><i class="txla-stepper__num" aria-hidden="true">4</i><span class="txla-stepper__text"><?php
						/* translators: %s formatted price like $30/mo */
						echo esc_html(sprintf(__('Subscribe (%s/mo) to manage profile', 'tx-law-advisor'), '$' . number_format($price / 100, 2)));
					?></span></div>
				</div>

				<form class="txla-register-form txla-form-grid" data-txla-register-form>
					<input type="hidden" name="account_type" value="member" />
					<label>
						<?php esc_html_e('Your Name', 'tx-law-advisor'); ?>
						<input type="text" name="display_name" autocomplete="name" required />
					</label>
					<label>
						<?php esc_html_e('Email', 'tx-law-advisor'); ?>
						<input type="email" name="email" autocomplete="email" required />
					</label>
					<label>
						<?php esc_html_e('Password', 'tx-law-advisor'); ?>
						<input type="password" name="password" autocomplete="new-password" minlength="10" required />
						<small class="txla-muted"><?php esc_html_e('Minimum 10 characters.', 'tx-law-advisor'); ?></small>
					</label>
					<div class="txla-grid-2">
						<label>
							<?php esc_html_e('City', 'tx-law-advisor'); ?>
							<input type="text" name="city" autocomplete="address-level2" required />
						</label>
						<label>
							<?php esc_html_e('State', 'tx-law-advisor'); ?>
							<select name="state" required>
								<option value=""><?php esc_html_e('Select state…', 'tx-law-advisor'); ?></option>
								<?php foreach (TXLA_Plugin::us_states() as $abbr => $name) : ?>
									<option value="<?php echo esc_attr($abbr); ?>" <?php selected('TX', $abbr); ?>><?php echo esc_html($name . ' (' . $abbr . ')'); ?></option>
								<?php endforeach; ?>
							</select>
						</label>
					</div>
					<div class="txla-grid-2" data-txla-attorney-only>
						<label>
							<?php esc_html_e('Firm Name (optional)', 'tx-law-advisor'); ?>
							<input type="text" name="firm_name" autocomplete="organization" />
						</label>
						<label>
							<?php esc_html_e('Texas Bar Number', 'tx-law-advisor'); ?>
							<input type="text" name="bar_number" data-txla-attorney-required />
						</label>
					</div>
					<div class="txla-form-message" role="status" aria-live="polite"></div>
					<div class="txla-auth-actions">
						<button class="txla-button" type="submit"><?php esc_html_e('Create Account', 'tx-law-advisor'); ?></button>
						<a class="txla-button-secondary" href="<?php echo esc_url($login_url); ?>"><?php esc_html_e('I already have an account', 'tx-law-advisor'); ?></a>
					</div>
					<p class="txla-muted"><?php esc_html_e('By creating an account you agree to our terms.', 'tx-law-advisor'); ?> <span data-txla-attorney-only><?php esc_html_e('Profile editing requires an active monthly subscription.', 'tx-law-advisor'); ?></span></p>
				</form>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	public function render_account_dashboard_shortcode(array $atts = array()): string {
		wp_enqueue_style('txla-frontend');
		wp_enqueue_script('txla-frontend');

		if (! is_user_logged_in()) {
			return $this->render_login_shortcode(array('title' => __('Sign in to your account', 'tx-law-advisor')));
		}

		$state    = TXLA_Utils::account_state(get_current_user_id());
		$user     = $state['user'];
		$settings = TXLA_Utils::get_settings();
		$catalog  = TXLA_Utils::tier_catalog();
		$current_tier = $state['tier'] ?? 'none';
		$current_interval = $state['interval'] ?? 'monthly';
		$annual_enabled = ! empty($settings['enable_annual_billing']);

		$attorney = $state['attorney_id'] ? TXLA_Utils::attorney_card_data($state['attorney_id']) : null;

		// Reference price for the wizard "subscribe" step. Prefer the canonical
		// Standard monthly tier from the catalog, fall back to the legacy single
		// price field. The next-step renderer expects a non-negative integer.
		$price = isset($catalog['standard']['monthly_cents'])
			? (int) $catalog['standard']['monthly_cents']
			: (int) ($settings['subscription_price_cents'] ?? 0);

		$verified_flash = isset($_GET['txla_email_verified']) ? (string) $_GET['txla_email_verified'] : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		ob_start();
		?>
		<div class="txla-account-shell">
			<?php if ('1' === $verified_flash) : ?>
				<div class="txla-flash is-success" role="status" aria-live="polite">
					<?php esc_html_e('Your email address has been confirmed. Welcome aboard!', 'tx-law-advisor'); ?>
				</div>
			<?php elseif ('0' === $verified_flash) : ?>
				<div class="txla-flash is-error" role="status" aria-live="polite">
					<?php esc_html_e('That verification link was invalid or has expired. Sign in and request a fresh one.', 'tx-law-advisor'); ?>
				</div>
			<?php endif; ?>
			<div class="txla-account-hero">
				<div class="txla-account-hero__intro">
					<p class="txla-eyebrow"><?php esc_html_e('My Account', 'tx-law-advisor'); ?></p>
					<h1 class="txla-account-hero__title"><?php
						/* translators: %s display name */
						echo esc_html(sprintf(__('Welcome back, %s', 'tx-law-advisor'), $user->display_name));
					?></h1>
					<p class="txla-account-hero__email"><?php echo esc_html($user->user_email); ?></p>
				</div>
				<?php // Claim/Subscription/Role status pills are attorney-onboarding ?>
				<?php // signals — hide them for standard (txla_member) users. ?>
				<?php if (! empty($state['is_attorney_account'])) : ?>
					<div class="txla-account-status-grid">
						<div class="txla-status-card"><span class="txla-status-card__label"><?php esc_html_e('Claim', 'tx-law-advisor'); ?></span><?php echo $this->account_status_pill($state['claim_status']); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
						<div class="txla-status-card"><span class="txla-status-card__label"><?php esc_html_e('Subscription', 'tx-law-advisor'); ?></span><?php echo $this->account_status_pill($state['subscription']); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
						<div class="txla-status-card"><span class="txla-status-card__label"><?php esc_html_e('Role', 'tx-law-advisor'); ?></span><?php echo $this->account_status_pill($state['is_owner'] ? 'attorney_owner' : 'pending'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
					</div>
				<?php endif; ?>
			</div>

			<?php // The claim/subscribe wizard is attorney-specific. ?>
			<?php if (! empty($state['is_attorney_account'])) : ?>
				<section class="txla-account-wizard">
					<?php $this->render_account_next_step($state, $price); ?>
				</section>
			<?php endif; ?>

			<div class="txla-account-grid">
				<?php if (! empty($state['is_attorney_account'])) : ?>
				<section class="txla-section-card">
					<h2><?php esc_html_e('Your Firm Profile', 'tx-law-advisor'); ?></h2>
					<?php if ($attorney) : ?>
						<div class="txla-account-firm">
							<?php if (! empty($attorney['logo_url'])) : ?>
								<img src="<?php echo esc_url($attorney['logo_url']); ?>" alt="" />
							<?php endif; ?>
							<div>
								<h3><a href="<?php echo esc_url($attorney['permalink']); ?>"><?php echo esc_html($attorney['name']); ?></a></h3>
								<p class="txla-muted"><?php echo esc_html(trim(($attorney['city'] ?? '') . ', ' . ($attorney['state'] ?? ''), ', ')); ?></p>
								<div class="txla-auth-actions" style="margin-top:12px;">
									<a class="txla-button" href="<?php echo esc_url($attorney['permalink']); ?>"><?php esc_html_e('Open Public Profile', 'tx-law-advisor'); ?></a>
									<?php if ($state['can_manage']) : ?>
										<a class="txla-button-secondary" href="<?php echo esc_url($attorney['permalink'] . '#edit'); ?>"><?php esc_html_e('Edit Profile', 'tx-law-advisor'); ?></a>
									<?php endif; ?>
								</div>
							</div>
						</div>
					<?php else : ?>
						<p class="txla-muted"><?php esc_html_e('You have not claimed a firm profile yet. Use the search below to find your firm in the directory.', 'tx-law-advisor'); ?></p>
					<?php endif; ?>
				</section>
				<?php endif; ?>

				<?php if (! empty($state['is_attorney_account'])) : ?>
				<section class="txla-section-card txla-section-card--full" id="plan-billing">
					<h2><?php esc_html_e('Plan & Billing', 'tx-law-advisor'); ?></h2>

					<?php if ('active' === $state['subscription'] && 'none' !== $current_tier) :
						$cur = $catalog[$current_tier] ?? null;
						?>
						<p class="txla-muted">
							<?php
							echo esc_html(sprintf(
								/* translators: 1: tier label, 2: interval */
								__('Current plan: %1$s (%2$s)', 'tx-law-advisor'),
								$cur ? (string) $cur['label'] : ucfirst($current_tier),
								'annual' === $current_interval ? __('annual', 'tx-law-advisor') : __('monthly', 'tx-law-advisor')
							));
							?>
						</p>
					<?php endif; ?>

					<?php if ('approved' === $state['claim_status']) : ?>
						<?php if ($annual_enabled) : ?>
							<div class="txla-billing-toggle" role="radiogroup" aria-label="<?php esc_attr_e('Billing interval', 'tx-law-advisor'); ?>">
								<label class="txla-billing-toggle__option">
									<input type="radio" name="txla_billing_interval" value="monthly" <?php checked('monthly', $current_interval); ?> />
									<span><?php esc_html_e('Monthly', 'tx-law-advisor'); ?></span>
								</label>
								<label class="txla-billing-toggle__option">
									<input type="radio" name="txla_billing_interval" value="annual" <?php checked('annual', $current_interval); ?> />
									<span><?php esc_html_e('Annual', 'tx-law-advisor'); ?> <em class="txla-billing-toggle__hint"><?php esc_html_e('save up to 17%', 'tx-law-advisor'); ?></em></span>
								</label>
							</div>
						<?php endif; ?>

						<div class="txla-tier-grid">
							<?php foreach ($catalog as $tier_key => $def) :
								$monthly = (int) $def['monthly_cents'];
								$annual  = (int) $def['annual_cents'];
								$savings = TXLA_Utils::annual_savings_pct($tier_key);
								$is_current = ($current_tier === $tier_key && 'active' === $state['subscription']);
								?>
								<article class="txla-tier-card<?php echo $tier_key === 'pro' ? ' is-pro' : ''; ?><?php echo $is_current ? ' is-current' : ''; ?>">
									<header class="txla-tier-card__head">
										<h3><?php echo esc_html((string) $def['label']); ?></h3>
										<?php if ($is_current) : ?>
											<span class="txla-status-pill is-success"><?php esc_html_e('Current', 'tx-law-advisor'); ?></span>
										<?php endif; ?>
									</header>
									<p class="txla-tier-card__tagline"><?php echo esc_html((string) $def['tagline']); ?></p>
									<p class="txla-tier-card__price" data-monthly="<?php echo esc_attr((string) $monthly); ?>" data-annual="<?php echo esc_attr((string) $annual); ?>">
										<strong>$<?php echo esc_html(number_format($monthly / 100, 2)); ?></strong>
										<span><?php esc_html_e('/ month', 'tx-law-advisor'); ?></span>
									</p>
									<?php if ($annual_enabled && $savings > 0) : ?>
										<p class="txla-muted txla-tier-card__savings" data-annual-hint>
											<?php
											echo esc_html(sprintf(
												/* translators: 1: annual price, 2: savings percent */
												__('Or $%1$s billed annually — save %2$d%%.', 'tx-law-advisor'),
												number_format($annual / 100, 2),
												$savings
											));
											?>
										</p>
									<?php endif; ?>
									<?php if (! empty($def['includes_featured'])) : ?>
										<ul class="txla-tier-card__features">
											<li><?php esc_html_e('Permanent Featured placement', 'tx-law-advisor'); ?></li>
											<li><?php esc_html_e('Priority sort in directory + map', 'tx-law-advisor'); ?></li>
											<li><?php esc_html_e('Board-Certified badge surface', 'tx-law-advisor'); ?></li>
											<li><?php esc_html_e('Spotlight rail above directory', 'tx-law-advisor'); ?></li>
										</ul>
									<?php else : ?>
										<ul class="txla-tier-card__features">
											<li><?php esc_html_e('Verified profile + claim management', 'tx-law-advisor'); ?></li>
											<li><?php esc_html_e('Edit about, contact, social fields', 'tx-law-advisor'); ?></li>
											<li><?php esc_html_e('Site reviews + responses', 'tx-law-advisor'); ?></li>
										</ul>
									<?php endif; ?>
									<div class="txla-tier-card__actions">
										<?php if ($is_current) : ?>
											<button type="button" class="txla-button-secondary" data-txla-billing-portal><?php esc_html_e('Manage in Stripe', 'tx-law-advisor'); ?></button>
										<?php else : ?>
											<button type="button" class="txla-button" data-txla-checkout
												data-attorney-id="<?php echo esc_attr((string) $state['attorney_id']); ?>"
												data-product-type="subscription"
												data-tier="<?php echo esc_attr($tier_key); ?>"
												data-interval-source="account">
												<?php
												if ('active' === $state['subscription']) {
													echo esc_html('pro' === $tier_key ? __('Upgrade to Pro', 'tx-law-advisor') : __('Switch to Standard', 'tx-law-advisor'));
												} else {
													echo esc_html(sprintf(
														/* translators: %s tier label */
														__('Start %s Plan', 'tx-law-advisor'),
														(string) $def['label']
													));
												}
												?>
											</button>
										<?php endif; ?>
									</div>
								</article>
							<?php endforeach; ?>
						</div>
					<?php elseif ('active' === $state['subscription']) : ?>
						<?php if (get_user_meta(get_current_user_id(), 'stripe_customer_id', true)) : ?>
							<p><button class="txla-button-secondary" type="button" data-txla-billing-portal><?php esc_html_e('Manage Billing in Stripe', 'tx-law-advisor'); ?></button></p>
						<?php endif; ?>
					<?php else : ?>
						<p class="txla-muted"><?php esc_html_e('Plans unlock once your firm claim is verified by an admin.', 'tx-law-advisor'); ?></p>
					<?php endif; ?>

					<div class="txla-purchase-message" role="status" aria-live="polite"></div>
				</section>
				<?php endif; ?>

				<?php if (! empty($state['is_attorney_account']) && $state['attorney_id'] && in_array($state['claim_status'], array('approved'), true)) :
					$summary = TXLA_Utils::profile_event_summary((int) $state['attorney_id'], 30);
					$recent  = TXLA_Inquiry::query(array(
						'post_id' => (int) $state['attorney_id'],
						'limit'   => 5,
					));
					$counts  = TXLA_Inquiry::counts_for_attorney((int) $state['attorney_id']);
					?>
					<section class="txla-section-card">
						<h2><?php esc_html_e('Profile Performance', 'tx-law-advisor'); ?> <span class="txla-muted" style="font-weight:normal;font-size:13px;"><?php
							/* translators: %d: days */
							echo esc_html(sprintf(__('(last %d days)', 'tx-law-advisor'), (int) $summary['days']));
						?></span></h2>
						<div class="txla-perf-grid">
							<div class="txla-perf-card">
								<span class="txla-perf-card__label"><?php esc_html_e('Profile views', 'tx-law-advisor'); ?></span>
								<strong class="txla-perf-card__value"><?php echo esc_html(number_format_i18n($summary['views'])); ?></strong>
							</div>
							<div class="txla-perf-card">
								<span class="txla-perf-card__label"><?php esc_html_e('Inquiries received', 'tx-law-advisor'); ?></span>
								<strong class="txla-perf-card__value"><?php echo esc_html(number_format_i18n($summary['inquiries'])); ?></strong>
							</div>
							<div class="txla-perf-card">
								<span class="txla-perf-card__label"><?php esc_html_e('View → Inquiry rate', 'tx-law-advisor'); ?></span>
								<strong class="txla-perf-card__value"><?php echo esc_html(number_format_i18n($summary['conversion_pct'], 1)); ?>%</strong>
							</div>
						</div>
						<p class="txla-muted" style="font-size:12px;margin-top:12px;">
							<?php esc_html_e('Bot traffic and your own self-views are excluded automatically. Same-day repeat visits are deduped via a privacy-preserving hash (we never store visitor IPs in clear text).', 'tx-law-advisor'); ?>
						</p>
					</section>

					<section class="txla-section-card txla-section-card--full">
						<h2><?php esc_html_e('Recent Inquiries', 'tx-law-advisor'); ?>
							<span class="txla-muted" style="font-weight:normal;font-size:13px;">
								<?php
								echo esc_html(sprintf(
									/* translators: 1: new count, 2: in_progress count, 3: total */
									__('%1$d new · %2$d in progress · %3$d total', 'tx-law-advisor'),
									(int) ($counts[TXLA_Inquiry::STATUS_NEW] ?? 0),
									(int) ($counts[TXLA_Inquiry::STATUS_IN_PROGRESS] ?? 0),
									(int) ($counts['total'] ?? 0)
								));
								?>
							</span>
						</h2>
						<?php if (empty($recent['rows'])) : ?>
							<p class="txla-muted"><?php esc_html_e('No inquiries yet. The contact form on your public profile feeds this inbox.', 'tx-law-advisor'); ?></p>
						<?php else :
							$urgencies = TXLA_Inquiry::urgencies();
							$statuses  = TXLA_Inquiry::statuses();
							?>
							<div class="txla-inquiry-list">
								<?php foreach ($recent['rows'] as $row) : ?>
									<article class="txla-inquiry-item">
										<header class="txla-inquiry-item__head">
											<div>
												<strong><?php echo esc_html((string) $row['name']); ?></strong>
												<a class="txla-muted" href="mailto:<?php echo esc_attr((string) $row['email']); ?>"><?php echo esc_html((string) $row['email']); ?></a>
											</div>
											<div class="txla-inquiry-item__meta">
												<span class="txla-status-pill <?php echo esc_attr(TXLA_Inquiry::STATUS_NEW === $row['status'] ? 'is-warning' : ''); ?>"><?php echo esc_html($statuses[$row['status']] ?? (string) $row['status']); ?></span>
												<span class="txla-muted"><?php echo esc_html(human_time_diff(strtotime((string) $row['created_at']), current_time('timestamp', true))); ?> <?php esc_html_e('ago', 'tx-law-advisor'); ?></span>
											</div>
										</header>
										<?php if (! empty($row['case_type']) || ! empty($row['urgency'])) : ?>
											<p class="txla-muted" style="font-size:12px;margin:4px 0;">
												<?php echo esc_html(trim(((string) $row['case_type'] ?: '') . ' · ' . ($urgencies[$row['urgency']] ?? ''), ' ·')); ?>
											</p>
										<?php endif; ?>
										<p class="txla-inquiry-item__msg"><?php echo esc_html(wp_trim_words(wp_strip_all_tags((string) $row['message']), 36, '…')); ?></p>
										<div class="txla-inquiry-item__actions">
											<a class="txla-button-secondary txla-button--small" href="mailto:<?php echo esc_attr((string) $row['email']); ?>?subject=<?php echo esc_attr(rawurlencode('Re: your TX Law Advisor inquiry')); ?>"><?php esc_html_e('Reply by Email', 'tx-law-advisor'); ?></a>
										</div>
									</article>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>
					</section>
				<?php endif; ?>

				<?php
				// Messages + My Questions sections — visible to BOTH members and
				// attorneys so each role gets a useful "what's happening" view of
				// their account in addition to the existing claim/billing UI.
				if (TXLA_Utils::messaging_enabled()) :
					$threads = TXLA_Messaging::list_threads_for_user((int) $user->ID);
					$unread  = TXLA_Messaging::unread_count((int) $user->ID);
				?>
					<section class="txla-section-card">
						<h2>
							<?php esc_html_e('Messages', 'tx-law-advisor'); ?>
							<?php if ($unread > 0) : ?>
								<span class="txla-status-pill is-warning" style="margin-left:8px;"><?php
									echo esc_html(sprintf(_n('%d unread', '%d unread', $unread, 'tx-law-advisor'), $unread));
								?></span>
							<?php endif; ?>
						</h2>
						<?php if (empty($threads)) : ?>
							<p class="txla-muted"><?php esc_html_e('No conversations yet. The "Send Message" button on a subscribed attorney\'s profile starts a thread.', 'tx-law-advisor'); ?></p>
						<?php else : ?>
							<ul class="txla-thread-preview">
								<?php foreach (array_slice($threads, 0, 4) as $t) :
									$thread_url = add_query_arg('thread', $t['thread_id'], TXLA_Utils::messages_url());
								?>
									<li>
										<a href="<?php echo esc_url($thread_url); ?>" class="<?php echo $t['unread'] ? 'is-unread' : ''; ?>">
											<strong><?php echo esc_html((string) ($t['attorney_name'] ?: __('Conversation', 'tx-law-advisor'))); ?></strong>
											<span class="txla-muted"><?php echo esc_html((string) $t['last_body_excerpt']); ?></span>
										</a>
									</li>
								<?php endforeach; ?>
							</ul>
						<?php endif; ?>
						<p style="margin-top:12px;"><a class="txla-button-secondary" href="<?php echo esc_url(TXLA_Utils::messages_url()); ?>"><?php esc_html_e('Open Inbox', 'tx-law-advisor'); ?></a></p>
					</section>
				<?php endif; ?>

				<?php if (TXLA_Utils::qa_enabled()) :
					$my_questions = TXLA_QA::questions_for_user((int) $user->ID, 5);
				?>
					<section class="txla-section-card">
						<h2><?php esc_html_e('My Questions', 'tx-law-advisor'); ?></h2>
						<?php if (empty($my_questions)) : ?>
							<p class="txla-muted">
								<?php esc_html_e('You haven\'t asked a legal question yet.', 'tx-law-advisor'); ?>
								<a href="<?php echo esc_url(TXLA_Utils::qa_ask_url()); ?>"><?php esc_html_e('Ask one →', 'tx-law-advisor'); ?></a>
							</p>
						<?php else : ?>
							<ul class="txla-thread-preview">
								<?php foreach ($my_questions as $q) : ?>
									<li>
										<a href="<?php echo esc_url((string) $q['permalink']); ?>">
											<strong><?php echo esc_html((string) $q['title']); ?></strong>
											<span class="txla-muted">
												<?php echo esc_html(sprintf(_n('%d answer', '%d answers', (int) $q['answer_count'], 'tx-law-advisor'), (int) $q['answer_count'])); ?>
												<?php if (! empty($q['topic'])) : ?>
													· <?php echo esc_html((string) $q['topic']['name']); ?>
												<?php endif; ?>
											</span>
										</a>
									</li>
								<?php endforeach; ?>
							</ul>
						<?php endif; ?>
						<p style="margin-top:12px;"><a class="txla-button-secondary" href="<?php echo esc_url(TXLA_Utils::qa_ask_url()); ?>"><?php esc_html_e('Ask a New Question', 'tx-law-advisor'); ?></a></p>
					</section>
				<?php endif; ?>

				<?php
				// Favorited Attorneys — visible to every signed-in account
				// (members AND attorney owners) so anyone can keep a shortlist
				// of attorneys they want to come back to.
				if (class_exists('TXLA_Favorites')) :
					$favorites = TXLA_Favorites::list_for_user((int) $user->ID, 12);
				?>
					<section class="txla-section-card txla-section-card--full txla-favorites-section">
						<h2><?php esc_html_e('Favorited Attorneys', 'tx-law-advisor'); ?></h2>
						<?php if (empty($favorites)) : ?>
							<p class="txla-muted">
								<?php esc_html_e('You haven\'t favorited any attorneys yet. Browse the directory and tap the heart on any profile to save it here.', 'tx-law-advisor'); ?>
								<a href="<?php echo esc_url(home_url('/directory/')); ?>"><?php esc_html_e('Browse attorneys →', 'tx-law-advisor'); ?></a>
							</p>
						<?php else : ?>
							<ul class="txla-favorites-list" data-txla-favorites-list>
								<?php foreach ($favorites as $fav) :
									$fav_id        = (int) ($fav['id'] ?? 0);
									$fav_name      = (string) ($fav['name'] ?? '');
									$fav_perm      = (string) ($fav['permalink'] ?? '#');
									$fav_logo      = (string) ($fav['logo_url'] ?? '');
									$fav_city      = (string) ($fav['city'] ?? '');
									$fav_state     = (string) ($fav['state'] ?? '');
									$fav_practice  = (array) ($fav['practice_areas'] ?? array());
									$fav_loc       = trim($fav_city . ($fav_state ? ', ' . $fav_state : ''), ', ');
								?>
									<li class="txla-favorite-card" data-attorney-id="<?php echo esc_attr((string) $fav_id); ?>">
										<a class="txla-favorite-card__photo" href="<?php echo esc_url($fav_perm); ?>" aria-hidden="true" tabindex="-1">
											<?php if ($fav_logo) : ?>
												<img src="<?php echo esc_url($fav_logo); ?>" alt="" />
											<?php else : ?>
												<span class="txla-favorite-card__avatar-placeholder"></span>
											<?php endif; ?>
										</a>
										<div class="txla-favorite-card__body">
											<h3 class="txla-favorite-card__name">
												<a href="<?php echo esc_url($fav_perm); ?>"><?php echo esc_html($fav_name); ?></a>
											</h3>
											<?php if ($fav_loc) : ?>
												<p class="txla-favorite-card__meta txla-muted"><?php echo esc_html($fav_loc); ?></p>
											<?php endif; ?>
											<?php if (! empty($fav_practice)) : ?>
												<p class="txla-favorite-card__chips">
													<?php foreach (array_slice($fav_practice, 0, 3) as $pa) : ?>
														<span class="txla-favorite-card__chip"><?php echo esc_html((string) $pa); ?></span>
													<?php endforeach; ?>
												</p>
											<?php endif; ?>
										</div>
										<div class="txla-favorite-card__actions">
											<a class="txla-button txla-button--small" href="<?php echo esc_url($fav_perm); ?>"><?php esc_html_e('View profile', 'tx-law-advisor'); ?></a>
											<button type="button"
												class="txla-button-secondary txla-button--small txla-favorite-btn is-favorited"
												data-txla-favorite
												data-attorney-id="<?php echo esc_attr((string) $fav_id); ?>"
												data-favorited="1"
												data-login-url="<?php echo esc_attr(TXLA_Utils::login_url()); ?>"
												aria-pressed="true"
												aria-label="<?php esc_attr_e('Remove from favorites', 'tx-law-advisor'); ?>">
												<span class="txla-favorite-btn__icon" aria-hidden="true">
													<svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor" focusable="false">
														<path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/>
													</svg>
												</span>
												<span class="txla-favorite-btn__label"><?php esc_html_e('Remove', 'tx-law-advisor'); ?></span>
											</button>
										</div>
									</li>
								<?php endforeach; ?>
							</ul>
						<?php endif; ?>
					</section>
				<?php endif; ?>

				<?php // "Find & Claim Your Firm" is for attorneys onboarding — hidden for ?>
				<?php // standard (txla_member) users who don't have a firm to claim. ?>
				<?php if (! empty($state['is_attorney_account'])) : ?>
					<section class="txla-section-card txla-section-card--full">
						<h2><?php esc_html_e('Find & Claim Your Firm', 'tx-law-advisor'); ?></h2>
						<?php echo $this->render_claim_search_shortcode(array('embedded' => '1')); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</section>
				<?php endif; ?>
			</div>

			<footer class="txla-account-footer">
				<a class="txla-button-secondary" href="<?php echo esc_url(wp_logout_url(TXLA_Utils::account_url())); ?>"><?php esc_html_e('Log Out', 'tx-law-advisor'); ?></a>
			</footer>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	public function render_claim_search_shortcode(array $atts = array()): string {
		wp_enqueue_style('txla-frontend');
		wp_enqueue_script('txla-frontend');

		$atts = shortcode_atts(array('embedded' => '0'), $atts, 'txla_claim_search');

		if (! is_user_logged_in()) {
			return $this->render_login_shortcode(array('title' => __('Sign in to claim a profile', 'tx-law-advisor')));
		}

		$wrapper_class = '0' === (string) $atts['embedded'] ? 'txla-claim-shell' : 'txla-claim-embedded';

		ob_start();
		?>
		<div class="<?php echo esc_attr($wrapper_class); ?>">
			<?php if ('0' === (string) $atts['embedded']) : ?>
				<header class="txla-claim-header">
					<p class="txla-eyebrow"><?php esc_html_e('Claim', 'tx-law-advisor'); ?></p>
					<h2><?php esc_html_e('Find Your Firm', 'tx-law-advisor'); ?></h2>
					<p class="txla-muted"><?php esc_html_e('Search the directory for your firm to start the claim process.', 'tx-law-advisor'); ?></p>
				</header>
			<?php endif; ?>

			<div class="txla-claim-search">
				<input type="search" class="txla-claim-search-input" placeholder="<?php esc_attr_e('Search by firm name, city, ZIP, or phone', 'tx-law-advisor'); ?>" minlength="3" aria-label="<?php esc_attr_e('Search firms', 'tx-law-advisor'); ?>" />
				<div class="txla-claim-results" aria-live="polite"></div>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	protected function account_status_pill(string $status): string {
		$status = strtolower(trim($status));
		$labels = array(
			'approved'             => __('Approved', 'tx-law-advisor'),
			'pending_verification' => __('Pending Review', 'tx-law-advisor'),
			'rejected'             => __('Rejected', 'tx-law-advisor'),
			'unclaimed'            => __('Unclaimed', 'tx-law-advisor'),
			'active'               => __('Active', 'tx-law-advisor'),
			'past_due'             => __('Past Due', 'tx-law-advisor'),
			'none'                 => __('None', 'tx-law-advisor'),
			'attorney_owner'       => __('Attorney Owner', 'tx-law-advisor'),
			'pending'              => __('Standard User', 'tx-law-advisor'),
		);
		$label = $labels[$status] ?? ucwords(str_replace(array('_', '-'), ' ', $status));

		$variant = '';
		if (in_array($status, array('approved', 'active', 'attorney_owner'), true)) {
			$variant = 'is-success';
		} elseif (in_array($status, array('pending_verification', 'pending', 'past_due'), true)) {
			$variant = 'is-warning';
		} elseif (in_array($status, array('rejected'), true)) {
			$variant = 'is-danger';
		}

		return '<span class="txla-status-pill ' . esc_attr($variant) . '">' . esc_html($label) . '</span>';
	}

	protected function render_account_next_step(array $state, int $price_cents): void {
		$next = (string) $state['next_step'];

		switch ($next) {
			case 'find_firm':
				echo '<div class="txla-wizard-step is-active">';
				echo '<i class="txla-wizard-step__icon" aria-hidden="true">1</i>';
				echo '<div class="txla-wizard-step__body"><h3 class="txla-wizard-step__title">' . esc_html__('Find your firm in the directory', 'tx-law-advisor') . '</h3>';
				echo '<p class="txla-wizard-step__copy">' . esc_html__('Search the imported Texas attorney directory below. Once you find your listing, submit a claim with credentials.', 'tx-law-advisor') . '</p>';
				echo '<a class="txla-button" href="' . esc_url(TXLA_Utils::claim_url()) . '#firm-search">' . esc_html__('Search Directory', 'tx-law-advisor') . '</a></div>';
				echo '</div>';
				break;

			case 'await_review':
				echo '<div class="txla-wizard-step is-active">';
				echo '<i class="txla-wizard-step__icon" aria-hidden="true">2</i>';
				echo '<div class="txla-wizard-step__body"><h3 class="txla-wizard-step__title">' . esc_html__('Awaiting admin verification', 'tx-law-advisor') . '</h3>';
				echo '<p class="txla-wizard-step__copy">' . esc_html__('Your claim is in the review queue. You\'ll receive an email once an admin approves or rejects it.', 'tx-law-advisor') . '</p></div>';
				echo '</div>';
				break;

			case 'reclaim':
				echo '<div class="txla-wizard-step is-active is-danger">';
				echo '<i class="txla-wizard-step__icon" aria-hidden="true">!</i>';
				echo '<div class="txla-wizard-step__body"><h3 class="txla-wizard-step__title">' . esc_html__('Your previous claim was rejected', 'tx-law-advisor') . '</h3>';
				echo '<p class="txla-wizard-step__copy">' . esc_html__('Re-submit credentials on your firm profile, or contact support for guidance.', 'tx-law-advisor') . '</p></div>';
				echo '</div>';
				break;

			case 'subscribe':
				$catalog        = TXLA_Utils::tier_catalog();
				$standard_price = isset($catalog['standard']) ? (int) $catalog['standard']['monthly_cents'] : $price_cents;
				$pro_price      = isset($catalog['pro']) ? (int) $catalog['pro']['monthly_cents'] : $price_cents;
				echo '<div class="txla-wizard-step is-active is-cta">';
				echo '<i class="txla-wizard-step__icon" aria-hidden="true">3</i>';
				echo '<div class="txla-wizard-step__body"><h3 class="txla-wizard-step__title">' . esc_html__('Pick a plan to unlock your profile', 'tx-law-advisor') . '</h3>';
				echo '<p class="txla-wizard-step__copy">' . esc_html(sprintf(
					/* translators: 1: standard price, 2: pro price */
					__('Standard from %1$s/mo · Pro from %2$s/mo with permanent Featured placement, priority sort, and Board-Certified surface.', 'tx-law-advisor'),
					'$' . number_format($standard_price / 100, 2),
					'$' . number_format($pro_price / 100, 2)
				)) . '</p>';
				echo '<a class="txla-button" href="#plan-billing">' . esc_html__('Choose a Plan', 'tx-law-advisor') . '</a></div>';
				echo '</div>';
				break;

			case 'manage':
				$permalink = $state['attorney_id'] ? get_permalink($state['attorney_id']) : '#';
				echo '<div class="txla-wizard-step is-active is-success">';
				echo '<i class="txla-wizard-step__icon" aria-hidden="true">&#10003;</i>';
				echo '<div class="txla-wizard-step__body"><h3 class="txla-wizard-step__title">' . esc_html__('You\'re all set', 'tx-law-advisor') . '</h3>';
				echo '<p class="txla-wizard-step__copy">' . esc_html__('Your subscription is active and your profile is unlocked for editing.', 'tx-law-advisor') . '</p>';
				echo '<a class="txla-button" href="' . esc_url((string) $permalink) . '">' . esc_html__('Edit My Profile', 'tx-law-advisor') . '</a></div>';
				echo '</div>';
				break;
		}
	}

	public function load_templates(string $template): string {
		if (is_singular('txla_attorney')) {
			return TXLA_PATH . 'templates/single-txla_attorney.php';
		}

		if (is_tax('txla_practice_area')) {
			return TXLA_PATH . 'templates/taxonomy-txla_practice_area.php';
		}

		if (is_singular('txla_question')) {
			return TXLA_PATH . 'templates/single-txla_question.php';
		}

		if (is_tax('txla_legal_topic')) {
			return TXLA_PATH . 'templates/taxonomy-txla_legal_topic.php';
		}

		if (is_singular('txla_forum_thread')) {
			return TXLA_PATH . 'templates/single-txla_forum_thread.php';
		}

		return $template;
	}

	public function render_term_add_fields(): void {
		echo '<div class="form-field"><label for="txla_icon_url">Icon URL</label><input type="text" name="txla_icon_url" id="txla_icon_url" value="" /><p class="description">Upload an icon in the Media Library and paste the URL here.</p></div>';
	}

	public function render_term_edit_fields(WP_Term $term): void {
		$icon = (string) get_term_meta($term->term_id, 'txla_icon_url', true);
		echo '<tr class="form-field"><th scope="row"><label for="txla_icon_url">Icon URL</label></th><td><input type="text" name="txla_icon_url" id="txla_icon_url" value="' . esc_attr($icon) . '" class="regular-text" /><p class="description">Upload an icon in the Media Library and paste the URL here.</p></td></tr>';
	}

	public function save_practice_area_icon(int $term_id): void {
		if (! isset($_POST['txla_icon_url'])) {
			return;
		}

		update_term_meta($term_id, 'txla_icon_url', esc_url_raw((string) wp_unslash($_POST['txla_icon_url'])));
	}

	public function clear_cache_on_change(): void {
		TXLA_Utils::clear_directory_cache();
	}

	public function recalculate_on_comment_transition(string $new_status, string $old_status, $comment): void {
		if (! $comment instanceof WP_Comment) {
			return;
		}

		if ('txla_review' !== (string) $comment->comment_type) {
			return;
		}

		if ($new_status === $old_status) {
			return;
		}

		TXLA_Utils::recalculate_review_aggregates((int) $comment->comment_post_ID);
		TXLA_Utils::clear_directory_cache();
	}

	/**
	 * Compact lookup of US state abbreviation → name. We bias the registration
	 * form toward Texas (selected by default) but accept anyone since members
	 * may live anywhere; attorneys are validated separately by bar number.
	 *
	 * @return array<string,string>
	 */
	public static function us_states(): array {
		return array(
			'TX' => 'Texas',
			'AL' => 'Alabama','AK' => 'Alaska','AZ' => 'Arizona','AR' => 'Arkansas',
			'CA' => 'California','CO' => 'Colorado','CT' => 'Connecticut','DE' => 'Delaware',
			'FL' => 'Florida','GA' => 'Georgia','HI' => 'Hawaii','ID' => 'Idaho',
			'IL' => 'Illinois','IN' => 'Indiana','IA' => 'Iowa','KS' => 'Kansas',
			'KY' => 'Kentucky','LA' => 'Louisiana','ME' => 'Maine','MD' => 'Maryland',
			'MA' => 'Massachusetts','MI' => 'Michigan','MN' => 'Minnesota','MS' => 'Mississippi',
			'MO' => 'Missouri','MT' => 'Montana','NE' => 'Nebraska','NV' => 'Nevada',
			'NH' => 'New Hampshire','NJ' => 'New Jersey','NM' => 'New Mexico','NY' => 'New York',
			'NC' => 'North Carolina','ND' => 'North Dakota','OH' => 'Ohio','OK' => 'Oklahoma',
			'OR' => 'Oregon','PA' => 'Pennsylvania','RI' => 'Rhode Island','SC' => 'South Carolina',
			'SD' => 'South Dakota','TN' => 'Tennessee','UT' => 'Utah','VT' => 'Vermont',
			'VA' => 'Virginia','WA' => 'Washington','WV' => 'West Virginia','WI' => 'Wisconsin',
			'WY' => 'Wyoming','DC' => 'District of Columbia',
		);
	}

	/**
	 * The standard list of TBLS specialties. Operators can add others manually via the
	 * "Other (free text)" field — this list keeps the UI structured and the badge text
	 * predictable so the public profile pill never says something off-brand.
	 */
	public static function tbls_specialty_choices(): array {
		return array(
			'administrative-law'         => 'Administrative Law',
			'bankruptcy-business'        => 'Business Bankruptcy Law',
			'bankruptcy-consumer'        => 'Consumer Bankruptcy Law',
			'civil-appellate'            => 'Civil Appellate Law',
			'civil-trial'                => 'Civil Trial Law',
			'commercial-real-estate'     => 'Commercial Real Estate Law',
			'construction-law'           => 'Construction Law',
			'consumer-commercial'        => 'Consumer & Commercial Law',
			'criminal-appellate'         => 'Criminal Appellate Law',
			'criminal-law'               => 'Criminal Law',
			'estate-planning-probate'    => 'Estate Planning & Probate Law',
			'family-law'                 => 'Family Law',
			'health-law'                 => 'Health Law',
			'immigration-nationality'    => 'Immigration & Nationality Law',
			'juvenile-law'               => 'Juvenile Law',
			'labor-employment'           => 'Labor & Employment Law',
			'oil-gas-mineral'            => 'Oil, Gas & Mineral Law',
			'personal-injury-trial'      => 'Personal Injury Trial Law',
			'real-estate-residential'    => 'Residential Real Estate Law',
			'tax-law'                    => 'Tax Law',
			'workers-compensation'       => 'Workers\' Compensation Law',
		);
	}

	public function register_metaboxes(): void {
		add_meta_box(
			'txla_attorney_profile',
			__('Directory profile & contact', 'tx-law-advisor'),
			array($this, 'render_attorney_profile_metabox'),
			'txla_attorney',
			'normal',
			'high'
		);

		add_meta_box(
			'txla_attorney_resume',
			__('Resume: Work Experience, Honors, Associations, Education, Publications', 'tx-law-advisor'),
			array($this, 'render_attorney_resume_metabox'),
			'txla_attorney',
			'normal',
			'default'
		);

		add_meta_box(
			'txla_board_certifications',
			__('Board Certifications (TBLS)', 'tx-law-advisor'),
			array($this, 'render_board_certifications_metabox'),
			'txla_attorney',
			'side',
			'default'
		);
	}

	public function render_attorney_profile_metabox(WP_Post $post): void {
		if (! current_user_can('edit_post', $post->ID)) {
			return;
		}

		wp_nonce_field('txla_attorney_profile', 'txla_attorney_profile_nonce');

		$get = static function (string $key) use ($post): string {
			return (string) get_post_meta($post->ID, $key, true);
		};

		$claim_status = $get('claim_status') ?: 'unclaimed';

		echo '<p style="margin-top:0;color:#5d6c84;">' . esc_html__('These fields power the public directory, map pins, and profile page. Latitude and longitude are required for map markers; without them the firm can still appear in the list if city or street address is set.', 'tx-law-advisor') . '</p>';

		echo '<table class="form-table"><tbody>';

		echo '<tr><th><label for="txla_full_address">' . esc_html__('Street address', 'tx-law-advisor') . '</label></th><td>';
		echo '<textarea name="txla_full_address" id="txla_full_address" class="large-text" rows="2">' . esc_textarea($get('full_address')) . '</textarea></td></tr>';

		echo '<tr><th><label for="txla_city">' . esc_html__('City', 'tx-law-advisor') . '</label></th><td>';
		echo '<input type="text" name="txla_city" id="txla_city" class="regular-text" value="' . esc_attr($get('city')) . '" /></td></tr>';

		echo '<tr><th><label for="txla_state">' . esc_html__('State', 'tx-law-advisor') . '</label></th><td>';
		echo '<input type="text" name="txla_state" id="txla_state" class="small-text" value="' . esc_attr($get('state') ?: 'TX') . '" maxlength="8" /></td></tr>';

		echo '<tr><th><label for="txla_postal_code">' . esc_html__('ZIP / Postal code', 'tx-law-advisor') . '</label></th><td>';
		echo '<input type="text" name="txla_postal_code" id="txla_postal_code" class="regular-text" value="' . esc_attr($get('postal_code')) . '" /></td></tr>';

		echo '<tr><th><label for="txla_latitude">' . esc_html__('Latitude', 'tx-law-advisor') . '</label></th><td>';
		echo '<input type="text" name="txla_latitude" id="txla_latitude" class="regular-text" inputmode="decimal" value="' . esc_attr($get('latitude')) . '" placeholder="30.2672" /> ';
		echo '<label for="txla_longitude">' . esc_html__('Longitude', 'tx-law-advisor') . '</label> ';
		echo '<input type="text" name="txla_longitude" id="txla_longitude" class="regular-text" inputmode="decimal" value="' . esc_attr($get('longitude')) . '" placeholder="-97.7431" /></td></tr>';

		echo '<tr><th><label for="txla_phone">' . esc_html__('Firm phone', 'tx-law-advisor') . '</label></th><td>';
		echo '<input type="text" name="txla_phone" id="txla_phone" class="regular-text" value="' . esc_attr($get('phone')) . '" /></td></tr>';

		echo '<tr><th><label for="txla_email_1">' . esc_html__('Public email', 'tx-law-advisor') . '</label></th><td>';
		echo '<input type="email" name="txla_email_1" id="txla_email_1" class="regular-text" value="' . esc_attr($get('email_1')) . '" /> ';
		echo '<span class="description">' . esc_html__('Shown on the profile when inquiry forms are off or as a secondary contact.', 'tx-law-advisor') . '</span></td></tr>';

		echo '<tr><th><label for="txla_email_2">' . esc_html__('Additional email 2', 'tx-law-advisor') . '</label></th><td>';
		echo '<input type="email" name="txla_email_2" id="txla_email_2" class="regular-text" value="' . esc_attr($get('email_2')) . '" /></td></tr>';

		echo '<tr><th><label for="txla_email_3">' . esc_html__('Additional email 3', 'tx-law-advisor') . '</label></th><td>';
		echo '<input type="email" name="txla_email_3" id="txla_email_3" class="regular-text" value="' . esc_attr($get('email_3')) . '" /></td></tr>';

		echo '<tr><th><label for="txla_site">' . esc_html__('Website URL', 'tx-law-advisor') . '</label></th><td>';
		echo '<input type="url" name="txla_site" id="txla_site" class="large-text" value="' . esc_attr($get('site')) . '" /></td></tr>';

		echo '<tr><th><label for="txla_reviews_link">' . esc_html__('External reviews link', 'tx-law-advisor') . '</label></th><td>';
		echo '<input type="url" name="txla_reviews_link" id="txla_reviews_link" class="large-text" value="' . esc_attr($get('reviews_link')) . '" /></td></tr>';

		echo '<tr><th><label for="txla_texas_bar_profile_url">' . esc_html__('TexasBar.com profile URL', 'tx-law-advisor') . '</label></th><td>';
		echo '<input type="url" name="txla_texas_bar_profile_url" id="txla_texas_bar_profile_url" class="large-text" value="' . esc_attr($get('texas_bar_profile_url')) . '" placeholder="https://www.texasbar.com/..." /> ';
		echo '<p class="description">' . esc_html__('Renders as a “TexasBar.com Profile” button on the public profile so visitors can verify the attorney\'s State Bar of Texas listing.', 'tx-law-advisor') . '</p></td></tr>';

		echo '<tr><th><label for="txla_tbls_profile_url">' . esc_html__('TBLS.org profile URL', 'tx-law-advisor') . '</label></th><td>';
		echo '<input type="url" name="txla_tbls_profile_url" id="txla_tbls_profile_url" class="large-text" value="' . esc_attr($get('tbls_profile_url')) . '" placeholder="https://www.tbls.org/profile/..." /> ';
		echo '<p class="description">' . esc_html__('Renders as a “TBLS.org Profile” button on the public profile only when the attorney has at least one verified Board Certification below.', 'tx-law-advisor') . '</p></td></tr>';

		echo '<tr><th><label for="txla_place_id">' . esc_html__('Google Place ID (optional)', 'tx-law-advisor') . '</label></th><td>';
		echo '<input type="text" name="txla_place_id" id="txla_place_id" class="large-text" value="' . esc_attr($get('place_id')) . '" /></td></tr>';

		echo '<tr><th><label for="txla_claim_status">' . esc_html__('Claim status', 'tx-law-advisor') . '</label></th><td>';
		echo '<select name="txla_claim_status" id="txla_claim_status">';
		foreach (array(
			'unclaimed'             => __('Unclaimed', 'tx-law-advisor'),
			'pending_verification'  => __('Pending verification', 'tx-law-advisor'),
			'approved'              => __('Approved', 'tx-law-advisor'),
			'rejected'              => __('Rejected', 'tx-law-advisor'),
		) as $value => $label) {
			echo '<option value="' . esc_attr($value) . '" ' . selected($claim_status, $value, false) . '>' . esc_html($label) . '</option>';
		}
		echo '</select>';
		echo '<p class="description">' . esc_html__('Use “Approved” for manually vetted listings without a self-serve claim.', 'tx-law-advisor') . '</p></td></tr>';

		// Linked WordPress user — required for messaging, endorsement emails,
		// review responses, billing/subscription, and the front-end dashboard.
		$claimed_by_user_id = (int) $get('claimed_by_user_id');
		$linked_user        = $claimed_by_user_id ? get_userdata($claimed_by_user_id) : null;
		$linked_label       = '';
		if ($linked_user) {
			$linked_label = sprintf(
				'%s <%s> (#%d)',
				$linked_user->display_name ?: $linked_user->user_login,
				$linked_user->user_email,
				$linked_user->ID
			);
		}

		echo '<tr><th><label for="txla_claimed_by_user_id">' . esc_html__('Linked WordPress user', 'tx-law-advisor') . '</label></th><td>';
		echo '<input type="number" min="0" step="1" name="txla_claimed_by_user_id" id="txla_claimed_by_user_id" class="regular-text" value="' . esc_attr((string) $claimed_by_user_id) . '" placeholder="0" />';
		if ($linked_user) {
			echo ' <span class="description" style="margin-left:8px;">' . esc_html($linked_label) . '</span>';
		}
		echo '<p class="description" style="max-width:760px;">' . esc_html__('User ID of the WordPress account that owns this attorney profile. Required when the claim is Approved — messaging, endorsement notifications, review responses, billing, and the front-end dashboard all depend on this link. Saving with an existing user automatically promotes them to the Attorney Owner role. Set to 0 to unlink. You can find user IDs under Users → All Users (the ID column appears when hovering a row).', 'tx-law-advisor') . '</p>';

		// Quick autocomplete: a separate text input that searches by email or
		// display name and populates the numeric field via tiny inline JS. Uses
		// the existing WP-admin REST users endpoint (which respects the current
		// admin's capabilities) so we don't have to ship a new lookup route.
		$rest_url   = esc_url(rest_url('wp/v2/users?per_page=20&context=edit&search='));
		$rest_nonce = wp_create_nonce('wp_rest');
		echo '<p style="margin-top:6px;display:flex;gap:8px;align-items:center;flex-wrap:wrap;">';
		echo '<input type="search" id="txla_link_user_search" class="regular-text" placeholder="' . esc_attr__('Search users by email, name, or login…', 'tx-law-advisor') . '" autocomplete="off" />';
		echo '<select id="txla_link_user_results" style="min-width:280px;display:none;"></select>';
		echo '<button type="button" class="button" id="txla_link_user_apply" disabled>' . esc_html__('Use this user', 'tx-law-advisor') . '</button>';
		echo '<button type="button" class="button-link-delete" id="txla_link_user_clear">' . esc_html__('Unlink', 'tx-law-advisor') . '</button>';
		echo '</p>';
		echo '<p class="description" id="txla_link_user_status" aria-live="polite" style="min-height:1.2em;"></p>';
		?>
		<script>
		(function(){
			var search   = document.getElementById('txla_link_user_search');
			var results  = document.getElementById('txla_link_user_results');
			var applyBtn = document.getElementById('txla_link_user_apply');
			var clearBtn = document.getElementById('txla_link_user_clear');
			var field    = document.getElementById('txla_claimed_by_user_id');
			var status   = document.getElementById('txla_link_user_status');
			if (!search || !results || !applyBtn || !clearBtn || !field) return;

			var endpoint = <?php echo wp_json_encode($rest_url); ?>;
			var nonce    = <?php echo wp_json_encode($rest_nonce); ?>;
			var timer    = null;

			function setStatus(msg, isError){
				status.textContent = msg || '';
				status.style.color = isError ? '#b32d2e' : '#5d6c84';
			}

			function fetchUsers(q){
				if (!q || q.length < 2) {
					results.innerHTML = '';
					results.style.display = 'none';
					applyBtn.disabled = true;
					return;
				}
				setStatus('<?php echo esc_js(__('Searching…', 'tx-law-advisor')); ?>', false);
				fetch(endpoint + encodeURIComponent(q), {
					credentials: 'same-origin',
					headers: { 'X-WP-Nonce': nonce, 'Accept': 'application/json' }
				}).then(function(res){
					if (!res.ok) { throw new Error('http_' + res.status); }
					return res.json();
				}).then(function(users){
					results.innerHTML = '';
					if (!Array.isArray(users) || users.length === 0) {
						results.style.display = 'none';
						applyBtn.disabled = true;
						setStatus('<?php echo esc_js(__('No matches.', 'tx-law-advisor')); ?>', false);
						return;
					}
					var placeholder = document.createElement('option');
					placeholder.value = '';
					placeholder.textContent = '<?php echo esc_js(__('— select a user —', 'tx-law-advisor')); ?>';
					results.appendChild(placeholder);
					users.forEach(function(u){
						var opt = document.createElement('option');
						opt.value = String(u.id);
						var label = (u.name || u.slug || ('User #' + u.id));
						if (u.email) { label += ' <' + u.email + '>'; }
						label += ' (#' + u.id + ')';
						opt.textContent = label;
						results.appendChild(opt);
					});
					results.style.display = '';
					applyBtn.disabled = true;
					setStatus(users.length + ' <?php echo esc_js(__('match(es). Pick one and click "Use this user".', 'tx-law-advisor')); ?>', false);
				}).catch(function(){
					results.innerHTML = '';
					results.style.display = 'none';
					applyBtn.disabled = true;
					setStatus('<?php echo esc_js(__('Search failed. You can still paste a numeric user ID above.', 'tx-law-advisor')); ?>', true);
				});
			}

			search.addEventListener('input', function(){
				clearTimeout(timer);
				timer = setTimeout(function(){ fetchUsers(search.value.trim()); }, 220);
			});

			results.addEventListener('change', function(){
				applyBtn.disabled = !results.value;
			});

			applyBtn.addEventListener('click', function(){
				if (!results.value) return;
				field.value = results.value;
				setStatus('<?php echo esc_js(__('User selected. Press “Update” to save the link.', 'tx-law-advisor')); ?>', false);
			});

			clearBtn.addEventListener('click', function(){
				field.value = '0';
				results.innerHTML = '';
				results.style.display = 'none';
				search.value = '';
				applyBtn.disabled = true;
				setStatus('<?php echo esc_js(__('Cleared. Press “Update” to remove the link.', 'tx-law-advisor')); ?>', false);
			});
		})();
		</script>
		<?php
		echo '</td></tr>';

		echo '</tbody></table>';
	}

	/**
	 * Render the wp-admin metabox that lets editors maintain the attorney's
	 * Work Experience, Honors, Associations, Education, and Publications
	 * sections. Each section is a JSON-encoded array of rows stored in a
	 * single `txla_<section>` post_meta key (see `TXLA_Utils::set_attorney_resume_section()`).
	 */
	public function render_attorney_resume_metabox(WP_Post $post): void {
		if (! current_user_can('edit_post', $post->ID)) {
			return;
		}

		wp_nonce_field('txla_attorney_resume', 'txla_attorney_resume_nonce');

		$sections = TXLA_Utils::attorney_resume_sections();

		$field_labels = array(
			'year_start'   => __('Start Year', 'tx-law-advisor'),
			'year_end'     => __('End Year', 'tx-law-advisor'),
			'year'         => __('Year', 'tx-law-advisor'),
			'title'        => __('Title', 'tx-law-advisor'),
			'organization' => __('Organization', 'tx-law-advisor'),
			'description'  => __('Description', 'tx-law-advisor'),
			'degree'       => __('Degree', 'tx-law-advisor'),
			'url'          => __('URL', 'tx-law-advisor'),
		);

		echo '<p style="margin-top:0;color:#5d6c84;">' . esc_html__('Add as many rows as needed for each section. Empty rows are stripped on save. Click "Add row" to append a new row; clear all fields in a row to delete it on save.', 'tx-law-advisor') . '</p>';

		echo '<div class="txla-resume-metabox">';

		foreach ($sections as $section_key => $cfg) {
			$rows  = TXLA_Utils::get_attorney_resume_section($post->ID, $section_key);
			$label = (string) $cfg['label'];
			$fields = (array) $cfg['fields'];

			echo '<div class="txla-resume-section" data-section="' . esc_attr($section_key) . '" data-fields="' . esc_attr(wp_json_encode($fields)) . '" style="margin:18px 0;border:1px solid #c3c4c7;border-radius:6px;background:#fff;">';
			echo '<h3 style="margin:0;padding:12px 14px;border-bottom:1px solid #e0e0e3;background:#f6f7f7;font-size:14px;">' . esc_html($label) . '</h3>';

			echo '<table class="widefat striped txla-resume-rows" data-rows-table style="border:0;">';
			echo '<thead><tr>';
			foreach ($fields as $field) {
				$flabel = $field_labels[$field] ?? ucfirst(str_replace('_', ' ', $field));
				echo '<th scope="col" style="font-size:12px;">' . esc_html($flabel) . '</th>';
			}
			echo '<th scope="col" style="width:32px;"></th>';
			echo '</tr></thead>';

			echo '<tbody data-rows-body>';
			if (empty($rows)) {
				echo $this->resume_row_html($section_key, $fields, array(), 0); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			} else {
				foreach ($rows as $idx => $row) {
					echo $this->resume_row_html($section_key, $fields, $row, $idx); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				}
			}
			echo '</tbody>';

			echo '</table>';

			echo '<div style="padding:8px 14px;border-top:1px solid #e0e0e3;background:#fbfbfc;">';
			echo '<button type="button" class="button button-secondary" data-txla-add-resume-row>' . esc_html__('Add row', 'tx-law-advisor') . '</button>';
			echo '</div>';
			echo '</div>';
		}

		echo '</div>';

		// Inline JS — small enough to live alongside the metabox. The "Add row"
		// button uses a JS-built template (not a PHP-rendered hidden one) so we
		// don't have to escape PHP-side or worry about quoting/template tags.
		?>
		<script>
		(function(){
			function rowTemplate(section, fields) {
				var nameBase = 'txla_resume[' + section + '][__INDEX__]';
				var html = '<tr class="txla-resume-row">';
				fields.forEach(function(f){
					var inputName = nameBase + '[' + f + ']';
					if (f === 'description') {
						html += '<td><textarea name="' + inputName + '" rows="2" style="width:100%;min-width:160px;"></textarea></td>';
					} else if (f === 'url') {
						html += '<td><input type="url" name="' + inputName + '" value="" class="widefat" /></td>';
					} else if (f === 'year' || f === 'year_start' || f === 'year_end') {
						html += '<td><input type="text" name="' + inputName + '" value="" class="small-text" placeholder="YYYY" /></td>';
					} else {
						html += '<td><input type="text" name="' + inputName + '" value="" class="widefat" /></td>';
					}
				});
				html += '<td style="text-align:center;"><button type="button" class="button-link" data-txla-remove-resume-row title="<?php echo esc_attr__('Remove row', 'tx-law-advisor'); ?>" aria-label="<?php echo esc_attr__('Remove row', 'tx-law-advisor'); ?>" style="color:#b32d2e;font-size:18px;line-height:1;">&times;</button></td>';
				html += '</tr>';
				return html;
			}

			document.addEventListener('click', function(e){
				var addBtn = e.target.closest('[data-txla-add-resume-row]');
				if (addBtn) {
					e.preventDefault();
					var section = addBtn.closest('.txla-resume-section');
					if (!section) return;
					var sectionKey = section.getAttribute('data-section');
					var fields = JSON.parse(section.getAttribute('data-fields') || '[]');
					var tbody = section.querySelector('[data-rows-body]');
					if (!tbody) return;
					var index = tbody.querySelectorAll('tr').length;
					var html = rowTemplate(sectionKey, fields).replace(/__INDEX__/g, String(index));
					var tmp = document.createElement('tbody');
					tmp.innerHTML = html;
					tbody.appendChild(tmp.firstChild);
					return;
				}

				var removeBtn = e.target.closest('[data-txla-remove-resume-row]');
				if (removeBtn) {
					e.preventDefault();
					var row = removeBtn.closest('tr');
					if (row) row.parentNode.removeChild(row);
				}
			});
		})();
		</script>
		<?php
	}

	/**
	 * Render a single resume row's table cells. Used by both the initial
	 * render and re-render after save.
	 */
	private function resume_row_html(string $section_key, array $fields, array $row, int $index): string {
		$name_base = 'txla_resume[' . $section_key . '][' . $index . ']';
		$html  = '<tr class="txla-resume-row">';
		foreach ($fields as $f) {
			$value = isset($row[$f]) ? (string) $row[$f] : '';
			$input_name = $name_base . '[' . $f . ']';
			if ('description' === $f) {
				$html .= '<td><textarea name="' . esc_attr($input_name) . '" rows="2" style="width:100%;min-width:160px;">' . esc_textarea($value) . '</textarea></td>';
			} elseif ('url' === $f) {
				$html .= '<td><input type="url" name="' . esc_attr($input_name) . '" value="' . esc_attr($value) . '" class="widefat" /></td>';
			} elseif (in_array($f, array('year', 'year_start', 'year_end'), true)) {
				$html .= '<td><input type="text" name="' . esc_attr($input_name) . '" value="' . esc_attr($value) . '" class="small-text" placeholder="YYYY" /></td>';
			} else {
				$html .= '<td><input type="text" name="' . esc_attr($input_name) . '" value="' . esc_attr($value) . '" class="widefat" /></td>';
			}
		}
		$html .= '<td style="text-align:center;"><button type="button" class="button-link" data-txla-remove-resume-row aria-label="' . esc_attr__('Remove row', 'tx-law-advisor') . '" title="' . esc_attr__('Remove row', 'tx-law-advisor') . '" style="color:#b32d2e;font-size:18px;line-height:1;">&times;</button></td>';
		$html .= '</tr>';
		return $html;
	}

	public function render_board_certifications_metabox(WP_Post $post): void {
		if (! current_user_can('edit_post', $post->ID)) {
			return;
		}

		wp_nonce_field('txla_board_certifications', 'txla_board_certifications_nonce');

		$current  = TXLA_Utils::board_certifications($post->ID);
		$choices  = self::tbls_specialty_choices();
		$other    = array_values(array_filter($current, static function ($value) use ($choices) {
			return ! in_array($value, array_values($choices), true);
		}));
		$selected = array_values(array_filter($current, static function ($value) use ($choices) {
			return in_array($value, array_values($choices), true);
		}));

		echo '<p style="margin-top:0;font-size:12px;color:#5d6c84;">' . esc_html__('Pick the specialties this attorney is certified for by the Texas Board of Legal Specialization. The "Board Certified" badge and directory filter use ONLY this verified list — never the importer hint flag.', 'tx-law-advisor') . '</p>';

		$mention = (string) get_post_meta($post->ID, 'mentions_board_certified', true);
		if ('1' === $mention) {
			echo '<p style="background:#fff8e1;border:1px solid #f1c878;padding:6px 8px;border-radius:6px;font-size:12px;">' . esc_html__('Importer hint: this firm\'s site mentions "board certified". Verify before checking any specialties below.', 'tx-law-advisor') . '</p>';
		}

		echo '<div style="display:grid;gap:6px;max-height:260px;overflow:auto;border:1px solid #e3e9f1;padding:8px;border-radius:8px;">';
		foreach ($choices as $slug => $label) {
			$checked = in_array($label, $selected, true);
			echo '<label style="display:flex;gap:6px;align-items:flex-start;font-size:12px;">';
			echo '<input type="checkbox" name="txla_board_certs[]" value="' . esc_attr($label) . '" ' . checked(true, $checked, false) . ' /> ';
			echo '<span>' . esc_html($label) . '</span>';
			echo '</label>';
		}
		echo '</div>';

		echo '<p style="margin-top:10px;"><label style="font-size:12px;font-weight:600;">' . esc_html__('Other (comma-separated)', 'tx-law-advisor') . '</label>';
		echo '<input type="text" name="txla_board_certs_other" class="widefat" value="' . esc_attr(implode(', ', $other)) . '" placeholder="e.g. Texas Bar College" /></p>';
	}

	public function save_attorney_metaboxes(int $post_id, WP_Post $post): void {
		if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
			return;
		}
		if ('txla_attorney' !== $post->post_type) {
			return;
		}
		if (! current_user_can('edit_post', $post_id)) {
			return;
		}

		$cleared = false;
		$clear   = function () use (&$cleared): void {
			if (! $cleared) {
				TXLA_Utils::clear_directory_cache();
				$cleared = true;
			}
		};

		if (isset($_POST['txla_board_certifications_nonce']) &&
			wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['txla_board_certifications_nonce'])), 'txla_board_certifications')) {

			$picks = array();
			if (isset($_POST['txla_board_certs']) && is_array($_POST['txla_board_certs'])) {
				foreach ((array) wp_unslash($_POST['txla_board_certs']) as $value) {
					$value = sanitize_text_field((string) $value);
					if ('' !== $value) {
						$picks[] = $value;
					}
				}
			}

			$other = isset($_POST['txla_board_certs_other']) ? sanitize_text_field(wp_unslash($_POST['txla_board_certs_other'])) : '';
			if ($other) {
				foreach (explode(',', $other) as $part) {
					$part = trim((string) $part);
					if ('' !== $part) {
						$picks[] = $part;
					}
				}
			}

			$picks = array_values(array_unique($picks));

			if (! empty($picks)) {
				update_post_meta($post_id, 'board_certifications', $picks);
			} else {
				delete_post_meta($post_id, 'board_certifications');
			}

			$clear();
		}

		if (isset($_POST['txla_attorney_profile_nonce']) &&
			wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['txla_attorney_profile_nonce'])), 'txla_attorney_profile')) {

			$posted = wp_unslash($_POST);

			update_post_meta($post_id, 'full_address', sanitize_textarea_field((string) ($posted['txla_full_address'] ?? '')));
			update_post_meta($post_id, 'city', sanitize_text_field((string) ($posted['txla_city'] ?? '')));
			update_post_meta($post_id, 'state', sanitize_text_field((string) ($posted['txla_state'] ?? '')));
			update_post_meta($post_id, 'postal_code', sanitize_text_field((string) ($posted['txla_postal_code'] ?? '')));

			$lat = trim((string) ($posted['txla_latitude'] ?? ''));
			$lng = trim((string) ($posted['txla_longitude'] ?? ''));
			update_post_meta($post_id, 'latitude', is_numeric($lat) ? (string) (float) $lat : sanitize_text_field($lat));
			update_post_meta($post_id, 'longitude', is_numeric($lng) ? (string) (float) $lng : sanitize_text_field($lng));

			update_post_meta($post_id, 'phone', sanitize_text_field((string) ($posted['txla_phone'] ?? '')));

			foreach (array(1, 2, 3) as $i) {
				$key = 'txla_email_' . $i;
				$em  = sanitize_email((string) ($posted[ $key ] ?? ''));
				update_post_meta($post_id, 'email_' . $i, $em);
			}

			update_post_meta($post_id, 'site', esc_url_raw((string) ($posted['txla_site'] ?? '')));
			update_post_meta($post_id, 'reviews_link', esc_url_raw((string) ($posted['txla_reviews_link'] ?? '')));
			update_post_meta($post_id, 'texas_bar_profile_url', esc_url_raw((string) ($posted['txla_texas_bar_profile_url'] ?? '')));
			update_post_meta($post_id, 'tbls_profile_url', esc_url_raw((string) ($posted['txla_tbls_profile_url'] ?? '')));
			update_post_meta($post_id, 'place_id', sanitize_text_field((string) ($posted['txla_place_id'] ?? '')));

			$new_claim = sanitize_key((string) ($posted['txla_claim_status'] ?? ''));
			if (in_array($new_claim, array('unclaimed', 'pending_verification', 'approved', 'rejected'), true)) {
				update_post_meta($post_id, 'claim_status', $new_claim);
			}

			// Linked WordPress user — single source of truth for who owns this
			// attorney profile downstream (messaging, endorsement emails,
			// review responses, billing, dashboard). The metabox shows an
			// autocomplete that fills the numeric field below.
			$previous_user_id = (int) get_post_meta($post_id, 'claimed_by_user_id', true);
			$raw_user_id      = trim((string) ($posted['txla_claimed_by_user_id'] ?? ''));
			$new_user_id      = ('' === $raw_user_id) ? $previous_user_id : (int) $raw_user_id;

			if ($new_user_id < 0) {
				$new_user_id = 0;
			}

			$link_warnings = array();
			if ($new_user_id > 0 && ! get_userdata($new_user_id)) {
				// Bad input — keep whatever was there before so we don't blank
				// out a working link by accident, and surface the error.
				$link_warnings[] = sprintf(
					/* translators: %d numeric user id that was rejected */
					__('User ID %d does not exist. The previous link was preserved.', 'tx-law-advisor'),
					$new_user_id
				);
				$new_user_id = $previous_user_id;
			}

			if ($new_user_id !== $previous_user_id) {
				if ($new_user_id) {
					update_post_meta($post_id, 'claimed_by_user_id', $new_user_id);

					// Auto-promote to the Attorney Owner role so the user can
					// access the front-end dashboard, manage the listing, and
					// receive owner-only notifications. We DON'T downgrade the
					// previous user — admins can do that explicitly under
					// Users → All Users if needed (avoids surprise demotions).
					$user = get_userdata($new_user_id);
					if ($user && ! in_array('administrator', (array) $user->roles, true)
						&& ! in_array('txla_attorney_owner', (array) $user->roles, true)) {
						$user->add_role('txla_attorney_owner');
					}
				} else {
					delete_post_meta($post_id, 'claimed_by_user_id');
				}
			}

			// Surface a soft warning when the post is marked Approved but has
			// no linked user — downstream subsystems all assume a real owner
			// exists, so silently letting this slip would re-create the bug
			// the user reported in chat (no messaging, no endorsement emails).
			$claim_after = (string) get_post_meta($post_id, 'claim_status', true);
			$owner_after = (int) get_post_meta($post_id, 'claimed_by_user_id', true);
			if ('approved' === $claim_after && ! $owner_after) {
				$link_warnings[] = __('Claim is marked Approved but no WordPress user is linked. Messaging, endorsement emails, billing, and the front-end dashboard will not work until you link an owner.', 'tx-law-advisor');
			}

			if (! empty($link_warnings)) {
				set_transient(
					'txla_attorney_link_notice_' . $post_id,
					$link_warnings,
					60
				);
			}

			$clear();
		}

		if (isset($_POST['txla_attorney_resume_nonce']) &&
			wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['txla_attorney_resume_nonce'])), 'txla_attorney_resume')) {

			$sections = TXLA_Utils::attorney_resume_sections();
			$posted_resume = isset($_POST['txla_resume']) && is_array($_POST['txla_resume'])
				? wp_unslash($_POST['txla_resume'])
				: array();

			foreach ($sections as $section_key => $cfg) {
				$rows_raw = isset($posted_resume[$section_key]) && is_array($posted_resume[$section_key])
					? array_values($posted_resume[$section_key])
					: array();

				// `set_attorney_resume_section()` strips empty rows and sanitizes
				// per-field, so we just pass the array as-is.
				TXLA_Utils::set_attorney_resume_section($post_id, (string) $section_key, $rows_raw);
			}

			$clear();
		}
	}

	/* --------------------------------------------------------------------
	 * Attorney → user link: admin notices + list table helpers.
	 *
	 * Together with the metabox row + save handler above, these surface
	 * "approved-but-unlinked" data drift in three places:
	 *   1. A post-specific notice after saving an attorney profile that
	 *      ends up in an inconsistent state.
	 *   2. A site-wide admin_notices banner on the attorney list when any
	 *      approved profiles are missing an owner.
	 *   3. A native list-table filter ("Approved — missing owner") and a
	 *      "Linked user" column so the admin can find and fix drift.
	 * -------------------------------------------------------------------- */

	/**
	 * admin_notices handler. Renders two kinds of notice:
	 *   • Per-post: any warnings we stashed in a transient during
	 *     save_attorney_metaboxes (e.g. "this user ID does not exist",
	 *     "approved but no owner").
	 *   • Global: a top-of-list banner when there are approved profiles
	 *     without an owner, visible on the attorney list table screen so
	 *     admins are nudged to fix the drift.
	 */
	public function render_attorney_link_admin_notices(): void {
		if (! is_admin() || ! current_user_can('edit_posts')) {
			return;
		}

		$screen = function_exists('get_current_screen') ? get_current_screen() : null;
		if (! $screen) {
			return;
		}

		// Post edit screen for a single attorney → flush any per-post warnings.
		if ('post' === ($screen->base ?? '') && 'txla_attorney' === ($screen->post_type ?? '')) {
			$post_id = isset($_GET['post']) ? (int) $_GET['post'] : 0;
			if ($post_id) {
				$warnings = get_transient('txla_attorney_link_notice_' . $post_id);
				if (is_array($warnings) && ! empty($warnings)) {
					delete_transient('txla_attorney_link_notice_' . $post_id);
					echo '<div class="notice notice-warning is-dismissible"><p><strong>' . esc_html__('Attorney owner link', 'tx-law-advisor') . '</strong></p><ul style="list-style:disc;padding-left:18px;margin:6px 0 0;">';
					foreach ($warnings as $msg) {
						echo '<li>' . esc_html((string) $msg) . '</li>';
					}
					echo '</ul></div>';
				}
			}
		}

		// Attorney list screen → surface a global drift notice (limited to
		// 50 ids so the query stays cheap; if there are more, link to the
		// list-table filter where the admin can page through them).
		if ('edit' === ($screen->base ?? '') && 'txla_attorney' === ($screen->post_type ?? '')) {
			// Don't echo a duplicate notice when the filter itself is active —
			// the list is already showing exactly these rows.
			$already_filtered = isset($_GET['txla_link_filter']) && 'unlinked_approved' === $_GET['txla_link_filter'];
			if ($already_filtered) {
				return;
			}

			$ids = TXLA_Utils::approved_but_unlinked_attorney_ids(50);
			if (empty($ids)) {
				return;
			}

			$filter_url = add_query_arg(
				array('post_type' => 'txla_attorney', 'txla_link_filter' => 'unlinked_approved'),
				admin_url('edit.php')
			);
			echo '<div class="notice notice-warning"><p>';
			echo '<strong>' . esc_html__('Attorney owner link', 'tx-law-advisor') . '</strong> — ';
			echo esc_html(sprintf(
				/* translators: %d count of approved-but-unlinked attorney profiles */
				_n(
					'%d approved attorney profile is missing a linked WordPress user. Messaging, endorsement emails, and billing won\'t work for these listings until you link an owner.',
					'%d approved attorney profiles are missing a linked WordPress user. Messaging, endorsement emails, and billing won\'t work for these listings until you link an owner.',
					count($ids),
					'tx-law-advisor'
				),
				count($ids)
			));
			echo ' <a href="' . esc_url($filter_url) . '">' . esc_html__('Review the list →', 'tx-law-advisor') . '</a>';
			echo '</p></div>';
		}
	}

	/**
	 * restrict_manage_posts callback — render the "Approved — missing owner"
	 * filter dropdown above the attorney list table.
	 */
	public function render_attorney_unlinked_filter(string $post_type): void {
		if ('txla_attorney' !== $post_type) {
			return;
		}
		$current = isset($_GET['txla_link_filter']) ? sanitize_key((string) $_GET['txla_link_filter']) : '';
		echo '<select name="txla_link_filter">';
		echo '<option value="">' . esc_html__('All claim links', 'tx-law-advisor') . '</option>';
		echo '<option value="unlinked_approved" ' . selected($current, 'unlinked_approved', false) . '>' . esc_html__('Approved — missing owner', 'tx-law-advisor') . '</option>';
		echo '<option value="linked" ' . selected($current, 'linked', false) . '>' . esc_html__('Has linked owner', 'tx-law-advisor') . '</option>';
		echo '<option value="unlinked" ' . selected($current, 'unlinked', false) . '>' . esc_html__('No linked owner (any status)', 'tx-law-advisor') . '</option>';
		echo '</select>';
	}

	/**
	 * pre_get_posts handler — narrow the attorney list query based on the
	 * `txla_link_filter` query var emitted by `render_attorney_unlinked_filter`.
	 */
	public function maybe_filter_attorney_unlinked(WP_Query $query): void {
		if (! is_admin() || ! $query->is_main_query()) {
			return;
		}
		$screen = function_exists('get_current_screen') ? get_current_screen() : null;
		if (! $screen || 'edit' !== ($screen->base ?? '') || 'txla_attorney' !== ($screen->post_type ?? '')) {
			return;
		}

		$filter = isset($_GET['txla_link_filter']) ? sanitize_key((string) $_GET['txla_link_filter']) : '';
		if (! $filter) {
			return;
		}

		if ('unlinked_approved' === $filter) {
			// Need a two-step approach because EXISTS+missing-meta queries
			// are awkward in WP — pre-compute ids via the helper.
			$ids = TXLA_Utils::approved_but_unlinked_attorney_ids(500);
			$query->set('post__in', $ids ?: array(0));
			$query->set('orderby', 'title');
			$query->set('order', 'ASC');
			return;
		}

		if ('linked' === $filter) {
			$query->set('meta_query', array(
				array(
					'key'     => 'claimed_by_user_id',
					'value'   => 0,
					'compare' => '>',
					'type'    => 'NUMERIC',
				),
			));
			return;
		}

		if ('unlinked' === $filter) {
			$query->set('meta_query', array(
				'relation' => 'OR',
				array(
					'key'     => 'claimed_by_user_id',
					'compare' => 'NOT EXISTS',
				),
				array(
					'key'     => 'claimed_by_user_id',
					'value'   => array('', '0'),
					'compare' => 'IN',
				),
			));
			return;
		}
	}

	/**
	 * manage_txla_attorney_posts_columns — add "Claim" and "Linked user"
	 * columns to the attorney list table.
	 */
	public function attorney_admin_columns(array $columns): array {
		$new = array();
		foreach ($columns as $key => $label) {
			$new[$key] = $label;
			if ('title' === $key) {
				$new['txla_claim_status'] = __('Claim', 'tx-law-advisor');
				$new['txla_linked_user']  = __('Linked user', 'tx-law-advisor');
			}
		}
		return $new;
	}

	public function attorney_admin_column_value(string $column, int $post_id): void {
		if ('txla_claim_status' === $column) {
			$status = (string) get_post_meta($post_id, 'claim_status', true) ?: 'unclaimed';
			$labels = array(
				'unclaimed'            => __('Unclaimed', 'tx-law-advisor'),
				'pending_verification' => __('Pending', 'tx-law-advisor'),
				'approved'             => __('Approved', 'tx-law-advisor'),
				'rejected'             => __('Rejected', 'tx-law-advisor'),
			);
			$color = '#5d6c84';
			if ('approved' === $status)            { $color = '#1e7a4d'; }
			elseif ('pending_verification' === $status) { $color = '#b16a12'; }
			elseif ('rejected' === $status)        { $color = '#9f1d2d'; }
			echo '<span style="color:' . esc_attr($color) . ';font-weight:600;">' . esc_html($labels[$status] ?? $status) . '</span>';
			return;
		}

		if ('txla_linked_user' === $column) {
			$user_id = (int) get_post_meta($post_id, 'claimed_by_user_id', true);
			$status  = (string) get_post_meta($post_id, 'claim_status', true);
			if (! $user_id) {
				if ('approved' === $status) {
					echo '<span style="color:#9f1d2d;font-weight:600;">' . esc_html__('— missing —', 'tx-law-advisor') . '</span>';
				} else {
					echo '<span style="color:#9aa3b2;">—</span>';
				}
				return;
			}
			$user = get_userdata($user_id);
			if (! $user) {
				echo '<span style="color:#9f1d2d;font-weight:600;">' . esc_html(sprintf(__('Missing user #%d', 'tx-law-advisor'), $user_id)) . '</span>';
				return;
			}
			$edit_url = admin_url('user-edit.php?user_id=' . $user_id);
			echo '<a href="' . esc_url($edit_url) . '">' . esc_html($user->display_name ?: $user->user_login) . '</a>';
			echo ' <span style="color:#5d6c84;">(#' . esc_html((string) $user_id) . ')</span>';
		}
	}

	/**
	 * TX Law Advisor → Inquiries — admin inbox.
	 */
	public function render_inquiries_page(): void {
		if (! current_user_can('txla_manage_inquiries')) {
			wp_die(esc_html__('You are not allowed to view inquiries.', 'tx-law-advisor'));
		}

		$active_status = sanitize_key((string) ($_GET['status'] ?? ''));
		$attorney_id   = (int) ($_GET['attorney_id'] ?? 0);
		$paged         = max(1, (int) ($_GET['paged'] ?? 1));
		$per_page      = 25;

		$result = TXLA_Inquiry::query(array(
			'status'  => $active_status,
			'post_id' => $attorney_id,
			'limit'   => $per_page,
			'offset'  => ($paged - 1) * $per_page,
		));

		$statuses    = TXLA_Inquiry::statuses();
		$total_pages = max(1, (int) ceil($result['total'] / $per_page));

		// Collect status totals across the whole table (independent of the active filter)
		// so the tab counts read correctly.
		global $wpdb;
		$totals = array_fill_keys(array_keys($statuses), 0);
		$totals['total'] = 0;
		$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			'SELECT status, COUNT(*) AS total FROM `' . TXLA_Utils::table('inquiries') . '` GROUP BY status', // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			ARRAY_A
		);
		foreach ((array) $rows as $row) {
			$status = (string) $row['status'];
			$count  = (int) $row['total'];
			$totals['total'] += $count;
			if (isset($totals[$status])) {
				$totals[$status] = $count;
			}
		}

		echo '<div class="wrap"><div class="txla-page">';
		$this->render_page_header(
			__('Inquiries', 'tx-law-advisor'),
			__('Lead capture inbox. Replies happen out-of-band over email; this view is for triage and lifecycle status only.', 'tx-law-advisor'),
			'<a class="button" href="' . esc_url($this->inquiry_export_url($active_status, $attorney_id)) . '">' . esc_html__('Export CSV', 'tx-law-advisor') . '</a>'
		);

		echo '<div class="txla-section">';
		echo '<ul class="subsubsub" style="margin-bottom:14px;">';
		echo '<li><a href="' . esc_url(menu_page_url('txla-inquiries', false)) . '" class="' . ('' === $active_status ? 'current' : '') . '">' . esc_html__('All', 'tx-law-advisor') . ' <span class="count">(' . (int) $totals['total'] . ')</span></a> | </li>';
		$keys = array_keys($statuses);
		foreach ($keys as $i => $key) {
			$is_last = ($i === count($keys) - 1);
			$class   = ($active_status === $key) ? 'current' : '';
			$url     = add_query_arg(array('page' => 'txla-inquiries', 'status' => $key), admin_url('admin.php'));
			echo '<li><a href="' . esc_url($url) . '" class="' . esc_attr($class) . '">' . esc_html($statuses[$key]) . ' <span class="count">(' . (int) $totals[$key] . ')</span></a>' . ($is_last ? '' : ' | ') . '</li>';
		}
		echo '</ul>';

		if (empty($result['rows'])) {
			echo '<div class="txla-empty"><strong>' . esc_html__('Nothing here', 'tx-law-advisor') . '</strong>' . esc_html__('No inquiries match this view yet.', 'tx-law-advisor') . '</div>';
		} else {
			echo '<table class="widefat striped">';
			echo '<thead><tr>';
			echo '<th>' . esc_html__('When', 'tx-law-advisor') . '</th>';
			echo '<th>' . esc_html__('Attorney', 'tx-law-advisor') . '</th>';
			echo '<th>' . esc_html__('Client', 'tx-law-advisor') . '</th>';
			echo '<th>' . esc_html__('Case', 'tx-law-advisor') . '</th>';
			echo '<th>' . esc_html__('Urgency', 'tx-law-advisor') . '</th>';
			echo '<th>' . esc_html__('Status', 'tx-law-advisor') . '</th>';
			echo '<th>' . esc_html__('Actions', 'tx-law-advisor') . '</th>';
			echo '</tr></thead><tbody>';

			$urgencies = TXLA_Inquiry::urgencies();
			foreach ($result['rows'] as $row) {
				$id = (int) $row['id'];

				echo '<tr>';
				echo '<td>' . esc_html(mysql2date(get_option('date_format') . ' ' . get_option('time_format'), (string) $row['created_at'])) . '</td>';
				echo '<td><a href="' . esc_url(get_permalink((int) $row['attorney_post_id'])) . '">' . esc_html(get_the_title((int) $row['attorney_post_id'])) . '</a></td>';
				echo '<td><strong>' . esc_html((string) $row['name']) . '</strong><br><a href="mailto:' . esc_attr((string) $row['email']) . '">' . esc_html((string) $row['email']) . '</a>';
				if (! empty($row['phone'])) {
					echo '<br><span class="txla-muted">' . esc_html((string) $row['phone']) . '</span>';
				}
				echo '</td>';
				echo '<td>' . esc_html((string) ($row['case_type'] ?: '—')) . '<br><span class="txla-muted" style="font-size:11px;">' . esc_html(wp_trim_words(wp_strip_all_tags((string) $row['message']), 18, '…')) . '</span></td>';
				echo '<td>' . esc_html($urgencies[$row['urgency']] ?? '—') . '</td>';
				echo '<td>' . $this->status_pill((string) $row['status'], $statuses[$row['status']] ?? (string) $row['status']) . '</td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				echo '<td><div class="txla-actions">';
				foreach ($statuses as $status_key => $status_label) {
					if ($status_key === $row['status']) continue;
					$class = 'button';
					if (TXLA_Inquiry::STATUS_CLOSED === $status_key)      $class = 'button button-secondary';
					if (TXLA_Inquiry::STATUS_SPAM === $status_key)        $class = 'button button-link-delete';
					if (TXLA_Inquiry::STATUS_IN_PROGRESS === $status_key) $class = 'button button-primary';
					echo '<a class="' . esc_attr($class) . '" href="' . esc_url($this->inquiry_status_url($id, $status_key)) . '">' . esc_html($status_label) . '</a>';
				}
				echo '</div></td>';
				echo '</tr>';
			}
			echo '</tbody></table>';

			if ($total_pages > 1) {
				echo '<div class="tablenav"><div class="tablenav-pages">';
				echo paginate_links(array( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					'base'      => add_query_arg(array('paged' => '%#%')),
					'format'    => '',
					'current'   => $paged,
					'total'     => $total_pages,
					'add_args'  => $active_status ? array('status' => $active_status) : array(),
					'prev_text' => '&laquo;',
					'next_text' => '&raquo;',
				));
				echo '</div></div>';
			}
		}

		echo '</div></div></div>';
	}

	/**
	 * Settings → Stripe & Pricing → "Test Connection" button. Runs the
	 * diagnostic report and stashes it in a transient so the next page render
	 * can surface the results without re-running the API call on every load.
	 */
	public function handle_test_stripe_connection(): void {
		if (! current_user_can('txla_manage_settings')) {
			wp_die(esc_html__('You are not allowed to do that.', 'tx-law-advisor'));
		}

		check_admin_referer('txla_test_stripe');

		$report = TXLA_Billing::diagnostic_report();
		set_transient('txla_stripe_diagnostic_' . get_current_user_id(), $report, 5 * MINUTE_IN_SECONDS);

		$redirect = add_query_arg(
			array('page' => 'txla-settings', 'tested' => '1'),
			admin_url('admin.php')
		);
		wp_safe_redirect($redirect . '#stripe');
		exit;
	}

	/**
	 * Settings → Stripe & Pricing → "Test Webhook" — verifies signing secret
	 * and full handler path using a synthetic customer.created event.
	 */
	public function handle_test_webhook_connection(): void {
		if (! current_user_can('txla_manage_settings')) {
			wp_die(esc_html__('You are not allowed to do that.', 'tx-law-advisor'));
		}

		check_admin_referer('txla_test_webhook');

		$result = TXLA_Billing::run_webhook_connection_test();
		set_transient('txla_webhook_test_' . get_current_user_id(), $result, 5 * MINUTE_IN_SECONDS);

		$redirect = add_query_arg(
			array('page' => 'txla-settings', 'webhook_tested' => '1'),
			admin_url('admin.php')
		);
		wp_safe_redirect($redirect . '#stripe');
		exit;
	}

	public function handle_inquiry_status_action(): void {
		if (! current_user_can('txla_manage_inquiries')) {
			wp_die(esc_html__('You are not allowed to manage inquiries.', 'tx-law-advisor'));
		}

		check_admin_referer('txla_inquiry_status');

		$id     = (int) ($_GET['inquiry_id'] ?? 0);
		$status = sanitize_key((string) ($_GET['new_status'] ?? ''));

		if ($id && $status) {
			TXLA_Inquiry::update_status($id, $status);
		}

		$redirect = add_query_arg(
			array('page' => 'txla-inquiries'),
			admin_url('admin.php')
		);
		if (! empty($_GET['return_status'])) {
			$redirect = add_query_arg('status', sanitize_key((string) $_GET['return_status']), $redirect);
		}

		wp_safe_redirect($redirect);
		exit;
	}

	public function handle_inquiry_export(): void {
		if (! current_user_can('txla_manage_inquiries')) {
			wp_die(esc_html__('You are not allowed to export inquiries.', 'tx-law-advisor'));
		}

		check_admin_referer('txla_inquiry_export');

		$status      = sanitize_key((string) ($_GET['status'] ?? ''));
		$attorney_id = (int) ($_GET['attorney_id'] ?? 0);

		$result = TXLA_Inquiry::query(array(
			'status'  => $status,
			'post_id' => $attorney_id,
			'limit'   => 5000,
			'offset'  => 0,
		));

		nocache_headers();
		header('Content-Type: text/csv; charset=utf-8');
		header('Content-Disposition: attachment; filename="txla-inquiries-' . gmdate('Ymd-His') . '.csv"');

		$out = fopen('php://output', 'w');
		fputcsv($out, array('id', 'created_at', 'attorney', 'name', 'email', 'phone', 'location', 'case_type', 'urgency', 'status', 'message'));

		foreach ($result['rows'] as $row) {
			fputcsv($out, array(
				$row['id'],
				$row['created_at'],
				get_the_title((int) $row['attorney_post_id']),
				$row['name'],
				$row['email'],
				$row['phone'],
				$row['location'],
				$row['case_type'],
				$row['urgency'],
				$row['status'],
				wp_strip_all_tags((string) $row['message']),
			));
		}

		fclose($out);
		exit;
	}

	/**
	 * Renders the moderation queue for review reports submitted by site visitors.
	 * Each row exposes a status update + a quick "unapprove the underlying review"
	 * action so admins can take the comment offline without leaving the page.
	 */
	public function render_review_reports_page(): void {
		if (! current_user_can('txla_manage_directory')) {
			wp_die(esc_html__('You are not allowed to view review reports.', 'tx-law-advisor'));
		}

		global $wpdb;
		$table         = TXLA_Utils::table('review_reports');
		$active_status = sanitize_key((string) ($_GET['status'] ?? 'open')); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$paged         = max(1, (int) ($_GET['paged'] ?? 1)); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$per_page      = 25;

		$where = '1=1';
		if (in_array($active_status, array('open', 'reviewed', 'dismissed', 'removed'), true)) {
			$where = $wpdb->prepare('status = %s', $active_status);
		}

		$total_rows = (int) $wpdb->get_var("SELECT COUNT(*) FROM `{$table}` WHERE {$where}"); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared
		$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared
			$wpdb->prepare(
				"SELECT * FROM `{$table}` WHERE {$where} ORDER BY created_at DESC LIMIT %d OFFSET %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$per_page,
				($paged - 1) * $per_page
			),
			ARRAY_A
		);

		$totals = $wpdb->get_results( // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			"SELECT status, COUNT(*) AS total FROM `{$table}` GROUP BY status", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			ARRAY_A
		);
		$counts = array('open' => 0, 'reviewed' => 0, 'dismissed' => 0, 'removed' => 0, 'all' => 0);
		foreach ((array) $totals as $row) {
			$counts['all'] += (int) $row['total'];
			$counts[(string) $row['status']] = (int) $row['total'];
		}

		$reasons = TXLA_Utils::review_report_reasons();

		echo '<div class="wrap"><div class="txla-page">';
		$this->render_page_header(
			__('Review Reports', 'tx-law-advisor'),
			__('Visitor reports of abusive, fake, or off-topic site reviews. Mark each report Reviewed or Dismissed once handled. Removing the underlying review unapproves the comment so it disappears from public listings.', 'tx-law-advisor')
		);

		echo '<div class="txla-section">';
		echo '<ul class="subsubsub" style="margin-bottom:14px;">';
		$tabs = array(
			'all'       => array(__('All', 'tx-law-advisor'), $counts['all']),
			'open'      => array(__('Open', 'tx-law-advisor'), $counts['open']),
			'reviewed'  => array(__('Reviewed', 'tx-law-advisor'), $counts['reviewed']),
			'dismissed' => array(__('Dismissed', 'tx-law-advisor'), $counts['dismissed']),
			'removed'   => array(__('Removed', 'tx-law-advisor'), $counts['removed']),
		);
		$keys = array_keys($tabs);
		foreach ($keys as $i => $key) {
			$is_last = ($i === count($keys) - 1);
			$class = (
				($key === $active_status) ||
				('all' === $key && '' === $active_status) ||
				('all' === $key && ! in_array($active_status, array('open', 'reviewed', 'dismissed', 'removed'), true))
			) ? 'current' : '';
			$url = 'all' === $key
				? add_query_arg(array('page' => 'txla-review-reports'), admin_url('admin.php'))
				: add_query_arg(array('page' => 'txla-review-reports', 'status' => $key), admin_url('admin.php'));
			echo '<li><a href="' . esc_url($url) . '" class="' . esc_attr($class) . '">' . esc_html($tabs[$key][0]) . ' <span class="count">(' . (int) $tabs[$key][1] . ')</span></a>' . ($is_last ? '' : ' | ') . '</li>';
		}
		echo '</ul>';

		if (empty($rows)) {
			echo '<div class="txla-empty"><strong>' . esc_html__('Inbox zero', 'tx-law-advisor') . '</strong>' . esc_html__('No review reports match this view.', 'tx-law-advisor') . '</div>';
		} else {
			echo '<table class="widefat striped">';
			echo '<thead><tr>';
			echo '<th>' . esc_html__('When', 'tx-law-advisor') . '</th>';
			echo '<th>' . esc_html__('Firm', 'tx-law-advisor') . '</th>';
			echo '<th>' . esc_html__('Review', 'tx-law-advisor') . '</th>';
			echo '<th>' . esc_html__('Reason', 'tx-law-advisor') . '</th>';
			echo '<th>' . esc_html__('Reporter', 'tx-law-advisor') . '</th>';
			echo '<th>' . esc_html__('Status', 'tx-law-advisor') . '</th>';
			echo '<th>' . esc_html__('Actions', 'tx-law-advisor') . '</th>';
			echo '</tr></thead><tbody>';

			foreach ($rows as $row) {
				$id      = (int) $row['id'];
				$comment = get_comment((int) $row['comment_id']);
				$post_id = (int) $row['post_id'];
				$reason  = (string) $row['reason'];
				$reason_label = $reasons[$reason] ?? $reason;
				$status_pill = $this->status_pill((string) $row['status']);
				$reporter = trim((string) $row['reporter_name']);
				$reporter_email = trim((string) $row['reporter_email']);

				echo '<tr>';
				echo '<td>' . esc_html(mysql2date(get_option('date_format') . ' ' . get_option('time_format'), (string) $row['created_at'])) . '</td>';
				echo '<td>';
				if ($post_id) {
					echo '<a href="' . esc_url(get_permalink($post_id) ?: '#') . '" target="_blank" rel="noopener">' . esc_html(get_the_title($post_id)) . '</a>';
				} else {
					echo '—';
				}
				echo '</td>';
				echo '<td style="max-width:340px;">';
				if ($comment) {
					echo '<strong>' . esc_html($comment->comment_author) . '</strong>';
					$rating = (int) get_comment_meta($comment->comment_ID, 'txla_star_rating', true);
					if ($rating) {
						echo ' · <span title="Star rating">' . esc_html(str_repeat('★', $rating) . str_repeat('☆', max(0, 5 - $rating))) . '</span>';
					}
					echo '<br><span class="txla-muted" style="font-size:12px;">' . esc_html(wp_trim_words(wp_strip_all_tags((string) $comment->comment_content), 28, '…')) . '</span>';
					echo '<br><a href="' . esc_url(admin_url('comment.php?action=editcomment&c=' . $comment->comment_ID)) . '" target="_blank" rel="noopener" style="font-size:12px;">' . esc_html__('Open comment editor', 'tx-law-advisor') . ' →</a>';
				} else {
					echo '<em>' . esc_html__('Comment deleted', 'tx-law-advisor') . '</em>';
				}
				echo '</td>';
				echo '<td>' . esc_html($reason_label);
				if (! empty($row['details'])) {
					echo '<br><span class="txla-muted" style="font-size:12px;">' . esc_html(wp_trim_words((string) $row['details'], 26, '…')) . '</span>';
				}
				echo '</td>';
				echo '<td>';
				if ($reporter || $reporter_email) {
					echo esc_html($reporter ?: __('(no name)', 'tx-law-advisor'));
					if ($reporter_email) {
						echo '<br><a href="mailto:' . esc_attr($reporter_email) . '">' . esc_html($reporter_email) . '</a>';
					}
				} else {
					echo '<span class="txla-muted">' . esc_html__('Anonymous', 'tx-law-advisor') . '</span>';
				}
				echo '</td>';
				echo '<td>' . $status_pill . '</td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				echo '<td>';
				echo '<div style="display:flex;flex-direction:column;gap:4px;">';
				if ('open' === $row['status']) {
					echo '<a class="button button-small" href="' . esc_url($this->review_report_action_url($id, 'reviewed', $active_status)) . '">' . esc_html__('Mark Reviewed', 'tx-law-advisor') . '</a>';
					echo '<a class="button button-small" href="' . esc_url($this->review_report_action_url($id, 'dismissed', $active_status)) . '">' . esc_html__('Dismiss', 'tx-law-advisor') . '</a>';
				}
				if ($comment && '1' === (string) $comment->comment_approved) {
					echo '<a class="button button-small" href="' . esc_url($this->review_report_action_url($id, 'remove', $active_status)) . '" onclick="return confirm(\'' . esc_js(__('Unapprove this review so it stops appearing publicly?', 'tx-law-advisor')) . '\');">' . esc_html__('Remove Review', 'tx-law-advisor') . '</a>';
				}
				echo '</div>';
				echo '</td>';
				echo '</tr>';
			}
			echo '</tbody></table>';

			$total_pages = max(1, (int) ceil($total_rows / $per_page));
			if ($total_pages > 1) {
				echo '<div class="tablenav"><div class="tablenav-pages">';
				echo paginate_links(array( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					'base'      => add_query_arg('paged', '%#%'),
					'format'    => '',
					'current'   => $paged,
					'total'     => $total_pages,
					'prev_text' => '«',
					'next_text' => '»',
				));
				echo '</div></div>';
			}
		}

		echo '</div></div></div>';
	}

	public function handle_review_report_action(): void {
		if (! current_user_can('txla_manage_directory')) {
			wp_die(esc_html__('You are not allowed to manage review reports.', 'tx-law-advisor'));
		}

		check_admin_referer('txla_review_report_action');

		global $wpdb;
		$table = TXLA_Utils::table('review_reports');
		$id    = (int) ($_GET['report_id'] ?? 0);
		$do    = sanitize_key((string) ($_GET['do'] ?? ''));
		$user  = get_current_user_id();

		if ($id && in_array($do, array('reviewed', 'dismissed', 'remove'), true)) {
			if ('remove' === $do) {
				$report = $wpdb->get_row($wpdb->prepare("SELECT * FROM `{$table}` WHERE id = %d", $id), ARRAY_A); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				if ($report && (int) $report['comment_id']) {
					wp_set_comment_status((int) $report['comment_id'], 'hold');
					if ((int) $report['post_id']) {
						TXLA_Utils::recalculate_review_aggregates((int) $report['post_id']);
					}
				}
				$wpdb->update(
					$table,
					array('status' => 'removed', 'reviewed_by_user_id' => $user, 'reviewed_at' => current_time('mysql', true)),
					array('id' => $id),
					array('%s', '%d', '%s'),
					array('%d')
				);
			} else {
				$wpdb->update(
					$table,
					array('status' => $do, 'reviewed_by_user_id' => $user, 'reviewed_at' => current_time('mysql', true)),
					array('id' => $id),
					array('%s', '%d', '%s'),
					array('%d')
				);
			}
		}

		$redirect = add_query_arg(array('page' => 'txla-review-reports'), admin_url('admin.php'));
		if (! empty($_GET['return_status'])) {
			$redirect = add_query_arg('status', sanitize_key((string) $_GET['return_status']), $redirect);
		}

		wp_safe_redirect($redirect);
		exit;
	}

	protected function review_report_action_url(int $report_id, string $do, string $return_status = ''): string {
		return wp_nonce_url(
			add_query_arg(
				array(
					'action'        => 'txla_review_report_action',
					'report_id'     => $report_id,
					'do'            => $do,
					'return_status' => $return_status,
				),
				admin_url('admin-post.php')
			),
			'txla_review_report_action'
		);
	}

	protected function inquiry_status_url(int $id, string $status): string {
		$current = sanitize_key((string) ($_GET['status'] ?? '')); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return wp_nonce_url(
			add_query_arg(
				array(
					'action'        => 'txla_inquiry_status',
					'inquiry_id'    => $id,
					'new_status'    => $status,
					'return_status' => $current,
				),
				admin_url('admin-post.php')
			),
			'txla_inquiry_status'
		);
	}

	protected function inquiry_export_url(string $status, int $attorney_id): string {
		return wp_nonce_url(
			add_query_arg(
				array(
					'action'      => 'txla_inquiry_export',
					'status'      => $status,
					'attorney_id' => $attorney_id,
				),
				admin_url('admin-post.php')
			),
			'txla_inquiry_export'
		);
	}

	/**
	 * Log a profile view event when a real visitor lands on a singular attorney
	 * profile. Crawlers and the attorney's own logged-in owner are excluded.
	 */
	public function maybe_log_profile_view(): void {
		if (is_admin() || ! is_singular('txla_attorney')) {
			return;
		}
		if (TXLA_Utils::is_likely_bot()) {
			return;
		}

		$post_id = (int) get_queried_object_id();
		if (! $post_id) {
			return;
		}

		// Don't count the attorney's own self-views in their analytics.
		$user_id = get_current_user_id();
		if ($user_id) {
			$claimed_by = (int) get_post_meta($post_id, 'claimed_by_user_id', true);
			if ($user_id === $claimed_by) {
				return;
			}
		}

		TXLA_Utils::log_profile_event($post_id, 'view');
	}

	/**
	 * The `txla_practice_area` taxonomy uses the slug `practice-area`, which means
	 * WordPress only generates `/practice-area/{term-slug}/` archives — there is no
	 * landing page at the bare `/practice-area/` root. Visitors who hit that URL
	 * (it's linked from the footer) get a 404 by default. Redirect them to the
	 * "Browse by Practice Area" index page instead.
	 */
	public function maybe_redirect_practice_area_root(): void {
		if (is_admin()) {
			return;
		}

		$request_uri = isset($_SERVER['REQUEST_URI']) ? (string) wp_unslash($_SERVER['REQUEST_URI']) : '';
		$path        = strtolower(trim((string) wp_parse_url($request_uri, PHP_URL_PATH), '/'));

		if ('practice-area' !== $path && 'practice-areas' !== $path) {
			return;
		}

		$target = TXLA_Utils::practice_area_index_url();

		// Avoid infinite redirect loops if the index page is itself at this URL.
		if (! $target || trailingslashit($target) === trailingslashit(home_url($request_uri))) {
			return;
		}

		wp_safe_redirect($target, 302);
		exit;
	}

	/**
	 * Catches `?txla_verify_email=…&txla_uid=…` URLs sent in confirmation emails.
	 * On a successful match the user's email is marked verified, the token is
	 * consumed, and they're auto-signed-in and redirected to the account page.
	 */
	public function maybe_handle_email_verification(): void {
		if (empty($_GET['txla_verify_email']) || empty($_GET['txla_uid'])) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}

		// Don't try to redirect from REST/AJAX/CLI/CRON contexts.
		if (wp_doing_ajax() || wp_doing_cron() || (defined('REST_REQUEST') && REST_REQUEST)) {
			return;
		}

		$token   = sanitize_text_field((string) wp_unslash($_GET['txla_verify_email'])); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$user_id = (int) $_GET['txla_uid']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		$ok = TXLA_Utils::consume_email_verification_token($user_id, $token);

		if ($ok) {
			$user = get_userdata($user_id);
			if ($user && ! is_user_logged_in()) {
				wp_set_current_user($user_id);
				wp_set_auth_cookie($user_id, true, is_ssl());
				do_action('wp_login', $user->user_login, $user);
			}
			$target = add_query_arg('txla_email_verified', '1', TXLA_Utils::account_url());
		} else {
			$target = add_query_arg('txla_email_verified', '0', TXLA_Utils::login_url());
		}

		wp_safe_redirect($target, 302);
		exit;
	}

	public function render_cookie_banner(): void {
		if (is_admin() || ! TXLA_Utils::cookie_banner_enabled()) {
			return;
		}

		$settings = TXLA_Utils::get_settings();
		$copy     = trim((string) $settings['cookie_banner_text']);
		if ('' === $copy) {
			return;
		}

		$privacy_url = (string) get_privacy_policy_url();

		echo '<div class="txla-cookie-banner" data-txla-cookie-banner role="dialog" aria-label="' . esc_attr__('Cookie consent', 'tx-law-advisor') . '" hidden>';
		echo '<div class="txla-cookie-banner__inner">';
		echo '<p class="txla-cookie-banner__copy">' . wp_kses_post($copy);
		if ($privacy_url) {
			echo ' <a href="' . esc_url($privacy_url) . '">' . esc_html__('Privacy Policy', 'tx-law-advisor') . '</a>';
		}
		echo '</p>';
		echo '<div class="txla-cookie-banner__actions">';
		echo '<button type="button" class="txla-button txla-button--small" data-txla-cookie-accept>' . esc_html__('Accept', 'tx-law-advisor') . '</button>';
		echo '<button type="button" class="txla-button-secondary txla-button--small" data-txla-cookie-decline>' . esc_html__('Decline', 'tx-law-advisor') . '</button>';
		echo '</div>';
		echo '</div>';
		echo '</div>';
	}

	/**
	 * wp_footer callback — renders the "Coming Soon / Under Construction"
	 * launch popup. Stays hidden until the front-end JS confirms the
	 * `txla_coming_soon_dismissed` cookie isn't set, then fades in after a
	 * short delay. The same cookie is re-stamped on dismiss with a 7-day TTL
	 * so the modal doesn't nag returning visitors.
	 */
	public function render_coming_soon_popup(): void {
		if (is_admin() || ! TXLA_Utils::coming_soon_popup_enabled()) {
			return;
		}

		// Don't interrupt logged-in administrators editing the site — they
		// can preview the popup in incognito if they want to QA it.
		if (current_user_can('manage_options')) {
			return;
		}

		$settings = TXLA_Utils::get_settings();
		$eyebrow  = trim((string) ($settings['coming_soon_eyebrow'] ?? ''));
		$title    = trim((string) ($settings['coming_soon_title'] ?? ''));
		$message  = trim((string) ($settings['coming_soon_message'] ?? ''));
		$cta_label = trim((string) ($settings['coming_soon_cta_label'] ?? ''));
		$cta_url   = trim((string) ($settings['coming_soon_cta_url'] ?? ''));
		$dismiss_label = trim((string) ($settings['coming_soon_secondary_label'] ?? ''));
		if ('' === $dismiss_label) {
			$dismiss_label = __('Keep Exploring', 'tx-law-advisor');
		}

		if ('' === $title && '' === $message) {
			return;
		}
		?>
		<div class="txla-coming-soon" data-txla-coming-soon hidden aria-hidden="true">
			<div class="txla-coming-soon__backdrop" data-txla-coming-soon-dismiss></div>
			<div class="txla-coming-soon__dialog" role="dialog" aria-modal="true" aria-labelledby="txla-coming-soon-title" tabindex="-1">
				<button type="button" class="txla-coming-soon__close" data-txla-coming-soon-dismiss aria-label="<?php esc_attr_e('Close', 'tx-law-advisor'); ?>">
					<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
						<line x1="18" y1="6" x2="6" y2="18"></line>
						<line x1="6" y1="6" x2="18" y2="18"></line>
					</svg>
				</button>
				<div class="txla-coming-soon__icon" aria-hidden="true">
					<svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" focusable="false">
						<path d="M12 2 L4 6 v6 c0 4.5 3.5 8 8 10 4.5 -2 8 -5.5 8 -10 V6 z"></path>
						<path d="M9 12 l2 2 4 -4"></path>
					</svg>
				</div>
				<?php if ('' !== $eyebrow) : ?>
					<p class="txla-coming-soon__eyebrow"><?php echo esc_html($eyebrow); ?></p>
				<?php endif; ?>
				<?php if ('' !== $title) : ?>
					<h2 class="txla-coming-soon__title" id="txla-coming-soon-title"><?php echo esc_html($title); ?></h2>
				<?php endif; ?>
				<?php if ('' !== $message) : ?>
					<div class="txla-coming-soon__message"><?php echo wp_kses_post(wpautop($message)); ?></div>
				<?php endif; ?>
				<div class="txla-coming-soon__actions">
					<?php if ('' !== $cta_label && '' !== $cta_url) : ?>
						<a class="txla-button txla-coming-soon__cta" href="<?php echo esc_url($cta_url); ?>" data-txla-coming-soon-cta>
							<?php echo esc_html($cta_label); ?>
						</a>
					<?php endif; ?>
					<button type="button" class="txla-button-secondary txla-coming-soon__dismiss" data-txla-coming-soon-dismiss>
						<?php echo esc_html($dismiss_label); ?>
					</button>
				</div>
				<p class="txla-coming-soon__foot"><?php esc_html_e('We\'ll only show this once — feel free to keep browsing.', 'tx-law-advisor'); ?></p>
			</div>
		</div>
		<?php
	}

	/**
	 * wp_footer callback — renders the floating disclaimer bar UNLESS the active
	 * theme has signaled that it will render the disclaimer inline inside its own
	 * footer markup (via the TXLA_THEME_RENDERS_DISCLAIMER constant or the
	 * `txla_theme_renders_disclaimer` filter).
	 */
	public function render_disclaimer_bar(): void {
		if (is_admin()) {
			return;
		}
		if (! TXLA_Utils::disclaimer_bar_enabled()) {
			return;
		}
		$theme_owns = (defined('TXLA_THEME_RENDERS_DISCLAIMER') && TXLA_THEME_RENDERS_DISCLAIMER)
			|| apply_filters('txla_theme_renders_disclaimer', false);
		if ($theme_owns) {
			return;
		}

		echo $this->disclaimer_markup('floating'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Public renderer the active theme can call inside its own footer, so the
	 * Texas Bar advertising disclaimer becomes part of the footer chrome rather
	 * than a separate floating strip below it. Echoes the markup.
	 */
	public function render_disclaimer_inline(): void {
		if (is_admin()) {
			return;
		}
		if (! TXLA_Utils::disclaimer_bar_enabled()) {
			return;
		}
		echo $this->disclaimer_markup('inline'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Build the disclaimer markup. `$variant` controls the wrapper class
	 * (`floating` for the wp_footer-rendered strip; `inline` for theme footers).
	 */
	protected function disclaimer_markup(string $variant): string {
		$settings = TXLA_Utils::get_settings();
		$short    = (string) $settings['disclaimer_short_text'];
		$full     = (string) $settings['disclaimer_full_text'];
		$resp     = (string) $settings['disclaimer_responsible_attorney'];
		$addr     = (string) $settings['disclaimer_office_address'];

		if ('' === trim($short) && '' === trim($full)) {
			return '';
		}

		$wrapper_class = 'inline' === $variant
			? 'txla-disclaimer-bar txla-disclaimer-bar--inline'
			: 'txla-disclaimer-bar txla-disclaimer-bar--floating';

		ob_start();
		echo '<aside class="' . esc_attr($wrapper_class) . '" role="region" aria-label="' . esc_attr__('Legal advertising disclaimer', 'tx-law-advisor') . '">';
		echo '<div class="txla-disclaimer-bar__inner">';
		if ('' !== trim($short)) {
			echo '<p class="txla-disclaimer-bar__short">' . wp_kses_post($short) . '</p>';
		}
		if ('' !== trim($full) || $resp || $addr) {
			echo '<details class="txla-disclaimer-bar__details">';
			echo '<summary>' . esc_html__('Read full disclaimer', 'tx-law-advisor') . '</summary>';
			echo '<div class="txla-disclaimer-bar__full">';
			if ('' !== trim($full)) {
				echo wp_kses_post(wpautop($full));
			}
			if ($resp) {
				echo '<p><strong>' . esc_html__('Responsible attorney:', 'tx-law-advisor') . '</strong> ' . esc_html($resp) . '</p>';
			}
			if ($addr) {
				echo '<p><strong>' . esc_html__('Principal office:', 'tx-law-advisor') . '</strong> ' . esc_html($addr) . '</p>';
			}
			echo '</div>';
			echo '</details>';
		}
		echo '</div>';
		echo '</aside>';
		return (string) ob_get_clean();
	}

	protected function settings_row(string $label, string $name, $value, string $type = 'text'): void {
		$allowed = array('text', 'password', 'number', 'url', 'email');
		$type    = in_array($type, $allowed, true) ? $type : 'text';

		echo '<tr><th scope="row"><label for="' . esc_attr($name) . '">' . esc_html($label) . '</label></th><td><input class="regular-text" type="' . esc_attr($type) . '" name="' . esc_attr($name) . '" id="' . esc_attr($name) . '" value="' . esc_attr((string) $value) . '" autocomplete="off" /></td></tr>';
	}

	protected function settings_page_select(string $label, string $name, int $value, string $description = ''): void {
		$pages = get_pages(array('sort_column' => 'post_title', 'post_status' => 'publish'));

		echo '<tr><th scope="row"><label for="' . esc_attr($name) . '">' . esc_html($label) . '</label></th><td>';
		echo '<select name="' . esc_attr($name) . '" id="' . esc_attr($name) . '" class="regular-text">';
		echo '<option value="0">' . esc_html__('— Use default —', 'tx-law-advisor') . '</option>';
		foreach ($pages as $page) {
			echo '<option value="' . esc_attr((string) $page->ID) . '" ' . selected($value, $page->ID, false) . '>' . esc_html($page->post_title) . '</option>';
		}
		echo '</select>';

		if ($value) {
			$permalink = (string) get_permalink($value);
			if ($permalink) {
				echo '<p class="description" style="margin-top:6px;">';
				echo esc_html__('Live URL:', 'tx-law-advisor') . ' ';
				echo '<a href="' . esc_url($permalink) . '" target="_blank" rel="noopener"><code>' . esc_html($permalink) . '</code></a>';
				echo '</p>';
			}
		}

		if ($description) {
			echo '<p class="description" style="margin-top:6px;color:#5d6c84;">' . esc_html($description) . '</p>';
		}
		echo '</td></tr>';
	}

	protected function settings_textarea_row(string $label, string $name, string $value, int $rows = 5): void {
		echo '<tr><th scope="row"><label for="' . esc_attr($name) . '">' . esc_html($label) . '</label></th><td><textarea class="large-text" rows="' . esc_attr((string) $rows) . '" name="' . esc_attr($name) . '" id="' . esc_attr($name) . '">' . esc_textarea($value) . '</textarea></td></tr>';
	}

	/**
	 * Stripe tab: connection diagnostics, webhook URL, test actions.
	 */
	protected function render_stripe_diagnostic_panel(): void {
		$user_id = get_current_user_id();
		$diag     = get_transient('txla_stripe_diagnostic_' . $user_id);
		if (is_array($diag)) {
			delete_transient('txla_stripe_diagnostic_' . $user_id);
		}

		$webhook_test = get_transient('txla_webhook_test_' . $user_id);
		if (is_array($webhook_test)) {
			delete_transient('txla_webhook_test_' . $user_id);
		}

		$endpoint = esc_url_raw(rest_url('txla/v1/webhook'));

		echo '<div class="txla-stripe-diagnostics" style="margin:20px 0 8px;padding:16px 18px;background:#f6f7f7;border:1px solid #dcdcde;border-radius:6px;max-width:920px;">';
		echo '<h3 style="margin:0 0 12px;font-size:15px;">' . esc_html__('Connection diagnostics', 'tx-law-advisor') . '</h3>';

		if (is_array($webhook_test)) {
			$ok = ! empty($webhook_test['ok']);
			echo '<div class="notice notice-' . ($ok ? 'success' : 'error') . ' inline" style="margin:0 0 14px;padding:8px 12px;"><p style="margin:0;">' . esc_html((string) ($webhook_test['message'] ?? '')) . '</p></div>';
		}

		if (is_array($diag) && ! empty($diag)) {
			echo '<table class="widefat striped" style="margin:0 0 14px;"><thead><tr><th>' . esc_html__('Check', 'tx-law-advisor') . '</th><th>' . esc_html__('Status', 'tx-law-advisor') . '</th><th>' . esc_html__('Detail', 'tx-law-advisor') . '</th></tr></thead><tbody>';
			foreach ($diag as $row) {
				if (! is_array($row) || empty($row['label'])) {
					continue;
				}
				$st = (string) ($row['status'] ?? 'info');
				$pill = 'ok' === $st ? 'is-success' : ('fail' === $st ? 'is-danger' : ('warn' === $st ? 'is-warning' : 'is-muted'));
				echo '<tr><td><strong>' . esc_html((string) $row['label']) . '</strong></td>';
				echo '<td><span class="txla-pill ' . esc_attr($pill) . '">' . esc_html(strtoupper($st)) . '</span></td>';
				echo '<td>' . esc_html((string) ($row['detail'] ?? '')) . '</td></tr>';
			}
			echo '</tbody></table>';
		}

		echo '<p style="margin:0 0 10px;"><strong>' . esc_html__('Webhook endpoint URL', 'tx-law-advisor') . '</strong><br />';
		echo '<code style="user-select:all;word-break:break-all;">' . esc_html($endpoint) . '</code></p>';

		$test_stripe = wp_nonce_url(admin_url('admin-post.php?action=txla_test_stripe'), 'txla_test_stripe');
		$test_hook   = wp_nonce_url(admin_url('admin-post.php?action=txla_test_webhook'), 'txla_test_webhook');

		echo '<p class="description" style="margin:0 0 12px;">' . esc_html__('Run a read-only Stripe API check (Balance.retrieve) and review key format hints.', 'tx-law-advisor') . '</p>';
		echo '<p style="margin:0 0 10px;display:flex;flex-wrap:wrap;gap:8px;align-items:center;">';
		echo '<a class="button button-secondary" href="' . esc_url($test_stripe) . '">' . esc_html__('Test Stripe connection', 'tx-law-advisor') . '</a>';
		echo '<a class="button button-secondary" href="' . esc_url($test_hook) . '">' . esc_html__('Test webhook connection', 'tx-law-advisor') . '</a>';
		echo '</p>';
		echo '<p class="description" style="margin:0;">' . esc_html__('The webhook test sends a signed synthetic event through the same code path as Stripe. It logs a harmless customer.created row so you can confirm delivery in Payments → Webhook log.', 'tx-law-advisor') . '</p>';
		echo '</div>';
	}

	protected function render_page_header(string $title, string $description = '', string $actions_html = ''): void {
		echo '<div class="txla-page-header">';
		echo '<div class="txla-page-header__intro">';
		echo '<p class="txla-page-header__eyebrow">TX Law Advisor</p>';
		echo '<h1>' . esc_html($title) . '</h1>';
		if ($description) {
			echo '<p>' . esc_html($description) . '</p>';
		}
		echo '</div>';
		if ($actions_html) {
			echo '<div class="txla-page-header__actions">' . $actions_html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		echo '</div>';
	}

	protected function render_stat_card(string $label, string $value, string $sub = '', string $variant = ''): void {
		$class = 'txla-admin-card' . ($variant ? ' ' . $variant : '');
		echo '<div class="' . esc_attr($class) . '">';
		echo '<h2>' . esc_html($label) . '</h2>';
		echo '<span class="txla-stat">' . esc_html($value) . '</span>';
		if ($sub) {
			echo '<span class="txla-stat-sub">' . esc_html($sub) . '</span>';
		}
		echo '</div>';
	}

	protected function status_pill(string $status, string $label = ''): string {
		$status = strtolower(trim($status));
		$label  = $label ?: ucwords(str_replace(array('_', '-'), ' ', $status));

		$success_states = array('approved', 'active', 'paid', 'succeeded', 'completed', 'received', 'subscription', 'invoice.payment_succeeded', 'customer.subscription.updated');
		$warning_states = array('pending', 'pending_verification', 'pending_checkout', 'past_due');
		$danger_states  = array('rejected', 'failed', 'invoice.payment_failed', 'customer.subscription.deleted');
		$primary_states = array('featured', 'ad', 'checkout.session.completed');

		$variant = 'is-muted';
		if (in_array($status, $success_states, true)) {
			$variant = 'is-success';
		} elseif (in_array($status, $warning_states, true)) {
			$variant = 'is-warning';
		} elseif (in_array($status, $danger_states, true)) {
			$variant = 'is-danger';
		} elseif (in_array($status, $primary_states, true)) {
			$variant = 'is-primary';
		}

		return '<span class="txla-pill ' . esc_attr($variant) . '">' . esc_html($label) . '</span>';
	}

	protected function render_import_notice(array $notice): void {
		$is_error = ! empty($notice['error']) || (isset($notice['valid']) && false === $notice['valid']);
		$class    = $is_error ? 'notice-error' : 'notice-success';

		echo '<div class="notice ' . esc_attr($class) . '">';
		if ($is_error) {
			echo '<p><strong>' . esc_html__('Import failed', 'tx-law-advisor') . '</strong></p>';
			if (! empty($notice['error'])) {
				echo '<p>' . esc_html((string) $notice['error']) . '</p>';
			}
			if (! empty($notice['validation']['missing'])) {
				echo '<p>' . esc_html__('Missing headers:', 'tx-law-advisor') . ' <code>' . esc_html(implode(', ', (array) $notice['validation']['missing'])) . '</code></p>';
			}
			if (! empty($notice['validation']['outscraper']['missing']) || ! empty($notice['validation']['outscraper']['extra'])) {
				if (! empty($notice['validation']['outscraper']['missing'])) {
					echo '<p>' . esc_html__('Outscraper schema — missing:', 'tx-law-advisor') . ' <code>' . esc_html(implode(', ', (array) $notice['validation']['outscraper']['missing'])) . '</code></p>';
				}
				if (! empty($notice['validation']['outscraper']['extra'])) {
					echo '<p>' . esc_html__('Outscraper schema — unexpected:', 'tx-law-advisor') . ' <code>' . esc_html(implode(', ', (array) $notice['validation']['outscraper']['extra'])) . '</code></p>';
				}
			}
			if (! empty($notice['validation']['tbls']['missing'])) {
				echo '<p>' . esc_html__('TBLS schema — missing:', 'tx-law-advisor') . ' <code>' . esc_html(implode(', ', (array) $notice['validation']['tbls']['missing'])) . '</code></p>';
			}
		} else {
			echo '<p><strong>' . esc_html__('Import complete', 'tx-law-advisor') . '</strong></p>';
			$keys = array(
				'created'        => __('Created', 'tx-law-advisor'),
				'updated'        => __('Updated', 'tx-law-advisor'),
				'skipped'        => __('Skipped (non-Texas)', 'tx-law-advisor'),
				'errors'         => __('Errors', 'tx-law-advisor'),
				'media_queued'   => __('Media jobs queued', 'tx-law-advisor'),
				'processed_rows' => __('Rows processed', 'tx-law-advisor'),
				'total_rows'     => __('Rows scanned', 'tx-law-advisor'),
				'create_rows'    => __('Would create', 'tx-law-advisor'),
				'update_rows'    => __('Would update', 'tx-law-advisor'),
				'invalid_rows'   => __('Invalid rows', 'tx-law-advisor'),
				'skipped_non_tx' => __('Non-Texas rows', 'tx-law-advisor'),
			);

			echo '<ul style="margin:8px 0 0;padding-left:18px;">';
			foreach ($keys as $key => $label) {
				if (isset($notice[$key])) {
					echo '<li><strong>' . esc_html((string) $notice[$key]) . '</strong> ' . esc_html($label) . '</li>';
				}
			}
			echo '</ul>';

			if (! empty($notice['error_csv'])) {
				echo '<p><a class="button" href="' . esc_url((string) $notice['error_csv']) . '">' . esc_html__('Download error CSV', 'tx-law-advisor') . '</a></p>';
			}
		}
		echo '</div>';
	}

	protected function pending_claims(): array {
		return get_posts(
			array(
				'post_type'      => 'txla_attorney',
				'post_status'    => 'publish',
				'posts_per_page' => 50,
				'fields'         => 'ids',
				'meta_query'     => array(
					array(
						'key'   => 'claim_status',
						'value' => 'pending_verification',
					),
				),
			)
		);
	}

	protected function featured_pending_ids(): array {
		return get_posts(
			array(
				'post_type'      => 'txla_attorney',
				'post_status'    => 'publish',
				'posts_per_page' => 50,
				'fields'         => 'ids',
				'meta_query'     => array(
					array(
						'key'   => 'featured_purchase_status',
						'value' => 'pending',
					),
				),
			)
		);
	}

	protected function get_import_logs(int $limit = 10): array {
		global $wpdb;

		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM " . TXLA_Utils::table('import_logs') . " ORDER BY id DESC LIMIT %d",
				$limit
			),
			ARRAY_A
		);
	}

	protected function claim_action_url(int $post_id, string $decision): string {
		return wp_nonce_url(
			add_query_arg(
				array(
					'action'         => 'txla_claim_action',
					'post_id'        => $post_id,
					'claim_decision' => $decision,
				),
				admin_url('admin-post.php')
			),
			'txla_claim_action'
		);
	}

	protected function purchase_action_url(string $type, int $post_id, string $decision): string {
		return wp_nonce_url(
			add_query_arg(
				array(
					'action'        => 'txla_purchase_action',
					'purchase_type' => $type,
					'post_id'       => $post_id,
					'decision'      => $decision,
				),
				admin_url('admin-post.php')
			),
			'txla_purchase_action'
		);
	}

	protected function append_claim_note(int $post_id, string $message): void {
		$log   = get_post_meta($post_id, 'claim_audit_log', true);
		$log   = is_array($log) ? $log : array();
		$log[] = array(
			'timestamp' => current_time('mysql'),
			'message'   => $message,
		);
		update_post_meta($post_id, 'claim_audit_log', $log);
	}

	/**
	 * Claim notification emails — isolated so misconfigured SMTP cannot block redirects.
	 */
	protected function maybe_send_claim_email(string $to, string $subject, string $body): void {
		$to = trim($to);
		if (! $to || ! is_email($to) || '' === trim(wp_strip_all_tags($subject))) {
			return;
		}

		if (apply_filters('txla_skip_claim_notification_email', false, $to, $subject)) {
			return;
		}

		wp_mail($to, $subject, wp_kses_post($body));
	}

	protected function featured_attorney_cards(int $limit = 6, string $practice_slug = ''): array {
		// Backwards compat shim: legacy callers want only purchased Featured cards.
		// The directory shortcode now uses spotlight_attorney_cards() instead.
		$args = array(
			'post_type'      => 'txla_attorney',
			'post_status'    => 'publish',
			'posts_per_page' => $limit,
			'fields'         => 'ids',
			'meta_query'     => array(
				array(
					'key'     => 'featured_purchase_status',
					'value'   => array('approved', 'active'),
					'compare' => 'IN',
				),
			),
		);

		if ($practice_slug) {
			$args['tax_query'] = array(
				array(
					'taxonomy' => 'txla_practice_area',
					'field'    => 'slug',
					'terms'    => array($practice_slug),
				),
			);
		}

		$ids = get_posts($args);
		$ids = array_values(array_filter($ids, array('TXLA_Utils', 'is_featured_active')));

		return array_map(array('TXLA_Utils', 'attorney_card_data'), $ids);
	}

	/**
	 * Spotlight rail: union of admin-approved Featured purchases AND Pro-tier
	 * subscribers (whose tier auto-qualifies them for permanent featured placement).
	 * Pro tier is always sorted ahead of Featured.
	 */
	protected function spotlight_attorney_cards(int $limit = 6, string $practice_slug = ''): array {
		$args_featured = array(
			'post_type'      => 'txla_attorney',
			'post_status'    => 'publish',
			'posts_per_page' => 60,
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'meta_query'     => array(
				array(
					'key'     => 'featured_purchase_status',
					'value'   => array('approved', 'active'),
					'compare' => 'IN',
				),
			),
		);

		$args_pro = array(
			'post_type'      => 'txla_attorney',
			'post_status'    => 'publish',
			'posts_per_page' => 60,
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'meta_query'     => array(
				'relation' => 'AND',
				array(
					'key'   => 'subscription_status',
					'value' => 'active',
				),
				array(
					'key'   => 'subscription_tier',
					'value' => 'pro',
				),
			),
		);

		if ($practice_slug) {
			$tax_query = array(
				array(
					'taxonomy' => 'txla_practice_area',
					'field'    => 'slug',
					'terms'    => array($practice_slug),
				),
			);
			$args_featured['tax_query'] = $tax_query;
			$args_pro['tax_query']      = $tax_query;
		}

		$pro_ids      = get_posts($args_pro);
		$featured_ids = get_posts($args_featured);
		$featured_ids = array_values(array_filter($featured_ids, array('TXLA_Utils', 'is_featured_active')));

		$ordered = array_values(array_unique(array_merge($pro_ids, $featured_ids)));
		$ordered = array_slice($ordered, 0, max(1, $limit));

		if (! empty($ordered)) {
			update_post_caches($ordered, 'txla_attorney', true, true); // phpcs:ignore WordPressVIPMinimum.Functions.RestrictedFunctions.cache_update_post_caches
		}

		return array_map(array('TXLA_Utils', 'attorney_card_data'), $ordered);
	}

	/**
	 * Spotlight rail card — richer than a list card; includes badges, tagline, dual CTA.
	 */
	public function render_spotlight_card_markup(array $card): string {
		$rating  = (float) ($card['rating']['sort_rating'] ?? 0);
		$reviews = (int) ($card['rating']['sort_reviews'] ?? 0);
		$city    = trim((string) ($card['city'] ?? '') . ', ' . (string) ($card['state'] ?? ''), ', ');
		$tagline = (string) ($card['tagline'] ?? '');
		$phone   = (string) ($card['phone'] ?? '');

		ob_start();
		?>
		<article class="txla-spotlight-card<?php echo ! empty($card['is_pro']) ? ' is-pro' : ''; ?>">
			<div class="txla-spotlight-card__badges">
				<?php if (! empty($card['is_pro'])) : ?>
					<span class="txla-badge txla-badge--pro"><?php esc_html_e('Pro Spotlight', 'tx-law-advisor'); ?></span>
				<?php elseif (! empty($card['featured'])) : ?>
					<span class="txla-badge"><?php esc_html_e('Featured', 'tx-law-advisor'); ?></span>
				<?php endif; ?>
				<?php if (! empty($card['is_verified'])) : ?>
					<span class="txla-badge txla-badge--verified"><?php esc_html_e('Verified', 'tx-law-advisor'); ?></span>
				<?php endif; ?>
				<?php if (! empty($card['is_board_certified'])) : ?>
					<span class="txla-badge txla-badge--board" title="<?php esc_attr_e('Texas Board of Legal Specialization', 'tx-law-advisor'); ?>"><?php esc_html_e('Board Certified', 'tx-law-advisor'); ?></span>
				<?php endif; ?>
			</div>
			<div class="txla-spotlight-card__head">
				<?php
				$list_photo = ! empty($card['listing_photo_url']) ? (string) $card['listing_photo_url'] : (string) ($card['logo_url'] ?? '');
				?>
				<?php if ($list_photo) : ?>
					<img class="txla-spotlight-card__logo" src="<?php echo esc_url($list_photo); ?>" alt="" loading="lazy" />
				<?php else : ?>
					<div class="txla-spotlight-card__logo" aria-hidden="true"></div>
				<?php endif; ?>
				<div class="txla-spotlight-card__heading">
					<h4><a href="<?php echo esc_url($card['permalink']); ?>"><?php echo esc_html($card['name']); ?></a></h4>
					<?php if ($city) : ?>
						<p class="txla-muted"><?php echo esc_html($city); ?></p>
					<?php endif; ?>
				</div>
			</div>
			<?php if ($tagline) : ?>
				<p class="txla-spotlight-card__tagline"><?php echo esc_html($tagline); ?></p>
			<?php endif; ?>
			<div class="txla-spotlight-card__rating">
				<?php echo $this->render_stars($rating); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span class="txla-rating-meta">
					<?php
					echo esc_html(number_format($rating, 1));
					echo ' · ';
					/* translators: %d: review count */
					echo esc_html(sprintf(_n('%d review', '%d reviews', $reviews, 'tx-law-advisor'), $reviews));
					?>
				</span>
			</div>
			<?php if (! empty($card['practice_areas'])) : ?>
				<p class="txla-spotlight-card__practice"><?php echo esc_html(implode(' · ', array_slice((array) $card['practice_areas'], 0, 3))); ?></p>
			<?php endif; ?>
			<div class="txla-spotlight-card__actions">
				<a class="txla-button" href="<?php echo esc_url($card['permalink']); ?>"><?php esc_html_e('View Profile', 'tx-law-advisor'); ?></a>
				<?php if ($phone) : ?>
					<a class="txla-button-secondary" href="tel:<?php echo esc_attr((string) preg_replace('/\D+/', '', $phone)); ?>"><?php esc_html_e('Call', 'tx-law-advisor'); ?></a>
				<?php endif; ?>
			</div>
		</article>
		<?php
		return (string) ob_get_clean();
	}

	public function render_attorney_card_markup(array $card): string {
		$city    = trim((string) ($card['city'] ?? '') . ', ' . (string) ($card['state'] ?? ''), ', ');
		$flags   = is_array($card['flags'] ?? null) ? $card['flags'] : array();
		$practice = is_array($card['practice_areas'] ?? null) ? array_values(array_filter($card['practice_areas'])) : array();

		$flag_chips = array();
		if (! empty($flags['free_consultation'])) {
			$flag_chips[] = __('Free Consultation', 'tx-law-advisor');
		}
		if (! empty($flags['spanish'])) {
			$flag_chips[] = __('Habla Español', 'tx-law-advisor');
		}
		if (! empty($flags['online_booking'])) {
			$flag_chips[] = __('Online Booking', 'tx-law-advisor');
		}

		ob_start();
		?>
		<article class="txla-card<?php echo ! empty($card['is_pro']) ? ' is-pro' : ''; ?>">
			<div class="txla-card__badges">
				<?php if (! empty($card['is_pro'])) : ?>
					<span class="txla-badge txla-badge--pro"><?php esc_html_e('Pro', 'tx-law-advisor'); ?></span>
				<?php elseif (! empty($card['featured'])) : ?>
					<span class="txla-badge"><?php esc_html_e('Featured', 'tx-law-advisor'); ?></span>
				<?php endif; ?>
				<?php if (! empty($card['is_verified'])) : ?>
					<span class="txla-badge txla-badge--verified"><?php esc_html_e('Verified', 'tx-law-advisor'); ?></span>
				<?php endif; ?>
				<?php if (! empty($card['is_board_certified'])) : ?>
					<span class="txla-badge txla-badge--board" title="<?php esc_attr_e('Texas Board of Legal Specialization', 'tx-law-advisor'); ?>"><?php esc_html_e('Board Certified', 'tx-law-advisor'); ?></span>
				<?php endif; ?>
			</div>
			<div class="txla-card-head">
				<?php
				$list_photo = ! empty($card['listing_photo_url']) ? (string) $card['listing_photo_url'] : (string) ($card['logo_url'] ?? '');
				?>
				<?php if ($list_photo) : ?>
					<img class="txla-card-logo" src="<?php echo esc_url($list_photo); ?>" alt="" loading="lazy" />
				<?php else : ?>
					<div class="txla-card-logo" aria-hidden="true"></div>
				<?php endif; ?>
				<div>
					<h4><a href="<?php echo esc_url($card['permalink']); ?>"><?php echo esc_html($card['name']); ?></a></h4>
					<?php if ($city) : ?>
						<p><?php echo esc_html($city); ?></p>
					<?php endif; ?>
				</div>
			</div>
			<?php if (! empty($practice)) : ?>
				<ul class="txla-card__practice">
					<?php foreach (array_slice($practice, 0, 4) as $area) : ?>
						<li class="txla-card__practice-chip"><?php echo esc_html((string) $area); ?></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<?php if (! empty($flag_chips)) : ?>
				<ul class="txla-card__flags">
					<?php foreach (array_slice($flag_chips, 0, 3) as $chip) : ?>
						<li class="txla-card__flag-chip"><?php echo esc_html($chip); ?></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<?php if (! empty($card['phone'])) : ?>
				<p><a href="tel:<?php echo esc_attr((string) preg_replace('/\D+/', '', (string) $card['phone'])); ?>"><?php echo esc_html($card['phone']); ?></a></p>
			<?php endif; ?>
			<a class="txla-button" href="<?php echo esc_url($card['permalink']); ?>"><?php esc_html_e('View Profile', 'tx-law-advisor'); ?></a>
		</article>
		<?php
		return (string) ob_get_clean();
	}

	protected function render_stars(float $rating): string {
		$rating = max(0.0, min(5.0, $rating));
		$full   = (int) floor($rating);
		$frac   = $rating - $full;
		$half   = ($frac >= 0.25 && $frac < 0.75) ? 1 : 0;
		$extra  = $frac >= 0.75 ? 1 : 0;
		$total  = $full + $extra;
		$empty  = 5 - $total - $half;

		$markup = '<span class="txla-stars" aria-label="' . esc_attr(sprintf('%s out of 5 stars', number_format($rating, 1))) . '">';
		$markup .= str_repeat('★', $total);
		if ($half) {
			$markup .= '☆';
		}
		$markup .= str_repeat('☆', max(0, $empty));
		$markup .= '</span>';

		return $markup;
	}

	protected function redirect_with_notice(string $page, array $notice): void {
		set_transient('txla_import_notice_' . get_current_user_id(), $notice, 5 * MINUTE_IN_SECONDS);
		wp_safe_redirect(menu_page_url($page, false));
		exit;
	}
}
