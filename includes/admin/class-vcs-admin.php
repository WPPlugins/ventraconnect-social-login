<?php
namespace VentraConnect\SocialLogin\Admin;

if ( ! defined( 'ABSPATH' ) ) { exit; }



class VCS_Admin {
    public static function init() {
        add_action( 'admin_init', [ __CLASS__, 'register_settings' ] );
    }

    public static function register_settings() {
        register_setting( 'ventraconnect_sl_wc_settings_group', 'ventraconnect_sl_wc_settings', [ __CLASS__, 'sanitize' ] );
        register_setting( 'ventraconnect_sl_comments_settings_group', 'ventraconnect_sl_comments_settings', [ __CLASS__, 'sanitize_comments' ] );
    }

    public static function sanitize( $input ) {
        if ( function_exists( '\VentraConnect\SocialLogin\Modules\WooCommerce\ventraconnect_sl_wc_sanitize_settings' ) ) {
            return \VentraConnect\SocialLogin\Modules\WooCommerce\ventraconnect_sl_wc_sanitize_settings( (array) $input );
        }
    /** Optional extension hook for sanitization. */
        $filtered = apply_filters( 'ventraconnect_sl_woocommerce_sanitize_settings', null, $input );
        if ( is_array( $filtered ) ) {
            return $filtered;
        }
        return [];
    }

    public static function render_wc_tab() {
    $is_pro = false;
        $has_wc = class_exists( 'WooCommerce' );

        $settings = (array) get_option( 'ventraconnect_sl_wc_settings', [] );
    $display_settings = $settings;
    

        $wrapper_open = $wrapper_close = '';
        $show_pro_form = $is_pro && has_action( 'ventraconnect_sl_render_wc_settings' );
        if ( ! $show_pro_form || ! $has_wc ) {
            $wrapper_open = '<div class="wsc-disabled">';
            $wrapper_close = '</div>';
        }
        echo wp_kses_post( $wrapper_open );
        if ( $show_pro_form ) {
            $show_notice = false;
            if ( ! $has_wc ) {
                $defaults = apply_filters( 'ventraconnect_sl_woocommerce_default_settings', [] );
                $display_settings = is_array( $defaults ) ? $defaults : [];
                $show_notice = true;
            }
            if ( $show_notice ) {
                echo '<div class="wsc-card wsc-warning" style="margin:0 0 16px 0;">';
                echo '<h3>' . esc_html__( 'WooCommerce Required', 'ventraconnect-social-login' ) . '</h3>';
                echo '<p class="wsc-muted">' . esc_html__( 'WooCommerce is not active. Install and activate WooCommerce to enable these settings.', 'ventraconnect-social-login' ) . '</p>';
                echo '</div>';
            }
            echo '<form method="post" action="options.php">';
            settings_fields( 'ventraconnect_sl_wc_settings_group' );
            do_action( 'ventraconnect_sl_render_wc_settings', $display_settings );
            submit_button();
            echo '</form>';
        }
        echo wp_kses_post( $wrapper_close );
    }

    public static function sanitize_comments( $input ) {
        if ( function_exists( '\VentraConnect\SocialLogin\Modules\Comments\ventraconnect_sl_comments_sanitize_settings' ) ) {
            return \VentraConnect\SocialLogin\Modules\Comments\ventraconnect_sl_comments_sanitize_settings( (array) $input );
        }
        $filtered = apply_filters( 'ventraconnect_sl_comments_sanitize_settings', null, $input );
        if ( is_array( $filtered ) ) {
            return $filtered;
        }
        return [];
    }

    public static function render_comments_tab() {
    $is_pro = false;
        
        $settings = (array) get_option( 'ventraconnect_sl_comments_settings', [] );
        $wrapper_open = $wrapper_close = '';
        if ( ! $is_pro ) {
            $wrapper_open = '<div class="wsc-disabled">';
            $wrapper_close = '</div>';
        }
        echo wp_kses_post( $wrapper_open );
        if ( $is_pro && has_action( 'ventraconnect_sl_render_comments_settings' ) ) {
            echo '<form method="post" action="options.php">';
            settings_fields( 'ventraconnect_sl_comments_settings_group' );
                /** Optional extension hook to render full Comments settings. */
            do_action( 'ventraconnect_sl_render_comments_settings', $settings );
            submit_button();
            echo '</form>';
        }
        echo wp_kses_post( $wrapper_close );
    }

    
    private static function render_upsell_card( string $title, string $description, string $url ): void {
        // No-op in this build
    }

    private static function render_wc_preview(): void {
        // Not available in this version
    }

    private static function render_comments_preview(): void {
        // Not available in this version
    }
}
