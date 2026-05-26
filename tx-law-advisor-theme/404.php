<?php
/**
 * 404.
 */
if (! defined('ABSPATH')) {
	exit;
}
get_header();
?>

<section class="tx-page-content">
	<div class="tx-container">
		<div class="tx-404">
			<div class="tx-404__num">404</div>
			<h1 style="text-transform:uppercase;letter-spacing:1px;color:var(--tx-navy);"><?php esc_html_e('Case not found', 'tx-law-advisor-theme'); ?></h1>
			<p class="tx-lede" style="max-width:54ch;margin:0 auto var(--tx-space-6);"><?php esc_html_e('The page you were looking for has been moved or never existed. Browse the directory or head back to the homepage.', 'tx-law-advisor-theme'); ?></p>
			<div style="display:inline-flex;gap:12px;flex-wrap:wrap;justify-content:center;">
				<a class="tx-btn" href="<?php echo esc_url(txla_directory_url()); ?>"><?php esc_html_e('Browse Directory', 'tx-law-advisor-theme'); ?></a>
				<a class="tx-btn-ghost" href="<?php echo esc_url(home_url('/')); ?>"><?php esc_html_e('Back to Home', 'tx-law-advisor-theme'); ?></a>
			</div>
		</div>
	</div>
</section>

<?php
get_footer();
