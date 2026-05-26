<?php
/**
 * Auto-create the four required customer pages and wire them into the plugin
 * settings + a starter primary menu. Idempotent: safe to run on every activation.
 */

if (! defined('ABSPATH')) {
	exit;
}

final class TXLA_Theme_Pages {
	/**
	 * Slug => [Title, Shortcode, Setting key, Menu label, Legal flag]
	 *
	 * Legal flag entries also surface in the Footer Legal nav (created when the operator
	 * never wires it up by hand).
	 */
	public static function map(): array {
		return array(
			'directory' => array(
				'title'    => __('Directory', 'tx-law-advisor-theme'),
				'content'  => "[txla_directory]",
				'setting'  => null,
				'menu'     => __('Find an Attorney', 'tx-law-advisor-theme'),
				'is_front' => true,
			),
			'account' => array(
				'title'   => __('Account', 'tx-law-advisor-theme'),
				'content' => "[txla_account_dashboard]",
				'setting' => 'account_page_id',
				'menu'    => __('Account', 'tx-law-advisor-theme'),
			),
			'login' => array(
				'title'   => __('Login', 'tx-law-advisor-theme'),
				'content' => "[txla_login]",
				'setting' => 'login_page_id',
				'menu'    => __('Login', 'tx-law-advisor-theme'),
			),
			'register' => array(
				'title'   => __('Register Your Firm', 'tx-law-advisor-theme'),
				'content' => "[txla_register]",
				'setting' => 'register_page_id',
				'menu'    => __('List Your Firm', 'tx-law-advisor-theme'),
			),
			'claim' => array(
				'title'   => __('Claim Your Profile', 'tx-law-advisor-theme'),
				'content' => "[txla_claim_search]",
				'setting' => 'claim_page_id',
				'menu'    => null,
			),
			'about' => array(
				'title'   => __('About TX Law Advisor', 'tx-law-advisor-theme'),
				'content' => self::about_content(),
				'setting' => null,
				'menu'    => __('About', 'tx-law-advisor-theme'),
			),
			'legal-disclaimer' => array(
				'title'   => __('Legal Disclaimer', 'tx-law-advisor-theme'),
				'content' => self::disclaimer_content(),
				'setting' => null,
				'menu'    => null,
				'legal'   => true,
			),
			'privacy-policy' => array(
				'title'        => __('Privacy Policy', 'tx-law-advisor-theme'),
				'content'      => self::privacy_content(),
				'setting'      => null,
				'menu'         => null,
				'legal'        => true,
				'wp_privacy'   => true, // also wire into Settings → Privacy
			),
			'terms-of-service' => array(
				'title'   => __('Terms of Service', 'tx-law-advisor-theme'),
				'content' => self::terms_content(),
				'setting' => null,
				'menu'    => null,
				'legal'   => true,
			),
		);
	}

	protected static function about_content(): string {
		return "<!-- wp:paragraph -->\n<p>TX Law Advisor is a curated directory of Texas attorneys built for the way real clients actually search for legal help — by location, by practice area, and by reputation. Every featured firm has been individually verified by our team, and every site review is moderated before it appears.</p>\n<!-- /wp:paragraph -->\n\n<!-- wp:heading -->\n<h2>How profiles are sourced</h2>\n<!-- /wp:heading -->\n\n<!-- wp:paragraph -->\n<p>The base directory is seeded from publicly available Texas business listings. Attorneys and firms can claim their profile, submit credentials, and — once verified — manage their listing directly. Pro Spotlight subscribers get permanent featured placement, priority sort, and a dedicated badge surface.</p>\n<!-- /wp:paragraph -->\n\n<!-- wp:heading -->\n<h2>Verification standards</h2>\n<!-- /wp:heading -->\n\n<!-- wp:list -->\n<ul><li>Firms can claim and manage their listings only after credential verification and an active subscription.</li><li>Site reviews submitted by visitors are moderated before publication.</li><li>Texas Board Legal Specialization (TBLS) certifications shown as a \"Board Certified\" badge are admin-verified — not pulled automatically from a website.</li><li>The directory honors all Texas Disciplinary Rules of Professional Conduct on advertising, including Rule 7.04.</li></ul>\n<!-- /wp:list -->";
	}

