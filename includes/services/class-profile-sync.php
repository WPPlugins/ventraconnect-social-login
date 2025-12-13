<?php
namespace VentraConnect\SocialLogin\Services;

use VentraConnect\SocialLogin\Providers\VCS_Provider_Data;
use VentraConnect\SocialLogin\Providers\VCS_Provider_Capabilities;
use VentraConnect\SocialLogin\User_Links;

if ( ! defined( 'ABSPATH' ) ) { exit; }

if ( ! class_exists( '\VentraConnect\SocialLogin\Providers\VCS_Provider_Data', false ) ) {
    $normalizer_path = defined( 'VENTRACONNECT_SL_PLUGIN_DIR' ) ? VENTRACONNECT_SL_PLUGIN_DIR . 'includes/providers/normalizer.php' : __DIR__ . '/../providers/normalizer.php';
    if ( file_exists( $normalizer_path ) ) {
        require_once $normalizer_path;
    }
}
if ( ! class_exists( '\VentraConnect\SocialLogin\Providers\VCS_Provider_Capabilities', false ) ) {
    $capabilities_path = defined( 'VENTRACONNECT_SL_PLUGIN_DIR' ) ? VENTRACONNECT_SL_PLUGIN_DIR . 'includes/providers/capabilities.php' : __DIR__ . '/../providers/capabilities.php';
    if ( file_exists( $capabilities_path ) ) {
        require_once $capabilities_path;
    }
}
if ( ! class_exists( '\VentraConnect\SocialLogin\Services\Avatar', false ) ) {
    $avatar_path = defined( 'VENTRACONNECT_SL_PLUGIN_DIR' ) ? VENTRACONNECT_SL_PLUGIN_DIR . 'includes/services/class-avatar.php' : __DIR__ . '/class-avatar.php';
    if ( file_exists( $avatar_path ) ) {
        require_once $avatar_path;
    }
}

class Profile_Sync {
    const META_SNAPSHOT          = 'ventraconnect_sl_profile_snapshot';
    const META_AVATAR_ID         = 'ventraconnect_sl_avatar_id';
    const META_AVATAR_SOURCE     = 'ventraconnect_sl_avatar_source';
    const META_AVATAR_HASH       = 'ventraconnect_sl_avatar_remote_hash';
    const META_EMAIL_LOG         = 'ventraconnect_sl_email_overwrite_log';
    const META_LAST_SYNC_TIME    = 'ventraconnect_sl_last_profile_sync';
    const META_LAST_SYNC_FIELDS  = 'ventraconnect_sl_last_sync_fields';

    public static function init() {
        add_action( 'ventraconnect_sl_login_success', [ __CLASS__, 'sync_on_login' ], 20, 3 );
        add_filter( 'get_avatar', [ __CLASS__, 'filter_avatar' ], 10, 6 );
        if ( is_admin() ) {
            add_action( 'wp_ajax_ventraconnect_sl_profile_resync', [ __CLASS__, 'ajax_resync_user' ] );
            add_action( 'wp_ajax_ventraconnect_sl_profile_resync_bulk', [ __CLASS__, 'ajax_resync_bulk' ] );
        }
    }

    public static function sync_on_login( $user_id, $provider, $profile = [] ) {
        $user_id  = (int) $user_id;
        $provider = strtolower( (string) $provider );
        if ( $user_id <= 0 || '' === $provider ) {
            return;
        }

        $raw   = (array) $profile;
        $is_resync = false;
        if ( isset( $raw['__resync'] ) ) {
            $is_resync = (bool) $raw['__resync'];
            unset( $raw['__resync'] );
        }
        $data  = VCS_Provider_Data::normalize( $provider, $raw );
        $data  = self::apply_provider_fallbacks( $user_id, $provider, $data );
        $caps  = VCS_Provider_Capabilities::get( $provider );
        $first_sync = ! (bool) get_user_meta( $user_id, 'ventraconnect_sl_synced_once', true );
        $updated_fields = [];

        delete_user_meta( $user_id, '_ventraconnect_sl_last_profile' );
        self::store_snapshot( $user_id, $provider, $data );

        $pro_policies = [];
       

        $updated_fields = array_merge(
            $updated_fields,
            self::sync_free_fields( $user_id, $provider, $caps, $data, $first_sync, $pro_policies )
        );

     

        self::woo_store_prefill_bundle( $user_id, $data );

        update_user_meta( $user_id, self::META_LAST_SYNC_TIME, current_time( 'mysql' ) );
        update_user_meta( $user_id, 'ventraconnect_sl_synced_once', 1 );

        $fields = array_values( array_unique( array_filter( $updated_fields ) ) );
        update_user_meta( $user_id, self::META_LAST_SYNC_FIELDS, [
            'provider' => $provider,
            'fields'   => $fields,
        ] );

        // Consent notice removed: no transient set and no one-time notice displayed after login.
    }

