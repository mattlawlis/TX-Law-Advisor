<?php
/**
 * Plugin Name: TX Law Advisor
 * Plugin URI: https://txlawadvisor.com
 * Description: GeoDirectory-style attorney directory with claim verification, Stripe billing, reviews, ads, and exact-schema CSV import.
 * Version: 1.3.0
 * Author: Lawless Media Ltd
 * Author URI: https://txlawadvisor.com
 * Text Domain: tx-law-advisor
 * Requires PHP: 8.0
 * Requires at least: 6.4
 */

if (! defined('ABSPATH')) {
	exit;
}

define('TXLA_VERSION', '1.3.0');
define('TXLA_FILE', __FILE__);
define('TXLA_PATH', plugin_dir_path(__FILE__));
define('TXLA_URL', plugin_dir_url(__FILE__));

if (file_exists(TXLA_PATH . 'vendor/autoload.php')) {
	require_once TXLA_PATH . 'vendor/autoload.php';
}

require_once TXLA_PATH . 'includes/class-txla-install.php';
require_once TXLA_PATH . 'includes/class-txla-utils.php';
require_once TXLA_PATH . 'includes/class-txla-importer.php';
require_once TXLA_PATH . 'includes/class-txla-billing.php';
require_once TXLA_PATH . 'includes/class-txla-inquiry.php';
require_once TXLA_PATH . 'includes/class-txla-seo.php';
require_once TXLA_PATH . 'includes/class-txla-qa.php';
require_once TXLA_PATH . 'includes/class-txla-messaging.php';
require_once TXLA_PATH . 'includes/class-txla-endorsements.php';
require_once TXLA_PATH . 'includes/class-txla-favorites.php';
require_once TXLA_PATH . 'includes/class-txla-forum.php';
require_once TXLA_PATH . 'includes/class-txla-rest.php';
require_once TXLA_PATH . 'includes/class-txla-plugin.php';

if (defined('WP_CLI') && WP_CLI) {
	require_once TXLA_PATH . 'includes/class-txla-cli.php';
}

register_activation_hook(TXLA_FILE, array('TXLA_Install', 'activate'));
register_deactivation_hook(TXLA_FILE, array('TXLA_Install', 'deactivate'));

function txla() {
	static $plugin = null;

	if (null === $plugin) {
		$plugin = new TXLA_Plugin();
	}

	return $plugin;
}

txla()->boot();
