<?php
/**
 * User → Attorney "favorite" relationships.
 *
 * Backed by the `wp_txla_favorites` table; one row per (user_id, attorney_post_id)
 * pair, enforced by a UNIQUE KEY so a user can't double-favorite an attorney.
 *
 * Anyone signed in (members and attorney owners alike) can favorite any
 * `txla_attorney` post. Favorites are surfaced on the account dashboard and
 * toggled from a heart button on the public profile page.
 */

if (! defined('ABSPATH')) {
	exit;
}

class TXLA_Favorites {

	public static function table(): string {
		return TXLA_Utils::table('favorites');
	}

	/**
	 * Whether the given user has favorited the given attorney post.
	 */
	public static function is_favorited(int $user_id, int $attorney_id): bool {
		if (! $user_id || ! $attorney_id) {
			return false;
		}
		global $wpdb;
		$row = $wpdb->get_var( // phpcs:ignore WordPress.DB
			$wpdb->prepare(
				'SELECT id FROM ' . self::table() . ' WHERE user_id=%d AND attorney_post_id=%d LIMIT 1',
				$user_id,
				$attorney_id
			)
		);
		return (bool) $row;
	}

	/**
	 * Add (or no-op if already present). Returns true on success or
	 * if the row already existed.
	 */
	public static function add(int $user_id, int $attorney_id): bool {
		if (! $user_id || ! $attorney_id) {
			return false;
		}
		if (self::is_favorited($user_id, $attorney_id)) {
			return true;
		}
		global $wpdb;
		$ok = $wpdb->insert( // phpcs:ignore WordPress.DB
			self::table(),
			array(
				'user_id'          => $user_id,
				'attorney_post_id' => $attorney_id,
				'created_at'       => current_time('mysql', true),
			),
			array('%d', '%d', '%s')
		);
		return (bool) $ok;
	}

	public static function remove(int $user_id, int $attorney_id): bool {
		if (! $user_id || ! $attorney_id) {
			return false;
		}
		global $wpdb;
		$ok = $wpdb->delete( // phpcs:ignore WordPress.DB
			self::table(),
			array('user_id' => $user_id, 'attorney_post_id' => $attorney_id),
			array('%d', '%d')
		);
		return false !== $ok;
	}

	/**
	 * Total number of attorneys a user has favorited.
	 */
	public static function count_for_user(int $user_id): int {
		if (! $user_id) {
			return 0;
		}
		global $wpdb;
		return (int) $wpdb->get_var( // phpcs:ignore WordPress.DB
			$wpdb->prepare('SELECT COUNT(*) FROM ' . self::table() . ' WHERE user_id=%d', $user_id)
		);
	}

	/**
	 * Return the user's favorited attorneys as fully-hydrated cards,
	 * newest-favorited-first. Skips any rows whose underlying post has
	 * been deleted or trashed so the dashboard never lists ghosts.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function list_for_user(int $user_id, int $limit = 50): array {
		if (! $user_id) {
			return array();
		}
		global $wpdb;
		$limit = max(1, min(200, $limit));

		$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB
			$wpdb->prepare(
				'SELECT attorney_post_id, created_at FROM ' . self::table() . ' WHERE user_id=%d ORDER BY created_at DESC LIMIT %d',
				$user_id,
				$limit
			)
		);

		$out = array();
		foreach ((array) $rows as $row) {
			$post_id = (int) $row->attorney_post_id;
			if (! $post_id) {
				continue;
			}
			$post = get_post($post_id);
			if (! $post instanceof WP_Post || 'txla_attorney' !== $post->post_type || 'publish' !== $post->post_status) {
				continue;
			}
			$card = TXLA_Utils::attorney_card_data($post_id);
			$card['favorited_at'] = (string) $row->created_at;
			$out[] = $card;
		}
		return $out;
	}

	/**
	 * REST: toggle a favorite. POST body: { attorney_id, favorite?: 0|1 }.
	 * If `favorite` is omitted, the current state is flipped (typical UI use).
	 */
	public static function rest_toggle(WP_REST_Request $request) {
		$user_id = get_current_user_id();
		if (! $user_id) {
			return new WP_Error('txla_fav_login_required', __('Please sign in to favorite attorneys.', 'tx-law-advisor'), array('status' => 401));
		}

		$attorney_id = (int) $request->get_param('attorney_id');
		if (! $attorney_id || 'txla_attorney' !== get_post_type($attorney_id)) {
			return new WP_Error('txla_fav_invalid_attorney', __('Invalid attorney profile.', 'tx-law-advisor'), array('status' => 404));
		}

		// `favorite` may be passed explicitly (1=add, 0=remove). When the
		// param is absent we toggle whatever the current state is so the
		// front-end can call this endpoint as a single-button switch.
		$desired = $request->get_param('favorite');
		if (null === $desired || '' === $desired) {
			$desired = self::is_favorited($user_id, $attorney_id) ? 0 : 1;
		}
		$desired = (int) $desired ? 1 : 0;

		if ($desired) {
			self::add($user_id, $attorney_id);
		} else {
			self::remove($user_id, $attorney_id);
		}

		return rest_ensure_response(array(
			'success'    => true,
			'favorited'  => (bool) $desired,
			'count'      => self::count_for_user($user_id),
		));
	}

	/**
	 * REST: list the current user's favorites. Returns the same card data
	 * shape that the directory / browse-attorneys list uses, plus a
	 * `favorited_at` ISO timestamp.
	 */
	public static function rest_list(WP_REST_Request $request) {
		$user_id = get_current_user_id();
		if (! $user_id) {
			return new WP_Error('txla_fav_login_required', __('Please sign in to view your favorites.', 'tx-law-advisor'), array('status' => 401));
		}

		$limit = (int) $request->get_param('per_page') ?: 50;
		$items = self::list_for_user($user_id, $limit);

		return rest_ensure_response(array(
			'items' => $items,
			'total' => self::count_for_user($user_id),
		));
	}
}
