<?php
/**
 * Site header.
 */

if (! defined('ABSPATH')) {
	exit;
}
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo('charset'); ?>" />
	<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover" />
	<meta name="theme-color" content="#243164" />
	<link rel="profile" href="https://gmpg.org/xfn/11" />
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<a class="skip-link" href="#tx-content"><?php esc_html_e('Skip to content', 'tx-law-advisor-theme'); ?></a>

<header class="tx-site-header" id="tx-site-header" data-tx-header>
	<div class="tx-container tx-site-header__inner">
		<a class="tx-site-header__brand" href="<?php echo esc_url(home_url('/')); ?>" aria-label="<?php echo esc_attr(get_bloginfo('name')); ?>">
			<?php txla_render_logo('horizontal-color', 'tx-brand-mark'); ?>
		</a>

		<button class="tx-nav-toggle" type="button" aria-expanded="false" aria-controls="tx-primary-nav" data-tx-nav-toggle>
			<span class="tx-nav-toggle__bar" aria-hidden="true"></span>
			<span class="tx-nav-toggle__bar" aria-hidden="true"></span>
			<span class="tx-nav-toggle__bar" aria-hidden="true"></span>
			<span class="screen-reader-text"><?php esc_html_e('Toggle menu', 'tx-law-advisor-theme'); ?></span>
		</button>

		<nav class="tx-site-header__nav" id="tx-primary-nav" aria-label="<?php esc_attr_e('Primary', 'tx-law-advisor-theme'); ?>">
			<?php
			// Primary menu from Appearance → Menus (theme_location primary).
			// Desktop duplicates for Sign In / List Your Firm are suppressed via CSS;
			// on small screens the header CTAs are tightened so the directory CTA
			// can live here when it is not already present in the menu.
			txla_render_primary_menu();
			if (function_exists('txla_render_megamenus')) {
				txla_render_megamenus();
			}
			if (! is_user_logged_in() && function_exists('txla_primary_menu_links_to') && ! txla_primary_menu_links_to(txla_register_url())) :
				?>
			<a class="tx-nav-mobile-register" href="<?php echo esc_url(txla_register_url()); ?>"><?php esc_html_e('Register', 'tx-law-advisor-theme'); ?></a>
			<?php endif; ?>

			<?php
			// Mobile-only Inbox link inside the drawer (the desktop pill lives in
			// `.tx-site-header__actions`). Hidden on desktop via CSS so we don't
			// duplicate the action.
			if (is_user_logged_in() && class_exists('TXLA_Utils') && TXLA_Utils::messaging_enabled()) :
				$inbox_url = TXLA_Utils::messages_url();
				if ($inbox_url) :
					$unread = class_exists('TXLA_Messaging') ? TXLA_Messaging::unread_count(get_current_user_id()) : 0;
					?>
				<a class="tx-nav-mobile-inbox" href="<?php echo esc_url($inbox_url); ?>">
					<span class="tx-nav-mobile-inbox__icon" aria-hidden="true">✉</span>
					<span class="tx-nav-mobile-inbox__label"><?php esc_html_e('Inbox', 'tx-law-advisor-theme'); ?></span>
					<?php if ($unread > 0) : ?>
						<span class="tx-nav-mobile-inbox__badge"><?php echo esc_html((string) min(99, $unread)); ?></span>
						<span class="screen-reader-text"><?php
							echo esc_html(sprintf(_n('%d unread message', '%d unread messages', $unread, 'tx-law-advisor-theme'), $unread));
						?></span>
					<?php endif; ?>
				</a>
				<?php
				endif;
			endif;
			?>
		</nav>

		<div class="tx-site-header__actions">
			<?php
			if (is_user_logged_in() && class_exists('TXLA_Utils') && TXLA_Utils::messaging_enabled()) :
				$inbox_url = TXLA_Utils::messages_url();
				if ($inbox_url) :
					$unread = class_exists('TXLA_Messaging') ? TXLA_Messaging::unread_count(get_current_user_id()) : 0;
					?>
				<a class="tx-header-inbox" href="<?php echo esc_url($inbox_url); ?>" aria-label="<?php esc_attr_e('Open inbox', 'tx-law-advisor-theme'); ?>">
					<span class="tx-header-inbox__icon" aria-hidden="true">✉</span>
					<span class="tx-header-inbox__label"><?php esc_html_e('Inbox', 'tx-law-advisor-theme'); ?></span>
					<?php if ($unread > 0) : ?>
						<span class="tx-header-inbox__badge" aria-hidden="true"><?php echo esc_html((string) min(99, $unread)); ?></span>
						<span class="screen-reader-text"><?php
							echo esc_html(sprintf(_n('%d unread message', '%d unread messages', $unread, 'tx-law-advisor-theme'), $unread));
						?></span>
					<?php endif; ?>
				</a>
				<?php
				endif;
			endif;
			?>
			<?php if (is_user_logged_in()) : ?>
				<a class="tx-btn-secondary" href="<?php echo esc_url(wp_logout_url(home_url('/'))); ?>"><?php esc_html_e('Log Out', 'tx-law-advisor-theme'); ?></a>
			<?php else : ?>
				<a class="tx-btn-ghost" href="<?php echo esc_url(txla_login_url()); ?>"><?php esc_html_e('Sign In', 'tx-law-advisor-theme'); ?></a>
				<a class="tx-btn" href="<?php echo esc_url(txla_register_url()); ?>"><?php esc_html_e('Register', 'tx-law-advisor-theme'); ?></a>
			<?php endif; ?>
		</div>
	</div>
</header>

<main id="tx-content" class="tx-main">
