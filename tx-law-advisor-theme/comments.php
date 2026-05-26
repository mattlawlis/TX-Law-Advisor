<?php
/**
 * Blog comments — only used for blog posts; site reviews use a custom comment_type.
 */
if (! defined('ABSPATH')) {
	exit;
}

if (post_password_required()) {
	return;
}
?>

<section id="comments" class="tx-comments" style="margin-top:var(--tx-space-7);">
	<?php if (have_comments()) : ?>
		<h2 class="tx-h3" style="margin-bottom:var(--tx-space-5);">
			<?php
			printf(
				/* translators: %s: comment count */
				esc_html(_n('%s comment', '%s comments', get_comments_number(), 'tx-law-advisor-theme')),
				esc_html(number_format_i18n(get_comments_number()))
			);
			?>
		</h2>

		<ol class="tx-comment-list" style="list-style:none;padding:0;display:grid;gap:var(--tx-space-4);">
			<?php
			wp_list_comments(array(
				'style'      => 'ol',
				'short_ping' => true,
				'avatar_size'=> 48,
			));
			?>
		</ol>

		<?php
		the_comments_navigation(array(
			'prev_text' => esc_html__('Older comments', 'tx-law-advisor-theme'),
			'next_text' => esc_html__('Newer comments', 'tx-law-advisor-theme'),
		));
		?>
	<?php endif; ?>

	<?php
	comment_form(array(
		'class_form'           => 'tx-comment-form',
		'class_submit'         => 'tx-btn',
		'title_reply'          => __('Add a comment', 'tx-law-advisor-theme'),
		'title_reply_to'       => __('Reply to %s', 'tx-law-advisor-theme'),
		'comment_notes_before' => '',
	));
	?>
</section>
