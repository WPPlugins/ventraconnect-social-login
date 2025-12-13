<?php
namespace VentraConnect\SocialLogin;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Render login buttons.
 */
class Buttons {
    /** @var array */
    private $settings;

    public function __construct( $settings = null ) {
        $this->settings = $settings ?? (array) get_option( 'ventraconnect_sl_settings', [] );
        // Allow essential SVG presentation properties in inline style during KSES sanitization
        add_filter( 'safe_style_css', function( $props ) {
            $extras = [ 'fill', 'stroke', 'stroke-width', 'stroke-linecap', 'stroke-linejoin', 'fill-opacity', 'stroke-opacity', 'stop-color', 'stop-opacity' ];
            foreach ( $extras as $prop ) {
                if ( ! in_array( $prop, $props, true ) ) { $props[] = $prop; }
            }
            return $props;
        } );
        add_action( 'wp_enqueue_scripts', function(){
            wp_enqueue_style( 'wsc-frontend', VENTRACONNECT_SL_PLUGIN_URL . 'assets/css/frontend.css', [], VENTRACONNECT_SL_VERSION );
            wp_enqueue_style( 'ventraconnect_sl-buttons', VENTRACONNECT_SL_PLUGIN_URL . 'assets/css/vcs-buttons.css', [], VENTRACONNECT_SL_VERSION );
            wp_enqueue_script( 'ventraconnect_sl-auth', VENTRACONNECT_SL_PLUGIN_URL . 'assets/js/auth.js', [ 'jquery' ], VENTRACONNECT_SL_VERSION, true );
            // Popup auth script (optional)
            $settings = (array) get_option( 'ventraconnect_sl_settings', [] );
            if ( ! empty( $settings['use_popup_oauth'] ) ) {
                wp_enqueue_script( 'ventraconnect_sl-popup-auth', VENTRACONNECT_SL_PLUGIN_URL . 'assets/js/popup-auth.js', [], VENTRACONNECT_SL_VERSION, true );
            }
            wp_localize_script( 'ventraconnect_sl-auth', 'VENTRACONNECT_SL_AUTH', [
                'ajax_url' => admin_url( 'admin-ajax.php' ),
                'nonce'    => wp_create_nonce( 'ventraconnect_sl_auth' ),
            ] );
        } );
        // Ensure styles also load on wp-login.php
        add_action( 'login_enqueue_scripts', function(){
            wp_enqueue_style( 'wsc-frontend', VENTRACONNECT_SL_PLUGIN_URL . 'assets/css/frontend.css', [], VENTRACONNECT_SL_VERSION );
            wp_enqueue_style( 'ventraconnect_sl-buttons', VENTRACONNECT_SL_PLUGIN_URL . 'assets/css/vcs-buttons.css', [], VENTRACONNECT_SL_VERSION );
            wp_enqueue_script( 'ventraconnect_sl-auth', VENTRACONNECT_SL_PLUGIN_URL . 'assets/js/auth.js', [ 'jquery' ], VENTRACONNECT_SL_VERSION, true );
            $settings = (array) get_option( 'ventraconnect_sl_settings', [] );
            if ( ! empty( $settings['use_popup_oauth'] ) ) {
                wp_enqueue_script( 'ventraconnect_sl-popup-auth', VENTRACONNECT_SL_PLUGIN_URL . 'assets/js/popup-auth.js', [], VENTRACONNECT_SL_VERSION, true );
            }
            wp_localize_script( 'ventraconnect_sl-auth', 'VENTRACONNECT_SL_AUTH', [
                'ajax_url' => admin_url( 'admin-ajax.php' ),
                'nonce'    => wp_create_nonce( 'ventraconnect_sl_auth' ),
            ] );
        } );
        // Ensure shortcode is available on front/back end
        if ( class_exists( __NAMESPACE__ . '\\Shortcodes' ) ) {
            \call_user_func( [ __NAMESPACE__ . '\\Shortcodes', 'init' ] );
        }
    }

