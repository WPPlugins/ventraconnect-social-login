<?php
namespace VentraConnect\SocialLogin;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Register WP & Woo hooks for button placements.
 */
class Hooks {
    /** @var \WSC\Buttons */
    private $buttons;
    /** @var \WSC\User_Links */
    private $links;

    public function __construct( $buttons, $links ) {
        $this->buttons = $buttons;
        $this->links   = $links;
    }

    /**
     * Register integration hooks.
     */
    public function register() {
        $settings = (array) get_option( 'ventraconnect_sl_settings', [] );
        // Register WP contexts only
        if ( ! empty( $settings['wp_login_enabled'] ) || ! empty( $settings['wp_register_enabled'] ) ) {
            ( new Integrations\WP_Integration( $this->buttons ) )->register();
        }
    // Note: WooCommerce-specific hooks can be registered by an optional external add-on
        // Unlink handler (optional link UI could be added by theme/account page).
        add_action( 'init', [ $this, 'maybe_handle_unlink' ] );
        add_action( 'init', [ $this, 'maybe_display_consent_notice' ] );
    }

    /**
     * Handle unlink action via nonce.
     */
    public function maybe_handle_unlink() {
        if ( ! is_user_logged_in() ) { return; }
        $provider_raw = isset( $_GET['ventraconnect_sl_unlink'] ) ? sanitize_text_field( wp_unslash( $_GET['ventraconnect_sl_unlink'] ) ) : '';
        $nonce        = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';
        if ( '' === $provider_raw || '' === $nonce ) { return; }
        $provider = sanitize_key( $provider_raw );
        if ( '' === $provider ) { return; }
        $valid_nonce = wp_verify_nonce( $nonce, 'ventraconnect_sl_unlink_' . $provider ) || wp_verify_nonce( $nonce, 'ventraconnect_sl_unlink_' . $provider );
        if ( ! $valid_nonce ) { return; }
        if ( $this->is_wc_unlink_blocked() ) {
            wp_safe_redirect( remove_query_arg( [ 'ventraconnect_sl_unlink', '_wpnonce' ] ) );
            exit;
        }
        $this->links->unlink( get_current_user_id(), $provider );
        wp_safe_redirect( remove_query_arg( [ 'ventraconnect_sl_unlink', '_wpnonce' ] ) );
        exit;
    }

    private function is_wc_unlink_blocked(): bool {
        if ( function_exists( '\VentraConnect\SocialLogin\Modules\WooCommerce\ventraconnect_sl_wc_get_settings' ) ) {
            $settings = \VentraConnect\SocialLogin\Modules\WooCommerce\ventraconnect_sl_wc_get_settings();
            return ! empty( $settings['linking']['prevent_unlink'] );
        }
        /**
         * Allow external add-ons to signal unlink prevention without exposing implementation.
         *
         * @since 1.2.0
         */
        return (bool) apply_filters( 'ventraconnect_sl_wc_prevent_unlink', false );
    }

    public function maybe_display_consent_notice() {
        if ( ! is_user_logged_in() ) { return; }
        $user_id = get_current_user_id();
        if ( $user_id <= 0 ) { return; }
        $key = 'ventraconnect_sl_consent_notice_' . $user_id;
        $payload = get_transient( $key );
        if ( empty( $payload ) || empty( $payload['provider'] ) ) { return; }
        delete_transient( $key );
        $provider = sanitize_text_field( $payload['provider'] );
        $label = ucwords( str_replace( [ '-', '_' ], ' ', $provider ) );
        $message = sprintf(
            /* translators: %s = provider label */
            __( "We'll use your name, email, and profile picture from %s to create/update your account. Manage this in My Account -> Social Connections.", 'ventraconnect-social-login' ),
            $label
        );
        if ( is_admin() ) {
            add_action( 'admin_notices', function() use ( $message ) {
                echo '<div class="notice notice-info"><p>' . esc_html( $message ) . '</p></div>';
            } );
        } else {
            add_action( 'wp_footer', function() use ( $message ) {
                echo '<div class="vcs-consent-notice" style="position:fixed;bottom:16px;left:16px;right:16px;max-width:420px;margin:0 auto;background:#111827;color:#f9fafb;padding:12px 16px;border-radius:6px;font-size:14px;line-height:1.5;z-index:9999;box-shadow:0 10px 30px rgba(17,24,39,0.25);">';
                echo '<strong style="display:block;font-size:14px;margin-bottom:4px;">' . esc_html__( 'Social login update', 'ventraconnect-social-login' ) . '</strong>';
                echo '<span>' . esc_html( $message ) . '</span>';
                echo '</div>';
            } );
        }
    }
}


