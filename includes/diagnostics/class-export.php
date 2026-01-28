<?php
namespace VentraConnect\SocialLogin\Diagnostics;

if ( ! defined( 'ABSPATH' ) ) { exit; }

class Export {
    /**
     * Build a plain-text diagnostics blob suitable for support.
     *
     * @param array $snapshot
     * @param array $events
     * @return string
     */
    public static function build_support_blob( array $snapshot, array $events ): string {
        $env   = isset( $snapshot['env'] ) && is_array( $snapshot['env'] ) ? $snapshot['env'] : [];
        $prov  = isset( $snapshot['providers'] ) && is_array( $snapshot['providers'] ) ? $snapshot['providers'] : [];
        $int   = isset( $snapshot['integrations'] ) && is_array( $snapshot['integrations'] ) ? $snapshot['integrations'] : [];
        $debug = isset( $snapshot['debug'] ) && is_array( $snapshot['debug'] ) ? $snapshot['debug'] : [];

        $site_url       = isset( $env['site_url'] ) ? (string) $env['site_url'] : '';
        $wp_version     = isset( $env['wp_version'] ) ? (string) $env['wp_version'] : '';
        $php_version    = isset( $env['php_version'] ) ? (string) $env['php_version'] : '';
        $plugin_version = isset( $env['plugin_version'] ) ? (string) $env['plugin_version'] : '';
        $https_on       = ! empty( $env['https'] );

        $configured_count = isset( $prov['configured_count'] ) ? (int) $prov['configured_count'] : 0;
        $configured_slugs = isset( $prov['configured_slugs'] ) && is_array( $prov['configured_slugs'] ) ? $prov['configured_slugs'] : [];

        $passwordless      = isset( $int['passwordless'] ) && is_array( $int['passwordless'] ) ? $int['passwordless'] : [];
        $passwordless_mode = isset( $passwordless['mode'] ) ? (string) $passwordless['mode'] : 'off';

        $debug_mode = ! empty( $debug['debug_mode'] );

        $recent_error_line = 'Recent error: none recorded.';

        if ( ! empty( $events ) && is_array( $events ) ) {
            for ( $i = count( $events ) - 1; $i >= 0; $i-- ) {
                $event = $events[ $i ];
                if ( ! is_array( $event ) ) {
                    continue;
                }
                $type = isset( $event['type'] ) ? (string) $event['type'] : '';
                if ( 'error' !== $type ) {
                    continue;
                }

                $timestamp = '';
                if ( isset( $event['timestamp'] ) ) {
                    $timestamp = (string) $event['timestamp'];
                } elseif ( isset( $event['time'] ) ) {
                    $timestamp = (string) $event['time'];
                }

                $context = '';
                if ( isset( $event['context'] ) ) {
                    $context = (string) $event['context'];
                } elseif ( isset( $event['provider'] ) ) {
                    $context = (string) $event['provider'];
                }

                $message = '';
                if ( isset( $event['message'] ) ) {
                    $message = (string) $event['message'];
                } elseif ( isset( $event['detail'] ) ) {
                    $message = (string) $event['detail'];
                }

                $parts = [];
                if ( $timestamp !== '' ) {
                    $parts[] = '[' . $timestamp . ']';
                }
                if ( $context !== '' ) {
                    $parts[] = $context;
                }
                if ( $message !== '' ) {
                    $parts[] = '– ' . $message;
                }

                $line = trim( implode( ' ', $parts ) );
                if ( '' !== $line ) {
                    $recent_error_line = $line;
                }
                break;
            }
        }

        $lines   = [];
        $lines[] = 'Site: ' . $site_url;
        $plugin  = 'Plugin: VentraConnect Social Login';
        if ( '' !== $plugin_version ) {
            $plugin .= ' v' . $plugin_version;
        }
        $lines[] = $plugin;
        $lines[] = 'WP: ' . ( $wp_version !== '' ? $wp_version : 'unknown' ) . ', PHP: ' . ( $php_version !== '' ? $php_version : 'unknown' );
        $lines[] = 'HTTPS: ' . ( $https_on ? 'yes' : 'no' );

        $pro_active  = function_exists( 'vcsl_is_pro_active' ) && vcsl_is_pro_active();
        $pro_version = defined( 'VENTRACONNECT_SL_PRO_VERSION' ) ? VENTRACONNECT_SL_PRO_VERSION : '';

        $lines[] = '--- VentraConnect Social Login Pro ---';
        $lines[] = 'active: ' . ( $pro_active ? 'yes' : 'no' );
        $lines[] = 'version: ' . ( $pro_version ? $pro_version : 'n/a' );

        if ( ! empty( $configured_slugs ) ) {
            $lines[] = 'Providers configured: ' . implode( ', ', array_map( 'strval', $configured_slugs ) );
        } else {
            $lines[] = 'Providers configured: ' . $configured_count;
        }

        // WooCommerce integration status
        $wc_plugin_active  = class_exists( 'WooCommerce' ) || function_exists( 'WC' );
        $wc_vc_enabled     = false;
        $wc_plugin_version = '';

        if ( $wc_plugin_active && function_exists( 'vcsl_is_pro_active' ) && vcsl_is_pro_active() ) {
            if ( function_exists( '\VentraConnect\SocialLogin\Modules\WooCommerce\ventraconnect_sl_wc_get_settings' ) ) {
                $wc_settings = \VentraConnect\SocialLogin\Modules\WooCommerce\ventraconnect_sl_wc_get_settings();
            } else {
                $wc_settings = (array) get_option( 'ventraconnect_sl_wc_settings', [] );
            }

            if ( ! empty( $wc_settings['enabled'] ) ) {
                $wc_vc_enabled = true;
            }
        }

        if ( $wc_plugin_active && function_exists( 'get_plugins' ) ) {
            $all_plugins = get_plugins();
            if ( isset( $all_plugins['woocommerce/woocommerce.php'] ) && ! empty( $all_plugins['woocommerce/woocommerce.php']['Version'] ) ) {
                $wc_plugin_version = $all_plugins['woocommerce/woocommerce.php']['Version'];
            }
        }

        $lines[] = '--- WooCommerce ---';
        $lines[] = 'plugin_active: ' . ( $wc_plugin_active ? 'yes' : 'no' );
        $lines[] = 'plugin_version: ' . ( $wc_plugin_version ? $wc_plugin_version : 'n/a' );
        $lines[] = 'vc_integration_enabled: ' . ( $wc_vc_enabled ? 'yes' : 'no' );

        $lines[] = 'Passwordless mode: ' . $passwordless_mode;
        $lines[] = 'Debug mode: ' . ( $debug_mode ? 'on' : 'off' );
        $lines[] = '';
        $lines[] = 'Recent error:';
        $lines[] = $recent_error_line;

        $blob = implode( "\n", $lines );

        $blob = apply_filters(
            'ventraconnect_sl_diagnostics_support_blob',
            $blob,
            $snapshot,
            $events
        );

        return $blob;
    }
}

