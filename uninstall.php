<?php
/**
 * TX Law Advisor — uninstaller
 *
 * Runs once when the plugin is deleted (NOT deactivated) from the WP plugins screen.
 * Only removes data when the operator has explicitly opted in via Settings → General → "Delete data on uninstall".
 * Otherwise leaves all CPTs, terms, options, custom tables, and roles untouched so a re-install is non-destructive.
 */

if (! defined('WP_UNINSTALL_PLUGIN')) {
	exit;
}

global $wpdb;

$option_key = 'txla_settings';
$settings   = get_option($option_key, array());
$settings   = is_array($settings) ? $settings : array();

if (empty($settings['delete_data_on_uninstall'])) {
	return;
}

// 1. Custom DB tables.
$tables = array(
	$wpdb->prefix . 'txla_orders',
	$wpdb->prefix . 'txla_import_logs',
	$wpdb->prefix . 'txla_webhook_logs',
	$wpdb->prefix . 'txla_review_reports',
	$wpdb->prefix . 'txla_messages',
	$wpdb->prefix . 'txla_endorsements',
	$wpdb->prefix . 'txla_favorites',
);
foreach ($tables as $table) {
	$wpdb->query("DROP TABLE IF EXISTS `{$table}`"); // phpcs:ignore WordPress.DB
}

// 2. CPT posts (attorneys + ads + legal questions) and their meta/term relationships.
$post_ids = $wpdb->get_col(
	$wpdb->prepare(
		"SELECT ID FROM {$wpdb->posts} WHERE post_type IN (%s, %s, %s)",
		'txla_attorney',
		'txla_ad',
		'txla_question'
	)
);
foreach ((array) $post_ids as $post_id) {
	wp_delete_post((int) $post_id, true);
}

// 3. Custom taxonomy terms (practice areas + legal topics).
foreach (array('txla_practice_area', 'txla_legal_topic') as $tax) {
	$term_ids = get_terms(array(
		'taxonomy'   => $tax,
		'fields'     => 'ids',
		'hide_empty' => false,
	));
	if (! is_wp_error($term_ids)) {
		foreach ($term_ids as $term_id) {
			wp_delete_term((int) $term_id, $tax);
		}
	}
}

// 4. Site-review comments + Q&A answer comments (left orphaned by step 2 if any survived).
$comment_ids = $wpdb->get_col(
	$wpdb->prepare(
		"SELECT comment_ID FROM {$wpdb->comments} WHERE comment_type IN (%s, %s)",
		'txla_review',
		'txla_answer'
	)
);
foreach ((array) $comment_ids as $comment_id) {
	wp_delete_comment((int) $comment_id, true);
}

// 5. Per-user meta keys.
$user_meta_keys = array(
	'stripe_customer_id',
	'stripe_subscription_id',
	'txla_subscription_status',
	'txla_bar_number',
	'txla_firm_name',
	'txla_registered_at',
	'txla_email_verified',
	'txla_email_verify_hash',
	'txla_email_verify_sent_at',
	'txla_account_type',
	'txla_city',
	'txla_state',
);
foreach ($user_meta_keys as $key) {
	delete_metadata('user', 0, $key, '', true);
}

// 6. Plugin options & transients.
delete_option($option_key);
$wpdb->query(
	$wpdb->prepare(
		"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s",
		'_transient_txla_%',
		'_transient_timeout_txla_%',
		'_site_transient_txla_%',
		'_site_transient_timeout_txla_%'
	)
);

// 7. Scheduled cron events.
$crons = array('txla_download_remote_media', 'txla_prune_webhook_logs', 'txla_prune_profile_events');
foreach ($crons as $hook) {
	$timestamp = wp_next_scheduled($hook);
	while ($timestamp) {
		wp_unschedule_event($timestamp, $hook);
		$timestamp = wp_next_scheduled($hook);
	}
	wp_clear_scheduled_hook($hook);
}

// 8. Custom roles + admin caps.
remove_role('txla_attorney_owner');
remove_role('txla_member');

$admin_role = get_role('administrator');
if ($admin_role) {
	$caps = array(
		'txla_manage_directory',
		'txla_manage_claims',
		'txla_manage_imports',
		'txla_manage_payments',
		'txla_manage_ads',
		'txla_review_credentials',
		'txla_manage_settings',
	);
	foreach ($caps as $cap) {
		$admin_role->remove_cap($cap);
	}
}

// 9. Private credential uploads on disk.
$upload = wp_upload_dir();
$dir    = trailingslashit($upload['basedir']) . 'txla-private';
if (is_dir($dir)) {
	$files = glob(trailingslashit($dir) . '*');
	foreach ((array) $files as $file) {
		if (is_file($file)) {
			@unlink($file);
		}
	}
	@rmdir($dir);
}

// Note: imported logo/photo attachments (Media Library entries) are deliberately left in place.
// They may be referenced by other content; drop them manually from Media if undesired.
