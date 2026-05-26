<?php
/**
 * Template helpers used across header/footer/page templates.
 */

if (! defined('ABSPATH')) {
	exit;
}

if (! function_exists('txla_logo_url')) {
	function txla_logo_url(string $variant = 'horizontal-color'): string {
		$allowed = array(
			'horizontal-color',
			'horizontal-white',
			'stacked-color',
			'stacked-white',
			'mark-color',
			'mark-white',
		);
		$variant = in_array($variant, $allowed, true) ? $variant : 'horizontal-color';
		return TXLA_THEME_URL . 'assets/images/logo-' . $variant . '.png';
	}
}

if (! function_exists('txla_render_logo')) {
	function txla_render_logo(string $variant = 'horizontal-color', string $class = '', string $alt = ''): void {
		$alt = $alt ?: get_bloginfo('name');
		printf(
			'<img src="%s" alt="%s" class="%s" />',
			esc_url(txla_logo_url($variant)),
			esc_attr($alt),
			esc_attr($class)
		);
	}
}

if (! function_exists('txla_account_url')) {
	function txla_account_url(): string {
		if (class_exists('TXLA_Utils')) {
			return TXLA_Utils::account_url();
		}
		return home_url('/account/');
	}
}

if (! function_exists('txla_login_url')) {
	function txla_login_url(): string {
		if (class_exists('TXLA_Utils')) {
			return TXLA_Utils::login_url();
		}
		return wp_login_url();
	}
}

if (! function_exists('txla_register_url')) {
	function txla_register_url(): string {
		if (class_exists('TXLA_Utils')) {
			return TXLA_Utils::register_url();
		}
		return wp_registration_url();
	}
}

if (! function_exists('txla_directory_url')) {
	function txla_directory_url(): string {
		// Prefer the settings-bound page id so the URL keeps working even if
		// the operator renames the slug. Falls back to a /directory/ path
		// lookup, then to home so the link is never broken.
		if (class_exists('TXLA_Utils')) {
			$settings = TXLA_Utils::get_settings();
			$page_id  = (int) ($settings['directory_page_id'] ?? 0);
			if ($page_id) {
				$post = get_post($page_id);
				if ($post instanceof WP_Post && 'page' === $post->post_type && 'trash' !== $post->post_status) {
					return (string) get_permalink($post);
				}
			}
		}

		$page = get_page_by_path('directory');
		if ($page instanceof WP_Post) {
			return (string) get_permalink($page);
		}
		return home_url('/');
	}
}

if (! function_exists('txla_practice_area_index_url')) {
	function txla_practice_area_index_url(): string {
		if (class_exists('TXLA_Utils') && method_exists('TXLA_Utils', 'practice_area_index_url')) {
			return TXLA_Utils::practice_area_index_url();
		}
		$page = get_page_by_path('practice-areas');
		if ($page instanceof WP_Post) {
			return (string) get_permalink($page);
		}
		return home_url('/');
	}
}

if (! function_exists('txla_attorney_count')) {
	function txla_attorney_count(): int {
		$counts = wp_count_posts('txla_attorney');
		return (int) ($counts->publish ?? 0);
	}
}

if (! function_exists('txla_practice_area_count')) {
	function txla_practice_area_count(): int {
		$count = wp_count_terms(array('taxonomy' => 'txla_practice_area', 'hide_empty' => false));
		return is_wp_error($count) ? 0 : (int) $count;
	}
}

if (! function_exists('txla_normalize_path_for_menu')) {
	function txla_normalize_path_for_menu(string $url): string {
		$url = trim($url);
		$parts = wp_parse_url($url);
		if (! $parts || empty($parts['path'])) {
			return strtolower($url);
		}
		$path = '/' . trim((string) $parts['path'], '/');
		return strtolower($path);
	}
}

if (! function_exists('txla_primary_menu_links_to')) {
	/**
	 * Whether the assigned Primary menu contains a link whose path matches the target URL.
	 */
	function txla_primary_menu_links_to(string $target_url): bool {
		if (! has_nav_menu('primary')) {
			return false;
		}
		$locations = get_nav_menu_locations();
		$menu_id   = isset($locations['primary']) ? (int) $locations['primary'] : 0;
		if (! $menu_id) {
			return false;
		}
		$want = txla_normalize_path_for_menu($target_url);
		foreach ((array) wp_get_nav_menu_items($menu_id) as $item) {
			if (! $item instanceof WP_Post) {
				continue;
			}
			if (txla_normalize_path_for_menu((string) $item->url) === $want) {
				return true;
			}
		}
		return false;
	}
}

