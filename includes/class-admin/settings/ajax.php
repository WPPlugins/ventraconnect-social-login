<?php
namespace VentraConnect\SocialLogin\Admin\Settings;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/** AJAX endpoints for Settings UI. */
class Ajax {
    /**
     * Save providers order from sortable sidebar.
     */
    public function ajax_save_provider_order(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( [ 'message' => 'forbidden' ], 403 );
        }
        check_ajax_referer( 'ventraconnect_sl_provider_order', 'nonce' );
    $order_raw = filter_input( INPUT_POST, 'order', FILTER_DEFAULT, FILTER_REQUIRE_ARRAY );
    $order_raw = is_array( $order_raw ) ? wp_unslash( $order_raw ) : [];
    $order     = array_values( array_map( 'sanitize_key', (array) $order_raw ) );
        // Whitelist to known providers
    $known = [ 'facebook','google','amazon','twitter','microsoft','yahoo','wordpress','slack','discord','linkedin','spotify','line','tiktok','github','twitch','reddit' ];
        $order = array_values( array_intersect( $order, $known ) );
        \VentraConnect\SocialLogin\Admin\Settings\Persistence::setProviderOrder( $order );
        wp_send_json_success( [ 'saved' => $order ] );
    }
}
