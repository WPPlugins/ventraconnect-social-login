<?php
namespace VentraConnect\SocialLogin;

if ( ! defined( 'ABSPATH' ) ) { exit; }

if ( ! class_exists( '\VentraConnect\SocialLogin\Providers\VCS_Provider_Data', false ) ) {
    $normalizer_path = defined( 'VENTRACONNECT_SL_PLUGIN_DIR' ) ? VENTRACONNECT_SL_PLUGIN_DIR . 'includes/providers/normalizer.php' : __DIR__ . '/providers/normalizer.php';
    if ( file_exists( $normalizer_path ) ) {
        require_once $normalizer_path;
    }
}

/**
 * Link/unlink provider with WordPress users (normalized storage).
 */
class User_Links {
    const META_CONNECTIONS        = '_ventraconnect_sl_linked_providers';
    const META_CONNECTIONS_LEGACY = '_ventraconnect_sl_connections';
    const META_PRIMARY            = '_ventraconnect_sl_primary_provider';
    const EPHEMERAL_PROVIDERS     = [];

    /**
     * Optional helper to sanitize and verify unlink requests coming via GET.
     * Does not change existing behavior unless explicitly invoked by callers.
     */
    public static function maybe_verify_unlink_from_query(): void {
        // Sanitize GET params
        $unlink = isset( $_GET['ventraconnect_sl_unlink'] ) ? sanitize_text_field( wp_unslash( $_GET['ventraconnect_sl_unlink'] ) ) : '';
        $nonce  = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';

        // Verify nonce before unlinking if requested
        if ( $unlink ) {
            if ( is_admin() && ! current_user_can( 'read' ) ) {
                wp_die( esc_html__( 'Security check failed.', 'ventraconnect-social-login' ) );
            }
            // Support both specific and generic actions for backward-compat
            $ok = ( ! empty( $nonce ) && (
                wp_verify_nonce( $nonce, 'ventraconnect_sl_unlink_' . $unlink ) ||
                wp_verify_nonce( $nonce, 'ventraconnect_sl_unlink_' . $unlink ) ||
                wp_verify_nonce( $nonce, 'ventraconnect_sl_unlink' )
            ) );
            if ( ! $ok ) {
                wp_die( esc_html__( 'Security check failed.', 'ventraconnect-social-login' ) );
            }
        }
    }

    private static function normalize_provider_slug( $provider ): string {
        $slug = strtolower( sanitize_key( (string) $provider ) );
        if ( 'x' === $slug ) {
            return 'twitter';
        }
        return $slug;
    }

    private static function allow_store_provider( $provider ): bool {
        $provider = self::normalize_provider_slug( $provider );
        if ( empty( $provider ) ) { return false; }
        return ! in_array( $provider, self::EPHEMERAL_PROVIDERS, true );
    }

