<?php
/**
 * Front page — marketing chrome around [txla_directory].
 */

if (! defined('ABSPATH')) {
	exit;
}

get_header();

$attorney_count = txla_attorney_count();
$practice_count = txla_practice_area_count();
?>

<section class="tx-hero">
	<div class="tx-container tx-hero__inner">
		<div>
			<span class="tx-eyebrow"><?php esc_html_e('Verified Texas Attorneys', 'tx-law-advisor-theme'); ?></span>
			<h1 class="tx-display"><?php esc_html_e('Find a Texas Attorney You Can Trust', 'tx-law-advisor-theme'); ?></h1>
			<p><?php esc_html_e('Map-first browsing across every Texas county. Verified credentials, real client reviews, and transparent practice-area expertise — without the marketplace noise.', 'tx-law-advisor-theme'); ?></p>

			<div class="tx-hero__actions">
				<a class="tx-btn" href="<?php echo esc_url(txla_directory_url()); ?>"><?php esc_html_e('Browse Directory', 'tx-law-advisor-theme'); ?></a>
				<a class="tx-btn-on-dark" href="<?php echo esc_url(txla_register_url()); ?>"><?php esc_html_e('Are You an Attorney?', 'tx-law-advisor-theme'); ?></a>
			</div>

			<div class="tx-hero__meta">
				<span><strong><?php echo esc_html(number_format_i18n($attorney_count)); ?></strong> <?php esc_html_e('attorneys & firms', 'tx-law-advisor-theme'); ?></span>
				<span><strong><?php echo esc_html(number_format_i18n($practice_count)); ?></strong> <?php esc_html_e('practice areas', 'tx-law-advisor-theme'); ?></span>
				<span><strong>254</strong> <?php esc_html_e('Texas counties', 'tx-law-advisor-theme'); ?></span>
			</div>
		</div>

		<div class="tx-hero__visual" aria-hidden="true">
			<?php
			$video_base = trailingslashit(get_stylesheet_directory_uri()) . 'assets/video/';
			?>
			<video
				class="tx-hero__video"
				autoplay
				muted
				loop
				playsinline
				webkit-playsinline="true"
				disablepictureinpicture
				disableremoteplayback
				preload="auto"
				poster=""
			>
				<source src="<?php echo esc_url($video_base . 'tx-capitol-home.mp4'); ?>" type="video/mp4" />
				<source src="<?php echo esc_url($video_base . 'tx-capitol-home.webm'); ?>" type="video/webm" />
			</video>
		</div>
	</div>
</section>