    /**
     * Resolve SVG icon source for a provider/style/theme combo.
     */
    public static function resolve_icon_source( $provider, $style = 'wide', $theme = 'light' ) {
        $style = in_array( $style, [ 'compact', 'wide' ], true ) ? $style : 'wide';
        $theme = in_array( $theme, [ 'light', 'dark', 'minimal' ], true ) ? $theme : 'light';
        $icon_dir = defined( 'VENTRACONNECT_SL_PLUGIN_DIR' ) ? VENTRACONNECT_SL_PLUGIN_DIR . 'assets/img/provider-icons/' : '';
        $icon_url_base = defined( 'VENTRACONNECT_SL_PLUGIN_URL' ) ? VENTRACONNECT_SL_PLUGIN_URL . 'assets/img/provider-icons/' : '';
        $resolved = [
            'filename' => '',
            'path'     => '',
            'url'      => '',
            'svg'      => '',
        ];
        if ( empty( $icon_dir ) ) {
            return apply_filters( 'ventraconnect_sl_icon_source', $resolved, $provider, $style, $theme );
        }
        $candidates = [
            $provider . '--' . $style . '--' . $theme . '.svg',
            $provider . '--' . $style . '.svg',
            $provider . '.svg',
        ];
        foreach ( $candidates as $filename ) {
            $path = $icon_dir . $filename;
            if ( ! file_exists( $path ) ) { continue; }
            $svg = @file_get_contents( $path );
            if ( is_string( $svg ) ) {
                if ( preg_match( '#<svg[\s\S]*?</svg>#i', $svg, $matches ) ) {
                    $svg = $matches[0];
                }
                $svg = trim( $svg );
            }
            $resolved['filename'] = $filename;
            $resolved['path']     = $path;
            $resolved['url']      = $icon_url_base ? $icon_url_base . $filename : '';
            $resolved['svg']      = is_string( $svg ) ? $svg : '';
            break;
        }
        return apply_filters( 'ventraconnect_sl_icon_source', $resolved, $provider, $style, $theme );
    }

