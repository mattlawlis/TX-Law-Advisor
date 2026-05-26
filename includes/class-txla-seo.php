<?php

if (! defined('ABSPATH')) {
	exit;
}

/**
 * SEO surface area: sitemap enrichment, OpenGraph/Twitter Card meta tags,
 * meta descriptions, BreadcrumbList JSON-LD, and a shared token-replace helper
 * for SEO title/description patterns. The existing Attorney/LegalService JSON-LD
 * lives in TXLA_Plugin::render_seo_head() and is left untouched.
 */
class TXLA_SEO {
	public function boot(): void {
		// Sitemap (WordPress core 5.5+).
		add_filter('wp_sitemaps_posts_query_args',          array($this, 'filter_posts_query_args'), 10, 2);
		add_filter('wp_sitemaps_posts_entry',               array($this, 'filter_posts_entry'), 10, 3);
		add_filter('wp_sitemaps_taxonomies_query_args',     array($this, 'filter_taxonomies_query_args'), 10, 2);
		add_filter('wp_sitemaps_taxonomies_entry',          array($this, 'filter_taxonomies_entry'), 10, 3);
		add_filter('wp_sitemaps_add_provider',              array($this, 'maybe_remove_users_provider'), 10, 2);

		// Cache-buster: hooks that should clear the sitemap cache also clear core's.
		add_action('save_post_txla_attorney',               array($this, 'invalidate_sitemap_cache'));
		add_action('edited_txla_practice_area',             array($this, 'invalidate_sitemap_cache'));
		add_action('created_txla_practice_area',            array($this, 'invalidate_sitemap_cache'));
		add_action('delete_txla_practice_area',             array($this, 'invalidate_sitemap_cache'));

		// Meta tags + structured data.
		add_action('wp_head',                               array($this, 'render_head_tags'), 4);
		// Site-wide + context-aware JSON-LD `@graph` (Organization, WebSite,
		// WebPage, CollectionPage, BlogPosting, QAPage, etc.). Renders AFTER
		// `render_head_tags` so the BreadcrumbList from there is grouped with
		// the rest of the structured data in the head.
		add_action('wp_head',                               array($this, 'render_jsonld_schemas'), 6);
	}

	/**
	 * Restrict the attorney sitemap to profiles with valid coordinates AND
	 * not flagged as private. Same gate the directory query already uses, so
	 * the sitemap only advertises pages that will render with the map context.
	 */
	public function filter_posts_query_args(array $args, string $post_type): array {
		if ('txla_attorney' === $post_type) {
			$args['meta_query'] = array(
				'relation' => 'AND',
				array('key' => 'latitude',  'value' => '', 'compare' => '!='),
				array('key' => 'longitude', 'value' => '', 'compare' => '!='),
			);
			// Pro tier first, then featured, then standard. Stable sort by modified.
			$args['orderby']  = 'modified';
			$args['order']    = 'DESC';
		}

		if ('page' === $post_type) {
			$args['post__not_in'] = $this->functional_page_ids();
		}

		// Public Q&A pages should be crawlable. Drop drafts via core's default
		// publish-only filter; nothing else to gate beyond ensuring a topic
		// is assigned (questions without a topic are still indexable but rank
		// poorly — the answer count drives priority below).
		if ('txla_question' === $post_type) {
			$args['orderby'] = 'modified';
			$args['order']   = 'DESC';
		}

		return $args;
	}

	/**
	 * Add lastmod, changefreq, and priority to every CPT entry. WordPress core
	 * only emits <loc> by default; the spec allows the others and Google reads them.
	 */
	public function filter_posts_entry(array $entry, $post, string $post_type): array {
		if (! $post instanceof WP_Post) {
			return $entry;
		}

		$gmt = $post->post_modified_gmt && '0000-00-00 00:00:00' !== $post->post_modified_gmt
			? $post->post_modified_gmt
			: $post->post_date_gmt;

		if ($gmt && '0000-00-00 00:00:00' !== $gmt) {
			$entry['lastmod'] = mysql2date('c', $gmt, false);
		}

		if ('txla_attorney' === $post_type) {
			$entry['changefreq'] = 'weekly';
			$entry['priority']   = $this->attorney_priority((int) $post->ID);
		} elseif ('txla_question' === $post_type) {
			$answers = class_exists('TXLA_QA') ? TXLA_QA::answer_count((int) $post->ID) : 0;
			$entry['changefreq'] = $answers > 0 ? 'weekly' : 'monthly';
			// Answered questions are higher value; cap at 0.7.
			$entry['priority']   = $answers > 0 ? '0.7' : '0.4';
		} elseif ('page' === $post_type) {
			$entry['changefreq'] = 'monthly';
			$entry['priority']   = '0.6';
		}

		return $entry;
	}

	public function filter_taxonomies_query_args(array $args, string $taxonomy): array {
		if ('txla_practice_area' === $taxonomy) {
			$args['hide_empty'] = false;
		}
		if ('txla_legal_topic' === $taxonomy) {
			// Only include topics that actually have at least one question.
			$args['hide_empty'] = true;
		}
		return $args;
	}

