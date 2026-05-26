<?php
/**
 * Single blog post template.
 */

if (! defined('ABSPATH')) {
	exit;
}

get_header();

while (have_posts()) :
	the_post();
?>

<header class="tx-page-header">
	<div class="tx-container tx-page-header__inner">
		<span class="tx-eyebrow" style="color:var(--tx-red-signal);">
			<?php
			$cats = get_the_category();
			echo $cats ? esc_html($cats[0]->name) : esc_html__('Insights', 'tx-law-advisor-theme');
			?>
		</span>
		<h1><?php the_title(); ?></h1>
		<p style="color:rgba(255,255,255,0.66);font-size:0.875rem;letter-spacing:1px;text-transform:uppercase;font-weight:600;">
			<?php echo esc_html(get_the_date()); ?> &middot; <?php echo esc_html(get_the_author()); ?>
		</p>
	</div>
</header>

<section class="tx-page-content">
	<div class="tx-container">
		<article id="post-<?php the_ID(); ?>" <?php post_class('tx-prose'); ?>>
			<?php if (has_post_thumbnail()) : ?>
				<div style="margin-bottom:var(--tx-space-6);">
					<?php the_post_thumbnail('large', array('style' => 'width:100%;border-radius:var(--tx-radius-lg);')); ?>
				</div>
			<?php endif; ?>

			<?php the_content(); ?>

			<?php
			wp_link_pages(array(
				'before' => '<nav class="tx-page-pagination">' . esc_html__('Pages:', 'tx-law-advisor-theme'),
				'after'  => '</nav>',
			));
			?>
		</article>

		<?php if (comments_open() || get_comments_number()) : ?>
			<div style="max-width:780px;margin:var(--tx-space-7) auto 0;">
				<?php comments_template(); ?>
			</div>
		<?php endif; ?>
	</div>
</section>

<?php
endwhile;

get_footer();
