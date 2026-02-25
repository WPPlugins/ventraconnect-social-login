<?php
namespace VentraConnect\SocialLogin;

if ( ! defined( 'ABSPATH' ) ) { exit; }

class RedirectResolver {
    /**
     * Compute the final redirect URL after social login.
     *
     * @param int         $user_id  The logged-in user ID.
     * @param string|null $provider Provider slug (e.g. google, facebook).
     * @param array       $state    State data from OAuth callback.
     * @param array|null  $request  Optional $_REQUEST snapshot.
     * @return string Sanitized redirect URL.
     */
    public static function compute( $user_id, $provider = null, $state = [], $request = null ) {
        $user_id  = (int) $user_id;
        $provider = is_string( $provider ) ? sanitize_key( $provider ) : null;
        $state    = is_array( $state ) ? $state : [];
        $request  = is_array( $request ) ? $request : [];

        // Resolve flow context early to allow profile-specific handling.
        $flow_context = isset( $state['ventraconnect_sl_ctx'] )
            ? sanitize_key( (string) $state['ventraconnect_sl_ctx'] )
            : ( isset( $state['context'] ) ? sanitize_key( (string) $state['context'] ) : '' );

        if ( '' === $flow_context ) {
            $flow_context = 'global';
        }

        // Profile contexts: if a valid explicit return URL is provided in state,
        // prefer it over all other redirect rules and fallbacks.
        $profile_contexts = [ 'wc_account', 'lifterlms_account', 'wp_profile' ];
        if ( in_array( $flow_context, $profile_contexts, true ) && ! empty( $state['return'] ) ) {
            $candidate = esc_url_raw( (string) $state['return'] );
            if ( '' !== $candidate ) {
                $candidate = self::sanitize( $candidate );
                $candidate = wp_validate_redirect( $candidate, home_url( '/' ) );

                do_action(
                    'ventraconnect_sl_redirect_debug',
                    [
                        'user_id'  => $user_id,
                        'provider' => $provider,
                        'state'    => $state,
                        'redirect' => $candidate,
                    ]
                );

                return $candidate;
            }
        }

        // 1) Start with requested or same-page URL.
        $redirect = '';
        if ( ! empty( $state['redirect_to'] ) ) {
            $redirect = esc_url_raw( (string) $state['redirect_to'] );
        } elseif ( ! empty( $request['redirect_to'] ) ) {
            $redirect = esc_url_raw( (string) $request['redirect_to'] );
        }

        if ( '' === $redirect && ! empty( $state['return'] ) ) {
            $redirect = esc_url_raw( (string) $state['return'] );
        }

        // Apply "Default redirect URL" settings for generic flows.
        if ( class_exists( '\VentraConnect\SocialLogin\Admin\Settings\Persistence' ) ) {
            $settings         = \VentraConnect\SocialLogin\Admin\Settings\Persistence::getSettings();
            $default_login    = isset( $settings['redirect_default_login'] ) ? trim( (string) $settings['redirect_default_login'] ) : '';
            $default_register = isset( $settings['redirect_default_register'] ) ? trim( (string) $settings['redirect_default_register'] ) : '';
            $ctx              = (string) $flow_context;

            // Generic login contexts (core + shortcodes/widgets).
            $login_contexts    = [ 'wp_login', 'global', 'shortcode', 'widget', 'login_form' ];
            // Generic registration contexts (core + shortcodes/widgets).
            $register_contexts = [ 'wp_register', 'register', 'signup', 'shortcode_register', 'widget_register' ];

            // New: skip defaults for passwordless when override is enabled.
            $skip_defaults = false;

            if ( in_array( (string) $provider, [ 'magic_link', 'otp_email' ], true ) ) {
                $conf_key = ( 'magic_link' === $provider ) ? 'magic_link' : 'otp_email';
                $conf     = isset( $settings[ $conf_key ] ) && is_array( $settings[ $conf_key ] ) ? $settings[ $conf_key ] : [];

                if ( ! empty( $conf['redirect_override'] ) ) {
                    $skip_defaults = true;
                }
            }

            if ( ! $skip_defaults ) {
                // Registration flows: treat core wp_register as a strong override,
                // other register contexts as fallback-only.
                if ( in_array( $ctx, $register_contexts, true ) ) {
                    if ( 'wp_register' === $ctx ) {
                        // Core WP register form: enforce defaults.
                        if ( '' !== $default_register ) {
                            $redirect = esc_url_raw( $default_register );
                        } elseif ( '' !== $default_login ) {
                            $redirect = esc_url_raw( $default_login );
                        }
                    } else {
                        // Other register contexts: only apply defaults if no redirect was chosen yet.
                        if ( '' === $redirect ) {
                            if ( '' !== $default_register ) {
                                $redirect = esc_url_raw( $default_register );
                            } elseif ( '' !== $default_login ) {
                                $redirect = esc_url_raw( $default_login );
                            }
                        }
                    }
                } elseif ( '' !== $default_login && in_array( $ctx, $login_contexts, true ) ) {
                    // Generic login flows: default login URL always wins in these contexts.
                    $redirect = esc_url_raw( $default_login );
                }
            }
        }

        if ( '' === $redirect ) {
            if ( defined( 'DOING_AJAX' ) && DOING_AJAX ) {
                $referer = wp_get_referer();
                if ( $referer ) {
                    $redirect = esc_url_raw( $referer );
                } else {
                    $redirect = esc_url_raw( home_url( '/' ) );
                }
            } else {
                $redirect = self::current_url();
            }
        }

        // 2) Normalize & validate.
        $redirect = self::sanitize( $redirect );
        $redirect = wp_validate_redirect( $redirect, home_url( '/' ) );

        // 3) Let module filters (Woo, Comments, LMS, PMPro, Rules) override.
        // When available, prefer a flow-specific context from OAuth state.
        $redirect = apply_filters(
            'ventraconnect_sl_redirect_url',
            $redirect,
            $flow_context,
            $provider,
            $user_id
        );

        // 4) Final sanitize & validate again.
        $redirect = self::sanitize( $redirect );
        $redirect = wp_validate_redirect( $redirect, home_url( '/' ) );

        return $redirect;
    }

