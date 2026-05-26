<?php
/**
 * TX Law Advisor — theme bootstrap
 */

if (! defined('ABSPATH')) {
	exit;
}

define('TXLA_THEME_VERSION', '1.0.4');
define('TXLA_THEME_DIR', trailingslashit(get_stylesheet_directory()));
define('TXLA_THEME_URL', trailingslashit(get_stylesheet_directory_uri()));
// Tells the plugin not to render its own floating disclaimer bar — this theme
// renders the disclaimer copy inline inside the site footer instead.
define('TXLA_THEME_RENDERS_DISCLAIMER', true);

require_once TXLA_THEME_DIR . 'inc/class-txla-theme.php';
require_once TXLA_THEME_DIR . 'inc/class-txla-theme-pages.php';
require_once TXLA_THEME_DIR . 'inc/template-tags.php';

TXLA_Theme::instance()->boot();
