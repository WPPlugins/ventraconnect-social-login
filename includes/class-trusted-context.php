<?php
namespace VentraConnect\SocialLogin;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Server-verifiable context claims for Magic Link and Email OTP requests.
 *
 * A claim states "this form was rendered by this site for context X, method M". It is a public
 * statement, not a credential: it is NOT bound to a user or session, so it survives full-page caching.
 * What it prevents is a client choosing its own policy context. It is bound to:
 *   - the site (blog ID), so a claim cannot cross sites of a network sharing one key;
 *   - the authentication method, so a Magic Link claim is useless for OTP and vice versa;
 *   - the canonical context, so the context cannot be swapped independently of the claim;
 *   - an issue/expiry window (default 24h, at most 48h), so stale pages stop vouching for old contexts.
 * The policy scope is NOT carried in the claim: it is derived from the context each time a claim is verified,
 * so nobody (including the code issuing the claim) can choose or empty it.
 *
 * Format: v1.<base64url(JSON payload)>.<base64url(HMAC-SHA256)>. The key derives from wp_salt('auth').
 *
 * The WordPress AJAX nonce is deliberately NOT used as context authentication.
 *
 * Statuses returned by verification:
 *   absent   no claim supplied (legacy client; behaves exactly as before unless a site requires claims)
 *   verified claim is authentic, current and bound to the expected method/site
 *   expired  authentic but past its expiry (only when expiry is enforced)
 *   invalid  anything else (bad format, signature, version, site, method, context)
 * A present-but-not-verified claim must never be treated as "absent".
 */
final class Trusted_Context {
    const VERSION        = 1;
    const REQUEST_PARAM  = 'context_claim';
    const META_KEY       = 'ctx_claim';
    const DEFAULT_TTL    = DAY_IN_SECONDS;
    const MIN_TTL        = 300;
    const MAX_TTL        = 2 * DAY_IN_SECONDS; // Beyond the logged-out nonce lifetime a cached form fails anyway.
    const CLOCK_SKEW     = 300;
    const ISSUE_BUCKET   = HOUR_IN_SECONDS; // Stable output within the hour for cache validators.
    const MAX_CLAIM_LEN  = 1024;
    // Cached-page compatibility only (see from_cached_request()): oldest original issue time still accepted.
    const CACHED_PAGE_MAX_AGE = 35 * DAY_IN_SECONDS;
    const METHODS        = [ 'magic_link', 'otp_email' ];

    /**
     * Canonical form of a context carried by a signed claim, or '' when it is not acceptable.
     * Strict on purpose: it must fit the VARCHAR(64) token column the claim's context is stored in.
     * Not used for server-originated OAuth state contexts (see normalize_context()).
     */
    public static function canonical_context( $context ): string {
        $context = strtolower( trim( (string) $context ) );
        return ( '' !== $context && 1 === preg_match( '/^[a-z0-9_-]{1,64}$/', $context ) ) ? $context : '';
    }

    /**
     * Normalization for contexts that are not stored in the token table (OAuth state, scope mapping):
     * the same sanitize_key() the OAuth callback applies, with no length limit.
     */
    public static function normalize_context( $context ): string {
        return is_scalar( $context ) ? sanitize_key( (string) $context ) : '';
    }

    /**
     * Policy scope family for a context. Empty for ordinary WordPress surfaces.
     * Add-ons own the policy for a scope; this only names the family.
     *
     * Built-in families are authoritative: the filter can assign a scope to a context Core does not
     * classify, but it can never change or clear a built-in scope (e.g. turn 'woocommerce' into '').
     */
    public static function scope_for_context( string $context ): string {
        $context = self::normalize_context( $context );
        if ( '' === $context ) {
            return '';
        }
        if ( 'checkout' === $context || 0 === strpos( $context, 'wc_' ) ) {
            return 'woocommerce';
        }
        foreach ( [ 'learndash', 'learnpress', 'lifterlms', 'tutor', 'memberpress', 'pmpro', 'buddypress', 'ultimate_member' ] as $family ) {
            if ( 0 === strpos( $context, $family . '_' ) ) {
                return $family;
            }
        }
        if ( 0 === strpos( $context, 'ultimatemember_' ) ) {
            return 'ultimate_member';
        }
        /**
         * Assign a policy scope to a context that Core does not classify.
         *
         * Only consulted for unclassified contexts; built-in scopes cannot be changed or removed.
         *
         * @param string $scope   '' (no scope).
         * @param string $context Normalized context.
         */
        $filtered = apply_filters( 'ventraconnect_sl_policy_scope_for_context', '', $context );
        return is_string( $filtered ) && 1 === preg_match( '/^[a-z0-9_]{1,32}$/', $filtered ) ? $filtered : '';
    }

