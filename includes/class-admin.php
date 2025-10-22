<?php
namespace FlaticonUI;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Settings page, AJAX regenerate with spinner, weekly cron toggle.
 */
final class Admin {

	public static function register() : void {
		add_action( 'admin_init', [ __CLASS__, 'register_settings' ] );
		add_action( 'admin_menu', [ __CLASS__, 'menu' ] );

		// AJAX: regenerate with spinner
		add_action( 'wp_ajax_flaticon_ui_regen', [ __CLASS__, 'ajax_regen' ] );

		// Prime on first visit to settings if empty
		add_action( 'load-settings_page_flaticon_ui_rrsr', [ __CLASS__, 'maybe_prime' ] );

		// Add weekly cron schedule if missing
		add_filter( 'cron_schedules', [ __CLASS__, 'weekly_schedule' ] );
	}

	public static function register_settings() : void {
		register_setting(
			'flaticon_ui_rrsr_group',
			Plugin::OPTION_SETTINGS,
			[ 'type' => 'array', 'sanitize_callback' => [ __CLASS__, 'sanitize' ] ]
		);

		add_settings_section(
			'flaticon_ui_rrsr_main',
			__( 'Flaticon UI (RR + SR)', 'flaticon-ui' ),
			function () {
				echo '<p>' . esc_html__( 'Loads two UIcons subsets from the official CDN and caches a manifest for a fast Elementor icon picker.', 'flaticon-ui' ) . '</p>';
			},
			'flaticon_ui_rrsr'
		);

		add_settings_field( 'load_rr', __( 'Load Regular Rounded (fi-rr-*)', 'flaticon-ui' ), [ __CLASS__, 'field_rr' ], 'flaticon_ui_rrsr', 'flaticon_ui_rrsr_main' );
		add_settings_field( 'load_sr', __( 'Load Solid Rounded (fi-sr-*)', 'flaticon-ui' ), [ __CLASS__, 'field_sr' ], 'flaticon_ui_rrsr', 'flaticon_ui_rrsr_main' );
		add_settings_field( 'elementor_tab', __( 'Elementor Tab Label', 'flaticon-ui' ), [ __CLASS__, 'field_tab' ], 'flaticon_ui_rrsr', 'flaticon_ui_rrsr_main' );
		add_settings_field( 'prefix', __( 'Class Prefix (display only)', 'flaticon-ui' ), [ __CLASS__, 'field_prefix' ], 'flaticon_ui_rrsr', 'flaticon_ui_rrsr_main' );
		add_settings_field( 'attribution_on', __( 'Show License Attribution Reminder', 'flaticon-ui' ), [ __CLASS__, 'field_attr' ], 'flaticon_ui_rrsr', 'flaticon_ui_rrsr_main' );
		add_settings_field( 'cron_enabled', __( 'Weekly Auto-Refresh (cron)', 'flaticon-ui' ), [ __CLASS__, 'field_cron' ], 'flaticon_ui_rrsr', 'flaticon_ui_rrsr_main' );
	}

	public static function sanitize( $in ) {
		$old = get_option( Plugin::OPTION_SETTINGS, [] );
		$san = [];
		$san['load_rr']        = ! empty( $in['load_rr'] ) ? 1 : 0;
		$san['load_sr']        = ! empty( $in['load_sr'] ) ? 1 : 0;
		$san['elementor_tab']  = isset( $in['elementor_tab'] ) ? sanitize_text_field( $in['elementor_tab'] ) : 'Flaticon UI';
		$san['prefix']         = isset( $in['prefix'] ) ? sanitize_text_field( $in['prefix'] ) : 'fi';
		$san['attribution_on'] = ! empty( $in['attribution_on'] );
		$san['last_regen_ts']  = isset( $old['last_regen_ts'] ) ? (int) $old['last_regen_ts'] : 0;
		$san['cron_enabled']   = ! empty( $in['cron_enabled'] ) ? 1 : 0;

		// Manage cron
		if ( $san['cron_enabled'] ) {
			if ( ! wp_next_scheduled( Plugin::CRON_HOOK ) ) {
				wp_schedule_event( time() + HOUR_IN_SECONDS, 'weekly', Plugin::CRON_HOOK );
			}
		} else {
			$timestamp = wp_next_scheduled( Plugin::CRON_HOOK );
			if ( $timestamp ) wp_unschedule_event( $timestamp, Plugin::CRON_HOOK );
		}
		return $san;
	}

