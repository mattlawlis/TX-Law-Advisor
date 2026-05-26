<?php

if (! defined('ABSPATH')) {
	exit;
}

class TXLA_Utils {
	public static function option_key(): string {
		return 'txla_settings';
	}

	public static function get_settings(): array {
		$defaults = array(
			'stripe_publishable_key'          => '',
			'stripe_secret_key'               => '',
			'stripe_webhook_secret'           => '',

			// Legacy single-tier price kept for back-compat with v1 sites; new code reads
			// the per-tier table below. We mirror "standard / monthly" into this so old
			// admin UI keeps working until they re-save settings.
			'subscription_price_cents'        => 3000,
			'featured_price_cents'            => 100000,

			// Sprint 2: tiered subscriptions with optional annual billing.
			'tier_standard_monthly_cents'     => 3000,
			'tier_standard_annual_cents'      => 30000,   // ~17% off (10 months for 12)
			'tier_standard_label'             => 'Standard',
			'tier_standard_tagline'           => 'Verified profile, claim management, review responses, lead-ready contact card.',
			'tier_pro_monthly_cents'          => 9900,
			'tier_pro_annual_cents'           => 99000,   // ~17% off
			'tier_pro_label'                  => 'Pro Spotlight',
			'tier_pro_tagline'                => 'Everything in Standard plus permanent Featured placement, priority sort, board-certification badge, and lead routing.',
			'enable_annual_billing'           => 1,

			'tx_only_import'                  => 1,
			'allow_non_texas_rows'            => 0,
			'download_remote_media'           => 0,
			'rewrite_base'                    => 'dir/texas',
			'enable_registration'             => 1,
			'account_page_id'                 => 0,
			'login_page_id'                   => 0,
			'register_page_id'                => 0,
			'reset_password_page_id'          => 0,
			'claim_page_id'                   => 0,
			'practice_area_index_page_id'     => 0,
			'directory_page_id'               => 0,
			'delete_data_on_uninstall'        => 0,
			'webhook_log_retention_days'      => 90,
			'email_claim_pending_subject'     => 'Claim received',
			'email_claim_pending_body'        => 'Your claim has been submitted and is awaiting review.',
			'email_claim_approved_subject'    => 'Claim approved',
			'email_claim_approved_body'       => 'Your claim has been approved. You may now purchase a subscription.',
			'email_claim_rejected_subject'    => 'Claim rejected',
			'email_claim_rejected_body'       => 'Your claim has been rejected. Please contact support if needed.',
			'email_purchase_pending_subject'  => 'Purchase pending approval',
			'email_purchase_pending_body'     => 'Your payment succeeded and is awaiting admin approval.',
			'ad_inventory_json'               => wp_json_encode(
				array(
					array(
						'placement' => 'homepage-hero',
						'label'     => 'Homepage Hero Banner',
						'size'      => '1440x240',
						'price'     => 25000,
					),
					array(
						'placement' => 'practice-sidebar',
						'label'     => 'Practice Area Sidebar',
						'size'      => '300x600',
						'price'     => 15000,
					),
				)
			),

			// Sprint 1 polish — Texas Bar advertising disclaimer + ACR notice.
			'enable_disclaimer_bar'           => 1,
			'disclaimer_responsible_attorney' => '',
			'disclaimer_office_address'       => '',
			'disclaimer_short_text'           => 'This site is legal advertising. Past results don\'t guarantee future outcomes; choose an attorney based on more than ads.',
			'disclaimer_full_text'            => 'TX Law Advisor is a directory of Texas attorneys and is intended as advertising under the Texas Disciplinary Rules of Professional Conduct (Tex. Disciplinary R. Prof. Conduct 7.04). Information on this site is not legal advice and using this directory does not create an attorney-client relationship. No representation is made that the quality of legal services to be performed is greater than the quality of legal services performed by other lawyers. A "specialist" designation requires certification by the Texas Board of Legal Specialization unless otherwise noted.',

			// Sprint 4 — SEO surface area.
			'seo_directory_meta_title'        => '',  // empty -> falls back to site_name + tagline
			'seo_directory_meta_description'  => 'Browse verified Texas attorneys by practice area, location, and reputation. Every featured firm is admin-verified; every site review is moderated.',
			'seo_default_share_image_id'      => 0,
			'seo_twitter_handle'              => '',
			'seo_organization_name'           => '',
			'seo_attorney_meta_title_pattern' => '{firm_name} — {practice_area} Attorney in {city}, TX',
			'seo_taxonomy_meta_title_pattern' => '{practice_area} Attorneys in Texas — {site_name}',
			'seo_render_breadcrumbs'          => 1,

			// Sprint 3 — Lead capture, analytics, cookie consent.
			'enable_inquiry_form'             => 1,
			'inquiry_email_attorney_subject'  => 'New inquiry from {client_name} via TX Law Advisor',
			'inquiry_email_attorney_body'     => "You have a new inquiry from a potential client.\n\nName: {client_name}\nEmail: {client_email}\nPhone: {client_phone}\nLocation: {client_location}\nCase type: {case_type}\nUrgency: {urgency}\n\nMessage:\n{message}\n\n---\nReply directly to {client_email}. This inquiry was submitted through your profile at {profile_url}.\n\nManage your inquiries: {account_url}\n\nReminder: replying to this email does NOT create an attorney-client relationship until you confirm representation in writing.",
			'inquiry_email_client_subject'    => 'We received your inquiry — {firm_name}',
			'inquiry_email_client_body'       => "Hi {client_name},\n\nThanks for reaching out to {firm_name} through TX Law Advisor. The firm has been notified and will respond directly to {client_email}.\n\nA copy of what you sent:\n\n{message}\n\n---\nImportant: submitting this inquiry does NOT create an attorney-client relationship. Please do not send time-sensitive or sensitive case details until the attorney confirms representation in writing.\n\n— TX Law Advisor",
			'enable_cookie_banner'            => 1,
			'cookie_banner_text'              => 'We use cookies to improve site performance, remember your preferences, and measure directory usage. By using TX Law Advisor you accept our cookie practices.',
			'analytics_event_retention_days'  => 395,

			// "Coming Soon / Under Construction" launch popup. Surfaces after a
			// short delay on the first visit per browser, then snoozes itself
			// for a week via a first-party cookie. Toggle off once the product
			// is fully public.
			'enable_coming_soon_popup'        => 1,
			'coming_soon_eyebrow'             => 'Texas Law Advisor',
			'coming_soon_title'               => "We're putting the finishing touches on the directory.",
			'coming_soon_message'             => "We're polishing attorney profiles, the Q&A community, and a few new ways to connect with verified Texas lawyers. Feel free to look around — and check back soon for the full launch.",
			'coming_soon_cta_label'           => 'Browse Attorneys',
			'coming_soon_cta_url'             => '',
			'coming_soon_secondary_label'     => 'Keep Exploring',

			'google_maps_api_key'             => 'AIzaSyCHPmIJii2xJvlOQF5RZsww_bB_g7vIFes',

			// Cloudflare Turnstile (front-end auth bot protection).
			'enable_turnstile'                => 1,
			'turnstile_site_key'              => '0x4AAAAAADLfURCLLXqmCrBF',
			'turnstile_secret_key'            => '0x4AAAAAADLfUT-K73bToFcLEGleGzpc3qA',

			// Email verification gate for new registrants.
			'require_email_verification'      => 1,
			'email_verification_subject'      => 'Confirm your TX Law Advisor account',
			'email_verification_body'         => "Hi {display_name},\n\nThanks for creating an account at {site_name}.\n\nPlease confirm your email address to finish signing in:\n\n{verify_url}\n\nThis link expires in 48 hours. If you didn't sign up, you can safely ignore this email.\n\n— TX Law Advisor",

			// Review responses + abuse reporting.
			'enable_review_replies'           => 1,
			'enable_review_reports'           => 1,
			'review_report_admin_notify'      => 1,

			// Q&A.
			'enable_qa'                       => 1,
			'qa_email_question_received_subject'    => 'Your legal question has been posted',
			'qa_email_question_received_body'       => "Hi,\n\nThanks for asking a legal question on {site_name}. It is now live and discoverable by Texas attorneys who can answer.\n\nYour question: \"{question_title}\"\nView it here: {question_url}\n\nWe'll email you when an attorney responds. To manage your questions, create or sign in to an account: {account_url}\n\nReminder: posting a public question does not create an attorney-client relationship.\n\n— TX Law Advisor",
			'qa_email_question_answered_subject'    => 'A Texas attorney answered your question',
			'qa_email_question_answered_body'       => "Hi,\n\nGood news — {attorney_name} responded to your question \"{question_title}\".\n\nRead the answer: {question_url}\n\nIf this answer was helpful you can follow up with the attorney directly via their profile.\n\n— TX Law Advisor",

			// Messaging.
			'enable_messaging'                => 1,
			'messaging_email_subject'         => 'New message via TX Law Advisor — {firm_name}',
			'messaging_email_body'            => "You have a new message from {sender_name}.\n\nReply directly: {thread_url}\n\nMessage:\n{message_body}\n\n— TX Law Advisor",

			// Endorsements.
			'endorsement_email_subject'       => 'You received a peer endorsement on TX Law Advisor',
			'endorsement_email_body'          => "Hi,\n\n{endorser_name} endorsed your TX Law Advisor profile.\n\nRelationship: {relationship}\n\nMessage:\n{endorsement_message}\n\nView the endorsement: {profile_url}\n\n— TX Law Advisor",

			// Legal Professionals Forum (subscribed-attorney-only board).
			'enable_forum'                    => 1,
			'forum_page_id'                   => 0,

			// Public "Why Texas Attorneys Subscribe" benefits landing page.
			'benefits_page_id'                => 0,
		);

		$settings = get_option(self::option_key(), array());

		return wp_parse_args(is_array($settings) ? $settings : array(), $defaults);
	}

	/**
	 * Sprint 2: canonical tier table. UI/Stripe-facing code reads this rather than
	 * the legacy `subscription_price_cents` flat field.
	 *
	 * @return array<string, array{label:string, tagline:string, monthly_cents:int, annual_cents:int, includes_featured:bool, sort:int}>
	 */
	public static function tier_catalog(): array {
		$settings = self::get_settings();

		return array(
			'standard' => array(
				'label'             => (string) ($settings['tier_standard_label'] ?? 'Standard'),
				'tagline'           => (string) ($settings['tier_standard_tagline'] ?? ''),
				'monthly_cents'     => max(0, (int) ($settings['tier_standard_monthly_cents'] ?? 3000)),
				'annual_cents'      => max(0, (int) ($settings['tier_standard_annual_cents'] ?? 30000)),
				'includes_featured' => false,
				'sort'              => 1,
			),
			'pro' => array(
				'label'             => (string) ($settings['tier_pro_label'] ?? 'Pro Spotlight'),
				'tagline'           => (string) ($settings['tier_pro_tagline'] ?? ''),
				'monthly_cents'     => max(0, (int) ($settings['tier_pro_monthly_cents'] ?? 9900)),
				'annual_cents'      => max(0, (int) ($settings['tier_pro_annual_cents'] ?? 99000)),
				'includes_featured' => true,
				'sort'               => 2,
			),
		);
	}

