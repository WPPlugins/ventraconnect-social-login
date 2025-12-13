<?php
/**
 * Plugin Name: VentraConnect Social Login
 * Description: One-click login with 15+ popular social networks - Google, Facebook, X (Twitter), LinkedIn, Reddit, Discord, and more.
 * Author: Fahad Aslam
 * Author URI: https://wpventra.com
 * Version: 1.0.0
 * Requires at least: 6.2
 * Tested up to: 6.8
 * Requires PHP: 7.4
 * Text Domain: ventraconnect-social-login
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */



if ( ! defined( 'ABSPATH' ) ) { exit; }


// Add Settings link to plugin row actions on Plugins page
add_filter( 'plugin_action_links_' . plugin_basename(__FILE__), function( $links ) {
    $settings_url = admin_url( 'admin.php?page=ventraconnect-sl-settings' );
    array_unshift( $links, '<a href="' . esc_url( $settings_url ) . '">' . esc_html__( 'Settings', 'ventraconnect-social-login' ) . '</a>' );
    return $links;
} );

// Core constants.
if ( ! defined( 'VENTRACONNECT_SL_VERSION' ) ) {
    define( 'VENTRACONNECT_SL_VERSION', '1.0.0' );
}
if ( ! defined( 'VENTRACONNECT_SL_PLUGIN_FILE' ) ) {
    define( 'VENTRACONNECT_SL_PLUGIN_FILE', __FILE__ );
}
if ( ! defined( 'VENTRACONNECT_SL_PLUGIN_DIR' ) ) {
    define( 'VENTRACONNECT_SL_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
}
if ( ! defined( 'VENTRACONNECT_SL_PLUGIN_URL' ) ) {
    define( 'VENTRACONNECT_SL_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
}

require_once VENTRACONNECT_SL_PLUGIN_DIR . 'includes/compat/options.php';
require_once VENTRACONNECT_SL_PLUGIN_DIR . 'includes/class-loader.php';



add_action( 'plugins_loaded', function() {
    /** Optional extension hook. */
    do_action( 'ventraconnect_sl_ext_bootstrap' );
}, 5 );

if ( class_exists( '\VentraConnect\SocialLogin\Shortcodes' ) ) {
    \VentraConnect\SocialLogin\Shortcodes::init();
}

$ventraconnect_sl_settings_mirror = static function( $value ) {
    if ( isset( $value['provider_creds'] ) && is_array( $value['provider_creds'] ) ) {
        $incoming = (array) $value['provider_creds'];
        $existing = get_option( 'ventraconnect_sl_provider_creds', false );
        if ( false === $existing ) { add_option( 'ventraconnect_sl_provider_creds', [], '', 'no' ); $existing = []; }
        $existing = (array) $existing;
        $slugs = [ 'google','facebook','github','microsoft','linkedin','slack','amazon','yahoo','wordpress','discord','spotify','line','twitter','tiktok','twitch','reddit' ];
        foreach ( $slugs as $slug ) {
            if ( isset( $incoming[ $slug ] ) && is_array( $incoming[ $slug ] ) ) {
                if ( array_key_exists( 'client_id', $incoming[ $slug ] ) ) {
                    $existing[ $slug ]['client_id'] = sanitize_text_field( $incoming[ $slug ]['client_id'] );
                }
                if ( array_key_exists( 'client_secret', $incoming[ $slug ] ) ) {
                    $existing[ $slug ]['client_secret'] = sanitize_text_field( $incoming[ $slug ]['client_secret'] );
                }
            }
        }
        update_option( 'ventraconnect_sl_provider_creds', $existing );
        unset( $value['provider_creds'] );
    }
    return $value;
};
// Load textdomain a bit later to avoid early translation warnings.
// Store provider credentials in a separate, non-autoloaded option on save
add_filter( 'pre_update_option_ventraconnect_sl_settings', $ventraconnect_sl_settings_mirror, 10 );

// Activation: set defaults and migrate from legacy options if present.
register_activation_hook( __FILE__, function(){
    // Settings that may autoload
    $default_settings = [
        'wp_login_enabled'    => true,
        'wp_register_enabled' => true,
        'comments_enabled'    => false,
        // Do not activate any providers by default on first install
        'providers'           => [],
        // Default button style
        'button_style'        => 'wide',
    ];
    // Provider credentials should not autoload
    $default_creds = [
        'google'   => [ 'client_id' => '', 'client_secret' => '' ],
        'facebook' => [ 'client_id' => '', 'client_secret' => '' ],
        'twitch'   => [ 'client_id' => '', 'client_secret' => '' ],
        'reddit'   => [ 'client_id' => '', 'client_secret' => '' ],
    ];

    // Legacy option migration removed; ensure safe activation without calling undefined functions.

    $existing = get_option( 'ventraconnect_sl_settings', [] );
    $legacy   = get_option( 'wsc_settings', [] );

    // Migrate from legacy plugin if present and no settings yet
    if ( ! empty( $legacy ) && empty( $existing ) ) {
        $migrated_settings = [
            'wp_login_enabled'    => ! empty( $legacy['enable_wp_login_buttons'] ),
            'wp_register_enabled' => ! empty( $legacy['enable_wp_login_buttons'] ),
            'comments_enabled'    => false,
            'providers'           => [ $legacy['free_provider'] ?? 'google' ],
        ];
        $migrated_creds = [
            'google'   => $legacy['credentials']['google'] ?? $default_creds['google'],
            'facebook' => $legacy['credentials']['facebook'] ?? $default_creds['facebook'],
        ];
        update_option( 'ventraconnect_sl_settings', wp_parse_args( $migrated_settings, $default_settings ) );
        if ( false === get_option( 'ventraconnect_sl_provider_creds', false ) ) {
            add_option( 'ventraconnect_sl_provider_creds', $migrated_creds, '', 'no' );
        } else {
            update_option( 'ventraconnect_sl_provider_creds', $migrated_creds );
        }
        return;
    }

    // Create creds option if missing (non-autoload)
    if ( false === get_option( 'ventraconnect_sl_provider_creds', false ) ) {
        add_option( 'ventraconnect_sl_provider_creds', $default_creds, '', 'no' );
    }

    // If old settings array contained provider_creds, migrate them out
    if ( isset( $existing['provider_creds'] ) && is_array( $existing['provider_creds'] ) ) {
        update_option( 'ventraconnect_sl_provider_creds', $existing['provider_creds'] );
        unset( $existing['provider_creds'] );
    }
    update_option( 'ventraconnect_sl_settings', wp_parse_args( $existing, $default_settings ) );

    /** Optional extension hook. */
    do_action( 'ventraconnect_sl_ext_on_activate' );
} );

// Register AJAX routes early.
add_action( 'init', function(){
    \VentraConnect\SocialLogin\OAuth::register_ajax_routes();
    \VentraConnect\SocialLogin\Diagnostics::register_ajax_routes();
    /** Optional extension hook. */
    do_action( 'ventraconnect_sl_ext_register_ajax_routes' );
} );

// Bootstrap settings and integrations.
add_action( 'plugins_loaded', function(){
    if ( is_admin() ) {
        ( new \VentraConnect\SocialLogin\Settings() )->hooks();
        ( new \VentraConnect\SocialLogin\Admin_User() )->register();
        require_once VENTRACONNECT_SL_PLUGIN_DIR . 'includes/admin/helpers-esc.php';
        // Load WooCommerce admin helpers (external add-on tab renderer)
        if ( file_exists( VENTRACONNECT_SL_PLUGIN_DIR . 'includes/admin/class-vcs-admin.php' ) ) {
            require_once VENTRACONNECT_SL_PLUGIN_DIR . 'includes/admin/class-vcs-admin.php';
            \VentraConnect\SocialLogin\Admin\VCS_Admin::init();
        }
    }
    $buttons = new \VentraConnect\SocialLogin\Buttons();
    $links   = new \VentraConnect\SocialLogin\User_Links();
    ( new \VentraConnect\SocialLogin\Hooks( $buttons, $links ) )->register();
    // Ensure profile sync service hooks (avatar, names, email) are available on every request.
    if ( file_exists( VENTRACONNECT_SL_PLUGIN_DIR . 'includes/services/class-profile-sync.php' ) ) {
        require_once VENTRACONNECT_SL_PLUGIN_DIR . 'includes/services/class-profile-sync.php';
    }

    // Always show link/unlink UI on Woo My Account if WooCommerce is active.
    // This is lightweight and independent of external checkout placements.
    if ( class_exists( 'WooCommerce' ) && class_exists( '\\VentraConnect\\SocialLogin\\Integrations\\Woo_Integration' ) ) {
        ( new \VentraConnect\SocialLogin\Integrations\Woo_Integration( $buttons ) )->register();
    }

    /** Optional extension hook. */
    do_action( 'ventraconnect_sl_ext_register_frontend_modules', $buttons );

    /** Optional extension hook. */
    do_action( 'ventraconnect_sl_ext_after_core_boot', $buttons, $links );
} );

// Daily cron: purge expired/used tokens
add_action( 'ventraconnect_sl_purge_tokens_daily', function(){
    do_action( 'ventraconnect_sl_ext_purge_tokens' );
} );






