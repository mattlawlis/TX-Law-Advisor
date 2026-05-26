<?php
/**
 * Single forum-thread template — the private view of one Legal
 * Professionals Forum conversation. Every read passes through
 * TXLA_Utils::user_can_use_forum(); non-subscribers see the gate instead
 * of the thread body.
 */

if (! defined('ABSPATH')) {
	exit;
}

wp_enqueue_style('txla-frontend');
wp_enqueue_script('txla-frontend');

get_header();

while (have_posts()) :
	the_post();

	$thread_id = (int) get_the_ID();
	$forum_index_url = TXLA_Utils::forum_index_url();

	// Gate first — anonymous users see a sign-in CTA; lapsed subscribers see
	// the "subscribe to rejoin" panel.
	if (! is_user_logged_in()) :
		?>
		<main class="txla-forum-shell">
			<div class="txla-forum-locked">
				<p class="txla-eyebrow"><?php esc_html_e('Legal Professionals Forum', 'tx-law-advisor'); ?></p>
				<h1><?php esc_html_e('Sign in to view this thread', 'tx-law-advisor'); ?></h1>
				<p><?php esc_html_e('Forum threads are visible only to attorneys with an active subscription.', 'tx-law-advisor'); ?></p>
				<div class="txla-forum-locked__actions">
					<a class="txla-button" href="<?php echo esc_url(TXLA_Utils::login_url()); ?>"><?php esc_html_e('Sign in', 'tx-law-advisor'); ?></a>
					<a class="txla-button-secondary" href="<?php echo esc_url($forum_index_url); ?>"><?php esc_html_e('Back to forum', 'tx-law-advisor'); ?></a>
				</div>
			</div>
		</main>
		<?php
		continue;
	endif;

	if (! TXLA_Utils::user_can_use_forum()) :
		$attorney_id = TXLA_Utils::attorney_post_for_user(get_current_user_id());
		$subscribe_url = $attorney_id ? get_permalink($attorney_id) : TXLA_Utils::account_url();
		?>
		<main class="txla-forum-shell">
			<div class="txla-forum-locked">
				<p class="txla-eyebrow"><?php esc_html_e('Subscription required', 'tx-law-advisor'); ?></p>
				<h1><?php esc_html_e('This thread is private to subscribed attorneys', 'tx-law-advisor'); ?></h1>
				<p><?php esc_html_e('Resubscribe to rejoin the conversation.', 'tx-law-advisor'); ?></p>
				<div class="txla-forum-locked__actions">
					<a class="txla-button" href="<?php echo esc_url((string) $subscribe_url); ?>"><?php esc_html_e('Manage subscription', 'tx-law-advisor'); ?></a>
					<a class="txla-button-secondary" href="<?php echo esc_url($forum_index_url); ?>"><?php esc_html_e('Back to forum', 'tx-law-advisor'); ?></a>
				</div>
			</div>
		</main>
		<?php
		continue;
	endif;

	$thread = TXLA_Forum::format_thread($thread_id);
	if (empty($thread)) :
		?>
		<main class="txla-forum-shell">
			<div class="txla-forum-locked">
				<h1><?php esc_html_e('Thread not found', 'tx-law-advisor'); ?></h1>
				<p><a class="txla-button" href="<?php echo esc_url($forum_index_url); ?>"><?php esc_html_e('Back to forum', 'tx-law-advisor'); ?></a></p>
			</div>
		</main>
		<?php
		continue;
	endif;

	$replies = get_comments(array(
		'post_id' => $thread_id,
		'type'    => TXLA_Forum::REPLY_COMMENT_TYPE,
		'status'  => 'approve',
		'orderby' => 'comment_date_gmt',
		'order'   => 'ASC',
	));
?>

