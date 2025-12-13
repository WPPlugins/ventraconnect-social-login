<?php
namespace VentraConnect\SocialLogin\Admin\Settings;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Persistence helpers for options used by the Settings UI.
 *
 * Provides a thin abstraction around get_option/update_option for
 * settings and related mirror options to keep logic centralized.
 */
class Persistence {
    /**
     * Internal default settings (read-time only; never written).
     * Mirrors install-time defaults and common keys to avoid undefined indexes.
     *
     * @return array<string,mixed>
     */
    private static function defaults(): array {
        return [
            'wp_login_enabled'           => true,
            'wp_register_enabled'        => true,
            'comments_enabled'           => false,
            'providers'                  => [],
            'button_style'               => 'wide',
            'use_popup_oauth'            => false,
            'debug_mode'                 => false,
            'integration_debug'          => false,
            'prevent_external_override'  => true,
            'redirect_default_login'     => '',
            'redirect_default_register'  => '',
            'redirect_blacklist'         => [],
            'privacy_notice_ack'         => false,
        ];
    }

    /**
     * Deep merge saved settings into defaults (saved wins per key).
     *
     * @param array<string,mixed> $defaults
     * @param array<string,mixed> $saved
     * @return array<string,mixed>
     */
    private static function mergeDeep( array $defaults, array $saved ): array {
        foreach ( $saved as $k => $v ) {
            if ( is_array( $v ) && isset( $defaults[ $k ] ) && is_array( $defaults[ $k ] ) ) {
                $defaults[ $k ] = self::mergeDeep( $defaults[ $k ], $v );
            } else {
                $defaults[ $k ] = $v;
            }
        }
        return $defaults;
    }
    /**
     * Fetch the main settings array.
     *
     * @return array<string,mixed>
     */
    public static function getSettings(): array {
        $saved = (array) get_option( 'ventraconnect_sl_settings', [] );
        return self::mergeDeep( self::defaults(), $saved );
    }

    /**
     * Save the main settings array.
     *
     * @param array<string,mixed> $settings
     */
    public static function saveSettings( array $settings ): void {
        update_option( 'ventraconnect_sl_settings', $settings );
    }

    /**
     * Button style mirror (compat with external consumers/tests).
     */
    public static function setButtonStyle( string $style ): void {
        if ( false === get_option( 'ventraconnect_sl_button_style', false ) ) {
            add_option( 'ventraconnect_sl_button_style', $style, '', 'no' );
        }
        update_option( 'ventraconnect_sl_button_style', $style );
    }

    /**
     * Global theme mirror (non-autoloaded).
     */
    public static function setGlobalTheme( string $theme ): void {
        if ( false === get_option( 'ventraconnect_sl_global_theme', false ) ) {
            add_option( 'ventraconnect_sl_global_theme', $theme, '', 'no' );
        }
        update_option( 'ventraconnect_sl_global_theme', $theme );
    }

    public static function getGlobalTheme( string $fallback = 'light' ): string {
        $val = get_option( 'ventraconnect_sl_global_theme', $fallback );
        return is_string( $val ) ? $val : $fallback;
    }

    /**
     * Per-provider mirrors: theme, override flag, and text.
     */
    public static function setProviderTheme( string $slug, string $theme ): void {
        $key = \ventraconnect_sl_provider_option_name( $slug, 'theme' );
        if ( false === get_option( $key, false ) ) { add_option( $key, $theme, '', 'no' ); }
        update_option( $key, $theme );
    }

    public static function setProviderThemeOverride( string $slug, int $value ): void {
        $key = \ventraconnect_sl_provider_option_name( $slug, 'theme_override' );
        if ( false === get_option( $key, false ) ) { add_option( $key, $value, '', 'no' ); }
        update_option( $key, $value );
    }

    public static function setProviderText( string $slug, string $text ): void {
        $key = \ventraconnect_sl_provider_option_name( $slug, 'text' );
        if ( false === get_option( $key, false ) ) { add_option( $key, $text, '', 'no' ); }
        update_option( $key, $text );
    }

    /**
     * Helper getters for frequent reads with baked-in defaults.
     */
    public static function getProviderTheme( string $slug, string $fallback = 'inherit' ): string {
        $key = \ventraconnect_sl_provider_option_name( $slug, 'theme' );
        $val = get_option( $key, $fallback );
        return is_string( $val ) ? $val : $fallback;
    }

    public static function getProviderThemeOverride( string $slug, int $fallback = 0 ): int {
        $key = \ventraconnect_sl_provider_option_name( $slug, 'theme_override' );
        $val = get_option( $key, $fallback );
        return is_numeric( $val ) ? (int) $val : (int) $fallback;
    }

    public static function getProviderText( string $slug, string $fallback = '' ): string {
        $key = \ventraconnect_sl_provider_option_name( $slug, 'text' );
        $val = get_option( $key, $fallback );
        return is_string( $val ) ? $val : $fallback;
    }

    /**
     * Provider credentials are stored separately in a non-autoloaded option.
     *
     * @return array<string,array<string,string>>
     */
    public static function getProviderCreds(): array {
        $existing = get_option( 'ventraconnect_sl_provider_creds', false );
        if ( false === $existing ) { add_option( 'ventraconnect_sl_provider_creds', [], '', 'no' ); $existing = []; }
        return (array) $existing;
    }

    /**
     * Persist provider credentials array as-is.
     *
     * @param array<string,array<string,string>> $creds
     */
    public static function saveProviderCreds( array $creds ): void {
        update_option( 'ventraconnect_sl_provider_creds', $creds );
    }

    /**
     * Generic wrappers (used for ancillary settings)
     */
    /**
     * Get saved provider order for the Providers dashboard.
     *
     * @return array<int,string>
     */
    public static function getProviderOrder(): array {
        return (array) get_option( 'ventraconnect_sl_provider_order', [] );
    }

    /**
     * Persist provider order array as-is.
     *
     * @param array<int,string> $order
     */
    public static function setProviderOrder( array $order ): void {
        update_option( 'ventraconnect_sl_provider_order', array_values( $order ) );
    }
    public static function updateOption( string $key, $value ): void { // phpcs:ignore
        update_option( $key, $value );
    }

    public static function getOption( string $key, $default = null ) { // phpcs:ignore
        $val = get_option( $key, $default );
        return $val;
    }
}
