<?php
/**
 * Single legal-question template — the public face of one Q&A thread.
 * Asker identity is never surfaced; subscribed attorneys can post answers.
 */

if (! defined('ABSPATH')) {
	exit;
}

wp_enqueue_style('txla-frontend');
wp_enqueue_script('txla-frontend');

get_header();

while (have_posts()) :
	the_post();

	$post_id = get_the_ID();
	// Guarantee the question is tagged with a topic before rendering. If the
	// post was created before the topic taxonomy was seeded (or the
	// auto-classifier picked an unseeded slug), this lazily creates the term
	// and assigns it so the page never lacks a category link.
	TXLA_QA::ensure_topic_for_question((int) $post_id);
	$question = TXLA_QA::format_question((int) $post_id);

	$user_id = get_current_user_id();
	$attorney_id = TXLA_Utils::attorney_post_for_user($user_id);
	$can_answer = $attorney_id && TXLA_Utils::attorney_has_active_engagement($attorney_id, $user_id);

	$asker_id   = (int) get_post_meta($post_id, 'txla_asker_user_id', true);
	$can_delete = ($user_id && $asker_id === $user_id) || current_user_can('delete_others_posts');

	$answers = get_comments(array(
		'post_id' => $post_id,
		'type'    => TXLA_QA::ANSWER_COMMENT_TYPE,
		'status'  => 'approve',
		'orderby' => 'comment_date_gmt',
		'order'   => 'ASC',
	));
?>

