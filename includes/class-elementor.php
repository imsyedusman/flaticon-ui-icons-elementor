<?php
namespace FlaticonUI;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Elementor icon picker tabs for Flaticon UIcons.
 *
 * Key points:
 * - We split into two tabs (RR & SR).
 * - We send FULL names via REST: ["fi-rr-home", ...] / ["fi-sr-bell", ...].
 * - We set prefix to "fi " so the preview element becomes "fi fi-rr-home" (or "fi fi-sr-bell").
 * - We provide a CSS URL per tab via 'url' so Elementor loads the UIcons CSS
 *   INSIDE the icon picker modal (this is critical for previews).
 */
final class Elementor {

	public static function register() : void {
		add_filter( 'elementor/icons_manager/additional_tabs', [ __CLASS__, 'additional_tabs' ] );
	}

	public static function additional_tabs( array $tabs ) : array {
		$settings = get_option( Plugin::OPTION_SETTINGS );

		$label_rr = 'Flaticon UI – Regular Rounded';
		$label_sr = 'Flaticon UI – Solid Rounded';
		if ( ! empty( $settings['elementor_tab'] ) ) {
			$label_rr = $settings['elementor_tab'] . ' – Regular Rounded';
			$label_sr = $settings['elementor_tab'] . ' – Solid Rounded';
		}

		// Regular Rounded (fi-rr-*)
		$tabs['flaticon-ui-rr'] = [
			'name'          => 'flaticon-ui-rr',
			'label'         => $label_rr,
			'labelIcon'     => 'eicon-favorite',
			'prefix'        => 'fi ', // Elementor will output: class="fi fi-rr-home"
			'displayPrefix' => 'fi',
			'ver'           => \FLATICON_UI_VER,
			'fetchJson'     => add_query_arg(
				[ 'subset' => 'rr', 'mode' => 'full' ],
				rest_url( Rest::REST_NS . '/icons' )
			),
			// CRITICAL: load Flaticon CSS IN the picker context
			'url'           => Plugin::$CDN_RR,
			'native'        => false,
		];

		// Solid Rounded (fi-sr-*)
		$tabs['flaticon-ui-sr'] = [
			'name'          => 'flaticon-ui-sr',
			'label'         => $label_sr,
			'labelIcon'     => 'eicon-favorite',
			'prefix'        => 'fi ',
			'displayPrefix' => 'fi',
			'ver'           => \FLATICON_UI_VER,
			'fetchJson'     => add_query_arg(
				[ 'subset' => 'sr', 'mode' => 'full' ],
				rest_url( Rest::REST_NS . '/icons' )
			),
			'url'           => Plugin::$CDN_SR,
			'native'        => false,
		];

		return $tabs;
	}
}