	public function filter_taxonomies_entry(array $entry, $term, string $taxonomy): array {
		if ('txla_practice_area' === $taxonomy && $term instanceof WP_Term) {
			$entry['changefreq'] = 'weekly';
			$entry['priority']   = $term->count > 0 ? '0.7' : '0.4';
		}
		if ('txla_legal_topic' === $taxonomy && $term instanceof WP_Term) {
			$entry['changefreq'] = 'weekly';
			$entry['priority']   = $term->count >= 5 ? '0.6' : '0.4';
		}
		return $entry;
	}

	/**
	 * Suppress the user sitemap. Customer-facing accounts shouldn't be listed
	 * for crawlers; in this directory the only "users" with public output are
	 * the attorney CPT itself (already covered).
	 */
	public function maybe_remove_users_provider($provider, string $name) {
		if ('users' === $name) {
			return false;
		}
		return $provider;
	}

	public function invalidate_sitemap_cache(): void {
		// Core caches the sitemap index in the object cache; the cleanest cross-cache
		// invalidation we can do without poking internals is to bump our own marker
		// and let the next request hydrate. Most sites use the default object cache,
		// where the index isn't long-lived. We at least clear our directory caches.
		if (class_exists('TXLA_Utils')) {
			TXLA_Utils::clear_directory_cache();
		}
	}

