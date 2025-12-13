<?php
namespace VentraConnect\SocialLogin;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Shortcode: [ventraconnect_sl_social_login]
 * Usage:
 *  - [ventraconnect_sl_social_login providers="all"]
 *  - [ventraconnect_sl_social_login providers="google,facebook" context="checkout"]
 *  - [ventraconnect_sl_social_login redirect_to="/my-account/"]
 */
class Shortcodes {
    public static function init() {
        // Register on init so this plugin's registration overrides any prior registration from external add-ons.
        add_action( 'init', function(){
            add_shortcode( 'ventraconnect_sl_social_login', [ __CLASS__, 'handle' ] );
        }, 20 );
    }

    /**
     * Render shortcode output.
     */
    public static function handle( $atts = [] ) {
        $atts = shortcode_atts( [
            'providers'   => '',
            'context'     => 'shortcode',
            'redirect_to' => '',
            'show_labels' => 'true',
        ], $atts, 'ventraconnect_sl_social_login' );

        $selected = array_filter( array_map( 'trim', explode( ',', (string) $atts['providers'] ) ) );
        if ( $selected && count( $selected ) === 1 && strtolower( $selected[0] ) === 'all' ) {
            $selected = []; // treat as no filter: use all active providers
        }

        $settings = (array) get_option( 'ventraconnect_sl_settings', [] );
        $enabled  = (array) ( $settings['providers'] ?? [] ); // free stores list of slugs
        // If a subset is requested, intersect with enabled list
        if ( ! empty( $selected ) ) {
            $sel_lc = array_map( 'strtolower', $selected );
            $enabled = array_values( array_filter( $enabled, function( $slug ) use ( $sel_lc ) {
                return in_array( strtolower( $slug ), $sel_lc, true );
            } ) );
        }
        // Build override settings for Buttons renderer
        $override = $settings;
        $override['providers'] = $enabled;
        $show_labels = filter_var( $atts['show_labels'], FILTER_VALIDATE_BOOLEAN );
        if ( ! $show_labels ) {
            $override['button_style'] = 'compact';
        }

        $buttons = new Buttons( $override );
        ob_start();
        $buttons->render( 'shortcode' );
        $html = (string) ob_get_clean();

        // Inject redirect_to and context marker into auth links if provided
        $redir = esc_url_raw( (string) $atts['redirect_to'] );
        if ( ! empty( $redir ) ) {
            $ctx = 'shortcode';
            $html = preg_replace_callback( '#href=\"([^\"]+)\"#', function( $m ) use ( $redir, $ctx ) {
                $url = $m[1];
                $sep = ( false === strpos( $url, '?' ) ) ? '?' : '&';
                $url .= $sep . 'redirect_to=' . rawurlencode( $redir ) . '&ventraconnect_sl_ctx=' . rawurlencode( $ctx );
                return 'href="' . esc_url( $url ) . '"';
            }, $html );
        }
        return $html;
    }
}

