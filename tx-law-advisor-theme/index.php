<?php
/**
 * Default fallback template — also used for the blog index.
 */

if (! defined('ABSPATH')) {
	exit;
}

get_header();
?>

<header class="tx-page-header">
	<div class="tx-container tx-page-header__inner">
		<span class="tx-eyebrow" style="color:var(--tx-red-signal);"><?php esc_html_e('Insights', 'tx-law-advisor-theme'); ?></span>
		<h1>
			<?php
			if (is_home() && ! is_front_page()) {
				echo esc_html(get_the_title(get_option('page_for_posts')));
			} elseif (is_archive()) {
				the_archive_title();
			} elseif (is_search()) {
				echo esc_html(sprintf(
					/* translators: %s: search term */
					__('Search results for “%s”', 'tx-law-advisor-theme'),
					get_search_query()
				));
			} else {
				esc_html_e('Latest Insights', 'tx-law-advisor-theme');
			}
			?>
		</h1>
		<?php if (is_archive() && get_the_archive_description()) : ?>
			<p><?php echo wp_kses_post(get_the_archive_description()); ?></p>
		<?php endif; ?>
	</div>
</header>

<section class="tx-page-content">
	<div class="tx-container">
		<?php if (have_posts()) : ?>
			<div class="tx-post-grid">
				<?php while (have_posts()) : the_post(); ?>
					<article <?php post_class('tx-post-card'); ?>>
						<?php if (has_post_thumbnail()) : ?>
							<a href="<?php the_permalink(); ?>" class="tx-post-card__thumb">
								<?php the_post_thumbnail('txla-card'); ?>
							</a>
						<?php endif; ?>
						<div class="tx-post-card__body">
							<div class="tx-post-card__meta">
								<?php
								$cats = get_the_category();
								echo $cats ? esc_html($cats[0]->name) : esc_html__('Insights', 'tx-law-advisor-theme');
								echo ' &middot; ';
								echo esc_html(get_the_date());
								?>
							</div>
							<h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
							<p class="tx-post-card__excerpt"><?php echo esc_html(wp_trim_words(get_the_excerpt(), 22)); ?></p>
						</div>
					</article>
				<?php endwhile; ?>
			</div>

			<nav class="tx-pagination" style="margin-top:var(--tx-space-7);display:flex;justify-content:center;gap:8px;">
				<?php
				the_posts_pagination(array(
					'prev_text' => esc_html__('Previous', 'tx-law-advisor-theme'),
					'next_text' => esc_html__('Next', 'tx-law-advisor-theme'),
				));
				?>
			</nav>
		<?php else : ?>
			<div style="text-align:center;padding:var(--tx-space-9) 0;">
				<h2><?php esc_html_e('No posts yet', 'tx-law-advisor-theme'); ?></h2>
				<p class="tx-lede"><?php esc_html_e('Check back soon for fresh insights.', 'tx-law-advisor-theme'); ?></p>
			</div>
		<?php endif; ?>
	</div>
</section>

<?php
get_footer();