	protected static function disclaimer_content(): string {
		return "<!-- wp:paragraph -->\n<p>This site is intended as legal advertising under the Texas Disciplinary Rules of Professional Conduct (Tex. Disciplinary R. Prof. Conduct 7.04). The selection of an attorney is an important decision and should not be based solely on advertisements. Past results do not guarantee future outcomes.</p>\n<!-- /wp:paragraph -->\n\n<!-- wp:heading -->\n<h2>No attorney-client relationship</h2>\n<!-- /wp:heading -->\n\n<!-- wp:paragraph -->\n<p>The information on this site is not legal advice. Submitting an inquiry through the directory does not create an attorney-client relationship and does not make any communication confidential. Do not send time-sensitive or sensitive case details to a firm through this directory until that firm has confirmed representation in writing.</p>\n<!-- /wp:paragraph -->\n\n<!-- wp:heading -->\n<h2>\"Specialist\" / \"Board Certified\"</h2>\n<!-- /wp:heading -->\n\n<!-- wp:paragraph -->\n<p>Attorneys may not advertise themselves as a \"specialist\" in a particular field of law unless they are certified by the Texas Board of Legal Specialization in that field. Where a profile indicates board certification, that certification is sourced from the attorney's claim and is the attorney's responsibility to substantiate. Members of the public can verify any TBLS certification at <a href=\"https://www.tbls.org/\">tbls.org</a>.</p>\n<!-- /wp:paragraph -->\n\n<!-- wp:heading -->\n<h2>Featured / paid placements</h2>\n<!-- /wp:heading -->\n\n<!-- wp:paragraph -->\n<p>\"Featured\" and \"Pro Spotlight\" placements are paid promotional positions. Inclusion as a featured firm is not an endorsement of that firm's services and does not imply that the firm is more qualified than non-featured attorneys in the directory.</p>\n<!-- /wp:paragraph -->";
	}

	protected static function privacy_content(): string {
		return "<!-- wp:paragraph -->\n<p>This Privacy Policy describes how TX Law Advisor collects, uses, and shares information when you use this directory.</p>\n<!-- /wp:paragraph -->\n\n<!-- wp:heading -->\n<h2>What we collect</h2>\n<!-- /wp:heading -->\n\n<!-- wp:list -->\n<ul><li><strong>Account information.</strong> When you register a firm account, we store your name, email, password (hashed), firm name, and (optionally) Texas Bar number.</li><li><strong>Inquiry submissions.</strong> When you submit an inquiry to a firm through a profile page, we store the contents of that inquiry along with your IP address and user-agent for fraud-prevention purposes.</li><li><strong>Analytics events.</strong> We log de-duplicated profile views and inquiry submissions per attorney profile. Visitor IPs and user-agents are NEVER stored in clear text in this analytics stream — they are hashed daily with a server-side salt.</li><li><strong>Cookies.</strong> We use a small number of cookies (or localStorage entries) for session, cookie-consent dismissal, and CSRF protection. We do not use behavioral advertising cookies.</li></ul>\n<!-- /wp:list -->\n\n<!-- wp:heading -->\n<h2>How we use it</h2>\n<!-- /wp:heading -->\n\n<!-- wp:list -->\n<ul><li>To deliver the directory experience and route inquiries to the firm you contacted.</li><li>To process subscription payments through Stripe (we do not store full payment card numbers on our servers).</li><li>To improve directory performance and surface the firms most likely to be helpful for your needs.</li><li>To meet legal obligations under the Texas Disciplinary Rules of Professional Conduct on attorney advertising.</li></ul>\n<!-- /wp:list -->\n\n<!-- wp:heading -->\n<h2>Sharing</h2>\n<!-- /wp:heading -->\n\n<!-- wp:paragraph -->\n<p>We share inquiry contents only with the specific attorney profile you submitted to. We never sell visitor data. We may share aggregated, non-identifying analytics with member firms (e.g. \"your profile received 84 views in October\") through their account dashboard.</p>\n<!-- /wp:paragraph -->\n\n<!-- wp:heading -->\n<h2>Your choices</h2>\n<!-- /wp:heading -->\n\n<!-- wp:list -->\n<ul><li>You can decline cookies through the consent banner on first visit. Declining limits some features but does not stop you from browsing the directory.</li><li>You can request deletion of your account and any inquiries you've submitted by emailing the operator.</li><li>If you are an attorney whose profile is in the directory and you'd like it removed, contact us — verified profile removals are processed within 7 days.</li></ul>\n<!-- /wp:list -->";
	}