    /**
     * Claim lifetime in seconds.
     */
    public static function ttl(): int {
        $ttl = (int) apply_filters( 'ventraconnect_sl_context_claim_ttl', self::DEFAULT_TTL );
        return max( self::MIN_TTL, min( self::MAX_TTL, $ttl ) );
    }

    /**
     * Issue a claim for a form rendered now, for this site. Returns '' when the context or method is not acceptable.
     *
     * Intended for Core and for add-ons rendering their own Magic Link / OTP forms. There are deliberately no
     * overrides: time, site and lifetime are the server's, and the policy scope is not part of the claim at all
     * (it is derived from the context whenever the claim is verified).
     *
     * @param string $context Context the form represents (e.g. 'wp_login', 'wc_woocommerce_review_order_before_payment').
     * @param string $method  'magic_link' | 'otp_email'.
     */
    public static function issue( string $context, string $method ): string {
        $context = self::canonical_context( $context );
        if ( '' === $context || ! in_array( $method, self::METHODS, true ) ) {
            return '';
        }
        $now  = time();
        $iat  = $now - ( $now % self::ISSUE_BUCKET );
        $data = [
            'v' => self::VERSION,
            'b' => self::blog_id(),
            'c' => $context,
            'm' => $method,
            'i' => $iat,
            'e' => $iat + self::ttl(),
        ];
        $payload = self::b64( (string) wp_json_encode( $data ) );
        return 'v' . self::VERSION . '.' . $payload . '.' . self::b64( self::mac( $payload ) );
    }

    /**
     * Verify a claim presented with a request for a method (authenticity, binding and freshness).
     *
     * @param string $claim  Raw claim string.
     * @param string $method Method the request is for.
     * @return array{status:string,context:string,scope:string,method:string,claim:string,reason:string}
     */
    public static function verify( string $claim, string $method ): array {
        return self::check( $claim, $method, true );
    }

    /**
     * @param bool $enforce_expiry False only for claims stored with an already-issued token, which has its own expiry.
     * @param int  $max_age        When > 0, the claim is 'expired' once its ORIGINAL issue time is older than this
     *                             (cached-page compatibility; its own expiry is then not the limit).
     */
    private static function check( string $claim, string $method, bool $enforce_expiry, int $max_age = 0 ): array {
        $result = self::result( 'invalid', $claim );
        $now    = time();

        if ( '' === $claim || strlen( $claim ) > self::MAX_CLAIM_LEN || ! in_array( $method, self::METHODS, true ) ) {
            $result['reason'] = 'malformed';
            return $result;
        }
        $parts = explode( '.', $claim );
        if ( 3 !== count( $parts ) ) {
            $result['reason'] = 'malformed';
            return $result;
        }
        if ( 'v' . self::VERSION !== $parts[0] ) {
            $result['reason'] = 'version';
            return $result;
        }
        $given = self::unb64( $parts[2] );
        if ( '' === $given || ! hash_equals( self::mac( $parts[1] ), $given ) ) {
            $result['reason'] = 'signature';
            return $result;
        }
        $data = json_decode( self::unb64( $parts[1] ), true );
        if ( ! is_array( $data ) ) {
            $result['reason'] = 'payload';
            return $result;
        }
        $context = isset( $data['c'] ) && is_string( $data['c'] ) ? self::canonical_context( $data['c'] ) : '';
        if (
            ! isset( $data['v'], $data['b'], $data['m'], $data['i'], $data['e'] )
            || self::VERSION !== $data['v']
            || ! is_int( $data['b'] ) || ! is_int( $data['i'] ) || ! is_int( $data['e'] )
            || ! is_string( $data['m'] )
            || '' === $context
            || $context !== $data['c']
            || $data['e'] <= $data['i']
            || ( $data['e'] - $data['i'] ) > self::MAX_TTL
        ) {
            $result['reason'] = 'payload';
            return $result;
        }
        if ( $data['b'] !== self::blog_id() ) {
            $result['reason'] = 'site';
            return $result;
        }
        if ( $data['m'] !== $method ) {
            $result['reason'] = 'method';
            return $result;
        }
        if ( $data['i'] > $now + self::CLOCK_SKEW ) {
            $result['reason'] = 'future';
            return $result;
        }
        if ( $enforce_expiry && $now > $data['e'] ) {
            $result['status'] = 'expired';
            $result['reason'] = 'expired';
            return $result;
        }
        if ( $max_age > 0 && ( $now - $data['i'] ) > $max_age ) {
            $result['status'] = 'expired';
            $result['reason'] = 'max_age';
            return $result;
        }

        $result['status']  = 'verified';
        $result['reason']  = '';
        $result['context'] = $context;
        $result['scope']   = self::scope_for_context( $context ); // Authoritative, current mapping.
        $result['method']  = $method;
        return $result;
    }