    public static function filter_avatar( $avatar, $id_or_email, $size, $default, $alt, $args ) {
        $user_id = 0;
        if ( is_numeric( $id_or_email ) ) { $user_id = (int) $id_or_email; }
        elseif ( is_object( $id_or_email ) && isset( $id_or_email->user_id ) ) { $user_id = (int) $id_or_email->user_id; }
        elseif ( $id_or_email instanceof \WP_User ) { $user_id = (int) $id_or_email->ID; }
        elseif ( $id_or_email instanceof \WP_Comment ) { $user_id = (int) $id_or_email->user_id; }
        if ( ! $user_id ) { return $avatar; }
        $aid = (int) get_user_meta( $user_id, self::META_AVATAR_ID, true );
        if ( $aid ) {
            $url = wp_get_attachment_image_url( $aid, [ $size, $size ] ) ?: wp_get_attachment_url( $aid );
            if ( $url ) {
                $img = '<img alt="' . esc_attr( $alt ) . '" src="' . esc_url( $url ) . '" class="avatar avatar-' . (int) $size . ' photo" height="' . (int) $size . '" width="' . (int) $size . '" />';
                return $img;
            }
        }
        $remote = esc_url_raw( get_user_meta( $user_id, self::META_AVATAR_SOURCE, true ) );
        if ( $remote ) {
            $img = '<img alt="' . esc_attr( $alt ) . '" src="' . esc_url( $remote ) . '" class="avatar avatar-' . (int) $size . ' photo" height="' . (int) $size . '" width="' . (int) $size . '" />';
            return $img;
        }
        $placeholder = defined( 'VENTRACONNECT_SL_PLUGIN_URL' ) ? VENTRACONNECT_SL_PLUGIN_URL . 'assets/img/provider-icons/avatar-placeholder.svg' : '';
        $placeholder = apply_filters( 'ventraconnect_sl_avatar_placeholder_url', $placeholder, $user_id, $size, $default, $alt, $args );
        if ( $placeholder ) {
            $img = '<img alt="' . esc_attr( $alt ) . '" src="' . esc_url( $placeholder ) . '" class="avatar avatar-' . (int) $size . ' photo avatar-placeholder" height="' . (int) $size . '" width="' . (int) $size . '" />';
            return $img;
        }
        return $avatar;
    }

    private static function apply_provider_fallbacks( int $user_id, string $provider, array $data ): array {
        return $data;
    }

    private static function store_snapshot( int $user_id, string $provider, array $data ): void {
        $avatar_input = (string) ( $data['avatar_url'] ?? '' );
        $avatar_url   = ( 0 === strpos( $avatar_input, 'data:' ) ) ? $avatar_input : esc_url_raw( $avatar_input );
        $snapshot = [
            'provider'      => $provider,
            'id'            => (string) ( $data['id'] ?? '' ),
            'email'         => (string) ( $data['email'] ?? '' ),
            'email_verified'=> (bool) ( $data['email_verified'] ?? false ),
            'email_flags'   => (array) ( $data['flags'] ?? [] ),
            'display_name'  => (string) ( $data['display_name'] ?? '' ),
            'first_name'    => (string) ( $data['first_name'] ?? '' ),
            'last_name'     => (string) ( $data['last_name'] ?? '' ),
            'avatar_url'    => $avatar_url,
            'avatar_hash'   => self::hash_remote( $avatar_url ),
            'locale'        => (string) ( $data['locale'] ?? '' ),
            'synced_at'     => current_time( 'mysql' ),
        ];
        if ( ! empty( $data['avatar_blob'] ) && is_array( $data['avatar_blob'] ) ) {
            $snapshot['avatar_blob'] = $data['avatar_blob'];
        }
        update_user_meta( $user_id, self::META_SNAPSHOT, $snapshot );
        update_user_meta( $user_id, 'ventraconnect_sl_last_provider', $provider );
    }