    /**
     * Link profile to user or create a new user; log them in.
     * Profile keys: provider,id,email,name,avatar,raw
     * @param array $profile
     * @param array $tokens
     * @return int|\WP_Error user_id or array with ['user_id' => int, 'is_new_user' => bool]
     */
    public function link_or_login_user( $profile, array $tokens = [] ) {
        $is_new_user = false; // Track if this is a newly created user
        
        $meta_source = [];
        if ( isset( $profile['meta'] ) && is_array( $profile['meta'] ) ) {
            $meta_source = (array) $profile['meta'];
        }
        if ( isset( $profile['_ventraconnect_sl_meta'] ) && is_array( $profile['_ventraconnect_sl_meta'] ) ) {
            $meta_source = array_merge( $meta_source, (array) $profile['_ventraconnect_sl_meta'] );
        }

        $email_raw = $profile['email'] ?? '';
        $email     = sanitize_email( $email_raw );
        $provider  = self::normalize_provider_slug( $profile['provider'] ?? '' );
        $pid       = sanitize_text_field( $profile['id'] ?? '' );
        $profile['provider'] = $provider;

        $meta_email_granted = $meta_source['email_granted'] ?? false;
        $email_granted = filter_var( $meta_email_granted, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE );
        if ( null === $email_granted ) {
            $email_granted = (bool) $meta_email_granted;
        }
        $email_error = isset( $meta_source['email_error'] ) ? sanitize_text_field( (string) $meta_source['email_error'] ) : '';
        if ( empty( $pid ) || empty( $provider ) ) {
            $this->log_x_attempt( $provider, $email_granted, $email_error, false );
            return new \WP_Error( 'ventraconnect_sl_missing_profile', __( 'Missing profile data.', 'ventraconnect-social-login' ) );
        }

        $rules = $this->woo_linking_rules();
        $allow_email_link  = $rules['auto_link_by_email'];
        $allow_new_account = $rules['allow_new_account'];

        $user_id = $this->find_user_by_connection( $provider, $pid );
        if ( ! $user_id && $email && $allow_email_link ) {
            $user = get_user_by( 'email', $email );
            if ( $user ) {
                $user_id = (int) $user->ID;
            }
        }

        $email_exists = $email ? email_exists( $email ) : false;
        if ( ! $user_id && $email_exists && ! $allow_email_link ) {
            $this->log_x_attempt( $provider, $email_granted, $email_error, false );
            return new \WP_Error( 'ventraconnect_sl_wc_email_link_blocked', __( 'An account already exists for this email. Please log in with your WooCommerce credentials to continue.', 'ventraconnect-social-login' ) );
        }

        $is_x = ( 'twitter' === $provider );

        if ( ! $user_id ) {
            if ( empty( $email ) && $is_x ) {
                if ( ! $allow_new_account ) {
                    $this->log_x_attempt( $provider, $email_granted, $email_error, false );
                    return new \WP_Error( 'ventraconnect_sl_wc_new_account_blocked', __( 'Creating a new WooCommerce account via social login is disabled. Please sign in with an existing account.', 'ventraconnect-social-login' ) );
                }
                $user_id = $this->find_user_by_connection( $provider, $pid );
                if ( ! $user_id ) {
                    $username = $this->unique_login_from_username( $profile['username'] ?? '', 'x_' . $pid );
                    $password = wp_generate_password( 24 );
                    $args = [
                        'user_login'   => $username,
                        'user_pass'    => $password,
                        'user_email'   => '',
                        'display_name' => sanitize_text_field( $profile['name'] ?? ( $profile['username'] ?? $username ) ),
                    ];
                    $role = $this->resolve_social_login_role();
                    if ( $role ) {
                        $args['role'] = $role;
                    }
                    $user_id = wp_insert_user( $args );
                    if ( is_wp_error( $user_id ) ) {
                        $this->log_x_attempt( $provider, $email_granted, $email_error, false );
                        return $user_id;
                    }
                    $is_new_user = true; // Mark as new user
                }
            } else {
                if ( ! $allow_new_account ) {
                    $this->log_x_attempt( $provider, $email_granted, $email_error, false );
                    return new \WP_Error( 'ventraconnect_sl_wc_new_account_blocked', __( 'Creating a new WooCommerce account via social login is disabled. Please sign in with an existing account.', 'ventraconnect-social-login' ) );
                }
                $user_id = $this->find_user_by_connection( $provider, $pid );
                if ( ! $user_id ) {
                    $username = $this->unique_login_from_email_or_name( $email, $profile['name'] ?? ( $provider . '_' . $pid ) );
                    $password = wp_generate_password( 24 );
                    $args     = [
                        'user_login'   => $username,
                        'user_pass'    => $password,
                        'user_email'   => $email,
                        'display_name' => sanitize_text_field( $profile['name'] ?? $username ),
                    ];
                    $role = $this->resolve_social_login_role();
                    if ( $role ) {
                        $args['role'] = $role;
                    }
                    $user_id = wp_insert_user( $args );
                    if ( is_wp_error( $user_id ) ) {
                        $this->log_x_attempt( $provider, $email_granted, $email_error, false );
                        return $user_id;
                    }
                    $is_new_user = true; // Mark as new user
                }
            }
        }

        if ( self::allow_store_provider( $provider ) ) {
            $profile['email'] = $email;
            $this->link_provider( $user_id, $provider, $pid, $profile, $tokens );
        }

        wp_set_current_user( $user_id );
        wp_set_auth_cookie( $user_id, true );
        $userdata = get_userdata( $user_id );
        do_action( 'wp_login', $userdata ? $userdata->user_login : '', $userdata );

        $this->log_x_attempt( $provider, $email_granted, $email_error, false );

        // Return array with user_id and is_new_user flag
        return [
            'user_id'     => $user_id,
            'is_new_user' => $is_new_user,
        ];
    }