    /**
     * Output buttons HTML for context (login, register, checkout, etc.).
     */
    public function render( $context = 'login' ) {
        if ( is_user_logged_in() ) {
            return;
        }
        if ( 'wp_comments' === $context && empty( $this->settings['comments_enabled'] ) ) { return; }
        // Check context-specific settings
        if ( 'wp_login' === $context && empty( $this->settings['wp_login_enabled'] ) ) { return; }
        if ( 'wp_register' === $context && empty( $this->settings['wp_register_enabled'] ) ) { return; }
        // Only show providers explicitly marked Active (via toggle) in settings
        $enabled = array_values( array_filter( (array) ( $this->settings['providers'] ?? [] ) ));
        // Reorder according to saved sidebar order if present
        $saved_order = (array) get_option( 'ventraconnect_sl_provider_order', [] );
        if ( ! empty( $saved_order ) && ! empty( $enabled ) ) {
            $pos = array_flip( $saved_order );
            usort( $enabled, function( $a, $b ) use ( $pos ) {
                $pa = isset( $pos[ $a ] ) ? $pos[ $a ] : PHP_INT_MAX;
                $pb = isset( $pos[ $b ] ) ? $pos[ $b ] : PHP_INT_MAX;
                if ( $pa === $pb ) { return 0; }
                return ( $pa < $pb ) ? -1 : 1;
            } );
        }
        if ( ! empty( $enabled ) ) {
            // No token providers in the free build; preserve saved order only
        }
        if ( empty( $enabled ) ) { return; }
        $style = in_array( $this->settings['button_style'] ?? 'wide', [ 'wide','compact' ], true ) ? $this->settings['button_style'] : 'wide';
        $is_wp_login = ( 'wp_login' === $context );
        $is_wp_register = ( 'wp_register' === $context );
        $divider_label = __( 'OR', 'ventraconnect-social-login' );
        $wrapper_bits = [
            'class="wsc-buttons wsc-style-' . esc_attr( $style ) . '"',
            'data-wsc-context="' . esc_attr( $context ) . '"',
        ];
        // Add data hooks so frontend JS can position buttons after submit row on wp-login.php and register form
        if ( $is_wp_login || $is_wp_register ) {
            $wrapper_bits[] = 'data-vcs-login-buttons="1"';
            $wrapper_bits[] = 'data-vcs-divider-label="' . esc_attr( $divider_label ) . '"';
        }
        $html = '<div ' . implode( ' ', $wrapper_bits ) . '>';
        $ordered = $enabled;
        $has_buttons = false;
        // Prepare an allowlist just for sanitizing inline SVG content.
        $svg_allowed = wp_kses_allowed_html( 'post' );
        $svg_allowed['svg'] = [
            'class' => true,
            'xmlns' => true,
            'xmlns:xlink' => true,
            // Note: KSES lower-cases attribute names; allow 'viewbox'.
            'viewbox' => true,
            'width' => true,
            'height' => true,
            'fill' => true,
            'style' => true,
            'role' => true,
            'aria-hidden' => true,
            'focusable' => true,
            'stroke' => true,
            'stroke-width' => true,
            'stroke-linecap' => true,
            'stroke-linejoin' => true,
            'preserveaspectratio' => true,
            'id' => true,
        ];
        $svg_allowed['path'] = [
            'd' => true,
            'fill' => true,
            'style' => true,
            'stroke' => true,
            'stroke-width' => true,
            'stroke-linecap' => true,
            'stroke-linejoin' => true,
            'clip-rule' => true,
            'fill-rule' => true,
            'transform' => true,
            'id' => true,
        ];
        $svg_allowed['g'] = [
            'class' => true,
            'fill' => true,
            'style' => true,
            'stroke' => true,
            'stroke-width' => true,
            'stroke-linecap' => true,
            'stroke-linejoin' => true,
            'clip-path' => true,
            'transform' => true,
            'id' => true,
        ];
    $svg_allowed['title'] = [];
    $svg_allowed['use'] = [ 'xlink:href' => true, 'href' => true, 'fill' => true ];
    $svg_allowed['defs'] = [];
    // KSES lowercases element names; use lowercase keys
    $svg_allowed['lineargradient'] = [ 'id' => true, 'x1' => true, 'y1' => true, 'x2' => true, 'y2' => true, 'gradientunits' => true ];
    $svg_allowed['stop'] = [ 'offset' => true, 'stop-color' => true, 'stop-opacity' => true ];
    $svg_allowed['clippath'] = [ 'id' => true ];
    $svg_allowed['mask'] = [ 'id' => true, 'maskunits' => true, 'x' => true, 'y' => true, 'width' => true, 'height' => true ];
    $svg_allowed['symbol'] = [ 'id' => true, 'viewbox' => true, 'preserveaspectratio' => true ];
    $svg_allowed['rect'] = [ 'x' => true, 'y' => true, 'width' => true, 'height' => true, 'rx' => true, 'ry' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true, 'fill-opacity' => true, 'stroke-opacity' => true ];
    $svg_allowed['circle'] = [ 'cx' => true, 'cy' => true, 'r' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true, 'fill-opacity' => true, 'stroke-opacity' => true ];
    $svg_allowed['ellipse'] = [ 'cx' => true, 'cy' => true, 'rx' => true, 'ry' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true, 'fill-opacity' => true, 'stroke-opacity' => true ];
    $svg_allowed['polygon'] = [ 'points' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true, 'fill-opacity' => true, 'stroke-opacity' => true ];
    $svg_allowed['polyline'] = [ 'points' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true, 'fill-opacity' => true, 'stroke-opacity' => true ];
    $svg_allowed['line'] = [ 'x1' => true, 'y1' => true, 'x2' => true, 'y2' => true, 'stroke' => true, 'stroke-width' => true, 'stroke-linecap' => true, 'stroke-opacity' => true ];
        foreach ( $ordered as $provider ) {
            $prov = OAuth::provider( $provider );
            if ( ! $prov ) { continue; }
            $creds = [];
            $creds_all = (array) get_option( 'ventraconnect_sl_provider_creds', [] );
            if ( empty( $creds_all ) && ! empty( $this->settings['provider_creds'] ) ) { $creds_all = (array) $this->settings['provider_creds']; }
            $creds = (array) ( $creds_all[ $provider ] ?? [] );
            // Skip if no creds present for OAuth providers
            if ( empty( $creds ) || ! array_filter( $creds ) ) { continue; }
            // Determine label and theme with per-provider options
            $provider_name = ucfirst( $provider );
            $label_default = sprintf(
                /* translators: 1: Provider label. */
                __( 'Continue with %1$s', 'ventraconnect-social-login' ),
                $provider_name
            );
            $text_opt      = \ventraconnect_sl_provider_option_name( $provider, 'text' );
            $theme_opt     = \ventraconnect_sl_provider_option_name( $provider, 'theme' );
            $override_opt  = \ventraconnect_sl_provider_option_name( $provider, 'theme_override' );
            $pro_active = ( defined( 'VENTRACONNECT_SL_PRO_ACTIVE' ) && VENTRACONNECT_SL_PRO_ACTIVE === true );
            if ( ! $pro_active && defined( 'VENTRACONNECT_SL_PRO_ACTIVE' ) ) {
                $pro_active = ( VENTRACONNECT_SL_PRO_ACTIVE === true );
            }
            $label = get_option( $text_opt, $label_default );
            if ( ! $pro_active ) { $label = $label_default; }
            $auth_url = '#';
            $state_extra = apply_filters( 'ventraconnect_sl_oauth_state_extra', [], $provider, $context );
            if ( ! is_array( $state_extra ) ) { $state_extra = []; }
            if ( empty( $state_extra['context'] ) ) {
                $state_extra['context'] = $context;
            }
            if ( empty( $state_extra['ventraconnect_sl_ctx'] ) ) {
                $state_extra['ventraconnect_sl_ctx'] = $context;
            }
            if ( empty( $state_extra['redirect_to'] ) ) {
                $state_extra['redirect_to'] = $this->current_url();
            }
            if ( empty( $state_extra['ctx_sig'] ) && ! empty( $state_extra['ventraconnect_sl_ctx'] ) ) {
                $ctx_slug = sanitize_key( (string) $state_extra['ventraconnect_sl_ctx'] );
                if ( $ctx_slug ) {
                    $state_extra['ctx_sig'] = wp_create_nonce( 'ventraconnect_sl_woo_linking_rules_' . $ctx_slug );
                }
            }
            // If admin setting opts into popup flow, mark the state so callback can render popup bridge.
            $settings = (array) get_option( 'ventraconnect_sl_settings', [] );
            if ( ! empty( $settings['use_popup_oauth'] ) ) {
                $state_extra['ventraconnect_sl_popup'] = 1;
            }
            $state = OAuth::generate_state( $provider, $state_extra );
            $redirect = OAuth::redirect_uri( $provider );
            $auth_url = $prov->get_auth_url( $state, $redirect );
            // New semantic markup with tokens
            $global_theme = get_option( 'ventraconnect_sl_global_theme', 'light' );
            if ( ! in_array( $global_theme, [ 'light','dark','minimal' ], true ) ) {
                $global_theme = 'light';
            }
            $theme = get_option( $theme_opt, '' );
            $theme = in_array( $theme, [ 'light','dark','minimal' ], true ) ? $theme : '';
            $override_enabled = $pro_active ? (bool) get_option( $override_opt, 0 ) : false;
            if ( ! $pro_active || ! $override_enabled ) {
                $theme = $global_theme;
            } elseif ( '' === $theme ) {
                $theme = $global_theme;
            }
            if ( ! in_array( $theme, [ 'light','dark','minimal' ], true ) ) {
                $theme = 'light';
            }
            $style_variant = ( 'compact' === $style ) ? 'compact' : 'wide';
            $class    = 'vcs-btn vcs-btn--' . $style_variant;
            $aria     = ( 'compact' === $style_variant ) ? ' aria-label="' . esc_attr( $label ) . '"' : '';
            $icon_source = self::resolve_icon_source( $provider, $style_variant, $theme );
            $svg = $icon_source['svg'] ?? '';
            $html .= '<a class="' . esc_attr( $class ) . '" data-provider="' . esc_attr( $provider ) . '" data-theme="' . esc_attr( $theme ) . '" href="' . esc_url( $auth_url ) . '"' . $aria . '>';
            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Inline SVG is sourced from plugin assets or vetted filters and needed for accurate brand rendering.
            $html .= '<span class="vcs-btn__icon" aria-hidden="true">' . $svg . '</span>';
            $html .= '<span class="vcs-btn__label">' . esc_html( $label ) . '</span>';
            $html .= '</a>';
            $has_buttons = true;
        }
        $html .= '</div>';
        if ( $is_wp_login ) {
            $html = '<div class="vcs-login-divider" data-vcs-divider="1" role="presentation"><span>' . esc_html( $divider_label ) . '</span></div>' . $html;
        }
        $button_html = apply_filters( 'ventraconnect_sl_button_markup', $html, $enabled, $context );
        // All user/settings data is escaped when building $html above. Filters return trusted HTML.
        echo $button_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    }

    private function current_url(): string {
        $host        = sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ?? '' ) );
        $request_uri = sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ) );
        if ( '' === $host || '' === $request_uri ) {
            return esc_url_raw( home_url( '/' ) );
        }
        $scheme = is_ssl() ? 'https://' : 'http://';
        return esc_url_raw( $scheme . $host . $request_uri );
    }
}