    /**
     * Shared redirect sanitizer for internal-only URLs.
     */
    public static function sanitize( $url ) {
        $url = is_string( $url ) ? $url : '';
        $url = trim( $url );

        // Allow admin-configured Default Redirect URLs (login/register) even when
        // they point to a different host (e.g. subdomain, different www variant).
        if ( class_exists( '\VentraConnect\SocialLogin\Admin\Settings\Persistence' ) ) {
            $settings         = \VentraConnect\SocialLogin\Admin\Settings\Persistence::getSettings();
            $default_login    = isset( $settings['redirect_default_login'] ) ? trim( (string) $settings['redirect_default_login'] ) : '';
            $default_register = isset( $settings['redirect_default_register'] ) ? trim( (string) $settings['redirect_default_register'] ) : '';

            if ( ( '' !== $default_login && $url === $default_login )
                || ( '' !== $default_register && $url === $default_register )
            ) {
                // Basic normalization only; skip strict same-host enforcement.
                return wp_sanitize_redirect( $url );
            }
        }

        // For all other URLs, normalize then enforce same-host rules.
        $url  = wp_sanitize_redirect( $url );
        $home = (string) wp_parse_url( home_url(), PHP_URL_HOST );
        $host = (string) wp_parse_url( (string) $url, PHP_URL_HOST );

        // Prevent external redirects: allow only same host (ignoring www) or relative URLs
        if ( $host ) {
            $h1 = ltrim( strtolower( $host ), '.' );
            $h2 = ltrim( strtolower( $home ), '.' );
            if ( 0 === strpos( $h1, 'www.' ) ) { $h1 = substr( $h1, 4 ); }
            if ( 0 === strpos( $h2, 'www.' ) ) { $h2 = substr( $h2, 4 ); }
            if ( $h1 !== $h2 ) {
                return home_url( '/' );
            }
        }

        // Block login traps
        $blocked = [ 'wp-login.php', 'action=login', 'reauth=1', 'interim-login=1' ];
        $hay = strtolower( (string) $url );
        foreach ( $blocked as $pattern ) {
            if ( false !== strpos( $hay, strtolower( (string) $pattern ) ) ) {
                return home_url( '/' );
            }
        }

        return $url;
    }

