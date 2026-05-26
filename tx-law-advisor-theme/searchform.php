<?php
/**
 * Custom search form.
 */
if (! defined('ABSPATH')) {
	exit;
}
?>
<form role="search" method="get" class="tx-search-form" action="<?php echo esc_url(home_url('/')); ?>">
	<label class="screen-reader-text" for="tx-search-input"><?php esc_html_e('Search', 'tx-law-advisor-theme'); ?></label>
	<input type="search" id="tx-search-input" name="s" placeholder="<?php esc_attr_e('Search the site…', 'tx-law-advisor-theme'); ?>" value="<?php echo esc_attr(get_search_query()); ?>" />
	<button type="submit"><?php esc_html_e('Search', 'tx-law-advisor-theme'); ?></button>
</form>