    private static function sync_free_fields( int $user_id, string $provider, array $caps, array $data, bool $first_sync, array $pro_policies = [] ): array {
        $free = (array) get_option( 'ventraconnect_sl_sync_free', [] );
        $defaults = [
            'avatar'       => 1,
            'display_name' => 1,
            'first_last'   => 1,
            'email'        => 1,
        ];
        $opts = (array) ( $free[ $provider ] ?? [] );
        $opts = $opts + $defaults;

        $updated = [];

    // Default behavior: if enabled, fill blanks only regardless of any advanced policy.
        if ( ! empty( $opts['display_name'] ) && ! empty( $caps['name'] ) ) {
            $ud = get_userdata( $user_id );
            $current = $ud ? $ud->display_name : '';
            $target  = (string) ( $data['display_name'] ?? '' );
            if ( $target && ( '' === $current || ( $ud && $current === $ud->user_login ) ) ) {
                wp_update_user( [ 'ID' => $user_id, 'display_name' => $target ] );
                $updated[] = 'display_name';
            }
        }

    // Default behavior for first/last name: fill blanks only when enabled, irrespective of any advanced policy.
        if ( ! empty( $opts['first_last'] ) && ( ! empty( $caps['first_name'] ) || ! empty( $caps['last_name'] ) ) ) {
            $first = (string) ( $data['first_name'] ?? '' );
            $last  = (string) ( $data['last_name'] ?? '' );
            if ( $first && ( $first_sync || '' === get_user_meta( $user_id, 'first_name', true ) ) ) {
                update_user_meta( $user_id, 'first_name', $first );
                $updated[] = 'first_name';
            }
            if ( $last && ( $first_sync || '' === get_user_meta( $user_id, 'last_name', true ) ) ) {
                update_user_meta( $user_id, 'last_name', $last );
                $updated[] = 'last_name';
            }
        }

    // Default behavior for email: fill blanks only when enabled, irrespective of any advanced policy.
        if ( ! empty( $opts['email'] ) && ! empty( $caps['email'] ) ) {
            $ud = get_userdata( $user_id );
            $target = sanitize_email( (string) ( $data['email'] ?? '' ) );
            if ( $target && $ud && '' === $ud->user_email ) {
                wp_update_user( [ 'ID' => $user_id, 'user_email' => $target ] );
                $updated[] = 'email';
            }
        }

        if ( ! empty( $opts['avatar'] ) && ! empty( $caps['avatar'] ) ) {
            // Default behavior for avatar: fill_blanks is permitted when enabled. Advanced policies apply only when this toggle is off.
            $updated = array_merge( $updated, self::handle_avatar( $user_id, $caps, $data, 'fill_blanks' ) );
        } else {
            if ( empty( $opts['avatar'] ) ) {
                // error_log( sprintf( '[VCS][ProfileSync] Skipping avatar: disabled in settings for user %d, provider=%s', $user_id, (string) ( $data['provider'] ?? '' ) ) ); // Commented out for production per WPCS.
            } elseif ( empty( $caps['avatar'] ) ) {
                // error_log( sprintf( '[VCS][ProfileSync] Skipping avatar: provider lacks avatar capability for user %d, provider=%s', $user_id, (string) ( $data['provider'] ?? '' ) ) ); // Commented out for production per WPCS.
            }
        }

        return $updated;
    }

