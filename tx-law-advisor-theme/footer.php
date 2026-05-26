<?php
/**
 * Site footer.
 */

if (! defined('ABSPATH')) {
	exit;
}
?>
</main><!-- #tx-content -->

<footer class="tx-site-footer" role="contentinfo">
	<div class="tx-container">
		<div class="tx-footer-grid">
			<div class="tx-footer-brand">
				<?php txla_render_logo('horizontal-white'); ?>
				<p><?php esc_html_e('The verified directory of Texas attorneys. Map-first browsing, trusted reviews, and a transparent claim flow for firms across the state.', 'tx-law-advisor-theme'); ?></p>
			</div>

			<div class="tx-footer-col">
				<h6><?php esc_html_e('For Clients', 'tx-law-advisor-theme'); ?></h6>
				<ul>
					<li><a href="<?php echo esc_url(txla_directory_url()); ?>"><?php esc_html_e('Find an Attorney', 'tx-law-advisor-theme'); ?></a></li>
					<li><a href="<?php echo esc_url(txla_practice_area_index_url()); ?>"><?php esc_html_e('Browse by Practice Area', 'tx-law-advisor-theme'); ?></a></li>
					<li><a href="<?php echo esc_url(home_url('/blog/')); ?>"><?php esc_html_e('Legal Insights', 'tx-law-advisor-theme'); ?></a></li>
				</ul>
			</div>

			<div class="tx-footer-col">
				<h6><?php esc_html_e('For Firms', 'tx-law-advisor-theme'); ?></h6>
				<ul>
					<li><a href="<?php echo esc_url(txla_register_url()); ?>"><?php esc_html_e('List Your Firm', 'tx-law-advisor-theme'); ?></a></li>
					<li><a href="<?php echo esc_url(txla_login_url()); ?>"><?php esc_html_e('Sign In', 'tx-law-advisor-theme'); ?></a></li>
					<li><a href="<?php echo esc_url(home_url('/claim/')); ?>"><?php esc_html_e('Claim Your Profile', 'tx-law-advisor-theme'); ?></a></li>
				</ul>
			</div>

			<div class="tx-footer-col">
				<h6><?php esc_html_e('Company', 'tx-law-advisor-theme'); ?></h6>
				<?php
				if (has_nav_menu('footer')) {
					wp_nav_menu(array(
						'theme_location' => 'footer',
						'container'      => false,
						'menu_class'     => '',
						'depth'          => 1,
						'fallback_cb'    => false,
					));
				} else {
					echo '<ul>';
					echo '<li><a href="' . esc_url(home_url('/about/')) . '">' . esc_html__('About', 'tx-law-advisor-theme') . '</a></li>';
					echo '<li><a href="' . esc_url(home_url('/contact/')) . '">' . esc_html__('Contact', 'tx-law-advisor-theme') . '</a></li>';
					echo '</ul>';
				}
				?>
			</div>
		</div>

		<div class="tx-footer-bottom">
			<div>&copy; <?php echo esc_html(date('Y')); ?> <?php echo esc_html(get_bloginfo('name')); ?>. <?php esc_html_e('Lawless Media Ltd.', 'tx-law-advisor-theme'); ?></div>
			<div class="tx-footer-bottom__legal">
				<?php
				if (has_nav_menu('legal')) {
					wp_nav_menu(array(
						'theme_location' => 'legal',
						'container'      => false,
						'menu_class'     => '',
						'depth'          => 1,
						'items_wrap'     => '%3$s',
						'fallback_cb'    => false,
					));
				} else {
					echo '<a href="' . esc_url(home_url('/privacy/')) . '">' . esc_html__('Privacy', 'tx-law-advisor-theme') . '</a>';
					echo '<a href="' . esc_url(home_url('/terms/')) . '">' . esc_html__('Terms', 'tx-law-advisor-theme') . '</a>';
					echo '<a href="' . esc_url(home_url('/disclaimer/')) . '">' . esc_html__('Disclaimer', 'tx-law-advisor-theme') . '</a>';
				}
				?>
			</div>
		</div>

		<?php
		// TX Bar advertising disclaimer — rendered INSIDE the footer (not as a
		// floating strip below). The plugin sees TXLA_THEME_RENDERS_DISCLAIMER
		// and skips the floating fallback.
		if (function_exists('txla') && method_exists(txla(), 'render_disclaimer_inline')) {
			txla()->render_disclaimer_inline();
		}
		?>
	</div>
</footer>

<?php wp_footer(); ?>
</body>
</html>
