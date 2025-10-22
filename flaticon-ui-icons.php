<?php
/**
 * Plugin Name:       Flaticon UI Icons – Elementor & WordPress Integration
 * Description:       Flaticon UIcons via CDN (Regular Rounded + Solid Rounded). Elementor icon picker with cached manifest (AJAX regen), optional weekly cron, shortcode, PHP helper.
 * Version:           1.3.0
 * Author:            Syed Usman
 * Author URI:        https://github.com/imsyedusman
 * License:           GPLv2 or later
 * Text Domain:       flaticon-ui
 * Requires at least: 5.7
 * Requires PHP:      7.4
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

define( 'FLATICON_UI_VER', '1.3.0' );
define( 'FLATICON_UI_FILE', __FILE__ );
define( 'FLATICON_UI_DIR', plugin_dir_path( __FILE__ ) );
define( 'FLATICON_UI_URL', plugin_dir_url( __FILE__ ) );

// Load includes.
require_once FLATICON_UI_DIR . 'includes/class-manifest.php';
require_once FLATICON_UI_DIR . 'includes/class-rest.php';
require_once FLATICON_UI_DIR . 'includes/class-elementor.php';
require_once FLATICON_UI_DIR . 'includes/class-admin.php';
require_once FLATICON_UI_DIR . 'includes/helpers.php';
require_once FLATICON_UI_DIR . 'includes/class-plugin.php';

// Bootstrap.
FlaticonUI\Plugin::instance();
