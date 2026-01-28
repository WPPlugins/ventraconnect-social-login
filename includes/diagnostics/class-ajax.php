<?php
namespace VentraConnect\SocialLogin\Diagnostics;

if ( ! defined( 'ABSPATH' ) ) { exit; }

class Ajax {
    /**
     * Register AJAX routes for diagnostics.
     */
    public static function register(): void {
        if ( ! is_admin() ) {
            return;
        }

        add_action(
            'wp_ajax_ventraconnect_sl_site_diagnostics',
            [ __CLASS__, 'handle_site_diagnostics' ]
        );
    }

    /**
     * Handle site-level diagnostics request (admin-ajax).
     */
    public static function handle_site_diagnostics(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error(
                [
                    'message' => __( 'Insufficient permissions.', 'ventraconnect-social-login' ),
                ],
                403
            );
        }
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- AJAX nonce validated below.
        $nonce = '';
        if ( isset( $_REQUEST['_wpnonce'] ) ) {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- validated via wp_verify_nonce below.
            $nonce_raw = wp_unslash( (string) $_REQUEST['_wpnonce'] );
            $nonce     = sanitize_text_field( $nonce_raw );
        }

        if ( ! $nonce || ! wp_verify_nonce( $nonce, 'ventraconnect_sl_site_diagnostics' ) ) {
            wp_send_json_error(
                [
                    'message' => __( 'Invalid request.', 'ventraconnect-social-login' ),
                ],
                400
            );
        }

        $limit = 20;
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized into $limit/$type above.
        if ( isset( $_GET['limit'] ) ) {
            // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized into $limit/$type above.

            $limit_raw = wp_unslash( (string) $_GET['limit'] );
            $limit     = absint( $limit_raw );
        }
        if ( $limit <= 0 ) {
            $limit = 20;
        }
        if ( $limit > 1000 ) {
            $limit = 1000;
        }

        $type = null;
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized into $limit/$type above.
        if ( isset( $_GET['type'] ) ) {
            // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized into $limit/$type above.
            $type_raw = wp_unslash( (string) $_GET['type'] );
            $type     = sanitize_key( $type_raw );
        }
        if ( '' === $type ) {
            $type = null;
        }

        $report = Report::build_full_report( $limit, $type );

        if (
            function_exists( 'vcsl_is_pro_active' )
            && vcsl_is_pro_active()
            && class_exists( '\VentraConnect\SocialLogin\Pro\Diagnostics\Hooks' )
            && method_exists( '\VentraConnect\SocialLogin\Pro\Diagnostics\Hooks', 'augment_support_blob' )
        ) {
            $snapshot = isset( $report['snapshot'] ) && is_array( $report['snapshot'] ) ? $report['snapshot'] : [];
            $events   = isset( $report['events'] ) && is_array( $report['events'] ) ? $report['events'] : [];
            $blob     = isset( $report['support_blob'] ) && is_string( $report['support_blob'] ) ? $report['support_blob'] : '';

            $report['support_blob'] = \VentraConnect\SocialLogin\Pro\Diagnostics\Hooks::augment_support_blob(
                $blob,
                $snapshot,
                $events
            );
        }
        
        wp_send_json_success( $report );
    }
}