<section class="tx-section tx-section--paper">
	<div class="tx-container">
		<header style="text-align:center;max-width:64ch;margin:0 auto var(--tx-space-7);">
			<span class="tx-eyebrow" style="justify-content:center;"><?php esc_html_e('How It Works', 'tx-law-advisor-theme'); ?></span>
			<h2><?php esc_html_e('A Better Way to Find Counsel', 'tx-law-advisor-theme'); ?></h2>
			<p class="tx-lede"><?php esc_html_e('Every firm in our directory is verified. Every review is moderated. Every featured attorney has been individually approved by our team.', 'tx-law-advisor-theme'); ?></p>
		</header>

		<div class="tx-feature-row">
			<div class="tx-feature">
				<div class="tx-feature__icon" aria-hidden="true">
					<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="10" r="3"/><path d="M12 2c4.4 0 8 3.5 8 7.8 0 5.7-8 12.2-8 12.2S4 15.5 4 9.8C4 5.5 7.6 2 12 2z"/></svg>
				</div>
				<h3><?php esc_html_e('Map-First Browsing', 'tx-law-advisor-theme'); ?></h3>
				<p><?php esc_html_e('Discover attorneys by location. Custom map pins for every practice area, clustered for easy scanning across major Texas metros.', 'tx-law-advisor-theme'); ?></p>
			</div>

			<div class="tx-feature">
				<div class="tx-feature__icon" aria-hidden="true">
					<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M9 12l2 2 4-4"/><path d="M12 2l8 4v6c0 5-3.5 9-8 10-4.5-1-8-5-8-10V6l8-4z"/></svg>
				</div>
				<h3><?php esc_html_e('Verified Credentials', 'tx-law-advisor-theme'); ?></h3>
				<p><?php esc_html_e('Attorneys submit credentials before they can manage their listings. Our team approves every claim individually.', 'tx-law-advisor-theme'); ?></p>
			</div>

			<div class="tx-feature">
				<div class="tx-feature__icon" aria-hidden="true">
					<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
				</div>
				<h3><?php esc_html_e('Real Reviews', 'tx-law-advisor-theme'); ?></h3>
				<p><?php esc_html_e('Site reviews are moderated, deduplicated, and kept separate from imported Google ratings so you see what other Texans actually said.', 'tx-law-advisor-theme'); ?></p>
			</div>

			<div class="tx-feature">
				<div class="tx-feature__icon" aria-hidden="true">
					<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
				</div>
				<h3><?php esc_html_e('Always Up-to-Date', 'tx-law-advisor-theme'); ?></h3>
				<p><?php esc_html_e('Subscribed firms maintain their own profiles. Inactive listings stay accurate via our quarterly directory refresh.', 'tx-law-advisor-theme'); ?></p>
			</div>
		</div>
	</div>
</section>

<section class="tx-section tx-section--snug">
	<div class="tx-container">
		<?php echo do_shortcode('[txla_directory]'); ?>
	</div>
</section>

<section class="tx-section tx-section--navy">
	<div class="tx-container">
		<div class="tx-stat-band">
			<div class="tx-stat">
				<span class="tx-stat__num"><?php echo esc_html(number_format_i18n($attorney_count)); ?></span>
				<span class="tx-stat__label"><?php esc_html_e('Attorneys & Firms', 'tx-law-advisor-theme'); ?></span>
			</div>
			<div class="tx-stat">
				<span class="tx-stat__num"><?php echo esc_html(number_format_i18n($practice_count)); ?></span>
				<span class="tx-stat__label"><?php esc_html_e('Practice Areas', 'tx-law-advisor-theme'); ?></span>
			</div>
			<div class="tx-stat">
				<span class="tx-stat__num">254</span>
				<span class="tx-stat__label"><?php esc_html_e('Texas Counties', 'tx-law-advisor-theme'); ?></span>
			</div>
			<div class="tx-stat">
				<span class="tx-stat__num">100%</span>
				<span class="tx-stat__label"><?php esc_html_e('Texas-Focused', 'tx-law-advisor-theme'); ?></span>
			</div>
		</div>
	</div>
</section>

<section class="tx-section tx-section--paper">
	<div class="tx-container">
		<div class="tx-cta-module">
			<span class="tx-eyebrow" style="justify-content:center;color:var(--tx-red-signal);"><?php esc_html_e('For Texas Attorneys', 'tx-law-advisor-theme'); ?></span>
			<h2><?php esc_html_e('Own Your Practice. Own Your Profile.', 'tx-law-advisor-theme'); ?></h2>
			<p><?php esc_html_e('Claim your firm, verify your credentials, and unlock featured placement, review responses, and direct lead routing — for $30/month.', 'tx-law-advisor-theme'); ?></p>
			<div class="tx-cta-module__actions">
				<a class="tx-btn" href="<?php echo esc_url(txla_register_url()); ?>"><?php esc_html_e('Create Your Account', 'tx-law-advisor-theme'); ?></a>
				<a class="tx-btn-on-dark" href="<?php echo esc_url(home_url('/about/')); ?>"><?php esc_html_e('Learn More', 'tx-law-advisor-theme'); ?></a>
			</div>
		</div>
	</div>
</section>

<?php
get_footer();