<main class="txla-forum-shell txla-forum-single" data-txla-forum-single data-thread-id="<?php echo esc_attr((string) $thread_id); ?>">
	<nav class="txla-forum-breadcrumbs">
		<a href="<?php echo esc_url($forum_index_url); ?>"><?php esc_html_e('← All threads', 'tx-law-advisor'); ?></a>
		<?php if (! empty($thread['category'])) : ?>
			<span class="txla-muted">·</span>
			<span><?php echo esc_html((string) $thread['category']['name']); ?></span>
		<?php endif; ?>
	</nav>

	<article class="txla-forum-post txla-forum-post--op" data-post-type="thread" data-post-id="<?php echo esc_attr((string) $thread_id); ?>" data-window-expires="<?php echo esc_attr((string) (int) $thread['window_expires_at']); ?>">
		<header class="txla-forum-post__header">
			<div class="txla-forum-post__author">
				<?php if (! empty($thread['author']['photo_url'])) : ?>
					<img class="txla-forum-author__avatar" src="<?php echo esc_url((string) $thread['author']['photo_url']); ?>" alt="" />
				<?php else : ?>
					<span class="txla-forum-author__avatar txla-forum-author__avatar--placeholder" aria-hidden="true"></span>
				<?php endif; ?>
				<div>
					<?php $profile_url = (string) ($thread['author']['profile_url'] ?? ''); ?>
					<?php if ($profile_url) : ?>
						<a class="txla-forum-author__name" href="<?php echo esc_url($profile_url); ?>"><?php echo esc_html((string) $thread['author']['display_name']); ?></a>
					<?php else : ?>
						<span class="txla-forum-author__name"><?php echo esc_html((string) $thread['author']['display_name']); ?></span>
					<?php endif; ?>
					<?php if (! empty($thread['author']['firm_name'])) : ?>
						<span class="txla-forum-author__firm"><?php echo esc_html((string) $thread['author']['firm_name']); ?></span>
					<?php endif; ?>
					<span class="txla-forum-post__time"><?php echo esc_html((string) $thread['created_human']); ?></span>
				</div>
			</div>
			<div class="txla-forum-post__tools" data-txla-forum-tools>
				<?php if (! empty($thread['can_edit'])) : ?>
					<button type="button" class="txla-button-secondary txla-button--small" data-txla-forum-edit><?php esc_html_e('Edit', 'tx-law-advisor'); ?></button>
				<?php endif; ?>
				<?php if (! empty($thread['can_delete'])) : ?>
					<button type="button" class="txla-button-danger txla-button--small" data-txla-forum-delete data-confirm="<?php esc_attr_e('Delete this thread? This cannot be undone.', 'tx-law-advisor'); ?>"><?php esc_html_e('Delete', 'tx-law-advisor'); ?></button>
				<?php endif; ?>
				<?php $window_ts = (int) $thread['window_expires_at']; if ($window_ts > time() && (int) $thread['author']['user_id'] === get_current_user_id()) : ?>
					<small class="txla-forum-post__window txla-muted" data-txla-forum-countdown="<?php echo esc_attr((string) $window_ts); ?>">
						<?php esc_html_e('You can edit or delete this post for', 'tx-law-advisor'); ?>
						<span data-txla-forum-countdown-value>15:00</span>
					</small>
				<?php endif; ?>
			</div>
		</header>

		<h1 class="txla-forum-post__title" data-txla-forum-title><?php echo esc_html((string) $thread['title']); ?></h1>
		<div class="txla-forum-post__body" data-txla-forum-body>
			<?php echo wp_kses_post((string) $thread['body_html']); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</div>

		<?php if (! empty($thread['attachments'])) : ?>
			<ul class="txla-forum-attachments__chips">
				<?php foreach ($thread['attachments'] as $att) : ?>
					<li>
						<a class="txla-forum-attachment-chip" href="<?php echo esc_url((string) $att['download_url']); ?>" target="_blank" rel="noopener">
							<span class="txla-forum-attachment-chip__icon" aria-hidden="true"><?php echo esc_html(strtoupper(pathinfo((string) $att['file_name'], PATHINFO_EXTENSION))); ?></span>
							<span class="txla-forum-attachment-chip__body">
								<span class="txla-forum-attachment-chip__name"><?php echo esc_html((string) $att['file_name']); ?></span>
								<span class="txla-forum-attachment-chip__size"><?php echo esc_html(size_format((int) $att['byte_size'])); ?></span>
							</span>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>

		<?php if (! empty($thread['edited_line'])) : ?>
			<p class="txla-forum-post__edited txla-muted" data-txla-forum-edited><?php echo esc_html((string) $thread['edited_line']); ?></p>
		<?php endif; ?>

		<div class="txla-form-message" role="status" aria-live="polite" data-txla-forum-post-message></div>
	</article>

	<section class="txla-forum-replies">
		<h2><?php
			$count = is_array($replies) ? count($replies) : 0;
			echo esc_html(sprintf(
				_n('%s reply', '%s replies', $count, 'tx-law-advisor'),
				number_format_i18n($count)
			));
		?></h2>

		<ul class="txla-forum-replies__list" data-txla-forum-replies>
			<?php if (empty($replies)) : ?>
				<li class="txla-forum-empty"><p><?php esc_html_e('No replies yet — share the first response.', 'tx-law-advisor'); ?></p></li>
			<?php else :
				foreach ($replies as $comment) :
					$reply = TXLA_Forum::format_reply($comment);
				?>
					<li class="txla-forum-post txla-forum-post--reply" data-post-type="reply" data-post-id="<?php echo esc_attr((string) $reply['id']); ?>" data-window-expires="<?php echo esc_attr((string) (int) $reply['window_expires_at']); ?>">
						<header class="txla-forum-post__header">
							<div class="txla-forum-post__author">
								<?php if (! empty($reply['author']['photo_url'])) : ?>
									<img class="txla-forum-author__avatar" src="<?php echo esc_url((string) $reply['author']['photo_url']); ?>" alt="" />
								<?php else : ?>
									<span class="txla-forum-author__avatar txla-forum-author__avatar--placeholder" aria-hidden="true"></span>
								<?php endif; ?>
								<div>
									<?php $profile_url = (string) ($reply['author']['profile_url'] ?? ''); ?>
									<?php if ($profile_url) : ?>
										<a class="txla-forum-author__name" href="<?php echo esc_url($profile_url); ?>"><?php echo esc_html((string) $reply['author']['display_name']); ?></a>
									<?php else : ?>
										<span class="txla-forum-author__name"><?php echo esc_html((string) $reply['author']['display_name']); ?></span>
									<?php endif; ?>
									<?php if (! empty($reply['author']['firm_name'])) : ?>
										<span class="txla-forum-author__firm"><?php echo esc_html((string) $reply['author']['firm_name']); ?></span>
									<?php endif; ?>
									<span class="txla-forum-post__time"><?php echo esc_html((string) $reply['created_human']); ?></span>
								</div>
							</div>
							<div class="txla-forum-post__tools" data-txla-forum-tools>
								<?php if (! empty($reply['can_edit'])) : ?>
									<button type="button" class="txla-button-secondary txla-button--small" data-txla-forum-edit><?php esc_html_e('Edit', 'tx-law-advisor'); ?></button>
								<?php endif; ?>
								<?php if (! empty($reply['can_delete'])) : ?>
									<button type="button" class="txla-button-danger txla-button--small" data-txla-forum-delete data-confirm="<?php esc_attr_e('Delete this reply? This cannot be undone.', 'tx-law-advisor'); ?>"><?php esc_html_e('Delete', 'tx-law-advisor'); ?></button>
								<?php endif; ?>
								<?php $window_ts = (int) $reply['window_expires_at']; if ($window_ts > time() && (int) $reply['author']['user_id'] === get_current_user_id()) : ?>
									<small class="txla-forum-post__window txla-muted" data-txla-forum-countdown="<?php echo esc_attr((string) $window_ts); ?>">
										<?php esc_html_e('You can edit or delete this reply for', 'tx-law-advisor'); ?>
										<span data-txla-forum-countdown-value>15:00</span>
									</small>
								<?php endif; ?>
							</div>
						</header>
						<div class="txla-forum-post__body" data-txla-forum-body>
							<?php echo wp_kses_post((string) $reply['body_html']); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</div>
						<?php if (! empty($reply['attachments'])) : ?>
							<ul class="txla-forum-attachments__chips">
								<?php foreach ($reply['attachments'] as $att) : ?>
									<li>
										<a class="txla-forum-attachment-chip" href="<?php echo esc_url((string) $att['download_url']); ?>" target="_blank" rel="noopener">
											<span class="txla-forum-attachment-chip__icon" aria-hidden="true"><?php echo esc_html(strtoupper(pathinfo((string) $att['file_name'], PATHINFO_EXTENSION))); ?></span>
											<span class="txla-forum-attachment-chip__body">
												<span class="txla-forum-attachment-chip__name"><?php echo esc_html((string) $att['file_name']); ?></span>
												<span class="txla-forum-attachment-chip__size"><?php echo esc_html(size_format((int) $att['byte_size'])); ?></span>
											</span>
										</a>
									</li>
								<?php endforeach; ?>
							</ul>
						<?php endif; ?>
						<?php if (! empty($reply['edited_line'])) : ?>
							<p class="txla-forum-post__edited txla-muted" data-txla-forum-edited><?php echo esc_html((string) $reply['edited_line']); ?></p>
						<?php endif; ?>
						<div class="txla-form-message" role="status" aria-live="polite" data-txla-forum-post-message></div>
					</li>
				<?php endforeach;
			endif; ?>
		</ul>

		<form class="txla-forum-reply-form" data-txla-forum-reply-form>
			<h3><?php esc_html_e('Post a reply', 'tx-law-advisor'); ?></h3>
			<textarea name="body" rows="6" required placeholder="<?php esc_attr_e('Share your take. Citations and context help everyone.', 'tx-law-advisor'); ?>"></textarea>
			<div class="txla-forum-attachments" data-txla-forum-attachments>
				<label class="txla-forum-attachments__drop">
					<input type="file" multiple accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.heic" data-txla-forum-file-input />
					<span>
						<strong><?php esc_html_e('Attach files', 'tx-law-advisor'); ?></strong>
						<small><?php esc_html_e('PDF, DOC, DOCX, JPG, PNG, HEIC · 10 MB each · 5 files max', 'tx-law-advisor'); ?></small>
					</span>
				</label>
				<ul class="txla-forum-attachments__list" data-txla-forum-attachments-list></ul>
			</div>
			<p class="txla-muted"><?php esc_html_e('You will have 15 minutes to edit or delete your reply after posting.', 'tx-law-advisor'); ?></p>
			<div class="txla-form-message" role="status" aria-live="polite"></div>
			<button class="txla-button" type="submit"><?php esc_html_e('Post reply', 'tx-law-advisor'); ?></button>
		</form>
	</section>
</main>

<?php
endwhile;
get_footer();