    private static function sync_pro_fields( int $user_id, string $provider, array $caps, array $data, array $policies ): array {
        $updated = [];

        foreach ( [ 'display_name', 'first_name', 'last_name' ] as $field ) {
            $cap_key = ( 'display_name' === $field ) ? 'name' : $field;
            if ( empty( $caps[ $cap_key ] ) ) {
                continue;
            }
            $policy = self::policy( $policies, $field );
            $value  = (string) ( $data[ $field ] ?? '' );
            if ( 'never' === $policy || '' === $value ) {
                continue;
            }
            if ( 'display_name' === $field ) {
                $ud = get_userdata( $user_id );
                $current = $ud ? $ud->display_name : '';
                if ( 'overwrite' === $policy || '' === $current || ( $ud && $current === $ud->user_login ) ) {
                    wp_update_user( [ 'ID' => $user_id, 'display_name' => $value ] );
                    $updated[] = 'display_name';
                }
            } else {
                $current = (string) get_user_meta( $user_id, $field, true );
                if ( 'overwrite' === $policy || '' === $current ) {
                    update_user_meta( $user_id, $field, $value );
                    $updated[] = $field;
                }
            }
        }

        if ( ! empty( $caps['email'] ) ) {
            $policy = self::policy( $policies, 'email' );
            $value  = sanitize_email( (string) ( $data['email'] ?? '' ) );
            if ( $value && 'never' !== $policy ) {
                $did_update = self::maybe_update_email( $user_id, $provider, $value, $data, $policy );
                if ( $did_update ) {
                    $updated[] = 'email';
                }
            }
        }

        if ( ! empty( $caps['avatar'] ) ) {
            $avatar_policy = self::policy( $policies, 'avatar' );
            $updated = array_merge( $updated, self::handle_avatar( $user_id, $caps, $data, $avatar_policy ) );
        }

        $meta_fields = [
            'locale'      => 'ventraconnect_sl_locale',
            'profile_url' => 'ventraconnect_sl_profile_url',
            'company'     => 'ventraconnect_sl_company',
            'headline'    => 'ventraconnect_sl_headline',
            'website'     => 'ventraconnect_sl_website',
            'location'    => 'ventraconnect_sl_location_text',
        ];
        foreach ( $meta_fields as $field => $meta_key ) {
            if ( empty( $caps[ $field ] ) ) {
                continue;
            }
            $policy = self::policy( $policies, $field );
            if ( 'never' === $policy ) {
                continue;
            }
            $value = (string) ( $data[ $field ] ?? '' );
            if ( '' === $value ) {
                continue;
            }
            $current = (string) get_user_meta( $user_id, $meta_key, true );
            if ( 'overwrite' === $policy || '' === $current ) {
                update_user_meta( $user_id, $meta_key, $value );
                $updated[] = $field;
            }
        }

        if ( ! empty( $policies['map_woo_billing'] ) ) {
            $first = (string) get_user_meta( $user_id, 'first_name', true );
            $last  = (string) get_user_meta( $user_id, 'last_name', true );
            $email = (string) get_userdata( $user_id )->user_email;
            if ( $first ) { update_user_meta( $user_id, 'billing_first_name', $first ); }
            if ( $last ) { update_user_meta( $user_id, 'billing_last_name', $last ); }
            if ( $email ) { update_user_meta( $user_id, 'billing_email', $email ); }
        }

        return $updated;
    }

    private static function policy( array $policies, string $field ): string {
        $policy = isset( $policies[ $field ] ) ? (string) $policies[ $field ] : 'never';
        if ( ! in_array( $policy, [ 'never', 'fill_blanks', 'overwrite' ], true ) ) {
            $policy = 'never';
        }
        return $policy;
    }

    private static function maybe_update_email( int $user_id, string $provider, string $new_email, array $data, string $policy ): bool {
        $ud = get_userdata( $user_id );
        if ( ! $ud ) {
            return false;
        }

        if ( 'fill_blanks' === $policy && '' !== $ud->user_email ) {
            return false;
        }
        if ( empty( $data['email_verified'] ) ) {
            self::log_email_skip( $user_id, $provider, 'not_verified' );
            return false;
        }
        if ( self::is_private_relay_flagged( $data ) ) {
            if ( 'overwrite' === $policy ) {
                $allow_relay = get_option( 'ventraconnect_sl_email_allow_relay_overwrite', [] );
                $allow = isset( $allow_relay[ $provider ] ) && (bool) $allow_relay[ $provider ];
                if ( ! $allow && ! self::is_private_relay_email( $ud->user_email ) ) {
                    self::log_email_skip( $user_id, $provider, 'relay_guard' );
                    return false;
                }
            } else {
                self::log_email_skip( $user_id, $provider, 'relay_guard' );
                return false;
            }
        }

        if ( 'overwrite' === $policy && $ud->user_email && strtolower( $ud->user_email ) !== strtolower( $new_email ) ) {
            $links = new User_Links();
            $connections = $links->get_connections( $user_id );
            foreach ( $connections as $connection ) {
                $slug = strtolower( $connection['provider'] ?? '' );
                if ( ! $slug || $slug === $provider ) {
                    continue;
                }
                $linked_email = strtolower( (string) ( $connection['email'] ?? '' ) );
                if ( $linked_email && $linked_email === strtolower( $ud->user_email ) ) {
                    self::log_email_skip( $user_id, $provider, 'cross_link' );
                    return false;
                }
            }
        }

        wp_update_user( [ 'ID' => $user_id, 'user_email' => $new_email ] );
        return true;
    }