    /**
     * Upsert provider connection for a user (idempotent per provider).
     */
    public function link_provider( int $user_id, string $provider, string $provider_user_id, array $profile = [], array $tokens = [] ) {
        $provider = self::normalize_provider_slug( $provider );
        if ( ! self::allow_store_provider( $provider ) ) {
            return;
        }
        $provider_user_id = sanitize_text_field( $provider_user_id );

        $owner = $this->find_user_by_connection( $provider, $provider_user_id );
        if ( $owner && $owner !== $user_id ) {
            $this->unlink( $owner, $provider );
        }

        $connections = $this->read_connections( $user_id );
        $by_slug = [];
        foreach ( $connections as $conn ) {
            $slug = self::normalize_provider_slug( $conn['provider'] ?? '' );
            if ( ! $slug ) { continue; }
            $by_slug[ $slug ] = $conn;
        }
        $now = current_time( 'mysql' );
        $existing = $by_slug[ $provider ] ?? null;
        $linked_at = $existing['linked_at'] ?? $now;

        $normalized = [];
        if ( class_exists( '\VentraConnect\SocialLogin\Providers\VCS_Provider_Data', false ) ) {
            $normalized = \VentraConnect\SocialLogin\Providers\VCS_Provider_Data::normalize( $provider, (array) $profile );
        }

        $incoming_flags = [];
        if ( ! empty( $profile['flags'] ) && is_array( $profile['flags'] ) ) {
            foreach ( $profile['flags'] as $flag ) {
                $incoming_flags[] = sanitize_key( $flag );
            }
        }
        $existing_flags   = (array) ( $existing['profile']['snapshot']['flags'] ?? [] );
        $normalized_flags = (array) ( $normalized['flags'] ?? [] );
        $merged_flags = array_values( array_unique( array_filter( array_merge( $normalized_flags, $incoming_flags, $existing_flags ) ) ) );

        $profile_payload = [
            'name'   => sanitize_text_field( $normalized['display_name'] ?? $profile['name'] ?? ( $existing['profile']['name'] ?? '' ) ),
            'avatar' => esc_url_raw( $normalized['avatar_url'] ?? $profile['avatar'] ?? ( $existing['profile']['avatar'] ?? '' ) ),
            'snapshot' => [
                'id'      => (string) ( $normalized['id'] ?? $profile['id'] ?? ( $existing['profile']['snapshot']['id'] ?? '' ) ),
                'email'   => (string) ( $normalized['email'] ?? $profile['email'] ?? ( $existing['profile']['snapshot']['email'] ?? '' ) ),
                'locale'  => (string) ( $normalized['locale'] ?? ( $existing['profile']['snapshot']['locale'] ?? '' ) ),
                'flags'   => $merged_flags,
            ],
        ];

        $tokens_payload = ( is_array( $tokens ) && ! empty( $tokens ) ) ? $tokens : ( $existing['tokens'] ?? [] );
        $email = sanitize_email( $profile['email'] ?? '' );
        if ( '' === $email ) {
            $email = sanitize_email( $existing['email'] ?? '' );
        }

        $by_slug[ $provider ] = [
            'provider'         => $provider,
            'provider_user_id' => $provider_user_id,
            'email'            => $email,
            'profile'          => $profile_payload,
            'tokens'           => $tokens_payload,
            'linked_at'        => $linked_at,
            'last_login_at'    => $now,
        ];

        $this->write_connections( $user_id, array_values( $by_slug ) );

        if ( ! get_user_meta( $user_id, self::META_PRIMARY, true ) ) {
            update_user_meta( $user_id, self::META_PRIMARY, $provider );
        }

        $event_profile = [
            'provider_user_id' => $provider_user_id,
            'email'            => $email,
            'profile'          => $profile_payload,
            'tokens'           => $tokens_payload,
        ];

        /**
         * Fires after a provider has been linked to a user account.
         *
         * @since 1.1.0
         */
        do_action( 'ventraconnect_sl/social-linked', $user_id, $provider, $event_profile );
        do_action( 'ventraconnect_sl_after_user_linked', $user_id, $provider, $by_slug[ $provider ] );
    }

    /**
     * Return normalized provider connections for a user.
     */
    public function get_connections( int $user_id ): array {
        return $this->read_connections( $user_id );
    }

