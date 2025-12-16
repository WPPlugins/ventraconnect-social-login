<?php
namespace VentraConnect\SocialLogin;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Shortcode: [ventraconnect_sl_social_login]
 * Usage:
 *  - [ventraconnect_sl_social_login providers="all"]
 *  - [ventraconnect_sl_social_login providers="google,facebook" context="checkout"]
 *  - [ventraconnect_sl_social_login redirect_to="/my-account/"]
 */
class Shortcodes {

    /**
     * Current shortcode-level redirect target, if any.
     *
     * We keep this as a simple global for the current render call, rather than
     * trying to match contexts between Shortcodes and Buttons.
     *
     * @var string
     */
    private static $current_redirect_to = '';

    public static function init() {
        // Register on init so this plugin's registration overrides any prior registration from external add-ons.
        add_action(
            'init',
            function () {
                add_shortcode( 'ventraconnect_sl_social_login', [ __CLASS__, 'handle' ] );
            },
            20
        );

        // Let shortcode-level redirect_to (and context) flow into OAuth state extras.
        add_filter( 'ventraconnect_sl_oauth_state_extra', [ __CLASS__, 'filter_state_extra' ], 10, 3 );
    }

    /**
     * Render shortcode output.
     *
     * @param array $atts Shortcode attributes.
     * @return string
     */
    public static function handle( $atts = [] ) {
        $atts = shortcode_atts(
            [
                'providers'   => '',
                'context'     => 'shortcode',
                'redirect_to' => '',
                'show_labels' => 'true',
            ],
            $atts,
            'ventraconnect_sl_social_login'
        );

        $ctx = sanitize_key( (string) $atts['context'] );
        if ( '' === $ctx ) {
            $ctx = 'shortcode';
        }

        // Normalise selected providers.
        $selected = array_filter(
            array_map(
                'trim',
                explode( ',', (string) $atts['providers'] )
            )
        );

        if ( $selected && 1 === count( $selected ) && 'all' === strtolower( $selected[0] ) ) {
            // Treat "all" as no filter: use all active providers.
            $selected = [];
        }

        // Load global settings.
        $settings = (array) get_option( 'ventraconnect_sl_settings', [] );
        $enabled  = (array) ( $settings['providers'] ?? [] ); // free version stores list of active provider slugs.

        // If a subset is requested, intersect with enabled list.
        if ( ! empty( $selected ) ) {
            $sel_lc = array_map( 'strtolower', $selected );
            $enabled = array_values(
                array_filter(
                    $enabled,
                    function ( $slug ) use ( $sel_lc ) {
                        return in_array( strtolower( (string) $slug ), $sel_lc, true );
                    }
                )
            );
        }

        // Build override settings passed into Buttons renderer.
        $override              = $settings;
        $override['providers'] = $enabled;

        $show_labels = filter_var( $atts['show_labels'], FILTER_VALIDATE_BOOLEAN );
        if ( ! $show_labels ) {
            // Reuse existing compact style if labels are disabled.
            $override['button_style'] = 'compact';
        }

        // Store shortcode redirect override for this render so it can be injected into OAuth state.
        $redir = esc_url_raw( (string) $atts['redirect_to'] );
        if ( '' !== $redir ) {
            self::$current_redirect_to = $redir;
        }

        // Render buttons for this context.
        $buttons = new Buttons( $override );

        ob_start();
        $buttons->render( $ctx );
        $html = (string) ob_get_clean();

        // Cleanup global redirect so it doesn't leak into other flows in the same request.
        if ( '' !== $redir ) {
            self::$current_redirect_to = '';
        }

        // NOTE: We do NOT append redirect_to to provider URLs here.
        // Redirect handling is driven entirely by OAuth state for correctness and security.
        return $html;
    }

    /**
     * Inject shortcode-specific redirect_to and context into OAuth state extras.
     *
     * @param array|string $extras   Existing extras passed by the caller.
     * @param string       $provider Provider slug.
     * @param string       $context  Flow context (e.g. "shortcode", "woocommerce_login", etc.).
     * @return array
     */
    public static function filter_state_extra( $extras, string $provider, string $context ) {
        if ( ! is_array( $extras ) ) {
            $extras = [];
        }

        // Ensure context is present in state so callback can reconstruct flow.
        $ctx = sanitize_key( (string) $context );
        if ( '' !== $ctx ) {
            if ( empty( $extras['context'] ) ) {
                $extras['context'] = $ctx;
            }
            if ( empty( $extras['ventraconnect_sl_ctx'] ) ) {
                $extras['ventraconnect_sl_ctx'] = $ctx;
            }
        }

        // If the shortcode set a redirect_to for the current request, and
        // nothing else has already set redirect_to, inject it into state.
        if ( '' !== self::$current_redirect_to && empty( $extras['redirect_to'] ) ) {
            $extras['redirect_to'] = self::$current_redirect_to;
        }

        return $extras;
    }
}
