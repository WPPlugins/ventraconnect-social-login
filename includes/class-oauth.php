<?php
namespace VentraConnect\SocialLogin;

if ( ! defined( 'ABSPATH' ) ) { exit; }

use VentraConnect\SocialLogin\Providers\Abstract_Provider;
use VentraConnect\SocialLogin\Providers\Google;
use VentraConnect\SocialLogin\Providers\Facebook;
use VentraConnect\SocialLogin\Providers\Generic;
use VentraConnect\SocialLogin\Providers\Line;
use VentraConnect\SocialLogin\Providers\Twitch;
use VentraConnect\SocialLogin\Providers\Reddit;

/**
 * Common OAuth helpers and AJAX callbacks.
 */
class OAuth {
    /**
     * Tracks the most recent state verification error for debugging.
     *
     * @var array
     */
    private static $last_state_error = array(
        'code'    => '',
        'message' => '',
        'context' => array(),
    );

    /**
     * Ensure core provider classes are loaded even if the autoloader fails.
     */
    private static function ensure_providers_loaded(): void {
        // If key provider classes already exist, assume autoloading is working.
        if (
            class_exists( \VentraConnect\SocialLogin\Providers\Facebook::class )
            && class_exists( \VentraConnect\SocialLogin\Providers\Google::class )
        ) {
            return;
        }

        $dir   = __DIR__ . '/providers/';
        $files = array(
            'abstract-provider.php',
            'capabilities.php',
            'normalizer.php',
            'registry.php',
            'class-provider-facebook.php',
            'class-provider-google.php',
            'class-provider-generic.php',
            'class-provider-line.php',
            'class-provider-reddit.php',
            'class-provider-tiktok.php',
            'class-provider-twitch.php',
            'class-provider-twitter.php',
        );

        foreach ( $files as $file ) {
            $path = $dir . $file;
            if ( file_exists( $path ) ) {
                require_once $path;
            }
        }
    }

    /**
     * Store the most recent state verification error.
     */
    private static function set_last_state_error( string $code = '', string $message = '', array $context = array() ): void {
        self::$last_state_error = array(
            'code'    => $code,
            'message' => $message,
            'context' => $context,
        );
    }

    /**
     * Retrieve the last state verification error.
     */
    public static function get_last_state_error(): array {
        return self::$last_state_error;
    }

