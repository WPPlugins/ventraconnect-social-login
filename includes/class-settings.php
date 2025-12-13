<?php
namespace VentraConnect\SocialLogin;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Admin Settings orchestrator for VentraConnect Social Login.
 *
 * Wires the Settings API, builds state via Persistence, and delegates all
 * markup to renderers. Avoids direct option reads/writes in favor of
 * Admin\Settings\Persistence. No behavior or HTML structure changes here.
 */
class Settings {
    /**
     * Persistence service for settings/options (read/write helpers).
     *
     * @var \VentraConnect\SocialLogin\Admin\Settings\Persistence
     */
    private $persistence;
    /**
     * Fields renderer for settings UI.
     *
     * @var \VentraConnect\SocialLogin\Admin\Settings\FieldsRenderer
     */
    private $fields_renderer;
    /**
     * Sanitizer for settings payloads (used via static methods).
     *
     * @var \VentraConnect\SocialLogin\Admin\Settings\Sanitizer
     */
    private $sanitizer;

    public function __construct() {
        $this->persistence = new \VentraConnect\SocialLogin\Admin\Settings\Persistence();
        $this->fields_renderer = new \VentraConnect\SocialLogin\Admin\Settings\FieldsRenderer();
        $this->sanitizer = new \VentraConnect\SocialLogin\Admin\Settings\Sanitizer();
    // Integrations preview is disabled in this build
    }
    /**
     * Hook admin menus and settings handlers.
     */
    public function hooks() {
        // Settings API registration remains here for now
        add_action( 'admin_init', [ $this, 'register_settings' ] );
        // Delegate other hooks to the admin ServiceProvider to decouple responsibilities
        if ( is_admin() ) {
            ( new \VentraConnect\SocialLogin\Admin\ServiceProvider() )->register();
        }
    }

    /**
     * Register settings with the WordPress Settings API.
     */
    public function register_settings() {
        register_setting( 'ventraconnect_sl_settings_group', 'ventraconnect_sl_settings', [ $this, 'sanitize' ] );
    }