<main class="txla-qa-shell txla-qa-single">
	<header class="txla-qa-single__hero">
		<p class="txla-eyebrow">
			<?php esc_html_e('Question', 'tx-law-advisor'); ?>
			<?php if (! empty($question['topic']) && ! empty($question['topic']['link'])) : ?>
				<span class="txla-eyebrow__sep" aria-hidden="true">·</span>
				<a class="txla-eyebrow__topic" href="<?php echo esc_url((string) $question['topic']['link']); ?>"><?php echo esc_html((string) $question['topic']['name']); ?></a>
			<?php endif; ?>
		</p>
		<h1><?php the_title(); ?></h1>
		<div class="txla-qa-single__meta">
			<?php if (! empty($question['topic'])) : ?>
				<span class="txla-qa-single__topic">
					<span class="txla-qa-single__topic-label"><?php esc_html_e('Filed under:', 'tx-law-advisor'); ?></span>
					<a class="txla-qa-pill txla-qa-pill--topic" href="<?php echo esc_url((string) ($question['topic']['link'] ?? '#')); ?>" rel="tag"><?php echo esc_html((string) $question['topic']['name']); ?></a>
				</span>
			<?php endif; ?>
			<?php
			$loc = trim((string) ($question['asker_city'] ?? '') . (! empty($question['asker_state']) ? ', ' . $question['asker_state'] : ''));
			if ($loc) :
			?>
				<span class="txla-muted"><?php echo esc_html($loc); ?></span>
			<?php endif; ?>
			<span class="txla-muted"><?php echo esc_html((string) ($question['created_human'] ?? '')); ?></span>
		</div>
		<div class="txla-qa-single__body">
			<?php the_content(); ?>
		</div>
		<?php if ($can_delete) : ?>
			<div class="txla-qa-single__actions">
				<button type="button"
					class="txla-button-danger txla-button--small"
					data-txla-delete-question
					data-question-id="<?php echo esc_attr((string) $post_id); ?>"
					data-confirm="<?php esc_attr_e('Permanently delete this question and all answers? This cannot be undone.', 'tx-law-advisor'); ?>"
					data-redirect="<?php echo esc_url(TXLA_Utils::qa_index_url() ?: home_url('/')); ?>">
					<?php esc_html_e('Delete this question', 'tx-law-advisor'); ?>
				</button>
				<span class="txla-form-message" role="status" aria-live="polite" data-txla-delete-question-msg></span>
			</div>
		<?php endif; ?>
	</header>

	<section class="txla-qa-answers">
		<h2><?php
			$count = is_array($answers) ? count($answers) : 0;
			echo esc_html(sprintf(
				_n('%s attorney answer', '%s attorney answers', $count, 'tx-law-advisor'),
				number_format_i18n($count)
			));
		?></h2>

		<?php if (empty($answers)) : ?>
			<div class="txla-qa-empty">
				<p><?php esc_html_e('No answers yet. Texas attorneys, be the first to respond!', 'tx-law-advisor'); ?></p>
			</div>
		<?php else : ?>
			<ul class="txla-qa-answers__list">
				<?php foreach ($answers as $comment) :
					$payload = TXLA_QA::format_answer($comment);
					$attorney = $payload['attorney'];
				?>
					<li class="txla-qa-answer">
						<aside class="txla-qa-answer__attorney">
							<?php if (! empty($attorney['photo_url'])) : ?>
								<a href="<?php echo esc_url((string) $attorney['permalink']); ?>"><img class="txla-qa-answer__avatar" src="<?php echo esc_url((string) $attorney['photo_url']); ?>" alt="" /></a>
							<?php else : ?>
								<span class="txla-qa-answer__avatar txla-qa-answer__avatar--placeholder" aria-hidden="true"></span>
							<?php endif; ?>
							<div>
								<a class="txla-qa-answer__name" href="<?php echo esc_url((string) $attorney['permalink']); ?>"><?php echo esc_html((string) $attorney['name']); ?></a>
								<?php if (! empty($attorney['firm_name']) && $attorney['firm_name'] !== $attorney['name']) : ?>
									<span class="txla-qa-answer__firm"><?php echo esc_html((string) $attorney['firm_name']); ?></span>
								<?php endif; ?>
								<?php if (! empty($attorney['practice_areas'])) : ?>
									<span class="txla-qa-answer__practice"><?php echo esc_html(implode(' • ', (array) $attorney['practice_areas'])); ?></span>
								<?php endif; ?>
								<?php if (! empty($attorney['address']) || (! empty($attorney['city']) && ! empty($attorney['state']))) :
									$loc_line = $attorney['address'] ?: trim($attorney['city'] . ', ' . $attorney['state']);
								?>
									<span class="txla-qa-answer__address"><?php echo esc_html($loc_line); ?></span>
								<?php endif; ?>
								<?php if (! empty($attorney['phone'])) : ?>
									<a class="txla-qa-answer__phone" href="tel:<?php echo esc_attr(preg_replace('/[^0-9+]/', '', (string) $attorney['phone'])); ?>"><?php echo esc_html((string) $attorney['phone']); ?></a>
								<?php endif; ?>
								<a class="txla-qa-answer__profile" href="<?php echo esc_url((string) $attorney['permalink']); ?>"><?php esc_html_e('View profile →', 'tx-law-advisor'); ?></a>
							</div>
						</aside>
						<div class="txla-qa-answer__body">
							<?php echo wp_kses_post((string) $payload['content']); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<small class="txla-muted"><?php echo esc_html((string) $payload['created_human']); ?></small>
						</div>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>

		<?php if ($can_answer) : ?>
			<form class="txla-qa-answer-form" data-txla-qa-answer-form data-question-id="<?php echo esc_attr((string) $post_id); ?>">
				<h3><?php esc_html_e('Post your answer', 'tx-law-advisor'); ?></h3>
				<textarea name="content" rows="6" required placeholder="<?php esc_attr_e('Share your professional perspective. Avoid specific legal advice for the asker — point them toward what to research or who to consult.', 'tx-law-advisor'); ?>"></textarea>
				<div class="txla-form-message" role="status" aria-live="polite"></div>
				<button class="txla-button" type="submit"><?php esc_html_e('Submit Answer', 'tx-law-advisor'); ?></button>
			</form>
		<?php elseif (is_user_logged_in() && ! $attorney_id) : ?>
			<p class="txla-muted"><?php esc_html_e('Only verified Texas attorneys with an active subscription can post answers.', 'tx-law-advisor'); ?></p>
		<?php elseif (is_user_logged_in() && $attorney_id && ! $can_answer) : ?>
			<p class="txla-muted">
				<?php esc_html_e('Answering questions requires an active Standard ($30/mo) or Featured subscription.', 'tx-law-advisor'); ?>
				<a class="txla-button" href="<?php echo esc_url((string) get_permalink($attorney_id)); ?>"><?php esc_html_e('Resubscribe', 'tx-law-advisor'); ?></a>
			</p>
		<?php else : ?>
			<p class="txla-muted">
				<?php esc_html_e('Are you a Texas attorney? ', 'tx-law-advisor'); ?>
				<a href="<?php echo esc_url(TXLA_Utils::login_url()); ?>"><?php esc_html_e('Sign in', 'tx-law-advisor'); ?></a>
				<?php esc_html_e(' to post an answer.', 'tx-law-advisor'); ?>
			</p>
		<?php endif; ?>
	</section>
</main>

<?php
endwhile;
get_footer();