	public static function tier_definition(string $tier): ?array {
		$catalog = self::tier_catalog();
		$tier    = strtolower($tier);
		return $catalog[$tier] ?? null;
	}

	/**
	 * Resolve cents amount for a tier+interval pair, honoring the
	 * "enable annual billing" flag (annual falls back to monthly when disabled).
	 */
	public static function tier_price_cents(string $tier, string $interval): int {
		$def      = self::tier_definition($tier);
		$settings = self::get_settings();
		$interval = in_array($interval, array('annual', 'year', 'yearly'), true) ? 'annual' : 'monthly';

		if (! $def) {
			return 0;
		}

		if ('annual' === $interval && ! empty($settings['enable_annual_billing'])) {
			return (int) $def['annual_cents'];
		}

		return (int) $def['monthly_cents'];
	}

	public static function annual_savings_pct(string $tier): int {
		$def = self::tier_definition($tier);
		if (! $def) {
			return 0;
		}
		$monthly_year = $def['monthly_cents'] * 12;
		if ($monthly_year <= 0 || $def['annual_cents'] <= 0 || $def['annual_cents'] >= $monthly_year) {
			return 0;
		}
		return (int) round((($monthly_year - $def['annual_cents']) / $monthly_year) * 100);
	}

	/**
	 * Tier currently active for an attorney post (mirrors user meta during the webhook).
	 * Returns 'none' when the attorney has no active subscription.
	 */
	public static function current_tier(int $post_id): string {
		$status = (string) get_post_meta($post_id, 'subscription_status', true);
		if ('active' !== $status) {
			return 'none';
		}
		$tier = (string) get_post_meta($post_id, 'subscription_tier', true);
		$tier = $tier ?: 'standard';
		return self::tier_definition($tier) ? $tier : 'standard';
	}

	public static function tier_includes_featured(string $tier): bool {
		$def = self::tier_definition($tier);
		return $def ? (bool) $def['includes_featured'] : false;
	}

	public static function update_settings(array $settings): bool {
		return update_option(self::option_key(), $settings);
	}

	public static function table(string $suffix): string {
		global $wpdb;

		return $wpdb->prefix . 'txla_' . $suffix;
	}

	public static function is_claim_approved(int $post_id): bool {
		return 'approved' === get_post_meta($post_id, 'claim_status', true);
	}

	public static function user_can_manage_profile(int $post_id, int $user_id = 0): bool {
		$user_id = $user_id ?: get_current_user_id();

		if (! $user_id) {
			return false;
		}

		if (user_can($user_id, 'manage_options')) {
			return true;
		}

		$claimed_by = (int) get_post_meta($post_id, 'claimed_by_user_id', true);
		$subscription = get_user_meta($user_id, 'txla_subscription_status', true);

		return $claimed_by === $user_id && self::is_claim_approved($post_id) && 'active' === $subscription;
	}

	public static function current_subscription_status(int $user_id = 0): string {
		$user_id = $user_id ?: get_current_user_id();

		if (! $user_id) {
			return 'none';
		}

		return (string) get_user_meta($user_id, 'txla_subscription_status', true) ?: 'none';
	}

	public static function current_subscription_tier_for_user(int $user_id = 0): string {
		$user_id = $user_id ?: get_current_user_id();
		if (! $user_id) {
			return 'none';
		}
		$tier = (string) get_user_meta($user_id, 'txla_subscription_tier', true) ?: '';
		if ('' === $tier) {
			return 'none';
		}
		return self::tier_definition($tier) ? $tier : 'standard';
	}

	public static function current_subscription_interval_for_user(int $user_id = 0): string {
		$user_id = $user_id ?: get_current_user_id();
		if (! $user_id) {
			return 'monthly';
		}
		$interval = (string) get_user_meta($user_id, 'txla_subscription_interval', true);
		return in_array($interval, array('monthly', 'annual'), true) ? $interval : 'monthly';
	}

	public static function disclaimer_bar_enabled(): bool {
		$settings = self::get_settings();
		return ! empty($settings['enable_disclaimer_bar']);
	}

	public static function cookie_banner_enabled(): bool {
		$settings = self::get_settings();
		return ! empty($settings['enable_cookie_banner']);
	}

	/**
	 * Whether the "Coming Soon / Under Construction" launch popup should render
	 * in the front-end footer. Admin screens, REST, cron, and AJAX are filtered
	 * upstream in the renderer.
	 */
	public static function coming_soon_popup_enabled(): bool {
		$settings = self::get_settings();
		return ! empty($settings['enable_coming_soon_popup']);
	}

	public static function inquiry_form_enabled(): bool {
		$settings = self::get_settings();
		return ! empty($settings['enable_inquiry_form']);
	}

	/**
	 * Privacy-preserving visitor hash for analytics dedupe — IP + UA + day, never stored raw.
	 * Same visitor in the same day collapses to one row regardless of refreshes.
	 */
	public static function visitor_hash(): string {
		$ip   = self::client_ip();
		$ua   = isset($_SERVER['HTTP_USER_AGENT']) ? (string) wp_unslash($_SERVER['HTTP_USER_AGENT']) : '';
		$salt = wp_salt('auth');
		$day  = gmdate('Y-m-d');

		return substr(hash_hmac('sha256', $ip . '|' . $ua . '|' . $day, $salt), 0, 32);
	}

	/**
	 * Best-effort visitor IP — Cloudflare → first XFF entry → REMOTE_ADDR.
	 */
	public static function client_ip(): string {
		$candidates = array();

		if (! empty($_SERVER['HTTP_CF_CONNECTING_IP'])) {
			$candidates[] = (string) wp_unslash($_SERVER['HTTP_CF_CONNECTING_IP']);
		}
		if (! empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
			$xff = (string) wp_unslash($_SERVER['HTTP_X_FORWARDED_FOR']);
			$first = trim(strtok($xff, ','));
			if ($first) {
				$candidates[] = $first;
			}
		}
		if (! empty($_SERVER['REMOTE_ADDR'])) {
			$candidates[] = (string) wp_unslash($_SERVER['REMOTE_ADDR']);
		}

		foreach ($candidates as $candidate) {
			$ip = filter_var($candidate, FILTER_VALIDATE_IP);
			if ($ip) {
				return $ip;
			}
		}
		return '';
	}

	/**
	 * Crude bot heuristic — used to skip analytics events from common crawlers.
	 */
	public static function is_likely_bot(): bool {
		$ua = isset($_SERVER['HTTP_USER_AGENT']) ? strtolower((string) wp_unslash($_SERVER['HTTP_USER_AGENT'])) : '';
		if ('' === $ua) {
			return true;
		}
		$needles = array('bot', 'spider', 'crawler', 'preview', 'fetch', 'monitor', 'pingdom', 'curl', 'wget', 'http', 'lighthouse', 'headless', 'slurp');
		foreach ($needles as $needle) {
			if (str_contains($ua, $needle)) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Insert a profile event (view, inquiry, click) deduplicated by visitor_hash + post + day.
	 * Returns the row ID on insert, 0 on duplicate / failure.
	 */
	public static function log_profile_event(int $post_id, string $event_type, array $context = array()): int {
		global $wpdb;

		if ($post_id <= 0) {
			return 0;
		}
		$event_type = sanitize_key($event_type);
		if ('' === $event_type) {
			return 0;
		}

		$table = self::table('profile_events');
		$visitor_hash = self::visitor_hash();
		$dedupe_key   = substr(hash_hmac('sha256', $post_id . '|' . $event_type . '|' . $visitor_hash, wp_salt('auth')), 0, 32);

		// Cheap in-row uniqueness check — the table has a UNIQUE on dedupe_key.
		$inserted = $wpdb->query( // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$wpdb->prepare(
				"INSERT IGNORE INTO `{$table}` (post_id, event_type, visitor_hash, dedupe_key, referrer, created_at) VALUES (%d, %s, %s, %s, %s, %s)", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$post_id,
				$event_type,
				$visitor_hash,
				$dedupe_key,
				(string) ($context['referrer'] ?? (isset($_SERVER['HTTP_REFERER']) ? (string) wp_unslash($_SERVER['HTTP_REFERER']) : '')),
				current_time('mysql', true)
			)
		);

		return $inserted ? (int) $wpdb->insert_id : 0;
	}

	/**
	 * Aggregate analytics for an attorney over the last N days. Used by the
	 * account dashboard "Profile performance" card.
	 */
	public static function profile_event_summary(int $post_id, int $days_back = 30): array {
		global $wpdb;

		$table = self::table('profile_events');
		$since = gmdate('Y-m-d H:i:s', time() - ($days_back * DAY_IN_SECONDS));

		$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$wpdb->prepare(
				"SELECT event_type, COUNT(*) as total FROM `{$table}` WHERE post_id = %d AND created_at >= %s GROUP BY event_type", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$post_id,
				$since
			),
			ARRAY_A
		);

		$summary = array(
			'days'        => $days_back,
			'views'       => 0,
			'inquiries'   => 0,
			'click_phone' => 0,
			'click_site'  => 0,
		);

		foreach ((array) $rows as $row) {
			$type  = (string) $row['event_type'];
			$total = (int) $row['total'];
			if (isset($summary[$type])) {
				$summary[$type] = $total;
			} elseif ('view' === $type) {
				$summary['views'] = $total;
			} elseif ('inquiry' === $type) {
				$summary['inquiries'] = $total;
			}
		}

		$summary['conversion_pct'] = $summary['views'] > 0
			? round(($summary['inquiries'] / $summary['views']) * 100, 1)
			: 0.0;

		return $summary;
	}

