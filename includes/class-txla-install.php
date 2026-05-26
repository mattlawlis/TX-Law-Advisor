<?php

if (! defined('ABSPATH')) {
	exit;
}

class TXLA_Install {
	public static function activate(): void {
		self::register_roles();
		self::create_tables();
		self::seed_settings();
		self::seed_terms();
		self::seed_legal_topics();
		self::seed_blog_categories();
		self::seed_forum_categories();
		self::register_post_types_for_flush();
		self::ensure_practice_area_index_page();
		self::ensure_directory_page();
		self::ensure_qa_pages();
		self::ensure_messages_page();
		self::ensure_forum_page();
		self::ensure_reset_password_page();
		self::ensure_benefits_page();
		self::schedule_cron();
		flush_rewrite_rules();
	}

	public static function deactivate(): void {
		wp_clear_scheduled_hook('txla_prune_webhook_logs');
		wp_clear_scheduled_hook('txla_prune_profile_events');
		wp_clear_scheduled_hook('txla_forum_cleanup_orphans');
		flush_rewrite_rules();
	}

	public static function schedule_cron(): void {
		if (! wp_next_scheduled('txla_prune_webhook_logs')) {
			wp_schedule_event(time() + HOUR_IN_SECONDS, 'daily', 'txla_prune_webhook_logs');
		}
		if (! wp_next_scheduled('txla_prune_profile_events')) {
			wp_schedule_event(time() + (2 * HOUR_IN_SECONDS), 'daily', 'txla_prune_profile_events');
		}
		if (! wp_next_scheduled('txla_forum_cleanup_orphans')) {
			wp_schedule_event(time() + (3 * HOUR_IN_SECONDS), 'daily', 'txla_forum_cleanup_orphans');
		}
	}

	/**
	 * Lightweight version-aware migrator. Runs missed seed/upgrade steps for installs
	 * that updated the plugin code without re-activating.
	 */
	public static function maybe_run_migrations(): void {
		$installed = (string) get_option('txla_installed_version', '');

		if ($installed === TXLA_VERSION) {
			return;
		}

		// Re-running these is idempotent and cheap.
		self::register_roles();
		self::create_tables();
		self::seed_terms();
		self::seed_legal_topics();
		self::seed_blog_categories();
		self::seed_forum_categories();
		self::ensure_practice_area_index_page();
		self::ensure_directory_page();
		self::ensure_qa_pages();
		self::ensure_messages_page();
		self::ensure_forum_page();
		self::ensure_reset_password_page();
		self::ensure_benefits_page();
		self::schedule_cron();

		update_option('txla_installed_version', TXLA_VERSION);

		TXLA_Utils::clear_directory_cache();
	}

	public static function register_roles(): void {
		$caps = array(
			'read'                    => true,
			'upload_files'            => true,
			'txla_claim_profile'      => true,
			'txla_submit_review'      => true,
			'txla_purchase_upgrades'  => true,
			'txla_edit_claimed_profile' => true,
			'txla_post_forum'         => true,
		);

		add_role('txla_attorney_owner', __('Attorney Owner', 'tx-law-advisor'), $caps);

		// Ensure the cap is on the role even when the role already existed from a
		// previous activation (add_role is a no-op for existing roles).
		$attorney_role = get_role('txla_attorney_owner');
		if ($attorney_role) {
			$attorney_role->add_cap('txla_post_forum');
		}

		// Public/consumer-facing role for non-attorney signups.
		add_role('txla_member', __('TX Law Advisor Member', 'tx-law-advisor'), array(
			'read'                 => true,
			'txla_send_message'    => true,
			'txla_submit_review'   => true,
			'txla_ask_question'    => true,
		));

		$admin_caps = array(
			'txla_manage_directory',
			'txla_manage_claims',
			'txla_manage_imports',
			'txla_manage_payments',
			'txla_manage_ads',
			'txla_review_credentials',
			'txla_manage_settings',
			'txla_manage_inquiries',
		);

		$role = get_role('administrator');

		if ($role) {
			foreach ($admin_caps as $cap) {
				$role->add_cap($cap);
			}
		}
	}