    /**
     * Find user id by provider and provider_user_id (normalized scan).
     */
    public function find_user_by_connection( $provider, $provider_user_id ) {
        $provider = self::normalize_provider_slug( $provider );
        if ( ! self::allow_store_provider( $provider ) ) {
            return 0;
        }
        $provider_user_id = sanitize_text_field( $provider_user_id );
        $args = [
            // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Required for user lookup by provider, only runs on demand, not on every page load.
            'meta_query' => [
                [
                    'key'     => self::META_CONNECTIONS,
                    'compare' => 'EXISTS',
                ],
            ],
            'number' => 50,
            'fields' => 'ids',
        ];
        $users = get_users( $args );
        foreach ( $users as $uid ) {
            $conns = $this->read_connections( (int) $uid );
            foreach ( $conns as $conn ) {
                if ( self::normalize_provider_slug( $conn['provider'] ?? '' ) === $provider && ( $conn['provider_user_id'] ?? '' ) === $provider_user_id ) {
                    return (int) $uid;
                }
            }
        }
        return 0;
    }

    /**
     * Explicit unlink for settings UI.
     */
    public function unlink( $user_id, $provider ) {
        $provider = self::normalize_provider_slug( $provider );
        $connections = $this->read_connections( $user_id );
        $connections = array_values( array_filter( $connections, function( $c ) use ( $provider ) {
            return self::normalize_provider_slug( $c['provider'] ?? '' ) !== $provider;
        } ) );
        $this->write_connections( $user_id, $connections );
        $primary = get_user_meta( $user_id, self::META_PRIMARY, true );
        if ( strtolower( $primary ) === $provider ) {
            delete_user_meta( $user_id, self::META_PRIMARY );
        }
    }

    private function woo_linking_rules(): array {
        $defaults = [
            'auto_link_by_email' => true,
            'allow_new_account'  => true,
        ];
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.ValidatedSanitizedInput.MissingUnslash,WordPress.Security.NonceVerification.Recommended -- Raw context read once and sanitized below; state nonce already verified separately.
        $ctx_raw_source = array_key_exists( 'ventraconnect_sl_ctx', $_REQUEST ) ? $_REQUEST['ventraconnect_sl_ctx'] : '';
        $ctx_raw        = is_string( $ctx_raw_source ) ? wp_unslash( $ctx_raw_source ) : '';
        $ctx            = '' !== $ctx_raw ? sanitize_key( $ctx_raw ) : '';
        $signature  = isset( $_REQUEST['_ventraconnect_sl_ctx_sig'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['_ventraconnect_sl_ctx_sig'] ) ) : '';
        if ( '' === $ctx ) {
            return $defaults;
        }
        if ( ! $ctx ) { return $defaults; }
        if ( ! $signature || ! wp_verify_nonce( $signature, 'ventraconnect_sl_woo_linking_rules_' . $ctx ) ) {
            return $defaults;
        }
        if ( 'checkout' !== $ctx ) { return $defaults; }
        if ( is_admin() && ! current_user_can( 'manage_woocommerce' ) ) {
            return $defaults;
        }
        $settings = $this->get_wc_settings();
        $linking = (array) ( $settings['linking'] ?? [] );
        $defaults['auto_link_by_email'] = ! empty( $linking['auto_link_by_email'] );
        $defaults['allow_new_account']  = ! empty( $linking['allow_new_account'] );
        return $defaults;
    }

    /**
     * Determine which role should be applied to newly created users.
     */
    private function resolve_social_login_role(): ?string {
        if ( class_exists( '\VentraConnect\SocialLogin\Ext\Helpers\UserRoles' ) ) {
            // Allow external add-on to provide default social role resolution
            $role = \VentraConnect\SocialLogin\Ext\Helpers\UserRoles::resolve_default_social_role();
            if ( is_string( $role ) && $role !== '' ) {
                return $role;
            }
        }
        return null;
    }

    private function get_wc_settings(): array {
        if ( function_exists( '\VentraConnect\SocialLogin\Modules\WooCommerce\ventraconnect_sl_wc_get_settings' ) ) {
            return \VentraConnect\SocialLogin\Modules\WooCommerce\ventraconnect_sl_wc_get_settings();
        }
        return (array) apply_filters( 'ventraconnect_sl_wc_settings', [] );
    }

    /**
     * Build a unique username.
     */
    private function unique_login_from_email_or_name( $email, $fallback ) {
        $base = $email ? sanitize_user( current( explode( '@', $email ) ), true ) : sanitize_user( $fallback, true );
        if ( empty( $base ) ) { $base = 'user_' . wp_generate_password( 6, false ); }
        $login = $base;
        $i = 1;
        while ( username_exists( $login ) ) {
            $login = $base . '_' . $i++;
        }
        return $login;
    }

