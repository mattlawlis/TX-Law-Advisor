<?php
/**
 * Generic page template. Pages that contain plugin shortcodes (account, login,
 * register, claim) get a slimmer hero so the plugin's own UI takes center stage.
 */

if (! defined('ABSPATH')) {
	exit;
}

get_header();

while (have_posts()) :
	the_post();

	$post_content = (string) get_the_content();
	$is_plugin_page = false;
	$plugin_shortcodes = array('txla_directory', 'txla_account_dashboard', 'txla_login', 'txla_register', 'txla_claim_search');
	foreach ($plugin_shortcodes as $tag) {
		if (has_shortcode($post_content, $tag)) {
			$is_plugin_page = true;
			break;
		}
	}
?>

<?php if (! $is_plugin_page) : ?>
	<header class="tx-page-header">
		<div class="tx-container tx-page-header__inner">
			<span class="tx-eyebrow" style="color:var(--tx-red-signal);"><?php echo esc_html(get_bloginfo('name')); ?></span>
			<h1><?php the_title(); ?></h1>
			<?php if (has_excerpt()) : ?>
				<p><?php echo esc_html(get_the_excerpt()); ?></p>
			<?php endif; ?>
		</div>
	</header>

	<section class="tx-page-content">
		<div class="tx-container">
			<article id="post-<?php the_ID(); ?>" <?php post_class('tx-prose'); ?>>
				<?php the_content(); ?>
			</article>
		</div>
	</section>
<?php else : ?>
	<section class="tx-section tx-section--snug">
		<?php the_content(); ?>
	</section>
<?php endif; ?>

<?php
endwhile;

get_footer();