	public static function prune_profile_events(): void {
		global $wpdb;

		$settings = self::get_settings();
		$days     = max(7, min(2000, (int) ($settings['analytics_event_retention_days'] ?? 395)));
		$table    = self::table('profile_events');

		$wpdb->query( // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$wpdb->prepare(
				"DELETE FROM `{$table}` WHERE created_at < %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				gmdate('Y-m-d H:i:s', time() - ($days * DAY_IN_SECONDS))
			)
		);
	}

	/**
	 * Token replacement used by the inquiry notification emails. Keys map to
	 * the `{token}` placeholders surfaced in Settings → Compliance → email body.
	 */
	public static function replace_email_tokens(string $template, array $tokens): string {
		$replace = array();
		foreach ($tokens as $key => $value) {
			$replace['{' . $key . '}'] = (string) $value;
		}
		return strtr($template, $replace);
	}

	public static function normalize_phone(string $phone): string {
		return preg_replace('/\D+/', '', $phone);
	}

	public static function normalize_text(string $value): string {
		$value = remove_accents($value);
		$value = strtolower(trim($value));
		$value = preg_replace('/\s+/', ' ', $value);

		return (string) $value;
	}

	public static function normalize_address(string $value): string {
		$value = self::normalize_text($value);
		$value = str_replace(
			array(' street', ' avenue', ' road', ' drive', ' boulevard', ' suite'),
			array(' st', ' ave', ' rd', ' dr', ' blvd', ' ste'),
			$value
		);

		return $value;
	}

	public static function attorney_permalink_slug(array $row): string {
		$base = sanitize_title(($row['name'] ?? '') . ' ' . ($row['city'] ?? ''));

		return $base ?: sanitize_title($row['place_id'] ?? wp_generate_uuid4());
	}

	public static function public_rating_data(int $post_id): array {
		static $cache = array();

		if (isset($cache[$post_id])) {
			return $cache[$post_id];
		}

		$site_rating = (float) get_post_meta($post_id, 'local_avg_rating', true);
		$site_count  = (int) get_post_meta($post_id, 'local_rating_count', true);
		$seed_rating = (float) get_post_meta($post_id, 'seed_rating', true);
		$seed_count  = (int) get_post_meta($post_id, 'seed_reviews', true);

		return $cache[$post_id] = array(
			'site_rating'  => $site_rating,
			'site_count'   => $site_count,
			'seed_rating'  => $seed_rating,
			'seed_count'   => $seed_count,
			'sort_rating'  => $site_count > 0 ? $site_rating : $seed_rating,
			'sort_reviews' => $site_count > 0 ? $site_count : $seed_count,
		);
	}

	public static function attorney_public_email(int $post_id): string {
		foreach (array('email_1', 'email_2', 'email_3') as $key) {
			$raw = (string) get_post_meta($post_id, $key, true);
			$em  = sanitize_email($raw);
			if ($em && is_email($em)) {
				return $em;
			}
		}

		return '';
	}

	/**
	 * Default avatar for directory grids / map cards when a firm has no photo yet.
	 */
	public static function directory_placeholder_avatar_url(): string {
		$path = '/assets/images/attorney-avatar.png';
		$uri  = trailingslashit(get_stylesheet_directory_uri()) . ltrim($path, '/');
		return esc_url_raw($uri);
	}

	/**
	 * Resolved firm photo: custom logo meta, WordPress featured image, then importer seed URL.
	 *
	 * @return string Absolute URL or empty string.
	 */
	public static function attorney_photo_url(int $post_id): string {
		$logo_id = (int) get_post_meta($post_id, 'logo_attachment_id', true);
		if ($logo_id) {
			$url = (string) wp_get_attachment_image_url($logo_id, 'medium');
			if ($url) {
				return esc_url_raw($url);
			}
		}

		$thumb_id = (int) get_post_thumbnail_id($post_id);
		if ($thumb_id) {
			$url = (string) wp_get_attachment_image_url($thumb_id, 'medium');
			if ($url) {
				return esc_url_raw($url);
			}
		}

		$seed = get_post_meta($post_id, 'logo', true);
		if (is_string($seed) && $seed && filter_var($seed, FILTER_VALIDATE_URL)) {
			return esc_url_raw($seed);
		}

		return '';
	}

	public static function attorney_card_data(int $post_id): array {
		$practice_terms = wp_get_post_terms($post_id, 'txla_practice_area');
		$rating_data    = self::public_rating_data($post_id);
		$post_body      = trim((string) get_post_field('post_content', $post_id));
		$about          = $post_body !== ''
			? $post_body
			: (string) (get_post_meta($post_id, 'editable_about', true) ?: get_post_meta($post_id, 'about', true) ?: '');
		$tier           = self::current_tier($post_id);
		$logo_url       = self::attorney_photo_url($post_id);
		$listing_photo  = $logo_url ?: self::directory_placeholder_avatar_url();

		$flags = array();
		foreach (self::flag_meta_keys() as $slug => $meta_key) {
			$flags[$slug] = self::is_truthy((string) get_post_meta($post_id, $meta_key, true));
		}

		return array(
			'id'              => $post_id,
			'name'            => get_the_title($post_id),
			'permalink'       => get_permalink($post_id),
			'phone'           => get_post_meta($post_id, 'phone', true),
			'city'            => get_post_meta($post_id, 'city', true),
			'state'           => get_post_meta($post_id, 'state', true),
			'address'         => get_post_meta($post_id, 'full_address', true),
			'latitude'        => (float) get_post_meta($post_id, 'latitude', true),
			'longitude'       => (float) get_post_meta($post_id, 'longitude', true),
			'featured'        => self::is_featured_active($post_id),
			'tier'            => $tier,
			'is_pro'          => 'pro' === $tier,
			'is_verified'     => 'approved' === ((string) get_post_meta($post_id, 'claim_status', true)),
			'is_board_certified' => self::is_board_certified($post_id),
			'board_certifications' => self::board_certifications($post_id),
			'practice_areas'  => wp_list_pluck($practice_terms, 'name'),
			'practice_slugs'  => wp_list_pluck($practice_terms, 'slug'),
			'rating'          => $rating_data,
			'claim_status'    => (string) get_post_meta($post_id, 'claim_status', true) ?: 'unclaimed',
			'logo_url'        => $logo_url,
			'listing_photo_url' => $listing_photo,
			'about'           => $about,
			'tagline'         => self::card_tagline($about),
			'pin_url'         => self::pin_for_attorney($post_id),
			'flags'           => $flags,
		);
	}

	/**
	 * First sentence (or 160-char excerpt) of the about/description for use as a
	 * spotlight tagline. Defensive: never returns markup, never returns runaway length.
	 */
	public static function card_tagline(string $about): string {
		$plain = trim(wp_strip_all_tags($about));
		if ('' === $plain) {
			return '';
		}
		// Take the first sentence-ish chunk, then fall back to a hard 160-char cap.
		if (preg_match('/^(.{20,200}?[\.\!\?])(\s|$)/u', $plain, $matches)) {
			return trim($matches[1]);
		}
		return mb_substr($plain, 0, 160) . (mb_strlen($plain) > 160 ? '…' : '');
	}

	public static function is_featured_active(int $post_id): bool {
		static $cache = array();

		if (isset($cache[$post_id])) {
			return $cache[$post_id];
		}

		$approved = (bool) get_post_meta($post_id, 'featured_admin_approved', true);
		$until    = (int) get_post_meta($post_id, 'featured_until_ts', true);
		$status   = (string) get_post_meta($post_id, 'featured_purchase_status', true);

		if ($approved && $until > time() && in_array($status, array('approved', 'active'), true)) {
			return $cache[$post_id] = true;
		}

		// Pro-tier subscribers get permanent Featured placement as part of their plan.
		if (self::tier_includes_featured(self::current_tier($post_id))) {
			return $cache[$post_id] = true;
		}

		return $cache[$post_id] = false;
	}

	/**
	 * Verified board certifications stored as an array of TBLS specialty labels.
	 * Only an admin (or the importer with a `board_certifications` column) can populate this.
	 *
	 * @return string[]
	 */
	public static function board_certifications(int $post_id): array {
		$raw = get_post_meta($post_id, 'board_certifications', true);
		if (is_array($raw)) {
			return array_values(array_filter(array_map('trim', $raw)));
		}
		if (is_string($raw) && '' !== trim($raw)) {
			return array_values(array_filter(array_map('trim', explode(',', $raw))));
		}
		return array();
	}

	public static function is_board_certified(int $post_id): bool {
		return ! empty(self::board_certifications($post_id));
	}

	/**
	 * Truthy-string interpreter shared by importer + filter parser.
	 */
	public static function is_truthy(string $value): bool {
		$value = strtolower(trim($value));
		return in_array($value, array('1', 'true', 'yes', 't', 'y', 'on'), true);
	}

	/**
	 * Boolean flag meta keys that surface as filter facets in the directory.
	 * Keys are filter slugs the front-end uses; values are the meta_query field.
	 *
	 * @return array<string, string>
	 */
	public static function flag_meta_keys(): array {
		return array(
			'free_consultation' => 'website_mentions_free_consultation',
			'spanish'           => 'website_mentions_spanish',
			'online_booking'    => 'website_has_booking',
			'live_chat'         => 'website_has_chat',
			'verified_google'   => 'verified',
		);
	}

	public static function get_private_upload_dir(): array {
		$upload = wp_upload_dir();
		$dir    = trailingslashit($upload['basedir']) . 'txla-private';
		$url    = trailingslashit($upload['baseurl']) . 'txla-private';

		if (! file_exists($dir)) {
			wp_mkdir_p($dir);
			file_put_contents(trailingslashit($dir) . '.htaccess', "Deny from all\n");
			file_put_contents(trailingslashit($dir) . 'index.php', "<?php\n");
		}

		return array(
			'path' => $dir,
			'url'  => $url,
		);
	}

	public static function log_import(array $payload): int {
		global $wpdb;

		$wpdb->insert(
			self::table('import_logs'),
			array(
				'created_at' => current_time('mysql', true),
				'payload'    => wp_json_encode($payload),
			),
			array('%s', '%s')
		);

		return (int) $wpdb->insert_id;
	}

	public static function log_webhook(array $payload): int {
		global $wpdb;

		$wpdb->insert(
			self::table('webhook_logs'),
			array(
				'created_at' => current_time('mysql', true),
				'event_id'   => sanitize_text_field($payload['id'] ?? ''),
				'event_type' => sanitize_text_field($payload['type'] ?? ''),
				'payload'    => wp_json_encode($payload),
			),
			array('%s', '%s', '%s', '%s')
		);

		return (int) $wpdb->insert_id;
	}

	public static function insert_order(array $order): int {
		global $wpdb;

		$wpdb->insert(
			self::table('orders'),
			array(
				'user_id'                    => (int) ($order['user_id'] ?? 0),
				'attorney_post_id'           => (int) ($order['attorney_post_id'] ?? 0),
				'order_type'                 => sanitize_key($order['order_type'] ?? 'unknown'),
				'status'                     => sanitize_key($order['status'] ?? 'pending'),
				'amount_cents'               => (int) ($order['amount_cents'] ?? 0),
				'currency'                   => strtoupper(sanitize_text_field($order['currency'] ?? 'USD')),
				'stripe_checkout_session_id' => sanitize_text_field($order['stripe_checkout_session_id'] ?? ''),
				'stripe_payment_intent_id'   => sanitize_text_field($order['stripe_payment_intent_id'] ?? ''),
				'metadata'                   => wp_json_encode($order['metadata'] ?? array()),
				'created_at'                 => current_time('mysql', true),
				'updated_at'                 => current_time('mysql', true),
			),
			array('%d', '%d', '%s', '%s', '%d', '%s', '%s', '%s', '%s', '%s', '%s')
		);

		return (int) $wpdb->insert_id;
	}

	public static function update_order_by_session(string $session_id, array $data): void {
		global $wpdb;

		$update = array();
		$format = array();

		foreach ($data as $key => $value) {
			$update[$key] = is_scalar($value) ? $value : wp_json_encode($value);
			$format[]     = is_numeric($value) ? '%d' : '%s';
		}

		$update['updated_at'] = current_time('mysql', true);
		$format[]             = '%s';

		$wpdb->update(
			self::table('orders'),
			$update,
			array('stripe_checkout_session_id' => $session_id),
			$format,
			array('%s')
		);
	}

	public static function get_order_by_session(string $session_id): ?array {
		global $wpdb;

		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM " . self::table('orders') . " WHERE stripe_checkout_session_id = %s LIMIT 1",
				$session_id
			),
			ARRAY_A
		);

		return $row ?: null;
	}

	public static function account_url(): string {
		$settings = self::get_settings();
		$page_id  = (int) ($settings['account_page_id'] ?? 0);

		if ($page_id) {
			$permalink = get_permalink($page_id);
			if ($permalink) {
				return $permalink;
			}
		}

		return home_url('/');
	}

	public static function login_url(): string {
		$settings = self::get_settings();
		$page_id  = (int) ($settings['login_page_id'] ?? 0);

		if ($page_id) {
			$permalink = get_permalink($page_id);
			if ($permalink) {
				return $permalink;
			}
		}

		return wp_login_url();
	}

	public static function register_url(): string {
		$settings = self::get_settings();
		$page_id  = (int) ($settings['register_page_id'] ?? 0);

		if ($page_id) {
			$permalink = get_permalink($page_id);
			if ($permalink) {
				return $permalink;
			}
		}

		return wp_registration_url();
	}

	/**
	 * URL of the public reset-password page. Falls back to the default
	 * wp-login.php lost-password screen only if the custom page hasn't been
	 * provisioned yet (or was manually deleted by an admin).
	 *
	 * @param array<string, string> $query Optional query args (e.g. key + login from email links).
	 */
	public static function reset_password_url(array $query = array()): string {
		$settings = self::get_settings();
		$page_id  = (int) ($settings['reset_password_page_id'] ?? 0);

		$base = '';
		if ($page_id) {
			$permalink = get_permalink($page_id);
			if ($permalink) {
				$base = (string) $permalink;
			}
		}
		if ('' === $base) {
			$page = get_page_by_path('reset-password');
			if ($page instanceof WP_Post) {
				$base = (string) get_permalink($page->ID);
			}
		}
		if ('' === $base) {
			return wp_lostpassword_url();
		}

		return $query ? add_query_arg(array_map('rawurlencode', $query), $base) : $base;
	}

	public static function claim_url(): string {
		$settings = self::get_settings();
		$page_id  = (int) ($settings['claim_page_id'] ?? 0);

		if ($page_id) {
			$permalink = get_permalink($page_id);
			if ($permalink) {
				return $permalink;
			}
		}

		return self::account_url();
	}

	/**
	 * URL of the public "Browse by Practice Area" index page. Falls back to the
	 * directory page (which already exposes practice-area filtering) so the link
	 * always lands somewhere useful even if the dedicated landing page was deleted.
	 */
	public static function practice_area_index_url(): string {
		$settings = self::get_settings();
		$page_id  = (int) ($settings['practice_area_index_page_id'] ?? 0);

		if ($page_id) {
			$permalink = get_permalink($page_id);
			if ($permalink) {
				return $permalink;
			}
		}

		// Try a known slug fallback before defaulting to the directory.
		$page = get_page_by_path('practice-areas');
		if ($page instanceof WP_Post) {
			return (string) get_permalink($page);
		}

		// Final fallback: the directory page (where practice-area chips already live).
		$directory = get_page_by_path('directory');
		if ($directory instanceof WP_Post) {
			return (string) get_permalink($directory);
		}

		return home_url('/');
	}

	public static function find_attorney_for_user(int $user_id): int {
		if (! $user_id) {
			return 0;
		}

		$query = new WP_Query(
			array(
				'post_type'              => 'txla_attorney',
				'post_status'            => 'any',
				'posts_per_page'         => 1,
				'fields'                 => 'ids',
				'no_found_rows'          => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
				'meta_query'             => array(
					array(
						'key'   => 'claimed_by_user_id',
						'value' => $user_id,
					),
				),
			)
		);

		return $query->posts ? (int) $query->posts[0] : 0;
	}

	public static function account_state(int $user_id): array {
		$user = $user_id ? get_userdata($user_id) : null;

		if (! $user) {
			return array(
				'logged_in'           => false,
				'user'                => null,
				'attorney_id'         => 0,
				'claim_status'        => 'none',
				'subscription'        => 'none',
				'tier'                => 'none',
				'interval'            => 'monthly',
				'next_step'           => 'login',
				'can_manage'          => false,
				'is_owner'            => false,
				'is_attorney_account' => false,
			);
		}

		$attorney_id  = self::find_attorney_for_user($user_id);
		$claim_status = $attorney_id ? ((string) get_post_meta($attorney_id, 'claim_status', true) ?: 'unclaimed') : 'none';
		$subscription = self::current_subscription_status($user_id);
		$tier         = self::current_subscription_tier_for_user($user_id);
		$interval     = self::current_subscription_interval_for_user($user_id);
		$can_manage   = $attorney_id ? self::user_can_manage_profile($attorney_id, $user_id) : false;
		$is_owner     = in_array('txla_attorney_owner', (array) $user->roles, true);

		// Whether the account is on the attorney side of the product. True for
		// promoted attorney owners and for any user who registered with
		// `account_type=attorney` (or has already linked a claimed firm), even
		// if they haven't been admin-approved yet. The `txla_member` role is
		// the explicit signal for "standard / non-attorney user".
		$account_type    = (string) get_user_meta($user_id, 'txla_account_type', true);
		$is_member_only  = in_array('txla_member', (array) $user->roles, true) && ! $is_owner;
		$is_attorney_account = $is_owner
			|| ($attorney_id > 0)
			|| ('attorney' === $account_type)
			|| (! $is_member_only && ! current_user_can('manage_options') && 'member' !== $account_type && empty($user->roles)
				/* keep the safe default for un-rolled accounts */);
		// Final override: explicit `member` account type wins. This guards
		// against legacy accounts that pre-date the `account_type` meta.
		if ('member' === $account_type) {
			$is_attorney_account = false;
		}

		if (! $attorney_id) {
			$next_step = 'find_firm';
		} elseif ('pending_verification' === $claim_status) {
			$next_step = 'await_review';
		} elseif ('rejected' === $claim_status) {
			$next_step = 'reclaim';
		} elseif ('approved' === $claim_status && 'active' !== $subscription) {
			$next_step = 'subscribe';
		} elseif ($can_manage) {
			$next_step = 'manage';
		} else {
			$next_step = 'find_firm';
		}

		return array(
			'logged_in'           => true,
			'user'                => $user,
			'attorney_id'         => $attorney_id,
			'claim_status'        => $claim_status,
			'subscription'        => $subscription,
			'tier'                => $tier,
			'interval'            => $interval,
			'next_step'           => $next_step,
			'can_manage'          => $can_manage,
			'is_owner'            => $is_owner,
			'is_attorney_account' => (bool) $is_attorney_account,
		);
	}

	public static function attorney_jsonld(int $post_id): array {
		$rating = self::public_rating_data($post_id);
		$logo   = (int) get_post_meta($post_id, 'logo_attachment_id', true);
		$logo   = $logo ? wp_get_attachment_image_url($logo, 'large') : (string) get_post_meta($post_id, 'logo', true);
		$photo  = (int) get_post_meta($post_id, 'photo_attachment_id', true);
		$photo  = $photo ? wp_get_attachment_image_url($photo, 'large') : (string) get_post_meta($post_id, 'photo', true);

		$practice = wp_get_post_terms($post_id, 'txla_practice_area', array('fields' => 'names'));
		$practice = is_array($practice) ? array_values(array_filter($practice)) : array();

		$socials = array();
		foreach (array('facebook', 'instagram', 'linkedin', 'twitter', 'youtube', 'tiktok') as $key) {
			$value = (string) get_post_meta($post_id, $key, true);
			if ($value) {
				$socials[] = $value;
			}
		}

		$schema = array(
			'@context'  => 'https://schema.org',
			'@type'     => array('LegalService', 'Attorney'),
			'@id'       => get_permalink($post_id) . '#attorney',
			'name'      => get_the_title($post_id),
			'url'       => get_permalink($post_id),
		);

		if ($logo) {
			$schema['logo']  = $logo;
			$schema['image'] = $photo ?: $logo;
		} elseif ($photo) {
			$schema['image'] = $photo;
		}

		$post_body_desc = trim((string) get_post_field('post_content', $post_id));
		$description = $post_body_desc !== ''
			? $post_body_desc
			: (string) (get_post_meta($post_id, 'editable_about', true) ?: get_post_meta($post_id, 'about', true) ?: get_post_meta($post_id, 'description', true));
		if ($description) {
			$schema['description'] = wp_strip_all_tags($description);
		}

		$phone = (string) get_post_meta($post_id, 'phone', true);
		if ($phone) {
			$schema['telephone'] = $phone;
		}

		$site = (string) get_post_meta($post_id, 'site', true);
		if ($site) {
			$schema['sameAs'] = array_values(array_unique(array_merge(array($site), $socials)));
		} elseif (! empty($socials)) {
			$schema['sameAs'] = array_values(array_unique($socials));
		}

		$street      = (string) get_post_meta($post_id, 'street', true);
		$city        = (string) get_post_meta($post_id, 'city', true);
		$state       = (string) get_post_meta($post_id, 'state', true);
		$postal_code = (string) get_post_meta($post_id, 'postal_code', true);

		if ($street || $city || $state || $postal_code) {
			$schema['address'] = array_filter(array(
				'@type'           => 'PostalAddress',
				'streetAddress'   => $street ?: null,
				'addressLocality' => $city ?: null,
				'addressRegion'   => $state ?: null,
				'postalCode'      => $postal_code ?: null,
				'addressCountry'  => 'US',
			));
		}

		$lat = (float) get_post_meta($post_id, 'latitude', true);
		$lng = (float) get_post_meta($post_id, 'longitude', true);
		if ($lat && $lng) {
			$schema['geo'] = array(
				'@type'     => 'GeoCoordinates',
				'latitude'  => $lat,
				'longitude' => $lng,
			);
		}

		if (! empty($practice)) {
			$schema['areaServed']    = 'Texas';
			$schema['serviceType']   = $practice;
			$schema['knowsAbout']    = $practice;
		}

		$rating_value = (float) ($rating['sort_rating'] ?? 0);
		$rating_count = (int) ($rating['sort_reviews'] ?? 0);
		if ($rating_value > 0 && $rating_count > 0) {
			$schema['aggregateRating'] = array(
				'@type'       => 'AggregateRating',
				'ratingValue' => round($rating_value, 1),
				'reviewCount' => $rating_count,
				'bestRating'  => 5,
				'worstRating' => 1,
			);
		}

		// Site reviews (capped to keep schema payload bounded).
		$comments = get_comments(array(
			'post_id' => $post_id,
			'status'  => 'approve',
			'type'    => 'txla_review',
			'number'  => 10,
		));

		if (! empty($comments)) {
			$schema['review'] = array_map(
				static function (WP_Comment $comment) {
					return array(
						'@type'         => 'Review',
						'reviewRating'  => array(
							'@type'       => 'Rating',
							'ratingValue' => (int) get_comment_meta($comment->comment_ID, 'txla_star_rating', true),
							'bestRating'  => 5,
						),
						'author'        => array('@type' => 'Person', 'name' => $comment->comment_author),
						'reviewBody'    => wp_strip_all_tags($comment->comment_content),
						'datePublished' => mysql2date('c', $comment->comment_date_gmt ?: $comment->comment_date),
					);
				},
				$comments
			);
		}

		return $schema;
	}

	public static function recalculate_review_aggregates(int $post_id): void {
		if (! $post_id) {
			return;
		}

		$comments = get_comments(
			array(
				'post_id' => $post_id,
				'status'  => 'approve',
				'type'    => 'txla_review',
				'number'  => 0,
			)
		);

		$count = count($comments);
		$sum   = 0;

		foreach ($comments as $comment) {
			$sum += (int) get_comment_meta($comment->comment_ID, 'txla_star_rating', true);
		}

		update_post_meta($post_id, 'local_rating_count', $count);
		update_post_meta($post_id, 'local_avg_rating', $count ? round($sum / $count, 1) : 0);
	}

	/**
	 * Map of practice area slug => bundled pin filename (relative to assets/img/pins/).
	 * Used to seed term icons on activation and to pick the right marker for a profile that has no
	 * custom term icon set in the admin.
	 */
	public static function practice_pin_manifest(): array {
		return array(
			'general-litigation'        => 'general.png',
			'appellate'                 => 'appellate.png',
			'bankruptcy-law'            => 'bankruptcy-law.png',
			'business-law'              => 'business-law.png',
			'civil-litigation'          => 'civil-litigation.png',
			'construction-law'          => 'construction-law.png',
			'criminal-defense'          => 'criminal-defense.png',
			'dui-defense'               => 'dui-defense.png',
			'employment-law'            => 'employment-law.png',
			'environmental-law'         => 'environmental-law.png',
			'family-law'                => 'family-law.png',
			'government-law'            => 'government-law.png',
			'healthcare-law'            => 'healthcare-law.png',
			'immigration-law'           => 'immigration-law.png',
			'insurance-law'             => 'insurance-law.png',
			'intellectual-property'     => 'intellectual-property.png',
			'oil-gas-energy-law'        => 'oil-gas-energy-law.png',
			'personal-injury'           => 'personal-injury.png',
			'estate-planning'           => 'probate-estate-planning.png',
			'real-estate-law'           => 'real-estate-law.png',
			'tax-law'                   => 'tax-law.png',
		);
	}

	/**
	 * Display labels for each practice area slug. Used by the activation seeder.
	 */
	public static function practice_area_labels(): array {
		return array(
			'general-litigation'    => __('General Litigation', 'tx-law-advisor'),
			'appellate'             => __('Appellate', 'tx-law-advisor'),
			'bankruptcy-law'        => __('Bankruptcy', 'tx-law-advisor'),
			'business-law'          => __('Business Law', 'tx-law-advisor'),
			'civil-litigation'      => __('Civil Litigation', 'tx-law-advisor'),
			'construction-law'      => __('Construction Law', 'tx-law-advisor'),
			'criminal-defense'      => __('Criminal Defense', 'tx-law-advisor'),
			'dui-defense'           => __('DUI / DWI Defense', 'tx-law-advisor'),
			'employment-law'        => __('Employment Law', 'tx-law-advisor'),
			'environmental-law'     => __('Environmental Law', 'tx-law-advisor'),
			'family-law'            => __('Family Law', 'tx-law-advisor'),
			'government-law'        => __('Government & Administrative Law', 'tx-law-advisor'),
			'healthcare-law'        => __('Healthcare Law', 'tx-law-advisor'),
			'immigration-law'       => __('Immigration Law', 'tx-law-advisor'),
			'insurance-law'         => __('Insurance Law', 'tx-law-advisor'),
			'intellectual-property' => __('Intellectual Property', 'tx-law-advisor'),
			'oil-gas-energy-law'    => __('Oil, Gas & Energy Law', 'tx-law-advisor'),
			'personal-injury'       => __('Personal Injury', 'tx-law-advisor'),
			'estate-planning'       => __('Estate Planning & Probate', 'tx-law-advisor'),
			'real-estate-law'       => __('Real Estate Law', 'tx-law-advisor'),
			'tax-law'               => __('Tax Law', 'tx-law-advisor'),
		);
	}

	public static function practice_pin_url(string $slug): string {
		$manifest = self::practice_pin_manifest();
		$file     = $manifest[$slug] ?? null;
		if (! $file) {
			return '';
		}
		return TXLA_URL . 'assets/img/pins/' . $file;
	}

	public static function default_pin_url(): string {
		return self::practice_pin_url('general-litigation');
	}

	/**
	 * Resolve the best pin URL for an attorney post.
	 * Preference: first matching practice-area term that has a pin in the manifest, else the default pin.
	 */
	public static function pin_for_attorney(int $post_id): string {
		$slugs = wp_get_post_terms($post_id, 'txla_practice_area', array('fields' => 'slugs'));
		if (is_wp_error($slugs) || ! is_array($slugs)) {
			return self::default_pin_url();
		}

		// Don't lead with general-litigation if the attorney also has a more specific term.
		usort($slugs, static function ($a, $b) {
			if ('general-litigation' === $a && 'general-litigation' !== $b) {
				return 1;
			}
			if ('general-litigation' === $b && 'general-litigation' !== $a) {
				return -1;
			}
			return 0;
		});

		foreach ($slugs as $slug) {
			$url = self::practice_pin_url((string) $slug);
			if ($url) {
				return $url;
			}
		}

		return self::default_pin_url();
	}

	/**
	 * Cached practice-area terms with their icon meta. Cleared by clear_directory_cache().
	 *
	 * Public-facing callers (directory pills, "Browse by Practice Area" page) get
	 * the empty-pruned list so visitors never click into a category with zero
	 * attorneys. Pass `$include_empty = true` for admin contexts that need to
	 * see every term regardless of count.
	 */
	public static function get_practice_area_terms(bool $include_empty = false): array {
		$cache_key = $include_empty ? 'txla_terms_practice_areas_all' : 'txla_terms_practice_areas';
		$cached    = get_transient($cache_key);

		if (is_array($cached)) {
			return $cached;
		}

		$terms = get_terms(array(
			'taxonomy'   => 'txla_practice_area',
			'hide_empty' => ! $include_empty,
		));
		if (is_wp_error($terms) || ! is_array($terms)) {
			return array();
		}

		$payload = array_map(
			static function (WP_Term $term) {
				$icon = (string) get_term_meta($term->term_id, 'txla_icon_url', true);
				if (! $icon) {
					$icon = self::practice_pin_url($term->slug);
				}
				return array(
					'term_id'     => (int) $term->term_id,
					'name'        => $term->name,
					'slug'        => $term->slug,
					'description' => $term->description,
					'count'       => (int) $term->count,
					'link'        => (string) get_term_link($term),
					'icon_url'    => $icon,
				);
			},
			$terms
		);

		set_transient($cache_key, $payload, HOUR_IN_SECONDS);

		return $payload;
	}

	public static function prune_webhook_logs(): void {
		global $wpdb;

		$settings = self::get_settings();
		$days     = max(7, min(365, (int) ($settings['webhook_log_retention_days'] ?? 90)));
		$table    = self::table('webhook_logs');

		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM `{$table}` WHERE created_at < %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				gmdate('Y-m-d H:i:s', time() - ($days * DAY_IN_SECONDS))
			)
		);
	}

	public static function clear_directory_cache(): void {
		global $wpdb;

		// Practice-area term cache has two flavors (with/without empty terms);
		// the _txla_terms_% LIKE catches both. The other three pairs cover the
		// list IDs, the pins payload, and any future txla_terms_* transient.
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s",
				'_transient_txla_pins_%',
				'_transient_timeout_txla_pins_%',
				'_transient_txla_ids_%',
				'_transient_timeout_txla_ids_%',
				'_transient_txla_terms_%',
				'_transient_timeout_txla_terms_%'
			)
		);
	}

	/* ------------------------------------------------------------------
	 * Cloudflare Turnstile (front-end auth bot protection)
	 * ------------------------------------------------------------------ */

	public static function turnstile_enabled(): bool {
		$settings = self::get_settings();
		return ! empty($settings['enable_turnstile']) && ! empty($settings['turnstile_site_key']) && ! empty($settings['turnstile_secret_key']);
	}

	public static function turnstile_site_key(): string {
		$settings = self::get_settings();
		return (string) ($settings['turnstile_site_key'] ?? '');
	}

	/**
	 * Server-side verification of a Turnstile widget response token. Returns
	 * `true` on success, a `WP_Error` describing the failure reason otherwise.
	 * When Turnstile is disabled in settings this short-circuits to `true`.
	 */
	public static function verify_turnstile(string $token, string $remote_ip = '') {
		if (! self::turnstile_enabled()) {
			return true;
		}

		$token = trim($token);
		if ('' === $token) {
			return new WP_Error('txla_turnstile_missing', __('Please complete the human verification challenge.', 'tx-law-advisor'), array('status' => 400));
		}

		$settings = self::get_settings();
		$response = wp_remote_post(
			'https://challenges.cloudflare.com/turnstile/v0/siteverify',
			array(
				'timeout' => 10,
				'body'    => array(
					'secret'   => (string) $settings['turnstile_secret_key'],
					'response' => $token,
					'remoteip' => $remote_ip,
				),
			)
		);

		if (is_wp_error($response)) {
			return new WP_Error('txla_turnstile_unreachable', __('Could not verify human challenge. Please try again.', 'tx-law-advisor'), array('status' => 502));
		}

		$body = json_decode((string) wp_remote_retrieve_body($response), true);
		if (! is_array($body) || empty($body['success'])) {
			return new WP_Error('txla_turnstile_failed', __('Human verification failed. Please reload the page and try again.', 'tx-law-advisor'), array('status' => 400));
		}

		return true;
	}

	/* ------------------------------------------------------------------
	 * Email verification (signup gate)
	 * ------------------------------------------------------------------ */

	public static function email_verification_required(): bool {
		$settings = self::get_settings();
		return ! empty($settings['require_email_verification']);
	}

	public static function user_email_is_verified(int $user_id): bool {
		if (! $user_id) {
			return false;
		}

		$flag = get_user_meta($user_id, 'txla_email_verified', true);
		if ('1' === (string) $flag || 1 === $flag || true === $flag) {
			return true;
		}

		// Legacy / wp-admin-created accounts predate this feature. Treat as
		// verified unless we have an outstanding verification token (which means
		// they explicitly went through the new signup flow and haven't confirmed yet).
		$has_token = (string) get_user_meta($user_id, 'txla_email_verify_hash', true) !== '';
		$has_flag  = '' !== (string) $flag;

		return ! $has_token && ! $has_flag;
	}

	public static function generate_email_verification_token(int $user_id): string {
		$token   = wp_generate_password(40, false, false);
		$hash    = wp_hash($token);
		$expires = time() + (48 * HOUR_IN_SECONDS);
		update_user_meta($user_id, 'txla_email_verify_hash', $hash);
		update_user_meta($user_id, 'txla_email_verify_expires', $expires);
		return $token;
	}

	public static function consume_email_verification_token(int $user_id, string $token): bool {
		if (! $user_id || '' === $token) {
			return false;
		}
		$expected = (string) get_user_meta($user_id, 'txla_email_verify_hash', true);
		$expires  = (int) get_user_meta($user_id, 'txla_email_verify_expires', true);
		if ('' === $expected || ! hash_equals($expected, wp_hash($token))) {
			return false;
		}
		if ($expires && $expires < time()) {
			return false;
		}
		update_user_meta($user_id, 'txla_email_verified', 1);
		delete_user_meta($user_id, 'txla_email_verify_hash');
		delete_user_meta($user_id, 'txla_email_verify_expires');
		return true;
	}

	public static function email_verification_url(int $user_id, string $token): string {
		return add_query_arg(
			array(
				'txla_verify_email' => rawurlencode($token),
				'txla_uid'          => (int) $user_id,
			),
			home_url('/')
		);
	}

	public static function send_email_verification(int $user_id): bool {
		$user = get_userdata($user_id);
		if (! $user) {
			return false;
		}

		$token = self::generate_email_verification_token($user_id);
		$url   = self::email_verification_url($user_id, $token);

		$settings = self::get_settings();
		$subject  = (string) ($settings['email_verification_subject'] ?? '');
		$body     = (string) ($settings['email_verification_body'] ?? '');

		$replacements = array(
			'{display_name}' => $user->display_name ?: $user->user_login,
			'{verify_url}'   => $url,
			'{site_name}'    => get_bloginfo('name'),
		);

		$subject = strtr($subject, $replacements);
		$body    = strtr($body, $replacements);

		return (bool) wp_mail($user->user_email, $subject, $body);
	}

	/* ------------------------------------------------------------------
	 * Review responses + abuse reports
	 * ------------------------------------------------------------------ */

	/**
	 * An attorney can publicly respond to reviews on their firm if they're the
	 * approved claimant AND have an active subscription, OR the firm currently
	 * holds an active Featured purchase.
	 */
	public static function attorney_can_respond_to_reviews(int $post_id, int $user_id = 0): bool {
		$user_id = $user_id ?: get_current_user_id();

		if (! $user_id || ! $post_id) {
			return false;
		}

		// Admins can always reply (used for moderation / on behalf of firms).
		if (user_can($user_id, 'manage_options')) {
			return true;
		}

		$claimed_by = (int) get_post_meta($post_id, 'claimed_by_user_id', true);
		if ($claimed_by !== $user_id) {
			return false;
		}

		if (! self::is_claim_approved($post_id)) {
			return false;
		}

		// Active subscription on the user OR live Featured purchase on the post.
		$subscription = (string) get_user_meta($user_id, 'txla_subscription_status', true);
		if ('active' === $subscription) {
			return true;
		}

		return self::is_featured_active($post_id);
	}

	/* ------------------------------------------------------------------
	 * Subscriber gates (shared by Q&A answers, messaging, endorsements)
	 * ------------------------------------------------------------------ */

	/**
	 * True when an attorney has an active billing relationship that grants
	 * "engagement" features — answering Q&A, replying to messages, etc.
	 * Mirrors the pre-existing review-reply gate so all premium engagement
	 * features pivot off the same single source of truth.
	 */
	public static function attorney_has_active_engagement(int $post_id, int $user_id = 0): bool {
		return self::attorney_can_respond_to_reviews($post_id, $user_id);
	}

	/**
	 * List attorney post ids whose claim_status is approved but who have no
	 * `claimed_by_user_id` (or whose stored user no longer exists). Used by
	 * the admin notice that surfaces data drift after manual edits or claim
	 * approvals where the link was forgotten.
	 *
	 * @param int $limit Max ids to return (capped at 500 to keep notices snappy).
	 * @return int[]
	 */
	public static function approved_but_unlinked_attorney_ids(int $limit = 100): array {
		$limit = max(1, min(500, $limit));

		$query = new WP_Query(array(
			'post_type'              => 'txla_attorney',
			'post_status'            => array('publish', 'draft', 'private'),
			'posts_per_page'         => $limit,
			'fields'                 => 'ids',
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
			'meta_query'             => array(
				array(
					'key'   => 'claim_status',
					'value' => 'approved',
				),
			),
		));

		$ids = array();
		foreach ((array) $query->posts as $post_id) {
			$user_id = (int) get_post_meta((int) $post_id, 'claimed_by_user_id', true);
			if (! $user_id || ! get_userdata($user_id)) {
				$ids[] = (int) $post_id;
			}
		}
		return $ids;
	}

	/**
	 * Owner-centric variant of {@see attorney_has_active_engagement()}.
	 *
	 * Returns true when the *attorney post itself* is "engageable" by the
	 * outside world — i.e. the profile is approved AND its claimant has an
	 * active monthly/annual subscription OR the post has a live Featured
	 * purchase. Independent of who is currently viewing the page.
	 *
	 * Use this anywhere visibility / availability is being computed from the
	 * profile's perspective ("can a visitor send this firm a message?"),
	 * rather than the viewer's perspective ("can THIS user act on the
	 * profile?"). The viewer-centric check still lives in
	 * `attorney_has_active_engagement()` and `attorney_can_respond_to_reviews()`.
	 */
	public static function attorney_profile_is_engageable(int $post_id): bool {
		if (! $post_id) {
			return false;
		}

		if (! self::is_claim_approved($post_id)) {
			return false;
		}

		$owner_id = (int) get_post_meta($post_id, 'claimed_by_user_id', true);
		if (! $owner_id) {
			return false;
		}

		$subscription = (string) get_user_meta($owner_id, 'txla_subscription_status', true);
		if ('active' === $subscription) {
			return true;
		}

		return self::is_featured_active($post_id);
	}

	/**
	 * Resolve the active attorney post id for a given user. Used when an
	 * attorney is acting as themselves (answering Q&A, sending messages, etc.).
	 */
	public static function attorney_post_for_user(int $user_id = 0): int {
		$user_id = $user_id ?: get_current_user_id();
		if (! $user_id) {
			return 0;
		}
		return self::find_attorney_for_user($user_id);
	}

	/* ------------------------------------------------------------------
	 * Q&A configuration + helpers
	 * ------------------------------------------------------------------ */

	public static function qa_enabled(): bool {
		$settings = self::get_settings();
		return ! empty($settings['enable_qa']);
	}

	public static function messaging_enabled(): bool {
		$settings = self::get_settings();
		return ! empty($settings['enable_messaging']);
	}

	/**
	 * URL of the public Q&A landing page. Falls back to `/legal-questions/` and
	 * finally to home so the link always resolves.
	 */
	public static function qa_index_url(): string {
		$settings = self::get_settings();
		$page_id  = (int) ($settings['qa_index_page_id'] ?? 0);
		if ($page_id) {
			$permalink = get_permalink($page_id);
			if ($permalink) {
				return $permalink;
			}
		}
		$page = get_page_by_path('legal-questions');
		if ($page instanceof WP_Post) {
			return (string) get_permalink($page);
		}
		return home_url('/');
	}

	public static function qa_ask_url(): string {
		$settings = self::get_settings();
		$page_id  = (int) ($settings['qa_ask_page_id'] ?? 0);
		if ($page_id) {
			$permalink = get_permalink($page_id);
			if ($permalink) {
				return $permalink;
			}
		}
		$page = get_page_by_path('ask-a-lawyer');
		if ($page instanceof WP_Post) {
			return (string) get_permalink($page);
		}
		return self::qa_index_url();
	}

	public static function messages_url(): string {
		$settings = self::get_settings();
		$page_id  = (int) ($settings['messages_page_id'] ?? 0);
		if ($page_id) {
			$permalink = get_permalink($page_id);
			if ($permalink) {
				return $permalink;
			}
		}
		$page = get_page_by_path('messages');
		if ($page instanceof WP_Post) {
			return (string) get_permalink($page);
		}
		return self::account_url();
	}

	/* ------------------------------------------------------------------
	 * Legal Professionals Forum (subscribed-attorneys-only board)
	 * ------------------------------------------------------------------ */

	public static function forum_enabled(): bool {
		$settings = self::get_settings();
		return ! empty($settings['enable_forum']);
	}

	/**
	 * URL of the gated forum landing page. Falls back to
	 * /legal-professionals-forum/ and finally to the home page so the link
	 * always resolves.
	 */
	public static function forum_index_url(): string {
		$settings = self::get_settings();
		$page_id  = (int) ($settings['forum_page_id'] ?? 0);
		if ($page_id) {
			$permalink = get_permalink($page_id);
			if ($permalink) {
				return $permalink;
			}
		}
		$page = get_page_by_path('legal-professionals-forum');
		if ($page instanceof WP_Post) {
			return (string) get_permalink($page);
		}
		return home_url('/');
	}

	/**
	 * Permalink for a specific forum thread. We don't expose the CPT publicly
	 * via single templates beyond our own override; this helper is used by the
	 * REST hydrator + the index page so the JS layer can render direct links.
	 */
	public static function forum_thread_url(int $thread_id): string {
		$permalink = get_permalink($thread_id);
		return $permalink ?: self::forum_index_url();
	}

	/**
	 * Self-edit window in seconds for forum threads + replies. Admins are
	 * exempt; this only constrains the original author.
	 */
	public static function forum_edit_window_seconds(): int {
		return 15 * MINUTE_IN_SECONDS;
	}

	/**
	 * Allowed mime types for forum attachments, keyed by extension match
	 * pattern (matches the shape WordPress's wp_check_filetype_and_ext()
	 * accepts). Edits to this list must stay in sync with the client-side
	 * allow-list in assets/js/frontend.js.
	 *
	 * @return array<string,string>
	 */
	public static function allowed_forum_mimes(): array {
		return array(
			'pdf'      => 'application/pdf',
			'doc'      => 'application/msword',
			'docx'     => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
			'jpg|jpeg' => 'image/jpeg',
			'png'      => 'image/png',
			'heic'     => 'image/heic',
		);
	}

	/**
	 * Hard size cap on a single forum attachment, in bytes. Mirrored on the
	 * client so the user gets immediate feedback before XHR.
	 */
	public static function forum_attachment_max_bytes(): int {
		return 10 * 1024 * 1024;
	}

	/**
	 * Render the "Edited by [name] on [date] at [time]" provenance line for a
	 * forum post. Returns an empty string when the post has never been edited.
	 *
	 * @param int $edited_at_ts Unix timestamp (UTC) of the edit.
	 * @param int $edited_by    User ID of the editor.
	 */
	public static function format_edited_line(int $edited_at_ts, int $edited_by): string {
		if ($edited_at_ts <= 0 || $edited_by <= 0) {
			return '';
		}

		$editor = get_userdata($edited_by);
		if (! $editor) {
			return '';
		}

		$display = $editor->display_name ?: $editor->user_login;

		return sprintf(
			/* translators: 1: editor display name, 2: localized date, 3: localized time */
			__('Edited by %1$s on %2$s at %3$s', 'tx-law-advisor'),
			$display,
			wp_date(get_option('date_format'), $edited_at_ts),
			wp_date(get_option('time_format'), $edited_at_ts)
		);
	}

	/**
	 * Single source of truth for the forum subscription gate. Admins always
	 * pass; otherwise the user must have a claimed, approved attorney profile
	 * with an active engagement (active subscription or live Featured
	 * placement). Mirrors the Q&A / messaging / endorsement gate so a lapsed
	 * subscription revokes access instantly across every premium surface.
	 */
	public static function user_can_use_forum(int $user_id = 0): bool {
		$user_id = $user_id ?: get_current_user_id();
		if (! $user_id) {
			return false;
		}
		if (user_can($user_id, 'manage_options')) {
			return true;
		}
		$attorney_id = self::attorney_post_for_user($user_id);
		if (! $attorney_id) {
			return false;
		}
		return self::attorney_has_active_engagement($attorney_id, $user_id);
	}

	/**
	 * Admin moderation check — true when the user can edit/delete any forum
	 * post (thread or reply) regardless of authorship or edit window.
	 */
	public static function user_can_moderate_forum(int $user_id = 0): bool {
		$user_id = $user_id ?: get_current_user_id();
		if (! $user_id) {
			return false;
		}
		return user_can($user_id, 'manage_options') || user_can($user_id, 'delete_others_posts');
	}

	/**
	 * The seed library of legal topics (parents → subtopics). Used by
	 * TXLA_Install::seed_legal_topics() and to drive auto-categorization.
	 *
	 * @return array<string, array{name:string, children:array<string,string>, keywords:array<int,string>}>
	 */
	public static function legal_topic_seed(): array {
		return array(
			'family-law' => array(
				'name'     => 'Family Law',
				'keywords' => array('divorce', 'custody', 'child support', 'spouse', 'alimony', 'paternity', 'family'),
				'children' => array(
					'divorce'                => 'Divorce',
					'child-custody'          => 'Child Custody',
					'child-support'          => 'Child Support',
					'adoption'               => 'Adoption',
					'domestic-violence'      => 'Domestic Violence',
					'prenuptial-agreements'  => 'Prenuptial Agreements',
				),
			),
			'criminal-defense' => array(
				'name'     => 'Criminal Defense',
				'keywords' => array('criminal', 'arrested', 'jail', 'felony', 'misdemeanor', 'crime', 'charged', 'police'),
				'children' => array(
					'dui-dwi'           => 'DUI / DWI',
					'felony-crime'      => 'Felony Crime',
					'juvenile-law'      => 'Juvenile Law',
					'drug-crime'        => 'Drug Crime',
					'white-collar'      => 'White-Collar Crime',
					'traffic-tickets'   => 'Speeding / Traffic Tickets',
					'warrants'          => 'Warrants & Criminal Charges',
				),
			),
			'personal-injury' => array(
				'name'     => 'Personal Injury',
				'keywords' => array('injury', 'injured', 'accident', 'crash', 'negligence', 'pain', 'hurt', 'malpractice'),
				'children' => array(
					'car-accidents'      => 'Car Accidents',
					'medical-malpractice'=> 'Medical Malpractice',
					'brain-injury'       => 'Brain Injury',
					'wrongful-death'     => 'Wrongful Death',
					'slip-and-fall'      => 'Slip & Fall',
				),
			),
			'business-law' => array(
				'name'     => 'Business',
				'keywords' => array('business', 'company', 'partner', 'partnership', 'contract', 'llc', 'corporation', 'startup'),
				'children' => array(
					'business-contracts'    => 'Business Contracts',
					'llc'                   => 'LLC',
					'corporate'             => 'Corporate',
					'mergers-acquisitions'  => 'Mergers & Acquisitions',
					'franchising'           => 'Franchising',
					'small-business-license'=> 'Small Business License',
				),
			),
			'real-estate' => array(
				'name'     => 'Real Estate',
				'keywords' => array('property', 'lease', 'landlord', 'tenant', 'rent', 'eviction', 'house', 'real estate', 'zoning', 'mortgage'),
				'children' => array(
					'landlord-tenant'         => 'Landlord & Tenant',
					'residential-property'    => 'Residential Property',
					'real-estate-zoning'      => 'Real Estate Zoning',
				),
			),
			'employment' => array(
				'name'     => 'Employment',
				'keywords' => array('fired', 'employer', 'employee', 'wages', 'overtime', 'discrimination', 'harassment', 'workplace', 'unemployment'),
				'children' => array(
					'discrimination'        => 'Workplace Discrimination',
					'employee-benefits'     => 'Employee Benefits',
					'sexual-harassment'     => 'Sexual Harassment',
					'workers-comp'          => 'Workers Compensation',
					'wrongful-termination'  => 'Wrongful Termination',
				),
			),
			'bankruptcy-debt' => array(
				'name'     => 'Bankruptcy & Debt',
				'keywords' => array('debt', 'bankruptcy', 'chapter 7', 'chapter 13', 'creditor', 'collections', 'foreclosure', 'repossession'),
				'children' => array(
					'chapter-7'        => 'Chapter 7 Bankruptcy',
					'chapter-11'       => 'Chapter 11 Bankruptcy',
					'chapter-13'       => 'Chapter 13 Bankruptcy',
					'debt-settlement'  => 'Debt Settlement',
					'foreclosure'      => 'Foreclosure',
				),
			),
			'immigration' => array(
				'name'     => 'Immigration',
				'keywords' => array('visa', 'green card', 'immigration', 'deportation', 'asylum', 'citizenship', 'i-485', 'h-1b', 'h1b', 'k-1', 'k1'),
				'children' => array(
					'deportation'         => 'Deportation',
					'form-i485'           => 'Form I-485',
					'green-cards'         => 'Green Cards',
					'h1b'                 => 'H-1B Visas',
					'k1'                  => 'K-1 Fiancé Visa',
					'marriage-green-card' => 'Marriage-Based Green Card',
					'us-citizenship'      => 'US Citizenship',
				),
			),
			'wills-estates' => array(
				'name'     => 'Wills & Estates',
				'keywords' => array('will', 'estate', 'probate', 'trust', 'inheritance', 'beneficiary', 'power of attorney', 'elder', 'guardianship'),
				'children' => array(
					'probate'           => 'Probate',
					'trusts'            => 'Trusts',
					'power-of-attorney' => 'Power of Attorney',
					'estate-planning'   => 'Estate Planning',
					'elder-law'         => 'Elder Law',
				),
			),
			'tax-law' => array(
				'name'     => 'Tax Law',
				'keywords' => array('tax', 'irs', 'audit', 'taxes', 'deduction', 'gift tax', 'estate tax'),
				'children' => array(
					'gift-tax'           => 'Gift Tax',
					'small-business-tax' => 'Small Business Tax',
					'tax-return'         => 'Tax Return',
					'tax-planning'       => 'Taxes & Estate Planning',
				),
			),
			'lawsuits-disputes' => array(
				'name'     => 'Lawsuits & Disputes',
				'keywords' => array('lawsuit', 'sue', 'sued', 'litigation', 'consumer', 'lemon', 'small claims', 'breach'),
				'children' => array(
					'consumer-protection'  => 'Consumer Protection',
					'lemon-law'            => 'Lemon Law',
					'litigation'           => 'Litigation',
					'professional-ethics'  => 'Professional Ethics',
				),
			),
			'civil-rights' => array(
				'name'     => 'Civil Rights',
				'keywords' => array('civil rights', 'discrimination', 'free speech', 'police misconduct'),
				'children' => array(),
			),
			'intellectual-property' => array(
				'name'     => 'Intellectual Property',
				'keywords' => array('copyright', 'trademark', 'patent', 'intellectual property', 'ip'),
				'children' => array(),
			),
			'internet-law' => array(
				'name'     => 'Internet Law',
				'keywords' => array('internet', 'online', 'website', 'social media', 'defamation', 'privacy', 'data breach'),
				'children' => array(),
			),
			'education-law' => array(
				'name'     => 'Education Law',
				'keywords' => array('school', 'student', 'iep', 'special education', 'university', 'college'),
				'children' => array(),
			),
			'general' => array(
				'name'     => 'General Practice',
				'keywords' => array(),
				'children' => array(),
			),
		);
	}

	/**
	 * The default Legal Insights blog categories. Created on activation /
	 * migration; safe to re-run because we only add categories that are missing.
	 *
	 * @return array<string, string>
	 */
	public static function blog_category_seed(): array {
		return array(
			'texas-law-updates'           => 'Texas Law Updates',
			'court-bar-news'              => 'Texas Court & Bar News',
			'practice-spotlights'         => 'Practice Spotlights',
			'client-guides'               => 'Client Guides',
			'case-studies'                => 'Case Studies',
			'tips-for-attorneys'          => 'Tips for Attorneys',
			'legal-marketing'             => 'Legal Marketing',
			'practice-management'         => 'Practice Management',
			'ethics-professional-responsibility' => 'Ethics & Professional Responsibility',
			'tech-legal-ops'              => 'Tech & Legal Ops',
			'pro-bono-access-to-justice'  => 'Pro Bono & Access to Justice',
		);
	}

	/**
	 * Score a question's text against each topic's keyword bag and return the
	 * single best-matching topic slug. Falls back to `general` when nothing
	 * scores. Operators can still override via the form's manual dropdown.
	 */
	public static function autocategorize_question(string $title, string $body): string {
		$haystack = strtolower($title . ' ' . $body);
		$best     = 'general';
		$best_score = 0;

		foreach (self::legal_topic_seed() as $slug => $topic) {
			$score = 0;
			$bag = (array) ($topic['keywords'] ?? array());
			foreach ($bag as $kw) {
				$kw = trim(strtolower((string) $kw));
				if ('' === $kw) {
					continue;
				}
				if (false !== strpos($haystack, $kw)) {
					$score += 2;
				}
			}
			// Subtopic names also count as keywords (single-word match boost).
			foreach ((array) ($topic['children'] ?? array()) as $child_slug => $child_label) {
				$needle = strtolower(str_replace('-', ' ', $child_slug));
				if ($needle && false !== strpos($haystack, $needle)) {
					$score += 3;
				}
			}
			if ($score > $best_score) {
				$best_score = $score;
				$best = $slug;
			}
		}
		return $best;
	}

	/**
	 * Resolve the WP_Term for a topic slug. If the slug is part of the seed
	 * library but the term hasn't been provisioned yet (e.g. install was
	 * deployed before the legal-topic migration ran), the term is created
	 * lazily so callers always get a valid taxonomy term back.
	 */
	public static function legal_topic_term(string $slug): ?WP_Term {
		$term = get_term_by('slug', $slug, 'txla_legal_topic');
		if ($term instanceof WP_Term) {
			return $term;
		}
		if (! taxonomy_exists('txla_legal_topic')) {
			return null;
		}
		$seed = self::legal_topic_seed();
		if (! isset($seed[$slug])) {
			// Also try matching against subtopic slugs.
			foreach ($seed as $parent_slug => $parent_topic) {
				if (isset($parent_topic['children'][$slug])) {
					$parent_term = get_term_by('slug', $parent_slug, 'txla_legal_topic');
					$parent_id   = $parent_term instanceof WP_Term ? (int) $parent_term->term_id : 0;
					if (! $parent_id) {
						$inserted_parent = wp_insert_term((string) $parent_topic['name'], 'txla_legal_topic', array('slug' => $parent_slug));
						if (is_wp_error($inserted_parent)) {
							return null;
						}
						$parent_id = (int) $inserted_parent['term_id'];
					}
					$inserted = wp_insert_term((string) $parent_topic['children'][$slug], 'txla_legal_topic', array(
						'slug'   => $slug,
						'parent' => $parent_id,
					));
					if (is_wp_error($inserted)) {
						return null;
					}
					$new = get_term((int) $inserted['term_id'], 'txla_legal_topic');
					return $new instanceof WP_Term ? $new : null;
				}
			}
			return null;
		}
		$inserted = wp_insert_term((string) $seed[$slug]['name'], 'txla_legal_topic', array('slug' => $slug));
		if (is_wp_error($inserted)) {
			return null;
		}
		$new = get_term((int) $inserted['term_id'], 'txla_legal_topic');
		return $new instanceof WP_Term ? $new : null;
	}

	/**
	 * Build a flat dropdown-friendly list of all topics + subtopics with
	 * indentation used by the Ask form's <select>.
	 *
	 * @return array<int, array{value:string, label:string}>
	 */
	public static function legal_topic_options(): array {
		$out = array();
		foreach (self::legal_topic_seed() as $slug => $topic) {
			$out[] = array('value' => $slug, 'label' => (string) $topic['name']);
			foreach ((array) ($topic['children'] ?? array()) as $child_slug => $child_label) {
				$out[] = array(
					'value' => $child_slug,
					'label' => '— ' . (string) $child_label,
				);
			}
		}
		return $out;
	}

	/**
	 * Resume / vita meta keys used by subscribed attorneys to enrich their
	 * profile. Each value is stored as a JSON array under the given meta key.
	 */
	public static function attorney_resume_sections(): array {
		return array(
			'work_experience' => array(
				'label'  => __('Work Experience', 'tx-law-advisor'),
				'fields' => array('year_start', 'year_end', 'title', 'organization', 'description'),
			),
			'honors' => array(
				'label'  => __('Honors', 'tx-law-advisor'),
				'fields' => array('year', 'title', 'organization'),
			),
			'associations' => array(
				'label'  => __('Associations', 'tx-law-advisor'),
				'fields' => array('year_start', 'year_end', 'title', 'organization', 'description'),
			),
			'education' => array(
				'label'  => __('Education', 'tx-law-advisor'),
				'fields' => array('year', 'organization', 'degree'),
			),
			'publications' => array(
				'label'  => __('Publications', 'tx-law-advisor'),
				'fields' => array('year', 'organization', 'title', 'url'),
			),
		);
	}

	/**
	 * Hydrate a single resume section to a normalized array. Each row is
	 * sanitized + truncated to the configured fields.
	 *
	 * @return array<int, array<string,string>>
	 */
	public static function get_attorney_resume_section(int $post_id, string $section): array {
		$sections = self::attorney_resume_sections();
		if (! isset($sections[$section])) {
			return array();
		}
		$raw = (string) get_post_meta($post_id, 'txla_' . $section, true);
		if ('' === $raw) {
			return array();
		}
		$decoded = json_decode($raw, true);
		if (! is_array($decoded)) {
			return array();
		}

		$fields = $sections[$section]['fields'];
		$rows = array();
		foreach ($decoded as $row) {
			if (! is_array($row)) {
				continue;
			}
			$clean = array();
			foreach ($fields as $f) {
				$clean[$f] = isset($row[$f]) ? (string) $row[$f] : '';
			}
			// Skip fully empty rows.
			$has_any = false;
			foreach ($clean as $val) {
				if ('' !== trim($val)) { $has_any = true; break; }
			}
			if ($has_any) {
				$rows[] = $clean;
			}
		}
		return $rows;
	}

	public static function set_attorney_resume_section(int $post_id, string $section, array $rows): void {
		$sections = self::attorney_resume_sections();
		if (! isset($sections[$section])) {
			return;
		}
		$fields = $sections[$section]['fields'];
		$clean = array();
		foreach ($rows as $row) {
			if (! is_array($row)) continue;
			$record = array();
			foreach ($fields as $f) {
				$value = isset($row[$f]) ? (string) $row[$f] : '';
				if ('description' === $f) {
					$record[$f] = wp_kses_post($value);
				} elseif ('url' === $f) {
					$record[$f] = esc_url_raw($value);
				} else {
					$record[$f] = sanitize_text_field($value);
				}
			}
			$has_any = false;
			foreach ($record as $val) {
				if ('' !== trim((string) $val)) { $has_any = true; break; }
			}
			if ($has_any) {
				$clean[] = $record;
			}
		}
		update_post_meta($post_id, 'txla_' . $section, wp_json_encode($clean));
	}

	/**
	 * Build a clean, display-ready postal address for an attorney post from
	 * the discrete meta fields (`full_address`, `city`, `state`, `postal_code`).
	 *
	 * The returned string is plain text (newlines between street line and the
	 * city/state/zip line) so callers can decide whether to emit `<br>` or use
	 * `nl2br()`. If the city/state/zip line already appears verbatim inside the
	 * street line (legacy single-string imports), it is suppressed to avoid
	 * duplication.
	 */
	public static function compose_full_address(int $post_id): string {
		$street = trim((string) get_post_meta($post_id, 'full_address', true));
		$city   = trim((string) get_post_meta($post_id, 'city', true));
		$state  = strtoupper(trim((string) get_post_meta($post_id, 'state', true)));
		$zip    = trim((string) get_post_meta($post_id, 'postal_code', true));

		$state_zip = trim($state . ' ' . $zip);
		$bits = array();
		if ('' !== $city) {
			$bits[] = $city;
		}
		if ('' !== $state_zip) {
			$bits[] = $state_zip;
		}
		$city_line = implode(', ', $bits);

		if ('' !== $city_line && '' !== $street) {
			// Skip the city/state/zip line if it's already embedded in the street.
			if (false !== stripos($street, $city_line)) {
				return $street;
			}
			// Also catch the inverse "city, state zip" being in the street.
			if ($city && false !== stripos($street, $city) && $state_zip && false !== stripos($street, $state_zip)) {
				return $street;
			}
			return $street . "\n" . $city_line;
		}

		return $street !== '' ? $street : $city_line;
	}

	/**
	 * Resolve a normalized "city, ST" string for a user (registration captures
	 * txla_city + txla_state for Normal members and Attorneys).
	 */
	public static function user_location_label(int $user_id): string {
		$city  = (string) get_user_meta($user_id, 'txla_city', true);
		$state = (string) get_user_meta($user_id, 'txla_state', true);
		$bits = array_filter(array($city, strtoupper($state)));
		return implode(', ', $bits);
	}

	/**
	 * Allowed reasons for reporting an abusive/inappropriate review. Keep keys
	 * stable — they are stored as the report row's `reason` column.
	 *
	 * @return array<string,string>
	 */
	public static function review_report_reasons(): array {
		return array(
			'spam'              => __('Spam or commercial advertising', 'tx-law-advisor'),
			'fake'              => __('Fake review / never a client', 'tx-law-advisor'),
			'inappropriate'     => __('Profanity or inappropriate language', 'tx-law-advisor'),
			'harassment'        => __('Harassment or personal attack', 'tx-law-advisor'),
			'hate_speech'       => __('Hate speech or discrimination', 'tx-law-advisor'),
			'misinformation'    => __('False or misleading information', 'tx-law-advisor'),
			'conflict'          => __('Posted by a competitor / conflict of interest', 'tx-law-advisor'),
			'privacy'           => __('Reveals private/confidential information (PII)', 'tx-law-advisor'),
			'off_topic'         => __('Off-topic / unrelated to legal services', 'tx-law-advisor'),
			'other'             => __('Other (please describe)', 'tx-law-advisor'),
		);
	}
}
