<?php
namespace FlaticonUI;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Shortcode + PHP helper
 */

// [flaticon name="fi-rr-home" class="me-2" title="Home"]
add_shortcode( 'flaticon', __NAMESPACE__ . '\\shortcode_flaticon' );

function shortcode_flaticon( $atts = [] ) : string {
	$atts = shortcode_atts(
		[ 'name' => '', 'class' => '', 'title' => '', 'aria_hidden' => 'true' ],
		$atts,
		'flaticon'
	);
	return render_icon(
		$atts['name'],
		[
			'class'       => $atts['class'],
			'title'       => $atts['title'],
			'aria_hidden' => filter_var( $atts['aria_hidden'], FILTER_VALIDATE_BOOLEAN ),
		]
	);
}

/** PHP helper: echo \FlaticonUI\flaticon('fi-rr-home'); */
if ( ! function_exists( __NAMESPACE__ . '\\flaticon' ) ) {
	function flaticon( string $name = '', array $args = [] ) : string {
		return render_icon( $name, $args );
	}
}

/** Core renderer (class-based). Pass full slug e.g. fi-rr-home. */
function render_icon( string $name, array $args = [] ) : string {
	$name = trim( sanitize_text_field( $name ) );
	if ( '' === $name ) return '';

	$s = get_option( Plugin::OPTION_SETTINGS );
	$pref = isset( $s['prefix'] ) ? $s['prefix'] : 'fi';

	$extra = isset( $args['class'] ) ? trim( sanitize_text_field( $args['class'] ) ) : '';
	$title = isset( $args['title'] ) ? sanitize_text_field( $args['title'] ) : '';
	$aria_hidden = isset( $args['aria_hidden'] ) ? (bool) $args['aria_hidden'] : true;

	$classes = trim( $pref . ' ' . $name . ( $extra ? ' ' . $extra : '' ) );
	$title_attr = $title ? ' title="' . esc_attr( $title ) . '"' : '';
	$aria_attr  = $aria_hidden ? ' aria-hidden="true"' : ' role="img" aria-label="' . esc_attr( $title ?: $name ) . '"';

	return '<i class="' . esc_attr( $classes ) . '"' . $title_attr . $aria_attr . '></i>';
}