if (! function_exists('txla_primary_menu_has_label')) {
	/**
	 * Whether the assigned Primary menu contains a top-level item whose label
	 * (case-insensitive, whitespace-collapsed) matches one of the supplied
	 * candidates. Used to suppress mega-menu duplicates when the operator has
	 * already added the same link to their menu in Appearance → Menus.
	 *
	 * @param array<int, string> $candidates
	 */
	function txla_primary_menu_has_label(array $candidates): bool {
		if (! has_nav_menu('primary')) {
			return false;
		}
		$locations = get_nav_menu_locations();
		$menu_id   = isset($locations['primary']) ? (int) $locations['primary'] : 0;
		if (! $menu_id) {
			return false;
		}
		$normalize = static function (string $value): string {
			$value = wp_strip_all_tags($value);
			$value = preg_replace('/\s+/', ' ', $value);
			return strtolower(trim((string) $value));
		};
		$wanted = array_map($normalize, $candidates);
		foreach ((array) wp_get_nav_menu_items($menu_id) as $item) {
			if (! $item instanceof WP_Post) {
				continue;
			}
			if ((int) $item->menu_item_parent !== 0) {
				continue;
			}
			if (in_array($normalize((string) $item->title), $wanted, true)) {
				return true;
			}
		}
		return false;
	}
}

if (! function_exists('txla_render_primary_menu')) {
	/**
	 * Render the Primary nav (Appearance → Menus → Primary Navigation).
	 *
	 * Items that duplicate the fixed header controls are tagged for desktop-only
	 * hiding (see theme.css) so mobile users still see Sign In / List Your Firm
	 * inside the collapsible menu when those links exist in the menu.
	 */
	function txla_render_primary_menu(): void {
		$logged_in = is_user_logged_in();

		$action_urls = array(txla_normalize_path_for_menu(home_url('/')));
		if ($logged_in) {
			$action_urls[] = txla_normalize_path_for_menu(wp_logout_url());
		}

		$logged_in_only_paths  = array(txla_normalize_path_for_menu(txla_account_url()));
		$logged_out_only_paths = array(
			txla_normalize_path_for_menu(txla_register_url()),
			txla_normalize_path_for_menu(txla_login_url()),
		);

		$mark_header_cta_items = static function (array $classes, $item, $args, $depth): array {
			if (! is_object($item) || empty($item->url)) {
				return $classes;
			}
			$href = txla_normalize_path_for_menu((string) $item->url);
			if ($href === txla_normalize_path_for_menu(txla_register_url())) {
				$classes[] = 'tx-nav-item--register-cta';
			}
			if ($href === txla_normalize_path_for_menu(txla_login_url())) {
				$classes[] = 'tx-nav-item--login-cta';
			}
			return $classes;
		};

		$filter_items = static function ($items) use ($action_urls, $logged_in, $logged_in_only_paths, $logged_out_only_paths) {
			if (! is_array($items)) {
				return $items;
			}
			$kept = array();
			foreach ($items as $item) {
				$href = txla_normalize_path_for_menu((string) $item->url);
				if (in_array($href, $action_urls, true)) {
					continue;
				}
				if (! $logged_in && in_array($href, $logged_in_only_paths, true)) {
					continue;
				}
				if ($logged_in && in_array($href, $logged_out_only_paths, true)) {
					continue;
				}
				$kept[] = $item;
			}
			return $kept;
		};

		// Mega-menu attachment: when a top-level item's label matches one of
		// our known kinds (Legal Topics & Q&A, Legal Insights), tag the <li>
		// with mega-menu classes and append the panel HTML after the anchor.
		// `txla_render_megamenus()` will then skip rendering a standalone
		// trigger for that kind.
		$tag_megamenu_classes = static function (array $classes, $item, $args, $depth): array {
			if ($depth !== 0 || ! is_object($item)) return $classes;
			if (! isset($args->theme_location) || $args->theme_location !== 'primary') return $classes;
			$kind = txla_megamenu_match_kind((string) $item->title);
			if (! $kind) return $classes;
			$classes[] = 'tx-megamenu';
			$classes[] = 'tx-megamenu--' . $kind;
			return $classes;
		};

		$attach_megamenu_panel = static function (string $html, $item, $depth, $args) {
			if ($depth !== 0 || ! is_object($item)) return $html;
			if (! isset($args->theme_location) || $args->theme_location !== 'primary') return $html;
			$kind = txla_megamenu_match_kind((string) $item->title);
			if (! $kind) return $html;

			$panel = $kind === 'qa'
				? txla_megamenu_qa_panel_html()
				: txla_megamenu_blog_panel_html();
			if ($panel === '') return $html;

			txla_megamenu_attached($kind);

			// Insert a chevron before the closing </a> of the first anchor in
			// this item's output so the trigger reads visually as a dropdown.
			$chev = '<span class="tx-megamenu__chev" aria-hidden="true">▾</span>';
			$html = preg_replace('#(</a>)#', $chev . '$1', (string) $html, 1);
			return $html . $panel;
		};

		if (has_nav_menu('primary')) {
			add_filter('nav_menu_css_class', $mark_header_cta_items, 10, 4);
			add_filter('nav_menu_css_class', $tag_megamenu_classes, 10, 4);
			add_filter('walker_nav_menu_start_el', $attach_megamenu_panel, 10, 4);
			add_filter('wp_nav_menu_objects', $filter_items, 10, 1);
			wp_nav_menu(array(
				'theme_location' => 'primary',
				'container'      => false,
				'menu_class'     => 'tx-nav-list',
				'depth'          => 2,
				'fallback_cb'    => false,
			));
			remove_filter('wp_nav_menu_objects', $filter_items, 10);
			remove_filter('walker_nav_menu_start_el', $attach_megamenu_panel, 10);
			remove_filter('nav_menu_css_class', $tag_megamenu_classes, 10);
			remove_filter('nav_menu_css_class', $mark_header_cta_items, 10);
			return;
		}

		echo '<ul class="tx-nav-list">';
		echo '<li><a href="' . esc_url(txla_directory_url()) . '">' . esc_html__('Find an Attorney', 'tx-law-advisor-theme') . '</a></li>';
		if ($logged_in) {
			echo '<li><a href="' . esc_url(txla_account_url()) . '">' . esc_html__('My Account', 'tx-law-advisor-theme') . '</a></li>';
		} else {
			echo '<li class="tx-nav-item--login-cta"><a href="' . esc_url(txla_login_url()) . '">' . esc_html__('Sign In', 'tx-law-advisor-theme') . '</a></li>';
			echo '<li class="tx-nav-item--register-cta"><a href="' . esc_url(txla_register_url()) . '">' . esc_html__('Register', 'tx-law-advisor-theme') . '</a></li>';
		}
		echo '<li><a href="' . esc_url(home_url('/about/')) . '">' . esc_html__('About', 'tx-law-advisor-theme') . '</a></li>';
		echo '</ul>';
	}
}

