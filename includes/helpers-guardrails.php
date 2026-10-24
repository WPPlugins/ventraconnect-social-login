<?php
namespace VentraConnect\SocialLogin\Helpers;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Decide if we are allowed to auto-create a new user for a given method + context.
 *
 * @param string $method  'social' | 'magic_link' | 'otp_email'.
 * @param string $context Context string, e.g. 'wp_login', 'wc_login', etc.
 * @param array  $args    Optional: 'email', 'provider', 'profile'.
 *
 * @return bool
 */
function can_create_new_user_for_method( $method, $context = '', array $args = array() ) {
	$method = is_string( $method ) ? strtolower( $method ) : '';

	/**
	 * Allow add-ons to register additional authentication method keys for guardrail checks.
	 *
	 * Core VentraConnect ships with social, magic_link, and otp_email only. Add-ons can
	 * extend this allowlist so they can reuse the same guardrail entry point without
	 * changing any core account-creation behavior when no extension is active.
	 *
	 * @param array<int,string> $supported_methods Supported authentication method keys.
	 * @param string            $context           Context string such as wp_login or wc_login.
	 * @param array             $args              Optional guardrail context args.
	 */
	$supported_methods = apply_filters(
		'ventraconnect_sl_guardrail_methods',
		array( 'social', 'magic_link', 'otp_email' ),
		$context,
		$args
	);

	if ( ! in_array( $method, $supported_methods, true ) ) {
		$method = 'social';
	}

	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- ctx is a read-only context hint.
	if ( empty( $context ) && ! empty( $_REQUEST['ventraconnect_sl_ctx'] ) ) {
		$context = sanitize_text_field( wp_unslash( $_REQUEST['ventraconnect_sl_ctx'] ) );
	}
	// phpcs:enable WordPress.Security.NonceVerification.Recommended

	$context = is_string( $context ) ? $context : '';

	$email    = isset( $args['email'] ) ? $args['email'] : '';
	$provider = isset( $args['provider'] ) ? $args['provider'] : '';
	$profile  = isset( $args['profile'] ) ? $args['profile'] : array();

	$settings = get_option( 'ventraconnect_sl_settings', array() );

	// Registration mode guardrails for Magic Link.
	if ( 'magic_link' === $method ) {
		$mode = isset( $settings['magic_link']['registration_mode'] )
			? $settings['magic_link']['registration_mode']
			: 'login_and_register';

		if ( 'login_only' === $mode ) {
			return (bool) apply_filters(
				'ventraconnect_sl_can_create_user',
				false,
				$context,
				$profile,
				$provider
			);
		}
	}

	// Registration mode guardrails for OTP Email.
	if ( 'otp_email' === $method ) {
		$mode = isset( $settings['otp_email']['registration_mode'] )
			? $settings['otp_email']['registration_mode']
			: 'login_and_register';

		if ( 'login_only' === $mode ) {
			return (bool) apply_filters(
				'ventraconnect_sl_can_create_user',
				false,
				$context,
				$profile,
				$provider
			);
		}
	}

	// Woo My Account guardrail (only for wc_login* contexts).
	if ( 0 === strpos( $context, 'wc_login' ) ) {
		$allow_new = true;

		if ( function_exists( '\\VentraConnect\\SocialLogin\\Modules\\WooCommerce\\ventraconnect_sl_wc_get_settings' ) ) {
			$wc_settings = call_user_func( '\\VentraConnect\\SocialLogin\\Modules\\WooCommerce\\ventraconnect_sl_wc_get_settings' );
			if ( is_array( $wc_settings ) && isset( $wc_settings['linking']['allow_new_account'] ) ) {
				$allow_new = (bool) $wc_settings['linking']['allow_new_account'];
			}
		}

		if ( ! $allow_new ) {
			return (bool) apply_filters(
				'ventraconnect_sl_can_create_user',
				false,
				$context,
				$profile,
				$provider
			);
		}
	}

	// LMS guardrails.
	$lms_map = array(
		'learndash_login'  => 'learndash',
		'learnpress_login' => 'learnpress',
		'lifterlms_login'  => 'lifterlms',
		'tutor_login'      => 'tutor_lms',
		'pms_login'        => 'pms',
		'pmpro_login'      => 'pmpro',
		'ultimate_member_login' => 'ultimate_member',
		'ultimate_member_login_after' => 'ultimate_member',
	);

	if ( isset( $lms_map[ $context ] ) && class_exists( '\VentraConnect\SocialLogin\Pro\Options\Integrations' ) ) {
		$slug         = $lms_map[ $context ];
		$integrations = \VentraConnect\SocialLogin\Pro\Options\Integrations::get();

		if ( isset( $integrations[ $slug ]['allow_auto_create_on_login'] )
			&& ! $integrations[ $slug ]['allow_auto_create_on_login'] ) {

			return (bool) apply_filters(
				'ventraconnect_sl_can_create_user',
				false,
				$context,
				$profile,
				$provider
			);
		}
	}

	// MemberPress guardrails.
	if ( 'memberpress_login' === $context && class_exists( '\VentraConnect\SocialLogin\Pro\Options\Integrations' ) ) {
		$integrations = \VentraConnect\SocialLogin\Pro\Options\Integrations::get();

		if ( isset( $integrations['memberpress']['allow_auto_create_on_login'] )
			&& ! $integrations['memberpress']['allow_auto_create_on_login'] ) {

			return (bool) apply_filters(
				'ventraconnect_sl_can_create_user',
				false,
				$context,
				$profile,
				$provider
			);
		}
	}

	// BuddyPress guardrails.
	if ( 'buddypress_login' === $context && class_exists( '\VentraConnect\SocialLogin\Pro\Options\Integrations' ) ) {
		$integrations = \VentraConnect\SocialLogin\Pro\Options\Integrations::get();

		if ( isset( $integrations['buddypress']['allow_auto_create_on_login'] )
			&& ! $integrations['buddypress']['allow_auto_create_on_login'] ) {

			return (bool) apply_filters(
				'ventraconnect_sl_can_create_user',
				false,
				$context,
				$profile,
				$provider
			);
		}
	}

	// Final success path: core guardrails are enforced via the filter.
	return (bool) apply_filters(
		'ventraconnect_sl_can_create_user',
		true,
		$context,
		$profile,
		$provider
	);
}