    private function unique_login_from_username( $username, $fallback ) {
        $base = sanitize_user( (string) $username, true );
        if ( '' === $base ) {
            return $this->unique_login_from_email_or_name( '', $fallback );
        }
        $login = $base;
        $i = 1;
        while ( username_exists( $login ) ) {
            $login = $base . '_' . $i++;
        }
        return $login;
    }

    private function log_x_attempt( string $provider, $email_granted, string $email_error, bool $used_placeholder ): void {
        if ( self::normalize_provider_slug( $provider ) !== 'twitter' ) {
            return;
        }
        $granted = filter_var( $email_granted, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE );
        if ( null === $granted ) {
            $granted = (bool) $email_granted;
        }
        Logger::auth( 'x', [
            'email_granted'    => $granted,
            'email_error'      => $email_error,
            'used_placeholder' => $used_placeholder,
        ] );
    }

    /**
     * Load, merge legacy data, normalize and optionally persist.
     */
    private function read_connections( int $user_id ): array {
        $current = get_user_meta( $user_id, self::META_CONNECTIONS, true );
        if ( ! is_array( $current ) ) { $current = []; }

        $legacy = get_user_meta( $user_id, self::META_CONNECTIONS_LEGACY, true );
        if ( is_array( $legacy ) && ! empty( $legacy ) ) {
            $current = array_merge( $current, $legacy );
        }

        $normalized = $this->normalize_connections( $current );
        if ( $normalized !== $current ) {
            update_user_meta( $user_id, self::META_CONNECTIONS, $normalized );
        } elseif ( ! metadata_exists( 'user', $user_id, self::META_CONNECTIONS ) ) {
            update_user_meta( $user_id, self::META_CONNECTIONS, $normalized );
        }
        if ( ! empty( $legacy ) ) {
            delete_user_meta( $user_id, self::META_CONNECTIONS_LEGACY );
        }
        return $normalized;
    }

    private function write_connections( int $user_id, array $connections ): void {
        $normalized = $this->normalize_connections( $connections );
        update_user_meta( $user_id, self::META_CONNECTIONS, $normalized );
    }

    private function normalize_connections( array $connections ): array {
        $by_slug = [];
        foreach ( $connections as $conn ) {
            $slug = self::normalize_provider_slug( $conn['provider'] ?? '' );
            if ( ! $slug || in_array( $slug, self::EPHEMERAL_PROVIDERS, true ) ) { continue; }
            $entry = [
                'provider'         => $slug,
                'provider_user_id' => sanitize_text_field( $conn['provider_user_id'] ?? '' ),
                'email'            => sanitize_email( $conn['email'] ?? '' ),
                'profile'          => [],
                'tokens'           => is_array( $conn['tokens'] ?? null ) ? $conn['tokens'] : [],
                'linked_at'        => $conn['linked_at'] ?? current_time( 'mysql' ),
                'last_login_at'    => $conn['last_login_at'] ?? $conn['linked_at'] ?? current_time( 'mysql' ),
            ];
            if ( ! empty( $conn['profile'] ) && is_array( $conn['profile'] ) ) {
                $entry['profile']['name']   = sanitize_text_field( $conn['profile']['name'] ?? '' );
                $entry['profile']['avatar'] = esc_url_raw( $conn['profile']['avatar'] ?? '' );
                $snapshot = is_array( $conn['profile']['snapshot'] ?? null ) ? $conn['profile']['snapshot'] : [];
                $entry['profile']['snapshot'] = [
                    'id'     => (string) ( $snapshot['id'] ?? '' ),
                    'email'  => (string) ( $snapshot['email'] ?? '' ),
                    'locale' => (string) ( $snapshot['locale'] ?? '' ),
                    'flags'  => array_values( array_unique( array_filter( (array) ( $snapshot['flags'] ?? [] ) ) ) ),
                ];
            }
            $existing = $by_slug[ $slug ] ?? null;
            if ( $existing ) {
                $existing_ts  = strtotime( $existing['last_login_at'] ?? '' ) ?: 0;
                $candidate_ts = strtotime( $entry['last_login_at'] ?? '' ) ?: 0;
                if ( $candidate_ts >= $existing_ts ) {
                    if ( empty( $entry['linked_at'] ) ) {
                        $entry['linked_at'] = $existing['linked_at'] ?? current_time( 'mysql' );
                    }
                    $by_slug[ $slug ] = $entry;
                }
            } else {
                $by_slug[ $slug ] = $entry;
            }
        }
        return array_values( $by_slug );
    }
}