if (! function_exists('txla_megamenu_attached')) {
	/**
	 * Tracks which mega-menus have been attached to a primary-menu item via
	 * filters. Read by `txla_render_megamenus()` so it can skip rendering
	 * a standalone trigger for the same kind. Pass a kind ('qa' or 'blog')
	 * to mark it attached; call with no args to read the map.
	 *
	 * @return array<string, bool>
	 */
	function txla_megamenu_attached(?string $kind = null): array {
		static $attached = array();
		if ($kind !== null) {
			$attached[$kind] = true;
		}
		return $attached;
	}
}

if (! function_exists('txla_megamenu_match_kind')) {
	/**
	 * Map a primary-menu item label to a mega-menu kind ('qa' or 'blog'),
	 * or null when no mega-menu should be attached.
	 */
	function txla_megamenu_match_kind(string $title): ?string {
		$normalize = static function (string $value): string {
			$value = wp_strip_all_tags($value);
			$value = preg_replace('/\s+/', ' ', $value);
			return strtolower(trim((string) $value));
		};
		$key = $normalize($title);

		$qa_labels   = array('legal topics & q&a', 'legal topics', 'q&a', 'legal q&a');
		$blog_labels = array('legal insights', 'blog', 'insights', 'articles');

		if (in_array($key, $qa_labels, true))   return 'qa';
		if (in_array($key, $blog_labels, true)) return 'blog';
		return null;
	}
}