    private static function handle_avatar( int $user_id, array $caps, array $data, string $policy ): array {
        if ( empty( $caps['avatar'] ) || 'never' === $policy ) {
            return [];
        }
        $avatar_input = (string) ( $data['avatar_url'] ?? '' );
        $url = ( 0 === strpos( $avatar_input, 'data:' ) ) ? $avatar_input : esc_url_raw( $avatar_input );
        $provider_slug = strtolower( (string) ( $data['provider'] ?? '' ) );
        if ( $url && 'microsoft' === $provider_slug && false !== stripos( $url, 'graph.microsoft.com' ) ) {
            $url = '';
        }
        if ( ! $url && ! empty( $data['avatar_blob'] ) && is_array( $data['avatar_blob'] ) && ! empty( $data['avatar_blob']['data'] ) ) {
            $blob_type = ! empty( $data['avatar_blob']['type'] ) ? $data['avatar_blob']['type'] : 'image/jpeg';
            $url = 'data:' . $blob_type . ';base64,' . $data['avatar_blob']['data'];
        }
        $updated = [];

        if ( $url && 0 !== strpos( $url, 'data:' ) ) {
            update_user_meta( $user_id, self::META_AVATAR_SOURCE, $url );
        } else {
            delete_user_meta( $user_id, self::META_AVATAR_SOURCE );
        }

        if ( ! $url ) {
            return $updated;
        }

        $existing_id = (int) get_user_meta( $user_id, self::META_AVATAR_ID, true );
        $stored_hash = (string) get_user_meta( $user_id, self::META_AVATAR_HASH, true );
        $new_hash    = self::hash_remote( $url );
        if ( ! $url ) {
            return $updated;
        }

        if ( 'fill_blanks' === $policy && $existing_id ) {
            // error_log( sprintf( '[VCS][ProfileSync] Skipping avatar download: fill_blanks policy and existing avatar ID %d for user %d', $existing_id, $user_id ) ); // Commented out for production per WPCS.
            return $updated;
        }

        if ( 'overwrite' === $policy && $stored_hash && $stored_hash === $new_hash && $existing_id ) {
            return $updated;
        }

        $id = Avatar::download_and_attach( $url, $user_id );
        if ( ! $id ) {
            // error_log( sprintf( '[VCS][ProfileSync] Avatar download failed for user %d, provider=%s, url=%s', $user_id, (string) ( $data['provider'] ?? '' ), $url ) ); // Commented out for production per WPCS.
        }
        if ( $id ) {
            update_user_meta( $user_id, self::META_AVATAR_ID, $id );
            delete_user_meta( $user_id, self::META_AVATAR_SOURCE );
            if ( $new_hash ) {
                update_user_meta( $user_id, self::META_AVATAR_HASH, $new_hash );
            }
            $updated[] = 'avatar';
        }

        return $updated;
    }

    private static function log_email_skip( int $user_id, string $provider, string $reason ): void {
        $log = (array) get_user_meta( $user_id, self::META_EMAIL_LOG, true );
        $log[] = [
            'provider' => $provider,
            'reason'   => $reason,
            'time'     => current_time( 'mysql' ),
        ];
        if ( count( $log ) > 5 ) {
            $log = array_slice( $log, -5 );
        }
        update_user_meta( $user_id, self::META_EMAIL_LOG, $log );
        /**
         * Fires when an email overwrite is skipped.
         *
         * @param int    $user_id  User ID.
         * @param string $provider Provider slug.
         * @param string $reason   Reason code.
         */
        do_action( 'ventraconnect_sl_email_overwrite_skipped', $user_id, $provider, $reason );
        if ( apply_filters( 'ventraconnect_sl_log_email_overwrite_skip', true, $user_id, $provider, $reason ) ) {
            // error_log( sprintf( '[VCS] Email overwrite skipped for user %d via %s: %s', $user_id, $provider, $reason ) ); // Commented out for production per WPCS.
        }
    }