	public static function register_post_types_for_flush(): void {
		register_post_type(
			'txla_attorney',
			array(
				'public'       => true,
				'label'        => 'Attorneys',
				'show_ui'      => false,
				'rewrite'      => array('slug' => 'dir/texas'),
				'supports'     => array('title', 'editor', 'thumbnail', 'author'),
				'has_archive'  => false,
				'show_in_rest' => true,
			)
		);

		register_post_type(
			'txla_ad',
			array(
				'public'       => false,
				'label'        => 'Ads',
				'show_ui'      => false,
				'supports'     => array('title', 'thumbnail'),
				'show_in_rest' => false,
			)
		);

		register_post_type(
			'txla_question',
			array(
				'public'       => true,
				'label'        => 'Legal Questions',
				'show_ui'      => false,
				'rewrite'      => array('slug' => 'legal-question'),
				'supports'     => array('title', 'editor', 'author', 'custom-fields'),
				'has_archive'  => false,
				'show_in_rest' => true,
			)
		);

		register_post_type(
			'txla_forum_thread',
			array(
				'public'       => false,
				'label'        => 'Forum Threads',
				'show_ui'      => false,
				'publicly_queryable' => true,
				'rewrite'      => array('slug' => 'legal-forum/thread', 'with_front' => false),
				'supports'     => array('title', 'editor', 'author'),
				'has_archive'  => false,
				'show_in_rest' => false,
			)
		);

		register_taxonomy(
			'txla_forum_category',
			array('txla_forum_thread'),
			array(
				'public'            => false,
				'hierarchical'      => false,
				'label'             => 'Forum Categories',
				'show_admin_column' => true,
				'show_ui'           => true,
				'rewrite'           => false,
				'show_in_rest'      => false,
			)
		);

		register_taxonomy(
			'txla_practice_area',
			array('txla_attorney'),
			array(
				'public'            => true,
				'hierarchical'      => true,
				'label'             => 'Practice Areas',
				'show_admin_column' => true,
				'rewrite'           => array('slug' => 'practice-area'),
				'show_in_rest'      => true,
			)
		);

		register_taxonomy(
			'txla_legal_topic',
			array('txla_question'),
			array(
				'public'            => true,
				'hierarchical'      => true,
				'label'             => 'Legal Topics',
				'show_admin_column' => true,
				'rewrite'           => array('slug' => 'legal-topic'),
				'show_in_rest'      => true,
			)
		);
	}

	public static function create_tables(): void {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset = $wpdb->get_charset_collate();

		dbDelta(
			"CREATE TABLE " . TXLA_Utils::table('orders') . " (
				id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
				user_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
				attorney_post_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
				order_type VARCHAR(50) NOT NULL,
				status VARCHAR(50) NOT NULL,
				amount_cents BIGINT NOT NULL DEFAULT 0,
				currency VARCHAR(8) NOT NULL DEFAULT 'USD',
				stripe_checkout_session_id VARCHAR(255) NOT NULL DEFAULT '',
				stripe_payment_intent_id VARCHAR(255) NOT NULL DEFAULT '',
				metadata LONGTEXT NULL,
				created_at DATETIME NOT NULL,
				updated_at DATETIME NOT NULL,
				PRIMARY KEY (id),
				KEY order_type (order_type),
				KEY status (status),
				KEY stripe_checkout_session_id (stripe_checkout_session_id(191)),
				KEY attorney_post_id (attorney_post_id)
			) $charset;"
		);

