<?php
/**
 * Topic-filtered Q&A archive: shows the topic name + a list of recent
 * questions tagged with that topic. The list+ask CTA mirrors the index page
 * layout for visual consistency.
 */

if (! defined('ABSPATH')) {
	exit;
}

wp_enqueue_style('txla-frontend');
wp_enqueue_script('txla-frontend');

get_header();

$term = get_queried_object();
$term_name = $term && isset($term->name) ? (string) $term->name : __('Legal Topic', 'tx-law-advisor');
$term_desc = $term && isset($term->description) && $term->description
	? (string) $term->description
	: sprintf(
		/* translators: %s topic name */
		__('Browse %s questions answered by Texas-licensed attorneys.', 'tx-law-advisor'),
		$term_name
	);

$ask_url = TXLA_Utils::qa_ask_url();
?>

<main class="txla-qa-shell">
	<header class="txla-qa-hero">
		<div>
			<p class="txla-eyebrow"><?php esc_html_e('Legal Topic', 'tx-law-advisor'); ?></p>
			<h1><?php echo esc_html($term_name); ?> <?php esc_html_e('Q&A', 'tx-law-advisor'); ?></h1>
			<p><?php echo esc_html($term_desc); ?></p>
		</div>
		<div class="txla-qa-hero__cta">
			<a class="txla-button" href="<?php echo esc_url($ask_url); ?>"><?php esc_html_e('Ask a Free Question', 'tx-law-advisor'); ?></a>
		</div>
	</header>

	<?php if (have_posts()) : ?>
		<ul class="txla-qa-archive">
			<?php while (have_posts()) : the_post();
				$qid = get_the_ID();
				$count = TXLA_QA::answer_count((int) $qid);
				$excerpt = wp_trim_words(wp_strip_all_tags(get_the_content()), 35);
			?>
				<li class="txla-qa-archive__item">
					<a class="txla-qa-archive__title" href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
					<p class="txla-qa-archive__excerpt"><?php echo esc_html($excerpt); ?></p>
					<div class="txla-qa-archive__meta">
						<span class="txla-muted"><?php echo esc_html(human_time_diff(get_the_time('U'), time()) . ' ' . __('ago', 'tx-law-advisor')); ?></span>
						<span class="txla-muted"><?php echo esc_html(sprintf(_n('%d answer', '%d answers', $count, 'tx-law-advisor'), $count)); ?></span>
					</div>
				</li>
			<?php endwhile; ?>
		</ul>

		<?php
		echo wp_kses_post(paginate_links(array(
			'mid_size' => 1,
			'prev_text' => '←',
			'next_text' => '→',
		)));
		?>
	<?php else : ?>
		<p class="txla-muted"><?php esc_html_e('No questions have been asked in this topic yet. Be the first!', 'tx-law-advisor'); ?></p>
	<?php endif; ?>
</main>

<?php get_footer();
