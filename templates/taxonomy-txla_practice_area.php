<?php
if (! defined('ABSPATH')) {
	exit;
}

wp_enqueue_style('txla-frontend');
wp_enqueue_script('txla-frontend');

get_header();

$term      = get_queried_object();
$term_name = $term && isset($term->name) ? (string) $term->name : __('Practice Area', 'tx-law-advisor');
$term_slug = $term && isset($term->slug) ? (string) $term->slug : '';
$term_desc = $term && isset($term->description) && $term->description
	? (string) $term->description
	: __('Browse attorneys filtered to this practice area. Featured attorneys remain pinned to the top of results.', 'tx-law-advisor');
$term_icon = $term && isset($term->term_id) ? (string) get_term_meta((int) $term->term_id, 'txla_icon_url', true) : '';
?>

<main class="txla-taxonomy-shell">
	<div class="txla-profile-hero">
		<div>
			<p class="txla-eyebrow"><?php esc_html_e('Practice Area', 'tx-law-advisor'); ?></p>
			<h1><?php echo esc_html($term_name); ?></h1>
			<p><?php echo esc_html($term_desc); ?></p>
		</div>
		<?php if ($term_icon) : ?>
			<div>
				<img class="txla-profile-logo" src="<?php echo esc_url($term_icon); ?>" alt="" />
			</div>
		<?php endif; ?>
	</div>

	<?php
	echo do_shortcode( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		sprintf(
			'[txla_directory practice_area="%s" title="%s"]',
			esc_attr($term_slug),
			esc_attr(sprintf(
				/* translators: %s practice area name */
				__('%s Attorneys', 'tx-law-advisor'),
				$term_name
			))
		)
	);
	?>
</main>

<?php
get_footer();
