<?php
if (! defined('ABSPATH')) {
	exit;
}

wp_enqueue_style('txla-frontend');
wp_enqueue_script('txla-frontend');

get_header();

the_post();

$post_id             = (int) get_the_ID();
$claim_status        = (string) get_post_meta($post_id, 'claim_status', true) ?: 'unclaimed';
$subscription_status = (string) get_post_meta($post_id, 'subscription_status', true) ?: 'none';
$tier                = TXLA_Utils::current_tier($post_id);
$is_pro              = 'pro' === $tier;
$can_edit            = TXLA_Utils::user_can_manage_profile($post_id);
$rating              = TXLA_Utils::public_rating_data($post_id);
$practice_terms      = wp_get_post_terms($post_id, 'txla_practice_area');
$all_terms           = get_terms(array('taxonomy' => 'txla_practice_area', 'hide_empty' => false));
$photo_url           = TXLA_Utils::attorney_photo_url($post_id);
$editable_about      = (string) get_post_meta($post_id, 'editable_about', true);
// The wp-admin post body is the canonical bio (admins edit it directly in
// the post editor). The front-end profile editor mirrors its rich-text into
// `editable_about` AND post_content so both stay in sync. The legacy `about`
// meta is a third-tier fallback for un-edited imported listings.
$post_body_about     = trim((string) get_post_field('post_content', $post_id));
$public_about        = $post_body_about !== ''
	? $post_body_about
	: ($editable_about ?: (string) get_post_meta($post_id, 'about', true));
$public_about_uses_post_body = ('' !== $post_body_about);
$site_url            = (string) get_post_meta($post_id, 'site', true);
$featured_status     = (string) get_post_meta($post_id, 'featured_purchase_status', true) ?: 'none';
$is_featured_active  = TXLA_Utils::is_featured_active($post_id);
$firm_name           = (string) get_post_meta($post_id, 'firm_name', true);
$resume_sections     = TXLA_Utils::attorney_resume_sections();
$work_experience     = TXLA_Utils::get_attorney_resume_section($post_id, 'work_experience');
$honors              = TXLA_Utils::get_attorney_resume_section($post_id, 'honors');
$associations        = TXLA_Utils::get_attorney_resume_section($post_id, 'associations');
$education           = TXLA_Utils::get_attorney_resume_section($post_id, 'education');
$publications        = TXLA_Utils::get_attorney_resume_section($post_id, 'publications');
$endorsements        = TXLA_Endorsements::for_attorney($post_id);
// $attorney_can_engage is the VIEWER-centric check ("does the current user,
// who is presumed to be this attorney, have an active engagement on this
// profile") and gates self-service editors below (resume sections, etc.).
$attorney_can_engage      = TXLA_Utils::attorney_has_active_engagement($post_id);
// $profile_accepts_messages is the OWNER-centric check ("does this attorney
// profile accept inbound messages from visitors") and gates the Send Message
// CTA — visible to everyone, not just the attorney themselves.
$profile_accepts_messages = TXLA_Utils::attorney_profile_is_engageable($post_id);
$visitor_attorney_id      = TXLA_Utils::attorney_post_for_user(get_current_user_id());
$visitor_can_endorse      = $visitor_attorney_id && $visitor_attorney_id !== $post_id && TXLA_Utils::attorney_has_active_engagement($visitor_attorney_id, get_current_user_id());
$settings            = TXLA_Utils::get_settings();
$ad_inventory        = json_decode((string) ($settings['ad_inventory_json'] ?? '[]'), true);
$primary_ad_slot     = is_array($ad_inventory) && ! empty($ad_inventory[0]) ? $ad_inventory[0] : null;
$phone               = (string) get_post_meta($post_id, 'phone', true);
$reviews_link        = (string) get_post_meta($post_id, 'reviews_link', true);
$texas_bar_profile_url = trim((string) get_post_meta($post_id, 'texas_bar_profile_url', true));
$tbls_profile_url      = trim((string) get_post_meta($post_id, 'tbls_profile_url', true));
$board_certs         = TXLA_Utils::board_certifications($post_id);
$is_board_certified  = ! empty($board_certs);
$flag_keys           = TXLA_Utils::flag_meta_keys();
$flag_values         = array();
foreach ($flag_keys as $slug => $meta_key) {
	$flag_values[ $slug ] = TXLA_Utils::is_truthy((string) get_post_meta($post_id, $meta_key, true));
}

$lat               = (float) get_post_meta($post_id, 'latitude', true);
$lng               = (float) get_post_meta($post_id, 'longitude', true);
$has_map_coords    = abs($lat) > 0.0001 && abs($lng) > 0.0001;
$public_email      = TXLA_Utils::attorney_public_email($post_id);
$claimant_id       = (int) get_post_meta($post_id, 'claimed_by_user_id', true);
$current_uid       = get_current_user_id();
$is_claimant       = $claimant_id > 0 && $current_uid === $claimant_id;
$show_pending_msg  = ('pending_verification' === $claim_status) && $is_claimant;
$show_blocked_blurb = is_user_logged_in() && 'pending_verification' === $claim_status && $is_claimant;

$seed_category = (string) get_post_meta($post_id, 'seed_category', true);
$seed_subtypes = (string) get_post_meta($post_id, 'seed_subtypes', true);

$status_pill = static function (string $status, string $label = ''): string {
	$status = strtolower(trim($status));
	$label  = $label ?: ucwords(str_replace(array('_', '-'), ' ', $status));

	$variant = 'is-warning';
	if (in_array($status, array('approved', 'active', 'paid'), true)) {
		$variant = 'is-success';
	} elseif (in_array($status, array('rejected', 'failed', 'past_due'), true)) {
		$variant = 'is-danger';
	} elseif (in_array($status, array('none', 'unclaimed'), true)) {
		$variant = '';
	}

	return '<span class="txla-status-pill ' . esc_attr($variant) . '">' . esc_html($label) . '</span>';
};
?>

