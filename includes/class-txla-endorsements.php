<?php
/**
 * Lightweight peer-endorsement layer for attorney profiles.
 *
 * Stored in wp_txla_endorsements (one row per endorser→attorney pair, with a
 * unique key preventing duplicates). Only subscribed attorneys may endorse —
 * gated by TXLA_Utils::attorney_has_active_engagement(). Display order is
 * newest-first; endorser identity is shown by linking to the endorser's own
 * attorney profile.
 */

if (! defined('ABSPATH')) {
	exit;
}

class TXLA_Endorsements {

	public static function table(): string {
		return TXLA_Utils::table('endorsements');
	}

	public static function for_attorney(int $attorney_id): array {
		global $wpdb;
		$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"SELECT * FROM " . self::table() . " WHERE attorney_post_id=%d AND status=%s ORDER BY created_at DESC",
				$attorney_id,
				'approved'
			)
		);
		$out = array();
		foreach ((array) $rows as $row) {
			$endorser_post = (int) $row->endorser_post_id;
			$out[] = array(
				'id'              => (int) $row->id,
				'message'         => wpautop(wp_kses_post((string) $row->message)),
				'relationship'    => (string) $row->relationship,
				'created_at'      => (string) $row->created_at,
				'endorser' => $endorser_post ? array(
					'id'        => $endorser_post,
					'name'      => get_the_title($endorser_post),
					'firm_name' => (string) get_post_meta($endorser_post, 'firm_name', true),
					'permalink' => get_permalink($endorser_post),
					'photo_url' => TXLA_Utils::attorney_photo_url($endorser_post),
					'practice_areas' => self::endorser_practice_areas($endorser_post),
				) : array(
					'id'        => 0,
					'name'      => __('Fellow attorney', 'tx-law-advisor'),
					'firm_name' => '',
					'permalink' => '',
					'photo_url' => '',
					'practice_areas' => array(),
				),
			);
		}
		return $out;
	}

	protected static function endorser_practice_areas(int $post_id): array {
		$terms = wp_get_post_terms($post_id, 'txla_practice_area');
		if (is_wp_error($terms) || ! is_array($terms)) {
			return array();
		}
		return wp_list_pluck($terms, 'name');
	}

	public static function rest_create(WP_REST_Request $request) {
		$attorney_id = (int) $request->get_param('attorney_id');
		if (! $attorney_id || 'txla_attorney' !== get_post_type($attorney_id)) {
			return new WP_Error('txla_endorse_invalid', __('Invalid attorney profile.', 'tx-law-advisor'), array('status' => 404));
		}

		$user_id = get_current_user_id();
		$endorser_post_id = TXLA_Utils::attorney_post_for_user($user_id);
		if (! $endorser_post_id) {
			return new WP_Error('txla_endorse_no_profile', __('Only verified attorneys can endorse other attorneys.', 'tx-law-advisor'), array('status' => 403));
		}

		if ($endorser_post_id === $attorney_id) {
			return new WP_Error('txla_endorse_self', __('You cannot endorse yourself.', 'tx-law-advisor'), array('status' => 400));
		}

		if (! TXLA_Utils::attorney_has_active_engagement($endorser_post_id, $user_id)) {
			return new WP_Error(
				'txla_endorse_subscription_required',
				__('Endorsing other attorneys requires an active Standard ($30/mo) or Featured subscription.', 'tx-law-advisor'),
				array('status' => 402, 'subscribe_url' => get_permalink($endorser_post_id))
			);
		}

		$message = wp_kses_post((string) $request->get_param('message'));
		$relationship = sanitize_text_field((string) $request->get_param('relationship'));

		if (! $message || strlen(wp_strip_all_tags($message)) < 15) {
			return new WP_Error('txla_endorse_short', __('Please write a brief endorsement message.', 'tx-law-advisor'), array('status' => 400));
		}

		global $wpdb;
		$rest = new TXLA_Rest();

		// Upsert: ensure a single endorser→attorney edge.
		$existing_id = (int) $wpdb->get_var( // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"SELECT id FROM " . self::table() . " WHERE attorney_post_id=%d AND endorser_user_id=%d LIMIT 1",
				$attorney_id,
				$user_id
			)
		);

		if ($existing_id) {
			$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				self::table(),
				array(
					'message'      => $message,
					'relationship' => $relationship,
				),
				array('id' => $existing_id)
			);
			$id = $existing_id;
		} else {
			$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				self::table(),
				array(
					'attorney_post_id' => $attorney_id,
					'endorser_user_id' => $user_id,
					'endorser_post_id' => $endorser_post_id,
					'relationship'     => $relationship,
					'message'          => $message,
					'status'           => 'approved',
					'created_at'       => current_time('mysql', true),
				)
			);
			$id = (int) $wpdb->insert_id;
		}

		if (! $id) {
			return new WP_Error('txla_endorse_save_failed', __('Could not record endorsement. Please try again.', 'tx-law-advisor'), array('status' => 500));
		}

		// Notify the endorsed attorney.
		self::send_endorsement_notice($attorney_id, $endorser_post_id, $message, $relationship);

		return rest_ensure_response(array('success' => true, 'id' => $id));
	}

	/**
	 * Send the peer-endorsement-received notification using the editable
	 * settings template. Tokens supported:
	 *   {endorser_name}        — endorser firm or display name
	 *   {endorser_url}         — endorser public profile permalink
	 *   {attorney_name}        — endorsed attorney/firm name
	 *   {profile_url}          — endorsed attorney public profile permalink
	 *   {relationship}         — endorser-supplied relationship label (or em-dash)
	 *   {endorsement_message}  — endorsement body, plaintext
	 *   {site_name}            — site title
	 */
	public static function send_endorsement_notice(int $attorney_id, int $endorser_post_id, string $message, string $relationship): void {
		$owner_id = (int) get_post_meta($attorney_id, 'claimed_by_user_id', true);
		if (! $owner_id) {
			return;
		}
		$owner = get_userdata($owner_id);
		if (! $owner || ! is_email((string) $owner->user_email)) {
			return;
		}

		$settings  = TXLA_Utils::get_settings();
		$site_name = (string) get_bloginfo('name');

		$endorser_name = (string) get_post_meta($endorser_post_id, 'firm_name', true) ?: get_the_title($endorser_post_id);
		$endorser_url  = (string) get_permalink($endorser_post_id);
		$profile_url   = (string) get_permalink($attorney_id);
		$attorney_name = (string) get_the_title($attorney_id);

		$tokens = array(
			'{endorser_name}'       => $endorser_name,
			'{endorser_url}'        => $endorser_url,
			'{attorney_name}'       => $attorney_name,
			'{profile_url}'         => $profile_url,
			'{relationship}'        => $relationship !== '' ? $relationship : '—',
			'{endorsement_message}' => wp_strip_all_tags($message),
			'{site_name}'           => $site_name,
		);

		$subject = (string) ($settings['endorsement_email_subject'] ?? 'You received a peer endorsement on TX Law Advisor');
		$body    = (string) ($settings['endorsement_email_body'] ?? '');

		if ($body === '') {
			$body = "Hi,\n\n{endorser_name} endorsed your TX Law Advisor profile.\n\nMessage:\n{endorsement_message}\n\nView the endorsement: {profile_url}\n\n— TX Law Advisor";
		}

		$subject = strtr($subject, $tokens);
		$body    = strtr($body, $tokens);

		wp_mail((string) $owner->user_email, $subject, $body);
	}
}