    /**
     * Sanitize input values and persist mirrors.
     *
     * @param array $input Raw input from Settings API
     */
    public function sanitize( $input ) {
        if ( ! current_user_can( 'manage_options' ) ) {
            return \VentraConnect\SocialLogin\Admin\Settings\Persistence::getSettings();
        }
        // Use pure sanitizer to produce settings array without side effects.
        $existing = \VentraConnect\SocialLogin\Admin\Settings\Persistence::getSettings();
        $out = \VentraConnect\SocialLogin\Admin\Settings\Sanitizer::sanitizeAll( (array) $input, (array) $existing );

        $pro_active = ( defined( 'VENTRACONNECT_SL_PRO_ACTIVE' ) && VENTRACONNECT_SL_PRO_ACTIVE );
        if ( ! $pro_active && defined( 'VENTRACONNECT_SL_PRO_ACTIVE' ) ) {
            $pro_active = VENTRACONNECT_SL_PRO_ACTIVE;
        }

        // Side-effects / mirrors handled via Persistence to keep behavior identical
        if ( array_key_exists( 'button_style', (array) $input ) && isset( $out['button_style'] ) ) {
            \VentraConnect\SocialLogin\Admin\Settings\Persistence::setButtonStyle( (string) $out['button_style'] );
        }
        if ( array_key_exists( 'global_theme', (array) $input ) ) {
            $theme = in_array( $input['global_theme'], [ 'light','dark','minimal' ], true ) ? (string) $input['global_theme'] : 'light';
            \VentraConnect\SocialLogin\Admin\Settings\Persistence::setGlobalTheme( $theme );
        }
        if ( isset( $input['provider_theme'] ) && is_array( $input['provider_theme'] ) ) {
            foreach ( (array) $input['provider_theme'] as $slug => $theme ) {
                $slug  = sanitize_key( $slug );
                $theme = in_array( $theme, [ 'light','dark','minimal' ], true ) ? $theme : 'light';
                \VentraConnect\SocialLogin\Admin\Settings\Persistence::setProviderTheme( $slug, $theme );
            }
        }
        if ( isset( $input['provider_theme_override'] ) && is_array( $input['provider_theme_override'] ) ) {
            foreach ( (array) $input['provider_theme_override'] as $slug => $flag ) {
                $slug = sanitize_key( $slug );
                $value = empty( $flag ) ? 0 : 1;
                \VentraConnect\SocialLogin\Admin\Settings\Persistence::setProviderThemeOverride( $slug, (int) $value );
            }
        }
        if ( isset( $input['provider_text'] ) && is_array( $input['provider_text'] ) ) {
            foreach ( (array) $input['provider_text'] as $slug => $text ) {
                $slug  = sanitize_key( $slug );
                $text  = sanitize_text_field( (string) $text );
                \VentraConnect\SocialLogin\Admin\Settings\Persistence::setProviderText( $slug, $text );
            }
        }

        // Provider creds handled separately
        $in_creds = isset( $input['provider_creds'] ) ? (array) $input['provider_creds'] : ( ( isset( $input['credentials'] ) ? (array) $input['credentials'] : [] ) );
        $existing_creds = \VentraConnect\SocialLogin\Admin\Settings\Persistence::getProviderCreds();
        $slugs = [ 'google','facebook','github','microsoft','linkedin','slack','amazon','yahoo','wordpress','discord','spotify','line','twitter','tiktok','twitch','reddit' ];
        foreach ( $slugs as $slug ) {
            if ( isset( $in_creds[ $slug ] ) && is_array( $in_creds[ $slug ] ) ) {
                if ( array_key_exists( 'client_id', $in_creds[ $slug ] ) ) {
                    $existing_creds[ $slug ]['client_id'] = sanitize_text_field( $in_creds[ $slug ]['client_id'] );
                }
                if ( array_key_exists( 'client_secret', $in_creds[ $slug ] ) ) {
                    $existing_creds[ $slug ]['client_secret'] = sanitize_text_field( $in_creds[ $slug ]['client_secret'] );
                }
                if ( 'slack' === $slug && array_key_exists( 'team', $in_creds[ $slug ] ) ) {
                    $existing_creds[ $slug ]['team'] = sanitize_text_field( $in_creds[ $slug ]['team'] );
                }
            }
        }
        \VentraConnect\SocialLogin\Admin\Settings\Persistence::saveProviderCreds( (array) $existing_creds );

        // Profile Sync options
        if ( isset( $input['sync_free'] ) && is_array( $input['sync_free'] ) ) {
            $sf = [];
            foreach ( $input['sync_free'] as $prov => $vals ) {
                $sf[ sanitize_key( $prov ) ] = [
                    'avatar'       => empty( $vals['avatar'] ) ? 0 : 1,
                    'display_name' => empty( $vals['display_name'] ) ? 0 : 1,
                    'first_last'   => empty( $vals['first_last'] ) ? 0 : 1,
                    'email'        => empty( $vals['email'] ) ? 0 : 1,
                ];
            }
            \VentraConnect\SocialLogin\Admin\Settings\Persistence::updateOption( 'ventraconnect_sl_sync_free', $sf );
        }
        if ( $pro_active && isset( $input['sync_pro'] ) && is_array( $input['sync_pro'] ) ) {
            $sp = [];
            $valid = [ 'fill_blanks','overwrite','never' ];
            foreach ( $input['sync_pro'] as $prov => $fields ) {
                $p = [];
                foreach ( (array) $fields as $field => $policy ) {
                    $p[ sanitize_key( $field ) ] = in_array( $policy, $valid, true ) ? $policy : 'never';
                }
                $sp[ sanitize_key( $prov ) ] = $p;
            }
            \VentraConnect\SocialLogin\Admin\Settings\Persistence::updateOption( 'ventraconnect_sl_sync_pro', $sp );
            $relay = [];
            if ( isset( $input['email_relay'] ) && is_array( $input['email_relay'] ) ) {
                foreach ( $input['email_relay'] as $prov => $flag ) {
                    if ( empty( $flag ) ) { continue; }
                    $relay[ sanitize_key( $prov ) ] = 1;
                }
            }
            \VentraConnect\SocialLogin\Admin\Settings\Persistence::updateOption( 'ventraconnect_sl_email_allow_relay_overwrite', $relay );
        } elseif ( ! $pro_active ) {
            \VentraConnect\SocialLogin\Admin\Settings\Persistence::updateOption( 'ventraconnect_sl_email_allow_relay_overwrite', [] );
        }

        return $out;
    }

