<?php
namespace VentraConnect\SocialLogin;

use WP_Error;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Final, deny-only account-creation policy.
 *
 * Runs AFTER the legacy guardrail (can_create_new_user_for_method() and its
 * `ventraconnect_sl_can_create_user` filter) and immediately before an account is created. It is a
 * separate mechanism, so nothing that filter's callbacks return can reverse a denial made here.
 *
 * It applies only when the request carries authenticated context (a verified Magic Link / OTP claim, or a
 * validated OAuth state). Unauthenticated ("legacy") requests keep the previous behaviour unless a site
 * opts in to requiring claims with `ventraconnect_sl_trusted_context_required`.
 *
 * Existing-user authentication never reaches this class.
 */
final class Creation_Policy {

    /**
     * Decide whether a NEW account may be created.
     *
     * @param string              $method 'social' | 'magic_link' | 'otp_email'.
     * @param array<string,mixed> $trust  Trusted_Context result (from_request / from_token_row / from_oauth_state).
     * @param array<string,mixed> $args   'email', 'provider', 'claimed_context' (untrusted legacy hint, used only to inform the strict-mode filter).
     * @return WP_Error|null WP_Error to refuse, null to proceed.
     */
    public static function check( string $method, array $trust, array $args = [] ): ?WP_Error {
        $status = isset( $trust['status'] ) ? (string) $trust['status'] : 'absent';

        // Invalid or expired trusted metadata must never fall back to unrestricted registration.
        if ( 'verified' !== $status && 'absent' !== $status ) {
            return new WP_Error(
                'ventraconnect_sl_context_invalid',
                __( 'This request could not be verified. Please reload the page and try again.', 'ventraconnect-social-login' )
            );
        }

        if ( 'absent' === $status ) {
            $claimed = isset( $args['claimed_context'] ) ? (string) $args['claimed_context'] : '';
            /**
             * Require authenticated context before a new account may be created.
             *
             * Default false so older add-ons and shortcodes that send no claim keep working. An add-on that
             * renders all of its own forms with claims can return true to close the unauthenticated path.
             * Never affects existing-user sign-in.
             *
             * @param bool   $required Whether authenticated context is required.
             * @param string $method   'social' | 'magic_link' | 'otp_email'.
             * @param string $claimed  Untrusted context hint sent by the client ('' when none).
             */
            if ( (bool) apply_filters( 'ventraconnect_sl_trusted_context_required', false, $method, $claimed ) ) {
                return new WP_Error(
                    'ventraconnect_sl_trusted_context_required',
                    __( 'You can\'t create a new account with this login method on this screen. Please register using the site\'s sign-up form first.', 'ventraconnect-social-login' )
                );
            }
            return null;
        }

        $scope = isset( $trust['scope'] ) ? (string) $trust['scope'] : '';
        if ( '' === $scope ) {
            return null; // Ordinary WordPress surface: no scoped policy.
        }

        $request = new Creation_Request(
            $method,
            isset( $args['provider'] ) ? (string) $args['provider'] : $method,
            isset( $args['email'] ) ? (string) $args['email'] : '',
            isset( $trust['context'] ) ? (string) $trust['context'] : '',
            $scope
        );

        /**
         * Collect final account-creation denials for an authenticated policy scope.
         *
         * Callbacks may only call $request->deny(). Runs after the legacy guardrail and filter.
         *
         * @param Creation_Request $request
         */
        do_action( 'ventraconnect_sl_collect_creation_denials', $request );

        if ( $request->is_denied() ) {
            $denial  = $request->first_denial();
            $message = ( is_array( $denial ) && '' !== $denial['message'] )
                ? $denial['message']
                : __( 'You can\'t create a new account with this login method on this screen. Please register using the site\'s sign-up form first.', 'ventraconnect-social-login' );
            return new WP_Error( 'ventraconnect_sl_creation_denied', $message, [ 'reason' => is_array( $denial ) ? $denial['code'] : 'denied' ] );
        }

        return null;
    }
}