    private static function woo_store_prefill_bundle( int $user_id, array $data ): void {
        $wc = function_exists( 'WC' ) ? WC() : null;
        $bundle = [
            'first_name'    => (string) ( $data['first_name'] ?? '' ),
            'last_name'     => (string) ( $data['last_name'] ?? '' ),
            'email'         => (string) ( $data['email'] ?? '' ),
            'country_guess' => self::guess_country( (string) ( $data['locale'] ?? '' ) ),
        ];
        $bundle = array_filter( $bundle );
        if ( empty( $bundle ) ) {
            delete_user_meta( $user_id, 'ventraconnect_sl_checkout_prefill' );
            return;
        }
        if ( $wc && isset( $wc->session ) && $wc->session ) {
            $wc->session->set( 'ventraconnect_sl_checkout_prefill', $bundle );
        }
        update_user_meta( $user_id, 'ventraconnect_sl_checkout_prefill', $bundle );
    }

    private static function guess_country( string $locale ): string {
        if ( '' === $locale || false === strpos( $locale, '_' ) ) {
            return '';
        }
        $parts = explode( '_', $locale );
        $last  = strtoupper( array_pop( $parts ) );
        if ( strlen( $last ) === 2 ) {
            return $last;
        }
        return '';
    }

    private static function hash_remote( string $url ): string {
        if ( '' === $url ) {
            return '';
        }
        return substr( md5( $url ), 0, 12 );
    }

    public static function resync_user( int $user_id, string $provider = '' ): bool {
        $user_id = (int) $user_id;
        if ( $user_id <= 0 ) {
            return false;
        }
        $snapshot = get_user_meta( $user_id, self::META_SNAPSHOT, true );
        if ( ! is_array( $snapshot ) ) {
            return false;
        }
        $target_provider = $provider ? strtolower( $provider ) : strtolower( (string) ( $snapshot['provider'] ?? '' ) );
        if ( '' === $target_provider ) {
            return false;
        }
        $payload = [
            '__resync'        => true,
            'id'              => $snapshot['id'] ?? '',
            'email'           => $snapshot['email'] ?? '',
            'email_verified'  => ! empty( $snapshot['email_verified'] ),
            'name'            => $snapshot['display_name'] ?? '',
            'display_name'    => $snapshot['display_name'] ?? '',
            'first_name'      => $snapshot['first_name'] ?? '',
            'last_name'       => $snapshot['last_name'] ?? '',
            'avatar_url'      => $snapshot['avatar_url'] ?? '',
            'locale'          => $snapshot['locale'] ?? '',
        ];
        if ( ! empty( $snapshot['avatar_blob'] ) && is_array( $snapshot['avatar_blob'] ) ) {
            $payload['avatar_blob'] = $snapshot['avatar_blob'];
        }
        self::sync_on_login( $user_id, $target_provider, $payload );
        return true;
    }

