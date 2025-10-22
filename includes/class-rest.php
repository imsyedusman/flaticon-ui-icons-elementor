<?php
namespace FlaticonUI;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * REST: /wp-json/flaticon-ui/v1/icons
 *
 * Query params:
 *   subset=rr|sr   -> choose Regular Rounded or Solid Rounded
 *   mode=full      -> returns ["fi-rr-home", "fi-sr-bell", ...] (RECOMMENDED for previews)
 *   mode=bare      -> returns ["home","bell", ...]              (labels only; not for previews)
 *   mode=class     -> returns ["fi fi-rr-home", ...]            (not used now)
 *
 * Elementor concatenates: prefix + name
 * With prefix "fi " and mode=full, the final class is "fi fi-rr-home" which renders correctly.
 */
final class Rest {
	const REST_NS = 'flaticon-ui/v1';

	public static function register() : void {
		add_action( 'rest_api_init', function () {
			register_rest_route(
				self::REST_NS,
				'/icons',
				[
					'methods'             => 'GET',
					'callback'            => [ __CLASS__, 'icons' ],
					'permission_callback' => '__return_true',
				]
			);
		} );
	}

	public static function icons( \WP_REST_Request $req ) : \WP_REST_Response {
		$s      = get_option( Plugin::OPTION_SETTINGS );
		$m      = get_option( Plugin::OPTION_MANIFEST );
		$subset = strtolower( (string) $req->get_param( 'subset' ) ); // 'rr' | 'sr' | ''
		$mode   = strtolower( (string) $req->get_param( 'mode' ) );   // 'full' | 'bare' | 'class'

		// Ensure manifest exists.
		if ( empty( $m['regular-rounded'] ) && empty( $m['solid-rounded'] ) ) {
			Manifest::generate_and_store();
			$m = get_option( Plugin::OPTION_MANIFEST );
		}

		$icons = [];

		$include_rr = ! empty( $s['load_rr'] );
		$include_sr = ! empty( $s['load_sr'] );
		if ( 'rr' === $subset ) $include_sr = false;
		if ( 'sr' === $subset ) $include_rr = false;

		$push = function( array $slugs, string $style ) use ( &$icons, $mode ) {
			foreach ( $slugs as $slug ) {
				$slug = sanitize_text_field( $slug ); // "fi-rr-home" or "fi-sr-bell"
				if ( 'bare' === $mode ) {
					$icons[] = preg_replace( '/^fi\-(rr|sr)\-/', '', $slug );
				} elseif ( 'class' === $mode ) {
					$icons[] = 'fi ' . $slug; // "fi fi-rr-home"
				} else {
					$icons[] = $slug; // "fi-rr-home"
				}
			}
		};

		if ( $include_rr && ! empty( $m['regular-rounded'] ) ) $push( $m['regular-rounded'], 'rr' );
		if ( $include_sr && ! empty( $m['solid-rounded'] ) )   $push( $m['solid-rounded'],   'sr' );

		// Normalize.
		$icons = array_values( array_unique( $icons ) );
		natcasesort( $icons );
		$icons = array_values( $icons );

		// Fallback demo.
		if ( empty( $icons ) ) {
			if ( 'bare' === $mode ) {
				$icons = [ 'home', 'user', 'bell' ];
			} elseif ( 'class' === $mode ) {
				$icons = [ 'fi fi-rr-home', 'fi fi-rr-user', 'fi fi-sr-bell' ];
			} else {
				$icons = [ 'fi-rr-home', 'fi-rr-user', 'fi-sr-bell' ];
			}
		}

		return new \WP_REST_Response( [ 'icons' => $icons ], 200 );
	}
}