if (! function_exists('txla_megamenu_qa_panel_html')) {
	/**
	 * Render the "Legal Topics & Q&A" panel HTML. Reused by both the standalone
	 * trigger (`txla_render_megamenus`) and the attached-to-primary-menu flow.
	 */
	function txla_megamenu_qa_panel_html(): string {
		$qa_index_url = class_exists('TXLA_Utils') ? TXLA_Utils::qa_index_url() : home_url('/legal-questions/');
		$ask_url      = class_exists('TXLA_Utils') ? TXLA_Utils::qa_ask_url() : home_url('/ask-a-lawyer/');
		$topics       = class_exists('TXLA_Utils') ? TXLA_Utils::legal_topic_seed() : array();

		$resolve_topic_url = static function (string $slug) use ($qa_index_url): string {
			$term = get_term_by('slug', $slug, 'txla_legal_topic');
			if ($term instanceof \WP_Term) {
				$link = get_term_link($term);
				if (! is_wp_error($link)) {
					return (string) $link;
				}
			}
			return (string) add_query_arg('topic', $slug, $qa_index_url);
		};

		ob_start();
		?>
		<div class="tx-megamenu__panel" role="menu">
			<div class="tx-megamenu__columns">
				<div class="tx-megamenu__col">
					<h4><?php esc_html_e('Browse Legal Topics', 'tx-law-advisor-theme'); ?></h4>
					<ul>
						<?php $i = 0; foreach ($topics as $slug => $topic) : if ($i++ >= 8) break; ?>
							<li><a href="<?php echo esc_url($resolve_topic_url((string) $slug)); ?>"><?php echo esc_html((string) ($topic['name'] ?? $slug)); ?></a></li>
						<?php endforeach; ?>
					</ul>
				</div>
				<div class="tx-megamenu__col">
					<h4><?php esc_html_e('More Topics', 'tx-law-advisor-theme'); ?></h4>
					<ul>
						<?php $i = 0; foreach ($topics as $slug => $topic) : $i++; if ($i <= 8) continue; ?>
							<li><a href="<?php echo esc_url($resolve_topic_url((string) $slug)); ?>"><?php echo esc_html((string) ($topic['name'] ?? $slug)); ?></a></li>
						<?php endforeach; ?>
						<li class="tx-megamenu__cta-row"><a class="tx-megamenu__cta-link" href="<?php echo esc_url($qa_index_url); ?>"><?php esc_html_e('Browse all legal topics →', 'tx-law-advisor-theme'); ?></a></li>
					</ul>
				</div>
				<div class="tx-megamenu__col tx-megamenu__col--cta">
					<h4><?php esc_html_e('Ask a Free Question', 'tx-law-advisor-theme'); ?></h4>
					<p><?php esc_html_e('Post your legal question and get advice from licensed Texas attorneys.', 'tx-law-advisor-theme'); ?></p>
					<a class="tx-btn" href="<?php echo esc_url($ask_url); ?>"><?php esc_html_e('Ask a Free Question', 'tx-law-advisor-theme'); ?></a>
				</div>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}
}

if (! function_exists('txla_megamenu_blog_panel_html')) {
	/**
	 * Render the "Legal Insights" panel HTML.
	 */
	function txla_megamenu_blog_panel_html(): string {
		$blog_url   = get_post_type_archive_link('post') ?: home_url('/blog/');
		$categories = get_categories(array('hide_empty' => false, 'number' => 24));
		if (empty($categories) || is_wp_error($categories)) {
			return '';
		}

		ob_start();
		// Split categories into two columns to mirror the Q&A panel layout
		// (2 link columns + CTA = 3 columns total). Cap at 16 visible
		// categories — anything beyond gets the "Visit the blog" overflow.
		$visible    = array_slice($categories, 0, 16);
		$col_count  = 2;
		$per_column = max(1, (int) ceil(count($visible) / $col_count));
		$chunks     = array_chunk($visible, $per_column);
		// Always emit exactly two link columns so the grid stays even, even
		// when there are very few categories.
		while (count($chunks) < $col_count) {
			$chunks[] = array();
		}
		$column_labels = array(
			__('Browse Topics', 'tx-law-advisor-theme'),
			__('More Topics', 'tx-law-advisor-theme'),
		);
		?>
		<div class="tx-megamenu__panel" role="menu">
			<div class="tx-megamenu__columns">
				<?php foreach ($chunks as $idx => $chunk) : ?>
					<div class="tx-megamenu__col">
						<h4><?php echo esc_html((string) ($column_labels[$idx] ?? __('Topics', 'tx-law-advisor-theme'))); ?></h4>
						<ul>
							<?php foreach ($chunk as $cat) : if (! $cat instanceof WP_Term) continue; ?>
								<li><a href="<?php echo esc_url((string) get_category_link($cat)); ?>"><?php echo esc_html($cat->name); ?></a></li>
							<?php endforeach; ?>
						</ul>
					</div>
				<?php endforeach; ?>
				<div class="tx-megamenu__col tx-megamenu__col--cta">
					<h4><?php esc_html_e('All articles', 'tx-law-advisor-theme'); ?></h4>
					<p><?php esc_html_e('News, guides, and case studies from our editorial team.', 'tx-law-advisor-theme'); ?></p>
					<a class="tx-btn" href="<?php echo esc_url((string) $blog_url); ?>"><?php esc_html_e('Visit the blog', 'tx-law-advisor-theme'); ?></a>
				</div>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}
}