		dbDelta(
			"CREATE TABLE " . TXLA_Utils::table('import_logs') . " (
				id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
				created_at DATETIME NOT NULL,
				payload LONGTEXT NULL,
				PRIMARY KEY (id)
			) $charset;"
		);

		dbDelta(
			"CREATE TABLE " . TXLA_Utils::table('webhook_logs') . " (
				id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
				created_at DATETIME NOT NULL,
				event_id VARCHAR(255) NOT NULL DEFAULT '',
				event_type VARCHAR(255) NOT NULL DEFAULT '',
				payload LONGTEXT NULL,
				PRIMARY KEY (id),
				KEY event_id (event_id(191)),
				KEY event_type (event_type(191))
			) $charset;"
		);

		dbDelta(
			"CREATE TABLE " . TXLA_Utils::table('inquiries') . " (
				id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
				attorney_post_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
				claimant_user_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
				name VARCHAR(190) NOT NULL DEFAULT '',
				email VARCHAR(190) NOT NULL DEFAULT '',
				phone VARCHAR(64) NOT NULL DEFAULT '',
				location VARCHAR(190) NOT NULL DEFAULT '',
				case_type VARCHAR(190) NOT NULL DEFAULT '',
				urgency VARCHAR(40) NOT NULL DEFAULT '',
				message LONGTEXT NULL,
				status VARCHAR(40) NOT NULL DEFAULT 'new',
				source VARCHAR(40) NOT NULL DEFAULT 'profile',
				ip VARCHAR(64) NOT NULL DEFAULT '',
				user_agent VARCHAR(255) NOT NULL DEFAULT '',
				created_at DATETIME NOT NULL,
				updated_at DATETIME NOT NULL,
				PRIMARY KEY (id),
				KEY attorney_post_id (attorney_post_id),
				KEY status (status),
				KEY created_at (created_at)
			) $charset;"
		);

		dbDelta(
			"CREATE TABLE " . TXLA_Utils::table('profile_events') . " (
				id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
				post_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
				event_type VARCHAR(40) NOT NULL DEFAULT '',
				visitor_hash VARCHAR(64) NOT NULL DEFAULT '',
				dedupe_key VARCHAR(64) NOT NULL DEFAULT '',
				referrer VARCHAR(255) NOT NULL DEFAULT '',
				created_at DATETIME NOT NULL,
				PRIMARY KEY (id),
				UNIQUE KEY dedupe_key (dedupe_key),
				KEY post_id_event (post_id, event_type),
				KEY created_at (created_at)
			) $charset;"
		);

		dbDelta(
			"CREATE TABLE " . TXLA_Utils::table('review_reports') . " (
				id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
				comment_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
				post_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
				reporter_user_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
				reporter_name VARCHAR(190) NOT NULL DEFAULT '',
				reporter_email VARCHAR(190) NOT NULL DEFAULT '',
				reason VARCHAR(40) NOT NULL DEFAULT '',
				details LONGTEXT NULL,
				status VARCHAR(20) NOT NULL DEFAULT 'open',
				ip VARCHAR(64) NOT NULL DEFAULT '',
				user_agent VARCHAR(255) NOT NULL DEFAULT '',
				created_at DATETIME NOT NULL,
				reviewed_by_user_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
				reviewed_at DATETIME NULL,
				PRIMARY KEY (id),
				KEY comment_id (comment_id),
				KEY post_id (post_id),
				KEY status (status),
				KEY created_at (created_at)
			) $charset;"
		);

		dbDelta(
			"CREATE TABLE " . TXLA_Utils::table('messages') . " (
				id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
				thread_id VARCHAR(40) NOT NULL DEFAULT '',
				attorney_post_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
				sender_user_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
				recipient_user_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
				sender_role VARCHAR(20) NOT NULL DEFAULT 'member',
				subject VARCHAR(190) NOT NULL DEFAULT '',
				body LONGTEXT NULL,
				read_at DATETIME NULL,
				created_at DATETIME NOT NULL,
				ip VARCHAR(64) NOT NULL DEFAULT '',
				PRIMARY KEY (id),
				KEY thread_id (thread_id),
				KEY attorney_post_id (attorney_post_id),
				KEY sender_user_id (sender_user_id),
				KEY recipient_user_id (recipient_user_id),
				KEY created_at (created_at)
			) $charset;"
		);

		dbDelta(
			"CREATE TABLE " . TXLA_Utils::table('endorsements') . " (
				id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
				attorney_post_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
				endorser_user_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
				endorser_post_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
				relationship VARCHAR(80) NOT NULL DEFAULT '',
				message LONGTEXT NULL,
				status VARCHAR(20) NOT NULL DEFAULT 'approved',
				created_at DATETIME NOT NULL,
				PRIMARY KEY (id),
				UNIQUE KEY unique_endorsement (attorney_post_id, endorser_user_id),
				KEY attorney_post_id (attorney_post_id),
				KEY endorser_user_id (endorser_user_id)
			) $charset;"
		);

		dbDelta(
			"CREATE TABLE " . TXLA_Utils::table('favorites') . " (
				id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
				user_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
				attorney_post_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
				created_at DATETIME NOT NULL,
				PRIMARY KEY (id),
				UNIQUE KEY unique_favorite (user_id, attorney_post_id),
				KEY user_id (user_id),
				KEY attorney_post_id (attorney_post_id)
			) $charset;"
		);

		dbDelta(
			"CREATE TABLE " . TXLA_Utils::table('forum_attachments') . " (
				id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
				owner_type VARCHAR(16) NOT NULL DEFAULT 'orphan',
				owner_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
				user_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
				file_name VARCHAR(255) NOT NULL DEFAULT '',
				stored_path VARCHAR(512) NOT NULL DEFAULT '',
				mime_type VARCHAR(100) NOT NULL DEFAULT '',
				byte_size BIGINT UNSIGNED NOT NULL DEFAULT 0,
				created_at DATETIME NOT NULL,
				PRIMARY KEY (id),
				KEY owner (owner_type, owner_id),
				KEY user_id (user_id),
				KEY created_at (created_at)
			) $charset;"
		);
	}

	public static function seed_settings(): void {
		add_option(TXLA_Utils::option_key(), TXLA_Utils::get_settings());
	}

	/**
	 * Idempotently provision the public "Browse by Practice Area" index page so the
	 * link in the theme footer always resolves. Stores the page id in settings so
	 * `TXLA_Utils::practice_area_index_url()` can resolve it even if the slug is
	 * later edited.
	 */
	public static function ensure_practice_area_index_page(): void {
		$settings = get_option(TXLA_Utils::option_key(), array());
		$settings = is_array($settings) ? $settings : array();

		$existing_id = (int) ($settings['practice_area_index_page_id'] ?? 0);
		if ($existing_id) {
			$post = get_post($existing_id);
			if ($post instanceof WP_Post && 'page' === $post->post_type && 'trash' !== $post->post_status) {
				return;
			}
		}

		// Re-use a page that already lives at /practice-areas/ if the operator made one.
		$page = get_page_by_path('practice-areas');
		if (! ($page instanceof WP_Post)) {
			$page_id = wp_insert_post(array(
				'post_title'   => __('Browse by Practice Area', 'tx-law-advisor'),
				'post_name'    => 'practice-areas',
				'post_status'  => 'publish',
				'post_type'    => 'page',
				'post_content' => '<!-- wp:shortcode -->[txla_practice_area_index]<!-- /wp:shortcode -->',
				'comment_status' => 'closed',
				'ping_status'    => 'closed',
			));
			if (is_wp_error($page_id) || ! $page_id) {
				return;
			}
		} else {
			$page_id = (int) $page->ID;
		}

		$settings['practice_area_index_page_id'] = (int) $page_id;
		update_option(TXLA_Utils::option_key(), $settings);
	}

	public static function seed_terms(): void {
		$labels   = TXLA_Utils::practice_area_labels();
		$manifest = TXLA_Utils::practice_pin_manifest();

		foreach ($labels as $slug => $label) {
			$existing = get_term_by('slug', $slug, 'txla_practice_area');
			if ($existing instanceof WP_Term) {
				$term_id = (int) $existing->term_id;
			} else {
				$inserted = wp_insert_term($label, 'txla_practice_area', array('slug' => $slug));
				if (is_wp_error($inserted)) {
					continue;
				}
				$term_id = (int) $inserted['term_id'];
			}

			// Only set the icon if the operator hasn't already chosen a custom one.
			$current_icon = (string) get_term_meta($term_id, 'txla_icon_url', true);
			if ('' === $current_icon && isset($manifest[$slug])) {
				update_term_meta($term_id, 'txla_icon_url', TXLA_Utils::practice_pin_url($slug));
			}
		}
	}

	/**
	 * Seed the `txla_legal_topic` taxonomy with the parent → subtopic library
	 * defined in TXLA_Utils::legal_topic_seed(). Idempotent — re-running only
	 * inserts terms that don't yet exist.
	 */
	public static function seed_legal_topics(): void {
		if (! taxonomy_exists('txla_legal_topic')) {
			return;
		}
		foreach (TXLA_Utils::legal_topic_seed() as $slug => $topic) {
			$parent = get_term_by('slug', $slug, 'txla_legal_topic');
			if (! $parent instanceof WP_Term) {
				$inserted = wp_insert_term((string) $topic['name'], 'txla_legal_topic', array('slug' => $slug));
				if (is_wp_error($inserted)) {
					continue;
				}
				$parent_id = (int) $inserted['term_id'];
			} else {
				$parent_id = (int) $parent->term_id;
			}
			foreach ((array) ($topic['children'] ?? array()) as $child_slug => $child_label) {
				$child = get_term_by('slug', $child_slug, 'txla_legal_topic');
				if ($child instanceof WP_Term) {
					continue;
				}
				wp_insert_term((string) $child_label, 'txla_legal_topic', array(
					'slug'   => $child_slug,
					'parent' => $parent_id,
				));
			}
		}
	}

	/**
	 * Seed the WordPress core "category" taxonomy with the Legal Insights blog
	 * category set, only adding categories that don't already exist.
	 */
	public static function seed_blog_categories(): void {
		foreach (TXLA_Utils::blog_category_seed() as $slug => $name) {
			$existing = get_term_by('slug', $slug, 'category');
			if ($existing instanceof WP_Term) {
				continue;
			}
			wp_insert_term($name, 'category', array('slug' => $slug));
		}
	}

	/**
	 * Idempotently provision the public Q&A landing pages — `/legal-questions/`
	 * (index + topic browse) and `/ask-a-lawyer/` (the ask form).
	 */
	public static function ensure_qa_pages(): void {
		$settings = get_option(TXLA_Utils::option_key(), array());
		$settings = is_array($settings) ? $settings : array();

		$pages = array(
			'qa_index_page_id' => array('slug' => 'legal-questions', 'title' => 'Legal Topics & Q&A', 'shortcode' => 'txla_qa_index'),
			'qa_ask_page_id'   => array('slug' => 'ask-a-lawyer',    'title' => 'Ask a Texas Lawyer',  'shortcode' => 'txla_qa_ask'),
		);

		foreach ($pages as $key => $cfg) {
			$existing_id = (int) ($settings[$key] ?? 0);
			$post = $existing_id ? get_post($existing_id) : null;
			if ($post instanceof WP_Post && 'page' === $post->post_type && 'trash' !== $post->post_status) {
				continue;
			}

			$page = get_page_by_path($cfg['slug']);
			if (! ($page instanceof WP_Post)) {
				$page_id = wp_insert_post(array(
					'post_title'   => $cfg['title'],
					'post_name'    => $cfg['slug'],
					'post_status'  => 'publish',
					'post_type'    => 'page',
					'post_content' => '<!-- wp:shortcode -->[' . $cfg['shortcode'] . ']<!-- /wp:shortcode -->',
					'comment_status' => 'closed',
					'ping_status'    => 'closed',
				));
				if (is_wp_error($page_id) || ! $page_id) {
					continue;
				}
			} else {
				$page_id = (int) $page->ID;
			}
			$settings[$key] = (int) $page_id;
		}

		update_option(TXLA_Utils::option_key(), $settings);
	}

	/**
	 * Idempotently provision the public messaging inbox at `/messages/`.
	 */
	public static function ensure_messages_page(): void {
		$settings = get_option(TXLA_Utils::option_key(), array());
		$settings = is_array($settings) ? $settings : array();

		$existing_id = (int) ($settings['messages_page_id'] ?? 0);
		$post = $existing_id ? get_post($existing_id) : null;
		if ($post instanceof WP_Post && 'page' === $post->post_type && 'trash' !== $post->post_status) {
			return;
		}

		$page = get_page_by_path('messages');
		if (! ($page instanceof WP_Post)) {
			$page_id = wp_insert_post(array(
				'post_title'   => __('Messages', 'tx-law-advisor'),
				'post_name'    => 'messages',
				'post_status'  => 'publish',
				'post_type'    => 'page',
				'post_content' => '<!-- wp:shortcode -->[txla_messages]<!-- /wp:shortcode -->',
				'comment_status' => 'closed',
				'ping_status'    => 'closed',
			));
			if (is_wp_error($page_id) || ! $page_id) {
				return;
			}
		} else {
			$page_id = (int) $page->ID;
		}

		$settings['messages_page_id'] = (int) $page_id;
		update_option(TXLA_Utils::option_key(), $settings);
	}

	/**
	 * Idempotently provision the public reset-password page at
	 * `/reset-password/` so the WordPress lost-password / set-new-password
	 * flow never has to fall back to wp-login.php.
	 */
	public static function ensure_reset_password_page(): void {
		$settings = get_option(TXLA_Utils::option_key(), array());
		$settings = is_array($settings) ? $settings : array();

		$existing_id = (int) ($settings['reset_password_page_id'] ?? 0);
		$post = $existing_id ? get_post($existing_id) : null;
		if ($post instanceof WP_Post && 'page' === $post->post_type && 'trash' !== $post->post_status) {
			return;
		}

		$page = get_page_by_path('reset-password');
		if (! ($page instanceof WP_Post)) {
			$page_id = wp_insert_post(array(
				'post_title'     => __('Reset Password', 'tx-law-advisor'),
				'post_name'      => 'reset-password',
				'post_status'    => 'publish',
				'post_type'      => 'page',
				'post_content'   => '<!-- wp:shortcode -->[txla_reset_password]<!-- /wp:shortcode -->',
				'comment_status' => 'closed',
				'ping_status'    => 'closed',
			));
			if (is_wp_error($page_id) || ! $page_id) {
				return;
			}
		} else {
			$page_id = (int) $page->ID;
		}

		$settings['reset_password_page_id'] = (int) $page_id;
		update_option(TXLA_Utils::option_key(), $settings);
	}

	/**
	 * Idempotently provision the public "Texas Attorney Directory" landing
	 * page at /directory/. The page hosts the [txla_directory] shortcode,
	 * which renders the search bar → spotlight (featured + Pro attorneys
	 * first) → map → practice-area pills → paginated list of all attorneys.
	 *
	 * `txla_directory_url()` and the home page's "Browse Directory" button
	 * both resolve to whatever page lives at this slug, so creating it here
	 * is enough to wire the button up end-to-end.
	 */
	public static function ensure_directory_page(): void {
		$settings = get_option(TXLA_Utils::option_key(), array());
		$settings = is_array($settings) ? $settings : array();

		$existing_id = (int) ($settings['directory_page_id'] ?? 0);
		$post = $existing_id ? get_post($existing_id) : null;
		if ($post instanceof WP_Post && 'page' === $post->post_type && 'trash' !== $post->post_status) {
			return;
		}

		// Re-use a page that already lives at /directory/ if an operator made one.
		$page = get_page_by_path('directory');
		if (! ($page instanceof WP_Post)) {
			$page_id = wp_insert_post(array(
				'post_title'     => __('Texas Attorney Directory', 'tx-law-advisor'),
				'post_name'      => 'directory',
				'post_status'    => 'publish',
				'post_type'      => 'page',
				'post_content'   => '<!-- wp:shortcode -->[txla_directory]<!-- /wp:shortcode -->',
				'comment_status' => 'closed',
				'ping_status'    => 'closed',
			));
			if (is_wp_error($page_id) || ! $page_id) {
				return;
			}
		} else {
			$page_id = (int) $page->ID;
		}

		$settings['directory_page_id'] = (int) $page_id;
		update_option(TXLA_Utils::option_key(), $settings);
	}

	/**
	 * Seed the `txla_forum_category` taxonomy with the default board structure
	 * for the Legal Professionals Forum. Idempotent — only inserts terms that
	 * don't already exist, so admins can rename or delete defaults without us
	 * recreating them on the next migration.
	 */
	public static function seed_forum_categories(): void {
		if (! taxonomy_exists('txla_forum_category')) {
			return;
		}

		$seeded = (bool) get_option('txla_forum_categories_seeded', false);
		if ($seeded) {
			return;
		}

		$defaults = array(
			'general'         => __('General', 'tx-law-advisor'),
			'criminal'        => __('Criminal', 'tx-law-advisor'),
			'family'          => __('Family', 'tx-law-advisor'),
			'business'        => __('Business', 'tx-law-advisor'),
			'civil-litigation' => __('Civil Litigation', 'tx-law-advisor'),
			'ethics'          => __('Ethics & Professional Responsibility', 'tx-law-advisor'),
		);

		foreach ($defaults as $slug => $name) {
			$existing = get_term_by('slug', $slug, 'txla_forum_category');
			if ($existing instanceof WP_Term) {
				continue;
			}
			wp_insert_term($name, 'txla_forum_category', array('slug' => $slug));
		}

		update_option('txla_forum_categories_seeded', 1);
	}

	/**
	 * Idempotently provision the gated "Legal Professionals Forum" landing page
	 * at /legal-professionals-forum/. Hosts the [txla_forum] shortcode which
	 * renders the subscription gate, category grid, and recent-activity feed.
	 */
	public static function ensure_forum_page(): void {
		$settings = get_option(TXLA_Utils::option_key(), array());
		$settings = is_array($settings) ? $settings : array();

		$existing_id = (int) ($settings['forum_page_id'] ?? 0);
		$post = $existing_id ? get_post($existing_id) : null;
		if ($post instanceof WP_Post && 'page' === $post->post_type && 'trash' !== $post->post_status) {
			return;
		}

		$page = get_page_by_path('legal-professionals-forum');
		if (! ($page instanceof WP_Post)) {
			$page_id = wp_insert_post(array(
				'post_title'     => __('Legal Professionals Forum', 'tx-law-advisor'),
				'post_name'      => 'legal-professionals-forum',
				'post_status'    => 'publish',
				'post_type'      => 'page',
				'post_content'   => '<!-- wp:shortcode -->[txla_forum]<!-- /wp:shortcode -->',
				'comment_status' => 'closed',
				'ping_status'    => 'closed',
			));
			if (is_wp_error($page_id) || ! $page_id) {
				return;
			}
		} else {
			$page_id = (int) $page->ID;
		}

		$settings['forum_page_id'] = (int) $page_id;
		update_option(TXLA_Utils::option_key(), $settings);
	}

	/**
	 * Idempotently provision the public "Why subscribe?" landing page at
	 * /attorney-benefits/. Hosts the [txla_benefits] shortcode which renders
	 * the benefits grid + pricing CTAs. Operators can move the page anywhere
	 * later — the stored page id keeps the link helpers working.
	 */
	public static function ensure_benefits_page(): void {
		$settings = get_option(TXLA_Utils::option_key(), array());
		$settings = is_array($settings) ? $settings : array();

		$existing_id = (int) ($settings['benefits_page_id'] ?? 0);
		$post = $existing_id ? get_post($existing_id) : null;
		if ($post instanceof WP_Post && 'page' === $post->post_type && 'trash' !== $post->post_status) {
			return;
		}

		$page = get_page_by_path('attorney-benefits');
		if (! ($page instanceof WP_Post)) {
			$page_id = wp_insert_post(array(
				'post_title'     => __('Why Texas Attorneys Subscribe', 'tx-law-advisor'),
				'post_name'      => 'attorney-benefits',
				'post_status'    => 'publish',
				'post_type'      => 'page',
				'post_content'   => '<!-- wp:shortcode -->[txla_benefits]<!-- /wp:shortcode -->',
				'comment_status' => 'closed',
				'ping_status'    => 'closed',
			));
			if (is_wp_error($page_id) || ! $page_id) {
				return;
			}
		} else {
			$page_id = (int) $page->ID;
		}

		$settings['benefits_page_id'] = (int) $page_id;
		update_option(TXLA_Utils::option_key(), $settings);
	}
}
