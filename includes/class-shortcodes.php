<?php
namespace VentraConnect\SocialLogin;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Free shortcode: [ventraconnect_sl_social_login]
 * Usage:
 *  - [ventraconnect_sl_social_login providers="all"]
 *  - [ventraconnect_sl_social_login providers="google,facebook"]
 *  - [ventraconnect_sl_social_login redirect_to="/my-account/"]
 */
class Shortcodes
{
    /**
     * Redirect target for the current shortcode render.
     *
     * @var string
     */
    protected static $current_redirect_to = '';

    public static function init()
    {
        // Register on init so Free overrides any prior registration from Pro.
        add_action(
            'init',
            function () {
                add_shortcode(
                    'ventraconnect_sl_social_login',
                    array(__CLASS__, 'handle')
                );

                add_filter(
                    'ventraconnect_sl_oauth_state_extra',
                    array(__CLASS__, 'filter_state_extra'),
                    10,
                    3
                );
            },
            20
        );
    }

    /**
     * Render shortcode output.
     */
    public static function handle($atts = [])
    {
        // If user is logged in, render a contextual identity message instead of buttons
        if (is_user_logged_in()) {
            $uid = get_current_user_id();
            $provider = '';
            if ($uid > 0 && class_exists(__NAMESPACE__ . '\\User_Links')) {
                $provider = (string) \VentraConnect\SocialLogin\Admin\Settings\Persistence::getUserMeta($uid, User_Links::META_PRIMARY, true, '');
                $provider = sanitize_key($provider);
            }
            if ('' !== $provider) {
                // Prefer Woo helper renderer if available for consistent visuals
                if (class_exists('\\VentraConnect\\SocialLogin\\Modules\\WooCommerce\\VCS_WC') && method_exists('\\VentraConnect\\SocialLogin\\Modules\\WooCommerce\\VCS_WC', 'render_logged_in_via_provider')) {
                    return \VentraConnect\SocialLogin\Modules\WooCommerce\VCS_WC::render_logged_in_via_provider($provider);
                }
                // Fallback: simple message with optional icon URL from Buttons icon resolver
                $icon_url = '';
                if (class_exists(__NAMESPACE__ . '\\Buttons')) {
                    $src = Buttons::resolve_icon_source($provider, 'compact', 'light');
                    if (is_array($src) && !empty($src['url'])) {
                        $icon_url = (string) $src['url'];
                    }
                }
                $name = ucfirst($provider);
                $img = $icon_url !== '' ? '<img src="' . esc_url($icon_url) . '" alt="' . esc_attr($name) . '" class="vcs-provider-icon" /> ' : '';
                return '<div class="vcs-logged-in-msg">' . $img . '<span>' . esc_html__("You're logged in via", 'ventraconnect-social-login') . ' <strong>' . esc_html($name) . '</strong>.</span></div>';
            }
            return '<div class="vcs-logged-in-msg"><span>' . esc_html__("You're logged in.", 'ventraconnect-social-login') . '</span></div>';
        }

        $atts = shortcode_atts(
            array(
                'providers' => '',
                'context' => 'login', // default to core login context for Free-safe behaviour
                'redirect_to' => '',
                'show_labels' => 'true',
            ),
            $atts,
            'ventraconnect_sl_social_login'
        );

        // Reset redirect override at the start of each render to avoid leakage between shortcodes.
        self::$current_redirect_to = '';

        // Normalize context for downstream integrations (e.g. learndash_login).
        $context = sanitize_key((string) $atts['context']);
        if ( 'login' === $context && function_exists( 'is_checkout' ) && is_checkout() ) {
            $context = 'checkout';
        } elseif ( 'login' === $context && function_exists( 'is_account_page' ) && is_account_page() ) {
            $context = 'wc_login';
        }
        $atts['context'] = $context;

        $selected = array_filter(array_map('trim', explode(',', (string) $atts['providers'])));
        if ($selected && count($selected) === 1 && strtolower($selected[0]) === 'all') {
            $selected = []; // treat as no filter: use all active providers
        }

        $settings = (array) \VentraConnect\SocialLogin\Admin\Settings\Persistence::getSettings();
        $enabled = (array) ($settings['providers'] ?? []); // free stores list of slugs
        // If a subset is requested, intersect with enabled list
        if (!empty($selected)) {
            $sel_lc = array_map('strtolower', $selected);
            $enabled = array_values(array_filter($enabled, function ($slug) use ($sel_lc) {
                return in_array(strtolower($slug), $sel_lc, true);
            }));
        }
        // Build override settings for Buttons renderer
        $override = $settings;
        $override['providers'] = $enabled;
        $show_labels = filter_var($atts['show_labels'], FILTER_VALIDATE_BOOLEAN);
        if (!$show_labels) {
            $override['button_style'] = 'compact';
        }
        $redirect_raw = esc_url_raw((string) $atts['redirect_to']);
        if ('' !== $redirect_raw) {
            self::$current_redirect_to = $redirect_raw;
        }

        $buttons = new Buttons($override);
        ob_start();

        // Surface core "new account blocked" error above shortcode-based login blocks.
        $code = '';
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only error code from URL for display; no state change occurs.
        if ( isset( $_GET['ventraconnect_sl_err'] ) ) {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Verified above; logic requires reading param for display.
            $code = sanitize_text_field( wp_unslash( (string) $_GET['ventraconnect_sl_err'] ) );
        }

        if ('core_new_account_blocked' === $code) {
            echo '<div class="notice notice-error ventraconnect-sl-message">';
            echo '<p>' . esc_html__(
                'You can’t create a new account with social login on this screen. Please register using the site’s sign-up form first, then sign in with your social account.',
                'ventraconnect-social-login'
            ) . '</p>';
            echo '</div>';
        }

        $buttons->render($atts['context']);
        $html = (string) ob_get_clean();

        // Always clear after rendering.
        self::$current_redirect_to = '';

        return $html;
    }

    /**
     * Inject shortcode-level redirect_to into OAuth state extras.
     *
     * @param array  $extras   Current state extras.
     * @param string $provider Provider slug.
     * @param string $context  Render context.
     * @return array
     */
    public static function filter_state_extra($extras, $provider, $context)
    { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter
        if (!is_array($extras)) {
            $extras = array();
        }
        if (!empty(self::$current_redirect_to) && empty($extras['redirect_to'])) {
            $extras['redirect_to'] = self::$current_redirect_to;
        }
        return $extras;
    }
}