<main class="txla-profile-shell">
	<div class="txla-profile-hero">
		<div>
			<p class="txla-eyebrow"><?php esc_html_e('Attorney Profile', 'tx-law-advisor'); ?></p>
			<h1><?php the_title(); ?>
				<?php if ('approved' === $claim_status) : ?>
					<span class="txla-verified-badge" title="<?php esc_attr_e('This profile is verified by an admin.', 'tx-law-advisor'); ?>">
						<svg class="txla-verified-badge__icon" width="14" height="14" viewBox="0 0 16 16" aria-hidden="true" focusable="false">
							<circle cx="8" cy="8" r="7" fill="rgba(255,255,255,0.18)" stroke="rgba(255,255,255,0.85)" stroke-width="1.2" />
							<path d="M4.6 8.2 7 10.6l4.4-4.8" fill="none" stroke="#fff" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
						</svg>
						<?php esc_html_e('Verified', 'tx-law-advisor'); ?>
					</span>
				<?php endif; ?>
				<?php if ($is_pro) : ?>
					<span class="txla-pro-badge" title="<?php esc_attr_e('Pro Spotlight subscriber', 'tx-law-advisor'); ?>"><?php esc_html_e('Pro', 'tx-law-advisor'); ?></span>
				<?php endif; ?>
				<?php if (! empty($board_certs)) : ?>
					<span class="txla-board-badge" title="<?php esc_attr_e('Texas Board of Legal Specialization', 'tx-law-advisor'); ?>"><?php esc_html_e('Board Certified', 'tx-law-advisor'); ?></span>
				<?php endif; ?>
			</h1>

			<div class="txla-stat-grid">
				<?php if ((float) $rating['seed_rating'] > 0) : ?>
					<div class="txla-stat-chip"><?php echo esc_html(number_format((float) $rating['seed_rating'], 1)); ?> ★ <?php esc_html_e('Google rating', 'tx-law-advisor'); ?></div>
				<?php endif; ?>
				<?php if ((int) $rating['seed_count'] > 0) : ?>
					<div class="txla-stat-chip"><?php echo esc_html((string) $rating['seed_count']); ?> <?php esc_html_e('imported reviews', 'tx-law-advisor'); ?></div>
				<?php endif; ?>
				<?php if ((int) $rating['site_count'] > 0) : ?>
					<div class="txla-stat-chip"><?php echo esc_html(number_format((float) $rating['site_rating'], 1)); ?> ★ <?php esc_html_e('site rating', 'tx-law-advisor'); ?></div>
					<div class="txla-stat-chip"><?php echo esc_html((string) $rating['site_count']); ?> <?php esc_html_e('site reviews', 'tx-law-advisor'); ?></div>
				<?php endif; ?>
				<?php if ($is_featured_active) : ?>
					<div class="txla-stat-chip" style="background:linear-gradient(135deg,#fff4dc,#ffe5b8);border-color:#f1c878;color:#7a4a00;">★ <?php esc_html_e('Featured Attorney', 'tx-law-advisor'); ?></div>
				<?php endif; ?>
			</div>

			<?php $address = TXLA_Utils::compose_full_address($post_id); ?>
			<?php if ($address) : ?>
				<p class="txla-muted txla-profile-address"><?php echo nl2br(esc_html($address)); ?></p>
			<?php endif; ?>

			<div class="txla-profile-actions">
				<?php if ($phone) : ?>
					<a class="txla-button" href="tel:<?php echo esc_attr((string) preg_replace('/\D+/', '', $phone)); ?>"><?php
						/* translators: %s phone number */
						echo esc_html(sprintf(__('Call %s', 'tx-law-advisor'), $phone));
					?></a>
				<?php endif; ?>
				<?php if ($site_url) : ?>
					<a class="txla-button-secondary" href="<?php echo esc_url($site_url); ?>" target="_blank" rel="noopener"><?php esc_html_e('Visit Website', 'tx-law-advisor'); ?></a>
				<?php endif; ?>
				<?php if ($reviews_link) : ?>
					<a class="txla-button-secondary" href="<?php echo esc_url($reviews_link); ?>" target="_blank" rel="noopener"><?php esc_html_e('Imported Reviews', 'tx-law-advisor'); ?></a>
				<?php endif; ?>
				<?php if ($texas_bar_profile_url) : ?>
					<a class="txla-button-secondary"
						href="<?php echo esc_url($texas_bar_profile_url); ?>"
						target="_blank"
						rel="noopener nofollow"
						title="<?php esc_attr_e('View this attorney’s listing on TexasBar.com (State Bar of Texas).', 'tx-law-advisor'); ?>">
						<?php esc_html_e('TexasBar.com Profile', 'tx-law-advisor'); ?>
					</a>
				<?php endif; ?>
				<?php if ($is_board_certified && $tbls_profile_url) : ?>
					<a class="txla-button-secondary"
						href="<?php echo esc_url($tbls_profile_url); ?>"
						target="_blank"
						rel="noopener nofollow"
						title="<?php esc_attr_e('View this attorney’s Texas Board of Legal Specialization profile.', 'tx-law-advisor'); ?>">
						<?php esc_html_e('TBLS.org Profile', 'tx-law-advisor'); ?>
					</a>
				<?php endif; ?>
				<?php if (TXLA_Utils::messaging_enabled() && $profile_accepts_messages && ! $is_claimant) : ?>
					<button type="button" class="txla-button txla-message-cta" data-txla-open-message data-attorney-id="<?php echo esc_attr((string) $post_id); ?>"><?php esc_html_e('Send Message', 'tx-law-advisor'); ?></button>
				<?php endif; ?>
				<?php
				// Favorite toggle — available to any signed-in user (members AND
				// attorneys) except the attorney viewing their own profile.
				if (! $is_claimant) :
					$current_uid_fav = get_current_user_id();
					$is_fav = $current_uid_fav && class_exists('TXLA_Favorites')
						? TXLA_Favorites::is_favorited((int) $current_uid_fav, $post_id)
						: false;
					$fav_login_url = TXLA_Utils::login_url();
				?>
					<button type="button"
						class="txla-button-secondary txla-favorite-btn<?php echo $is_fav ? ' is-favorited' : ''; ?>"
						data-txla-favorite
						data-attorney-id="<?php echo esc_attr((string) $post_id); ?>"
						data-favorited="<?php echo $is_fav ? '1' : '0'; ?>"
						data-login-url="<?php echo esc_attr($fav_login_url); ?>"
						aria-pressed="<?php echo $is_fav ? 'true' : 'false'; ?>"
						aria-label="<?php echo $is_fav ? esc_attr__('Remove from favorites', 'tx-law-advisor') : esc_attr__('Add to favorites', 'tx-law-advisor'); ?>">
						<span class="txla-favorite-btn__icon" aria-hidden="true">
							<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" focusable="false">
								<path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z" />
							</svg>
						</span>
						<span class="txla-favorite-btn__label">
							<?php if ($is_fav) : ?>
								<?php esc_html_e('Favorited', 'tx-law-advisor'); ?>
							<?php else : ?>
								<?php esc_html_e('Favorite', 'tx-law-advisor'); ?>
							<?php endif; ?>
						</span>
					</button>
				<?php endif; ?>
			</div>
		</div>
		<div>
			<?php if ($photo_url) : ?>
				<img class="txla-profile-logo" src="<?php echo esc_url($photo_url); ?>" alt="" />
			<?php endif; ?>
		</div>
	</div>

	<div class="txla-profile-body">
		<?php if ($has_map_coords) : ?>
			<div
				class="txla-profile-map-stage"
				data-txla-profile-map
				data-lat="<?php echo esc_attr((string) $lat); ?>"
				data-lng="<?php echo esc_attr((string) $lng); ?>"
				role="region"
				aria-label="<?php esc_attr_e('Office location map', 'tx-law-advisor'); ?>"
			></div>
		<?php endif; ?>

		<div class="txla-profile-layout">
			<div class="txla-profile-main">
				<section class="txla-section-card">
					<h2><?php esc_html_e('About', 'tx-law-advisor'); ?></h2>
					<?php if ($public_about) : ?>
						<div class="txla-about-body">
							<?php
							if ($public_about_uses_post_body) {
								// Let WordPress run the_content filters (shortcodes, oEmbed, paragraph wrapping).
								echo apply_filters('the_content', $public_about); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
							} else {
								echo wpautop(wp_kses_post($public_about)); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
							}
							?>
						</div>
					<?php else : ?>
						<p class="txla-muted"><?php esc_html_e('No attorney biography is currently available.', 'tx-law-advisor'); ?></p>
					<?php endif; ?>
					<?php if ($seed_category || $seed_subtypes) : ?>
						<p class="txla-muted txla-profile-seedline" style="margin-top:14px;font-size:13px;">
							<?php
							if ($seed_category && $seed_subtypes) {
								printf(
									/* translators: 1: category, 2: subtypes */
									esc_html__('Imported listing context: %1$s · %2$s', 'tx-law-advisor'),
									esc_html($seed_category),
									esc_html($seed_subtypes)
								);
							} elseif ($seed_category) {
								printf(
									/* translators: %s: category */
									esc_html__('Imported listing context: %s', 'tx-law-advisor'),
									esc_html($seed_category)
								);
							} else {
								printf(
									/* translators: %s: subtypes */
									esc_html__('Imported listing context: %s', 'tx-law-advisor'),
									esc_html($seed_subtypes)
								);
							}
							?>
						</p>
					<?php endif; ?>
				</section>

				<section class="txla-section-card">
					<h2><?php esc_html_e('Practice Areas', 'tx-law-advisor'); ?></h2>
					<?php if (! empty($practice_terms)) : ?>
						<div style="display:flex;flex-wrap:wrap;gap:8px;">
							<?php foreach ($practice_terms as $term) : ?>
								<a class="txla-practice-pill" href="<?php echo esc_url((string) get_term_link($term)); ?>">
									<?php $term_icon = (string) get_term_meta($term->term_id, 'txla_icon_url', true); ?>
									<?php if ($term_icon) : ?>
										<img src="<?php echo esc_url($term_icon); ?>" alt="" />
									<?php endif; ?>
									<span><?php echo esc_html($term->name); ?></span>
								</a>
							<?php endforeach; ?>
						</div>
					<?php else : ?>
						<p class="txla-muted"><?php esc_html_e('Practice areas have not been assigned yet.', 'tx-law-advisor'); ?></p>
					<?php endif; ?>

					<?php
					$active_flag_chips = array_filter(array(
						! empty($flag_values['free_consultation']) ? __('Free Consultation', 'tx-law-advisor') : '',
						! empty($flag_values['spanish']) ? __('Habla Español', 'tx-law-advisor') : '',
						! empty($flag_values['online_booking']) ? __('Online Booking', 'tx-law-advisor') : '',
						! empty($flag_values['live_chat']) ? __('Live Chat', 'tx-law-advisor') : '',
						! empty($flag_values['verified_google']) ? __('Google Verified', 'tx-law-advisor') : '',
					));
					?>
					<?php if (! empty($active_flag_chips)) : ?>
						<ul class="txla-flag-chips" style="display:flex;flex-wrap:wrap;gap:6px;list-style:none;margin:14px 0 0;padding:0;">
							<?php foreach ($active_flag_chips as $chip) : ?>
								<li style="font-size:13px;padding:4px 10px;border:1px solid var(--txla-fe-border);border-radius:999px;background:var(--txla-fe-surface-soft);"><?php echo esc_html($chip); ?></li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				</section>

				<?php if (! empty($board_certs)) : ?>
					<section class="txla-section-card txla-board-card">
						<h2><?php esc_html_e('Texas Board Certified', 'tx-law-advisor'); ?></h2>
						<p class="txla-muted"><?php esc_html_e('This attorney is certified by the Texas Board of Legal Specialization in the following area(s):', 'tx-law-advisor'); ?></p>
						<ul style="margin:8px 0 0;padding-left:18px;">
							<?php foreach ($board_certs as $cert) : ?>
								<li><?php echo esc_html((string) $cert); ?></li>
							<?php endforeach; ?>
						</ul>
						<p class="txla-muted" style="font-size:12px;margin-top:10px;">
							<?php
							echo wp_kses(
								/* translators: %s: TBLS site link */
								sprintf(__('Verify any TBLS certification at %s.', 'tx-law-advisor'), '<a href="https://www.tbls.org/" target="_blank" rel="noopener">tbls.org</a>'),
								array('a' => array('href' => array(), 'target' => array(), 'rel' => array()))
							);
							?>
						</p>
					</section>
				<?php endif; ?>

				<?php
				// Experience tab — only renders when there's content OR the
				// owner is editing. Each section reads from a JSON post_meta
				// payload (see TXLA_Utils::get_attorney_resume_section()).
				$has_experience = ! empty($work_experience) || ! empty($honors) || ! empty($associations) || ! empty($education) || ! empty($publications);
				if ($has_experience || $can_edit) :
				?>
					<section class="txla-section-card txla-experience-card">
						<h2><?php esc_html_e('Experience', 'tx-law-advisor'); ?></h2>

						<?php if (! empty($work_experience)) : ?>
							<div class="txla-experience-block">
								<h3><?php esc_html_e('Work Experience', 'tx-law-advisor'); ?></h3>
								<ul class="txla-experience-list">
									<?php foreach ($work_experience as $row) :
										$year_start = (string) ($row['year_start'] ?? '');
										$year_end   = (string) ($row['year_end'] ?? '');
										$years = trim($year_start . ($year_end ? ' – ' . $year_end : ($year_start ? ' – ' . __('Present', 'tx-law-advisor') : '')));
									?>
										<li>
											<span class="txla-experience-list__years"><?php echo esc_html($years); ?></span>
											<span class="txla-experience-list__body">
												<strong><?php echo esc_html((string) ($row['title'] ?? '')); ?><?php echo ! empty($row['organization']) ? ', ' . esc_html((string) $row['organization']) : ''; ?></strong>
												<?php if (! empty($row['description'])) : ?>
													<div class="txla-experience-list__desc"><?php echo wp_kses_post((string) $row['description']); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
												<?php endif; ?>
											</span>
										</li>
									<?php endforeach; ?>
								</ul>
							</div>
						<?php endif; ?>

						<?php if (! empty($honors)) : ?>
							<div class="txla-experience-block">
								<h3><?php esc_html_e('Honors', 'tx-law-advisor'); ?></h3>
								<ul class="txla-experience-list">
									<?php foreach ($honors as $row) : ?>
										<li>
											<span class="txla-experience-list__years"><?php echo esc_html((string) ($row['year'] ?? '')); ?></span>
											<span class="txla-experience-list__body"><strong><?php echo esc_html((string) ($row['title'] ?? '')); ?></strong><?php echo ! empty($row['organization']) ? ', ' . esc_html((string) $row['organization']) : ''; ?></span>
										</li>
									<?php endforeach; ?>
								</ul>
							</div>
						<?php endif; ?>

						<?php if (! empty($associations)) : ?>
							<div class="txla-experience-block">
								<h3><?php esc_html_e('Associations', 'tx-law-advisor'); ?></h3>
								<ul class="txla-experience-list">
									<?php foreach ($associations as $row) :
										$year_start = (string) ($row['year_start'] ?? '');
										$year_end   = (string) ($row['year_end'] ?? '');
										$years = trim($year_start . ($year_end ? ' – ' . $year_end : ($year_start ? ' – ' . __('Present', 'tx-law-advisor') : '')));
									?>
										<li>
											<span class="txla-experience-list__years"><?php echo esc_html($years); ?></span>
											<span class="txla-experience-list__body">
												<strong><?php echo esc_html((string) ($row['organization'] ?? '')); ?></strong>
												<?php if (! empty($row['title'])) : ?><div><?php echo esc_html((string) $row['title']); ?></div><?php endif; ?>
												<?php if (! empty($row['description'])) : ?><div class="txla-experience-list__desc"><?php echo wp_kses_post((string) $row['description']); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div><?php endif; ?>
											</span>
										</li>
									<?php endforeach; ?>
								</ul>
							</div>
						<?php endif; ?>

						<?php if (! empty($education)) : ?>
							<div class="txla-experience-block">
								<h3><?php esc_html_e('Education', 'tx-law-advisor'); ?></h3>
								<ul class="txla-experience-list">
									<?php foreach ($education as $row) : ?>
										<li>
											<span class="txla-experience-list__years"><?php echo esc_html((string) ($row['year'] ?? '')); ?></span>
											<span class="txla-experience-list__body"><strong><?php echo esc_html((string) ($row['organization'] ?? '')); ?></strong><?php echo ! empty($row['degree']) ? '<br />' . esc_html((string) $row['degree']) : ''; ?></span>
										</li>
									<?php endforeach; ?>
								</ul>
							</div>
						<?php endif; ?>

						<?php if (! empty($publications)) : ?>
							<div class="txla-experience-block">
								<h3><?php esc_html_e('Publications', 'tx-law-advisor'); ?></h3>
								<ul class="txla-experience-list">
									<?php foreach ($publications as $row) : ?>
										<li>
											<span class="txla-experience-list__years"><?php echo esc_html((string) ($row['year'] ?? '')); ?></span>
											<span class="txla-experience-list__body">
												<strong><?php echo esc_html((string) ($row['organization'] ?? '')); ?></strong>
												<?php if (! empty($row['title'])) : ?>
													<?php if (! empty($row['url'])) : ?>
														<br /><a href="<?php echo esc_url((string) $row['url']); ?>" target="_blank" rel="noopener"><?php echo esc_html((string) $row['title']); ?></a>
													<?php else : ?>
														<br /><?php echo esc_html((string) $row['title']); ?>
													<?php endif; ?>
												<?php endif; ?>
											</span>
										</li>
									<?php endforeach; ?>
								</ul>
							</div>
						<?php endif; ?>

						<?php if ($can_edit) : ?>
							<div class="txla-experience-edit" data-txla-experience-edit data-attorney-id="<?php echo esc_attr((string) $post_id); ?>">
								<details>
									<summary><?php esc_html_e('Add or edit your work experience, honors, associations, education, and publications', 'tx-law-advisor'); ?></summary>
									<?php if ($attorney_can_engage) : ?>
										<?php foreach ($resume_sections as $section_key => $cfg) :
											$rows = TXLA_Utils::get_attorney_resume_section($post_id, $section_key);
										?>
											<div class="txla-experience-editor" data-section="<?php echo esc_attr($section_key); ?>" data-fields="<?php echo esc_attr(wp_json_encode($cfg['fields'])); ?>">
												<h4><?php echo esc_html((string) $cfg['label']); ?></h4>
												<div class="txla-experience-editor__rows" data-rows='<?php echo esc_attr(wp_json_encode($rows)); ?>'></div>
												<div class="txla-experience-editor__actions">
													<button type="button" class="txla-button-secondary" data-txla-add-row><?php esc_html_e('Add row', 'tx-law-advisor'); ?></button>
													<button type="button" class="txla-button" data-txla-save-section><?php esc_html_e('Save section', 'tx-law-advisor'); ?></button>
												</div>
												<div class="txla-form-message" role="status" aria-live="polite"></div>
											</div>
										<?php endforeach; ?>
									<?php else : ?>
										<p class="txla-muted"><?php esc_html_e('Adding biography sections requires an active Standard ($30/mo) or Featured subscription.', 'tx-law-advisor'); ?></p>
									<?php endif; ?>
								</details>
							</div>
						<?php endif; ?>
					</section>
				<?php endif; ?>

				<?php
				// Recent Q&A answers — public engagement signal that doubles as
				// SEO surface for indexed Q&A pages. Only render when the
				// attorney has at least one approved answer.
				if (TXLA_Utils::qa_enabled()) :
					$recent_answers = TXLA_QA::recent_answers_by_attorney($post_id, 5);
					if (! empty($recent_answers)) :
				?>
					<section class="txla-section-card txla-recent-answers-card">
						<h2><?php
							/* translators: %s firm or attorney name */
							echo esc_html(sprintf(__('Recent Legal Q&A Answers from %s', 'tx-law-advisor'), get_the_title($post_id)));
						?></h2>
						<ul class="txla-recent-answers">
							<?php foreach ($recent_answers as $ans) : ?>
								<li>
									<a href="<?php echo esc_url((string) $ans['question_url']); ?>" class="txla-recent-answers__title"><?php echo esc_html((string) $ans['question_title']); ?></a>
									<p class="txla-recent-answers__excerpt"><?php echo esc_html((string) $ans['excerpt']); ?></p>
								</li>
							<?php endforeach; ?>
						</ul>
						<?php $qa_index = TXLA_Utils::qa_index_url(); ?>
						<?php if ($qa_index) : ?>
							<p style="margin-top:8px;"><a class="txla-button-secondary" href="<?php echo esc_url($qa_index); ?>"><?php esc_html_e('Browse all Legal Questions →', 'tx-law-advisor'); ?></a></p>
						<?php endif; ?>
					</section>
				<?php
					endif;
				endif;
				?>

				<?php
				// Endorsements card — visible to everyone, with an inline endorse
				// form for other subscribed attorneys.
				if (! empty($endorsements) || $visitor_can_endorse) :
				?>
					<section class="txla-section-card txla-endorsements-card">
						<h2><?php
							/* translators: %s firm or attorney name */
							echo esc_html(sprintf(__('%s\'s Lawyer Endorsements', 'tx-law-advisor'), get_the_title($post_id)));
						?></h2>

						<?php if (! empty($endorsements)) : ?>
							<ul class="txla-endorsement-list">
								<?php foreach ($endorsements as $e) :
									$endorser = $e['endorser'];
								?>
									<li class="txla-endorsement">
										<aside>
											<?php if (! empty($endorser['photo_url'])) : ?>
												<a href="<?php echo esc_url((string) $endorser['permalink']); ?>"><img class="txla-endorsement__avatar" src="<?php echo esc_url((string) $endorser['photo_url']); ?>" alt="" /></a>
											<?php else : ?>
												<span class="txla-endorsement__avatar txla-endorsement__avatar--placeholder" aria-hidden="true"></span>
											<?php endif; ?>
										</aside>
										<div>
											<a class="txla-endorsement__name" href="<?php echo esc_url((string) $endorser['permalink']); ?>"><?php echo esc_html((string) $endorser['name']); ?></a>
											<?php if (! empty($endorser['practice_areas'])) : ?>
												<span class="txla-endorsement__practice"><?php echo esc_html(implode(' • ', (array) $endorser['practice_areas'])); ?></span>
											<?php endif; ?>
											<?php if (! empty($e['relationship'])) : ?>
												<span class="txla-endorsement__rel"><?php echo esc_html((string) $e['relationship']); ?></span>
											<?php endif; ?>
											<div class="txla-endorsement__msg"><?php echo wp_kses_post((string) $e['message']); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
										</div>
									</li>
								<?php endforeach; ?>
							</ul>
						<?php else : ?>
							<p class="txla-muted"><?php esc_html_e('No endorsements yet.', 'tx-law-advisor'); ?></p>
						<?php endif; ?>

						<?php if ($visitor_can_endorse) : ?>
							<form class="txla-endorsement-form" data-txla-endorse data-attorney-id="<?php echo esc_attr((string) $post_id); ?>">
								<h3><?php esc_html_e('Endorse this attorney', 'tx-law-advisor'); ?></h3>
								<label>
									<?php esc_html_e('Your relationship', 'tx-law-advisor'); ?>
									<input type="text" name="relationship" placeholder="<?php esc_attr_e('Fellow lawyer in community, co-counsel, opposing counsel…', 'tx-law-advisor'); ?>" />
								</label>
								<label>
									<?php esc_html_e('Endorsement', 'tx-law-advisor'); ?>
									<textarea name="message" rows="4" required></textarea>
								</label>
								<div class="txla-form-message" role="status" aria-live="polite"></div>
								<button class="txla-button" type="submit"><?php esc_html_e('Submit Endorsement', 'tx-law-advisor'); ?></button>
							</form>
						<?php endif; ?>
					</section>
				<?php endif; ?>

				<?php if ($can_edit) : ?>
					<section class="txla-section-card">
						<h2><?php esc_html_e('Edit Approved Profile', 'tx-law-advisor'); ?></h2>
						<form class="txla-profile-edit-form txla-form-grid" data-attorney-id="<?php echo esc_attr((string) $post_id); ?>" enctype="multipart/form-data" method="post">
							<label>
								<?php esc_html_e('Firm / Law Office Name', 'tx-law-advisor'); ?>
								<input type="text" name="firm_name" value="<?php echo esc_attr($firm_name); ?>" placeholder="<?php esc_attr_e('e.g. Smith & Garcia Law, PLLC', 'tx-law-advisor'); ?>" />
								<small class="txla-muted"><?php esc_html_e('Shown next to your name when you answer Q&A or send messages.', 'tx-law-advisor'); ?></small>
							</label>
							<div class="txla-editor-field">
								<span class="txla-field-label"><?php esc_html_e('About', 'tx-law-advisor'); ?></span>
								<?php
								// Prefer the canonical wp-admin post body so any admin-side
								// edits show up in this editor too. Front-end saves write
								// both back, so they stay in sync going forward.
								$about_editor_value = $post_body_about !== '' ? $post_body_about : $editable_about;
								wp_editor(
									$about_editor_value,
									'txla_editable_about',
									array(
										'textarea_name' => 'editable_about',
										'textarea_rows' => 10,
										'media_buttons' => false,
										'teeny'         => true,
										'quicktags'     => true,
										'tinymce'       => array(
											'toolbar1' => 'formatselect,bold,italic,underline,bullist,numlist,link,unlink',
											'toolbar2' => '',
										),
									)
								);
								?>
							</div>
							<label>
								<?php esc_html_e('Profile photo', 'tx-law-advisor'); ?>
								<input type="file" name="logo" accept="image/jpeg,image/png,image/webp,image/gif" />
								<span class="txla-muted" style="display:block;margin-top:6px;font-size:13px;">
									<?php esc_html_e('JPEG, PNG, WebP, or GIF, up to 4 MB. Updates your directory photo and WordPress featured image.', 'tx-law-advisor'); ?>
								</span>
							</label>
							<div class="txla-grid-2">
								<label>
									<?php esc_html_e('Phone', 'tx-law-advisor'); ?>
									<input type="text" name="phone" value="<?php echo esc_attr($phone); ?>" />
								</label>
								<label>
									<?php esc_html_e('Website', 'tx-law-advisor'); ?>
									<input type="url" name="site" value="<?php echo esc_attr($site_url); ?>" />
								</label>
							</div>
							<div class="txla-grid-2">
								<label>
									<?php esc_html_e('TexasBar.com Profile URL', 'tx-law-advisor'); ?>
									<input type="url"
										name="texas_bar_profile_url"
										value="<?php echo esc_attr($texas_bar_profile_url); ?>"
										placeholder="https://www.texasbar.com/..." />
									<small class="txla-muted"><?php esc_html_e('Shown as a “TexasBar.com Profile” button on your public profile.', 'tx-law-advisor'); ?></small>
								</label>
								<label>
									<?php esc_html_e('TBLS.org Profile URL', 'tx-law-advisor'); ?>
									<input type="url"
										name="tbls_profile_url"
										value="<?php echo esc_attr($tbls_profile_url); ?>"
										placeholder="https://www.tbls.org/profile/..." />
									<small class="txla-muted"><?php esc_html_e('Button only renders when at least one Texas Board Certification is set for this profile.', 'tx-law-advisor'); ?></small>
								</label>
							</div>
							<label>
								<?php esc_html_e('Practice Areas', 'tx-law-advisor'); ?>
								<select name="practice_areas[]" multiple size="6">
									<?php foreach ($all_terms as $term) : ?>
										<option value="<?php echo esc_attr((string) $term->term_id); ?>" <?php selected(has_term($term->term_id, 'txla_practice_area', $post_id)); ?>><?php echo esc_html($term->name); ?></option>
									<?php endforeach; ?>
								</select>
							</label>
							<div class="txla-form-message" role="status" aria-live="polite"></div>
							<div><button class="txla-button" type="submit"><?php esc_html_e('Save Approved Profile', 'tx-law-advisor'); ?></button></div>
						</form>
					</section>
				<?php endif; ?>

				<?php if (TXLA_Utils::inquiry_form_enabled()) :
					$urgencies = TXLA_Inquiry::urgencies();
					?>
					<section class="txla-section-card txla-inquiry-card" id="contact-firm">
						<h2><?php
							/* translators: %s: firm name */
							echo esc_html(sprintf(__('Contact %s', 'tx-law-advisor'), get_the_title($post_id)));
						?></h2>
						<p class="txla-muted"><?php esc_html_e('Send a brief message describing what you need help with. The firm will reply directly to your email.', 'tx-law-advisor'); ?></p>

						<form class="txla-inquiry-form txla-form-grid" data-attorney-id="<?php echo esc_attr((string) $post_id); ?>">
							<input type="hidden" name="rendered_at" value="<?php echo esc_attr((string) time()); ?>" />
							<div class="txla-honeypot" aria-hidden="true" style="position:absolute;left:-9999px;top:auto;width:1px;height:1px;overflow:hidden;">
								<label>Website (leave blank)<input type="text" name="website" tabindex="-1" autocomplete="off" /></label>
							</div>
							<div class="txla-grid-2">
								<label>
									<?php esc_html_e('Your Name', 'tx-law-advisor'); ?>
									<input type="text" name="name" autocomplete="name" required />
								</label>
								<label>
									<?php esc_html_e('Email', 'tx-law-advisor'); ?>
									<input type="email" name="email" autocomplete="email" required />
								</label>
							</div>
							<div class="txla-grid-2">
								<label>
									<?php esc_html_e('Phone (optional)', 'tx-law-advisor'); ?>
									<input type="tel" name="phone" autocomplete="tel" />
								</label>
								<label>
									<?php esc_html_e('City / ZIP (optional)', 'tx-law-advisor'); ?>
									<input type="text" name="location" />
								</label>
							</div>
							<div class="txla-grid-2">
								<label>
									<?php esc_html_e('Case Type (optional)', 'tx-law-advisor'); ?>
									<input type="text" name="case_type" placeholder="<?php esc_attr_e('e.g. divorce, DUI, business contract', 'tx-law-advisor'); ?>" />
								</label>
								<label>
									<?php esc_html_e('Urgency', 'tx-law-advisor'); ?>
									<select name="urgency">
										<?php foreach ($urgencies as $key => $label) : ?>
											<option value="<?php echo esc_attr($key); ?>"><?php echo esc_html($label); ?></option>
										<?php endforeach; ?>
									</select>
								</label>
							</div>
							<label>
								<?php esc_html_e('How can the firm help? (25 characters min)', 'tx-law-advisor'); ?>
								<textarea name="message" rows="6" minlength="25" required></textarea>
							</label>
							<label class="txla-inline-check">
								<input type="checkbox" name="acr_consent" value="1" required />
								<span><?php esc_html_e('I understand that submitting this inquiry does NOT create an attorney-client relationship and that any communication is not confidential until the attorney confirms representation in writing.', 'tx-law-advisor'); ?></span>
							</label>
							<div class="txla-form-message" role="status" aria-live="polite"></div>
							<div><button class="txla-button" type="submit"><?php esc_html_e('Send Inquiry', 'tx-law-advisor'); ?></button></div>
						</form>
					</section>
				<?php endif; ?>

				<section class="txla-section-card">
					<h2><?php esc_html_e('Site Reviews', 'tx-law-advisor'); ?></h2>
					<div class="txla-review-list" data-attorney-id="<?php echo esc_attr((string) $post_id); ?>" aria-live="polite"></div>
					<form class="txla-review-form" data-attorney-id="<?php echo esc_attr((string) $post_id); ?>">
						<input type="hidden" name="rendered_at" value="<?php echo esc_attr((string) time()); ?>" />
						<div class="txla-honeypot" aria-hidden="true" style="position:absolute;left:-9999px;top:auto;width:1px;height:1px;overflow:hidden;">
							<label>Website (leave blank)<input type="text" name="website" tabindex="-1" autocomplete="off" /></label>
						</div>
						<div class="txla-grid-2">
							<label>
								<?php esc_html_e('Name', 'tx-law-advisor'); ?>
								<input type="text" name="name" <?php disabled(is_user_logged_in()); ?> />
							</label>
							<label>
								<?php esc_html_e('Email', 'tx-law-advisor'); ?>
								<input type="email" name="email" <?php disabled(is_user_logged_in()); ?> />
							</label>
						</div>
						<div class="txla-rating-field">
							<span class="txla-rating-field__label"><?php esc_html_e('Your Rating', 'tx-law-advisor'); ?></span>
							<div class="txla-star-input" role="radiogroup" aria-label="<?php esc_attr_e('Your rating', 'tx-law-advisor'); ?>">
								<?php for ($i = 5; $i >= 1; $i--) : ?>
									<input class="txla-star-input__radio" type="radio" id="txla-star-<?php echo esc_attr((string) $post_id); ?>-<?php echo esc_attr((string) $i); ?>" name="rating" value="<?php echo esc_attr((string) $i); ?>" <?php checked(5, $i); ?> />
									<label class="txla-star-input__star" for="txla-star-<?php echo esc_attr((string) $post_id); ?>-<?php echo esc_attr((string) $i); ?>" title="<?php
										/* translators: %d: star count */
										echo esc_attr(sprintf(_n('%d star', '%d stars', $i, 'tx-law-advisor'), $i));
									?>" aria-label="<?php
										echo esc_attr(sprintf(_n('%d star', '%d stars', $i, 'tx-law-advisor'), $i));
									?>">★</label>
								<?php endfor; ?>
							</div>
						</div>
						<label>
							<?php esc_html_e('Review', 'tx-law-advisor'); ?>
							<textarea name="content" rows="5" required></textarea>
						</label>
						<div class="txla-form-message" role="status" aria-live="polite"></div>
						<div><button class="txla-button" type="submit"><?php esc_html_e('Submit Site Review', 'tx-law-advisor'); ?></button></div>
					</form>
				</section>
			</div>

			<aside class="txla-profile-aside">
				<section class="txla-sidebar-card txla-profile-contact-card">
					<h2><?php esc_html_e('Office & contact', 'tx-law-advisor'); ?></h2>
					<?php if ($phone) : ?>
						<p style="margin:0 0 10px;">
							<strong><?php esc_html_e('Phone', 'tx-law-advisor'); ?></strong><br />
							<a href="tel:<?php echo esc_attr((string) preg_replace('/\D+/', '', $phone)); ?>"><?php echo esc_html($phone); ?></a>
						</p>
					<?php endif; ?>
					<?php if ($public_email) : ?>
						<p style="margin:0 0 10px;">
							<strong><?php esc_html_e('Email', 'tx-law-advisor'); ?></strong><br />
							<a href="mailto:<?php echo esc_attr($public_email); ?>"><?php echo esc_html($public_email); ?></a>
						</p>
					<?php endif; ?>
					<?php if ($address) : ?>
						<p class="txla-muted" style="margin:0 0 10px;font-size:14px;line-height:1.5;">
							<strong><?php esc_html_e('Address', 'tx-law-advisor'); ?></strong><br />
							<?php echo nl2br(esc_html($address)); ?>
						</p>
					<?php endif; ?>
					<?php if (! $phone && ! $public_email && ! $address) : ?>
						<p class="txla-muted" style="margin:0;"><?php esc_html_e('Contact details will appear here once they are added in the directory admin.', 'tx-law-advisor'); ?></p>
					<?php endif; ?>
					<?php if ($site_url) : ?>
						<p style="margin:12px 0 0;">
							<a class="txla-button-secondary" href="<?php echo esc_url($site_url); ?>" target="_blank" rel="noopener"><?php esc_html_e('Firm website', 'tx-law-advisor'); ?></a>
						</p>
					<?php endif; ?>
				</section>

				<section class="txla-sidebar-card txla-acr-notice">
					<h2><?php esc_html_e('Before you contact this firm', 'tx-law-advisor'); ?></h2>
					<p class="txla-muted" style="font-size:13px;">
						<?php esc_html_e('Submitting an inquiry through this directory does NOT create an attorney-client relationship and does not make any communication confidential. Please do not send time-sensitive or sensitive case details until the attorney has confirmed representation in writing.', 'tx-law-advisor'); ?>
					</p>
				</section>

				<?php
				// Privacy: only the verified claimant or a WP admin gets to see the
				// firm's subscription/featured/ad billing state. Visitors and other
				// signed-in users still get a one-line "Claim This Profile" call to
				// action when the listing is unclaimed or has been rejected.
				$is_admin_viewer    = current_user_can('manage_options');
				$can_view_billing   = $is_admin_viewer || ($is_claimant && 'approved' === $claim_status);
				?>

				<?php if ($can_view_billing) : ?>
					<section class="txla-sidebar-card">
						<h2><?php esc_html_e('Claim & Billing', 'tx-law-advisor'); ?></h2>
						<p><strong><?php esc_html_e('Claim:', 'tx-law-advisor'); ?></strong> <?php echo $status_pill($claim_status); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>
						<p><strong><?php esc_html_e('Subscription:', 'tx-law-advisor'); ?></strong> <?php echo $status_pill($subscription_status); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>
						<p><strong><?php esc_html_e('Featured:', 'tx-law-advisor'); ?></strong> <?php echo $status_pill($featured_status); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>

						<?php if ($show_blocked_blurb) : ?>
							<p class="txla-muted"><?php esc_html_e('All purchases are blocked until claim approval. Featured and ad purchases remain pending until manually approved by an admin.', 'tx-law-advisor'); ?></p>
						<?php endif; ?>

						<div class="txla-grid-2">
							<button class="txla-button" type="button" data-txla-checkout data-attorney-id="<?php echo esc_attr((string) $post_id); ?>" data-product-type="subscription"><?php esc_html_e('Start Subscription', 'tx-law-advisor'); ?></button>
							<button class="txla-button-secondary" type="button" data-txla-checkout data-attorney-id="<?php echo esc_attr((string) $post_id); ?>" data-product-type="featured"><?php esc_html_e('Buy Featured', 'tx-law-advisor'); ?></button>
						</div>
						<?php if ($primary_ad_slot && ! empty($primary_ad_slot['placement']) && ! empty($primary_ad_slot['price'])) : ?>
							<p style="margin-top:12px;">
								<button
									class="txla-button-secondary"
									type="button"
									data-txla-checkout
									data-attorney-id="<?php echo esc_attr((string) $post_id); ?>"
									data-product-type="ad"
									data-placement="<?php echo esc_attr((string) $primary_ad_slot['placement']); ?>"
									data-amount-cents="<?php echo esc_attr((string) $primary_ad_slot['price']); ?>"
								>
									<?php esc_html_e('Buy Ad Placement', 'tx-law-advisor'); ?>
								</button>
							</p>
						<?php endif; ?>
						<p class="txla-muted"><?php esc_html_e('Ad purchases use placement inventory configured in the admin area.', 'tx-law-advisor'); ?></p>
						<div class="txla-purchase-message" role="status" aria-live="polite"></div>
					</section>
				<?php elseif (in_array($claim_status, array('unclaimed', 'rejected'), true)) : ?>
					<section class="txla-sidebar-card">
						<h2><?php esc_html_e('Is this your firm?', 'tx-law-advisor'); ?></h2>
						<p class="txla-muted"><?php esc_html_e('Claim this profile to manage the bio, photo, contact info, and respond to client reviews.', 'tx-law-advisor'); ?></p>
						<?php if (is_user_logged_in()) : ?>
							<form class="txla-claim-form" data-attorney-id="<?php echo esc_attr((string) $post_id); ?>">
								<label>
									<?php esc_html_e('Upload credentials (PDF, JPG, PNG)', 'tx-law-advisor'); ?>
									<input type="file" accept=".pdf,image/jpeg,image/png" multiple required />
								</label>
								<div class="txla-form-message" role="status" aria-live="polite"></div>
								<div><button class="txla-button" type="submit"><?php esc_html_e('Claim This Profile', 'tx-law-advisor'); ?></button></div>
							</form>
						<?php else : ?>
							<p>
								<a class="txla-button" href="<?php echo esc_url(TXLA_Utils::login_url() ?: wp_login_url(get_permalink($post_id))); ?>"><?php esc_html_e('Sign in to claim', 'tx-law-advisor'); ?></a>
							</p>
						<?php endif; ?>
					</section>
				<?php elseif ('pending_verification' === $claim_status && $is_claimant) : ?>
					<section class="txla-sidebar-card">
						<h2><?php esc_html_e('Claim Submitted', 'tx-law-advisor'); ?></h2>
						<p><?php esc_html_e('Your claim is currently awaiting admin review. We\'ll email you when it\'s approved.', 'tx-law-advisor'); ?></p>
					</section>
				<?php endif; ?>

				<?php
				$social_links = array_filter(array(
					'Facebook'  => (string) get_post_meta($post_id, 'facebook', true),
					'Instagram' => (string) get_post_meta($post_id, 'instagram', true),
					'LinkedIn'  => (string) get_post_meta($post_id, 'linkedin', true),
					'Twitter'   => (string) get_post_meta($post_id, 'twitter', true),
					'YouTube'   => (string) get_post_meta($post_id, 'youtube', true),
					'TikTok'    => (string) get_post_meta($post_id, 'tiktok', true),
				));
				?>
				<?php if (! empty($social_links)) : ?>
					<section class="txla-sidebar-card">
						<h2><?php esc_html_e('Social & links', 'tx-law-advisor'); ?></h2>
						<ul>
							<?php foreach ($social_links as $label => $url) : ?>
								<li><a href="<?php echo esc_url($url); ?>" target="_blank" rel="noopener"><?php echo esc_html($label); ?></a></li>
							<?php endforeach; ?>
						</ul>
					</section>
				<?php endif; ?>
			</aside>
		</div>
	</div>
</main>

<?php
get_footer();
