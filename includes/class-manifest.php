<?php
namespace FlaticonUI;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Manifest generator: fetch CDN CSS for RR/SR, extract icon slugs, store in DB.
 */
final class Manifest {

	/**
	 * Generate and store manifest; returns true on success.
	 */
	public static function generate_and_store() : bool {
		$rr_css = self::fetch_css( Plugin::$CDN_RR );
		$sr_css = self::fetch_css( Plugin::$CDN_SR );

		$rr = self::extract_icons( $rr_css, 'fi-rr-' );
		$sr = self::extract_icons( $sr_css, 'fi-sr-' );

		if ( ! is_array( $rr ) || ! is_array( $sr ) ) return false;

		update_option( Plugin::OPTION_MANIFEST, [
			'regular-rounded' => $rr,
			'solid-rounded'   => $sr,
		] );

		$s = get_option( Plugin::OPTION_SETTINGS, [] );
		$s['last_regen_ts'] = time();
		update_option( Plugin::OPTION_SETTINGS, $s );
		return true;
	}

	public static function fetch_css( string $url ) : string {
		$resp = wp_remote_get( $url, [ 'timeout' => 20 ] );
		if ( is_wp_error( $resp ) ) return '';
		if ( 200 !== (int) wp_remote_retrieve_response_code( $resp ) ) return '';
		$body = (string) wp_remote_retrieve_body( $resp );
		return $body ?: '';
	}

	public static function extract_icons( string $css, string $prefix ) : array {
		if ( '' === $css ) return [];
		$out = [];
		$pattern = '/\.(' . preg_quote( $prefix, '/' ) . '[a-z0-9\-]+)\s*:(?:before|after)\s*\{/i';
		if ( preg_match_all( $pattern, $css, $m ) ) {
			foreach ( $m[1] as $cls ) {
				$out[ $cls ] = true;
			}
		}
		$list = array_keys( $out );
		natcasesort( $list );
		return array_values( $list );
	}
}