	public static function menu() : void {
		add_options_page(
			__( 'Flaticon UI Icons', 'flaticon-ui' ),
			__( 'Flaticon UI Icons', 'flaticon-ui' ),
			'manage_options',
			'flaticon_ui_rrsr',
			[ __CLASS__, 'render' ]
		);
	}

	public static function render() : void {
		$s = get_option( Plugin::OPTION_SETTINGS );

		// Human-readable, 12-hour time: 22 Oct 2025, 10:03 AM
		if ( ! empty( $s['last_regen_ts'] ) ) {
			$last = date_i18n( 'j M Y, g:i A', $s['last_regen_ts'] );
		} else {
			$last = __( 'never', 'flaticon-ui' );
		}

		$nonce = wp_create_nonce( 'flaticon_ui_regen' );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Flaticon UI Icons (RR + SR)', 'flaticon-ui' ); ?></h1>

			<?php if ( ! empty( $s['attribution_on'] ) ) : ?>
			<div class="notice notice-info">
				<p><?php echo wp_kses_post( 'Using Flaticon UIcons via CDN. Ensure attribution per <a href="https://www.flaticon.com/license" target="_blank" rel="noopener">Flaticon License</a>, unless covered by Pro.' ); ?></p>
			</div>
			<?php endif; ?>

			<form method="post" action="options.php">
				<?php
				settings_fields( 'flaticon_ui_rrsr_group' );
				do_settings_sections( 'flaticon_ui_rrsr' );
				submit_button();
				?>
			</form>

			<hr>
			<h2><?php esc_html_e( 'Icon Manifest (Elementor)', 'flaticon-ui' ); ?></h2>
			<p><?php esc_html_e( 'This cached list powers the Elementor icon picker (fast search & filtering).', 'flaticon-ui' ); ?></p>
			<p><strong><?php esc_html_e( 'Last generated:', 'flaticon-ui' ); ?></strong> <span id="flaticon-ui-last"><?php echo esc_html( $last ); ?></span></p>
			<p><strong><?php esc_html_e( 'REST endpoint:', 'flaticon-ui' ); ?></strong> <code><?php echo esc_html( home_url( '/wp-json/flaticon-ui/v1/icons' ) ); ?></code></p>

			<p>
				<button id="flaticon-ui-regen" class="button button-primary"><?php esc_html_e( 'Regenerate Icon Manifest Now', 'flaticon-ui' ); ?></button>
				<span id="flaticon-ui-spinner" class="spinner" style="float:none;margin-top:0;display:inline-block;"></span>
			</p>
			<div id="flaticon-ui-msg" style="margin-top:8px;"></div>
		</div>
		<script>
		(function(){
			const btn  = document.getElementById('flaticon-ui-regen');
			const spin = document.getElementById('flaticon-ui-spinner');
			const msg  = document.getElementById('flaticon-ui-msg');
			const last = document.getElementById('flaticon-ui-last');
			if(!btn) return;

			btn.addEventListener('click', function(e){
				e.preventDefault();
				msg.textContent = '';
				spin.classList.add('is-active');
				btn.disabled = true;

				const data = new window.FormData();
				data.append('action','flaticon_ui_regen');
				data.append('_ajax_nonce','<?php echo esc_js( $nonce ); ?>');

				fetch(ajaxurl, { method:'POST', body:data, credentials:'same-origin' })
				.then(r => r.json())
				.then(json => {
					spin.classList.remove('is-active');
					btn.disabled = false;
					if(json && json.success){
						msg.innerHTML = '<div class="notice notice-success inline"><p>'+(json.data && json.data.message ? json.data.message : 'Regenerated.')+'</p></div>';
						if(json.data && json.data.last){
							last.textContent = json.data.last; // already human-readable
						}
					} else {
						let err = (json && json.data && json.data.message) ? json.data.message : 'Something went wrong.';
						msg.innerHTML = '<div class="notice notice-error inline"><p>'+err+'</p></div>';
					}
				})
				.catch(() => {
					spin.classList.remove('is-active');
					btn.disabled = false;
					msg.innerHTML = '<div class="notice notice-error inline"><p>Network error.</p></div>';
				});
			});
		})();
		</script>
		<?php
	}