	protected static function terms_content(): string {
		return "<!-- wp:paragraph -->\n<p>By using TX Law Advisor you agree to these Terms of Service. Please read them carefully.</p>\n<!-- /wp:paragraph -->\n\n<!-- wp:heading -->\n<h2>1. Directory purpose</h2>\n<!-- /wp:heading -->\n\n<!-- wp:paragraph -->\n<p>TX Law Advisor is a directory of Texas attorneys. It is not a law firm and does not provide legal services. Information on this site is not legal advice. Browsing this directory or contacting an attorney through this directory does not create an attorney-client relationship.</p>\n<!-- /wp:paragraph -->\n\n<!-- wp:heading -->\n<h2>2. Accounts &amp; subscriptions</h2>\n<!-- /wp:heading -->\n\n<!-- wp:paragraph -->\n<p>Attorneys may claim profiles by submitting credentials for verification. Profile editing is unlocked only after the claim is approved and an active subscription is in place. Subscriptions renew automatically until canceled. You can manage or cancel your subscription at any time through the Stripe Customer Portal linked from your account dashboard.</p>\n<!-- /wp:paragraph -->\n\n<!-- wp:heading -->\n<h2>3. Reviews</h2>\n<!-- /wp:heading -->\n\n<!-- wp:paragraph -->\n<p>Site reviews must be honest and based on first-hand experience with the firm. Reviews that are spam, defamatory, off-topic, or that violate the Texas Disciplinary Rules of Professional Conduct on testimonials may be moderated, edited, or removed.</p>\n<!-- /wp:paragraph -->\n\n<!-- wp:heading -->\n<h2>4. Attorney conduct</h2>\n<!-- /wp:heading -->\n\n<!-- wp:paragraph -->\n<p>Attorneys using this directory are responsible for ensuring their listings, advertising claims, and review responses comply with the Texas Disciplinary Rules of Professional Conduct. The operator may suspend or remove any profile that violates those rules.</p>\n<!-- /wp:paragraph -->\n\n<!-- wp:heading -->\n<h2>5. Disclaimer of warranties</h2>\n<!-- /wp:heading -->\n\n<!-- wp:paragraph -->\n<p>The directory is provided \"as is\" without warranties of any kind. The operator does not warrant the accuracy, completeness, or qualifications of any attorney listed. Verify all credentials directly with the State Bar of Texas before retaining any attorney.</p>\n<!-- /wp:paragraph -->\n\n<!-- wp:heading -->\n<h2>6. Limitation of liability</h2>\n<!-- /wp:heading -->\n\n<!-- wp:paragraph -->\n<p>To the maximum extent permitted by law, the operator is not liable for any indirect, incidental, or consequential damages arising from your use of this directory or any communication with a listed attorney.</p>\n<!-- /wp:paragraph -->\n\n<!-- wp:heading -->\n<h2>7. Changes</h2>\n<!-- /wp:heading -->\n\n<!-- wp:paragraph -->\n<p>We may update these terms from time to time. Material changes will be communicated through a notice on the directory and to subscribed firms by email.</p>\n<!-- /wp:paragraph -->";
	}

