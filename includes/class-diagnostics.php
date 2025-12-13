<?php
namespace VentraConnect\SocialLogin;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Lightweight provider diagnostics to validate configuration quickly without full login.
 */
class Diagnostics {
    public static function register_ajax_routes() {
        add_action( 'wp_ajax_ventraconnect_sl_run_diagnostics', [ __CLASS__, 'handle' ] );
    }

    public static function handle() {
        $want_json = isset( $_REQUEST['json'] );
        if ( ! current_user_can( 'manage_options' ) ) {
            if ( $want_json ) { wp_send_json_error( [ 'message' => __( 'Insufficient permissions.', 'ventraconnect-social-login' ) ], 403 ); }
            wp_die( esc_html__( 'Insufficient permissions.', 'ventraconnect-social-login' ) );
        }

        $provider = isset( $_GET['provider'] ) ? sanitize_text_field( wp_unslash( $_GET['provider'] ) ) : '';
        $nonce    = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';
        if ( ! $provider || ! wp_verify_nonce( $nonce, 'ventraconnect_sl_diag_' . $provider ) ) {
            if ( $want_json ) { wp_send_json_error( [ 'message' => __( 'Invalid request.', 'ventraconnect-social-login' ) ], 400 ); }
            wp_die( esc_html__( 'Invalid request.', 'ventraconnect-social-login' ) );
        }

        $redirect = OAuth::redirect_uri( $provider );
        $prov     = OAuth::provider( $provider );
        $creds    = (array) get_option( 'ventraconnect_sl_provider_creds', [] );
        $c        = (array) ( $creds[ $provider ] ?? [] );

        $lines = [];
        $ok    = function( $msg ){ return '✔ ' . $msg; };
        $warn  = function( $msg ){ return '⚠ ' . $msg; };
        $err   = function( $msg ){ return '✖ ' . $msg; };

        $lines[] = 'Provider: ' . $provider;
        $lines[] = 'Redirect URI: ' . $redirect;
        $lines[] = ( is_ssl() ? $ok( 'Site is using HTTPS.' ) : $warn( 'Site is not using HTTPS.' ) );

        // Basic credential checks
        $lines[] = ! empty( $c['client_id'] ) ? $ok( 'Client ID present.' ) : $err( 'Missing Client ID.' );
        $lines[] = ! array_key_exists( 'client_secret', $c ) || ! empty( $c['client_secret'] ) ? $ok( 'Client Secret present.' ) : $err( 'Missing Client Secret.' );

        if ( $prov ) {
            $state   = OAuth::generate_state( $provider, [ 'verify' => 1 ] );
            $authurl = $prov->get_auth_url( $state, $redirect );
            $lines[] = $ok( 'Auth URL constructed.' );
            $lines[] = 'Authorize URL: ' . $authurl;
        } else {
            $lines[] = $err( 'Unknown provider.' );
        }

        $lines[] = $warn( __( 'Remote endpoint reachability checks skipped for privacy compliance. If OAuth issues occur, verify provider status directly within the provider dashboard or their status page.', 'ventraconnect-social-login' ) );

        if ( $want_json ) {
            wp_send_json_success( [ 'provider' => $provider, 'lines' => $lines ] );
        }
        echo '<div class="wrap">';
        echo '<h2>' . esc_html__( 'VentraConnect Social Login – Diagnostics', 'ventraconnect-social-login' ) . '</h2>';
    $back_url = wp_nonce_url( admin_url( 'admin.php?page=ventraconnect-sl-settings&view=provider&provider=' . rawurlencode( $provider ) ), 'ventraconnect_sl_provider_view' );
	echo '<p><a class="button" href="' . esc_url( $back_url ) . '">&larr; ' . esc_html__( 'Back to provider', 'ventraconnect-social-login' ) . '</a></p>';
        echo '<pre style="background:#fff;border:1px solid #ccd0d4;padding:12px;line-height:1.5;white-space:pre-wrap;">' . esc_html( implode( "\n", $lines ) ) . '</pre>';
        echo '</div>';
        exit;
    }
}