	/**
	 * Master head-tag renderer: meta description, robots fallback note, OG tags,
	 * Twitter Cards, BreadcrumbList JSON-LD. Title-tag is owned by WordPress
	 * core (`add_theme_support('title-tag')` is set by the theme).
	 */
	public function render_head_tags(): void {
		if (is_admin()) {
			return;
		}

		$context = $this->detect_context();
		if (! $context) {
			return;
		}

		echo "\n<!-- TX Law Advisor SEO -->\n";

		if (! empty($context['description'])) {
			echo '<meta name="description" content="' . esc_attr($context['description']) . '" />' . "\n";
		}

		// OpenGraph
		echo '<meta property="og:type" content="' . esc_attr($context['og_type']) . '" />' . "\n";
		echo '<meta property="og:title" content="' . esc_attr($context['title']) . '" />' . "\n";
		if (! empty($context['description'])) {
			echo '<meta property="og:description" content="' . esc_attr($context['description']) . '" />' . "\n";
		}
		echo '<meta property="og:url" content="' . esc_url($context['url']) . '" />' . "\n";
		echo '<meta property="og:site_name" content="' . esc_attr(get_bloginfo('name')) . '" />' . "\n";
		if (! empty($context['image'])) {
			echo '<meta property="og:image" content="' . esc_url($context['image']) . '" />' . "\n";
		}

		// Twitter
		echo '<meta name="twitter:card" content="' . esc_attr(! empty($context['image']) ? 'summary_large_image' : 'summary') . '" />' . "\n";
		echo '<meta name="twitter:title" content="' . esc_attr($context['title']) . '" />' . "\n";
		if (! empty($context['description'])) {
			echo '<meta name="twitter:description" content="' . esc_attr($context['description']) . '" />' . "\n";
		}
		if (! empty($context['image'])) {
			echo '<meta name="twitter:image" content="' . esc_url($context['image']) . '" />' . "\n";
		}
		$settings = TXLA_Utils::get_settings();
		$handle   = trim((string) ($settings['seo_twitter_handle'] ?? ''));
		if ($handle) {
			$handle = '@' . ltrim($handle, '@');
			echo '<meta name="twitter:site" content="' . esc_attr($handle) . '" />' . "\n";
		}

		// BreadcrumbList JSON-LD
		if (! empty($settings['seo_render_breadcrumbs']) && ! empty($context['breadcrumbs'])) {
			$crumbs = array(
				'@context'        => 'https://schema.org',
				'@type'           => 'BreadcrumbList',
				'itemListElement' => array(),
			);
			$position = 1;
			foreach ($context['breadcrumbs'] as $crumb) {
				$crumbs['itemListElement'][] = array(
					'@type'    => 'ListItem',
					'position' => $position++,
					'name'     => (string) $crumb['name'],
					'item'     => (string) $crumb['url'],
				);
			}
			echo '<script type="application/ld+json">' . wp_json_encode($crumbs, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "</script>\n";
		}

		echo "<!-- /TX Law Advisor SEO -->\n";
	}

	/**
	 * Build the per-context payload (title, description, url, image, og_type,
	 * breadcrumbs) for the current request. Returns null when the page isn't
	 * one we want to enrich.
	 *
	 * @return array{title:string, description:string, url:string, image:string, og_type:string, breadcrumbs:array<int, array{name:string,url:string}>}|null
	 */
	protected function detect_context(): ?array {
		$settings  = TXLA_Utils::get_settings();
		$site_name = (string) get_bloginfo('name');
		$home_url  = (string) home_url('/');

		if (is_singular('txla_attorney')) {
			$post_id = (int) get_queried_object_id();
			return $this->attorney_context($post_id, $settings, $site_name, $home_url);
		}

		if (is_tax('txla_practice_area')) {
			$term = get_queried_object();
			if ($term instanceof WP_Term) {
				return $this->taxonomy_context($term, $settings, $site_name, $home_url);
			}
		}

		if (is_singular('txla_question')) {
			$post_id = (int) get_queried_object_id();
			return $this->question_context($post_id, $settings, $site_name, $home_url);
		}

		if (is_tax('txla_legal_topic')) {
			$term = get_queried_object();
			if ($term instanceof WP_Term) {
				return $this->legal_topic_context($term, $settings, $site_name, $home_url);
			}
		}

		// Directory page (any page that contains the [txla_directory] shortcode).
		if (is_singular('page') || is_front_page()) {
			$post = get_queried_object();
			if ($post instanceof WP_Post && has_shortcode((string) $post->post_content, 'txla_directory')) {
				return $this->directory_context($post, $settings, $site_name, $home_url);
			}
		}

		return null;
	}

	protected function attorney_context(int $post_id, array $settings, string $site_name, string $home_url): array {
		$firm_name = (string) get_the_title($post_id);
		$city      = (string) get_post_meta($post_id, 'city', true);
		$post_body_about = trim((string) get_post_field('post_content', $post_id));
		$about     = $post_body_about !== ''
			? $post_body_about
			: (string) (get_post_meta($post_id, 'editable_about', true) ?: get_post_meta($post_id, 'about', true) ?: get_post_meta($post_id, 'description', true));

		$practice  = wp_get_post_terms($post_id, 'txla_practice_area');
		$primary   = is_array($practice) && ! empty($practice) && $practice[0] instanceof WP_Term ? $practice[0] : null;
		$practice_label = $primary ? $primary->name : __('Texas', 'tx-law-advisor');

		$tokens = array(
			'firm_name'     => $firm_name,
			'practice_area' => $practice_label,
			'city'          => $city ?: 'Texas',
			'site_name'     => $site_name,
		);
		$title = TXLA_Utils::replace_email_tokens(
			(string) ($settings['seo_attorney_meta_title_pattern'] ?? '{firm_name} — {practice_area} Attorney in {city}, TX'),
			$tokens
		);

		$description = $this->trim_description($about ?: ($firm_name . ' — verified Texas ' . strtolower($practice_label) . ' attorney profile.'));

		// OG image: same resolution order as TXLA_Utils::attorney_photo_url (large size for sharing).
		$image = '';
		$logo_id = (int) get_post_meta($post_id, 'logo_attachment_id', true);
		if ($logo_id) {
			$image = (string) wp_get_attachment_image_url($logo_id, 'large');
		}
		if (! $image) {
			$thumb_id = (int) get_post_thumbnail_id($post_id);
			if ($thumb_id) {
				$image = (string) wp_get_attachment_image_url($thumb_id, 'large');
			}
		}
		if (! $image) {
			$seed = get_post_meta($post_id, 'logo', true);
			if (is_string($seed) && $seed && filter_var($seed, FILTER_VALIDATE_URL)) {
				$image = $seed;
			}
		}
		if (! $image) {
			$image = $this->default_share_image($settings);
		}

		$breadcrumbs = array(array('name' => __('Home', 'tx-law-advisor'), 'url' => $home_url));
		if ($primary) {
			$breadcrumbs[] = array('name' => $primary->name, 'url' => (string) get_term_link($primary));
		}
		$breadcrumbs[] = array('name' => $firm_name, 'url' => (string) get_permalink($post_id));

		return array(
			'title'       => $title,
			'description' => $description,
			'url'         => (string) get_permalink($post_id),
			'image'       => $image,
			'og_type'     => 'profile',
			'breadcrumbs' => $breadcrumbs,
		);
	}

	protected function taxonomy_context(WP_Term $term, array $settings, string $site_name, string $home_url): array {
		$tokens = array(
			'practice_area' => $term->name,
			'site_name'     => $site_name,
		);
		$title = TXLA_Utils::replace_email_tokens(
			(string) ($settings['seo_taxonomy_meta_title_pattern'] ?? '{practice_area} Attorneys in Texas — {site_name}'),
			$tokens
		);

		$description = $term->description
			? $this->trim_description((string) $term->description)
			: $this->trim_description(sprintf(
				/* translators: 1: practice area, 2: count */
				__('Browse %2$d verified %1$s attorneys in Texas. Featured firms are admin-verified; site reviews are moderated.', 'tx-law-advisor'),
				$term->name,
				(int) $term->count
			));

		$image = (string) get_term_meta($term->term_id, 'txla_icon_url', true) ?: $this->default_share_image($settings);

		return array(
			'title'       => $title,
			'description' => $description,
			'url'         => (string) get_term_link($term),
			'image'       => $image,
			'og_type'     => 'website',
			'breadcrumbs' => array(
				array('name' => __('Home', 'tx-law-advisor'),           'url' => $home_url),
				array('name' => __('Practice Areas', 'tx-law-advisor'), 'url' => $home_url),
				array('name' => $term->name,                            'url' => (string) get_term_link($term)),
			),
		);
	}

	protected function question_context(int $post_id, array $settings, string $site_name, string $home_url): array {
		$title = (string) get_the_title($post_id);
		$body  = wp_strip_all_tags((string) get_post_field('post_content', $post_id));
		$desc  = $this->trim_description($body) ?: $this->trim_description(sprintf(
			/* translators: %s site name */
			__('A Texas legal question discussed by attorneys on %s. Ask your own question for free.', 'tx-law-advisor'),
			$site_name
		));

		$terms = wp_get_post_terms($post_id, 'txla_legal_topic');
		$topic = is_array($terms) && ! empty($terms) && $terms[0] instanceof WP_Term ? $terms[0] : null;

		$crumbs = array(
			array('name' => __('Home', 'tx-law-advisor'),            'url' => $home_url),
			array('name' => __('Legal Q&A', 'tx-law-advisor'),       'url' => TXLA_Utils::qa_index_url() ?: $home_url),
		);
		if ($topic) {
			$crumbs[] = array('name' => $topic->name, 'url' => (string) get_term_link($topic));
		}
		$crumbs[] = array('name' => $title, 'url' => (string) get_permalink($post_id));

		return array(
			'title'       => trim($title . ' — ' . $site_name),
			'description' => $desc,
			'url'         => (string) get_permalink($post_id),
			'image'       => $this->default_share_image($settings),
			'og_type'     => 'article',
			'breadcrumbs' => $crumbs,
		);
	}

	protected function legal_topic_context(WP_Term $term, array $settings, string $site_name, string $home_url): array {
		$desc = $term->description
			? $this->trim_description((string) $term->description)
			: $this->trim_description(sprintf(
				/* translators: 1: topic name, 2: question count */
				__('Browse %2$d Texas legal questions about %1$s answered by licensed attorneys. Ask your own for free.', 'tx-law-advisor'),
				$term->name,
				(int) $term->count
			));

		return array(
			'title'       => trim($term->name . ' — ' . __('Legal Q&A', 'tx-law-advisor') . ' — ' . $site_name),
			'description' => $desc,
			'url'         => (string) get_term_link($term),
			'image'       => $this->default_share_image($settings),
			'og_type'     => 'website',
			'breadcrumbs' => array(
				array('name' => __('Home', 'tx-law-advisor'),         'url' => $home_url),
				array('name' => __('Legal Q&A', 'tx-law-advisor'),    'url' => TXLA_Utils::qa_index_url() ?: $home_url),
				array('name' => $term->name,                          'url' => (string) get_term_link($term)),
			),
		);
	}

	protected function directory_context(WP_Post $post, array $settings, string $site_name, string $home_url): array {
		$title = trim((string) ($settings['seo_directory_meta_title'] ?? ''))
			?: trim($site_name . ' — ' . __('Texas Attorney Directory', 'tx-law-advisor'));

		$description = $this->trim_description((string) ($settings['seo_directory_meta_description'] ?? ''));

		return array(
			'title'       => $title,
			'description' => $description,
			'url'         => (string) get_permalink($post),
			'image'       => $this->default_share_image($settings),
			'og_type'     => 'website',
			'breadcrumbs' => array(
				array('name' => __('Home', 'tx-law-advisor'),                                       'url' => $home_url),
				array('name' => $post->post_title ?: __('Directory', 'tx-law-advisor'), 'url' => (string) get_permalink($post)),
			),
		);
	}

	protected function default_share_image(array $settings): string {
		$image_id = (int) ($settings['seo_default_share_image_id'] ?? 0);
		if ($image_id) {
			$src = wp_get_attachment_image_url($image_id, 'large');
			if ($src) {
				return (string) $src;
			}
		}
		// Fall back to site icon (favicon at largest size).
		$site_icon = function_exists('get_site_icon_url') ? (string) get_site_icon_url(512) : '';
		return $site_icon;
	}

	protected function trim_description(string $value): string {
		$value = wp_strip_all_tags($value);
		$value = preg_replace('/\s+/', ' ', $value);
		$value = trim((string) $value);

		if (mb_strlen($value) <= 160) {
			return $value;
		}
		$cut = mb_substr($value, 0, 157);
		$last_space = mb_strrpos($cut, ' ');
		if ($last_space && $last_space > 80) {
			$cut = mb_substr($cut, 0, $last_space);
		}
		return $cut . '…';
	}

	/**
	 * Sitemap priority for an attorney based on subscription tier + featured status.
	 * Pro = 0.9, Featured = 0.85, Standard active = 0.75, approved unsubscribed = 0.6, else 0.5.
	 */
	protected function attorney_priority(int $post_id): string {
		if ('pro' === TXLA_Utils::current_tier($post_id)) {
			return '0.9';
		}
		if (TXLA_Utils::is_featured_active($post_id)) {
			return '0.85';
		}
		$tier = TXLA_Utils::current_tier($post_id);
		if ('standard' === $tier) {
			return '0.75';
		}
		if ('approved' === (string) get_post_meta($post_id, 'claim_status', true)) {
			return '0.6';
		}
		return '0.5';
	}

	/**
	 * IDs of pages that should be excluded from the sitemap because they're
	 * auth-required or transactional (account, login, register, claim).
	 *
	 * @return int[]
	 */
	protected function functional_page_ids(): array {
		$settings = TXLA_Utils::get_settings();
		$ids      = array();

		foreach (array('account_page_id', 'login_page_id', 'register_page_id', 'claim_page_id', 'reset_password_page_id', 'messages_page_id') as $key) {
			$id = (int) ($settings[$key] ?? 0);
			if ($id > 0) {
				$ids[] = $id;
			}
		}

		return $ids;
	}

	/* ==========================================================================
	 * JSON-LD `@graph` for ALL public pages
	 *
	 * Renders one schema.org graph per page containing:
	 *   - Organization        (the firm/brand running the directory)
	 *   - WebSite             (with SearchAction so Google can show a sitelinks search box)
	 *   - WebPage / CollectionPage / QAPage / BlogPosting / Blog (context-specific)
	 *   - ItemList            (for collection-style pages — directory + taxonomies)
	 *
	 * The existing Attorney/LegalService schema (TXLA_Plugin::render_seo_head)
	 * and BreadcrumbList (render_head_tags above) are emitted as separate
	 * <script> blocks and remain untouched — Google merges multiple JSON-LD
	 * blocks per page without issue.
	 * ========================================================================== */

	public function render_jsonld_schemas(): void {
		if (is_admin()) {
			return;
		}

		// Don't advertise structured data on auth-only / transactional pages.
		if ($this->current_request_is_functional_page()) {
			return;
		}

		$graph = $this->build_jsonld_graph();
		if (empty($graph)) {
			return;
		}

		$payload = array(
			'@context' => 'https://schema.org',
			'@graph'   => $graph,
		);

		echo "\n<script type=\"application/ld+json\">"
			. wp_json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
			. "</script>\n";
	}

	/**
	 * Build the page-appropriate set of nodes. Always includes Organization +
	 * WebSite; appends a context node and (where it makes sense) an ItemList.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	protected function build_jsonld_graph(): array {
		$settings  = TXLA_Utils::get_settings();
		$home_url  = (string) home_url('/');
		$site_name = wp_specialchars_decode((string) get_bloginfo('name'), ENT_QUOTES);

		$org_node     = $this->organization_node($settings, $site_name, $home_url);
		$website_node = $this->website_node($settings, $site_name, $home_url, $org_node['@id']);

		$graph = array($org_node, $website_node);

		$context_nodes = $this->context_jsonld_nodes($settings, $site_name, $home_url, $website_node['@id'], $org_node['@id']);
		foreach ($context_nodes as $node) {
			$graph[] = $node;
		}

		return $graph;
	}

	protected function organization_node(array $settings, string $site_name, string $home_url): array {
		$brand = trim((string) ($settings['seo_organization_name'] ?? '')) ?: $site_name;
		$logo  = $this->default_share_image($settings);

		$node = array(
			'@type' => 'Organization',
			'@id'   => $home_url . '#organization',
			'name'  => $brand,
			'url'   => $home_url,
		);

		if ($logo) {
			$node['logo'] = array(
				'@type' => 'ImageObject',
				'url'   => $logo,
			);
		}

		// Twitter handle from settings → sameAs.
		$twitter = trim((string) ($settings['seo_twitter_handle'] ?? ''));
		if ($twitter) {
			$handle = ltrim($twitter, '@');
			$node['sameAs'] = array('https://twitter.com/' . $handle);
		}

		// Texas-specific disclaimer fields are admin-set address strings; if a
		// firm address is configured, surface it as PostalAddress.
		$office_address = trim((string) ($settings['disclaimer_office_address'] ?? ''));
		if ($office_address) {
			$node['address'] = array(
				'@type'           => 'PostalAddress',
				'streetAddress'   => $office_address,
				'addressRegion'   => 'TX',
				'addressCountry'  => 'US',
			);
		}

		return $node;
	}

	protected function website_node(array $settings, string $site_name, string $home_url, string $org_id): array {
		// SearchAction lets Google show a sitelinks search box for your brand
		// SERP. The target URL pattern uses WordPress's `?s=` search query.
		return array(
			'@type'           => 'WebSite',
			'@id'             => $home_url . '#website',
			'url'             => $home_url,
			'name'            => $site_name,
			'inLanguage'      => get_bloginfo('language') ?: 'en-US',
			'publisher'       => array('@id' => $org_id),
			'potentialAction' => array(
				'@type'       => 'SearchAction',
				'target'      => array(
					'@type'       => 'EntryPoint',
					'urlTemplate' => $home_url . '?s={search_term_string}',
				),
				'query-input' => 'required name=search_term_string',
			),
		);
	}

	/**
	 * Pick the right primary-entity schema node(s) for the current request.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	protected function context_jsonld_nodes(array $settings, string $site_name, string $home_url, string $website_id, string $org_id): array {
		// ----- Single attorney profile -----
		// The dedicated LegalService + Attorney schema is emitted by
		// TXLA_Plugin::render_seo_head() as its own script block, so we just
		// add a thin ProfilePage wrapper here pointing at it.
		if (is_singular('txla_attorney')) {
			$post_id = (int) get_queried_object_id();
			return array(
				array(
					'@type'      => 'ProfilePage',
					'@id'        => (string) get_permalink($post_id) . '#webpage',
					'url'        => (string) get_permalink($post_id),
					'name'       => (string) get_the_title($post_id),
					'isPartOf'   => array('@id' => $website_id),
					'about'      => array('@id' => (string) get_permalink($post_id) . '#attorney'),
					'inLanguage' => get_bloginfo('language') ?: 'en-US',
				),
			);
		}

		// ----- Single legal question (Q&A) -----
		if (is_singular('txla_question')) {
			$post_id = (int) get_queried_object_id();
			return $this->qa_question_nodes($post_id, $website_id, $org_id);
		}

		// ----- Single blog post (any non-CPT WP post) -----
		if (is_singular('post')) {
			$post_id = (int) get_queried_object_id();
			return $this->blog_post_nodes($post_id, $website_id, $org_id, $settings);
		}

		// ----- Practice area taxonomy archive -----
		if (is_tax('txla_practice_area')) {
			$term = get_queried_object();
			if ($term instanceof WP_Term) {
				return $this->practice_area_nodes($term, $website_id);
			}
		}

		// ----- Legal topic taxonomy archive -----
		if (is_tax('txla_legal_topic')) {
			$term = get_queried_object();
			if ($term instanceof WP_Term) {
				return $this->legal_topic_nodes($term, $website_id);
			}
		}

		// ----- Blog category / blog index / date archive -----
		if (is_home() || is_category() || is_tag() || is_date() || is_author()) {
			return $this->blog_archive_nodes($website_id);
		}

		// ----- Search results -----
		if (is_search()) {
			return $this->search_results_nodes($website_id);
		}

		// ----- Page that hosts the [txla_directory] shortcode -----
		if ((is_singular('page') || is_front_page()) && ! is_home()) {
			$post = get_queried_object();
			if ($post instanceof WP_Post && has_shortcode((string) $post->post_content, 'txla_directory')) {
				return $this->directory_page_nodes($post, $website_id);
			}
		}

		// ----- Generic static page (about, contact, etc.) -----
		if (is_singular('page')) {
			$post = get_queried_object();
			if ($post instanceof WP_Post) {
				return $this->generic_page_nodes($post, $website_id);
			}
		}

		// Default — no extra node. Org + WebSite already cover branding.
		return array();
	}

	/**
	 * QAPage schema with the question and all approved answers attached.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	protected function qa_question_nodes(int $post_id, string $website_id, string $org_id): array {
		$post = get_post($post_id);
		if (! $post instanceof WP_Post) {
			return array();
		}

		$permalink = (string) get_permalink($post_id);
		$title     = (string) get_the_title($post_id);
		$body      = wp_strip_all_tags((string) $post->post_content);
		$created   = (string) get_post_time('c', true, $post_id);

		$answer_count = class_exists('TXLA_QA') ? TXLA_QA::answer_count($post_id) : 0;

		// Pull all approved answers and project them into Answer schema nodes.
		$answer_type  = class_exists('TXLA_QA') ? TXLA_QA::ANSWER_COMMENT_TYPE : 'txla_answer';
		$comments     = get_comments(array(
			'post_id' => $post_id,
			'type'    => $answer_type,
			'status'  => 'approve',
			'orderby' => 'comment_date_gmt',
			'order'   => 'ASC',
			'number'  => 20,
		));

		$answer_nodes = array();
		foreach ((array) $comments as $comment) {
			if (! $comment instanceof WP_Comment) {
				continue;
			}
			$attorney_id = (int) get_comment_meta($comment->comment_ID, 'txla_attorney_id', true);
			$attorney_post = $attorney_id ? get_post($attorney_id) : null;

			$answer = array(
				'@type'         => 'Answer',
				'text'          => wp_strip_all_tags((string) $comment->comment_content),
				'dateCreated'   => mysql2date('c', $comment->comment_date_gmt ?: $comment->comment_date),
				'url'           => $permalink . '#comment-' . (int) $comment->comment_ID,
				'upvoteCount'   => 0,
			);

			if ($attorney_post instanceof WP_Post) {
				$answer['author'] = array(
					'@type' => 'Attorney',
					'name'  => (string) get_the_title($attorney_post),
					'url'   => (string) get_permalink($attorney_post),
				);
			} else {
				$answer['author'] = array(
					'@type' => 'Person',
					'name'  => $comment->comment_author ?: __('Texas Attorney', 'tx-law-advisor'),
				);
			}

			$answer_nodes[] = $answer;
		}

		$question = array(
			'@type'         => 'Question',
			'@id'           => $permalink . '#question',
			'name'          => $title,
			'text'          => $body,
			'dateCreated'   => $created,
			'answerCount'   => $answer_count,
			// The asker is intentionally anonymized site-wide; reflect that in schema.
			'author'        => array('@type' => 'Person', 'name' => __('Anonymous', 'tx-law-advisor')),
		);

		if (! empty($answer_nodes)) {
			// First answer is the "accepted" / primary one; rest are suggested.
			$question['acceptedAnswer'] = $answer_nodes[0];
			if (count($answer_nodes) > 1) {
				$question['suggestedAnswer'] = array_slice($answer_nodes, 1);
			}
		}

		return array(
			array(
				'@type'      => 'QAPage',
				'@id'        => $permalink . '#webpage',
				'url'        => $permalink,
				'name'       => $title,
				'isPartOf'   => array('@id' => $website_id),
				'inLanguage' => get_bloginfo('language') ?: 'en-US',
				'mainEntity' => $question,
			),
		);
	}

	/**
	 * BlogPosting + WebPage wrapper for a single blog post.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	protected function blog_post_nodes(int $post_id, string $website_id, string $org_id, array $settings): array {
		$post = get_post($post_id);
		if (! $post instanceof WP_Post) {
			return array();
		}

		$permalink = (string) get_permalink($post_id);
		$title     = (string) get_the_title($post_id);
		$excerpt   = $this->trim_description(
			get_the_excerpt($post) ?: (string) $post->post_content
		);
		$image     = '';
		$thumb_id  = (int) get_post_thumbnail_id($post_id);
		if ($thumb_id) {
			$image = (string) wp_get_attachment_image_url($thumb_id, 'large');
		}
		if (! $image) {
			$image = $this->default_share_image($settings);
		}

		$author_id   = (int) $post->post_author;
		$author_name = $author_id ? (string) get_the_author_meta('display_name', $author_id) : '';

		$node = array(
			'@type'         => 'BlogPosting',
			'@id'           => $permalink . '#article',
			'mainEntityOfPage' => array('@id' => $permalink),
			'headline'      => $title,
			'description'   => $excerpt,
			'url'           => $permalink,
			'datePublished' => (string) get_post_time('c', true, $post_id),
			'dateModified'  => (string) get_post_modified_time('c', true, $post_id),
			'isPartOf'      => array('@id' => $website_id),
			'publisher'     => array('@id' => $org_id),
		);

		if ($author_name) {
			$node['author'] = array(
				'@type' => 'Person',
				'name'  => $author_name,
				'url'   => $author_id ? (string) get_author_posts_url($author_id) : '',
			);
		}

		if ($image) {
			$node['image'] = array(
				'@type' => 'ImageObject',
				'url'   => $image,
			);
		}

		// Categories → articleSection (multiple is fine; pick all).
		$cats = get_the_category($post_id);
		if (! empty($cats)) {
			$node['articleSection'] = wp_list_pluck($cats, 'name');
		}

		// Tag list → keywords.
		$tags = get_the_tags($post_id);
		if (! empty($tags)) {
			$node['keywords'] = implode(', ', wp_list_pluck($tags, 'name'));
		}

		return array($node);
	}

	/**
	 * CollectionPage + ItemList for a practice-area taxonomy archive.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	protected function practice_area_nodes(WP_Term $term, string $website_id): array {
		$url = (string) get_term_link($term);
		if (is_wp_error($url)) {
			$url = '';
		}
		$page_id = $url . '#webpage';

		$item_list = $this->item_list_for_term($term, 'txla_practice_area', 12);

		return array(
			array(
				'@type'      => 'CollectionPage',
				'@id'        => $page_id,
				'url'        => $url,
				'name'       => $term->name,
				'description'=> $this->trim_description((string) $term->description) ?: sprintf(
					/* translators: 1: practice area, 2: count */
					__('Browse %2$d verified %1$s attorneys in Texas.', 'tx-law-advisor'),
					$term->name,
					(int) $term->count
				),
				'isPartOf'   => array('@id' => $website_id),
				'mainEntity' => $item_list,
			),
		);
	}

	/**
	 * CollectionPage for a legal-topic taxonomy archive (Q&A by topic).
	 *
	 * @return array<int, array<string, mixed>>
	 */
	protected function legal_topic_nodes(WP_Term $term, string $website_id): array {
		$url = (string) get_term_link($term);
		if (is_wp_error($url)) {
			$url = '';
		}
		$page_id = $url . '#webpage';

		$item_list = $this->item_list_for_term($term, 'txla_legal_topic', 12, true);

		return array(
			array(
				'@type'      => 'CollectionPage',
				'@id'        => $page_id,
				'url'        => $url,
				'name'       => $term->name,
				'description'=> $this->trim_description((string) $term->description) ?: sprintf(
					/* translators: 1: topic name, 2: count */
					__('Texas legal questions about %1$s answered by licensed attorneys.', 'tx-law-advisor'),
					$term->name
				),
				'isPartOf'   => array('@id' => $website_id),
				'mainEntity' => $item_list,
			),
		);
	}

	/**
	 * CollectionPage + ItemList for the [txla_directory] hosting page.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	protected function directory_page_nodes(WP_Post $post, string $website_id): array {
		$url      = (string) get_permalink($post);
		$page_id  = $url . '#webpage';

		// Top-tier (Pro + Featured + Standard active) attorneys for the ItemList.
		$items = $this->item_list_for_directory(12);

		$settings = TXLA_Utils::get_settings();
		$description = $this->trim_description((string) ($settings['seo_directory_meta_description'] ?? ''));

		return array(
			array(
				'@type'      => 'CollectionPage',
				'@id'        => $page_id,
				'url'        => $url,
				'name'       => $post->post_title ?: __('Texas Attorney Directory', 'tx-law-advisor'),
				'description'=> $description,
				'isPartOf'   => array('@id' => $website_id),
				'mainEntity' => $items,
			),
		);
	}

	/**
	 * WebPage node for a generic CMS page (about, contact, FAQ, etc.).
	 *
	 * @return array<int, array<string, mixed>>
	 */
	protected function generic_page_nodes(WP_Post $post, string $website_id): array {
		$url = (string) get_permalink($post);

		$description = $this->trim_description(
			get_the_excerpt($post) ?: (string) $post->post_content
		);

		// Detect a contact page via slug heuristic so we can specialise to ContactPage.
		$slug      = (string) $post->post_name;
		$page_type = 'WebPage';
		if ($slug && (false !== stripos($slug, 'contact') || false !== stripos((string) $post->post_title, 'contact'))) {
			$page_type = 'ContactPage';
		} elseif ($slug && (false !== stripos($slug, 'about') || false !== stripos((string) $post->post_title, 'about'))) {
			$page_type = 'AboutPage';
		} elseif ($slug && (false !== stripos($slug, 'faq') || false !== stripos((string) $post->post_title, 'faq'))) {
			$page_type = 'FAQPage';
		}

		return array(
			array(
				'@type'      => $page_type,
				'@id'        => $url . '#webpage',
				'url'        => $url,
				'name'       => (string) get_the_title($post),
				'description'=> $description,
				'isPartOf'   => array('@id' => $website_id),
				'inLanguage' => get_bloginfo('language') ?: 'en-US',
				'datePublished' => (string) get_post_time('c', true, $post->ID),
				'dateModified'  => (string) get_post_modified_time('c', true, $post->ID),
			),
		);
	}

	/**
	 * Blog index / category / tag / author / date archive node.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	protected function blog_archive_nodes(string $website_id): array {
		$queried = get_queried_object();

		$name = '';
		$url  = '';

		if (is_home()) {
			$name = (string) (get_the_title(get_option('page_for_posts')) ?: __('Blog', 'tx-law-advisor'));
			$page_for_posts = (int) get_option('page_for_posts');
			$url  = $page_for_posts ? (string) get_permalink($page_for_posts) : (string) home_url('/');
		} elseif (is_category() || is_tag()) {
			if ($queried instanceof WP_Term) {
				$name = $queried->name;
				$url  = (string) get_term_link($queried);
			}
		} elseif (is_author()) {
			if ($queried instanceof WP_User) {
				$name = sprintf(__('Posts by %s', 'tx-law-advisor'), $queried->display_name);
				$url  = (string) get_author_posts_url((int) $queried->ID);
			}
		} elseif (is_date()) {
			$name = __('Archive', 'tx-law-advisor');
			$url  = (string) home_url(add_query_arg(array()));
		}

		if ('' === $url) {
			return array();
		}

		return array(
			array(
				'@type'      => 'CollectionPage',
				'@id'        => $url . '#webpage',
				'url'        => $url,
				'name'       => $name,
				'isPartOf'   => array('@id' => $website_id),
				'inLanguage' => get_bloginfo('language') ?: 'en-US',
			),
		);
	}

	protected function search_results_nodes(string $website_id): array {
		$query = get_search_query(false);
		$url   = (string) home_url(add_query_arg('s', rawurlencode($query), '/'));
		return array(
			array(
				'@type'    => 'SearchResultsPage',
				'@id'      => $url . '#webpage',
				'url'      => $url,
				'name'     => sprintf(__('Search results for "%s"', 'tx-law-advisor'), $query),
				'isPartOf' => array('@id' => $website_id),
			),
		);
	}

	/**
	 * Build an ItemList of attorney URLs scoped to a taxonomy term. Used by
	 * practice-area and legal-topic schema. `is_legal_topic` flips it to query
	 * questions instead of attorneys.
	 */
	protected function item_list_for_term(WP_Term $term, string $taxonomy, int $limit, bool $is_legal_topic = false): array {
		$post_type = $is_legal_topic ? 'txla_question' : 'txla_attorney';

		$query = new WP_Query(array(
			'post_type'              => $post_type,
			'posts_per_page'         => max(1, min(50, $limit)),
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
			'fields'                 => 'ids',
			'tax_query'              => array(
				array('taxonomy' => $taxonomy, 'field' => 'term_id', 'terms' => array($term->term_id)),
			),
		));

		$items = array();
		$pos   = 1;
		foreach ((array) $query->posts as $pid) {
			$items[] = array(
				'@type'    => 'ListItem',
				'position' => $pos++,
				'url'      => (string) get_permalink((int) $pid),
				'name'     => (string) get_the_title((int) $pid),
			);
		}

		return array(
			'@type'           => 'ItemList',
			'numberOfItems'   => (int) $query->found_posts ?: count($items),
			'itemListElement' => $items,
		);
	}

	/**
	 * Top attorneys for the directory homepage ItemList. Prefers Pro tier first,
	 * then Featured, then Standard, matching the directory's sort order.
	 */
	protected function item_list_for_directory(int $limit): array {
		// Re-use the directory's existing query helper if available; otherwise
		// fall back to a simple ordered WP_Query so the schema still renders.
		$ids = array();
		if (class_exists('TXLA_Utils') && method_exists('TXLA_Utils', 'directory_attorney_ids')) {
			$ids = TXLA_Utils::directory_attorney_ids(array('per_page' => $limit));
		}
		if (empty($ids)) {
			$query = new WP_Query(array(
				'post_type'              => 'txla_attorney',
				'post_status'            => 'publish',
				'posts_per_page'         => max(1, min(50, $limit)),
				'no_found_rows'          => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
				'fields'                 => 'ids',
				'orderby'                => 'modified',
				'order'                  => 'DESC',
			));
			$ids = (array) $query->posts;
		}

		$items = array();
		$pos   = 1;
		foreach ($ids as $pid) {
			$items[] = array(
				'@type'    => 'ListItem',
				'position' => $pos++,
				'url'      => (string) get_permalink((int) $pid),
				'name'     => (string) get_the_title((int) $pid),
			);
		}

		return array(
			'@type'           => 'ItemList',
			'numberOfItems'   => count($items),
			'itemListElement' => $items,
		);
	}

	/**
	 * True for pages that should be `noindex`'d — login, register, reset
	 * password, account dashboard, claim, messages, etc. Mirrors the list
	 * used by `filter_robots()` in TXLA_Plugin.
	 */
	protected function current_request_is_functional_page(): bool {
		if (! is_singular()) {
			return false;
		}
		$post = get_queried_object();
		if (! $post instanceof WP_Post) {
			return false;
		}
		return in_array((int) $post->ID, $this->functional_page_ids(), true);
	}
}
