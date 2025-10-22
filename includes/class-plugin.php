<?php
namespace FlaticonUI;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Main orchestrator: activation, deactivation, hooks, enqueue, cron.
 */
final class Plugin {
	private static $instance = null;

	// Options & cron
	const OPTION_SETTINGS = 'flaticon_ui_rrsr_settings';
	const OPTION_MANIFEST = 'flaticon_ui_rrsr_manifest';
	const CRON_HOOK       = 'flaticon_ui_weekly_refresh';

	// Use your versioned CDN (3.0.0) for Regular Rounded + Solid Rounded
	public static $CDN_RR = 'https://cdn-uicons.flaticon.com/3.0.0/uicons-regular-rounded/css/uicons-regular-rounded.css';
	public static $CDN_SR = 'https://cdn-uicons.flaticon.com/3.0.0/uicons-solid-rounded/css/uicons-solid-rounded.css';

	private function __construct() {
		// Lifecycle
		register_activation_hook( \FLATICON_UI_FILE, [ $this, 'activate' ] );
		register_deactivation_hook( \FLATICON_UI_FILE, [ $this, 'deactivate' ] );

		// Register style handles early
		add_action( 'init', [ $this, 'register_styles' ] );

		// Admin / settings
		Admin::register();

		// Elementor tab + REST
		Elementor::register();
		Rest::register();

		// Enqueue globally (front + wp-admin)
		add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_assets' ] );
		add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_assets' ] );

		// Ensure Elementor editor + preview iframes also get the CSS
		add_action( 'elementor/editor/after_enqueue_styles', [ $this, 'enqueue_assets' ] );
		add_action( 'elementor/preview/enqueue_styles',      [ $this, 'enqueue_assets' ] );

		// Widgets / Menus can run shortcodes
		add_filter( 'widget_text', 'do_shortcode' );
		add_filter( 'walker_nav_menu_start_el', [ $this, 'menus_do_shortcode' ], 10, 4 );

		// Weekly cron handler
		add_action( self::CRON_HOOK, [ $this, 'cron_refresh' ] );

		// Classic Editor quicktag
		add_action( 'admin_print_footer_scripts', [ $this, 'classic_editor_quicktag' ] );
	}

	public static function instance() : self {
		if ( null === self::$instance ) self::$instance = new self();
		return self::$instance;
	}

	public function activate() : void {
		$defaults = [
			'load_rr'        => 1,
			'load_sr'        => 1,
			'elementor_tab'  => 'Flaticon UI',
			'prefix'         => 'fi',
			'attribution_on' => true,
			'last_regen_ts'  => 0,
			'cron_enabled'   => 0,
			'block_enabled'  => 1,
		];
		if ( ! get_option( self::OPTION_SETTINGS ) ) {
			update_option( self::OPTION_SETTINGS, $defaults );
		}
		if ( ! get_option( self::OPTION_MANIFEST ) ) {
			update_option( self::OPTION_MANIFEST, [ 'regular-rounded' => [], 'solid-rounded' => [] ] );
		}
	}

	public function deactivate() : void {
		$ts = wp_next_scheduled( self::CRON_HOOK );
		if ( $ts ) wp_unschedule_event( $ts, self::CRON_HOOK );
	}

	/** Register style handles so we can enqueue them in any context (front/admin/editor). */
	public function register_styles() : void {
		if ( ! wp_style_is( 'flaticon-ui-rr', 'registered' ) ) {
			wp_register_style( 'flaticon-ui-rr', self::$CDN_RR, [], \FLATICON_UI_VER );
		}
		if ( ! wp_style_is( 'flaticon-ui-sr', 'registered' ) ) {
			wp_register_style( 'flaticon-ui-sr', self::$CDN_SR, [], \FLATICON_UI_VER );
		}
	}

	/** Enqueue according to settings. Called on front, admin, and Elementor editor/preview hooks. */
	public function enqueue_assets() : void {
		$s = get_option( self::OPTION_SETTINGS );
		if ( ! empty( $s['load_rr'] ) ) {
			wp_enqueue_style( 'flaticon-ui-rr' );
		}
		if ( ! empty( $s['load_sr'] ) ) {
			wp_enqueue_style( 'flaticon-ui-sr' );
		}
	}

	public function cron_refresh() : void {
		$s = get_option( self::OPTION_SETTINGS );
		if ( empty( $s['cron_enabled'] ) ) return;
		Manifest::generate_and_store();
	}

	public function menus_do_shortcode( $item_output, $item, $depth, $args ) {
		return do_shortcode( $item_output );
	}

	public function classic_editor_quicktag() : void {
		if ( ! wp_script_is( 'quicktags' ) ) return; ?>
		<script>
		if (window.QTags) {
			QTags.addButton('flaticon_ui_btn', 'Flaticon', function(){
				let icon = prompt('Flaticon icon class (e.g., fi-rr-home or fi-sr-bell):', 'fi-rr-home');
				if (!icon) return;
				QTags.insertContent('[flaticon name="' + icon + '"]');
			});
		}
		</script>
		<?php
	}
}