    /**
     * Render embedded provider configuration (to show inside Providers tab right pane).
     * Mirrors render_provider_page() content without hero/back and without opening a form.
     */
    private function render_provider_embed( string $slug ) {
        $settings = (array) $this->persistence->getSettings();
        $creds    = (array) $this->persistence->getProviderCreds();
        $meta     = \VentraConnect\SocialLogin\Admin\Settings\ProviderMeta::build( $slug, $this->persistence );
        $label    = isset( $meta['label'] ) ? (string) $meta['label'] : ucfirst( $slug );
        $redirect = isset( $meta['redirect_uri'] ) ? (string) $meta['redirect_uri'] : '';
        $rid = 'wsc-redirect-' . sanitize_html_class( $slug );
        $enabled = (array) ( $settings['providers'] ?? [] );

        $provider = \VentraConnect\SocialLogin\OAuth::provider( $slug );
        $verify_url = '';
        if ( $provider ) {
            $provider_return = wp_nonce_url( admin_url( 'admin.php?page=ventraconnect-sl-settings&view=provider&provider=' . $slug ), 'ventraconnect_sl_provider_view' );
            $state = \VentraConnect\SocialLogin\OAuth::generate_state( $slug, [ 'verify' => 1, 'return' => $provider_return ] );
            $verify_url = $provider->get_auth_url( $state, $redirect );
        }

        $diag_nonce = wp_create_nonce( 'ventraconnect_sl_diag_' . $slug );
        $diag_url = admin_url( 'admin-ajax.php?action=ventraconnect_sl_run_diagnostics&provider=' . rawurlencode( $slug ) . '&json=1&_wpnonce=' . $diag_nonce );

        $state = [
            'slug' => $slug,
            'settings' => $settings,
            'creds' => $creds,
            'label' => $label,
            'redirect' => $redirect,
            'redirect_id' => $rid,
            'enabled' => $enabled,
            'admin_email' => (string) get_option( 'admin_email', '' ),
            'verify_url' => $verify_url,
            'diag_nonce' => $diag_nonce,
            'diag_url' => $diag_url,
        ];

        $this->fields_renderer->renderProviderEmbed(
            $state,
            static function () { return false; }
        );
    }
    /**
     * Render the main settings page: builds state, routes tabs, delegates rendering.
     */
    public function render_page() {
        if ( ! current_user_can( 'manage_options' ) ) { return; }
        // Provider deep configuration page (only when explicitly requested)
        $view = isset( $_GET['view'] ) ? sanitize_text_field( wp_unslash( $_GET['view'] ) ) : '';
        if ( ! empty( $view ) && 'provider' === $view && ! empty( $_GET['provider'] ) ) {
            $slug = isset( $_GET['provider'] ) ? sanitize_key( wp_unslash( $_GET['provider'] ) ) : '';
            check_admin_referer( 'ventraconnect_sl_provider_view' );
            $this->render_provider_page( $slug );
            return;
        }
    $settings = (array) \VentraConnect\SocialLogin\Admin\Settings\Persistence::getSettings();
        $enabled  = (array) ( $settings['providers'] ?? [] );
    $creds    = (array) \VentraConnect\SocialLogin\Admin\Settings\Persistence::getProviderCreds();
        $free_provider = ! empty( $enabled ) ? reset( $enabled ) : 'google';
        $redirect_google   = \VentraConnect\SocialLogin\OAuth::redirect_uri( 'google' );
        $redirect_facebook = \VentraConnect\SocialLogin\OAuth::redirect_uri( 'facebook' );
        $redirect_github   = \VentraConnect\SocialLogin\OAuth::redirect_uri( 'github' );
        $redirect_discord  = \VentraConnect\SocialLogin\OAuth::redirect_uri( 'discord' );
        $redirect_wordpress = \VentraConnect\SocialLogin\OAuth::redirect_uri( 'wordpress' );
        $redirect_slack    = \VentraConnect\SocialLogin\OAuth::redirect_uri( 'slack' );
        $woo_active = class_exists( 'WooCommerce' );
        $test_url = '';
        $has_creds = false;
        foreach ( [ 'google', 'facebook', 'twitch', 'reddit' ] as $core_slug ) {
            if ( ! empty( $creds[ $core_slug ]['client_id'] ) && ! empty( $creds[ $core_slug ]['client_secret'] ) ) {
                $has_creds = true;
                break;
            }
        }
        $debug_mode = ! empty( $settings['debug_mode'] );
        $prevent_external = isset( $settings['prevent_external_override'] ) ? (bool) $settings['prevent_external_override'] : true;
        $redirect_default_login    = isset( $settings['redirect_default_login'] ) ? esc_url( $settings['redirect_default_login'] ) : '';
        $redirect_default_register = isset( $settings['redirect_default_register'] ) ? esc_url( $settings['redirect_default_register'] ) : '';
        $redirect_blacklist = isset( $settings['redirect_blacklist'] ) && is_array( $settings['redirect_blacklist'] ) ? $settings['redirect_blacklist'] : [];
        $button_style = in_array( ($settings['button_style'] ?? 'wide'), [ 'wide','compact' ], true ) ? $settings['button_style'] : 'wide';
    $global_theme = \VentraConnect\SocialLogin\Admin\Settings\Persistence::getGlobalTheme( 'light' );
        $state = [
            'settings' => $settings,
            'enabled' => $enabled,
            'creds' => $creds,
            'has_creds' => $has_creds,
            'debug_mode' => $debug_mode,
            'prevent_external' => $prevent_external,
            'redirect_default_login' => $redirect_default_login,
            'redirect_default_register' => $redirect_default_register,
            'redirect_blacklist' => $redirect_blacklist,
            'button_style' => $button_style,
            'global_theme' => $global_theme,
            'redirect_google' => $redirect_google,
            'redirect_facebook' => $redirect_facebook,
            'redirect_github' => $redirect_github,
            'redirect_discord' => $redirect_discord,
            'redirect_wordpress' => $redirect_wordpress,
            'redirect_slack' => $redirect_slack,
        ];
        ?>
        <div class="wrap wsc-admin">
            <h1 class="screen-reader-text"><?php echo esc_html__( 'VentraConnect Social Login', 'ventraconnect-social-login' ); ?></h1>
            <?php
            // Admin notices (from verification flow) and settings errors.
            $tmp_notice = get_transient( 'ventraconnect_sl_admin_notice' );
            if ( is_array( $tmp_notice ) && ! empty( $tmp_notice['message'] ) ) {
                $cls = ( 'error' === ( $tmp_notice['type'] ?? '' ) ) ? 'notice notice-error' : 'notice notice-success';
                echo '<div class="' . esc_attr( $cls ) . ' is-dismissible"><p>' . esc_html( $tmp_notice['message'] ) . '</p></div>';
                delete_transient( 'ventraconnect_sl_admin_notice' );
            }
            // Print settings API errors for this page; core/admin notices will render in their default location (outside hero).
            if ( function_exists( 'settings_errors' ) ) { settings_errors(); }
            ?>
            <div class="wsc-hero">
                <div class="wsc-title" role="heading" aria-level="1">
                    <?php
                    // Optional logo (admin hero) - placed inside title so it aligns with text
                    $vc_logo_url = defined( 'VENTRACONNECT_SL_PLUGIN_URL' ) ? VENTRACONNECT_SL_PLUGIN_URL . 'assets/img/logo/VentraConnectLogo.svg' : '';
                    $vc_logo_exists = $vc_logo_url && file_exists( VENTRACONNECT_SL_PLUGIN_DIR . 'assets/img/logo/VentraConnectLogo.svg' );
                    if ( $vc_logo_exists ) : ?>
                        <img class="wsc-hero-logo" src="<?php echo esc_url( $vc_logo_url ); ?>" alt="" width="40" height="40" />
                    <?php endif; ?>
                    <span><?php echo esc_html__( 'VentraConnect Social Login', 'ventraconnect-social-login' ); ?></span>
                    <?php if ( defined( 'VENTRACONNECT_SL_VERSION' ) ) : ?>
                        <span class="wsc-version">v<?php echo esc_html( VENTRACONNECT_SL_VERSION ); ?></span>
                    <?php endif; ?>
                    <?php ?>
                </div>
                <div class="wsc-cta"></div>
            </div>
            <h2 class="nav-tab-wrapper">
                <a href="#wsc-tab-general" class="nav-tab nav-tab-active"><?php echo esc_html__( 'General', 'ventraconnect-social-login' ); ?></a>
                <a href="#wsc-tab-providers" class="nav-tab"><?php echo esc_html__( 'Providers', 'ventraconnect-social-login' ); ?></a>
            </h2>

            <form method="post" action="options.php">
                <div class="vcs-options-group" data-group="ventraconnect_sl_settings_group">
                    <?php settings_fields( 'ventraconnect_sl_settings_group' ); ?>
                </div>

                <?php $this->fields_renderer->renderGeneralTab( $state, function(){ return false; } ); ?>

                <div id="wsc-tab-providers" class="wsc-tab">
                        <?php
                        // New two-column Providers dashboard (sidebar + detail pane)
                        $all_providers = [
                            [ 'slug' => 'facebook',   'label' => 'Facebook' ],
                            [ 'slug' => 'google',     'label' => 'Google' ],
                            [ 'slug' => 'amazon',     'label' => 'Amazon' ],
                            [ 'slug' => 'twitter',    'label' => 'X' ],
                            [ 'slug' => 'twitch',     'label' => 'Twitch' ],
                            [ 'slug' => 'reddit',     'label' => 'Reddit' ],
                            [ 'slug' => 'microsoft',  'label' => 'Microsoft' ],
                            [ 'slug' => 'yahoo',      'label' => 'Yahoo' ],
                            [ 'slug' => 'wordpress',  'label' => 'WordPress.com' ],
                            [ 'slug' => 'slack',      'label' => 'Slack' ],
                            [ 'slug' => 'discord',    'label' => 'Discord' ],
                            [ 'slug' => 'linkedin',   'label' => 'LinkedIn' ],
                            [ 'slug' => 'spotify',    'label' => 'Spotify' ],
                            [ 'slug' => 'line',       'label' => 'LINE' ],
                            [ 'slug' => 'tiktok',     'label' => 'TikTok' ],
                            [ 'slug' => 'github',     'label' => 'GitHub' ],
                        ];
                        $enabled  = (array) ( $settings['providers'] ?? [] );
                        $creds    = (array) \VentraConnect\SocialLogin\Admin\Settings\Persistence::getProviderCreds();
                        $by_slug  = []; foreach ( $all_providers as $p ) { $by_slug[ $p['slug'] ] = $p; }
                        $saved_order = (array) \VentraConnect\SocialLogin\Admin\Settings\Persistence::getProviderOrder();
                        if ( ! empty( $saved_order ) ) {
                            $ordered = [];
                            foreach ( $saved_order as $slug_o ) { if ( isset( $by_slug[ $slug_o ] ) ) { $ordered[] = $by_slug[ $slug_o ]; unset( $by_slug[ $slug_o ] ); } }
                            $all_providers = array_merge( $ordered, array_values( $by_slug ) );
                            $token_slugs    = [];
                            $priority_slugs = [ 'line', 'twitch', 'reddit' ];
                            foreach ( $priority_slugs as $priority_slug ) {
                                $subject_index = null;
                                $first_token   = null;
                                foreach ( $all_providers as $idx => $provider_meta ) {
                                    if ( $provider_meta['slug'] === $priority_slug ) {
                                        $subject_index = $idx;
                                    } elseif ( in_array( $provider_meta['slug'], $token_slugs, true ) && null === $first_token ) {
                                        $first_token = $idx;
                                    }
                                }
                                if ( null !== $subject_index && null !== $first_token && $subject_index > $first_token ) {
                                    $subject_meta = $all_providers[ $subject_index ];
                                    array_splice( $all_providers, $subject_index, 1 );
                                    array_splice( $all_providers, $first_token, 0, [ $subject_meta ] );
                                }
                            }
                        }
                        $sel      = isset( $_GET['provider'] ) ? sanitize_key( wp_unslash( $_GET['provider'] ) ) : '';
                        if ( empty( $sel ) || ! isset( $by_slug[ $sel ] ) ) { $sel = $all_providers[0]['slug']; }
                        ?>
                        <div class="wsc-providers-dashboard">
                            <aside class="wsc-providers-sidebar" role="navigation" aria-label="<?php echo esc_attr__( 'Providers list', 'ventraconnect-social-login' ); ?>">
                                <ul class="wsc-providers-list">
                                    <?php foreach ( $all_providers as $p ) :
                                        $slug = $p['slug'];
                                        $label = $p['label'];
                                        $icon  = VENTRACONNECT_SL_PLUGIN_URL . 'assets/img/provider-icons/' . $slug . '.svg';
                                        $has_icon = file_exists( VENTRACONNECT_SL_PLUGIN_DIR . 'assets/img/provider-icons/' . $slug . '.svg' );
                                        $is_active = in_array( $slug, $enabled, true );
                                        $is_selected = ( $sel === $slug );
                                    ?>
                                        <li data-provider="<?php echo esc_attr( $slug ); ?>">
                                            <span class="wsc-drag-handle" tabindex="0" role="button" aria-label="<?php echo esc_attr__( 'Drag to reorder', 'ventraconnect-social-login' ); ?>">&#8942;&#8942;</span>
                                            <?php $item_classes = 'wsc-provider-item' . ( $is_selected ? ' is-active' : '' ); ?>
                                            <button type="button" class="<?php echo esc_attr( $item_classes ); ?>" data-provider="<?php echo esc_attr( $slug ); ?>">
                                                <?php if ( $has_icon ) : ?><img alt="" src="<?php echo esc_url( $icon ); ?>" width="30" height="30"><?php endif; ?>
                                                <span class="name"><?php echo esc_html( $label ); ?></span>
                                                <?php $dot_classes = 'wsc-dot ' . ( $is_active ? 'active' : 'inactive' ); ?>
                                                <span class="<?php echo esc_attr( $dot_classes ); ?>" aria-hidden="true"></span>
                                            </button>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </aside>
                            <section class="wsc-provider-panes" aria-live="polite">
                                <?php foreach ( $all_providers as $p ) :
                                    $slug = $p['slug'];
                                    $label = $p['label'];
                                    $icon  = VENTRACONNECT_SL_PLUGIN_URL . 'assets/img/provider-icons/' . $slug . '.svg';
                                    $has_icon = file_exists( VENTRACONNECT_SL_PLUGIN_DIR . 'assets/img/provider-icons/' . $slug . '.svg' );
                                    $pane_active = ( $sel === $slug );
                                    $is_checked  = in_array( $slug, $enabled, true );
                                ?>
                                <?php $pane_classes = 'wsc-provider-pane' . ( $pane_active ? ' is-active' : '' ); ?>
                                <div class="<?php echo esc_attr( $pane_classes ); ?>" data-provider="<?php echo esc_attr( $slug ); ?>">
                                    <div class="wsc-provider-head">
                                        <?php if ( $has_icon ) : ?><img alt="" src="<?php echo esc_url( $icon ); ?>" width="48" height="48"><?php endif; ?>
                                        <h3><?php echo esc_html( $label ); ?></h3>
                                    </div>
                                    
                                    <?php $this->render_provider_embed( $slug ); ?>
                                </div>
                                <?php endforeach; ?>
                            </section>
                        </div>
                        <?php // End new two-column Providers dashboard ?>

                    </div>

                <div id="wsc-save-actions"><?php submit_button(); ?></div>
                <div id="wsc-save-actions-dup" style="display:none"></div>
            </form>
        </div>
        <?php
    }
    