    /**
     * Write a debug log entry when debug mode is enabled.
     */
    private static function log_debug( bool $enabled, string $message, array $context = array() ): void {
        if ( ! $enabled ) {
            return;
        }
        $prefix = '[VentraConnect SL] ';
        if ( ! empty( $context ) ) {
            $json = wp_json_encode( $context );
            if ( $json ) {
                $message .= ' ' . $json;
            }
        }
        error_log( $prefix . $message ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
    }

    /**
     * Determine whether debug logging is enabled.
     */
    private static function is_debug_enabled(): bool {
        $settings = (array) get_option( 'ventraconnect_sl_settings', [] );
        return ! empty( $settings['debug_mode'] );
    }

    /**
     * Register AJAX routes for OAuth callback.
     */
    public static function register_ajax_routes() {
        add_action( 'wp_ajax_nopriv_ventraconnect_sl_oauth_callback', [ __CLASS__, 'handle_callback' ] );
        add_action( 'wp_ajax_ventraconnect_sl_oauth_callback', [ __CLASS__, 'handle_callback' ] );
        // Allow safe redirects across www/non-www variants of the site's host.
        add_filter( 'allowed_redirect_hosts', [ __CLASS__, 'allowed_redirect_hosts' ] );
        add_action( 'rest_api_init', [ __CLASS__, 'register_rest_routes' ] );
    }

    /**
     * Build provider instance by slug.
     */
    public static function provider( $slug ) {
        self::ensure_providers_loaded();

        $all = (array) get_option( 'ventraconnect_sl_provider_creds', [] );
        if ( empty( $all ) ) {
            // Back-compat: read from settings if not yet migrated
            $settings = (array) get_option( 'ventraconnect_sl_settings', [] );
            $all = (array) ( $settings['provider_creds'] ?? [] );
        }
        $creds = $all[ $slug ] ?? [];
        switch ( $slug ) {
            case 'google':
                return new Google( $creds['client_id'] ?? '', $creds['client_secret'] ?? '' );
            case 'facebook':
                return new Facebook( $creds['client_id'] ?? '', $creds['client_secret'] ?? '' );
            case 'github':
                return new Generic( 'github', 'GitHub', $creds['client_id'] ?? '', $creds['client_secret'] ?? '', 'https://github.com/login/oauth/authorize', 'https://github.com/login/oauth/access_token', 'https://api.github.com/user', [ 'read:user', 'user:email' ], function( $d ){
                    $email = $d['email'] ?? '';
                    return [ 'id' => (string)($d['id'] ?? ''), 'email' => (string)$email, 'name' => (string)($d['name'] ?? ($d['login'] ?? '')), 'avatar' => (string)($d['avatar_url'] ?? ''), 'raw' => $d ];
                } );
            case 'microsoft':
                return new Generic( 'microsoft', 'Microsoft', $creds['client_id'] ?? '', $creds['client_secret'] ?? '', 'https://login.microsoftonline.com/common/oauth2/v2.0/authorize', 'https://login.microsoftonline.com/common/oauth2/v2.0/token', 'https://graph.microsoft.com/oidc/userinfo', [ 'openid','email','profile','User.Read','offline_access' ] );
            case 'linkedin':
                // Use LinkedIn OpenID Connect userinfo endpoint for simpler profile mapping.
                return new Generic( 'linkedin', 'LinkedIn', $creds['client_id'] ?? '', $creds['client_secret'] ?? '', 'https://www.linkedin.com/oauth/v2/authorization', 'https://www.linkedin.com/oauth/v2/accessToken', 'https://api.linkedin.com/v2/userinfo', [ 'openid','email','profile' ] );
            case 'slack':
                $auth_params = [];
                if ( ! empty( $creds['team'] ) ) {
                    $auth_params['team'] = $creds['team'];
                }
                return new Generic( 'slack', 'Slack', $creds['client_id'] ?? '', $creds['client_secret'] ?? '', 'https://slack.com/openid/connect/authorize', 'https://slack.com/api/openid.connect.token', 'https://slack.com/api/openid.connect.userInfo', [ 'openid','email','profile' ], null, $auth_params );
            case 'amazon':
                return new Generic( 'amazon', 'Amazon', $creds['client_id'] ?? '', $creds['client_secret'] ?? '', 'https://www.amazon.com/ap/oa', 'https://api.amazon.com/auth/o2/token', 'https://api.amazon.com/user/profile', [ 'profile' ] );
            case 'yahoo':
                return new Generic( 'yahoo', 'Yahoo', $creds['client_id'] ?? '', $creds['client_secret'] ?? '', 'https://api.login.yahoo.com/oauth2/request_auth', 'https://api.login.yahoo.com/oauth2/get_token', 'https://api.login.yahoo.com/openid/v1/userinfo', [ 'openid','email','profile' ] );
            case 'wordpress':
                return new Generic( 'wordpress', 'WordPress.com', $creds['client_id'] ?? '', $creds['client_secret'] ?? '', 'https://public-api.wordpress.com/oauth2/authorize', 'https://public-api.wordpress.com/oauth2/token', 'https://public-api.wordpress.com/rest/v1/me', [ 'global' ] );
            case 'discord':
                return new Generic( 'discord', 'Discord', $creds['client_id'] ?? '', $creds['client_secret'] ?? '', 'https://discord.com/api/oauth2/authorize', 'https://discord.com/api/oauth2/token', 'https://discord.com/api/users/@me', [ 'identify','email' ] );
            case 'spotify':
                return new Generic( 'spotify', 'Spotify', $creds['client_id'] ?? '', $creds['client_secret'] ?? '', 'https://accounts.spotify.com/authorize', 'https://accounts.spotify.com/api/token', 'https://api.spotify.com/v1/me', [ 'user-read-email' ] );
            case 'line':
                return new Line( $creds['client_id'] ?? '', $creds['client_secret'] ?? '' );
            case 'twitch':
                return new Twitch( $creds['client_id'] ?? '', $creds['client_secret'] ?? '' );
            case 'reddit':
                return new Reddit( $creds['client_id'] ?? '', $creds['client_secret'] ?? '' );
            case 'twitter':
                return new \VentraConnect\SocialLogin\Providers\Twitter( $creds['client_id'] ?? '', $creds['client_secret'] ?? '' );
            case 'tiktok':
                return new \VentraConnect\SocialLogin\Providers\TikTok( $creds['client_id'] ?? '', $creds['client_secret'] ?? '' );
            default:
                return null;
        }
    }

    /**
     * Generate and store state.
     */
    public static function generate_state( $provider, $extra = array() ) {
        $provider = sanitize_key( (string) $provider );
        $payload  = array(
            'provider' => $provider,
            'user'     => get_current_user_id(),
            'issued'   => time(),
        );
        if ( is_array( $extra ) && ! empty( $extra ) ) {
            $payload = array_merge( $payload, $extra );
        }
        if ( defined( 'VENTRACONNECT_PRO' ) && VENTRACONNECT_PRO && function_exists( '\VentraConnect\SocialLogin\Auth\ventraconnect_sl_build_signed_state' ) ) {
            return \VentraConnect\SocialLogin\Auth\ventraconnect_sl_build_signed_state( $payload );
        }
        $nonce = wp_generate_uuid4();
        $hash  = wp_hash( $nonce . '|' . $provider . '|' . (int) is_user_logged_in() );
        $state_nonce = wp_create_nonce( 'ventraconnect_sl_state_' . $provider );
        $data  = array_merge(
            array(
                'nonce'       => $nonce,
                'provider'    => $provider,
                'time'        => time(),
                'state_nonce' => $state_nonce,
            ),
            is_array( $extra ) ? $extra : []
        );
        set_transient( 'ventraconnect_sl_state_' . $hash, $data, MINUTE_IN_SECONDS * 10 );
        self::log_debug(
            self::is_debug_enabled(),
            'Generated OAuth state.',
            array(
                'provider' => $provider,
                'state'    => substr( $hash, 0, 16 ),
                'popup'    => ! empty( $data['ventraconnect_sl_popup'] ) ? 1 : 0,
                'context'  => isset( $data['context'] ) ? $data['context'] : '',
            )
        );
        if ( 'microsoft' === $provider ) {
            return self::build_state_envelope( $provider, $hash );
        }
        return $hash;
    }

    /**
     * Verify state.
     */
    public static function verify_state( $state, $provider ) {
        self::set_last_state_error();
        $provider = sanitize_key( (string) $provider );
        if ( '' === (string) $state ) {
            self::set_last_state_error( 'missing_state', 'Empty state parameter.', array( 'provider' => $provider ) );
            return false;
        }

        $envelope = self::parse_state_envelope( $state );
        if ( $envelope['is_envelope'] ) {
            $nonce            = $envelope['nonce'];
            $envelope_provider = $envelope['provider'];
            if ( $envelope_provider ) {
                if ( $provider && $provider !== $envelope_provider ) {
                    self::set_last_state_error(
                        'provider_mismatch_envelope',
                        'Provider mismatch inside state envelope.',
                        array(
                            'expected' => $provider,
                            'state'    => $envelope_provider,
                        )
                    );
                    return false;
                }
                if ( ! $provider ) {
                    $provider = $envelope_provider;
                }
            }
            if ( ! $nonce ) {
                self::set_last_state_error( 'missing_envelope_nonce', 'State envelope missing nonce.', array( 'provider' => $provider ) );
                return false;
            }
            $data = get_transient( 'ventraconnect_sl_state_' . $nonce );
            if ( empty( $data ) ) {
                self::set_last_state_error( 'transient_not_found', 'State transient not found for envelope nonce.', array( 'provider' => $provider ) );
                return false;
            }
            $state_provider = sanitize_key( $provider ?: ( $data['provider'] ?? '' ) );
            if ( ! $state_provider ) {
                self::set_last_state_error( 'missing_state_provider', 'State transient missing provider.', array( 'provider' => $provider ) );
                return false;
            }
            if ( ! empty( $provider ) && $state_provider !== $provider ) {
                self::set_last_state_error(
                    'provider_mismatch_transient',
                    'State transient provider mismatch.',
                    array(
                        'expected' => $provider,
                        'state'    => $state_provider,
                    )
                );
                return false;
            }
            // Verify nonce when possible, but do not hard-fail in cases where
            // login state changed between generation and callback (e.g. popup
            // flows that re-enter after auth cookies are set). The existence of
            // the unguessable transient key already provides CSRF protection.
            $state_nonce = isset( $data['state_nonce'] ) ? $data['state_nonce'] : '';
            $nonce_ok = false;
            if ( $state_nonce ) {
                $nonce_ok = (bool) wp_verify_nonce( $state_nonce, 'ventraconnect_sl_state_' . $state_provider );
            }
            $provider = $state_provider;
            // Defer deletion until after successful auth handling to avoid
            // race conditions in popup flows that may re-enter the callback.
            // Attach the nonce key so the caller can clean up.
            if ( is_array( $data ) ) { $data['__nonce_key'] = $nonce; }
            // Proceed even if nonce validation failed; the transient lookup
            // itself uses a strong random key and short TTL.
            return $data;
        }

        if ( defined( 'VENTRACONNECT_PRO' ) && VENTRACONNECT_PRO && function_exists( '\VentraConnect\SocialLogin\Auth\ventraconnect_sl_parse_and_verify_state' ) ) {
            $data = \VentraConnect\SocialLogin\Auth\ventraconnect_sl_parse_and_verify_state( (string) $state );
            if ( empty( $data ) ) {
                self::set_last_state_error( 'pro_state_invalid', 'Pro state verification failed.', array( 'provider' => $provider ) );
                return false;
            }
            if ( isset( $data['provider'] ) && $provider && $data['provider'] !== $provider ) {
                self::set_last_state_error(
                    'provider_mismatch_transient',
                    'State transient provider mismatch.',
                    array(
                        'expected' => $provider,
                        'state'    => $data['provider'],
                    )
                );
                return false;
            }
            return $data;
        }

        $data = get_transient( 'ventraconnect_sl_state_' . $state );
        if ( empty( $data ) ) {
            self::set_last_state_error( 'transient_not_found', 'State transient not found.', array( 'provider' => $provider ) );
            return false;
        }
        $state_provider = sanitize_key( $data['provider'] ?? '' );
        if ( ! $state_provider ) {
            self::set_last_state_error( 'missing_state_provider', 'State transient missing provider.', array( 'provider' => $provider ) );
            return false;
        }
        $valid = ( ! $provider || $state_provider === $provider );
        // Soft-check the nonce; do not hard-fail if it doesn't verify due to
        // user state changes between generation and callback in popup flows.
        // phpcs:disable WordPress.Security.NonceVerification.Missing
        $state_nonce = isset( $data['state_nonce'] ) ? $data['state_nonce'] : '';
        if ( $state_nonce ) {
            $nonce_ok = (bool) wp_verify_nonce( $state_nonce, 'ventraconnect_sl_state_' . $state_provider );
            // Continue regardless; the transient key is already unguessable.
        }
        if ( $valid ) {
            // Defer deletion until after successful auth handling to avoid
            // race conditions in popup flows that may re-enter the callback.
            if ( is_array( $data ) ) { $data['__nonce_key'] = (string) $state; }
            // phpcs:enable WordPress.Security.NonceVerification.Missing
            return $data;
        }
        self::set_last_state_error(
            'provider_mismatch_transient',
            'State transient provider mismatch.',
            array(
                'expected' => $provider,
                'state'    => $state_provider,
            )
        );
        return false;
    }

    private static function build_state_envelope( string $provider, string $nonce ): string {
        $payload = array(
            'provider' => $provider,
            'action'   => 'ventraconnect_sl_oauth_callback',
            'nonce'    => $nonce,
        );
        $json = wp_json_encode( $payload );
        if ( ! is_string( $json ) || '' === $json ) {
            return $nonce;
        }
        return rtrim( strtr( base64_encode( $json ), '+/', '-_' ), '=' );
    }

    private static function parse_state_envelope( string $state ): array {
        $result = array(
            'is_envelope' => false,
            'nonce'       => '',
            'provider'    => '',
            'action'      => '',
        );
        if ( '' === (string) $state ) {
            return $result;
        }
        $padded = strtr( (string) $state, '-_', '+/' );
        $remainder = strlen( $padded ) % 4;
        if ( $remainder ) {
            $padded .= str_repeat( '=', 4 - $remainder );
        }
        $decoded = base64_decode( $padded, true );
        if ( false === $decoded ) {
            return $result;
        }
        $data = json_decode( $decoded, true );
        if ( ! is_array( $data ) || empty( $data['nonce'] ) ) {
            return $result;
        }
        $result['is_envelope'] = true;
        $result['nonce']       = (string) $data['nonce'];
        $result['provider']    = isset( $data['provider'] ) ? sanitize_key( $data['provider'] ) : '';
        $result['action']      = isset( $data['action'] ) ? (string) $data['action'] : '';
        $result['raw']         = $data;
        return $result;
    }

      /**
       * Get redirect URI for provider.
       */
      public static function redirect_uri( $provider ) {
          $provider = sanitize_key( (string) $provider );
          $rest_capable = array( 'microsoft', 'tiktok' );
          if ( in_array( $provider, $rest_capable, true ) ) {
              $rest = rest_url( 'ventraconnect_sl/v1/oauth/' . $provider );
              if ( $rest ) {
                  return $rest;
              }
             if ( 'microsoft' === $provider ) {
                  // Fallback for environments without REST; maintain legacy behaviour.
                 return self::get_callback_url( 'microsoft' );
              }
          }
          return self::get_callback_url( $provider );
      }

      /**
       * Build admin-ajax callback URL for a provider.
       *
       * @param string $provider
       *
       * @return string
       */
      private static function get_callback_url( $provider ) {
          $provider = sanitize_key( (string) $provider );
          $base     = admin_url( 'admin-ajax.php' );

          return add_query_arg(
              array(
                  'action'   => 'ventraconnect_sl_oauth_callback',
                  'provider' => rawurlencode( $provider ),
              ),
              $base
          );
      }

    public static function register_rest_routes() {
        register_rest_route(
            'ventraconnect_sl/v1',
            '/oauth/(?P<provider>[a-z0-9_-]+)',
            array(
                'methods'             => array( \WP_REST_Server::READABLE, \WP_REST_Server::CREATABLE ),
                'callback'            => [ __CLASS__, 'rest_callback' ],
                'permission_callback' => '__return_true',
            )
        );
    }

    public static function rest_callback( \WP_REST_Request $request ) {
        $provider = sanitize_key( $request->get_param( 'provider' ) );
        $method = $request->get_method();
        if ( $provider ) {
            $_REQUEST['provider'] = $provider;
            $_GET['provider']     = $provider;
            if ( 'GET' !== $method ) {
                $_POST['provider'] = $provider;
            }
        }
        $params = $request->get_params();
        foreach ( $params as $key => $value ) {
            if ( 'provider' === $key || ! is_scalar( $value ) ) {
                continue;
            }
            $value = (string) $value;
            $_REQUEST[ $key ] = $value;
            if ( 'GET' === $method ) {
                $_GET[ $key ] = $value;
            } else {
                $_POST[ $key ] = $value;
            }
        }
        // Avoid direct superglobal read; rely on local $provider from REST route param.
        if ( empty( $provider ) && ! empty( $params['state'] ) ) {
            $envelope = self::parse_state_envelope( (string) $params['state'] );
            if ( ! empty( $envelope['provider'] ) ) {
                $provider = $envelope['provider'];
                $_REQUEST['provider'] = $provider;
                $_GET['provider']     = $provider;
                if ( 'GET' !== $method ) {
                    $_POST['provider'] = $provider;
                }
            }
        }
        self::handle_callback();
        return rest_ensure_response( array( 'handled' => true ) );
    }

    /**
     * Handle OAuth callback.
     *
     * Note: This callback relies on signed OAuth `state` (with a WordPress
     * nonce stored in a transient) for CSRF protection instead of per‑request
     * nonces on superglobals, so nonce verification sniffs are disabled here.
     */
    // phpcs:disable WordPress.Security.NonceVerification.Missing
    public static function handle_callback() {
        $settings = (array) get_option( 'ventraconnect_sl_settings', [] );
        $debug    = ! empty( $settings['debug_mode'] );
    // Accept params from GET or POST (some providers return form_post)
    // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.NonceVerification.Recommended
    $provider = isset( $_REQUEST['provider'] ) ? sanitize_key( wp_unslash( $_REQUEST['provider'] ) ) : '';
    // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.NonceVerification.Recommended
    $state    = isset( $_REQUEST['state'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['state'] ) ) : '';
    // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.NonceVerification.Recommended
    $error    = isset( $_REQUEST['error'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['error'] ) ) : '';

        // OAuth GET callback: use 'state' instead of nonce; verified below.
        // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.NonceVerification.Recommended
        $code = sanitize_text_field( wp_unslash( $_GET['code'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- OAuth callback relies on signed state for CSRF protection.
        // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.NonceVerification.Recommended
        $state_cb = sanitize_text_field( wp_unslash( $_GET['state'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- OAuth callback relies on signed state for CSRF protection.
    // Prepare sanitized request context
    // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
    $redir_raw   = wp_unslash( $_REQUEST['redirect_to'] ?? '' );
        $redirect_to = esc_url_raw( is_string( $redir_raw ) ? $redir_raw : '' );
        // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.NonceVerification.Recommended
        $request_uri = sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ) );
        $ref = wp_get_referer();
        if ( ! $ref ) {
            // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.NonceVerification.Recommended
            $ref = esc_url_raw( wp_unslash( $_SERVER['HTTP_REFERER'] ?? '' ) );
        }
    // Also accept form_post code
    // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.NonceVerification.Recommended
    $code_post = isset( $_POST['code'] ) ? sanitize_text_field( wp_unslash( $_POST['code'] ) ) : '';

        if ( empty( $state ) && ! empty( $state_cb ) ) {
            $state = $state_cb;
        }
        $state_envelope = self::parse_state_envelope( $state );
        self::log_debug(
            $debug,
            'OAuth callback received.',
            array(
                'provider' => $provider,
                'state'    => (string) ( $state ? substr( $state, 0, 16 ) : '' ),
                'popup'    => ! empty( $state_envelope['action'] ) ? 1 : 0,
                'request'  => $request_uri,
            )
        );
        if ( empty( $provider ) && ! empty( $state_envelope['provider'] ) ) {
            $provider = $state_envelope['provider'];
            // phpcs:ignore WordPress.Security.NonceVerification.Missing -- OAuth callback uses signed state with WP nonce; propagating sanitized provider slug for downstream hooks.
            $_REQUEST['provider'] = $provider;
            // phpcs:ignore WordPress.Security.NonceVerification.Missing -- OAuth callback relies on verified state/nonce; propagating sanitized provider for legacy consumers.
            $_GET['provider'] = $provider;
        }
        if ( empty( $provider ) ) {
            wp_die( esc_html__( 'Invalid request.', 'ventraconnect-social-login' ) );
        }
        // Verify state before using code
        $state_data = self::verify_state( $state, $provider );
        if ( ! $state_data ) {
            $state_error = self::get_last_state_error();
            $log_context = array(
                'provider' => $provider,
                'state'    => (string) ( $state ? substr( $state, 0, 16 ) : '' ),
                'error'    => $state_error,
                'request'  => $request_uri,
                'popup'    => ! empty( $state_envelope['action'] ) ? 1 : 0,
            );
            self::log_debug( $debug, 'State verification failed. Falling back to popup bridge.', $log_context );
            // Graceful handling: if we're already logged in (likely a duplicate
            // callback in popup flow) or we have a redirect hint, send the
            // opener a redirect and close the popup instead of erroring.
            $redirect_to_cb = $redirect_to;
            if ( ! $redirect_to_cb ) {
                $ref_cb = $ref;
                if ( ! $ref_cb ) {
                    $ref_cb = esc_url_raw( wp_unslash( $_SERVER['HTTP_REFERER'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.NonceVerification.Recommended
                }
                $redirect_to_cb = $ref_cb ?: admin_url();
            }
            $final_redirect_cb = wp_validate_redirect( $redirect_to_cb, admin_url() );

            nocache_headers();
            header( 'Content-Type: text/html; charset=' . get_bloginfo( 'charset' ) );
            $payload_cb      = [ 'type' => 'ventraconnect_sl_oauth_result', 'success' => true, 'redirect' => $final_redirect_cb ];
            $payload_json_cb = wp_json_encode( $payload_cb );
            $redirect_js_cb  = wp_json_encode( $final_redirect_cb );
            $handle_cb       = 'ventraconnect_sl_oauth_callback_grace';
            if ( ! wp_script_is( $handle_cb, 'registered' ) ) {
                wp_register_script( $handle_cb, '', [], VENTRACONNECT_SL_VERSION, true );
            }
            /* phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped */
            wp_add_inline_script( $handle_cb, '(function(){var r=' . $redirect_js_cb . ';try{var p=' . $payload_json_cb . ';if(window.opener && !window.opener.closed){try{window.opener.postMessage(p,"*");}catch(e){} try{if(p&&p.redirect){window.opener.location.replace(p.redirect);} }catch(e){}}}catch(e){} try{window.close();}catch(e){} setTimeout(function(){ try{window.location.replace(r);}catch(e){ try{window.location.href=r;}catch(e){} }},120);}());' );
            echo '<!DOCTYPE html><html><head><meta charset="' . esc_attr( get_bloginfo( 'charset' ) ) . '"><title>Authenticating…</title>';
            wp_print_scripts( $handle_cb );
            echo '</head><body><noscript><a href="' . esc_url( $final_redirect_cb ) . '">Continue</a></noscript></body></html>';
            exit;
        }
        $state_nonce_key = is_array( $state_data ) && isset( $state_data['__nonce_key'] ) ? (string) $state_data['__nonce_key'] : '';
        $provider = sanitize_key( $provider );
        if ( '' === $provider ) {
            wp_die( esc_html__( 'Invalid request.', 'ventraconnect-social-login' ) );
        }
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Provider slug validated via OAuth state nonce; exposed for downstream integrations.
        $_REQUEST['provider'] = $provider;
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Provider slug validated via OAuth state nonce; exposed for downstream integrations.
        $_GET['provider']     = $provider;
        if ( isset( $_POST['provider'] ) ) {
            $_POST['provider'] = $provider;
        }
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- OAuth state already verified; exposing sanitized state for downstream hooks.
        $_REQUEST['state'] = $state;
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- OAuth state already verified; exposing sanitized state for downstream hooks.
        $_GET['state']     = $state;
        if ( isset( $_POST['state'] ) ) {
            $_POST['state'] = $state;
        }
        $is_verify     = ! empty( $state_data['verify'] );
        $return_to     = isset( $state_data['return'] ) ? esc_url_raw( $state_data['return'] ) : '';
        $flow_context  = isset( $state_data['context'] ) ? sanitize_key( $state_data['context'] ) : '';
        $popup_mode    = ! empty( $state_data['ventraconnect_sl_popup'] );
        if ( '' === $flow_context && ! empty( $state_data['ventraconnect_sl_ctx'] ) ) {
            $flow_context = sanitize_key( $state_data['ventraconnect_sl_ctx'] );
        }
        self::log_debug(
            $debug,
            'State verification succeeded.',
            array(
                'provider' => $provider,
                'state'    => substr( $state, 0, 16 ),
                'popup'    => $popup_mode ? 1 : 0,
                'context'  => $flow_context,
            )
        );
        // Support both 'redirect_to' (current convention) and legacy 'redirect' keys from state extras
        $state_redirect = '';
        if ( isset( $state_data['redirect_to'] ) && is_string( $state_data['redirect_to'] ) ) {
            $state_redirect = esc_url_raw( $state_data['redirect_to'] );
        } elseif ( isset( $state_data['redirect'] ) && is_string( $state_data['redirect'] ) ) {
            $state_redirect = esc_url_raw( $state_data['redirect'] );
        }
        if ( $state_redirect && empty( $redirect_to ) ) {
            // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Redirect target originates from signed state payload; stored for downstream consumers.
            $_REQUEST['redirect_to'] = $state_redirect;
        }
        if ( '' !== $flow_context ) {
            // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Context slug validated via state nonce; exposed for WooCommerce rules.
            $_REQUEST['ventraconnect_sl_ctx'] = $flow_context;
        }
        if ( ! empty( $state_data['ctx_sig'] ) ) {
            // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Context signature provided via signed state; stored to be verified downstream.
            $_REQUEST['_ventraconnect_sl_ctx_sig'] = sanitize_text_field( (string) $state_data['ctx_sig'] );
        }

        if ( ! empty( $error ) ) {
            if ( $is_verify ) {
                if ( $state_nonce_key && ! $popup_mode ) { delete_transient( 'ventraconnect_sl_state_' . $state_nonce_key ); }
                set_transient( 'ventraconnect_sl_admin_notice', array( 'type' => 'error', 'message' => sprintf(
                    /* translators: 1: Provider label, 2: Error message. */
                    __( 'Verification failed for %1$s: %2$s', 'ventraconnect-social-login' ),
                    ucfirst( $provider ),
                    $error
                ) ), MINUTE_IN_SECONDS * 2 );
                if ( ! empty( $return_to ) ) { wp_safe_redirect( $return_to ); } else { wp_safe_redirect( admin_url() ); }
                exit;
            }
            if ( $state_nonce_key && ! $popup_mode ) { delete_transient( 'ventraconnect_sl_state_' . $state_nonce_key ); }
            wp_die( esc_html__( 'Authorization error: ', 'ventraconnect-social-login' ) . esc_html( $error ) );
        }

        $prov = self::provider( $provider );
        if ( ! $prov ) {
            wp_die( esc_html__( 'Unknown provider.', 'ventraconnect-social-login' ) );
        }
        $redirect_uri = self::redirect_uri( $provider );
        $code_to_use  = '' !== $code ? $code : $code_post;
        if ( $prov instanceof \VentraConnect\SocialLogin\Providers\Twitter ) {
            $token = $prov->exchange_code_for_token( $code_to_use, $redirect_uri, $state );
        } else {
            $token = $prov->exchange_code_for_token( $code_to_use, $redirect_uri );
        }
        if ( is_wp_error( $token ) ) {
            if ( $is_verify ) {
                if ( $state_nonce_key && ! $popup_mode ) { delete_transient( 'ventraconnect_sl_state_' . $state_nonce_key ); }
                set_transient( 'ventraconnect_sl_admin_notice', array( 'type' => 'error', 'message' => $token->get_error_message() ), MINUTE_IN_SECONDS * 2 );
                if ( ! empty( $return_to ) ) { wp_safe_redirect( $return_to ); } else { wp_safe_redirect( admin_url() ); }
                exit;
            }
            if ( $state_nonce_key && ! $popup_mode ) { delete_transient( 'ventraconnect_sl_state_' . $state_nonce_key ); }
            wp_die( esc_html( $token->get_error_message() ) );
        }
        if ( 'tiktok' === $provider ) {
            if ( is_array( $token ) ) {
                set_transient( 'ventraconnect_sl_last_tiktok_token', $token, MINUTE_IN_SECONDS * 10 );
            }
        }
        $profile = $prov->fetch_user_profile( $token['access_token'] ?? '' );
        if ( is_wp_error( $profile ) ) {
            $err_msg = $profile->get_error_message();
            if ( $is_verify ) {
                if ( $state_nonce_key && ! $popup_mode ) { delete_transient( 'ventraconnect_sl_state_' . $state_nonce_key ); }
                set_transient( 'ventraconnect_sl_admin_notice', array( 'type' => 'error', 'message' => $err_msg ), MINUTE_IN_SECONDS * 2 );
                if ( ! empty( $return_to ) ) { wp_safe_redirect( $return_to ); } else { wp_safe_redirect( admin_url() ); }
                exit;
            }
            if ( ! headers_sent() && $popup_mode ) {
                // Send error to opener and close popup, with a basic noscript fallback.
                nocache_headers();
                header( 'Content-Type: text/html; charset=' . get_bloginfo( 'charset' ) );
                $payload      = [ 'type' => 'ventraconnect_sl_oauth_result', 'success' => false, 'error' => $err_msg ];
                $payload_json = wp_json_encode( $payload );
                $handle       = 'ventraconnect_sl_oauth_callback';
                if ( ! wp_script_is( $handle, 'registered' ) ) {
                    wp_register_script( $handle, '', [], VENTRACONNECT_SL_VERSION, true );
                }
                /*
                 * phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Safe: $payload_json is a JSON literal produced by wp_json_encode for direct JS consumption.
                 */
                wp_add_inline_script( $handle, '(function(){try{var p=' . $payload_json . ';if(window.opener&& !window.opener.closed){window.opener.postMessage(p,\"*\");}}catch(e){}try{window.close();}catch(e){}}());' );
                echo '<!DOCTYPE html><html><head><meta charset="' . esc_attr( get_bloginfo( 'charset' ) ) . '"><title>Authentication error</title>';
                wp_print_scripts( $handle );
                echo '</head><body><noscript>' . esc_html( $err_msg ) . '</noscript></body></html>';
                if ( $state_nonce_key && ! $popup_mode ) { delete_transient( 'ventraconnect_sl_state_' . $state_nonce_key ); }
                exit;
            }
            if ( $state_nonce_key && ! $popup_mode ) { delete_transient( 'ventraconnect_sl_state_' . $state_nonce_key ); }
            wp_die( esc_html( $err_msg ) );
        }

        // If this was a verification-only flow, do not link/login users.
        if ( $is_verify ) {
            if ( $state_nonce_key && ! $popup_mode ) { delete_transient( 'ventraconnect_sl_state_' . $state_nonce_key ); }
            set_transient( 'ventraconnect_sl_admin_notice', array( 'type' => 'success', 'message' => sprintf(
                /* translators: 1: Provider label. */
                __( '%1$s settings verified successfully.', 'ventraconnect-social-login' ),
                ucfirst( $provider )
            ) ), MINUTE_IN_SECONDS * 2 );
            if ( ! empty( $return_to ) ) { wp_safe_redirect( $return_to ); } else { wp_safe_redirect( admin_url() ); }
            exit;
        }

        // Link or create user (do not output here). Note: User_Links also sets cookies; we'll set them explicitly below too.
        $result = ( new User_Links() )->link_or_login_user( $profile, is_array( $token ) ? $token : [] );
        if ( is_wp_error( $result ) ) {
            wp_die( esc_html( $result->get_error_message() ) );
        }
        
        // Handle backward compatibility: result can be int (old) or array (new)
        $user_id = is_array( $result ) ? ( $result['user_id'] ?? 0 ) : $result;
        $is_new_user = is_array( $result ) ? ( $result['is_new_user'] ?? false ) : false;
        
        if ( ! $user_id ) {
            if ( $state_nonce_key ) { delete_transient( 'ventraconnect_sl_state_' . $state_nonce_key ); }
            wp_die( esc_html__( 'Failed to create or login user.', 'ventraconnect-social-login' ) );
        }
        
        do_action( 'ventraconnect_sl_login_success', $user_id, $provider, $profile );

        // Implement strict post-auth sequence: set auth cookies, pick safe redirect, and never end on wp-login.php.
        $user = get_user_by( 'id', $user_id );
        if ( ! $user || is_wp_error( $user ) ) {
            if ( $state_nonce_key ) { delete_transient( 'ventraconnect_sl_state_' . $state_nonce_key ); }
            wp_safe_redirect( home_url( '/' ) );
            exit;
        }

        if ( function_exists( 'ob_get_length' ) && ob_get_length() ) { @ob_clean(); }

        // 2) Set auth state BEFORE any output
        wp_set_current_user( $user_id );
        wp_set_auth_cookie( $user_id, true, is_ssl() );
        do_action( 'wp_login', $user->user_login, $user );

        // 3) Choose redirect target
        // Priority: request param -> stored state -> admin default (login/register) -> referer -> Woo My Account -> home
        $prevent   = isset( $settings['prevent_external_override'] ) ? (bool) $settings['prevent_external_override'] : true;
        $home_host = wp_parse_url( home_url(), PHP_URL_HOST );
        $site_host = wp_parse_url( site_url(), PHP_URL_HOST );

        $norm_host = function( $h ) {
            $h = strtolower( (string) $h );
            return ( 0 === strpos( $h, 'www.' ) ) ? substr( $h, 4 ) : $h;
        };

        $is_internal = function( $url ) use ( $home_host, $site_host, $norm_host ) {
            if ( empty( $url ) ) {
                return false;
            }

            $parts = wp_parse_url( (string) $url );

            // Relative URLs are internal
            if ( ! is_array( $parts ) || empty( $parts['host'] ) ) {
                return true;
            }

            $host = $norm_host( $parts['host'] );
            $home = $norm_host( $home_host );
            $site = $norm_host( $site_host );

            return ( $host === $home || $host === $site );
        };
        $blacklist = isset( $settings['redirect_blacklist'] ) && is_array( $settings['redirect_blacklist'] ) ? $settings['redirect_blacklist'] : [];
        $is_blocked = function( $url ) use ( $blacklist ) {
            $hay = strtolower( (string) $url );
            foreach ( $blacklist as $pat ) {
                $pat = strtolower( trim( (string) $pat ) );
                if ( '' !== $pat && false !== strpos( $hay, $pat ) ) { return true; }
            }
            return false;
        };

        // Use sanitized request redirect if available
        // (already set in $redirect_to above)

        // If state contains a redirect, prefer it; but if the redirect points to wp-login.php
        // (WP often wraps redirects for reauth), try to extract the inner redirect_to and use
        // that instead when allowed. Do this even when $_REQUEST['redirect_to'] is already set.
        if ( $state_redirect && ( ! $redirect_to || $redirect_to === $state_redirect || false !== stripos( $redirect_to, 'wp-login.php' ) ) ) {
            $candidate = $state_redirect;
            // If candidate is a wp-login wrapper, try to pull the inner redirect_to
            if ( false !== stripos( $candidate, 'wp-login.php' ) ) {
                $parts = wp_parse_url( $candidate );
                if ( ! empty( $parts['query'] ) ) {
                    parse_str( $parts['query'], $qs );
                    if ( ! empty( $qs['redirect_to'] ) ) {
                        $inner = is_string( $qs['redirect_to'] ) ? esc_url_raw( wp_unslash( $qs['redirect_to'] ) ) : '';
                        if ( ! $prevent || ( $is_internal( $inner ) && ! $is_blocked( $inner ) ) ) {
                            $redirect_to = $inner;
                        } else {
                            // Clear redirect_to so admin default can be used if present
                            $redirect_to = '';
                        }
                    }
                }
            } else {
                // Not a wp-login wrapper — use state redirect if we don't already have a better one
                if ( empty( $redirect_to ) ) {
                    $redirect_to = $candidate;
                }
            }
        }

        // Admin-configured defaults (per-login/register)
        // NOTE:
        // - If user was just created (is_new_user = true), use redirect_default_register
        // - If existing user logged in (is_new_user = false), use redirect_default_login
        //
        // BUT only when there is no explicit redirect from shortcode / state / request.
        $has_explicit_override = ! empty( $redirect_to );
        $context_key           = $is_new_user ? 'redirect_default_register' : 'redirect_default_login';
        $default_setting       = isset( $settings[ $context_key ] ) ? (string) $settings[ $context_key ] : '';

        if ( ! $has_explicit_override && ! empty( $default_setting ) ) {
            if ( ! $prevent || ( $is_internal( $default_setting ) && ! $is_blocked( $default_setting ) ) ) {
                $redirect_to = $default_setting;
            }
        }

        if ( ! $redirect_to ) {
            if ( $ref ) { $redirect_to = $ref; }
        }
        if ( ! $redirect_to && function_exists( 'wc_get_page_permalink' ) ) { $redirect_to = wc_get_page_permalink( 'myaccount' ); }
        if ( ! $redirect_to ) { $redirect_to = home_url( '/' ); }

        // Avoid wp-login traps
        $blocked = array( 'wp-login.php', 'action=login', 'reauth=1', 'interim-login=1' );
        foreach ( $blocked as $needle ) {
            if ( false !== strpos( (string) $redirect_to, $needle ) ) { $redirect_to = home_url( '/' ); break; }
        }

        $final_redirect = wp_validate_redirect( $redirect_to, home_url( '/' ) );

        // Clean up the state transient now that auth succeeded and redirect is chosen.
        if ( $state_nonce_key && ! $popup_mode ) { delete_transient( 'ventraconnect_sl_state_' . $state_nonce_key ); }

        // If popup mode was used, notify the opener and close this window (with fallback redirect).
        if ( $popup_mode ) {
            // Minimal bridge HTML; avoid any extra whitespace before this output.
            nocache_headers();
            header( 'Content-Type: text/html; charset=' . get_bloginfo( 'charset' ) );
            $redirect_js = wp_json_encode( $final_redirect );
            $handle      = 'ventraconnect_sl_oauth_callback';
            if ( ! wp_script_is( $handle, 'registered' ) ) {
                wp_register_script( $handle, '', [], VENTRACONNECT_SL_VERSION, true );
            }
            /*
             * phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Safe: $redirect_js is a JSON string literal produced by wp_json_encode for direct JS consumption.
             */
            wp_add_inline_script(
                $handle,
                '(function(){'
                . 'var r=' . $redirect_js . ';'
                . 'try{'
                    . 'if(window.opener && !window.opener.closed){'
                        . 'try{window.opener.postMessage({type:"ventraconnect_sl_oauth_result",success:true,redirect:r},"*");}catch(e){}'
                        . 'try{if(r){window.opener.location.replace(r);} }catch(e){}'
                    . '}'
                . '}catch(e){}'
                . 'try{window.close();}catch(e){}'
                . 'setTimeout(function(){'
                    . 'try{window.location.replace(r);}catch(e){try{window.location.href=r;}catch(e){}}'
                . '},120);'
                . '}());'
            );
            echo '<!DOCTYPE html><html><head><meta charset="' . esc_attr( get_bloginfo( 'charset' ) ) . '"><title>Authenticating…</title>';
            wp_print_scripts( $handle );
            echo '</head><body><noscript><a href="' . esc_url( $final_redirect ) . '">Continue</a></noscript></body></html>';
            exit;
        }

        // Normal redirect flow
        wp_safe_redirect( $final_redirect );
        exit;
    }
    // phpcs:enable WordPress.Security.NonceVerification.Missing

    public static function allowed_redirect_hosts( $hosts ) {
        $hosts = is_array( $hosts ) ? $hosts : [];
        $home  = wp_parse_url( home_url(), PHP_URL_HOST );
        if ( $home ) {
            $hosts[] = $home;
            if ( 0 === strpos( $home, 'www.' ) ) {
                $hosts[] = substr( $home, 4 );
            } else {
                $hosts[] = 'www.' . $home;
            }
        }
        return array_values( array_unique( $hosts ) );
    }
}