    /**
     * Claim carried by the current AJAX request, checked for a method.
     *
     * @param string $posted_context The legacy plain 'context' field the client sent ('' when none).
     */
    public static function from_request( string $method, string $posted_context = '' ): array {
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- callers verify the AJAX nonce; the claim is authenticated by its own signature.
        if ( isset( $_POST[ self::REQUEST_PARAM ] ) && ! is_string( $_POST[ self::REQUEST_PARAM ] ) ) {
            return self::result( 'invalid', '', 'malformed' ); // e.g. context_claim[]=x: present, so never "absent".
        }
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- see above.
        $raw = isset( $_POST[ self::REQUEST_PARAM ] ) ? trim( wp_unslash( $_POST[ self::REQUEST_PARAM ] ) ) : '';
        if ( '' === $raw ) {
            return self::result( 'absent', '' );
        }
        $result = self::verify( $raw, $method );
        if ( 'verified' === $result['status'] ) {
            $posted = strtolower( trim( $posted_context ) );
            if ( '' !== $posted && $posted !== $result['context'] ) {
                // A client that names one context and presents a claim for another is tampering.
                return self::result( 'invalid', $raw, 'context_mismatch' );
            }
        }
        return $result;
    }

    /**
     * Claim carried by a request from a cached page whose WordPress nonce no longer validates.
     *
     * Only for Token_Auth's cached-page compatibility path. Unlike from_request(): the claim and the posted
     * context are both required and must match, and the claim is accepted until its ORIGINAL issue time is
     * CACHED_PAGE_MAX_AGE old, so a page held by a long-lived page or browser cache can still be used. Nothing is
     * renewed or re-issued. A missing claim is 'invalid' here, never 'absent'.
     *
     * @param string $posted_context The plain 'context' field the client sent.
     */
    public static function from_cached_request( string $method, string $posted_context ): array {
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- this IS the substitute for the nonce; the claim is authenticated by its own signature.
        $raw = isset( $_POST[ self::REQUEST_PARAM ] ) && is_string( $_POST[ self::REQUEST_PARAM ] ) ? trim( wp_unslash( $_POST[ self::REQUEST_PARAM ] ) ) : '';
        if ( '' === $raw ) {
            return self::result( 'invalid', '', 'missing' );
        }
        $result = self::check( $raw, $method, false, self::CACHED_PAGE_MAX_AGE );
        if ( 'verified' === $result['status'] && strtolower( trim( $posted_context ) ) !== $result['context'] ) {
            return self::result( 'invalid', $raw, 'context_mismatch' );
        }
        return $result;
    }