/**
 * Determine whether a given passwordless context belongs to a Pro-only integration
 * (WooCommerce, LMS, membership/community, etc.).
 *
 * Free is allowed on core WordPress surfaces (wp-login, generic pages, shortcodes),
 * but Pro is required for integration contexts like checkout, wc_login, learndash_login, etc.
 *
 * @param string $context
 * @return bool
 */
function is_pro_integration_context( string $context ): bool {
	$context = strtolower( trim( (string) $context ) );

	if ( '' === $context ) {
		return false;
	}

	// Core contexts – ALWAYS allowed in Free.
	$core_contexts = array(
		'login',
		'wp_login',
		'wp_register',
		'register',
		'comments',
		'wp_comments',
		'admin-test',
		'shortcode',
	);

	if ( in_array( $context, $core_contexts, true ) ) {
		return false;
	}

	// WooCommerce contexts.
	if ( 'checkout' === $context || 0 === strpos( $context, 'wc_' ) ) {
		return true;
	}

	// LMS contexts.
	if ( 0 === strpos( $context, 'learndash_' ) ) {
		return true;
	}
	if ( 0 === strpos( $context, 'learnpress_' ) ) {
		return true;
	}
	if ( 0 === strpos( $context, 'lifterlms_' ) ) {
		return true;
	}
	if ( 0 === strpos( $context, 'tutor_' ) ) {
		return true;
	}

	// Membership / community contexts.
	if ( 0 === strpos( $context, 'memberpress_' ) ) {
		return true;
	}
	if ( 0 === strpos( $context, 'pmpro_' ) ) {
		return true;
	}
	if ( 0 === strpos( $context, 'buddypress_' ) ) {
		return true;
	}
	if ( 0 === strpos( $context, 'ultimate_member_' ) || 0 === strpos( $context, 'ultimatemember_' ) ) {
		return true;
	}

	// Everything else is Free-safe.
	return false;
}


/**
 * Method-level permission for PUBLIC Passkey account creation (the native "register with a passkey" flow on the
 * WordPress registration screen).
 *
 * Deny-only, like the final creation policy: an add-on hooks `ventraconnect_sl_collect_passkey_registration_denials`
 * and may only call $request->deny(). There is no way to allow or to clear a denial, so no later callback or filter
 * can reverse one. WordPress's "Anyone can register" setting and the Passkey registration toggle are checked by the
 * callers; this is the additional method Guardrail (for example Pro's "Login only").
 *
 * Used by the registration button (so it is not offered), by every public registration endpoint, and again
 * immediately before the account is inserted. Existing-user Passkey login and signed-in Passkey management never
 * call it.
 *
 * @param string $context 'wp_register_form' for the WordPress registration screen.
 * @param string $email   Address of the account about to be created ('' when not known yet).
 * @return \WP_Error|null WP_Error to refuse, null when no add-on objects.
 */
function passkey_public_registration_denial( $context = 'wp_register_form', $email = '' ) {
	$request = new \VentraConnect\SocialLogin\Creation_Request(
		'passkey',
		'passkey',
		is_string( $email ) ? $email : '',
		is_string( $context ) ? sanitize_key( $context ) : '',
		'passkey_public'
	);

	// Free's own Passkey "Registration mode" (Settings > Passkeys). Absent or unrecognised means Login & Register, the
	// released default. This is a denial like any other: nothing hooked below can undo it.
	$passkey_settings = get_option( 'ventraconnect_sl_settings', array() );
	$passkey_mode     = is_array( $passkey_settings ) && isset( $passkey_settings['passkey']['registration_mode'] ) ? (string) $passkey_settings['passkey']['registration_mode'] : 'login_and_register';
	if ( 'login_only' === $passkey_mode ) {
		$request->deny( 'passkey_login_only' );
	}

	/**
	 * Collect denials for public Passkey account creation.
	 *
	 * @param \VentraConnect\SocialLogin\Creation_Request $request Callbacks may only call $request->deny().
	 */
	do_action( 'ventraconnect_sl_collect_passkey_registration_denials', $request );

	if ( ! $request->is_denied() ) {
		return null;
	}

	$denial  = $request->first_denial();
	$message = ( is_array( $denial ) && '' !== $denial['message'] )
		? $denial['message']
		: __( 'Creating a new account with a passkey is not available on this site.', 'ventraconnect-social-login' );

	return new \WP_Error( 'ventraconnect_sl_passkey_registration_denied', $message, array( 'reason' => is_array( $denial ) ? $denial['code'] : 'denied' ) );
}