	public static function ensure_required_pages(): void {
		$plugin_settings_exist = function_exists('TXLA_Utils::option_key') || class_exists('TXLA_Utils');
		$plugin_settings = $plugin_settings_exist && class_exists('TXLA_Utils')
			? TXLA_Utils::get_settings()
			: array();

		foreach (self::map() as $slug => $info) {
			$page_id = self::get_or_create_page($slug, $info['title'], (string) $info['content']);

			if ($page_id && ! empty($info['setting']) && class_exists('TXLA_Utils')) {
				$plugin_settings[$info['setting']] = $page_id;
			}

			if (! empty($info['is_front']) && $page_id) {
				update_option('show_on_front', 'page');
				update_option('page_on_front', $page_id);
			}

			// Wire the WordPress core "privacy policy page" pointer when the operator
			// hasn't already chosen one — this enables the get_privacy_policy_url() lookup
			// the cookie banner uses.
			if (! empty($info['wp_privacy']) && $page_id && ! get_option('wp_page_for_privacy_policy')) {
				update_option('wp_page_for_privacy_policy', $page_id);
			}
		}

		if ($plugin_settings_exist && class_exists('TXLA_Utils')) {
			TXLA_Utils::update_settings($plugin_settings);
		}
	}

	protected static function get_or_create_page(string $slug, string $title, string $content): int {
		$existing = get_page_by_path($slug);
		if ($existing instanceof WP_Post) {
			return (int) $existing->ID;
		}

		// Check by title fallback.
		$found = get_posts(array(
			'post_type'   => 'page',
			'title'       => $title,
			'numberposts' => 1,
			'fields'      => 'ids',
			'post_status' => 'any',
		));
		if (! empty($found)) {
			return (int) $found[0];
		}

		$id = wp_insert_post(array(
			'post_title'   => $title,
			'post_name'    => $slug,
			'post_status'  => 'publish',
			'post_type'    => 'page',
			'post_content' => $content,
		), true);

		return is_wp_error($id) ? 0 : (int) $id;
	}

	/**
	 * Build a starter Primary nav (directory, account, register) AND a Legal nav
	 * (disclaimer, privacy, terms) — only if the operator hasn't already wired them up.
	 */
	public static function ensure_primary_menu(): void {
		$locations = get_theme_mod('nav_menu_locations', array());

		// Primary
		if (empty($locations['primary']) || ! wp_get_nav_menu_object($locations['primary'])) {
			$menu_id = self::seed_menu(
				__('Primary', 'tx-law-advisor-theme'),
				static function ($info) {
					return ! empty($info['menu']);
				}
			);
			if ($menu_id) {
				$locations['primary'] = $menu_id;
			}
		}

		// Legal (footer)
		if (empty($locations['legal']) || ! wp_get_nav_menu_object($locations['legal'])) {
			$menu_id = self::seed_menu(
				__('Legal', 'tx-law-advisor-theme'),
				static function ($info) {
					return ! empty($info['legal']);
				},
				static function ($info) {
					// Use the page title (not the optional menu label) for legal links.
					return (string) $info['title'];
				}
			);
			if ($menu_id) {
				$locations['legal'] = $menu_id;
			}
		}

		set_theme_mod('nav_menu_locations', $locations);
	}

	/**
	 * Create or look up a nav menu, then populate it from the page map (filtered by the
	 * provided callback). Skips any menu that already has manually-added items.
	 */
	protected static function seed_menu(string $menu_name, callable $filter, ?callable $label_fn = null): int {
		$menu    = wp_get_nav_menu_object($menu_name);
		$menu_id = $menu ? (int) $menu->term_id : (int) wp_create_nav_menu($menu_name);

		if (! $menu_id || is_wp_error($menu_id)) {
			return 0;
		}

		$existing = wp_get_nav_menu_items($menu_id);
		if (is_array($existing) && ! empty($existing)) {
			return $menu_id;
		}

		foreach (self::map() as $slug => $info) {
			if (! $filter($info)) {
				continue;
			}
			$page = get_page_by_path($slug);
			if (! $page instanceof WP_Post) {
				continue;
			}

			$title = $label_fn ? (string) $label_fn($info) : (string) ($info['menu'] ?? $info['title']);

			wp_update_nav_menu_item($menu_id, 0, array(
				'menu-item-title'     => $title,
				'menu-item-object'    => 'page',
				'menu-item-object-id' => (int) $page->ID,
				'menu-item-type'      => 'post_type',
				'menu-item-status'    => 'publish',
			));
		}

		return $menu_id;
	}
}
