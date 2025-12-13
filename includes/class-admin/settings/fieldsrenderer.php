<?php
namespace VentraConnect\SocialLogin\Admin\Settings;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Fields/HTML renderer for settings UI.
 */
class FieldsRenderer {
	/**
	 * Render the General tab markup.
	 *
	 * Contract:
	 * - $state contains all data needed by the markup (no option lookups here)
	* - $isExt() callable returns true when an extension enables additional features
	 * - Echoes markup 1:1 to preserve IDs/classes/strings
	 *
	 * @param array<string,mixed> $state
	 * @param callable            $isPro
	 */
	public function renderGeneralTab( array $state, callable $isPro ): void {
		// Local vars expected by the template (match original variable names)
		$settings = (array) ( $state['settings'] ?? [] );
		$enabled  = (array) ( $state['enabled'] ?? [] );
		$creds    = (array) ( $state['creds'] ?? [] );
		$has_creds = (bool) ( $state['has_creds'] ?? false );
		$debug_mode = (bool) ( $state['debug_mode'] ?? false );
		$prevent_external = (bool) ( $state['prevent_external'] ?? false );
		$redirect_default_login    = isset( $state['redirect_default_login'] ) ? (string) $state['redirect_default_login'] : '';
		$redirect_default_register = isset( $state['redirect_default_register'] ) ? (string) $state['redirect_default_register'] : '';
		$redirect_blacklist = (array) ( $state['redirect_blacklist'] ?? [] );
		$button_style = (string) ( $state['button_style'] ?? 'wide' );
		$global_theme = (string) ( $state['global_theme'] ?? 'light' );
		$redirect_google    = isset( $state['redirect_google'] ) ? (string) $state['redirect_google'] : '';
		$redirect_facebook  = isset( $state['redirect_facebook'] ) ? (string) $state['redirect_facebook'] : '';
		$redirect_github    = isset( $state['redirect_github'] ) ? (string) $state['redirect_github'] : '';
		$redirect_discord   = isset( $state['redirect_discord'] ) ? (string) $state['redirect_discord'] : '';
		$redirect_wordpress = isset( $state['redirect_wordpress'] ) ? (string) $state['redirect_wordpress'] : '';
		$redirect_slack     = isset( $state['redirect_slack'] ) ? (string) $state['redirect_slack'] : '';
		?>
				<div id="wsc-tab-general" class="wsc-tab is-active">
					<div class="wsc-grid">
						<div class="wsc-card">
							<h3><?php echo esc_html__( 'Setup', 'ventraconnect-social-login' ); ?></h3>
							<table class="form-table" role="presentation">
                        
						<tr>
							<th scope="row"><?php echo esc_html__( 'Show on WordPress login/register', 'ventraconnect-social-login' ); ?></th>
							<td>
								<div style="display:flex;align-items:center;gap:22px;flex-wrap:wrap;">
									<div>
										<span class="wsc-small" style="display:block;margin-bottom:4px;"><?php echo esc_html__( 'Login form', 'ventraconnect-social-login' ); ?></span>
										<input type="hidden" name="ventraconnect_sl_settings[wp_login_enabled]" value="0">
										<label class="wsc-switch">
											<input type="checkbox" class="wsc-switch-input" name="ventraconnect_sl_settings[wp_login_enabled]" value="1" <?php checked( ! empty( $settings['wp_login_enabled'] ) ); ?>>
											<span class="wsc-switch-ui" aria-hidden="true"></span>
											<span class="screen-reader-text"><?php echo esc_html__( 'Enable on login form', 'ventraconnect-social-login' ); ?></span>
										</label>
									</div>
									<div>
										<span class="wsc-small" style="display:block;margin-bottom:4px;"><?php echo esc_html__( 'Register form', 'ventraconnect-social-login' ); ?></span>
										<input type="hidden" name="ventraconnect_sl_settings[wp_register_enabled]" value="0">
										<label class="wsc-switch">
											<input type="checkbox" class="wsc-switch-input" name="ventraconnect_sl_settings[wp_register_enabled]" value="1" <?php checked( ! empty( $settings['wp_register_enabled'] ) ); ?>>
											<span class="wsc-switch-ui" aria-hidden="true"></span>
											<span class="screen-reader-text"><?php echo esc_html__( 'Enable on register form', 'ventraconnect-social-login' ); ?></span>
										</label>
									</div>
								</div>
							</td>
						</tr>
                        
						<!-- Comments placement moved to Comments tab -->
						<tr>
							<th scope="row"><?php echo esc_html__( 'Use popup for OAuth', 'ventraconnect-social-login' ); ?></th>
							<td>
								<div style="display:flex;align-items:center;gap:22px;flex-wrap:wrap;">
									<div>
										<input type="hidden" name="ventraconnect_sl_settings[use_popup_oauth]" value="0">
										<label class="wsc-switch">
											<input type="checkbox" class="wsc-switch-input" name="ventraconnect_sl_settings[use_popup_oauth]" value="1" <?php checked( ! empty( $settings['use_popup_oauth'] ) ); ?>>
											<span class="wsc-switch-ui" aria-hidden="true"></span>
											<span class="screen-reader-text"><?php echo esc_html__( 'Enable popup for OAuth', 'ventraconnect-social-login' ); ?></span>
										</label>
										<div style="margin-top:6px;"><span class="wsc-small"><?php echo esc_html__( 'Open provider authorization in a popup window (recommended)', 'ventraconnect-social-login' ); ?></span></div>
									</div>
								</div>
								<p class="description wsc-small"><?php echo esc_html__( 'When enabled, provider auth will open in a centered popup and close after authentication. Useful for preserving the current page context.', 'ventraconnect-social-login' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php echo esc_html__( 'Button style', 'ventraconnect-social-login' ); ?></th>
							<td>
								<label style="display:inline-flex;align-items:center;gap:10px;margin-right:80px; flex-direction: column; height:300px;">
									<input type="radio" name="ventraconnect_sl_settings[button_style]" value="wide" <?php checked( $button_style, 'wide' ); ?>>
									<span><?php echo esc_html__( 'Wide (label)', 'ventraconnect-social-login' ); ?></span>
									<span class="wsc-preview-inline wsc-preview-wide">
										<?php
										// Use the same button markup and icons as provider previews.
										$preview_providers = [ 'google' => 'Google', 'facebook' => 'Facebook', 'twitter' => 'X' ];
										$style_variant = 'wide';
										foreach ( $preview_providers as $slug => $label ) {
											$icon_variants = [];
											// Resolve icons using Buttons helper when available (same logic as provider partial)
											if ( class_exists( '\\VentraConnect\\SocialLogin\\Buttons' ) && method_exists( '\\VentraConnect\\SocialLogin\\Buttons', 'resolve_icon_source' ) ) {
												foreach ( [ 'light', 'dark', 'minimal' ] as $icon_theme ) {
													$icon_source = \VentraConnect\SocialLogin\Buttons::resolve_icon_source( $slug, $style_variant, $icon_theme );
													$icon_variants[ $icon_theme ] = is_array( $icon_source ) ? ( $icon_source['svg'] ?? '' ) : '';
												}
											}
											// Fallback to raw SVG file when needed
											if ( empty( $icon_variants['light'] ) && defined( 'VENTRACONNECT_SL_PLUGIN_DIR' ) ) {
												$svg_path = VENTRACONNECT_SL_PLUGIN_DIR . 'assets/img/provider-icons/' . $slug . '.svg';
												$svg = ( $svg_path && file_exists( $svg_path ) ) ? file_get_contents( $svg_path ) : '';
												foreach ( [ 'light', 'dark', 'minimal' ] as $icon_theme ) {
													if ( empty( $icon_variants[ $icon_theme ] ) ) { $icon_variants[ $icon_theme ] = $svg; }
												}
											}
											$svg_current = $icon_variants[ $global_theme ] ?? ( reset( $icon_variants ) ?: '' );
											$icon_data_attrs = '';
											foreach ( [ 'light', 'dark', 'minimal' ] as $icon_theme ) {
												$encoded = base64_encode( $icon_variants[ $icon_theme ] ?? '' );
												$icon_data_attrs .= ' data-icon-' . esc_attr( $icon_theme ) . '="' . esc_attr( $encoded ) . '"';
											}
												echo '<span class="wsc-buttons wsc-style-wide vcs-admin-general-preview">';
												echo '<a class="vcs-btn vcs-btn--wide wsc-button wsc-button-' . esc_attr( $slug ) . '" href="#" onclick="return false;" data-provider="' . esc_attr( $slug ) . '" data-theme="' . esc_attr( $global_theme ) . '"';
												echo wp_kses_data( ventraconnect_sl_attr_string( $icon_data_attrs, [ 'id','class','style','aria-label','aria-hidden','role','data-provider','data-action','data-icon','data-icon-light','data-icon-dark','data-icon-minimal','data-variant' ] ) );
												echo '>';
											echo '<span class="vcs-btn__icon" aria-hidden="true">' . wp_kses_post( $svg_current ) . '</span>';
											echo '<span class="vcs-btn__label">' . esc_html( sprintf(
												/* translators: 1: Provider label. */
												__( 'Continue with %1$s', 'ventraconnect-social-login' ),
												$label
											) ) . '</span>';
											echo '</a>';
											echo '</span>';
										}
										?>
									</span>
								</label>
								<label style="display:inline-flex;align-items:center;gap:10px; flex-direction: column; height:300px;">
									<input type="radio" name="ventraconnect_sl_settings[button_style]" value="compact" <?php checked( $button_style, 'compact' ); ?>>
									<span><?php echo esc_html__( 'Compact (icons)', 'ventraconnect-social-login' ); ?></span>
									<span class="wsc-preview-inline wsc-preview-compact">
										<?php
										// Compact previews (icons only) using same button markup so JS can update them by theme
										$preview_providers = [ 'google' => 'Google', 'facebook' => 'Facebook', 'twitter' => 'X' ];
										$style_variant = 'compact';
										foreach ( $preview_providers as $slug => $label ) {
											$icon_variants = [];
											if ( class_exists( '\\VentraConnect\\SocialLogin\\Buttons' ) && method_exists( '\\VentraConnect\\SocialLogin\\Buttons', 'resolve_icon_source' ) ) {
												foreach ( [ 'light', 'dark', 'minimal' ] as $icon_theme ) {
													$icon_source = \VentraConnect\SocialLogin\Buttons::resolve_icon_source( $slug, $style_variant, $icon_theme );
													$icon_variants[ $icon_theme ] = is_array( $icon_source ) ? ( $icon_source['svg'] ?? '' ) : '';
												}
											}
											if ( empty( $icon_variants['light'] ) && defined( 'VENTRACONNECT_SL_PLUGIN_DIR' ) ) {
												$svg_path = VENTRACONNECT_SL_PLUGIN_DIR . 'assets/img/provider-icons/' . $slug . '.svg';
												$svg = ( $svg_path && file_exists( $svg_path ) ) ? file_get_contents( $svg_path ) : '';
												foreach ( [ 'light', 'dark', 'minimal' ] as $icon_theme ) {
													if ( empty( $icon_variants[ $icon_theme ] ) ) { $icon_variants[ $icon_theme ] = $svg; }
												}
											}
											$svg_current = $icon_variants[ $global_theme ] ?? ( reset( $icon_variants ) ?: '' );
											$icon_data_attrs = '';
											foreach ( [ 'light', 'dark', 'minimal' ] as $icon_theme ) {
												$encoded = base64_encode( $icon_variants[ $icon_theme ] ?? '' );
												$icon_data_attrs .= ' data-icon-' . esc_attr( $icon_theme ) . '="' . esc_attr( $encoded ) . '"';
											}
												echo '<span class="wsc-buttons wsc-style-compact vcs-admin-general-preview">';
												echo '<a class="vcs-btn vcs-btn--compact wsc-button wsc-button-' . esc_attr( $slug ) . '" href="#" onclick="return false;" data-provider="' . esc_attr( $slug ) . '" data-theme="' . esc_attr( $global_theme ) . '"';
												echo wp_kses_data( ventraconnect_sl_attr_string( $icon_data_attrs, [ 'id','class','style','aria-label','aria-hidden','role','data-provider','data-action','data-icon','data-icon-light','data-icon-dark','data-icon-minimal','data-variant' ] ) );
												echo ' aria-label="' . esc_attr( sprintf(
													/* translators: 1: Provider label. */
													__( 'Continue with %1$s', 'ventraconnect-social-login' ),
													$label
												) ) . '">';
											echo '<span class="vcs-btn__icon" aria-hidden="true">' . wp_kses_post( $svg_current ) . '</span>';
											echo '<span class="vcs-btn__label" style="display:none">' . esc_html( sprintf(
												/* translators: 1: Provider label. */
												__( 'Continue with %1$s', 'ventraconnect-social-login' ),
												$label
											) ) . '</span>';
											echo '</a>';
											echo '</span>';
										}
										?>
									</span>
								</label>
								<p class="description wsc-small" style="margin-top:6px;"><?php echo esc_html__( 'Choose between full-width labeled buttons or compact icon buttons.', 'ventraconnect-social-login' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php echo esc_html__( 'Global theme', 'ventraconnect-social-login' ); ?></th>
							<td>
								<fieldset>
									<?php foreach ( [ 'light' => __( 'Light', 'ventraconnect-social-login' ), 'dark' => __( 'Dark', 'ventraconnect-social-login' ), 'minimal' => __( 'Minimal', 'ventraconnect-social-login' ) ] as $val => $lab ) : ?>
										<label style="margin-right:14px;">
											<input type="radio" name="ventraconnect_sl_settings[global_theme]" value="<?php echo esc_attr( $val ); ?>" <?php checked( $global_theme, $val ); ?>>
											<?php echo esc_html( $lab ); ?>
										</label>
									<?php endforeach; ?>
								</fieldset>
								<p class="description wsc-small" style="margin-top:6px;"><?php echo esc_html__( 'Applies to all providers unless overridden per provider.', 'ventraconnect-social-login' ); ?></p>

							</td>
						</tr>
						<tr>
							<th scope="row"><?php echo esc_html__( 'Prevent external redirect overrides', 'ventraconnect-social-login' ); ?></th>
							<td>
								<label><input type="checkbox" name="ventraconnect_sl_settings[prevent_external_override]" value="1" <?php checked( $prevent_external ); ?>> <?php echo esc_html__( 'Disable external redirects', 'ventraconnect-social-login' ); ?></label>
								<p class="description wsc-small"><?php echo esc_html__( 'Ignores unsafe redirect_to parameters and restricts redirects to your site.', 'ventraconnect-social-login' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php echo esc_html__( 'Default redirect URL', 'ventraconnect-social-login' ); ?></th>
							<td>
								<label><?php echo esc_html__( 'for Login', 'ventraconnect-social-login' ); ?> &nbsp;<input type="url" class="regular-text" name="ventraconnect_sl_settings[redirect_default_login]" value="<?php echo esc_attr( $redirect_default_login ); ?>" placeholder="<?php echo esc_attr( home_url('/') ); ?>"></label><br>
								<label><?php echo esc_html__( 'for Register', 'ventraconnect-social-login' ); ?> &nbsp;<input type="url" class="regular-text" name="ventraconnect_sl_settings[redirect_default_register]" value="<?php echo esc_attr( $redirect_default_register ); ?>" placeholder="<?php echo esc_attr( home_url('/') ); ?>"></label>
								<p class="description wsc-small"><?php echo esc_html__( 'If empty, falls back to the referer URL or admin dashboard.', 'ventraconnect-social-login' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php echo esc_html__( 'Blacklisted redirects', 'ventraconnect-social-login' ); ?></th>
							<td>
								<textarea class="large-text code" rows="4" name="ventraconnect_sl_settings[redirect_blacklist]" placeholder="/wp-admin
?preview=
example.com/unwanted">
<?php echo esc_textarea( implode( "\n", $redirect_blacklist ) ); ?></textarea>
								<p class="description wsc-small"><?php echo esc_html__( 'Block matching patterns (one per line, case-insensitive).', 'ventraconnect-social-login' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php echo esc_html__( 'Privacy', 'ventraconnect-social-login' ); ?></th>
							<td>
								<p><label><input type="checkbox" name="ventraconnect_sl_settings[privacy_notice_ack]" value="1" <?php checked( ! empty( $settings['privacy_notice_ack'] ) ); ?>> <?php echo esc_html__( 'I have reviewed the privacy notice and updated my policy accordingly.', 'ventraconnect-social-login' ); ?></label></p>
								<div class="description">
									<?php
									$privacy = __( 'This plugin requests basic profile and email from the selected provider. Data stored: provider id, email, name, avatar URL. Users can unlink from their account page.', 'ventraconnect-social-login' );
									echo wp_kses_post( apply_filters( 'ventraconnect_sl_privacy_notice_html', esc_html( $privacy ) ) );
									?>
								</div>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php echo esc_html__( 'Shortcodes & Template Usage', 'ventraconnect-social-login' ); ?></th>
							<td>
								<div class="wsc-row" style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
									<input id="vcs-shortcode-main" type="text" class="regular-text code" readonly value='[ventraconnect_sl_social_login providers="all"]' style="max-width:420px;">
									<button type="button" class="button wsc-copy" data-copy="#vcs-shortcode-main" data-label="<?php echo esc_attr__( 'Copy', 'ventraconnect-social-login' ); ?>" data-copied-label="<?php echo esc_attr__( 'Copied', 'ventraconnect-social-login' ); ?>"><?php echo esc_html__( 'Copy', 'ventraconnect-social-login' ); ?></button>
								</div>
								<p class="description wsc-small" style="margin-top:6px;">
									<?php echo esc_html__( "You can insert social login buttons anywhere with this shortcode. Use providers='all' to display all active providers, or list a subset like providers='google,facebook'.", 'ventraconnect-social-login' ); ?>
								</p>
								<div class="description wsc-small" style="margin-top:6px;">
									<div><code>[ventraconnect_sl_social_login providers="all" context="login"]</code></div>
									<div><code>[ventraconnect_sl_social_login providers="google,facebook" context="checkout"]</code></div>
									<div><code>[ventraconnect_sl_social_login redirect_to="/my-account/"]</code></div>
								</div>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php echo esc_html__( 'Provider Setup', 'ventraconnect-social-login' ); ?></th>
							<td>
								<div class="wsc-subtabs">
									<a href="#" class="wsc-subtab is-active" data-type="getting-started"><?php echo esc_html__( 'Getting Started', 'ventraconnect-social-login' ); ?></a>
									<a href="#" class="wsc-subtab" data-type="credentials"><?php echo esc_html__( 'Credentials', 'ventraconnect-social-login' ); ?></a>
								</div>
								<div class="wsc-subtab-panes">
									<!-- Google Getting Started -->
									<div class="wsc-subtab-pane" data-provider="google" data-type="getting-started">
										<div class="wsc-help" style="display:block;">
											<h4><?php echo esc_html__( 'Google Cloud Console Steps', 'ventraconnect-social-login' ); ?></h4>
											<ol class="wsc-steps">
												<li><a target="_blank" rel="noopener" href="https://console.cloud.google.com/apis/credentials">console.cloud.google.com/apis/credentials</a></li>
												<li><?php echo esc_html__( 'Create or select a Project.', 'ventraconnect-social-login' ); ?></li>
												<li><?php echo esc_html__( 'Open OAuth consent screen → User Type = External. Keep status as Testing and add yourself as a Test User. Add your site domain to Authorized domains.', 'ventraconnect-social-login' ); ?></li>
												<li><?php echo esc_html__( 'Go to Credentials → Create credentials → OAuth client ID → Application type = Web application.', 'ventraconnect-social-login' ); ?></li>
												<li><?php echo esc_html__( 'Under Authorized redirect URIs, paste the Redirect URI below exactly.', 'ventraconnect-social-login' ); ?></li>
												<li><?php echo esc_html__( 'Save, then copy the Client ID and Client Secret into the Credentials tab here.', 'ventraconnect-social-login' ); ?></li>
												<li><?php echo esc_html__( 'Click Verify Settings to test login (only Test Users can sign in while consent screen is in Testing).', 'ventraconnect-social-login' ); ?></li>
											</ol>
											<p class="description wsc-small"><?php echo esc_html__( 'Redirect URI', 'ventraconnect-social-login' ); ?>:</p>
											<div class="wsc-row"><code id="wsc-redirect-google2"><?php echo esc_html( $redirect_google ); ?></code> <button type="button" class="button wsc-copy" data-copy="#wsc-redirect-google2" data-label="<?php echo esc_attr__( 'Copy', 'ventraconnect-social-login' ); ?>" data-copied-label="<?php echo esc_attr__( 'Copied', 'ventraconnect-social-login' ); ?>"><?php echo esc_html__( 'Copy', 'ventraconnect-social-login' ); ?></button></div>
											<p class="description wsc-small wsc-muted" style="margin-top:8px;">
												<?php echo esc_html__( 'Notes: Google allows http://localhost for local testing. For public sites use HTTPS. Scopes (openid, email, profile) are requested automatically by the plugin; you do not need to add them manually.', 'ventraconnect-social-login' ); ?>
											</p>
										</div>
									</div>
									  <!-- Google Credentials -->
									  <div class="wsc-subtab-pane" data-provider="google" data-type="credentials">
										  <label><?php echo esc_html__( 'Google Client ID', 'ventraconnect-social-login' ); ?><br>
											  <input type="text" class="regular-text" name="ventraconnect_sl_settings[credentials][google][client_id]" value="<?php echo esc_attr( $creds['google']['client_id'] ?? '' ); ?>"></label><br><br>
										  <label><?php echo esc_html__( 'Google Client Secret', 'ventraconnect-social-login' ); ?><br>
											  <input type="text" class="regular-text" name="ventraconnect_sl_settings[credentials][google][client_secret]" value="<?php echo esc_attr( $creds['google']['client_secret'] ?? '' ); ?>"></label>
									  </div>

									  <!-- GitHub Getting Started -->
									  <div class="wsc-subtab-pane" data-provider="github" data-type="getting-started">
										  <div class="wsc-help" style="display:block;">
											  <h4><?php echo esc_html__( 'GitHub OAuth App Steps', 'ventraconnect-social-login' ); ?></h4>
											  <ol class="wsc-steps">
												  <li><a target="_blank" rel="noopener" href="https://github.com/settings/developers">github.com/settings/developers</a></li>
												  <li><?php echo esc_html__( 'New OAuth App: set an Application name and Homepage URL (your site home).', 'ventraconnect-social-login' ); ?></li>
												  <li><?php echo esc_html__( 'Authorization callback URL: paste the Redirect URI below exactly.', 'ventraconnect-social-login' ); ?></li>
												  <li><?php echo esc_html__( 'Create the app and Generate a new client secret.', 'ventraconnect-social-login' ); ?></li>
												  <li><?php echo esc_html__( 'Copy the Client ID and Client Secret into the Credentials tab here.', 'ventraconnect-social-login' ); ?></li>
												  <li><?php echo esc_html__( 'Click Verify Settings to test login.', 'ventraconnect-social-login' ); ?></li>
											  </ol>
											  <p class="description wsc-small"><?php echo esc_html__( 'Redirect URI', 'ventraconnect-social-login' ); ?>:</p>
											  <div class="wsc-row"><code id="wsc-redirect-github2"><?php echo esc_html( $redirect_github ); ?></code> <button type="button" class="button wsc-copy" data-copy="#wsc-redirect-github2" data-label="<?php echo esc_attr__( 'Copy', 'ventraconnect-social-login' ); ?>" data-copied-label="<?php echo esc_attr__( 'Copied', 'ventraconnect-social-login' ); ?>"><?php echo esc_html__( 'Copy', 'ventraconnect-social-login' ); ?></button></div>
											  <p class="description wsc-small wsc-muted" style="margin-top:8px;">
												  <?php echo esc_html__( 'Notes: Scopes read:user and user:email are requested automatically. GitHub accepts http://localhost for local testing as long as the callback matches exactly.', 'ventraconnect-social-login' ); ?>
											  </p>
										  </div>
									  </div>
									  <!-- GitHub Credentials -->
									  <div class="wsc-subtab-pane" data-provider="github" data-type="credentials">
										  <label><?php echo esc_html__( 'GitHub Client ID', 'ventraconnect-social-login' ); ?><br>
											  <input type="text" class="regular-text" name="ventraconnect_sl_settings[credentials][github][client_id]" value="<?php echo esc_attr( $creds['github']['client_id'] ?? '' ); ?>"></label><br><br>
										  <label><?php echo esc_html__( 'GitHub Client Secret', 'ventraconnect-social-login' ); ?><br>
											  <input type="text" class="regular-text" name="ventraconnect_sl_settings[credentials][github][client_secret]" value="<?php echo esc_attr( $creds['github']['client_secret'] ?? '' ); ?>"></label>
									  </div>

									  <!-- Slack Getting Started -->
									  <div class="wsc-subtab-pane" data-provider="slack" data-type="getting-started">
										  <div class="wsc-help" style="display:block;">
											  <h4><?php echo esc_html__( 'Slack App Steps', 'ventraconnect-social-login' ); ?></h4>
											  <ol class="wsc-steps">
												  <li><a target="_blank" rel="noopener" href="https://api.slack.com/apps">api.slack.com/apps</a></li>
												  <li><?php echo esc_html__( 'Create New App → From scratch, select your workspace.', 'ventraconnect-social-login' ); ?></li>
												  <li><?php echo esc_html__( 'Left nav → OAuth & Permissions → Redirect URLs: add the Redirect URI below and Save.', 'ventraconnect-social-login' ); ?></li>
												  <li><?php echo esc_html__( 'In OAuth & Permissions → OpenID Connect Scopes: add openid, email, profile.', 'ventraconnect-social-login' ); ?></li>
												  <li><?php echo esc_html__( 'Left nav → Install App → Install to Workspace.', 'ventraconnect-social-login' ); ?></li>
												  <li><?php echo esc_html__( 'Basic Information → App Credentials: copy Client ID and Client Secret, then paste into the Credentials tab here and Verify Settings.', 'ventraconnect-social-login' ); ?></li>
											  </ol>
											  <p class="description wsc-small"><?php echo esc_html__( 'Redirect URI', 'ventraconnect-social-login' ); ?>:</p>
											  <div class="wsc-row"><code id="wsc-redirect-slack2"><?php echo esc_html( $redirect_slack ); ?></code> <button type="button" class="button wsc-copy" data-copy="#wsc-redirect-slack2" data-label="<?php echo esc_attr__( 'Copy', 'ventraconnect-social-login' ); ?>" data-copied-label="<?php echo esc_attr__( 'Copied', 'ventraconnect-social-login' ); ?>"><?php echo esc_html__( 'Copy', 'ventraconnect-social-login' ); ?></button></div>
											  <p class="description wsc-small wsc-muted" style="margin-top:8px;">
												  <?php echo esc_html__( 'Notes: Testers must belong to the selected Slack workspace. Redirect URL must match exactly. For non-distributed apps, supply the Team ID on the Credentials tab to lock the flow to your workspace.', 'ventraconnect-social-login' ); ?>
											  </p>
										  </div>
									  </div>
									  <!-- Slack Credentials -->
									  <div class="wsc-subtab-pane" data-provider="slack" data-type="credentials">
										  <label><?php echo esc_html__( 'Slack Client ID', 'ventraconnect-social-login' ); ?><br>
											  <input type="text" class="regular-text" name="ventraconnect_sl_settings[credentials][slack][client_id]" value="<?php echo esc_attr( $creds['slack']['client_id'] ?? '' ); ?>"></label><br><br>
										  <label><?php echo esc_html__( 'Slack Client Secret', 'ventraconnect-social-login' ); ?><br>
											  <input type="text" class="regular-text" name="ventraconnect_sl_settings[credentials][slack][client_secret]" value="<?php echo esc_attr( $creds['slack']['client_secret'] ?? '' ); ?>"></label><br><br>
										  <label><?php echo esc_html__( 'Slack Team ID (optional)', 'ventraconnect-social-login' ); ?><br>
											  <input type="text" class="regular-text" name="ventraconnect_sl_settings[credentials][slack][team]" value="<?php echo esc_attr( $creds['slack']['team'] ?? '' ); ?>"></label>
										  <p class="description wsc-small wsc-muted">
											  <?php echo esc_html__( 'Required if your app is not distributed. Find it under Basic Information → App-Level Tokens (Team ID) or by visiting https://slack.com/api/team.info with your bot token.', 'ventraconnect-social-login' ); ?>
										  </p>
									  </div>

									  <!-- Discord Getting Started -->
									  <div class="wsc-subtab-pane" data-provider="discord" data-type="getting-started">
										  <div class="wsc-help" style="display:block;">
											  <h4><?php echo esc_html__( 'Discord Application Steps', 'ventraconnect-social-login' ); ?></h4>
											  <ol class="wsc-steps">
												  <li><a target="_blank" rel="noopener" href="https://discord.com/developers/applications">discord.com/developers/applications</a></li>
												  <li><?php echo esc_html__( 'New Application → name it, then open the app.', 'ventraconnect-social-login' ); ?></li>
												  <li><?php echo esc_html__( 'OAuth2 → General → Redirects: add the Redirect URI below exactly.', 'ventraconnect-social-login' ); ?></li>
												  <li><?php echo esc_html__( 'OAuth2 → General: copy Client ID; click Reset Secret to reveal Client Secret.', 'ventraconnect-social-login' ); ?></li>
												  <li><?php echo esc_html__( 'Paste Client ID and Client Secret into the Credentials tab here, then Verify Settings.', 'ventraconnect-social-login' ); ?></li>
											  </ol>
											  <p class="description wsc-small"><?php echo esc_html__( 'Redirect URI', 'ventraconnect-social-login' ); ?>:</p>
											  <div class="wsc-row"><code id="wsc-redirect-discord2"><?php echo esc_html( $redirect_discord ); ?></code> <button type="button" class="button wsc-copy" data-copy="#wsc-redirect-discord2" data-label="<?php echo esc_attr__( 'Copy', 'ventraconnect-social-login' ); ?>" data-copied-label="<?php echo esc_attr__( 'Copied', 'ventraconnect-social-login' ); ?>"><?php echo esc_html__( 'Copy', 'ventraconnect-social-login' ); ?></button></div>
											  <p class="description wsc-small wsc-muted" style="margin-top:8px;">
												  <?php echo esc_html__( 'Notes: Scopes identify and email are requested automatically. Localhost is accepted for testing if the callback matches exactly.', 'ventraconnect-social-login' ); ?>
											  </p>
										  </div>
									  </div>
									  <!-- Discord Credentials -->
									  <div class="wsc-subtab-pane" data-provider="discord" data-type="credentials">
										  <label><?php echo esc_html__( 'Discord Client ID', 'ventraconnect-social-login' ); ?><br>
											  <input type="text" class="regular-text" name="ventraconnect_sl_settings[credentials][discord][client_id]" value="<?php echo esc_attr( $creds['discord']['client_id'] ?? '' ); ?>"></label><br><br>
										  <label><?php echo esc_html__( 'Discord Client Secret', 'ventraconnect-social-login' ); ?><br>
											  <input type="text" class="regular-text" name="ventraconnect_sl_settings[credentials][discord][client_secret]" value="<?php echo esc_attr( $creds['discord']['client_secret'] ?? '' ); ?>"></label>
										</div>

									  <!-- WordPress.com Getting Started -->
									  <div class="wsc-subtab-pane" data-provider="wordpress" data-type="getting-started">
										  <div class="wsc-help" style="display:block;">
											  <h4><?php echo esc_html__( 'WordPress.com App Steps', 'ventraconnect-social-login' ); ?></h4>
											  <ol class="wsc-steps">
												  <li><a target="_blank" rel="noopener" href="https://developer.wordpress.com/apps/">developer.wordpress.com/apps</a></li>
												  <li><?php echo esc_html__( 'Create a new application with a name and description.', 'ventraconnect-social-login' ); ?></li>
												  <li><?php echo esc_html__( 'Website URL: enter your site home (e.g., https://YOUR-SITE/).', 'ventraconnect-social-login' ); ?></li>
												  <li><?php echo esc_html__( 'Redirect URLs: paste the Redirect URI below exactly.', 'ventraconnect-social-login' ); ?></li>
												  <li><?php echo esc_html__( 'Save, then copy the Client ID and generate a Client Secret.', 'ventraconnect-social-login' ); ?></li>
												  <li><?php echo esc_html__( 'Paste Client ID and Client Secret into the Credentials tab here, then Verify Settings.', 'ventraconnect-social-login' ); ?></li>
											  </ol>
											  <p class="description wsc-small"><?php echo esc_html__( 'Redirect URI', 'ventraconnect-social-login' ); ?>:</p>
											  <div class="wsc-row"><code id="wsc-redirect-wordpress2"><?php echo esc_html( $redirect_wordpress ); ?></code> <button type="button" class="button wsc-copy" data-copy="#wsc-redirect-wordpress2" data-label="<?php echo esc_attr__( 'Copy', 'ventraconnect-social-login' ); ?>" data-copied-label="<?php echo esc_attr__( 'Copied', 'ventraconnect-social-login' ); ?>"><?php echo esc_html__( 'Copy', 'ventraconnect-social-login' ); ?></button></div>
											  <p class="description wsc-small wsc-muted" style="margin-top:8px;">
												  <?php echo esc_html__( 'Notes: HTTPS is recommended. For local development, use a public HTTPS tunnel if redirects fail.', 'ventraconnect-social-login' ); ?>
											  </p>
										  </div>
									  </div>
									  <!-- WordPress.com Credentials -->
									  <div class="wsc-subtab-pane" data-provider="wordpress" data-type="credentials">
										  <label><?php echo esc_html__( 'WordPress.com Client ID', 'ventraconnect-social-login' ); ?><br>
											  <input type="text" class="regular-text" name="ventraconnect_sl_settings[credentials][wordpress][client_id]" value="<?php echo esc_attr( $creds['wordpress']['client_id'] ?? '' ); ?>"></label><br><br>
										  <label><?php echo esc_html__( 'WordPress.com Client Secret', 'ventraconnect-social-login' ); ?><br>
											  <input type="text" class="regular-text" name="ventraconnect_sl_settings[credentials][wordpress][client_secret]" value="<?php echo esc_attr( $creds['wordpress']['client_secret'] ?? '' ); ?>"></label>
									  </div>

									  <!-- Facebook Getting Started -->
									<div class="wsc-subtab-pane" data-provider="facebook" data-type="getting-started">
										<div class="wsc-help" style="display:block;">
											<h4><?php echo esc_html__( 'Meta for Developers Steps', 'ventraconnect-social-login' ); ?></h4>
											<ol class="wsc-steps">
												<li><a target="_blank" rel="noopener" href="https://developers.facebook.com/apps/">developers.facebook.com/apps</a></li>
												<li><?php echo esc_html__( 'Create App -> Consumer.', 'ventraconnect-social-login' ); ?></li>
												<li><?php echo esc_html__( 'Add Facebook Login -> Settings.', 'ventraconnect-social-login' ); ?></li>
												<li><?php echo esc_html__( 'Add Valid OAuth Redirect URI: paste the Redirect URI below.', 'ventraconnect-social-login' ); ?></li>
												<li><?php echo esc_html__( 'Copy App ID & App Secret into the fields on the Credentials tab.', 'ventraconnect-social-login' ); ?></li>
												<li><?php echo esc_html__( 'Switch app to Live mode for real emails.', 'ventraconnect-social-login' ); ?></li>
											</ol>
											<p class="description wsc-small"><?php echo esc_html__( 'Valid OAuth Redirect URI', 'ventraconnect-social-login' ); ?>:</p>
											<div class="wsc-row"><code id="wsc-redirect-facebook2"><?php echo esc_html( $redirect_facebook ); ?></code> <button type="button" class="button wsc-copy" data-copy="#wsc-redirect-facebook2" data-label="<?php echo esc_attr__( 'Copy', 'ventraconnect-social-login' ); ?>" data-copied-label="<?php echo esc_attr__( 'Copied', 'ventraconnect-social-login' ); ?>"><?php echo esc_html__( 'Copy', 'ventraconnect-social-login' ); ?></button></div>
										</div>
									</div>
									<!-- Facebook Credentials -->
									<div class="wsc-subtab-pane" data-provider="facebook" data-type="credentials">
										<label><?php echo esc_html__( 'Facebook App ID', 'ventraconnect-social-login' ); ?><br>
											<input type="text" class="regular-text" name="ventraconnect_sl_settings[credentials][facebook][client_id]" value="<?php echo esc_attr( $creds['facebook']['client_id'] ?? '' ); ?>"></label><br><br>
										<label><?php echo esc_html__( 'Facebook App Secret', 'ventraconnect-social-login' ); ?><br>
											<input type="text" class="regular-text" name="ventraconnect_sl_settings[credentials][facebook][client_secret]" value="<?php echo esc_attr( $creds['facebook']['client_secret'] ?? '' ); ?>"></label>
									</div>
								</div>
							</td>
						</tr>
						</table>

						<!-- Moved: Debug controls placed at bottom of General tab for better UX -->
						<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><?php echo esc_html__( 'Debug mode', 'ventraconnect-social-login' ); ?></th>
							<td>
								<label><input type="checkbox" name="ventraconnect_sl_settings[debug_mode]" value="1" <?php checked( $debug_mode ); ?>> <?php echo esc_html__( 'Enable', 'ventraconnect-social-login' ); ?></label>
								<p class="description wsc-small"><?php echo esc_html__( 'Logs OAuth errors to PHP error log and surfaces extra details in admin notices.', 'ventraconnect-social-login' ); ?></p>
							</td>
						</tr>
						<!-- Integration debug controls are reserved for extensions -->

						</table>

						</div>
		</div>
				</div>
		<?php
	}

	/**
	 * Render Provider basics: Getting Started + Button Style + Credentials.
	 * Markup-only: expects pre-assembled data, no conditional logic here.
	 *
	 * @param string   $slug       Provider slug (e.g., google, facebook)
	 * @param array    $provider   Meta like label, redirect, id/secret labels, and prebuilt getting_started_html
	 * @param array    $creds      Full provider creds array (will read $creds[$slug])
	 * @param array    $themes     Per-provider theme values (unused here but reserved)
	 * @param array    $overrides  Per-provider theme override flags (unused here but reserved)
	 * @param array    $texts      Per-provider button text (unused here but reserved)
	* @param callable $isPro      Callable to check extension availability (unused here but reserved)
	 */
	public function renderProviderConfigBasics( string $slug, array $provider, array $creds, array $themes, array $overrides, array $texts, callable $isPro ): void { // phpcs:ignore Generic.Metrics.CyclomaticComplexity.TooHigh
		$label       = (string) ( $provider['label'] ?? ucfirst( $slug ) );
		$id_label    = (string) ( $provider['id_label'] ?? __( 'Client ID', 'ventraconnect-social-login' ) );
		$sec_label   = (string) ( $provider['secret_label'] ?? __( 'Client Secret', 'ventraconnect-social-login' ) );
		$getting_html = (string) ( $provider['getting_started_html'] ?? '' );
		?>
		<div class="wsc-card">
			<h3><?php echo esc_html__( 'Getting Started', 'ventraconnect-social-login' ); ?></h3>
			<div class="wsc-help">
				<?php echo wp_kses_post( $getting_html ); ?>
			</div>
		</div>
		<div class="wsc-card" style="margin-top:12px;">
			<h3><?php echo esc_html__( 'Credentials', 'ventraconnect-social-login' ); ?></h3>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php echo esc_html( $label . ' ' . $id_label ); ?></th>
					<td><input type="text" class="regular-text" name="ventraconnect_sl_settings[provider_creds][<?php echo esc_attr( $slug ); ?>][client_id]" value="<?php echo esc_attr( $creds[ $slug ]['client_id'] ?? '' ); ?>"/></td>
				</tr>
				<tr>
					<th scope="row"><?php echo esc_html( $label . ' ' . $sec_label ); ?></th>
					<td><input type="text" class="regular-text" name="ventraconnect_sl_settings[provider_creds][<?php echo esc_attr( $slug ); ?>][client_secret]" value="<?php echo esc_attr( $creds[ $slug ]['client_secret'] ?? '' ); ?>"/></td>
				</tr>
			</table>
			<p style="margin-top:8px;">
				<?php submit_button( __( 'Save Changes', 'ventraconnect-social-login' ), 'primary', 'submit', false ); ?>
			</p>
		</div>
		<?php
	}

	public function renderProviderEmbed( array $state, callable $isPro ): void {
	    $slug = isset( $state['slug'] ) ? (string) $state['slug'] : '';
	    if ( '' === $slug ) {
	        return;
	    }
	    $settings = (array) ( $state['settings'] ?? [] );
	    $creds    = (array) ( $state['creds'] ?? [] );
	    $label    = isset( $state['label'] ) ? (string) $state['label'] : ucfirst( $slug );
	    $redirect = isset( $state['redirect'] ) ? (string) $state['redirect'] : '';
	    $rid      = isset( $state['redirect_id'] ) ? (string) $state['redirect_id'] : ( 'wsc-redirect-' . sanitize_html_class( $slug ) );
	    $enabled_providers = (array) ( $state['enabled'] ?? ( $settings['providers'] ?? [] ) );
	    $admin_email = isset( $state['admin_email'] ) ? (string) $state['admin_email'] : '';
	    $test_url   = isset( $state['verify_url'] ) ? (string) $state['verify_url'] : '';
	    $diag_nonce = isset( $state['diag_nonce'] ) ? (string) $state['diag_nonce'] : '';
	    $diag_url   = isset( $state['diag_url'] ) ? (string) $state['diag_url'] : '';
	    $upsell_copy = (array) ( $state['upsell_copy'] ?? [] );
	    $pro = (bool) call_user_func( $isPro );
	    $diag_url_attr = esc_url( $diag_url );


		// No extension-only providers in this free build; no special casing needed.

	    echo '<div class="wsc-card" style="margin-top:12px;">';
	    echo '<h3>' . esc_html__( 'Getting Started', 'ventraconnect-social-login' ) . '</h3>';
	    echo '<div class="wsc-help">';
	    if ( 'amazon' === $slug ) {
	        $home_url = home_url();
	        $parts = wp_parse_url( $home_url );
	        $domain = '';
	        if ( !empty($parts['scheme']) && !empty($parts['host']) ) {
	            $domain = $parts['scheme'] . '://' . $parts['host'];
	            if ( !empty($parts['port']) ) {
	                $domain .= ':' . $parts['port'];
	            }
	        } else {
	            $domain = $home_url;
	        }
	        echo '<h4>' . esc_html__( 'Amazon Getting Started Steps', 'ventraconnect-social-login' ) . '</h4>';
	        echo '<ol class="wsc-steps">';
	        echo '<li>' . esc_html__( 'To enable Amazon Login in VentraConnect Social Login, you need to create an Amazon app first.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li><a target="_blank" rel="noopener" href="https://developer.amazon.com/lwa/sp/overview.html">https://developer.amazon.com/lwa/sp/overview.html</a> ' . esc_html__( 'and sign in with your Amazon account.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'If you don’t have a Security Profile yet, click the orange Create a New Security Profile button on the left side.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Fill in the following fields:', 'ventraconnect-social-login' ) . '</li>';
	        echo '<ul>';
	        echo '<li>' . esc_html__( 'Security Profile Name', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Security Profile Description', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Consent Privacy Notice URL (link to your site’s privacy policy)', 'ventraconnect-social-login' ) . '</li>';
	        echo '</ul>';
	        echo '<li>' . esc_html__( 'Click Save once all fields are filled.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'On the right side, under Manage, hover over the gear icon and select Web Settings.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Click Edit.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . sprintf(
	            /* translators: 1: Link to the site homepage URL. */
	            esc_html__( 'In Allowed Origins, enter your website homepage URL: %1$s.', 'ventraconnect-social-login' ),
	            '<a href="' . esc_url( $domain ) . '" target="_blank" rel="noopener">' . esc_html( $domain ) . '</a>'
	        ) . '</li>';
	        echo '<li>' . esc_html__( 'In Allowed Return URLs, paste the redirect URL shown in your VentraConnect → Providers → Amazon settings.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Click Save to apply the changes.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Under the Web Settings section, locate your Client ID and Client Secret — you’ll need these for VentraConnect.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'In your WordPress dashboard, open VentraConnect → Providers → Amazon.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Paste your Client ID and Client Secret, then click Save.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Click Verify Settings to test your connection.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Once verified, users can log in or register on your site using their Amazon account.', 'ventraconnect-social-login' ) . '</li>';
	        echo '</ol>';
	        echo '<p class="description wsc-small">' . esc_html__( 'Redirect URI', 'ventraconnect-social-login' ) . ':</p>';
	        echo '<div class="wsc-row"><code id="' . esc_attr( $rid ) . '">' . esc_html( $redirect ) . '</code> <button type="button" class="button wsc-copy" data-copy="#' . esc_attr( $rid ) . '" data-label="' . esc_attr__( 'Copy', 'ventraconnect-social-login' ) . '" data-copied-label="' . esc_attr__( 'Copied', 'ventraconnect-social-login' ) . '">' . esc_html__( 'Copy', 'ventraconnect-social-login' ) . '</button></div>';
	        echo '<p class="description wsc-small" style="margin-top:8px;">' . esc_html__( 'Allowed Origins:', 'ventraconnect-social-login' ) . '</p>';
	        echo '<div class="wsc-row"><code>' . esc_html( $domain ) . '</code></div>';
	    } elseif ( 'google' === $slug ) {
	        $home_url = home_url();
	        $parts = wp_parse_url( $home_url );
	        $domain = '';
	        if ( !empty($parts['scheme']) && !empty($parts['host']) ) {
	            $domain = $parts['scheme'] . '://' . $parts['host'];
	            if ( !empty($parts['port']) ) {
	                $domain .= ':' . $parts['port'];
	            }
	        } else {
	            $domain = $home_url;
	        }
	        echo '<h4>' . esc_html__( 'Google Getting Started Steps', 'ventraconnect-social-login' ) . '</h4>';
	        echo '<ol class="wsc-steps">';
	        echo '<li>' . esc_html__( 'To enable Google Login in VentraConnect, you need to create a Google App first.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li><a target="_blank" rel="noopener" href="https://console.developers.google.com/apis/">https://console.developers.google.com/apis/</a> ' . esc_html__( 'and sign in with your Google account.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Click Select a project → New Project, name it, and click Create.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Make sure your new project is selected in the top bar.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'From the left menu, go to APIs & Services → OAuth consent screen and click Get started.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Enter your App name and Support email, then choose External as the user type.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . sprintf(
	            /* translators: 1: Link to the main site domain. */
	            esc_html__( 'Add your contact email, click Next, then under Authorized domains, click Add Domain and enter your main domain: %1$s.', 'ventraconnect-social-login' ),
	            '<a href="' . esc_url( $domain ) . '" target="_blank" rel="noopener">' . esc_html( $domain ) . '</a>'
	        ) . '</li>';
	        echo '<li>' . esc_html__( 'Add your Home, Privacy Policy, and Terms of Service links, then click Save and Continue.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Go to Credentials → Create Credentials → OAuth Client ID.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Choose Web application, give it a name, and under Authorized redirect URIs, paste the redirect URL shown in your VentraConnect Google settings.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Click Create, then copy your Client ID and Client Secret.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'In your WordPress dashboard, open VentraConnect → Providers → Google, and paste your Client ID and Client Secret into their fields, then click Save.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'If your app is in Testing mode, only test users can log in. To make it live, open the OAuth consent screen, click Publish App, and confirm.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Click Verify Settings in the Google settings tab to confirm the connection.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Once verified, Google Login will be ready to use on your site.', 'ventraconnect-social-login' ) . '</li>';
	        echo '</ol>';
	        echo '<p class="description wsc-small">' . esc_html__( 'Redirect URI', 'ventraconnect-social-login' ) . ':</p>';
	        echo '<div class="wsc-row"><code id="' . esc_attr( $rid ) . '">' . esc_html( $redirect ) . '</code> <button type="button" class="button wsc-copy" data-copy="#' . esc_attr( $rid ) . '" data-label="' . esc_attr__( 'Copy', 'ventraconnect-social-login' ) . '" data-copied-label="' . esc_attr__( 'Copied', 'ventraconnect-social-login' ) . '">' . esc_html__( 'Copy', 'ventraconnect-social-login' ) . '</button></div>';
	    } elseif ( 'microsoft' === $slug ) {
	        $home_url = home_url();
	        $parts = wp_parse_url( $home_url );
	        $domain = '';
	        if ( !empty($parts['scheme']) && !empty($parts['host']) ) {
	            $domain = $parts['scheme'] . '://' . $parts['host'];
	            if ( !empty($parts['port']) ) {
	                $domain .= ':' . $parts['port'];
	            }
	        } else {
	            $domain = $home_url;
	        }
	        echo '<h4>' . esc_html__( 'Microsoft Getting Started Steps', 'ventraconnect-social-login' ) . '</h4>';
	        echo '<ol class="wsc-steps">';
	        echo '<li>' . esc_html__( 'To enable Microsoft Login in VentraConnect Social Login, you need to create an app in Microsoft Entra (Azure).', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li><a target="_blank" rel="noopener" href="https://entra.microsoft.com/">https://entra.microsoft.com/</a> ' . esc_html__( 'and sign in with your Microsoft account.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Navigate to Entra ID → App registrations, then click New registration.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Enter a name for your app.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Under Supported account types, choose who can use the login (e.g., single tenant, multi-tenant, or personal Microsoft accounts).', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'In the Redirect URI field, paste the redirect URL shown at the bottom of these steps.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Click Register to create your app.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Copy the Application (Client) ID - this will be your Client ID.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'From the left menu, go to Certificates & Secrets, then click New client secret.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Add a description and expiration period, then click Add.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Copy the Client Secret value immediately (it won’t be shown again).', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Go to API Permissions → Add a permission → Microsoft Graph → Delegated permissions, then select User.Read.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Click Grant admin consent if required.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'In your WordPress dashboard, open VentraConnect → Providers → Microsoft.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Paste your Client ID and Client Secret, then click Save.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Click Verify to test your connection.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Once verified, users can log in or register on your site using their Microsoft account.', 'ventraconnect-social-login' ) . '</li>';
	        echo '</ol>';
	        echo '<p class="description wsc-small">' . esc_html__( 'Redirect URI', 'ventraconnect-social-login' ) . ':</p>';
	        echo '<div class="wsc-row"><code id="' . esc_attr( $rid ) . '">' . esc_html( $redirect ) . '</code> <button type="button" class="button wsc-copy" data-copy="#' . esc_attr( $rid ) . '" data-label="' . esc_attr__( 'Copy', 'ventraconnect-social-login' ) . '" data-copied-label="' . esc_attr__( 'Copied', 'ventraconnect-social-login' ) . '">' . esc_html__( 'Copy', 'ventraconnect-social-login' ) . '</button></div>';
	    } elseif ( 'facebook' === $slug ) {
	        $home_url = home_url();
	        $parts = wp_parse_url( $home_url );
	        $domain = '';
	        if ( !empty($parts['scheme']) && !empty($parts['host']) ) {
	            $domain = $parts['scheme'] . '://' . $parts['host'];
	            if ( !empty($parts['port']) ) {
	                $domain .= ':' . $parts['port'];
	            }
	        } else {
	            $domain = $home_url;
	        }
	        echo '<h4>' . esc_html__( 'Facebook Getting Started Steps', 'ventraconnect-social-login' ) . '</h4>';
	        echo '<ol class="wsc-steps">';
	        echo '<li>' . esc_html__( 'To enable Facebook Login in VentraConnect Social Login, you need to create a Facebook App first.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li><a target="_blank" rel="noopener" href="https://developers.facebook.com/apps/">https://developers.facebook.com/apps/</a> ' . esc_html__( 'and log in with your Facebook account.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Click Create App, then choose Authenticate and request data from users with Facebook Login and click Next.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Enter your App Name and Contact Email, then click Next again.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'On the overview screen, click Go to Dashboard and complete any security check if prompted.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'In the left menu, click Use cases, find Authenticate and request data from users with Facebook Login, and click Customize.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Under Permissions, find email and click Add.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'From the left sidebar, go to Facebook Login → Settings.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'In the Valid OAuth Redirect URIs field, paste the redirect URL shown in your VentraConnect Facebook settings, then click Save changes.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Click the gear icon → App Settings → Basic.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . sprintf(
	            /* translators: 1: Link to the main site domain. */
	            esc_html__( 'In App Domains, enter your main domain: %1$s.', 'ventraconnect-social-login' ),
	            '<a href="' . esc_url( $domain ) . '" target="_blank" rel="noopener">' . esc_html( $domain ) . '</a>'
	        ) . '</li>';
	        echo '<li>' . esc_html__( 'Add your Privacy Policy URL, Terms of Service URL, and Data Deletion Instructions URL (pointing to a page that explains how users can delete their accounts).', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Choose an App Category and upload an App Icon.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Scroll down and click + Add Platform → Website, then add your site URL (the same one used in VentraConnect).', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Click Save Changes.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'To make your app public, you must verify your business. Go to Review → Verification and complete Business Verification.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'After verification, go to Review → App Review, open your app, fill in any missing details, and submit for review.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Once approved, open the Publish tab, answer the required Data Handling Questions, then click the Publish button to go live.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Finally, go back to App Settings → Basic and copy your App ID and App Secret (click Show to view it).', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'In your WordPress dashboard, open VentraConnect → Providers → Facebook.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Paste your App ID and App Secret in their fields and click Save.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Click Verify Settings in the Facebook settings tab to confirm the connection.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Once verified, Facebook Login will be active on your site.', 'ventraconnect-social-login' ) . '</li>';
	        echo '</ol>';
	        echo '<p class="description wsc-small">' . esc_html__( 'Valid OAuth Redirect URI', 'ventraconnect-social-login' ) . ':</p>';
	        echo '<div class="wsc-row"><code id="' . esc_attr( $rid ) . '">' . esc_html( $redirect ) . '</code> <button type="button" class="button wsc-copy" data-copy="#' . esc_attr( $rid ) . '" data-label="' . esc_attr__( 'Copy', 'ventraconnect-social-login' ) . '" data-copied-label="' . esc_attr__( 'Copied', 'ventraconnect-social-login' ) . '">' . esc_html__( 'Copy', 'ventraconnect-social-login' ) . '</button></div>';
	    } elseif ( 'twitch' === $slug ) {
	        echo '<h4>' . esc_html__( 'Twitch Developer Console Steps', 'ventraconnect-social-login' ) . '</h4>';
	        echo '<ol class="wsc-steps">';
	        echo '<li>' . esc_html__( 'To enable Twitch Login in VentraConnect Social Login, you need to create a Twitch app first.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li><a target="_blank" rel="noopener" href="https://dev.twitch.tv/console">Twitch Developer Console</a> ' . esc_html__( 'and sign in with your Twitch account.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Make sure your Twitch account is verified and has Two-Factor Authentication (2FA) enabled.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'If they are not enabled yet, open Twitch Settings > Security and Privacy to set them up.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'In the Developer Console, open the Applications tab.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Click + Register Your Application on the right side.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Enter your App Name.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'In the OAuth Redirect URLs field, paste the redirect URL shown at the end of these steps.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Under Category, select Website Integration.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Complete the human verification test.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Click Create.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'On the Applications tab, find your app and click Manage.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Click New Secret to generate your Client Secret.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Copy your Client ID and Client Secret - you will need them for VentraConnect.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'In your WordPress dashboard, open VentraConnect > Providers > Twitch.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Paste your Client ID and Client Secret, then click Save.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Click Verify to test your connection.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Once verified, users can log in or register on your site using their Twitch account.', 'ventraconnect-social-login' ) . '</li>';
	        echo '</ol>';
	        echo '<p class="description wsc-small">' . esc_html__( 'Redirect URI', 'ventraconnect-social-login' ) . ':</p>';
	        echo '<div class="wsc-row"><code id="' . esc_attr( $rid ) . '">' . esc_html( $redirect ) . '</code> <button type="button" class="button wsc-copy" data-copy="#' . esc_attr( $rid ) . '" data-label="' . esc_attr__( 'Copy', 'ventraconnect-social-login' ) . '" data-copied-label="' . esc_attr__( 'Copied', 'ventraconnect-social-login' ) . '">' . esc_html__( 'Copy', 'ventraconnect-social-login' ) . '</button></div>';
	    } elseif ( 'reddit' === $slug ) {
	        echo '<h4>' . esc_html__( 'Reddit App Steps', 'ventraconnect-social-login' ) . '</h4>';
	        echo '<ol class="wsc-steps">';
	        echo '<li>' . esc_html__( 'To enable Reddit Login in VentraConnect Social Login, you need to create a Reddit app first.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li><a target="_blank" rel="noopener" href="https://www.reddit.com/prefs/apps">Reddit App Preferences page</a> ' . esc_html__( 'and sign in with your Reddit account.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Scroll down and click “are you a developer? create an app…”.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Select the web app option.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Enter a Name for your app.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( '(Optional) Add a Description and an About URL for your app.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'In the Redirect URI field, paste the redirect URL shown at the end of these steps.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Complete the human verification test.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Click Create app.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Copy your Client ID (displayed just below your app name and type).', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Copy your Client Secret (shown next to “secret”).', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'In your WordPress dashboard, open VentraConnect > Providers > Reddit.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Paste your Client ID and Client Secret, then click Save.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Click Verify Settings to test your connection.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Once verified, users can log in or register on your site using their Reddit account.', 'ventraconnect-social-login' ) . '</li>';
	        echo '</ol>';
	        echo '<p class="description wsc-small">' . esc_html__( 'Redirect URI', 'ventraconnect-social-login' ) . ':</p>';
	        echo '<div class="wsc-row"><code id="' . esc_attr( $rid ) . '">' . esc_html( $redirect ) . '</code> <button type="button" class="button wsc-copy" data-copy="#' . esc_attr( $rid ) . '" data-label="' . esc_attr__( 'Copy', 'ventraconnect-social-login' ) . '" data-copied-label="' . esc_attr__( 'Copied', 'ventraconnect-social-login' ) . '">' . esc_html__( 'Copy', 'ventraconnect-social-login' ) . '</button></div>';
	    } elseif ( 'yahoo' === $slug ) {
	        $home_url = home_url();
	        $parts = wp_parse_url( $home_url );
	        $domain = '';
	        if ( !empty($parts['scheme']) && !empty($parts['host']) ) {
	            $domain = $parts['scheme'] . '://' . $parts['host'];
	            if ( !empty($parts['port']) ) {
	                $domain .= ':' . $parts['port'];
	            }
	        } else {
	            $domain = $home_url;
	        }
	        echo '<h4>' . esc_html__( 'Yahoo Getting Started Steps', 'ventraconnect-social-login' ) . '</h4>';
	        echo '<ol class="wsc-steps">';
	        echo '<li>' . esc_html__( 'To enable Yahoo Login in VentraConnect Social Login, you need to create a Yahoo app first.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li><a target="_blank" rel="noopener" href="https://developer.yahoo.com/apps/">https://developer.yahoo.com/apps/</a> ' . esc_html__( 'and sign in with your Yahoo account.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Click Create an App in the top-right corner.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Enter your Application Name.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Add a short Description for your app.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . sprintf(
	            /* translators: 1: Link to the site homepage URL. */
	            esc_html__( 'In the Home Page URL field, enter your website’s main URL: %1$s.', 'ventraconnect-social-login' ),
	            '<a href="' . esc_url( $domain ) . '" target="_blank" rel="noopener">' . esc_html( $domain ) . '</a>'
	        ) . '</li>';
	        echo '<li>' . esc_html__( 'In the Redirect URI(s) field, copay and paste the redirect URL shown at the end of these steps', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Under OAuth Client Type, select Confidential Client.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'In the API Permissions section, select OpenID Connect Permissions and enable both Email and Profile.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Click Create App.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'At the top of the page, copy your Client ID and Client Secret — you’ll need these for VentraConnect.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'In your WordPress dashboard, open VentraConnect → Providers → Yahoo.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Paste your Client ID and Client Secret, then click Save.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Click Verify Settings to test your connection.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Once verified, users can log in or register on your site using their Yahoo account.', 'ventraconnect-social-login' ) . '</li>';
	        echo '</ol>';
	        echo '<p class="description wsc-small">' . esc_html__( 'Redirect URI', 'ventraconnect-social-login' ) . ':</p>';
	        echo '<div class="wsc-row"><code id="' . esc_attr( $rid ) . '">' . esc_html( $redirect ) . '</code> <button type="button" class="button wsc-copy" data-copy="#' . esc_attr( $rid ) . '" data-label="' . esc_attr__( 'Copy', 'ventraconnect-social-login' ) . '" data-copied-label="' . esc_attr__( 'Copied', 'ventraconnect-social-login' ) . '">' . esc_html__( 'Copy', 'ventraconnect-social-login' ) . '</button></div>';
	    } elseif ( 'twitter' === $slug ) {
	        $home_url = home_url();
	        $parts = wp_parse_url( $home_url );
	        $domain = '';
	        if ( !empty($parts['scheme']) && !empty($parts['host']) ) {
	            $domain = $parts['scheme'] . '://' . $parts['host'];
	            if ( !empty($parts['port']) ) {
	                $domain .= ':' . $parts['port'];
	            }
	        } else {
	            $domain = $home_url;
	        }
	        echo '<h4>' . esc_html__( 'X (Twitter) Getting Started Steps', 'ventraconnect-social-login' ) . '</h4>';
	        echo '<ol class="wsc-steps">';
	        echo '<li>' . esc_html__( 'To enable X (Twitter) Login in VentraConnect Social Login, you need to create a developer app first.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li><a target="_blank" rel="noopener" href="https://developer.twitter.com/en/portal/dashboard">https://developer.twitter.com/en/portal/dashboard</a> ' . esc_html__( 'and register for a Developer Account (approval may take a few days).', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'After approval, open Projects & Apps → Overview and click Create App.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'In your new app settings, enable User Authentication.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Choose App Type: Web App and set permissions according to your needs (e.g., Read/Write).', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'In the Callback URI / Redirect URL field, paste the redirect URL shown at the bottoms of these steps.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . sprintf(
	            /* translators: 1: Link to the website URL. */
	            esc_html__( 'Enter your Website URL: %1$s, then click Save.', 'ventraconnect-social-login' ),
	            '<a href="' . esc_url( $domain ) . '" target="_blank" rel="noopener">' . esc_html( $domain ) . '</a>'
	        ) . '</li>';
	        echo '<li>' . esc_html__( 'Copy your Client ID (API Key) and Client Secret (API Secret Key).', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Go back to your WordPress dashboard and open VentraConnect → Providers → X (Twitter).', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Paste your Client ID and Client Secret, then click Save.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Click Verify settings to test your connection.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Once verified, X (Twitter) Login will be active on your site — users can log in or register using their X account.', 'ventraconnect-social-login' ) . '</li>';
	        echo '</ol>';
	        echo '<p class="description wsc-small">' . esc_html__( 'Redirect URI', 'ventraconnect-social-login' ) . ':</p>';
	        echo '<div class="wsc-row"><code id="' . esc_attr( $rid ) . '">' . esc_html( $redirect ) . '</code> <button type="button" class="button wsc-copy" data-copy="#' . esc_attr( $rid ) . '" data-label="' . esc_attr__( 'Copy', 'ventraconnect-social-login' ) . '" data-copied-label="' . esc_attr__( 'Copied', 'ventraconnect-social-login' ) . '">' . esc_html__( 'Copy', 'ventraconnect-social-login' ) . '</button></div>';
	    } elseif ( 'wordpress' === $slug ) {
	        $home_url = home_url();
	        $parts = wp_parse_url( $home_url );
	        $domain = '';
	        if ( !empty($parts['scheme']) && !empty($parts['host']) ) {
	            $domain = $parts['scheme'] . '://' . $parts['host'];
	            if ( !empty($parts['port']) ) {
	                $domain .= ':' . $parts['port'];
	            }
	        } else {
	            $domain = $home_url;
	        }
	        echo '<h4>' . esc_html__( 'WordPress.com Getting Started Steps', 'ventraconnect-social-login' ) . '</h4>';
	        echo '<ol class="wsc-steps">';
	        echo '<li>' . esc_html__( 'To enable WordPress.com Login in VentraConnect Social Login, you need to create a WordPress.com app first.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li><a target="_blank" rel="noopener" href="https://developer.wordpress.com/apps/">https://developer.wordpress.com/apps/</a> ' . esc_html__( 'page and sign in with your WordPress.com account.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Click Create New Application.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Enter your App Name and Description.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . sprintf(
	            /* translators: 1: Link to the homepage URL. */
	            esc_html__( 'In the Website URL field, enter your homepage URL: %1$s.', 'ventraconnect-social-login' ),
	            '<a href="' . esc_url( $domain ) . '" target="_blank" rel="noopener">' . esc_html( $domain ) . '</a>'
	        ) . '</li>';
	        echo '<li>' . esc_html__( 'In the Redirect URLs field, paste the redirect URL shown at the end of these steps', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Leave the Javascript Origins field blank.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Complete the human verification test.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Under Type, make sure Web is selected.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Click Create.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'After creation, click your app’s name (either from the breadcrumb navigation or the list) to open it.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Copy your Client ID and Client Secret - you’ll need these for VentraConnect.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Go to your WordPress dashboard and open VentraConnect → Providers → WordPress.com.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Paste your Client ID and Client Secret, then click Save.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Click Verify to test your connection.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Once verified, users can log in or register on your site using their WordPress.com account.', 'ventraconnect-social-login' ) . '</li>';
	        echo '</ol>';
	        echo '<p class="description wsc-small">' . esc_html__( 'Redirect URI', 'ventraconnect-social-login' ) . ':</p>';
	        echo '<div class="wsc-row"><code id="' . esc_attr( $rid ) . '">' . esc_html( $redirect ) . '</code> <button type="button" class="button wsc-copy" data-copy="#' . esc_attr( $rid ) . '" data-label="' . esc_attr__( 'Copy', 'ventraconnect-social-login' ) . '" data-copied-label="' . esc_attr__( 'Copied', 'ventraconnect-social-login' ) . '">' . esc_html__( 'Copy', 'ventraconnect-social-login' ) . '</button></div>';
	    } elseif ( 'microsoft' === $slug ) {
	        echo '<h4>' . esc_html__( 'Microsoft Entra ID (Azure AD) Steps', 'ventraconnect-social-login' ) . '</h4>';
	        echo '<ol class="wsc-steps">';
	        echo '<li><a target="_blank" rel="noopener" href="https://portal.azure.com/#view/Microsoft_AAD_RegisteredApps/ApplicationsListBlade">portal.azure.com</a></li>';
	        echo '<li>' . esc_html__( 'Create an App registration (Accounts in any directory).', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Add a Web Redirect URI below. Grant OpenID, email, profile scopes.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Create a client secret and copy Application (client) ID and Secret.', 'ventraconnect-social-login' ) . '</li>';
	        echo '</ol>';
	        echo '<p class="description wsc-small">' . esc_html__( 'Redirect URI', 'ventraconnect-social-login' ) . ':</p>';
	        echo '<div class="wsc-row"><code id="' . esc_attr( $rid ) . '">' . esc_html( $redirect ) . '</code> <button type="button" class="button wsc-copy" data-copy="#' . esc_attr( $rid ) . '" data-label="' . esc_attr__( 'Copy', 'ventraconnect-social-login' ) . '" data-copied-label="' . esc_attr__( 'Copied', 'ventraconnect-social-login' ) . '">' . esc_html__( 'Copy', 'ventraconnect-social-login' ) . '</button></div>';
	    } elseif ( 'linkedin' === $slug ) {
	        $home_url = home_url();
	        $parts = wp_parse_url( $home_url );
	        $domain = '';
	        if ( !empty($parts['scheme']) && !empty($parts['host']) ) {
	            $domain = $parts['scheme'] . '://' . $parts['host'];
	            if ( !empty($parts['port']) ) {
	                $domain .= ':' . $parts['port'];
	            }
	        } else {
	            $domain = $home_url;
	        }
	        echo '<h4>' . esc_html__( 'LinkedIn Getting Started Steps', 'ventraconnect-social-login' ) . '</h4>';
	        echo '<ol class="wsc-steps">';
	        echo '<li>' . esc_html__( 'To enable LinkedIn Login in VentraConnect Social Login, you need to create a LinkedIn app first.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li><a target="_blank" rel="noopener" href="https://www.linkedin.com/developers/">https://www.linkedin.com/developers/</a> ' . esc_html__( 'and sign in with your LinkedIn account.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Click Create App.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Enter your App Name in the “App name” field.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'In the LinkedIn Page field, select your company page. If you don’t have one, create a new LinkedIn Page.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Add your Privacy Policy URL and upload an App Logo.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Read and agree to the API Terms of Use, then click Create App.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'You’ll now be on the Products tab. Find Sign In with LinkedIn using OpenID Connect and click Request Access.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'In the modal that appears, tick I have read and agree to these terms, then click Request access.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Go to the Auth tab.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Under OAuth 2.0 settings, paste the redirect URL shown in your VentraConnect → Providers → LinkedIn settings into the Authorized redirect URLs field.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Click Update to save the changes.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Under the Authentication Keys section on the same page, copy your Client ID and Client Secret.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'In your WordPress dashboard, open VentraConnect → Providers → LinkedIn.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Paste your Client ID and Client Secret, then click Save.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Click Verify Settings to test your connection.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Once verified, users can log in or register on your site using their LinkedIn account.', 'ventraconnect-social-login' ) . '</li>';
	        echo '</ol>';
	        echo '<p class="description wsc-small">' . esc_html__( 'Redirect URI', 'ventraconnect-social-login' ) . ':</p>';
	        echo '<div class="wsc-row"><code id="' . esc_attr( $rid ) . '">' . esc_html( $redirect ) . '</code> <button type="button" class="button wsc-copy" data-copy="#' . esc_attr( $rid ) . '" data-label="' . esc_attr__( 'Copy', 'ventraconnect-social-login' ) . '" data-copied-label="' . esc_attr__( 'Copied', 'ventraconnect-social-login' ) . '">' . esc_html__( 'Copy', 'ventraconnect-social-login' ) . '</button></div>';
	    } elseif ( 'line' === $slug ) {
	        $home_url = home_url();
	        $parts = wp_parse_url( $home_url );
	        $domain = '';
	        if ( ! empty( $parts['scheme'] ) && ! empty( $parts['host'] ) ) {
	            $domain = $parts['scheme'] . '://' . $parts['host'];
	            if ( ! empty( $parts['port'] ) ) {
	                $domain .= ':' . $parts['port'];
	            }
	        } else {
	            $domain = $home_url;
	        }
	        echo '<h4>' . esc_html__( 'LINE Getting Started Steps', 'ventraconnect-social-login' ) . '</h4>';
	        echo '<ol class="wsc-steps">';
	        echo '<li>' . esc_html__( 'To enable LINE Login in VentraConnect Social Login, you need to create a LINE app first.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li><a target="_blank" rel="noopener" href="https://developers.line.biz/console/">LINE Developers Console</a> ' . esc_html__( 'and sign in with your LINE Business account.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Click Create a new provider.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Enter your Provider Name and click Create.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Under the Channels section, click Create a LINE Login channel.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Make sure LINE Login is selected as the Channel type.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'For Provider, select the provider you just created.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Choose your Region.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Add your Channel Icon, Channel Name, and Channel Description, these appear on the consent screen when users log in.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Under App types, select Web app.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Read and agree to the LINE Developers Agreement, then click Create.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Scroll down to the OpenID Connect section and click Apply next to Email address permission.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Fill out the short form and click Submit.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Scroll up and open the LINE Login section.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'In the Callback URL field, paste the redirect URL shown at the end of these steps.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Under your app name, click the Developing button and select Publish to make your channel live.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Go to the Basic settings tab and copy your Channel ID and Channel Secret.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . sprintf(
	            /* translators: 1: Link to the site URL. */
	            esc_html__( 'If LINE prompts for your site URL, enter %1$s.', 'ventraconnect-social-login' ),
	            '<a href="' . esc_url( $domain ) . '" target="_blank" rel="noopener">' . esc_html( $domain ) . '</a>'
	        ) . '</li>';
	        echo '<li>' . esc_html__( 'In your WordPress dashboard, open VentraConnect > Providers > LINE.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Paste your Channel ID and Channel Secret, then click Save.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Click Verify Settings to test your connection.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Once verified, users can log in or register on your site using their LINE account.', 'ventraconnect-social-login' ) . '</li>';
	        echo '</ol>';
	        echo '<p class="description wsc-small">' . esc_html__( 'Redirect URI', 'ventraconnect-social-login' ) . ':</p>';
	        echo '<div class="wsc-row"><code id="' . esc_attr( $rid ) . '">' . esc_html( $redirect ) . '</code> <button type="button" class="button wsc-copy" data-copy="#' . esc_attr( $rid ) . '" data-label="' . esc_attr__( 'Copy', 'ventraconnect-social-login' ) . '" data-copied-label="' . esc_attr__( 'Copied', 'ventraconnect-social-login' ) . '">' . esc_html__( 'Copy', 'ventraconnect-social-login' ) . '</button></div>';
	    } elseif ( 'slack' === $slug ) {
	        $home_url = home_url();
	        $parts = wp_parse_url( $home_url );
	        $domain = '';
	        if ( !empty($parts['scheme']) && !empty($parts['host']) ) {
	            $domain = $parts['scheme'] . '://' . $parts['host'];
	            if ( !empty($parts['port']) ) {
	                $domain .= ':' . $parts['port'];
	            }
	        } else {
	            $domain = $home_url;
	        }
	        echo '<h4>' . esc_html__( 'Slack OpenID Connect Steps', 'ventraconnect-social-login' ) . '</h4>';
	        echo '<ol class="wsc-steps">';
	        echo '<li>To enable Slack Login in VentraConnect Social Login, you need to create a Slack app first.</li>';
	        echo '<li><a target="_blank" rel="noopener" href="https://api.slack.com/apps">Go to the Slack Developer Portal</a> and sign in with your Slack account.</li>';
	        echo '<li>Click Create New App. (If you don’t see this button, you may need to create or join a workspace first.)</li>';
	        echo '<li>Choose From scratch.</li>';
	        echo '<li>Enter your App Name, select your Workspace, and click Create App.</li>';
	        echo '<li>Under the Add features and functionality section, click Permissions.</li>';
	        echo '<li>In the Redirect URLs field, copy and paste the redirect URL shown at the end of these steps<br><strong>Domain:</strong> <a href="' . esc_url( $domain ) . '" target="_blank" rel="noopener">' . esc_html( $domain ) . '</a></li>';
	        echo '<li>Click Save URLs.</li>';
	        echo '<li>Scroll down to the Scopes section and add the following to User Token Scopes:</li>';
	        echo '</ol>';
	        echo '<ul style="margin-top:6px;margin-bottom:6px;padding-left:4em;">';
	        echo '<li><strong>openid</strong></li>';
	        echo '<li><strong>profile</strong></li>';
	        echo '<li><strong>email</strong></li>';
	        echo '</ul>';
	        echo '<ol start="10" class="wsc-steps">';
	        echo '<li>From the left sidebar, go to Settings → Basic Information.</li>';
	        echo '<li>Under Install your app, click Install to Workspace, then click Allow when prompted.</li>';
	        echo '<li>Under Manage Distribution, click Distribute App.</li>';
	        echo '<li>Scroll down to the Remove Hard-Coded Information section, tick I’ve reviewed and removed any hard-coded information, and click Activate Public Distribution.</li>';
	        echo '<li>Go back to Settings → Basic Information.</li>';
	        echo '<li>In the App Credentials section, copy your Client ID and Client Secret — you’ll need these for VentraConnect.</li>';
	        echo '<li>In your WordPress dashboard, open VentraConnect → Providers → Slack.</li>';
	        echo '<li>Paste your Client ID and Client Secret, then click Save.</li>';
	        echo '<li>Click Verify to test your connection.</li>';
	        echo '<li>Once verified, users can log in or register on your site using their Slack account.</li>';
	        echo '</ol>';
	        echo '<p class="description wsc-small">' . esc_html__( 'Redirect URI', 'ventraconnect-social-login' ) . ':</p>';
	        echo '<div class="wsc-row"><code id="' . esc_attr( $rid ) . '">' . esc_html( $redirect ) . '</code> <button type="button" class="button wsc-copy" data-copy="#' . esc_attr( $rid ) . '" data-label="' . esc_attr__( 'Copy', 'ventraconnect-social-login' ) . '" data-copied-label="' . esc_attr__( 'Copied', 'ventraconnect-social-login' ) . '">' . esc_html__( 'Copy', 'ventraconnect-social-login' ) . '</button></div>';
	    } elseif ( 'discord' === $slug ) {
	        $home_url = home_url();
	        $parts = wp_parse_url( $home_url );
	        $domain = '';
	        if ( !empty($parts['scheme']) && !empty($parts['host']) ) {
	            $domain = $parts['scheme'] . '://' . $parts['host'];
	            if ( !empty($parts['port']) ) {
	                $domain .= ':' . $parts['port'];
	            }
	        } else {
	            $domain = $home_url;
	        }
	        echo '<h4>' . esc_html__( 'Discord Getting Started Steps', 'ventraconnect-social-login' ) . '</h4>';
	        echo '<ol class="wsc-steps">';
	        echo '<li>' . esc_html__( 'To enable Discord Login in VentraConnect Social Login, you need to create a Discord app first.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li><a target="_blank" rel="noopener" href="https://discord.com/developers/applications">https://discord.com/developers/applications</a> ' . esc_html__( 'and sign in with your Discord account.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Click New Application.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Enter your App Name, then click Create.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( '(Optional) Upload an App Icon and add your Terms of Service URL and Privacy Policy URL.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'From the left sidebar, click OAuth2 under Settings.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'In the Redirects field, paste the redirect URL shown at the end of these steps.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Click Save Changes.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Copy your Client ID and Client Secret from the same page — you’ll need these for VentraConnect.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'In your WordPress dashboard, open VentraConnect → Providers → Discord.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Paste your Client ID and Client Secret, then click Save.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Click Verify Settings to test your connection.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Once verified, users can log in or register on your site using their Discord account.', 'ventraconnect-social-login' ) . '</li>';
	        echo '</ol>';
	        echo '<p class="description wsc-small">' . esc_html__( 'Redirect URI', 'ventraconnect-social-login' ) . ':</p>';
	        echo '<div class="wsc-row"><code id="' . esc_attr( $rid ) . '">' . esc_html( $redirect ) . '</code> <button type="button" class="button wsc-copy" data-copy="#' . esc_attr( $rid ) . '" data-label="' . esc_attr__( 'Copy', 'ventraconnect-social-login' ) . '" data-copied-label="' . esc_attr__( 'Copied', 'ventraconnect-social-login' ) . '">' . esc_html__( 'Copy', 'ventraconnect-social-login' ) . '</button></div>';
	    } elseif ( 'spotify' === $slug ) {
	        $home_url = home_url();
	        $parts = wp_parse_url( $home_url );
	        $domain = '';
	        if ( !empty($parts['scheme']) && !empty($parts['host']) ) {
	            $domain = $parts['scheme'] . '://' . $parts['host'];
	            if ( !empty($parts['port']) ) {
	                $domain .= ':' . $parts['port'];
	            }
	        } else {
	            $domain = $home_url;
	        }
	        echo '<h4>' . esc_html__( 'Spotify Getting Started Steps', 'ventraconnect-social-login' ) . '</h4>';
	        echo '<ol class="wsc-steps">';
	        echo '<li>Go to the <a target="_blank" rel="noopener" href="https://developer.spotify.com/dashboard">Spotify Developer Dashboard</a> and sign in with your Spotify account.</li>';
	        echo '<li>Click the purple <strong>Create App</strong> button.</li>';
	        echo '<li>Enter your App Name and App Description — these appear to users on the authorization screen.</li>';
	        echo '<li>In the Website field, enter your website’s homepage URL: <a href="' . esc_url( $domain ) . '" target="_blank" rel="noopener">' . esc_html( $domain ) . '</a></li>';
	        echo '<li>In the Redirect URI field, paste the redirect URL shown at the end of these steps.</li>';
	        echo '<li>Under <strong>Which API/SDKs are you planning to use?</strong>, select <strong>Web API</strong>.</li>';
	        echo '<li>Read and agree to the Developer Terms of Service, then click <strong>Save</strong>.</li>';
	        echo '<li>You’ll be redirected to your app overview page. Click <strong>Settings</strong>.</li>';
	        echo '<li>Copy your <strong>Client ID</strong> and click <strong>View client secret</strong> to reveal and copy your <strong>Client Secret</strong>.</li>';
	        echo '<li>Go to your WordPress dashboard and open <strong>VentraConnect → Providers → Spotify</strong>.</li>';
	        echo '<li>Paste your Client ID and Client Secret, then click <strong>Save</strong>.</li>';
	        echo '<li>Click <strong>Verify Settings</strong> to test your connection.</li>';
	        echo '<li><em>(Optional)</em> Your app starts in Development Mode, which allows up to 25 Spotify accounts for testing.<br>To make it public, go to <strong>Extension Requests → Start</strong> in the Spotify Developer Dashboard and request <strong>Extended Quota Mode</strong>.<br>Once approved, anyone with a Spotify account can log in using your app.</li>';
	        echo '<li>Once verified, users can log in or register on your site using their Spotify account.</li>';
	        echo '</ol>';
	        echo '<p class="description wsc-small">' . esc_html__( 'Redirect URI', 'ventraconnect-social-login' ) . ':</p>';
	        echo '<div class="wsc-row"><code id="' . esc_attr( $rid ) . '">' . esc_html( $redirect ) . '</code> <button type="button" class="button wsc-copy" data-copy="#' . esc_attr( $rid ) . '" data-label="' . esc_attr__( 'Copy', 'ventraconnect-social-login' ) . '" data-copied-label="' . esc_attr__( 'Copied', 'ventraconnect-social-login' ) . '">' . esc_html__( 'Copy', 'ventraconnect-social-login' ) . '</button></div>';
	    } elseif ( 'tiktok' === $slug ) {
	        $home_url = home_url();
	        $parts = wp_parse_url( $home_url );
	        $domain = '';
	        if ( !empty($parts['scheme']) && !empty($parts['host']) ) {
	            $domain = $parts['scheme'] . '://' . $parts['host'];
	            if ( !empty($parts['port']) ) {
	                $domain .= ':' . $parts['port'];
	            }
	        } else {
	            $domain = $home_url;
	        }
	        echo '<h4>' . esc_html__( 'TikTok for Developers Steps', 'ventraconnect-social-login' ) . '</h4>';
	        echo '<ol class="wsc-steps">';
	        echo '<li><a target="_blank" rel="noopener" href="https://developers.tiktok.com/portal/">Go to the TikTok Developer Portal</a> and sign in with your TikTok account.</li>';
	        echo '<li>Click Developer Portal → Manage apps on the top right.</li>';
	        echo '<li>Click the red Connect an app button.</li>';
	        echo '<li>In the popup, select An individual developer (myself), enter your App Name, and click Confirm.</li>';
	        echo '<li>Create and test your app in Sandbox Mode first. TikTok requires a short demo of the login process for app approval. Once verified, switch your app to Production Mode.</li>';
	        echo '<li>In Basic Information, upload your App Icon, confirm your App Name, choose a Category, and add a short Description.</li>';
	        echo '<li>Add your Terms of Service URL and Privacy Policy URL, then click Verify URL properties to confirm ownership.</li>';
	        echo '<li>Under Platforms, enable Web, and in the Web Redirect URL field, copy and paste the redirect URL shown at the end of these steps (This is required for TikTok to send users back after login.)<br><strong>Domain:</strong> <a href="' . esc_url( $domain ) . '" target="_blank" rel="noopener">' . esc_html( $domain ) . '</a></li>';
	        echo '<li>Click Verify URL properties again for the redirect URL, then click Save.</li>';
	        echo '<li>Click + Add products, choose Login Kit, and press Done.</li>';
	        echo '<li>Go to Login Kit → Web and make sure the same Redirect URL is listed there.</li>';
	        echo '<li>In App Review, describe how TikTok login will be used for your site (e.g., “We use TikTok Login to let users register or sign in easily”).</li>';
	        echo '<li>Click Save, then click Submit for review in the top-right corner.</li>';
	        echo '<li>After approval (can take a few days), your app will show Live status.</li>';
	        echo '<li>In your app dashboard, click the eye icon next to Client Key and Client Secret to reveal them.</li>';
	        echo '<li>In WordPress, go to VentraConnect → Providers → TikTok, paste your Client Key and Client Secret, then click Save.</li>';
	        echo '<li>Click Verify to test your connection.</li>';
	        echo '<li>Once verified, users can log in or register on your site using their TikTok account.</li>';
	        echo '</ol>';
	        echo '<p class="description wsc-small">' . esc_html__( 'Redirect URI', 'ventraconnect-social-login' ) . ':</p>';
	        echo '<div class="wsc-row"><code id="' . esc_attr( $rid ) . '">' . esc_html( $redirect ) . '</code> <button type="button" class="button wsc-copy" data-copy="#' . esc_attr( $rid ) . '" data-label="' . esc_attr__( 'Copy', 'ventraconnect-social-login' ) . '" data-copied-label="' . esc_attr__( 'Copied', 'ventraconnect-social-login' ) . '">' . esc_html__( 'Copy', 'ventraconnect-social-login' ) . '</button></div>';
	    } elseif ( 'github' === $slug ) {
	        $home_url = home_url();
	        $parts = wp_parse_url( $home_url );
	        $domain = '';
	        if ( !empty($parts['scheme']) && !empty($parts['host']) ) {
	            $domain = $parts['scheme'] . '://' . $parts['host'];
	            if ( !empty($parts['port']) ) {
	                $domain .= ':' . $parts['port'];
	            }
	        } else {
	            $domain = $home_url;
	        }
	        echo '<h4>' . esc_html__( 'GitHub Getting Started Steps', 'ventraconnect-social-login' ) . '</h4>';
	        echo '<ol class="wsc-steps">';
	        echo '<li>' . esc_html__( 'To enable GitHub Login in VentraConnect Social Login, you need to create a GitHub app first.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li><a target="_blank" rel="noopener" href="https://github.com/settings/developers">https://github.com/settings/developers</a> ' . esc_html__( 'and sign in with your GitHub account.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Make sure the OAuth Apps tab is selected.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Click Register a new application.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'In the Application name field, enter a name for your app (this will be shown to users during login).', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . sprintf(
	            /* translators: 1: Link to the homepage URL. */
	            esc_html__( 'In the Homepage URL field, enter your website’s main URL: %1$s.', 'ventraconnect-social-login' ),
	            '<a href="' . esc_url( $domain ) . '" target="_blank" rel="noopener">' . esc_html( $domain ) . '</a>'
	        ) . '</li>';
	        echo '<li>' . esc_html__( 'In the Description field, briefly describe what your app does (e.g., “Allows users to log in using their GitHub account”).', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'In the Authorization callback URL field, paste the redirect URL shown at the bottom of these steps.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Click Register application.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'On the next page, copy your Client ID and Client Secret (click Generate a new client secret if you don’t see one).', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Go to your WordPress dashboard and open VentraConnect → Providers → GitHub.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Paste your Client ID and Client Secret, then click Save.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Click Verify to test your connection.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Once verified, users can log in or register on your site using their GitHub account.', 'ventraconnect-social-login' ) . '</li>';
	        echo '</ol>';
	        echo '<p class="description wsc-small">' . esc_html__( 'Redirect URI', 'ventraconnect-social-login' ) . ':</p>';
	        echo '<div class="wsc-row"><code id="' . esc_attr( $rid ) . '">' . esc_html( $redirect ) . '</code> <button type="button" class="button wsc-copy" data-copy="#' . esc_attr( $rid ) . '" data-label="' . esc_attr__( 'Copy', 'ventraconnect-social-login' ) . '" data-copied-label="' . esc_attr__( 'Copied', 'ventraconnect-social-login' ) . '">' . esc_html__( 'Copy', 'ventraconnect-social-login' ) . '</button></div>';
	    } else {
	        echo '<ol class="wsc-steps">';
	        echo '<li>' . esc_html__( 'Create an app on the provider dashboard.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Add the Redirect URI below to allowed/callback URLs.', 'ventraconnect-social-login' ) . '</li>';
	        echo '<li>' . esc_html__( 'Copy Client ID and Secret into the Credentials section.', 'ventraconnect-social-login' ) . '</li>';
	        echo '</ol>';
	        echo '<p class="description wsc-small">' . esc_html__( 'Redirect URI', 'ventraconnect-social-login' ) . ':</p>';
	        echo '<div class="wsc-row"><code id="' . esc_attr( $rid ) . '">' . esc_html( $redirect ) . '</code> <button type="button" class="button wsc-copy" data-copy="#' . esc_attr( $rid ) . '" data-label="' . esc_attr__( 'Copy', 'ventraconnect-social-login' ) . '" data-copied-label="' . esc_attr__( 'Copied', 'ventraconnect-social-login' ) . '">' . esc_html__( 'Copy', 'ventraconnect-social-login' ) . '</button></div>';
	    }
	    echo '</div>'; // .wsc-help
	    echo '</div>'; // card

	    // Credentials card (no Save button here; pane adds one at the bottom)
	    echo '<div class="wsc-card" style="margin-top:12px;">';
	    echo '<h3>' . esc_html__( 'Credentials', 'ventraconnect-social-login' ) . '</h3>';
	    echo '<table class="form-table" role="presentation">';
	    // Active toggle first
	    $is_checked = in_array( $slug, $enabled_providers, true );
	    echo '<tr><th scope="row">' . esc_html__( 'Active', 'ventraconnect-social-login' ) . '</th><td><label class="wsc-switch"><input type="checkbox" class="wsc-switch-input" name="ventraconnect_sl_settings[providers][]" value="' . esc_attr( $slug ) . '" ' . checked( $is_checked, true, false ) . '><span class="wsc-switch-ui" aria-hidden="true"></span><span class="screen-reader-text">' . esc_html__( 'Enable provider', 'ventraconnect-social-login' ) . '</span></label></td></tr>';
	    $id_label  = ( 'facebook' === $slug ) ? __( 'App ID', 'ventraconnect-social-login' ) : __( 'Client ID', 'ventraconnect-social-login' );
	    $sec_label = ( 'facebook' === $slug ) ? __( 'App Secret', 'ventraconnect-social-login' ) : __( 'Client Secret', 'ventraconnect-social-login' );
	    $cid = $creds[ $slug ]['client_id'] ?? '';
	    $cs  = $creds[ $slug ]['client_secret'] ?? '';
	    echo '<tr><th scope="row">' . esc_html( $label . ' ' . $id_label ) . '</th><td><input type="text" class="regular-text" name="ventraconnect_sl_settings[provider_creds][' . esc_attr( $slug ) . '][client_id]" value="' . esc_attr( $cid ) . '"></td></tr>';
	    $secret_help = '';
	    $secret_placeholder = '';
	    if ( 'microsoft' === $slug ) {
	        $secret_placeholder = esc_attr__( 'Paste the Client Secret value (not the Secret ID)', 'ventraconnect-social-login' );
	        $secret_help = esc_html__( 'In Azure → Certificates & secrets copy the Client Secret value shown when you create it. The shorter Secret ID will not authenticate.', 'ventraconnect-social-login' );
	    }
		echo '<tr><th scope="row">' . esc_html( $label . ' ' . $sec_label ) . '</th><td><input type="text" class="regular-text" name="ventraconnect_sl_settings[provider_creds][' . esc_attr( $slug ) . '][client_secret]" value="' . esc_attr( $cs ) . '"' . ( $secret_placeholder ? ' placeholder="' . esc_attr( $secret_placeholder ) . '"' : '' ) . '>';
		if ( $secret_help ) {
			echo '<p class="description wsc-small">' . wp_kses_post( $secret_help ) . '</p>';
	    }
	    echo '</td></tr>';
	    echo '</table>';
		// Button Style section (per provider)
	    // Profile Sync section
	    include VENTRACONNECT_SL_PLUGIN_DIR . 'includes/admin/views/providers/partials/section-profile-sync.php';
	    echo '<p style="margin-top:8px;">';
	    echo '<button type="submit" class="button button-primary wsc-save-provider" data-provider="' . esc_attr( $slug ) . '">' . esc_html__( 'Save', 'ventraconnect-social-login' ) . '</button>';
	    echo '</p>';
	    echo '</div>';

	    // Verification card
	    echo '<div class="wsc-card" style="margin-top:12px;">';
	    echo '<h3>' . esc_html__( 'Verification', 'ventraconnect-social-login' ) . '</h3>';
	    echo '<p class="wsc-muted">' . esc_html__( 'Open the provider login to verify your credentials or run quick diagnostics.', 'ventraconnect-social-login' ) . '</p>';
	    echo '<p>';
	    if ( $test_url ) {
	        echo '<a class="button button-primary" href="' . esc_url( $test_url ) . '" target="_blank" rel="noopener">' . esc_html__( 'Verify Settings', 'ventraconnect-social-login' ) . '</a> ';
	    } else {
	        echo '<button type="button" class="button" disabled>' . esc_html__( 'Verify Settings', 'ventraconnect-social-login' ) . '</button> ';
	        echo '<span class="description wsc-small">' . esc_html__( 'Enter Client ID and Secret above to enable testing.', 'ventraconnect-social-login' ) . '</span> ';
	    }
	    echo '<button type="button" class="button wsc-run-diag" data-provider="' . esc_attr( $slug ) . '" data-nonce="' . esc_attr( $diag_nonce ) . '" data-url="' . esc_attr( $diag_url_attr ) . '">' . esc_html__( 'Run Diagnostics', 'ventraconnect-social-login' ) . '</button>';
	    echo '</p>';
	    echo '<div class="wsc-diag-results" aria-live="polite" style="display:none; margin-top:10px;"><pre class="wsc-diag-pre" style="background:#fff;border:1px solid #ccd0d4;padding:12px;line-height:1.5;white-space:pre-wrap;"></pre></div>';
	    echo '<p class="description wsc-small">' . esc_html__( 'Tip: Your site should use HTTPS for best compatibility with OAuth providers.', 'ventraconnect-social-login' ) . '</p>';
	    echo '</div>';
	}
	/**
	 * Render Provider advanced sections (after Credentials): Verification/Test/Diagnostics etc.
	 * Expects all URLs/flags prebuilt in $computed by the caller.
	 *
	 * @param string   $slug
	 * @param array    $provider  Meta and labels (kept for parity/extension)
	 * @param array    $creds
	 * @param array    $themes
	 * @param array    $overrides
	 * @param array    $texts
	 * @param array    $computed  ['test_url'=>string,'diag_url'=>string]
	 * @param callable $isPro
	 */
	public function renderProviderConfigAdvanced( string $slug, array $provider, array $creds, array $themes, array $overrides, array $texts, array $computed, callable $isPro ): void {
		$test_url = isset( $computed['test_url'] ) ? (string) $computed['test_url'] : '';
		$diag_url = isset( $computed['diag_url'] ) ? (string) $computed['diag_url'] : '';
		?>
		<div class="wsc-card" style="margin-top:12px;">
			<h3><?php echo esc_html__( 'Verification', 'ventraconnect-social-login' ); ?></h3>
			<p class="wsc-muted"><?php echo esc_html__( 'Open the provider login to verify your credentials or run quick diagnostics.', 'ventraconnect-social-login' ); ?></p>
			<p>
				<?php if ( ! empty( $test_url ) ) : ?>
					<a class="button button-primary" href="<?php echo esc_url( $test_url ); ?>" target="_blank" rel="noopener"><?php echo esc_html__( 'Verify Settings', 'ventraconnect-social-login' ); ?></a>
				<?php else : ?>
					<button type="button" class="button" disabled><?php echo esc_html__( 'Verify Settings', 'ventraconnect-social-login' ); ?></button>
					<span class="description wsc-small"><?php echo esc_html__( 'Enter Client ID and Secret above to enable testing.', 'ventraconnect-social-login' ); ?></span>
				<?php endif; ?>
				<button type="button" class="button wsc-run-diag" data-url="<?php echo esc_attr( $diag_url ); ?>"><?php echo esc_html__( 'Run Diagnostics', 'ventraconnect-social-login' ); ?></button>
			</p>
			<div class="wsc-diag-results" style="display:none;margin-top:10px;"><pre class="wsc-diag-pre" style="background:#fff;border:1px solid #ccd0d4;padding:12px;line-height:1.5;white-space:pre-wrap;"></pre></div>
			<p class="description wsc-small"><?php echo esc_html__( 'Tip: Your site should use HTTPS for best compatibility with OAuth providers.', 'ventraconnect-social-login' ); ?></p>
		</div>
		<?php
	}
}

