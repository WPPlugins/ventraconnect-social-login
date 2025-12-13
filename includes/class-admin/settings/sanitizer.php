<?php
namespace VentraConnect\SocialLogin\Admin\Settings;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Pure sanitizer for settings payloads.
 *
 * IMPORTANT: This class must not perform writes. It only returns the
 * sanitized settings array, based on incoming input and existing values.
 */
class Sanitizer {
    /**
     * Sanitize all settings. No writes here.
     *
     * @param array<string,mixed> $input    Raw incoming settings
     * @param array<string,mixed> $existing Existing stored settings (ventraconnect_sl_settings)
     * @return array<string,mixed>          Sanitized settings array to be stored
     */
    public static function sanitizeAll( array $input, array $existing ): array {
        // Start from existing to preserve unspecified values
        $out = (array) $existing;

        // Providers list
        if ( isset( $input['providers'] ) ) {
            $providers = array_values( array_filter( array_map( 'sanitize_text_field', (array) $input['providers'] ) ) );
            $out['providers'] = $providers;
        }

        // Toggles
        foreach ( [ 'wp_login_enabled','wp_register_enabled','comments_enabled','privacy_notice_ack','debug_mode','use_popup_oauth','integration_debug' ] as $flag ) {
            if ( array_key_exists( $flag, $input ) ) {
                $out[ $flag ] = ! empty( $input[ $flag ] );
            }
        }

        if ( array_key_exists( 'prevent_external_override', $input ) ) {
            $out['prevent_external_override'] = (bool) $input['prevent_external_override'];
        }

        // Button style
        if ( array_key_exists( 'button_style', $input ) ) {
            $style = in_array( $input['button_style'], [ 'wide','compact' ], true ) ? $input['button_style'] : 'wide';
            $out['button_style'] = $style;
        }

        // Redirects
        if ( array_key_exists( 'redirect_default_login', $input ) ) {
            $out['redirect_default_login'] = esc_url_raw( $input['redirect_default_login'] );
        }
        if ( array_key_exists( 'redirect_default_register', $input ) ) {
            $out['redirect_default_register'] = esc_url_raw( $input['redirect_default_register'] );
        }
        if ( array_key_exists( 'redirect_blacklist', $input ) ) {
            $lines = preg_split( "/\r?\n/", (string) $input['redirect_blacklist'] );
            $lines = array_filter( array_map( 'trim', (array) $lines ) );
            $out['redirect_blacklist'] = array_values( $lines );
        }

    // No token-based providers in the free build; nothing extra to sanitize.

        return $out;
    }
}
