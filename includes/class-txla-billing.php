<?php

if (! defined('ABSPATH')) {
	exit;
}

class TXLA_Billing {
	public static function stripe_ready(): bool {
		return class_exists('\Stripe\StripeClient') && class_exists('\Stripe\Webhook');
	}

	public static function get_client() {
		$settings = TXLA_Utils::get_settings();
		$secret   = trim((string) $settings['stripe_secret_key']);

		if (! self::stripe_ready() || ! $secret) {
			return null;
		}

		return new \Stripe\StripeClient($secret);
	}

	/**
	 * Diagnostic check used by the Settings → Stripe & Pricing → "Test Connection"
	 * button. Verifies the SDK is loaded, the secret key actually works (via a
	 * cheap Balance.retrieve call), and gathers webhook setup hints (signing
	 * secret format, last received event, total events recorded).
	 *
	 * Returns an associative array of named diagnostics. Each entry has:
	 *   - status: 'ok' | 'warn' | 'fail'
	 *   - label:  short human label
	 *   - detail: longer human-readable detail string
	 */
	public static function diagnostic_report(): array {
		$settings = TXLA_Utils::get_settings();
		$report   = array();

		// 1. SDK loaded?
		$report['sdk'] = self::stripe_ready()
			? array('status' => 'ok',   'label' => __('Stripe PHP SDK', 'tx-law-advisor'), 'detail' => __('Stripe SDK is installed and loadable.', 'tx-law-advisor'))
			: array('status' => 'fail', 'label' => __('Stripe PHP SDK', 'tx-law-advisor'), 'detail' => __('Stripe SDK is not installed. Run `composer install` from the plugin root.', 'tx-law-advisor'));

		// 2. Publishable + secret key formats.
		$pub = trim((string) $settings['stripe_publishable_key']);
		$sec = trim((string) $settings['stripe_secret_key']);
		$wh  = trim((string) $settings['stripe_webhook_secret']);

		$report['publishable'] = self::format_check($pub, 'pk_', __('Publishable Key', 'tx-law-advisor'));
		$report['secret']      = self::format_check($sec, 'sk_', __('Secret Key', 'tx-law-advisor'));

		$pub_mode = self::detect_mode($pub);
		$sec_mode = self::detect_mode($sec);
		if ($pub_mode && $sec_mode && $pub_mode !== $sec_mode) {
			$report['mode_match'] = array(
				'status' => 'warn',
				'label'  => __('Test/Live Mode Match', 'tx-law-advisor'),
				'detail' => sprintf(
					/* translators: 1: pub mode, 2: secret mode */
					__('Publishable key is in %1$s mode but secret key is in %2$s mode. Charges will fail until both keys are from the same Stripe environment.', 'tx-law-advisor'),
					strtoupper($pub_mode),
					strtoupper($sec_mode)
				),
			);
		} elseif ($pub_mode && $sec_mode) {
			$report['mode_match'] = array(
				'status' => 'ok',
				'label'  => __('Test/Live Mode Match', 'tx-law-advisor'),
				'detail' => sprintf(
					/* translators: %s: stripe mode (test|live) */
					__('Both keys are in %s mode.', 'tx-law-advisor'),
					strtoupper($pub_mode)
				),
			);
		}

		// 3. Live API ping — Balance.retrieve is read-only, free, and requires a valid secret.
		$client = self::get_client();
		if ($client) {
			try {
				$balance = $client->balance->retrieve();
				$report['api_ping'] = array(
					'status' => 'ok',
					'label'  => __('Stripe API Ping', 'tx-law-advisor'),
					'detail' => sprintf(
						/* translators: 1: Stripe account id, 2: livemode bool */
						__('Authenticated successfully. Account is in %s mode.', 'tx-law-advisor'),
						! empty($balance->livemode) ? 'LIVE' : 'TEST'
					),
				);
			} catch (\Stripe\Exception\AuthenticationException $e) {
				$report['api_ping'] = array(
					'status' => 'fail',
					'label'  => __('Stripe API Ping', 'tx-law-advisor'),
					'detail' => __('Authentication failed — the secret key is invalid or revoked.', 'tx-law-advisor'),
				);
			} catch (Throwable $e) {
				$report['api_ping'] = array(
					'status' => 'fail',
					'label'  => __('Stripe API Ping', 'tx-law-advisor'),
					'detail' => sprintf(
						/* translators: %s: error message */
						__('Stripe call failed: %s', 'tx-law-advisor'),
						$e->getMessage()
					),
				);
			}
		} elseif ('' === $sec) {
			$report['api_ping'] = array(
				'status' => 'fail',
				'label'  => __('Stripe API Ping', 'tx-law-advisor'),
				'detail' => __('Cannot ping — secret key is empty.', 'tx-law-advisor'),
			);
		}

		// 4. Webhook signing secret.
		if ('' === $wh) {
			$report['webhook_secret'] = array(
				'status' => 'warn',
				'label'  => __('Webhook Signing Secret', 'tx-law-advisor'),
				'detail' => __('Not set. Until you paste a `whsec_…` value, the /webhook endpoint will reject every Stripe request with a 500.', 'tx-law-advisor'),
			);
		} elseif (str_starts_with($wh, 'whsec_')) {
			$report['webhook_secret'] = array(
				'status' => 'ok',
				'label'  => __('Webhook Signing Secret', 'tx-law-advisor'),
				'detail' => __('Format looks valid (whsec_…).', 'tx-law-advisor'),
			);
		} else {
			$report['webhook_secret'] = array(
				'status' => 'fail',
				'label'  => __('Webhook Signing Secret', 'tx-law-advisor'),
				'detail' => __('Format is wrong — Stripe signing secrets begin with `whsec_`. Copy it from the endpoint detail page in Stripe Dashboard.', 'tx-law-advisor'),
			);
		}

		// 5. Webhook activity — has Stripe ever delivered to us?
		global $wpdb;
		$table = TXLA_Utils::table('webhook_logs');
		$row = $wpdb->get_row( // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			"SELECT COUNT(*) AS total, MAX(created_at) AS last_at, (SELECT event_type FROM `{$table}` ORDER BY id DESC LIMIT 1) AS last_type FROM `{$table}`" // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		);
		$total   = (int) ($row->total ?? 0);
		$last_at = (string) ($row->last_at ?? '');
		$last_ty = (string) ($row->last_type ?? '');

		if ($total > 0 && $last_at) {
			$age   = human_time_diff(strtotime($last_at . ' UTC'), time());
			$report['webhook_activity'] = array(
				'status' => 'ok',
				'label'  => __('Webhook Activity', 'tx-law-advisor'),
				'detail' => sprintf(
					/* translators: 1: count, 2: event type, 3: time-ago */
					__('%1$d events received. Last: %2$s, %3$s ago.', 'tx-law-advisor'),
					$total,
					$last_ty,
					$age
				),
			);
		} else {
			$report['webhook_activity'] = array(
				'status' => 'warn',
				'label'  => __('Webhook Activity', 'tx-law-advisor'),
				'detail' => __('No webhook events have been received yet. After saving the secret, click "Send test webhook" in your Stripe endpoint to verify delivery.', 'tx-law-advisor'),
			);
		}

		// 6. Endpoint URL the operator should paste into Stripe.
		$report['endpoint_url'] = array(
			'status' => 'info',
			'label'  => __('Endpoint URL', 'tx-law-advisor'),
			'detail' => esc_url_raw(rest_url('txla/v1/webhook')),
		);

		return $report;
	}

	/**
	 * Sends a signed synthetic Stripe event through the same verification path
	 * as live webhooks (signature + JSON parse + handler). Does not mutate
	 * subscriptions; it only exercises signing and the REST handler.
	 *
	 * @return array{ok:bool,message:string,code?:string}
	 */
	public static function run_webhook_connection_test(): array {
		if (! self::stripe_ready()) {
			return array(
				'ok'      => false,
				'message' => __('Stripe PHP SDK is not available.', 'tx-law-advisor'),
				'code'    => 'no_sdk',
			);
		}

		$settings = TXLA_Utils::get_settings();
		$secret   = trim((string) $settings['stripe_webhook_secret']);

		if ('' === $secret) {
			return array(
				'ok'      => false,
				'message' => __('Save your Stripe webhook signing secret (whsec_…) first.', 'tx-law-advisor'),
				'code'    => 'no_secret',
			);
		}

		$event_id = 'evt_txla_conn_' . wp_generate_password(12, false, false);
		$created  = time();
		$payload  = wp_json_encode(
			array(
				'id'               => $event_id,
				'object'           => 'event',
				'api_version'      => '2024-11-20.acacia',
				'created'          => $created,
				'livemode'         => false,
				'pending_webhooks' => 1,
				'type'             => 'customer.created',
				'data'             => array(
					'object' => array(
						'id'     => 'cus_txla_conn_test',
						'object' => 'customer',
					),
				),
			)
		);

		if (! is_string($payload) || '' === $payload) {
			return array(
				'ok'      => false,
				'message' => __('Could not build test payload.', 'tx-law-advisor'),
				'code'    => 'payload',
			);
		}

		$timestamp = time();
		$signed    = $timestamp . '.' . $payload;
		$signature = hash_hmac('sha256', $signed, $secret);
		$header    = 't=' . $timestamp . ',v1=' . $signature;

		$result = self::handle_webhook($payload, $header);

		if (is_wp_error($result)) {
			return array(
				'ok'      => false,
				'message' => $result->get_error_message(),
				'code'    => (string) $result->get_error_code(),
			);
		}

		return array(
			'ok'      => true,
			'message' => __('Webhook signing verified and handler returned success. Check the Payments tab for a new log row (customer.created).', 'tx-law-advisor'),
		);
	}

	protected static function format_check(string $value, string $expected_prefix, string $label): array {
		if ('' === $value) {
			return array(
				'status' => 'fail',
				'label'  => $label,
				'detail' => __('Not set.', 'tx-law-advisor'),
			);
		}
		if (! str_starts_with($value, $expected_prefix)) {
			return array(
				'status' => 'fail',
				'label'  => $label,
				'detail' => sprintf(
					/* translators: %s: expected prefix */
					__('Format looks wrong — should start with `%s`.', 'tx-law-advisor'),
					$expected_prefix
				),
			);
		}
		return array(
			'status' => 'ok',
			'label'  => $label,
			'detail' => __('Format looks valid.', 'tx-law-advisor'),
		);
	}

	/**
	 * Detect Stripe mode (test/live) from a key prefix. Returns null when the
	 * key is empty or in an unrecognized shape.
	 */
	protected static function detect_mode(string $key): ?string {
		if (str_starts_with($key, 'pk_test_') || str_starts_with($key, 'sk_test_')) return 'test';
		if (str_starts_with($key, 'pk_live_') || str_starts_with($key, 'sk_live_')) return 'live';
		return null;
	}

	public static function create_checkout_session(int $attorney_post_id, string $product_type, array $args = array()) {
		$user_id = get_current_user_id();
		if (! $user_id) {
			return new WP_Error('txla_auth_required', __('Please log in before purchasing.', 'tx-law-advisor'), array('status' => 401));
		}

		if (! TXLA_Utils::is_claim_approved($attorney_post_id)) {
			return new WP_Error('txla_claim_required', __('Your claim must be approved before purchasing.', 'tx-law-advisor'), array('status' => 403));
		}

		$client = self::get_client();
		if (! $client) {
			return new WP_Error('txla_stripe_missing', __('Stripe SDK is not installed or keys are missing.', 'tx-law-advisor'), array('status' => 500));
		}

		$settings = TXLA_Utils::get_settings();
		$user     = get_userdata($user_id);
		$email    = $user ? $user->user_email : '';
		$currency = 'usd';
		$mode     = 'payment';
		$metadata = array(
			'user_id'          => (string) $user_id,
			'attorney_post_id' => (string) $attorney_post_id,
			'product_type'     => $product_type,
		);

		$tier         = sanitize_key((string) ($args['tier'] ?? 'standard'));
		$interval_arg = sanitize_key((string) ($args['interval'] ?? 'monthly'));
		$interval     = in_array($interval_arg, array('annual', 'year', 'yearly'), true) ? 'annual' : 'monthly';

		switch ($product_type) {
			case 'subscription':
				$mode = 'subscription';
				$tier_def = TXLA_Utils::tier_definition($tier);
				if (! $tier_def) {
					return new WP_Error('txla_invalid_tier', __('Unsupported subscription tier.', 'tx-law-advisor'), array('status' => 400));
				}
				$amount_cents = TXLA_Utils::tier_price_cents($tier, $interval);
				$name         = sprintf('TX Law Advisor — %s (%s)', $tier_def['label'], 'annual' === $interval ? 'Annual' : 'Monthly');
				$metadata['tier']     = $tier;
				$metadata['interval'] = $interval;
				break;

			case 'featured':
				$amount_cents = (int) $settings['featured_price_cents'];
				$name         = 'Featured Attorney Placement';
				break;

			case 'ad':
				$placement    = sanitize_text_field($args['placement'] ?? '');
				$amount_cents = self::lookup_ad_price($placement);
				$name         = 'Ad Placement: ' . $placement;
				$metadata['placement'] = $placement;
				break;

			default:
				return new WP_Error('txla_invalid_product', __('Unsupported product type.', 'tx-law-advisor'), array('status' => 400));
		}

		if ($amount_cents <= 0) {
			return new WP_Error('txla_invalid_amount', __('Purchase amount must be greater than zero.', 'tx-law-advisor'), array('status' => 400));
		}

		$success_url = add_query_arg(array('txla_checkout' => 'success', 'type' => $product_type), get_permalink($attorney_post_id));
		$cancel_url  = add_query_arg(array('txla_checkout' => 'cancel', 'type' => $product_type), get_permalink($attorney_post_id));

		$price_data = array(
			'currency'     => $currency,
			'unit_amount'  => $amount_cents,
			'product_data' => array(
				'name' => $name,
			),
		);

		if ('subscription' === $mode) {
			$price_data['recurring'] = array(
				'interval' => 'annual' === $interval ? 'year' : 'month',
			);
		}

		try {
			$session = $client->checkout->sessions->create(
				array(
					'mode'                   => $mode,
					'customer_email'         => $email,
					'success_url'            => $success_url,
					'cancel_url'             => $cancel_url,
					'allow_promotion_codes'  => true,
					'client_reference_id'    => (string) $attorney_post_id,
					'line_items'             => array(
						array(
							'quantity'   => 1,
							'price_data' => $price_data,
						),
					),
					'metadata'               => $metadata,
				)
			);
		} catch (Throwable $e) {
			return new WP_Error('txla_stripe_checkout_failed', $e->getMessage(), array('status' => 500));
		}

		TXLA_Utils::insert_order(
			array(
				'user_id'                    => $user_id,
				'attorney_post_id'           => $attorney_post_id,
				'order_type'                 => $product_type,
				'status'                     => 'pending_checkout',
				'amount_cents'               => $amount_cents,
				'currency'                   => strtoupper($currency),
				'stripe_checkout_session_id' => $session->id,
				'metadata'                   => $metadata,
			)
		);

		return array(
			'id'  => $session->id,
			'url' => $session->url,
		);
	}

	public static function create_billing_portal_session(int $user_id, string $return_url) {
		if (! $user_id) {
			return new WP_Error('txla_auth_required', __('Please log in to manage billing.', 'tx-law-advisor'), array('status' => 401));
		}

		$client = self::get_client();
		if (! $client) {
			return new WP_Error('txla_stripe_missing', __('Stripe SDK is not installed or keys are missing.', 'tx-law-advisor'), array('status' => 500));
		}

		$customer_id = (string) get_user_meta($user_id, 'stripe_customer_id', true);

		if (! $customer_id) {
			return new WP_Error('txla_no_customer', __('No Stripe customer is linked to this account yet. Complete a purchase first.', 'tx-law-advisor'), array('status' => 404));
		}

		try {
			$session = $client->billingPortal->sessions->create(array(
				'customer'   => $customer_id,
				'return_url' => $return_url,
			));
		} catch (Throwable $e) {
			return new WP_Error('txla_billing_portal_failed', $e->getMessage(), array('status' => 500));
		}

		return array(
			'id'  => $session->id,
			'url' => $session->url,
		);
	}

	public static function handle_webhook(string $payload, string $signature) {
		$settings = TXLA_Utils::get_settings();
		$secret   = (string) $settings['stripe_webhook_secret'];

		if (! self::stripe_ready() || ! $secret) {
			return new WP_Error('txla_webhook_unavailable', __('Stripe webhook handling is not configured.', 'tx-law-advisor'), array('status' => 500));
		}

		try {
			$event = \Stripe\Webhook::constructEvent($payload, $signature, $secret);
		} catch (Throwable $e) {
			return new WP_Error('txla_invalid_signature', $e->getMessage(), array('status' => 400));
		}

		$data = $event->data->object->toArray();
		TXLA_Utils::log_webhook(
			array(
				'id'   => $event->id,
				'type' => $event->type,
				'data' => $data,
			)
		);

		switch ($event->type) {
			case 'checkout.session.completed':
				self::handle_checkout_completed($data);
				break;

			case 'customer.subscription.updated':
			case 'customer.subscription.deleted':
				self::handle_subscription_change($data);
				break;

			case 'invoice.payment_succeeded':
				self::handle_invoice_succeeded($data);
				break;

			case 'invoice.payment_failed':
				self::handle_invoice_failed($data);
				break;
		}

		return array('received' => true);
	}

	protected static function handle_checkout_completed(array $session): void {
		$order = TXLA_Utils::get_order_by_session((string) ($session['id'] ?? ''));
		if (! $order) {
			return;
		}

		$metadata         = isset($session['metadata']) && is_array($session['metadata']) ? $session['metadata'] : array();
		$user_id          = (int) ($metadata['user_id'] ?? $order['user_id']);
		$attorney_post_id = (int) ($metadata['attorney_post_id'] ?? $order['attorney_post_id']);
		$product_type     = (string) ($metadata['product_type'] ?? $order['order_type']);

		if (! empty($session['customer'])) {
			update_user_meta($user_id, 'stripe_customer_id', sanitize_text_field($session['customer']));
		}

		TXLA_Utils::update_order_by_session(
			(string) $session['id'],
			array(
				'status'                   => 'paid',
				'stripe_payment_intent_id' => sanitize_text_field((string) ($session['payment_intent'] ?? '')),
			)
		);

		if ('subscription' === $product_type) {
			if (! empty($session['subscription'])) {
				update_user_meta($user_id, 'stripe_subscription_id', sanitize_text_field($session['subscription']));
			}

			$tier     = sanitize_key((string) ($metadata['tier'] ?? 'standard'));
			$tier     = TXLA_Utils::tier_definition($tier) ? $tier : 'standard';
			$interval = sanitize_key((string) ($metadata['interval'] ?? 'monthly'));
			$interval = in_array($interval, array('monthly', 'annual'), true) ? $interval : 'monthly';

			update_user_meta($user_id, 'txla_subscription_status', 'active');
			update_user_meta($user_id, 'txla_subscription_tier', $tier);
			update_user_meta($user_id, 'txla_subscription_interval', $interval);
			update_post_meta($attorney_post_id, 'subscription_status', 'active');
			update_post_meta($attorney_post_id, 'subscription_tier', $tier);
			update_post_meta($attorney_post_id, 'subscription_interval', $interval);

			self::sync_owner_role($user_id, 'active');
			TXLA_Utils::clear_directory_cache();
			return;
		}

		if ('featured' === $product_type) {
			update_post_meta($attorney_post_id, 'featured_purchase_status', 'pending');
			update_post_meta($attorney_post_id, 'featured_admin_approved', 0);

			// Extend from the later of "now" or the current expiry so a renewal stacks instead of resetting.
			$existing_until = (int) get_post_meta($attorney_post_id, 'featured_until_ts', true);
			$base           = max(time(), $existing_until);
			update_post_meta($attorney_post_id, 'featured_until_ts', strtotime('+1 year', $base));
			update_post_meta($attorney_post_id, 'featured_last_purchase_ts', time());
		}

		if ('ad' === $product_type) {
			$placement = sanitize_text_field((string) ($metadata['placement'] ?? ''));
			wp_insert_post(
				array(
					'post_type'   => 'txla_ad',
					'post_status' => 'publish',
					'post_title'  => 'Ad Purchase: ' . $placement . ' / ' . $attorney_post_id,
					'meta_input'  => array(
						'placement'             => $placement,
						'purchased_by_user_id'  => $user_id,
						'attorney_post_id'      => $attorney_post_id,
						'purchase_status'       => 'pending',
						'stripe_checkout_id'    => sanitize_text_field((string) ($session['id'] ?? '')),
						'stripe_payment_intent' => sanitize_text_field((string) ($session['payment_intent'] ?? '')),
					),
				)
			);
		}

		self::notify_purchase_pending($user_id);
	}

	protected static function handle_subscription_change(array $subscription): void {
		$user_query = new WP_User_Query(
			array(
				'meta_key'   => 'stripe_subscription_id',
				'meta_value' => sanitize_text_field((string) ($subscription['id'] ?? '')),
				'number'     => 1,
				'fields'     => 'ID',
			)
		);

		if (empty($user_query->results)) {
			return;
		}

		$user_id = (int) $user_query->results[0];
		$status  = sanitize_key((string) ($subscription['status'] ?? 'none'));

		update_user_meta($user_id, 'txla_subscription_status', $status);

		$post_id = self::get_claimed_attorney_for_user($user_id);
		if ($post_id) {
			update_post_meta($post_id, 'subscription_status', $status);

			// When the subscription is no longer active, also clear tier on the post so
			// the public profile + directory rank stops reflecting Pro/Standard. We keep
			// the user_meta tier intact so a renewal can restore the same tier.
			if ('active' !== $status) {
				delete_post_meta($post_id, 'subscription_tier');
				delete_post_meta($post_id, 'subscription_interval');
			}
		}

		self::sync_owner_role($user_id, $status);
		TXLA_Utils::clear_directory_cache();
	}

	protected static function handle_invoice_succeeded(array $invoice): void {
		if (empty($invoice['subscription'])) {
			return;
		}

		$user_query = new WP_User_Query(
			array(
				'meta_key'   => 'stripe_subscription_id',
				'meta_value' => sanitize_text_field((string) $invoice['subscription']),
				'number'     => 1,
				'fields'     => 'ID',
			)
		);

		if (empty($user_query->results)) {
			return;
		}

		$user_id = (int) $user_query->results[0];
		update_user_meta($user_id, 'txla_subscription_status', 'active');

		$post_id = self::get_claimed_attorney_for_user($user_id);
		if ($post_id) {
			update_post_meta($post_id, 'subscription_status', 'active');

			// Restore tier from user_meta on renewal in case the post-level tier was
			// cleared during a past_due / canceled state.
			$user_tier = (string) get_user_meta($user_id, 'txla_subscription_tier', true);
			if ($user_tier && TXLA_Utils::tier_definition($user_tier)) {
				update_post_meta($post_id, 'subscription_tier', $user_tier);
			}
		}
		TXLA_Utils::clear_directory_cache();
	}

	protected static function handle_invoice_failed(array $invoice): void {
		if (empty($invoice['subscription'])) {
			return;
		}

		$user_query = new WP_User_Query(
			array(
				'meta_key'   => 'stripe_subscription_id',
				'meta_value' => sanitize_text_field((string) $invoice['subscription']),
				'number'     => 1,
				'fields'     => 'ID',
			)
		);

		if (empty($user_query->results)) {
			return;
		}

		$user_id = (int) $user_query->results[0];
		update_user_meta($user_id, 'txla_subscription_status', 'past_due');

		$post_id = self::get_claimed_attorney_for_user($user_id);
		if ($post_id) {
			update_post_meta($post_id, 'subscription_status', 'past_due');
		}

		self::sync_owner_role($user_id, 'past_due');
	}

	/**
	 * Keep the txla_attorney_owner role in sync with subscription state.
	 * - Active subs that own a claimed approved profile keep/get the role.
	 * - Lapsed subs get demoted to 'subscriber' so role-based queries are accurate.
	 *   Profile editing was already gated by user_can_manage_profile(); the role flip is purely cosmetic/audit.
	 */
	protected static function sync_owner_role(int $user_id, string $subscription_status): void {
		$user = $user_id ? get_userdata($user_id) : null;
		if (! $user) {
			return;
		}

		// Admins are never auto-demoted.
		if (user_can($user_id, 'manage_options')) {
			return;
		}

		$post_id      = self::get_claimed_attorney_for_user($user_id);
		$claim_status = $post_id ? (string) get_post_meta($post_id, 'claim_status', true) : '';

		$should_be_owner = ('approved' === $claim_status) && ('active' === $subscription_status);
		$is_owner        = in_array('txla_attorney_owner', (array) $user->roles, true);

		if ($should_be_owner && ! $is_owner) {
			$user->set_role('txla_attorney_owner');
		} elseif (! $should_be_owner && $is_owner) {
			$user->set_role('subscriber');
		}
	}

	protected static function notify_purchase_pending(int $user_id): void {
		$user     = get_userdata($user_id);
		$settings = TXLA_Utils::get_settings();

		if (! $user) {
			return;
		}

		wp_mail(
			$user->user_email,
			(string) $settings['email_purchase_pending_subject'],
			wp_kses_post((string) $settings['email_purchase_pending_body'])
		);
	}

	protected static function get_claimed_attorney_for_user(int $user_id): int {
		$query = new WP_Query(
			array(
				'post_type'              => 'txla_attorney',
				'post_status'            => 'any',
				'posts_per_page'         => 1,
				'fields'                 => 'ids',
				'no_found_rows'          => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
				'meta_query'             => array(
					array(
						'key'   => 'claimed_by_user_id',
						'value' => $user_id,
					),
				),
			)
		);

		return $query->posts ? (int) $query->posts[0] : 0;
	}

	protected static function lookup_ad_price(string $placement): int {
		$settings  = TXLA_Utils::get_settings();
		$inventory = json_decode((string) ($settings['ad_inventory_json'] ?? '[]'), true);

		if (! is_array($inventory)) {
			return 0;
		}

		foreach ($inventory as $slot) {
			if (($slot['placement'] ?? '') === $placement) {
				return (int) ($slot['price'] ?? 0);
			}
		}

		return 0;
	}
}