if (! function_exists('txla_render_megamenus')) {
	/**
	 * Render the two Avvo-style mega-menus as a standalone <ul> appended to
	 * the primary nav. ONLY renders mega-menus that were not already attached
	 * to a matching item in the user's Primary menu via filters in
	 * `txla_render_primary_menu()`. This means the user can either:
	 *
	 *   (a) NOT add a "Legal Insights"/"Legal Topics & Q&A" item to their menu
	 *       — we render our own trigger.
	 *   (b) ADD a matching item to Appearance → Menus → Primary Navigation —
	 *       we transparently attach the dropdown to their item.
	 *
	 * Either way the user sees a single, mega-menu-equipped link.
	 */
	function txla_render_megamenus(): void {
		$attached = txla_megamenu_attached();
		$render_qa   = empty($attached['qa']);
		$render_blog = empty($attached['blog']);

		if (! $render_qa && ! $render_blog) {
			return;
		}

		echo '<ul class="tx-megamenu-list">';
		if ($render_qa) {
			echo '<li class="tx-megamenu tx-megamenu--qa">';
			echo '<button type="button" class="tx-megamenu__trigger" aria-expanded="false" aria-haspopup="true">';
			echo esc_html__('Legal Topics & Q&A', 'tx-law-advisor-theme');
			echo '<span class="tx-megamenu__chev" aria-hidden="true">▾</span>';
			echo '</button>';
			echo txla_megamenu_qa_panel_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo '</li>';
		}
		if ($render_blog) {
			$panel = txla_megamenu_blog_panel_html();
			if ($panel !== '') {
				echo '<li class="tx-megamenu tx-megamenu--blog">';
				echo '<button type="button" class="tx-megamenu__trigger" aria-expanded="false" aria-haspopup="true">';
				echo esc_html__('Legal Insights', 'tx-law-advisor-theme');
				echo '<span class="tx-megamenu__chev" aria-hidden="true">▾</span>';
				echo '</button>';
				echo $panel; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				echo '</li>';
			}
		}
		echo '</ul>';
	}
}

if (! function_exists('txla_breadcrumbs')) {
	function txla_breadcrumbs(): void {
		if (is_front_page()) return;

		echo '<nav class="tx-breadcrumbs" aria-label="Breadcrumb"><a href="' . esc_url(home_url('/')) . '">' . esc_html__('Home', 'tx-law-advisor-theme') . '</a>';

		$qa_url = function_exists('TXLA_Utils::qa_index_url') ? TXLA_Utils::qa_index_url() : home_url('/legal-questions/');
		if (! $qa_url) {
			$qa_url = home_url('/legal-questions/');
		}

		if (is_singular('txla_attorney')) {
			echo ' / <a href="' . esc_url(txla_directory_url()) . '">' . esc_html__('Directory', 'tx-law-advisor-theme') . '</a>';
		} elseif (is_tax('txla_practice_area')) {
			echo ' / <a href="' . esc_url(txla_directory_url()) . '">' . esc_html__('Directory', 'tx-law-advisor-theme') . '</a>';
		} elseif (is_singular('post')) {
			echo ' / <a href="' . esc_url(get_post_type_archive_link('post') ?: home_url('/blog/')) . '">' . esc_html__('Blog', 'tx-law-advisor-theme') . '</a>';
		} elseif (is_singular('txla_question')) {
			echo ' / <a href="' . esc_url($qa_url) . '">' . esc_html__('Legal Q&A', 'tx-law-advisor-theme') . '</a>';
			$terms = wp_get_post_terms((int) get_queried_object_id(), 'txla_legal_topic');
			if (is_array($terms) && ! empty($terms) && $terms[0] instanceof WP_Term) {
				echo ' / <a href="' . esc_url((string) get_term_link($terms[0])) . '">' . esc_html($terms[0]->name) . '</a>';
			}
		} elseif (is_tax('txla_legal_topic')) {
			echo ' / <a href="' . esc_url($qa_url) . '">' . esc_html__('Legal Q&A', 'tx-law-advisor-theme') . '</a>';
		}

		echo ' / <span aria-current="page">' . esc_html(wp_get_document_title()) . '</span></nav>';
	}
}