	/* Fields */
	public static function field_rr() : void {
		$s = get_option( Plugin::OPTION_SETTINGS );
		?>
		<label><input type="checkbox" name="<?php echo esc_attr( Plugin::OPTION_SETTINGS ); ?>[load_rr]" value="1" <?php checked( ! empty( $s['load_rr'] ) ); ?>>
		<?php echo esc_html( 'Regular Rounded (fi-rr-*)' ); ?><br><small><?php echo esc_html( Plugin::$CDN_RR ); ?></small></label>
		<?php
	}
	public static function field_sr() : void {
		$s = get_option( Plugin::OPTION_SETTINGS );
		?>
		<label><input type="checkbox" name="<?php echo esc_attr( Plugin::OPTION_SETTINGS ); ?>[load_sr]" value="1" <?php checked( ! empty( $s['load_sr'] ) ); ?>>
		<?php echo esc_html( 'Solid Rounded (fi-sr-*)' ); ?><br><small><?php echo esc_html( Plugin::$CDN_SR ); ?></small></label>
		<?php
	}
	public static function field_tab() : void {
		$s = get_option( Plugin::OPTION_SETTINGS );
		printf(
			'<input type="text" class="regular-text" name="%1$s[elementor_tab]" value="%2$s" />',
			esc_attr( Plugin::OPTION_SETTINGS ),
			isset( $s['elementor_tab'] ) ? esc_attr( $s['elementor_tab'] ) : 'Flaticon UI'
		);
	}
	public static function field_prefix() : void {
		$s = get_option( Plugin::OPTION_SETTINGS );
		printf(
			'<input type="text" class="regular-text" name="%1$s[prefix]" value="%2$s" />',
			esc_attr( Plugin::OPTION_SETTINGS ),
			isset( $s['prefix'] ) ? esc_attr( $s['prefix'] ) : 'fi'
		);
		echo '<p class="description">'. esc_html__( 'Display-only; icons render by full class slug, e.g., fi-rr-home.', 'flaticon-ui' ) . '</p>';
	}
	public static function field_attr() : void {
		$s = get_option( Plugin::OPTION_SETTINGS );
		?>
		<label><input type="checkbox" name="<?php echo esc_attr( Plugin::OPTION_SETTINGS ); ?>[attribution_on]" value="1" <?php checked( ! empty( $s['attribution_on'] ) ); ?>>
		<?php esc_html_e( 'Show Flaticon license attribution reminder.', 'flaticon-ui' ); ?></label>
		<?php
	}
	public static function field_cron() : void {
		$s = get_option( Plugin::OPTION_SETTINGS );
		?>
		<label><input type="checkbox" name="<?php echo esc_attr( Plugin::OPTION_SETTINGS ); ?>[cron_enabled]" value="1" <?php checked( ! empty( $s['cron_enabled'] ) ); ?>>
		<?php esc_html_e( 'Enable weekly auto-refresh (background).', 'flaticon-ui' ); ?></label>
		<?php
	}

	/* AJAX */
	public static function ajax_regen() : void {
		check_ajax_referer( 'flaticon_ui_regen' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( [ 'message' => 'Insufficient permissions.' ], 403 );
		}
		$ok = Manifest::generate_and_store();
		if ( $ok ) {
			// Return formatted time to display directly
			$last = date_i18n( 'j M Y, g:i A', time() );
			wp_send_json_success( [ 'message' => 'Icon manifest regenerated successfully.', 'last' => $last ] );
		}
		wp_send_json_error( [ 'message' => 'Failed to regenerate. Check connectivity to Flaticon CDN.' ] );
	}

	public static function maybe_prime() : void {
		$m = get_option( Plugin::OPTION_MANIFEST );
		if ( empty( $m['regular-rounded'] ) && empty( $m['solid-rounded'] ) ) {
			Manifest::generate_and_store();
			add_action( 'admin_notices', function () {
				echo '<div class="notice notice-success"><p>Flaticon UI icon manifest generated.</p></div>';
			} );
		}
	}

	public static function weekly_schedule( $schedules ) {
		if ( ! isset( $schedules['weekly'] ) ) {
			$schedules['weekly'] = [ 'interval' => 7 * DAY_IN_SECONDS, 'display' => __( 'Once Weekly' ) ];
		}
		return $schedules;
	}
}
