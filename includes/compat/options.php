<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'ventraconnect_sl_provider_option_name' ) ) {
	/**
	 * Build a provider-specific option name.
	 *
	 * @param string $slug   Provider slug.
	 * @param string $suffix Option suffix (e.g. theme, theme_override, text).
	 * @return string
	 */
	function ventraconnect_sl_provider_option_name( string $slug, string $suffix ): string {
		$slug      = sanitize_key( $slug );
		return 'ventraconnect_sl_provider_' . $slug . '_' . $suffix;
	}
}
