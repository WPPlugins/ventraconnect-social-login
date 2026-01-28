<?php
namespace VentraConnect\SocialLogin\Diagnostics;

if ( ! defined( 'ABSPATH' ) ) { exit; }

class Health {
    /**
     * Build a diagnostics snapshot of the environment and plugin.
     *
     * @return array
     */
    public static function get_snapshot(): array {
        $settings = \VentraConnect\SocialLogin\Admin\Settings\Persistence::getSettings();
        $creds    = (array) \VentraConnect\SocialLogin\Admin\Settings\Persistence::getProviderCreds();

        $enabled_providers = array_map(
            'sanitize_key',
            (array) ( $settings['providers'] ?? [] )
        );

        // Determine configured OAuth providers based on stored credentials.
        $configured_slugs = [];
        foreach ( $creds as $slug => $conf ) {
            $slug = sanitize_key( (string) $slug );
            if ( '' === $slug ) {
                continue;
            }
            $conf = (array) $conf;
            if ( ! empty( $conf['client_id'] ) && ! empty( $conf['client_secret'] ) ) {
                $configured_slugs[] = $slug;
            }
        }
        $configured_slugs = array_values( array_unique( $configured_slugs ) );

        $configured_count = count( $configured_slugs );
        $has_oauth_config = $configured_count > 0;

        // Environment and version checks.
        $wp_version  = get_bloginfo( 'version' );
        $php_version = PHP_VERSION;

        $min_php = '7.4';
        $min_wp  = '6.2';

        $php_ok = version_compare( $php_version, $min_php, '>=' );
        $wp_ok  = version_compare( $wp_version, $min_wp, '>=' );

        $https_ok = is_ssl();

        $pro_active  = function_exists( 'vcsl_is_pro_active' ) && vcsl_is_pro_active();
        $pro_version = defined( 'VENTRACONNECT_SL_PRO_VERSION' ) ? VENTRACONNECT_SL_PRO_VERSION : '';

        // WooCommerce integration flags.
        $woo_active = class_exists( 'WooCommerce' );

        $woo_login_context_on = false;
        if ( $woo_active && ! empty( $settings['integrations']['woocommerce'] ) && is_array( $settings['integrations']['woocommerce'] ) ) {
            $wc_conf = (array) $settings['integrations']['woocommerce'];
            foreach ( [ 'login_form', 'my_account', 'checkout' ] as $key ) {
                if ( ! empty( $wc_conf[ $key ]['enabled'] ) ) {
                    $woo_login_context_on = true;
                    break;
                }
            }
        }

        // Passwordless + token providers.
        $passwordless_mode = isset( $settings['passwordless_mode'] ) ? (string) $settings['passwordless_mode'] : 'off';
        if ( ! in_array( $passwordless_mode, [ 'off', 'recommended', 'strict' ], true ) ) {
            $passwordless_mode = 'off';
        }

        $has_magic_link = in_array( 'magic_link', $enabled_providers, true );
        $has_otp_email  = in_array( 'otp_email', $enabled_providers, true );

        // Debug flags.
        $debug_mode        = ! empty( $settings['debug_mode'] );
        $integration_debug = ! empty( $settings['integration_debug'] );

        // REST API basic reachability check.
        $rest_ok = true;
        if ( function_exists( 'rest_get_server' ) && function_exists( 'rest_url' ) && function_exists( 'wp_remote_get' ) ) {
            $rest_url = rest_url( 'wp/v2/types' );
            $resp     = wp_remote_get(
                $rest_url,
                [
                    'timeout'     => 5,
                    'redirection' => 3,
                    'sslverify'   => true,
                ]
            );

            if ( is_wp_error( $resp ) ) {
                $rest_ok = false;
            } else {
                $code = wp_remote_retrieve_response_code( $resp );
                if ( $code < 200 || $code >= 400 ) {
                    $rest_ok = false;
                }
            }
        }

        // Compose explicit health messages.
        $errors   = [];
        $warnings = [];

        if ( ! $php_ok ) {
            $errors[] = sprintf(
                /* translators: 1: Minimum PHP version, 2: Current PHP version. */
                __( 'PHP version is below the minimum required (min: %1$s, current: %2$s).', 'ventraconnect-social-login' ),
                $min_php,
                $php_version
            );
        }

        if ( ! $wp_ok ) {
            $errors[] = sprintf(
                /* translators: 1: Minimum WordPress version, 2: Current WordPress version. */
                __( 'WordPress version is below the minimum required (min: %1$s, current: %2$s).', 'ventraconnect-social-login' ),
                $min_wp,
                $wp_version
            );
        }

        // Only warn about HTTPS when core versions are otherwise OK.
        if ( $php_ok && $wp_ok && ! $https_ok ) {
            $warnings[] = __( 'HTTPS is disabled. Many OAuth providers require HTTPS for live apps.', 'ventraconnect-social-login' );
        }

        if ( ! $rest_ok ) {
            $warnings[] = __( 'REST API is not reachable. This may indicate permalinks, security plugins, or server restrictions.', 'ventraconnect-social-login' );
        }

        // Derive overall status from checks.
        $status = 'ok';
        if ( ! $php_ok || ! $wp_ok ) {
            $status = 'error';
        } elseif ( ! $https_ok || ! $rest_ok ) {
            $status = 'warning';
        }

        $snapshot = [
            'env'           => [
                'site_url'       => home_url(),
                'wp_version'     => $wp_version,
                'php_version'    => $php_version,
                'plugin_version' => defined( 'VENTRACONNECT_SL_VERSION' ) ? VENTRACONNECT_SL_VERSION : '',
                'pro_version'    => $pro_version,
                'pro_active'     => $pro_active,
                'https'          => $https_ok,
            ],
            'plugin_health' => [
                'status'   => $status,
                'checks'   => [
                    'php_version_ok' => $php_ok,
                    'wp_version_ok'  => $wp_ok,
                    'https_ok'       => $https_ok,
                    'rest_api_ok'    => $rest_ok,
                ],
                'messages' => [
                    'errors'   => $errors,
                    'warnings' => $warnings,
                ],
            ],
            'providers'     => [
                'configured_count' => $configured_count,
                'configured_slugs' => $configured_slugs,
                'has_oauth_config' => $has_oauth_config,
            ],
            'integrations'  => [
                'woocommerce' => [
                    'active'           => $woo_active,
                    'login_context_on' => $woo_login_context_on,
                ],
                'passwordless' => [
                    'mode' => $passwordless_mode,
                ],
                'magic_link' => [
                    'enabled' => $has_magic_link,
                ],
                'otp' => [
                    'enabled' => $has_otp_email,
                ],
            ],
            'debug'         => [
                'debug_mode'        => $debug_mode,
                'integration_debug' => $integration_debug,
            ],
        ];

        $snapshot = apply_filters(
            'ventraconnect_sl_diagnostics_snapshot',
            $snapshot
        );

        return $snapshot;
    }
}
