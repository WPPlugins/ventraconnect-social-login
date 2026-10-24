<?php
namespace VentraConnect\SocialLogin;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * What a final-policy callback sees, and the only thing it can do: deny.
 *
 * Passed to the `ventraconnect_sl_collect_creation_denials` action. There is deliberately no way to
 * allow, to clear a denial, or to alter the facts of the request; denials only accumulate.
 */
final class Creation_Request {
    /** @var string */
    private $method;
    /** @var string */
    private $provider;
    /** @var string */
    private $email;
    /** @var string */
    private $context;
    /** @var string */
    private $scope;
    /** @var string[] */
    private $denials = [];

    public function __construct( string $method, string $provider, string $email, string $context, string $scope ) {
        $this->method   = $method;
        $this->provider = $provider;
        $this->email    = $email;
        $this->context  = $context;
        $this->scope    = $scope;
    }

    /** 'social' | 'magic_link' | 'otp_email'. */
    public function method(): string { return $this->method; }

    /** Provider slug for social logins, otherwise the method key. */
    public function provider(): string { return $this->provider; }

    /** Email address of the account about to be created ('' when the provider gave none). */
    public function email(): string { return $this->email; }

    /** Context established by a verified claim or a validated OAuth state. Never client-supplied. */
    public function context(): string { return $this->context; }

    /** Policy scope family of the context, e.g. 'woocommerce'. */
    public function scope(): string { return $this->scope; }

    /**
     * Refuse the account creation. Cannot be undone by any later callback or filter.
     *
     * @param string $reason Short machine-readable reason (sanitized).
     * @param string $message Optional user-facing message.
     */
    public function deny( string $reason = 'denied', string $message = '' ): void {
        $this->denials[] = [
            'code'    => sanitize_key( $reason ) ?: 'denied',
            'message' => $message,
        ];
    }

    public function is_denied(): bool { return ! empty( $this->denials ); }

    /** First denial as [code, message], or null. */
    public function first_denial(): ?array {
        return $this->denials ? $this->denials[0] : null;
    }
}
