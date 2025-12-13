<?php
namespace VentraConnect\SocialLogin\Admin;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Admin assets loader for the settings UI. */
class Assets {
    /**
     * Enqueue admin CSS/JS for the settings screen.
     *
     * @param string $hook
     */
    public function enqueue( $hook ): void {
        if ( false === strpos( (string) $hook, 'ventraconnect-sl-settings' ) ) { return; }
        wp_enqueue_style( 'wsc-admin', VENTRACONNECT_SL_PLUGIN_URL . 'assets/css/admin.css', [], VENTRACONNECT_SL_VERSION );
        // Load frontend styles for the in-admin preview button.
        wp_enqueue_style( 'wsc-frontend', VENTRACONNECT_SL_PLUGIN_URL . 'assets/css/frontend.css', [], VENTRACONNECT_SL_VERSION );
        // New token-based buttons CSS for previews
        wp_enqueue_style( 'ventraconnect_sl-buttons', VENTRACONNECT_SL_PLUGIN_URL . 'assets/css/vcs-buttons.css', [], VENTRACONNECT_SL_VERSION );
        wp_enqueue_script( 'jquery-ui-sortable' );
        wp_enqueue_script( 'wsc-admin', VENTRACONNECT_SL_PLUGIN_URL . 'assets/js/admin.js', [ 'jquery', 'jquery-ui-sortable' ], VENTRACONNECT_SL_VERSION, true );
        wp_enqueue_script( 'ventraconnect_sl-admin-settings', VENTRACONNECT_SL_PLUGIN_URL . 'assets/js/admin-settings.js', [], VENTRACONNECT_SL_VERSION, true );
        wp_localize_script( 'wsc-admin', 'VENTRACONNECT_SL_ADMIN', [
            'ajax_url' => admin_url( 'admin-ajax.php' ),
            'nonce'    => wp_create_nonce( 'ventraconnect_sl_provider_order' ),
        ] );
        // Nonce for token-auth admin tests
        wp_localize_script( 'wsc-admin', 'VENTRACONNECT_SL_AUTH', [
            'ajax_url' => admin_url( 'admin-ajax.php' ),
            'nonce'    => wp_create_nonce( 'ventraconnect_sl_auth' ),
        ] );
    }
}

