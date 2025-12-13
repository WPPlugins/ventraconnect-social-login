<?php
namespace VentraConnect\SocialLogin\Admin\IntegrationsPreview;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Orchestrates integrations preview tab rendering.
 */
class Tab {
	/**
	 * Render a preview tab for the given category when full integrations are not available.
	 *
	 * @param string                   $category
	 * @param array<string,mixed>      $settings  Should include optional 'ventraconnect_sl_integrations'
	 * @param array<string,mixed>      $creds
	 * @param string                   $globalTheme
	 */
	public function render( string $category, array $settings, array $creds, string $globalTheme ): void {
		$context = Context::build( $category, $settings, $creds, $globalTheme );
		if ( empty( $context ) ) {
			$this->render_upsell_card( $category );
			return;
		}
		$hook = 'ventraconnect_sl_render_integrations_preview_' . $category;
	if ( has_action( $hook ) ) {
			/** Optional extension hook to render full integrations UI. */
			do_action( $hook, $context );
			return;
		}
		Renderer::renderMarkup( $context );
	}

	/**
	 * Render fallback card using blueprints data.
	 */
	private function render_upsell_card( string $category ): void {
		$blueprints = Blueprints::definitions();
		if ( empty( $blueprints[ $category ]['upsell'] ) ) {
			return;
		}
		// No content rendered when no blueprint is present.
	}
}
