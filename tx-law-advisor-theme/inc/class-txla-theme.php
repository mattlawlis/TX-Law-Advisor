<?php
/**
 * Main theme class — supports, menus, asset pipeline, body classes.
 */

if (! defined('ABSPATH')) {
	exit;
}

final class TXLA_Theme {
	protected static ?TXLA_Theme $instance = null;

	public static function instance(): TXLA_Theme {
		if (null === self::$instance) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	public function boot(): void {
		add_action('after_setup_theme',   array($this, 'setup'));
		add_action('after_setup_theme',   array($this, 'register_menus'));
		add_action('wp_enqueue_scripts',  array($this, 'enqueue_frontend'), 50);
		add_action('enqueue_block_editor_assets', array($this, 'enqueue_editor'));
		add_action('after_switch_theme',  array($this, 'on_activate'));
		add_filter('body_class',          array($this, 'body_class'));
		add_filter('show_admin_bar',      array($this, 'admin_bar_visibility'));
		add_filter('nav_menu_css_class',  array($this, 'nav_item_class'), 10, 4);
		add_action('wp_head',             array($this, 'preload_fonts'), 2);
	}

	public function setup(): void {
		load_theme_textdomain('tx-law-advisor-theme', TXLA_THEME_DIR . 'languages');

		add_theme_support('title-tag');
		add_theme_support('post-thumbnails');
		add_theme_support('automatic-feed-links');
		add_theme_support('html5', array(
			'comment-list', 'comment-form', 'search-form', 'gallery', 'caption', 'style', 'script', 'navigation-widgets',
		));
		add_theme_support('responsive-embeds');
		add_theme_support('align-wide');
		add_theme_support('editor-styles');
		add_theme_support('wp-block-styles');
		add_theme_support('custom-logo', array(
			'height'      => 80,
			'width'       => 320,
			'flex-height' => true,
			'flex-width'  => true,
		));

		add_editor_style('assets/css/editor.css');

		set_post_thumbnail_size(1200, 720, true);
		add_image_size('txla-card', 720, 480, true);
		add_image_size('txla-hero', 1600, 900, true);
	}

	public function register_menus(): void {
		register_nav_menus(array(
			'primary'   => __('Primary Navigation', 'tx-law-advisor-theme'),
			'footer'    => __('Footer Navigation', 'tx-law-advisor-theme'),
			'legal'     => __('Footer Legal Links', 'tx-law-advisor-theme'),
		));
	}

	public function enqueue_frontend(): void {
		wp_enqueue_style(
			'txla-theme',
			TXLA_THEME_URL . 'assets/css/theme.css',
			array(),
			TXLA_THEME_VERSION
		);

		// Bridge stylesheet — depends on the plugin stylesheet so it loads after.
		// If the plugin isn't active, this still loads on its own and just tunes
		// the design tokens harmlessly.
		wp_enqueue_style(
			'txla-theme-bridge',
			TXLA_THEME_URL . 'assets/css/plugin-bridge.css',
			array('txla-frontend'),
			TXLA_THEME_VERSION
		);

		wp_enqueue_script(
			'txla-theme',
			TXLA_THEME_URL . 'assets/js/theme.js',
			array(),
			TXLA_THEME_VERSION,
			true
		);

		if (is_singular() && comments_open() && get_option('thread_comments')) {
			wp_enqueue_script('comment-reply');
		}
	}

	public function enqueue_editor(): void {
		wp_enqueue_style(
			'txla-theme-editor',
			TXLA_THEME_URL . 'assets/css/editor.css',
			array(),
			TXLA_THEME_VERSION
		);
	}

	public function on_activate(): void {
		if (class_exists('TXLA_Theme_Pages')) {
			TXLA_Theme_Pages::ensure_required_pages();
			TXLA_Theme_Pages::ensure_primary_menu();
		}

		flush_rewrite_rules();
	}

	public function body_class(array $classes): array {
		$classes[] = 'tx-theme';

		if (is_user_logged_in() && ! current_user_can('manage_options')) {
			$classes[] = 'tx-customer';
		}

		if (function_exists('txla')) {
			$classes[] = 'tx-has-plugin';
		}

		return $classes;
	}

	/**
	 * Hide the WP toolbar for non-admins on the front-end. Customers should never
	 * see it in this branded experience.
	 */
	public function admin_bar_visibility(bool $show): bool {
		if (is_admin()) {
			return $show;
		}

		if (is_user_logged_in() && ! current_user_can('manage_options')) {
			return false;
		}

		return $show;
	}

	/**
	 * Hooks into wp_nav_menu to inject our own item classes for the primary nav.
	 */
	public function nav_item_class($classes, $item, $args, $depth) {
		if (! is_array($classes)) {
			return $classes;
		}

		if (isset($args->theme_location) && 'primary' === $args->theme_location) {
			$classes[] = 'tx-nav-item';
			if (in_array('current-menu-item', $classes, true) || in_array('current_page_item', $classes, true)) {
				$classes[] = 'is-active';
			}
		}

		return $classes;
	}

	/**
	 * Preconnect + preload critical fonts so first paint isn't delayed.
	 */
	public function preload_fonts(): void {
		$light    = TXLA_THEME_URL . 'assets/fonts/DeLaPaz-Light.otf';
		$semibold = TXLA_THEME_URL . 'assets/fonts/DeLaPaz-SemiBold.otf';

		printf(
			"<link rel=\"preload\" as=\"font\" href=\"%s\" type=\"font/otf\" crossorigin=\"anonymous\">\n",
			esc_url($light)
		);
		printf(
			"<link rel=\"preload\" as=\"font\" href=\"%s\" type=\"font/otf\" crossorigin=\"anonymous\">\n",
			esc_url($semibold)
		);
	}
}
