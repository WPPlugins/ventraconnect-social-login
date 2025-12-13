<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

// Ensure capabilities class is available (autoloader does not map this path)
if ( ! class_exists( '\\VentraConnect\\SocialLogin\\Providers\\VCS_Provider_Capabilities', false ) ) {
    $cap_path = defined( 'VENTRACONNECT_SL_PLUGIN_DIR' ) ? VENTRACONNECT_SL_PLUGIN_DIR . 'includes/providers/capabilities.php' : __DIR__ . '/../../../providers/capabilities.php';
    if ( file_exists( $cap_path ) ) { require_once $cap_path; }
}
$caps = \VentraConnect\SocialLogin\Providers\VCS_Provider_Capabilities::get( $slug );
$free = (array) get_option( 'ventraconnect_sl_sync_free', [] );
$f    = (array) ( $free[ $slug ] ?? [ 'avatar'=>1,'display_name'=>1,'first_last'=>1,'email'=>1 ] );

echo '<div class="wsc-card" style="margin-top:12px;">';
echo '<h3>' . esc_html__( 'Profile Sync', 'ventraconnect-social-login' ) . '</h3>';
echo '<table class="form-table" role="presentation">';

// Basic settings
echo '<tr><th scope="row">' . esc_html__( 'Settings', 'ventraconnect-social-login' ) . '</th><td>';
echo '<label style="display:block;margin:4px 0;"><input type="checkbox" class="vcs-free-avatar-checkbox" name="ventraconnect_sl_settings[sync_free]['.esc_attr($slug).'][avatar]" value="1" '.checked( !empty($f['avatar']), true, false ).'> '.esc_html__( 'Sync avatar (download to Media Library)', 'ventraconnect-social-login' ).'</label>';
echo '<label style="display:block;margin:4px 0;"><input type="checkbox" name="ventraconnect_sl_settings[sync_free]['.esc_attr($slug).'][display_name]" value="1" '.checked( !empty($f['display_name']), true, false ).'> '.esc_html__( 'Sync display name (fill blanks only)', 'ventraconnect-social-login' ).'</label>';
echo '<label style="display:block;margin:4px 0;"><input type="checkbox" name="ventraconnect_sl_settings[sync_free]['.esc_attr($slug).'][first_last]" value="1" '.checked( !empty($f['first_last']), true, false ).'> '.esc_html__( 'Sync first & last name (fill blanks only)', 'ventraconnect-social-login' ).'</label>';
echo '<label style="display:block;margin:4px 0;"><input type="checkbox" name="ventraconnect_sl_settings[sync_free]['.esc_attr($slug).'][email]" value="1" '.checked( !empty($f['email']), true, false ).'> '.esc_html__( 'Sync email if empty', 'ventraconnect-social-login' ).'</label>';
echo '<p class="description wsc-small">' . esc_html__( 'Sync only fills empty fields and never overwrites.', 'ventraconnect-social-login' ) . '</p>';
echo '</td></tr>';
// End of basic settings
echo '</table>';
echo '</div>';