    public static function ajax_resync_user() {
        if ( ! current_user_can( 'list_users' ) && ! current_user_can( 'edit_users' ) ) {
            wp_send_json_error(
                [ 'message' => __( 'You are not allowed to resync users.', 'ventraconnect-social-login' ) ],
                403
            );
        }
        // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.MissingUnslash,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nonce is validated via check_ajax_referer(); user_id is sanitized via absint().
        $user_id_raw = isset( $_POST['user_id'] ) ? wp_unslash( $_POST['user_id'] ) : '';
        $user_id     = absint( $user_id_raw );
        if ( $user_id <= 0 ) {
            wp_send_json_error( [ 'message' => __( 'Invalid user ID.', 'ventraconnect-social-login' ) ], 400 );
        }
        check_ajax_referer( 'ventraconnect_sl_resync_user_' . $user_id, 'nonce' );
        if ( ! current_user_can( 'edit_user', $user_id ) ) {
            wp_send_json_error( [ 'message' => __( 'You do not have permission to resync this user.', 'ventraconnect-social-login' ) ] );
        }
        $provider = isset( $_POST['provider'] ) ? sanitize_text_field( wp_unslash( $_POST['provider'] ) ) : '';
        $result = self::resync_user( $user_id, $provider );
        if ( ! $result ) {
            wp_send_json_error( [ 'message' => __( 'No stored profile snapshot available for resync.', 'ventraconnect-social-login' ) ] );
        }
        $summary = (array) get_user_meta( $user_id, self::META_LAST_SYNC_FIELDS, true );
        $time    = (string) get_user_meta( $user_id, self::META_LAST_SYNC_TIME, true );
        wp_send_json_success( [
            'user_id'  => $user_id,
            'provider' => $provider ?: (string) get_user_meta( $user_id, 'ventraconnect_sl_last_provider', true ),
            'fields'   => (array) ( $summary['fields'] ?? [] ),
            'synced_at'=> $time,
        ] );
    }

    public static function ajax_resync_bulk() {
        if ( ! current_user_can( 'list_users' ) && ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error(
                [ 'message' => __( 'You are not allowed to resync users.', 'ventraconnect-social-login' ) ],
                403
            );
        }
        check_ajax_referer( 'ventraconnect_sl_resync_bulk', 'nonce' );
        // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.MissingUnslash,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nonce verified above; this reads the raw provider before sanitizing.
        $provider_raw = isset( $_POST['provider'] ) ? wp_unslash( $_POST['provider'] ) : '';
        $provider     = sanitize_key( $provider_raw );
        $dry_run      = ! empty( $_POST['dry_run'] );
        $batch        = isset( $_POST['batch'] ) ? absint( wp_unslash( $_POST['batch'] ) ) : 20;
        if ( $batch <= 0 ) { $batch = 20; }
        $batch = min( $batch, 100 );

    // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Required for user sync, only runs in admin/bulk actions, not on every page load.
    $meta_query = [
            [
                'key'     => self::META_SNAPSHOT,
                'compare' => 'EXISTS',
            ],
        ];
        if ( $provider ) {
            $meta_query[] = [
                'key'   => 'ventraconnect_sl_last_provider',
                'value' => $provider,
            ];
        }

        if ( $dry_run ) {
            $query = new \WP_User_Query( [
                // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Required for user sync, only runs in admin/bulk actions, not on every page load.
                'meta_query'  => $meta_query,
                'fields'      => 'ID',
                'number'      => 1,
                'count_total' => true,
            ] );
            wp_send_json_success( [
                'total'    => (int) $query->get_total(),
                'provider' => $provider,
            ] );
        }

        $cooldown_key = 'ventraconnect_sl_resync_cd_' . md5( $provider ?: 'all' );
        if ( get_transient( $cooldown_key ) ) {
            wp_send_json_error( [ 'message' => __( 'Bulk resync is cooling down. Please try again shortly.', 'ventraconnect-social-login' ) ] );
        }

        $query = new \WP_User_Query( [
            // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Required for user sync, only runs in admin/bulk actions, not on every page load.
            'meta_query'  => $meta_query,
            'fields'      => 'ID',
            'number'      => $batch,
            'orderby'     => 'ID',
            'order'       => 'ASC',
            'count_total' => true,
        ] );
        $ids = (array) $query->get_results();
        if ( empty( $ids ) ) {
            wp_send_json_success( [
                'processed' => 0,
                'provider'  => $provider,
            ] );
        }

        $processed = 0;
        $skipped   = 0;
        foreach ( $ids as $id ) {
            if ( self::resync_user( (int) $id, $provider ) ) {
                $processed++;
            } else {
                $skipped++;
            }
        }

        set_transient( $cooldown_key, time(), 30 );

        wp_send_json_success( [
            'processed' => $processed,
            'skipped'   => $skipped,
            'provider'  => $provider,
            'batch'     => $batch,
            'remaining' => max( 0, (int) $query->get_total() - ( $processed + $skipped ) ),
        ] );
    }
}

// Auto-initialize on load
\VentraConnect\SocialLogin\Services\Profile_Sync::init();
