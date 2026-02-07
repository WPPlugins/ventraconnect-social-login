<?php
namespace VentraConnect\SocialLogin\Diagnostics;

if ( ! defined( 'ABSPATH' ) ) { exit; }

class Tools {
    /**
     * Run full site-level diagnostics: health snapshot + derived checks.
     *
     * @return array {
     *   @type array $snapshot Snapshot from Health::get_snapshot().
     *   @type array $checks   Derived checks.
     * }
     */
    public static function run_full(): array {
        // Hardening: ensure only admins (or equivalent) can run full diagnostics,
        // even if this method is called outside the AJAX handler.
        if ( ! current_user_can( 'manage_options' ) ) {
            return [
                'snapshot' => [],
                'checks'   => [
                    'permission' => [
                        'ok'     => false,
                        'detail' => 'Insufficient permissions to run diagnostics.',
                    ],
                ],
            ];
        }

        $snapshot = Health::get_snapshot();
        $checks   = [];

        // External HTTP connectivity (neutral target).
        $ext_ok     = true;
        $ext_detail = '';
        if ( function_exists( 'wp_remote_get' ) ) {
            $resp = wp_remote_get(
                'https://wordpress.org/',
                [
                    'timeout'     => 10,
                    'redirection' => 3,
                    'sslverify'   => true,
                ]
            );

            if ( is_wp_error( $resp ) ) {
                $ext_ok     = false;
                $ext_detail = sprintf(
                    'External HTTP request failed: %1$s – %2$s. This may indicate firewall, DNS, or TLS issues on the server.',
                    $resp->get_error_code(),
                    $resp->get_error_message()
                );
            } else {
                $code = wp_remote_retrieve_response_code( $resp );
                if ( $code >= 200 && $code < 400 ) {
                    $ext_ok     = true;
                    $ext_detail = 'External HTTP appears reachable (wordpress.org responded successfully).';
                } else {
                    $ext_ok     = false;
                    $ext_detail = sprintf(
                        'External HTTP request returned HTTP %d. This may indicate outgoing HTTP issues or upstream problems.',
                        $code
                    );
                }
            }
        } else {
            $ext_ok     = false;
            $ext_detail = 'wp_remote_get() is unavailable; cannot perform external HTTP diagnostics.';
        }

        $checks['external_http'] = [
            'ok'     => $ext_ok,
            'detail' => $ext_detail,
        ];

        // Options API write/read test (non-destructive, temporary key).
        $opt_ok     = false;
        $opt_detail = '';
        $key        = 'ventraconnect_sl_diag_' . ( function_exists( 'wp_generate_uuid4' ) ? wp_generate_uuid4() : wp_generate_password( 16, false ) );
        $value      = time();

        try {
            $updated = update_option( $key, $value, false );
            $read    = get_option( $key, null );
            delete_option( $key );

            if ( null !== $read && (int) $read === (int) $value ) {
                $opt_ok     = true;
                $opt_detail = 'Options API write/read test succeeded.';
            } elseif ( $updated && null === $read ) {
                $opt_ok     = false;
                $opt_detail = 'Options API write/read test could not confirm stored value; this may indicate database or caching issues.';
            } else {
                $opt_ok     = false;
                $opt_detail = 'Options API write/read test failed – this may indicate database issues or blocked option writes.';
            }
        } catch ( \Throwable $e ) {
            $opt_ok     = false;
            $opt_detail = 'Options API write/read test threw an error: ' . $e->getMessage();
        }

        $checks['options_write'] = [
            'ok'     => $opt_ok,
            'detail' => $opt_detail,
        ];

        // wp_mail capability check (no actual email sent).
        $mail_ok     = function_exists( 'wp_mail' );
        $mail_detail = $mail_ok
            ? 'wp_mail() is available. Actual delivery still depends on your mail server or SMTP plugin.'
            : 'wp_mail() is not available or has been removed; email-based flows may not work correctly.';

        $checks['wp_mail'] = [
            'ok'     => $mail_ok,
            'detail' => $mail_detail,
        ];

        $checks = apply_filters(
            'ventraconnect_sl_diagnostics_checks',
            $checks,
            $snapshot
        );

        return [
            'snapshot' => $snapshot,
            'checks'   => $checks,
        ];
    }
}