    /**
     * Claim persisted with an issued token. Authenticity only: the token has its own expiry.
     *
     * A token that carries a claim which no longer verifies is 'invalid', never 'absent'.
     *
     * @param array<string,mixed> $row Token table row.
     */
    public static function from_token_row( array $row, string $method ): array {
        $meta = isset( $row['meta'] ) ? maybe_unserialize( $row['meta'] ) : [];
        if ( ! is_array( $meta ) || ! array_key_exists( self::META_KEY, $meta ) ) {
            return self::result( 'absent', '' );
        }
        $claim  = is_string( $meta[ self::META_KEY ] ) ? $meta[ self::META_KEY ] : '';
        $result = self::check( $claim, $method, false );
        if ( 'verified' === $result['status'] ) {
            $row_context = isset( $row['context'] ) ? strtolower( trim( (string) $row['context'] ) ) : '';
            if ( $row_context !== $result['context'] ) {
                return self::result( 'invalid', $claim, 'row_context' );
            }
        }
        return $result;
    }

    /**
     * Trust derived from a validated OAuth state. The state is a single-use server-side record, so
     * its context is server-originated; no request value participates.
     *
     * @param mixed $state Validated OAuth state array, or anything else (-> 'absent').
     */
    public static function from_oauth_state( $state ): array {
        if ( ! is_array( $state ) ) {
            return self::result( 'absent', '' );
        }
        // Same precedence and normalization as OAuth::handle_callback(), and no length limit: this context is
        // server-originated and never stored in the token table. A context that normalizes to nothing is
        // "absent" (legacy behaviour, and refused under strict mode), never a scope of its own.
        $context = self::normalize_context( $state['context'] ?? '' );
        if ( '' === $context ) {
            $context = self::normalize_context( $state['ventraconnect_sl_ctx'] ?? '' );
        }
        if ( '' === $context ) {
            return self::result( 'absent', '' );
        }
        $result            = self::result( 'verified', '' );
        $result['context'] = $context;
        $result['scope']   = self::scope_for_context( $context );
        $result['method']  = 'social';
        $result['reason']  = '';
        return $result;
    }

    /**
     * Token meta with the verified claim attached (unchanged when there is none).
     *
     * @param array<string,mixed> $meta
     * @param array<string,mixed> $trust Result of from_request().
     * @return array<string,mixed>
     */
    public static function attach_to_meta( array $meta, array $trust ): array {
        if ( 'verified' === ( $trust['status'] ?? '' ) && ! empty( $trust['claim'] ) ) {
            $meta[ self::META_KEY ] = (string) $trust['claim'];
        }
        return $meta;
    }

    /**
     * Error payload for a rejected claim (HTTP 400).
     *
     * @return array{code:string,message:string}
     */
    public static function rejection( array $trust ): array {
        if ( 'expired' === ( $trust['status'] ?? '' ) ) {
            return [
                'code'    => 'context_expired',
                'message' => __( 'This page has expired. Please reload the page and try again.', 'ventraconnect-social-login' ),
            ];
        }
        return [
            'code'    => 'invalid_context',
            'message' => __( 'This request could not be verified. Please reload the page and try again.', 'ventraconnect-social-login' ),
        ];
    }

    /* ---------------- internals ---------------- */

    private static function result( string $status, string $claim, string $reason = '' ): array {
        return [
            'status'  => $status,
            'context' => '',
            'scope'   => '',
            'method'  => '',
            'claim'   => $claim,
            'reason'  => $reason,
        ];
    }

    private static function blog_id(): int {
        return (int) get_current_blog_id();
    }

    private static function mac( string $payload_b64 ): string {
        return hash_hmac( 'sha256', 'ventraconnect-sl-context|v' . self::VERSION . '|' . $payload_b64, wp_salt( 'auth' ), true );
    }

    private static function b64( string $raw ): string {
        return rtrim( strtr( base64_encode( $raw ), '+/', '-_' ), '=' );
    }

    private static function unb64( string $text ): string {
        if ( '' === $text || 1 !== preg_match( '/^[A-Za-z0-9_-]+$/', $text ) ) {
            return '';
        }
        $decoded = base64_decode( strtr( $text, '-_', '+/' ), true );
        // Canonical form only: trailing bits of the last character must not be malleable.
        return ( false === $decoded || self::b64( $decoded ) !== $text ) ? '' : $decoded;
    }
}