    /**
     * Render deep configuration page for a single provider.
     */
    private function render_provider_page( string $slug ) {
    $settings = (array) $this->persistence->getSettings();
    $creds    = (array) $this->persistence->getProviderCreds();
        $meta   = \VentraConnect\SocialLogin\Admin\Settings\ProviderMeta::build( $slug, $this->persistence );
        $label  = isset( $meta['label'] ) ? (string) $meta['label'] : ucfirst( $slug );
        $redirect = isset( $meta['redirect_uri'] ) ? (string) $meta['redirect_uri'] : '';
        $icon  = isset( $meta['icon_url'] ) ? (string) $meta['icon_url'] : '';
        $icon_exists = $icon && file_exists( VENTRACONNECT_SL_PLUGIN_DIR . 'assets/img/provider-icons/' . $slug . '.svg' );
    $requires_secret = ! ( isset( $meta['is_extension_only'] ) && $meta['is_extension_only'] );
        $has_id          = ! empty( $meta['client_id'] );
        $has_secret      = ! $requires_secret || ! empty( $meta['client_secret'] );
        $is_configured   = isset( $meta['is_connected'] ) ? (bool) $meta['is_connected'] : ( $has_id && $has_secret );
        // DEBUG: Output the current $slug value for troubleshooting
     //   echo '<div style="background:#ffeeba;color:#856404;padding:8px 12px;margin-bottom:12px;border:1px solid #ffeeba;font-size:13px;">DEBUG: Provider slug = <strong>' . esc_html($slug) . '</strong></div>';
        ?>
        <div class="wrap wsc-admin">
            <h1 class="screen-reader-text"><?php echo esc_html__( 'VentraConnect Social Login', 'ventraconnect-social-login' ); ?></h1>
            <?php
            $tmp_notice = get_transient( 'ventraconnect_sl_admin_notice' );
            if ( is_array( $tmp_notice ) && ! empty( $tmp_notice['message'] ) ) {
                $cls = ( 'error' === ( $tmp_notice['type'] ?? '' ) ) ? 'notice notice-error' : 'notice notice-success';
                echo '<div class="' . esc_attr( $cls ) . ' is-dismissible"><p>' . esc_html( $tmp_notice['message'] ) . '</p></div>';
                delete_transient( 'ventraconnect_sl_admin_notice' );
            }
            ?>
            <div class="wsc-hero">
                <div class="wsc-title" role="heading" aria-level="1">
                    <?php
                    // Optional logo (provider page hero) - placed inside title so it aligns with text
                    $vc_logo_url = defined( 'VENTRACONNECT_SL_PLUGIN_URL' ) ? VENTRACONNECT_SL_PLUGIN_URL . 'assets/img/logo/VentraConnectLogo.svg' : '';
                    $vc_logo_exists = $vc_logo_url && file_exists( VENTRACONNECT_SL_PLUGIN_DIR . 'assets/img/logo/VentraConnectLogo.svg' );
                    if ( $vc_logo_exists ) :
                    ?>
                        <img class="wsc-hero-logo" src="<?php echo esc_url( $vc_logo_url ); ?>" alt="" width="40" height="40" />
                    <?php endif; ?>
                    <span>
                        <?php if ( $icon_exists ) : ?>
                            <img class="wsc-provider-icon" src="<?php echo esc_url( $icon ); ?>" width="24" height="24" alt="" />
                        <?php endif; ?>
                        <?php echo esc_html( $label ); ?>
                    </span>
                    <?php $badge_classes = 'wsc-badge ' . ( $is_configured ? 'good' : 'warn' ); ?>
                    <span class="<?php echo esc_attr( $badge_classes ); ?>"><?php echo esc_html( $is_configured ? __( 'Configured', 'ventraconnect-social-login' ) : __( 'Not configured', 'ventraconnect-social-login' ) ); ?></span>
                </div>
                <div class="wsc-cta">
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=ventraconnect-sl-settings#wsc-tab-providers' ) ); ?>" class="button button-primary wsc-back-btn">&larr; <?php echo esc_html__( 'Back to Providers', 'ventraconnect-social-login' ); ?></a>
                </div>
            </div>
            <form method="post" action="options.php">
                <?php settings_fields( 'ventraconnect_sl_settings_group' ); ?>
                <?php wp_nonce_field( 'ventraconnect_sl_settings_nonce', 'ventraconnect_sl_settings_nonce' ); ?>
                <?php // No extension-only providers in this free build. ?>
                <?php
                // Assemble provider data for basics renderer.
                $themes    = [ $slug => \VentraConnect\SocialLogin\Admin\Settings\Persistence::getProviderTheme( $slug ) ];
                $overrides = [ $slug => \VentraConnect\SocialLogin\Admin\Settings\Persistence::getProviderThemeOverride( $slug ) ];
                $texts     = [ $slug => \VentraConnect\SocialLogin\Admin\Settings\Persistence::getProviderText( $slug ) ];

                // Provider-specific Getting Started inner HTML (no outer wrappers).
                ob_start();
                // Compute site domain once, used by multiple providers
                $home_url = home_url();
                $parts = wp_parse_url( $home_url );
                $domain = '';
                if ( ! empty( $parts['scheme'] ) && ! empty( $parts['host'] ) ) {
                    $domain = $parts['scheme'] . '://' . $parts['host'];
                    if ( ! empty( $parts['port'] ) ) { $domain .= ':' . $parts['port']; }
                } else {
                    $domain = $home_url;
                }
                if ( 'amazon' === $slug ) {
                    echo wp_kses_post( \VentraConnect\SocialLogin\Admin\View::render(
                        VENTRACONNECT_SL_PLUGIN_DIR . 'includes/class-admin/views/providers/amazon-getting-started.php',
                        [ 'redirect' => $redirect, 'domain' => $domain ]
                    ) );
                } elseif ( 'google' === $slug ) {
                    echo wp_kses_post( \VentraConnect\SocialLogin\Admin\View::render(
                        VENTRACONNECT_SL_PLUGIN_DIR . 'includes/class-admin/views/providers/google-getting-started.php',
                        [ 'redirect' => $redirect, 'domain' => $domain ]
                    ) );
                } elseif ( 'facebook' === $slug ) {
                    echo wp_kses_post( \VentraConnect\SocialLogin\Admin\View::render(
                        VENTRACONNECT_SL_PLUGIN_DIR . 'includes/class-admin/views/providers/facebook-getting-started.php',
                        [ 'redirect' => $redirect, 'domain' => $domain ]
                    ) );
                } elseif ( 'slack' === $slug ) {
                    echo wp_kses_post( \VentraConnect\SocialLogin\Admin\View::render(
                        VENTRACONNECT_SL_PLUGIN_DIR . 'includes/class-admin/views/providers/slack-getting-started.php',
                        [ 'redirect' => $redirect, 'domain' => $domain ]
                    ) );
                } elseif ( 'github' === $slug ) {
                    echo wp_kses_post( \VentraConnect\SocialLogin\Admin\View::render(
                        VENTRACONNECT_SL_PLUGIN_DIR . 'includes/class-admin/views/providers/github-getting-started.php',
                        [ 'redirect' => $redirect, 'domain' => $domain ]
                    ) );
                } elseif ( 'microsoft' === $slug ) {
                    echo wp_kses_post( \VentraConnect\SocialLogin\Admin\View::render(
                        VENTRACONNECT_SL_PLUGIN_DIR . 'includes/class-admin/views/providers/microsoft-getting-started.php',
                        [ 'redirect' => $redirect ]
                    ) );
                } elseif ( 'linkedin' === $slug ) {
                    echo wp_kses_post( \VentraConnect\SocialLogin\Admin\View::render(
                        VENTRACONNECT_SL_PLUGIN_DIR . 'includes/class-admin/views/providers/linkedin-getting-started.php',
                        [ 'redirect' => $redirect ]
                    ) );
                } elseif ( 'yahoo' === $slug ) {
                    echo wp_kses_post( \VentraConnect\SocialLogin\Admin\View::render(
                        VENTRACONNECT_SL_PLUGIN_DIR . 'includes/class-admin/views/providers/yahoo-getting-started.php',
                        [ 'redirect' => $redirect, 'domain' => $domain ]
                    ) );
                } elseif ( 'twitch' === $slug ) {
                    echo wp_kses_post( \VentraConnect\SocialLogin\Admin\View::render(
                        VENTRACONNECT_SL_PLUGIN_DIR . 'includes/class-admin/views/providers/twitch-getting-started.php',
                        [ 'redirect' => $redirect ]
                    ) );
                } elseif ( 'reddit' === $slug ) {
                    echo wp_kses_post( \VentraConnect\SocialLogin\Admin\View::render(
                        VENTRACONNECT_SL_PLUGIN_DIR . 'includes/class-admin/views/providers/reddit-getting-started.php',
                        [ 'redirect' => $redirect ]
                    ) );
                } elseif ( 'tiktok' === $slug ) {
                    echo wp_kses_post( \VentraConnect\SocialLogin\Admin\View::render(
                        VENTRACONNECT_SL_PLUGIN_DIR . 'includes/class-admin/views/providers/tiktok-getting-started.php',
                        [ 'redirect' => $redirect, 'domain' => $domain ]
                    ) );
                } elseif ( 'twitter' === $slug ) {
                    echo wp_kses_post( \VentraConnect\SocialLogin\Admin\View::render(
                        VENTRACONNECT_SL_PLUGIN_DIR . 'includes/class-admin/views/providers/twitter-getting-started.php',
                        [ 'redirect' => $redirect, 'domain' => $domain ]
                    ) );
                } elseif ( 'wordpress' === $slug ) {
                    echo wp_kses_post( \VentraConnect\SocialLogin\Admin\View::render(
                        VENTRACONNECT_SL_PLUGIN_DIR . 'includes/class-admin/views/providers/wordpress-getting-started.php',
                        [ 'redirect' => $redirect, 'domain' => $domain ]
                    ) );
                } elseif ( 'discord' === $slug ) {
                    echo wp_kses_post( \VentraConnect\SocialLogin\Admin\View::render(
                        VENTRACONNECT_SL_PLUGIN_DIR . 'includes/class-admin/views/providers/discord-getting-started.php',
                        [ 'redirect' => $redirect ]
                    ) );
                } elseif ( 'spotify' === $slug ) {
                    echo wp_kses_post( \VentraConnect\SocialLogin\Admin\View::render(
                        VENTRACONNECT_SL_PLUGIN_DIR . 'includes/class-admin/views/providers/spotify-getting-started.php',
                        [ 'redirect' => $redirect, 'domain' => $domain ]
                    ) );
                } elseif ( 'line' === $slug ) {
                    echo wp_kses_post( \VentraConnect\SocialLogin\Admin\View::render(
                        VENTRACONNECT_SL_PLUGIN_DIR . 'includes/class-admin/views/providers/line-getting-started.php',
                        [ 'redirect' => $redirect, 'domain' => $domain ]
                    ) );
                } else {
                    ?>
                    <ol class="wsc-steps">
                        <li><?php echo esc_html__( 'Create an app on the provider dashboard.', 'ventraconnect-social-login' ); ?></li>
                        <li><?php echo esc_html__( 'Add the Redirect URI below to allowed/callback URLs.', 'ventraconnect-social-login' ); ?></li>
                        <li><?php echo esc_html__( 'Copy Client ID and Secret into the Credentials section.', 'ventraconnect-social-login' ); ?></li>
                    </ol>
                    <p class="description wsc-small"><?php echo esc_html__( 'Redirect URI', 'ventraconnect-social-login' ); ?>:</p>
                    <div class="wsc-row"><code id="wsc-redirect-provider"><?php echo esc_html( $redirect ); ?></code> <button type="button" class="button wsc-copy" data-copy="#wsc-redirect-provider" data-label="<?php echo esc_attr__( 'Copy', 'ventraconnect-social-login' ); ?>" data-copied-label="<?php echo esc_attr__( 'Copied', 'ventraconnect-social-login' ); ?>"><?php echo esc_html__( 'Copy', 'ventraconnect-social-login' ); ?></button></div>
                    <?php
                }
                $getting_started_html = (string) ob_get_clean();

                // Labels for credentials fields (some providers use App vs Client).
                $id_label  = ( 'facebook' === $slug ) ? esc_html__( 'App ID', 'ventraconnect-social-login' ) : esc_html__( 'Client ID', 'ventraconnect-social-login' );
                $sec_label = ( 'facebook' === $slug ) ? esc_html__( 'App Secret', 'ventraconnect-social-login' ) : esc_html__( 'Client Secret', 'ventraconnect-social-login' );

                $provider_data = [
                    'label'                => $label,
                    'redirect'             => $redirect,
                    'id_label'             => $id_label,
                    'secret_label'         => $sec_label,
                    'getting_started_html' => $getting_started_html,
                ];

                // Delegate rendering of basics to the renderer.
                $this->fields_renderer->renderProviderConfigBasics(
                    $slug,
                    $provider_data,
                    $creds,
                    $themes,
                    $overrides,
                    $texts,
                    function() { return false; }
                );
                ?>
                <?php
                // Compute Verification/Test and Diagnostics URLs.
                $test_url = '';
                $diag_url = '';
                $prov = \VentraConnect\SocialLogin\OAuth::provider( $slug );
                if ( $prov ) {
                    $provider_return = wp_nonce_url( admin_url( 'admin.php?page=ventraconnect-sl-settings&view=provider&provider=' . $slug ), 'ventraconnect_sl_provider_view' );
                    $state = \VentraConnect\SocialLogin\OAuth::generate_state( $slug, array( 'verify' => 1, 'return' => $provider_return ) );
                    $test_url = $prov->get_auth_url( $state, $redirect );
                }
                $diag_nonce = wp_create_nonce( 'ventraconnect_sl_diag_' . $slug );
                $diag_url = esc_url( admin_url( 'admin-ajax.php?action=ventraconnect_sl_run_diagnostics&json=1&provider=' . rawurlencode( $slug ) . '&_wpnonce=' . $diag_nonce ) );

                $computed = [
                    'test_url' => $test_url,
                    'diag_url' => $diag_url,
                ];

                // Delegate advanced/verification sections to renderer.
                $this->fields_renderer->renderProviderConfigAdvanced(
                    $slug,
                    $provider_data,
                    $creds,
                    $themes,
                    $overrides,
                    $texts,
                    $computed,
                    function() { return false; }
                );
                ?>
                
            </form>
        </div>
        <?php
    }
}



