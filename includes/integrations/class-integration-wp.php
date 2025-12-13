<?php
namespace VentraConnect\SocialLogin\Integrations;

use VentraConnect\SocialLogin\Buttons;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * WordPress login/register integration.
 */
class WP_Integration {
    private $buttons;
    public function __construct( Buttons $buttons ) { $this->buttons = $buttons; }

    public function register() {
        add_action( 'login_form', [ $this, 'login_buttons' ] );
        add_action( 'register_form', [ $this, 'register_buttons' ] );
        add_action( 'comment_form_top', [ $this, 'comment_buttons' ] );
        add_filter( 'ventraconnect_sl_oauth_state_extra', [ $this, 'augment_state' ], 10, 3 );
    }

    public function login_buttons() { $this->buttons->render( 'wp_login' ); }
    public function register_buttons() { $this->buttons->render( 'wp_register' ); }
    public function comment_buttons() { $this->buttons->render( 'wp_comments' ); }

    public function augment_state( array $extras, string $provider, string $context ): array {
        if ( 'wp_comments' !== $context ) {
            return $extras;
        }
        if ( empty( $extras['redirect_to'] ) ) {
            $current = $this->current_url();
            if ( $current ) {
                $extras['redirect_to'] = $current;
            }
        }
        if ( empty( $extras['ventraconnect_sl_ctx'] ) ) {
            $extras['ventraconnect_sl_ctx'] = 'comments';
        }
        return $extras;
    }

    private function current_url(): string {
        $host        = sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ?? '' ) );
        $request_uri = sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ) );
        if ( '' === $host || '' === $request_uri ) {
            return '';
        }
        $scheme = is_ssl() ? 'https://' : 'http://';
        return esc_url_raw( $scheme . $host . $request_uri );
    }
}