    /**
     * Best-effort current URL resolver for same-page redirects.
     */
    private static function current_url(): string {
        $host = isset( $_SERVER['HTTP_HOST'] ) ? sanitize_text_field( wp_unslash( (string) $_SERVER['HTTP_HOST'] ) ) : '';
        $uri  = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( (string) $_SERVER['REQUEST_URI'] ) ) : '';
        if ( '' === $host || '' === $uri ) {
            return esc_url_raw( home_url( '/' ) );
        }
        $scheme = is_ssl() ? 'https://' : 'http://';
        return esc_url_raw( $scheme . $host . $uri );
    }

    /**
     * Final safety net: enforce global default redirect URLs for generic
     * login/registration contexts after all other filters have run.
     *
     * @param string $redirect     Current redirect URL.
     * @param string $flow_context Context string (e.g. wp_login, wp_register, shortcode).
     * @param string $provider     Provider slug.
     * @param int    $user_id      User ID.
     * @return string Enforced redirect URL.
     */
    public static function enforce_default_redirects( $redirect, $flow_context, $provider, $user_id ) {
        // Allow callers (e.g. Pro module) to skip default enforcement entirely.
        if ( apply_filters(
            'ventraconnect_sl_skip_enforce_defaults',
            false,
            $provider,
            $flow_context,
            [],
            [],
            $redirect
        ) ) {
            return $redirect;
        }

        // When passwordless redirect override is enabled for Magic Link or OTP,
        // respect the computed override and skip enforcing generic defaults.
        if ( class_exists( '\VentraConnect\SocialLogin\Admin\Settings\Persistence' ) ) {
            $settings = \VentraConnect\SocialLogin\Admin\Settings\Persistence::getSettings();

            if ( 'otp_email' === $provider ) {
                $otp_conf = isset( $settings['otp_email'] ) && is_array( $settings['otp_email'] ) ? $settings['otp_email'] : array();
                if ( ! empty( $otp_conf['redirect_override'] ) ) {
                    return $redirect;
                }
            } elseif ( 'magic_link' === $provider ) {
                $ml_conf = isset( $settings['magic_link'] ) && is_array( $settings['magic_link'] ) ? $settings['magic_link'] : array();
                if ( ! empty( $ml_conf['redirect_override'] ) ) {
                    return $redirect;
                }
            }
        }

        if ( ! class_exists( '\VentraConnect\SocialLogin\Admin\Settings\Persistence' ) ) {
            return $redirect;
        }

        $settings         = \VentraConnect\SocialLogin\Admin\Settings\Persistence::getSettings();
        $default_login    = isset( $settings['redirect_default_login'] ) ? trim( (string) $settings['redirect_default_login'] ) : '';
        $default_register = isset( $settings['redirect_default_register'] ) ? trim( (string) $settings['redirect_default_register'] ) : '';
        $ctx              = (string) $flow_context;

        // Generic login contexts (core + shortcodes/widgets).
        $login_contexts    = [ 'wp_login', 'global', 'shortcode', 'widget', 'login_form' ];
        // Generic registration contexts (core + shortcodes/widgets).
        $register_contexts = [ 'wp_register', 'register', 'signup', 'shortcode_register', 'widget_register' ];

        // Registration flows.
        if ( in_array( $ctx, $register_contexts, true ) ) {
            if ( 'wp_register' === $ctx ) {
                // Core WP register form: strong override.
                if ( '' !== $default_register ) {
                    $redirect = esc_url_raw( $default_register );
                } elseif ( '' !== $default_login ) {
                    $redirect = esc_url_raw( $default_login );
                }
            } else {
                // Other register contexts: only apply defaults if redirect is empty.
                if ( '' === (string) $redirect ) {
                    if ( '' !== $default_register ) {
                        $redirect = esc_url_raw( $default_register );
                    } elseif ( '' !== $default_login ) {
                        $redirect = esc_url_raw( $default_login );
                    }
                }
            }
        } elseif ( in_array( $ctx, $login_contexts, true ) && '' !== $default_login ) {
            // Generic login flows: default login URL always wins in these contexts.
            $redirect = esc_url_raw( $default_login );
        }

        return $redirect;
    }
}

add_filter(
    'ventraconnect_sl_redirect_url',
    [ '\VentraConnect\SocialLogin\RedirectResolver', 'enforce_default_redirects' ],
    9999,
    4
);
