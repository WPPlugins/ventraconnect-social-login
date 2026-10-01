<?php
namespace VentraConnect\SocialLogin\Admin\Notices;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Admin notices manager.
 */
class AdminNotices {
    private const HALLOWEEN_META_KEY   = 'ventraconnect_sl_dismissed_halloween_26';
    private const HALLOWEEN_START      = '2026-10-05 00:00:00';
    private const HALLOWEEN_END        = '2026-11-02 23:59:59';
    private const HALLOWEEN_FINAL_PUSH = '2026-10-30 00:00:00';

    public function register(): void {
        add_action( 'admin_notices', [ $this, 'display_halloween_notice' ] );
        add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_scripts' ] );
        add_action( 'wp_ajax_ventraconnect_sl_dismiss_halloween', [ $this, 'ajax_dismiss_halloween' ] );
    }

    private function should_display_halloween_notice(): bool {
        if ( \VentraConnect\SocialLogin\Pro_Gates::is_pro() ) {
            return false;
        }

        if ( ! current_user_can( 'manage_options' ) ) {
            return false;
        }

        $tz       = wp_timezone();
        $now      = current_datetime();
        $start_dt = new \DateTime( self::HALLOWEEN_START, $tz );
        $end_dt   = new \DateTime( self::HALLOWEEN_END, $tz );
        $push_dt  = new \DateTime( self::HALLOWEEN_FINAL_PUSH, $tz );

        if ( $now < $start_dt || $now > $end_dt ) {
            return false;
        }

        $dismissed_val = get_user_meta( get_current_user_id(), self::HALLOWEEN_META_KEY, true );

        if ( $dismissed_val ) {
            $dismissed_timestamp = (int) $dismissed_val;

            if ( $now >= $push_dt ) {
                if ( $dismissed_timestamp < $push_dt->getTimestamp() ) {
                    return true;
                }
                return false;
            } else {
                $five_days_ago = $now->getTimestamp() - ( 5 * DAY_IN_SECONDS );
                if ( $dismissed_timestamp > $five_days_ago ) {
                    return false;
                }
            }
        }

        return true;
    }

    public function enqueue_scripts(): void {
        if ( ! $this->should_display_halloween_notice() ) {
            return;
        }

        wp_enqueue_style(
            'ventraconnect-sl-halloween-style',
            VENTRACONNECT_SL_PLUGIN_URL . 'assets/css/halloween-notice.css',
            [],
            VENTRACONNECT_SL_VERSION
        );

        wp_enqueue_script(
            'ventraconnect-sl-halloween',
            VENTRACONNECT_SL_PLUGIN_URL . 'assets/js/halloween-notice.js',
            [],
            VENTRACONNECT_SL_VERSION,
            true
        );

        wp_localize_script(
            'ventraconnect-sl-halloween',
            'vcsl_halloween',
            [
                'ajax_url' => admin_url( 'admin-ajax.php' ),
                'nonce'    => wp_create_nonce( 'ventraconnect_sl_dismiss_halloween' ),
            ]
        );
    }

    public function display_halloween_notice(): void {
        if ( ! $this->should_display_halloween_notice() ) {
            return;
        }

        $upgrade_url = 'https://wpventra.com/pricing/';
        $logo_url    = VENTRACONNECT_SL_PLUGIN_URL . 'assets/img/logo/VentraConnectLogo.svg';
        ?>
        <div class="notice is-dismissible ventraconnect-sl-halloween-notice">
            <div class="vcsl-notice-logo">
                <img src="<?php echo esc_url( $logo_url ); ?>" alt="<?php esc_attr_e( 'VentraConnect Logo', 'ventraconnect-social-login' ); ?>">
            </div>
            <div class="vcsl-notice-content">
                <div class="vcsl-notice-eyebrow-row">
                    <span class="vcsl-notice-eyebrow">🎃 <?php esc_html_e( 'HALLOWEEN 2026', 'ventraconnect-social-login' ); ?></span>
                    <span class="vcsl-notice-badge"><?php esc_html_e( '50% OFF', 'ventraconnect-social-login' ); ?></span>
                </div>
                <p class="vcsl-notice-title">
                    <?php esc_html_e( 'Upgrade to VentraConnect Pro', 'ventraconnect-social-login' ); ?>
                </p>
                <p class="vcsl-notice-desc">
                    <?php esc_html_e( 'WooCommerce, Membership & LMS integrations, Passwords Phaseout, analytics and more.', 'ventraconnect-social-login' ); ?>
                </p>
                <div class="vcsl-notice-actions">
                    <a href="<?php echo esc_url( $upgrade_url ); ?>" class="vcsl-notice-cta" target="_blank" rel="noopener noreferrer">
                        <?php esc_html_e( 'Get 50% Off →', 'ventraconnect-social-login' ); ?>
                    </a>
                </div>
            </div>
        </div>
        <?php
    }

    public function ajax_dismiss_halloween(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( [ 'message' => __( 'Forbidden', 'ventraconnect-social-login' ) ], 403 );
        }

        $nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        if ( ! wp_verify_nonce( $nonce, 'ventraconnect_sl_dismiss_halloween' ) ) {
            wp_send_json_error( [ 'message' => __( 'Invalid nonce', 'ventraconnect-social-login' ) ], 403 );
        }

        update_user_meta( get_current_user_id(), self::HALLOWEEN_META_KEY, current_datetime()->getTimestamp() );
        wp_send_json_success();
    }
}
