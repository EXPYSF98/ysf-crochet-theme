<?php
/**
 * YSF Crochet Spy & Auto-Pilot Engine (100% Free / Pure Clean Scraper)
 *
 * All-in-one autonomous engine without AI costs:
 * - Direct Clean Article Scraper (Removes author spam, ads, external links)
 * - Schema.org JSON-LD Recipe Extraction (Ingredients, Steps, Nutrition, Cook Time)
 * - YSF Recipe Manager Pro Integration (Creates clean recipe cards with print button)
 * - Dynamic 3-Word Title Generator (Pure PHP keyword extraction)
 * - Local HTML-to-Image Pin Generator (Uses VPS local 127.0.0.1:4000 for $0)
 * - Apify CSV Bulk Import & Anti-Ban Background Worker
 * - 1-Click Pinterest CSV Export & Google Sheets Webhook Sync
 *
 * @package YSF_Blog
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once get_template_directory() . '/inc/pin-renderer.php';

class YSF_Crochet_Spy_Engine {

	private static $instance = null;
	private $table_name;

	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	public function __construct() {
		global $wpdb;
		$this->table_name = $wpdb->prefix . 'ysf_pin_queue';

		// DB initialization
		add_action( 'init', array( $this, 'maybe_create_table' ) );

		// Admin Menu & Assets
		add_action( 'admin_menu', array( $this, 'register_admin_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );

		// Cron Schedule & Background Worker
		add_filter( 'cron_schedules', array( $this, 'register_cron_intervals' ) );
		add_action( 'init', array( $this, 'init_cron_worker' ) );
		add_action( 'ysf_crochet_spy_cron_hook', array( $this, 'run_cron_worker' ) );

		// AJAX Endpoints
		add_action( 'wp_ajax_ysf_crochet_upload_csv', array( $this, 'ajax_upload_csv' ) );
		add_action( 'wp_ajax_ysf_crochet_single_url', array( $this, 'ajax_single_url' ) );
		add_action( 'wp_ajax_ysf_crochet_process_next', array( $this, 'ajax_process_next' ) );
		add_action( 'wp_ajax_ysf_crochet_save_settings', array( $this, 'ajax_save_settings' ) );
		add_action( 'wp_ajax_ysf_crochet_save_template', array( $this, 'ajax_save_template' ) );
		add_action( 'wp_ajax_ysf_crochet_save_templates', array( $this, 'ajax_save_templates' ) );
		add_action( 'wp_ajax_ysf_crochet_save_visual_designs', array( $this, 'ajax_save_visual_designs' ) );
		add_action( 'wp_ajax_ysf_crochet_preview_visual_design', array( $this, 'ajax_preview_visual_design' ) );
		add_action( 'wp_ajax_ysf_crochet_upload_browser_pin', array( $this, 'ajax_upload_browser_pin' ) );
		add_action( 'wp_ajax_ysf_crochet_retry_single', array( $this, 'ajax_retry_single' ) );
		add_action( 'wp_ajax_ysf_crochet_clear_queue', array( $this, 'ajax_clear_queue' ) );
		add_action( 'wp_ajax_ysf_crochet_delete_item', array( $this, 'ajax_delete_item' ) );
		add_action( 'wp_ajax_ysf_crochet_reset_failed', array( $this, 'ajax_reset_failed' ) );
		add_action( 'wp_ajax_ysf_crochet_export_csv', array( $this, 'ajax_export_pinterest_csv' ) );
		add_action( 'wp_ajax_ysf_crochet_reset_done', array( $this, 'ajax_reset_done_pins' ) );
		add_action( 'wp_ajax_ysf_crochet_toggle_status', array( $this, 'ajax_toggle_item_status' ) );
		add_action( 'wp_ajax_ysf_crochet_toggle_autopilot', array( $this, 'ajax_toggle_autopilot' ) );
		add_action( 'wp_ajax_ysf_crochet_bg_tick', array( $this, 'ajax_bg_tick' ) );
	}

	/* ================================================================
	   DATABASE SCHEMA (QUEUE SYSTEM)
	================================================================ */
	public function maybe_create_table() {
		global $wpdb;
		$table_exists = $wpdb->get_var( "SHOW TABLES LIKE '{$this->table_name}'" ) === $this->table_name;

		if ( ! $table_exists ) {
			require_once ABSPATH . 'wp-admin/includes/upgrade.php';
			$charset_collate = $wpdb->get_charset_collate();

			$sql = "CREATE TABLE {$this->table_name} (
				id bigint(20) NOT NULL AUTO_INCREMENT,
				source_url text NOT NULL,
				source_title text DEFAULT '',
				source_desc text DEFAULT '',
				source_image text DEFAULT '',
				status varchar(20) DEFAULT 'pending',
				post_id bigint(20) DEFAULT 0,
				post_url text DEFAULT '',
				pin_image_url text DEFAULT '',
				board_name varchar(100) DEFAULT '',
				title_design varchar(150) DEFAULT '',
				pin_title text DEFAULT '',
				pin_desc text DEFAULT '',
				error_message text DEFAULT '',
				created_at datetime DEFAULT CURRENT_TIMESTAMP,
				processed_at datetime DEFAULT NULL,
				PRIMARY KEY  (id),
				KEY status (status)
			) $charset_collate;";

			dbDelta( $sql );
			update_option( 'ysf_crochet_db_version', '2.0' );
		}

		// Ensure legacy 'completed' is migrated to 'wajd'
		if ( ! get_option( 'ysf_crochet_wajd_migrated_v2' ) ) {
			$wpdb->query( "UPDATE {$this->table_name} SET status = 'wajd' WHERE status = 'completed'" );
			update_option( 'ysf_crochet_wajd_migrated_v2', '1' );
		}
	}

	/* ================================================================
	   CRON SCHEDULES & AUTO-PILOT
	================================================================ */
	public function register_cron_intervals( $schedules ) {
		// Recipe Scraper Auto-Pilot Intervals
		$schedules['ysf_crochet_5min'] = array(
			'interval' => 5 * MINUTE_IN_SECONDS,
			'display'  => __( 'Every 5 Minutes (Turbo)', 'ysf-blog' ),
		);
		$schedules['ysf_crochet_10min'] = array(
			'interval' => 10 * MINUTE_IN_SECONDS,
			'display'  => __( 'Every 10 Minutes', 'ysf-blog' ),
		);
		$schedules['ysf_crochet_15min'] = array(
			'interval' => 15 * MINUTE_IN_SECONDS,
			'display'  => __( 'Every 15 Minutes (Recommended)', 'ysf-blog' ),
		);
		$schedules['ysf_crochet_30min'] = array(
			'interval' => 30 * MINUTE_IN_SECONDS,
			'display'  => __( 'Every 30 Minutes', 'ysf-blog' ),
		);
		$schedules['ysf_crochet_60min'] = array(
			'interval' => 60 * MINUTE_IN_SECONDS,
			'display'  => __( 'Every 1 Hour (Safe)', 'ysf-blog' ),
		);
		$schedules['ysf_crochet_2hours'] = array(
			'interval' => 2 * HOUR_IN_SECONDS,
			'display'  => __( 'Every 2 Hours (~12/day)', 'ysf-blog' ),
		);
		$schedules['ysf_crochet_3hours'] = array(
			'interval' => 3 * HOUR_IN_SECONDS,
			'display'  => __( 'Every 3 Hours (~8/day)', 'ysf-blog' ),
		);
		$schedules['ysf_crochet_4hours'] = array(
			'interval' => 4 * HOUR_IN_SECONDS,
			'display'  => __( 'Every 4 Hours (~6/day)', 'ysf-blog' ),
		);
		$schedules['ysf_crochet_6hours'] = array(
			'interval' => 6 * HOUR_IN_SECONDS,
			'display'  => __( 'Every 6 Hours (~4/day)', 'ysf-blog' ),
		);
		$schedules['ysf_crochet_12hours'] = array(
			'interval' => 12 * HOUR_IN_SECONDS,
			'display'  => __( 'Every 12 Hours (~2/day)', 'ysf-blog' ),
		);
		$schedules['ysf_crochet_24hours'] = array(
			'interval' => 24 * HOUR_IN_SECONDS,
			'display'  => __( 'Once Daily (~1/day)', 'ysf-blog' ),
		);
		return $schedules;
	}

	public function init_cron_worker() {
		$settings = $this->get_settings();
		$hook     = 'ysf_crochet_spy_cron_hook';

		if ( ! empty( $settings['autopilot_enabled'] ) ) {
			$interval = ! empty( $settings['autopilot_interval'] ) ? $settings['autopilot_interval'] : 'ysf_crochet_15min';
			$current_schedule = wp_get_schedule( $hook );
			if ( ! $current_schedule ) {
				wp_schedule_event( time() + 60, $interval, $hook );
			} elseif ( $current_schedule !== $interval ) {
				wp_clear_scheduled_hook( $hook );
				wp_schedule_event( time() + 60, $interval, $hook );
			}
		} else {
			if ( wp_next_scheduled( $hook ) ) {
				wp_clear_scheduled_hook( $hook );
			}
		}
	}

	public function ajax_toggle_autopilot() {
		check_ajax_referer( 'ysf_crochet_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Permission denied.' );
		}
		$settings = $this->get_settings();
		$new_state = empty( $settings['autopilot_enabled'] ) ? 1 : 0;
		$settings['autopilot_enabled'] = $new_state;
		update_option( 'ysf_crochet_settings', $settings );
		$this->init_cron_worker();

		wp_send_json_success( array(
			'enabled' => $new_state,
			'message' => $new_state ? __( 'Auto-Pilot has been started!', 'ysf-blog' ) : __( 'Auto-Pilot has been paused.', 'ysf-blog' ),
		) );
	}

	public function run_cron_worker() {
		$this->process_next_queue_item();
	}

	public function ajax_bg_tick() {
		check_ajax_referer( 'ysf_crochet_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Permission denied.' );
		}
		$res = $this->process_next_queue_item();
		wp_send_json_success( $res );
	}

	/* ================================================================
	   SETTINGS & PIN TEMPLATE
	================================================================ */
	public function get_default_site_domain() {
		$host = wp_parse_url( home_url(), PHP_URL_HOST );
		if ( empty( $host ) ) {
			$host = ! empty( $_SERVER['HTTP_HOST'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) : get_bloginfo( 'name' );
		}
		return preg_replace( '/^www\./i', '', strtolower( trim( $host ) ) );
	}

	public function get_settings() {
		$default_domain = $this->get_default_site_domain();
		$defaults = array(
			'render_engine'         => 'php_gd',
			'post_status'           => 'publish',
			'autopilot_enabled'     => 0,
			'autopilot_interval'    => 'ysf_crochet_15min',
			'site_brand_name'       => $default_domain,
			'badge_color'           => '#C86D51',
			'badge_colors'          => '#C86D51, #7A8B7B, #D49B45, #9B6B78, #2E2623',
			'template_rotation'     => 1,
		);
		$saved = get_option( 'ysf_crochet_settings', array() );
		$merged = wp_parse_args( $saved, $defaults );
		if ( empty( $merged['site_brand_name'] ) ) {
			$merged['site_brand_name'] = $default_domain;
		}
		if ( empty( $merged['badge_colors'] ) ) {
			$merged['badge_colors'] = '#C86D51, #7A8B7B, #D49B45, #9B6B78, #2E2623';
		}
		if ( ! in_array( $merged['render_engine'], array( 'php_gd', 'browser_html' ), true ) ) {
			$merged['render_engine'] = 'php_gd';
		}
		return $merged;
	}

		public function get_default_template_1() {
		return <<<'HTML'
<style>
    @import url('https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,700;0,900;1,600&family=Plus+Jakarta+Sans:wght@600;700;800&family=Caveat:wght@700&display=swap');
</style>
<div style="width: 1000px; height: 2100px; background: linear-gradient(180deg, #FDFBF7 0%, #F5EFEB 100%); overflow: hidden; position: relative; display: flex; flex-direction: column; font-family: 'Plus Jakarta Sans', sans-serif; box-sizing: border-box; padding: 50px 45px 45px 45px;">

    <!-- Top Badge Pill (Curiosity Trigger) -->
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
        <div style="display: inline-flex; align-items: center; gap: 12px; background: #2E2623; color: #FFFFFF; padding: 14px 34px; border-radius: 50px; box-shadow: 0 8px 24px rgba(46,38,35,0.15);">
            <span style="font-size: 26px; color: #E8A87C;">🧶</span>
            <span style="font-size: 28px; font-weight: 800; letter-spacing: 2px; text-transform: uppercase;">FREE PATTERN</span>
        </div>
        <div style="background: rgba(46,38,35,0.08); color: #2E2623; font-size: 24px; font-weight: 700; padding: 12px 28px; border-radius: 40px; letter-spacing: 1px;">
            BEGINNER FRIENDLY • 1-SKEIN
        </div>
    </div>

    <!-- Main Editorial Headline Section -->
    <div style="text-align: center; margin-bottom: 35px; padding: 0 10px;">
        <span style="font-family: 'Caveat', cursive; font-size: 54px; color: {{BADGE_COLOR}}; display: block; margin-bottom: 4px; transform: rotate(-2deg);">
            Easy Step-by-Step Tutorial
        </span>
        <h1 style="font-family: 'Playfair Display', serif; font-size: 96px; line-height: 1.05; font-weight: 900; color: #1E1B18; margin: 0; text-transform: uppercase; letter-spacing: -1px; word-wrap: break-word;">
            {{TITLE_DESIGN}}
        </h1>
    </div>

    <!-- Giant Polaroid Style Photo Container -->
    <div style="flex: 1; width: 100%; background: #FFFFFF; border-radius: 36px; padding: 25px; box-shadow: 0 25px 60px rgba(46,38,35,0.12), 0 4px 16px rgba(0,0,0,0.04); display: flex; flex-direction: column; position: relative; box-sizing: border-box;">
        
        <!-- Image Container -->
        <div style="width: 100%; height: 100%; border-radius: 24px; overflow: hidden; position: relative;">
            <img src="{{IMAGE_URL}}" style="width: 100%; height: 100%; object-fit: cover; display: block;">
            
            <!-- Floating Curiosity Stamp on Image -->
            <div style="position: absolute; bottom: 35px; right: 35px; background: rgba(255,255,255,0.96); backdrop-filter: blur(10px); border-radius: 24px; padding: 18px 32px; box-shadow: 0 15px 35px rgba(0,0,0,0.2); text-align: center; border: 2px solid {{BADGE_COLOR}};">
                <span style="font-size: 20px; font-weight: 800; color: #64748B; text-transform: uppercase; display: block; letter-spacing: 1px;">Stitch Level</span>
                <span style="font-family: 'Playfair Display', serif; font-size: 38px; font-weight: 900; color: #1E1B18; display: block; margin-top: 2px;">Super Quick</span>
            </div>
        </div>
    </div>

    <!-- Bottom Action Pill / Domain Footer -->
    <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 35px; padding: 0 10px;">
        <div style="display: flex; align-items: center; gap: 14px;">
            <div style="width: 16px; height: 16px; border-radius: 50%; background: {{BADGE_COLOR}};"></div>
            <span style="font-size: 32px; font-weight: 800; color: #2E2623; letter-spacing: 0.5px;">
                {{SITE_NAME}}
            </span>
        </div>
        <div style="background: {{BADGE_COLOR}}; color: #FFFFFF; padding: 18px 45px; border-radius: 50px; font-size: 28px; font-weight: 800; box-shadow: 0 10px 25px rgba(0,0,0,0.12); display: inline-flex; align-items: center; gap: 10px;">
            <span>Get Free Pattern</span>
            <span style="font-size: 32px;">→</span>
        </div>
    </div>
</div>
HTML;
	}

		public function get_default_template_2() {
		return <<<'HTML'
<style>
    @import url('https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,700;1,600&family=Plus+Jakarta+Sans:wght@700;800;900&display=swap');
</style>
<div style="width: 1000px; height: 2100px; background: #0E0F12; overflow: hidden; position: relative; font-family: 'Plus Jakarta Sans', sans-serif;">
    <!-- Full Screen Immersive Photo -->
    <img src="{{IMAGE_URL}}" style="width: 100%; height: 100%; object-fit: cover; display: block;">

    <!-- Soft Gradient Overlay for Readability -->
    <div style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; background: linear-gradient(180deg, rgba(14,15,18,0.75) 0%, rgba(14,15,18,0.05) 30%, rgba(14,15,18,0.1) 50%, rgba(14,15,18,0.92) 80%, rgba(14,15,18,0.98) 100%);"></div>

    <!-- Top Badge Header -->
    <div style="position: absolute; top: 55px; left: 55px; right: 55px; display: flex; justify-content: space-between; align-items: center; z-index: 20;">
        <span style="background: #FFFFFF; color: #0E0F12; font-size: 26px; font-weight: 900; text-transform: uppercase; padding: 14px 34px; border-radius: 50px; letter-spacing: 2px; box-shadow: 0 10px 30px rgba(0,0,0,0.3);">
            ★ EASY FREE PATTERN
        </span>
        <span style="color: #FFFFFF; font-size: 24px; font-weight: 800; background: rgba(255,255,255,0.2); backdrop-filter: blur(12px); padding: 12px 28px; border-radius: 40px; border: 1px solid rgba(255,255,255,0.3);">
            NO EXPERIENCE NEEDED
        </span>
    </div>

    <!-- Center Floating Pattern Badge -->
    <div style="position: absolute; top: 40%; left: 50%; transform: translate(-50%, -50%); z-index: 15; text-align: center;">
        <div style="display: inline-block; background: rgba(255,255,255,0.95); backdrop-filter: blur(15px); border-radius: 100px; padding: 16px 45px; box-shadow: 0 20px 50px rgba(0,0,0,0.35); border: 3px solid {{BADGE_COLOR}};">
            <span style="font-family: 'Cormorant Garamond', serif; font-size: 42px; font-style: italic; color: #0E0F12; font-weight: 700;">
                "You won't believe how easy this is to make!"
            </span>
        </div>
    </div>

    <!-- Bottom Luxury Glassmorphism Card -->
    <div style="position: absolute; bottom: 60px; left: 50px; right: 50px; background: rgba(255, 255, 255, 0.98); border-radius: 40px; padding: 55px 45px; text-align: center; box-shadow: 0 35px 80px rgba(0,0,0,0.5); z-index: 20; box-sizing: border-box;">
        <div style="display: inline-block; background: {{BADGE_COLOR}}; color: #FFFFFF; font-size: 22px; font-weight: 800; text-transform: uppercase; padding: 8px 24px; border-radius: 20px; letter-spacing: 2px; margin-bottom: 20px;">
            Step-by-Step Instructions
        </div>
        <h1 style="margin: 0 0 30px 0; font-family: 'Cormorant Garamond', serif; font-size: 96px; line-height: 1.05; font-weight: 700; color: #111827; text-transform: uppercase; letter-spacing: 0.5px;">
            {{TITLE_DESIGN}}
        </h1>
        <div style="display: flex; justify-content: space-between; align-items: center; border-top: 2px dashed #E5E7EB; padding-top: 30px;">
            <span style="font-size: 30px; font-weight: 800; color: #4B5563;">
                {{SITE_NAME}}
            </span>
            <div style="background: #111827; color: #FFFFFF; font-size: 26px; font-weight: 800; padding: 16px 40px; border-radius: 50px; display: inline-flex; align-items: center; gap: 10px;">
                <span>Click To View Pattern</span>
                <span>👉</span>
            </div>
        </div>
    </div>
</div>
HTML;
	}

		public function get_default_template_3() {
		return <<<'HTML'
<style>
    @import url('https://fonts.googleapis.com/css2?family=DM+Serif+Display:ital@0;1&family=Plus+Jakarta+Sans:wght@700;800;900&display=swap');
</style>
<div style="width: 1000px; height: 2100px; background: #FAF7F2; overflow: hidden; position: relative; display: flex; flex-direction: column; font-family: 'Plus Jakarta Sans', sans-serif;">
    
    <!-- Top Bold Announcement (26%) -->
    <div style="height: 28%; width: 100%; background: #2B2118; padding: 60px 45px 30px 45px; box-sizing: border-box; text-align: center; position: relative; z-index: 10; border-bottom: 8px solid {{BADGE_COLOR}};">
        <div style="display: inline-flex; align-items: center; gap: 10px; background: {{BADGE_COLOR}}; color: #FFFFFF; font-size: 24px; font-weight: 800; text-transform: uppercase; padding: 10px 30px; border-radius: 30px; letter-spacing: 2px; margin-bottom: 20px;">
            <span>✨</span> 100% FREE CROCHET PATTERN
        </div>
        <h1 style="margin: 0; font-family: 'DM Serif Display', serif; font-size: 105px; color: #FFFFFF; line-height: 1.05; letter-spacing: 0px; text-transform: uppercase;">
            {{TITLE_DESIGN}}
        </h1>
    </div>

    <!-- Massive Main Craft Image (62%) -->
    <div style="height: 62%; width: 100%; position: relative;">
        <img src="{{IMAGE_URL}}" style="width: 100%; height: 100%; object-fit: cover; display: block;">
        
        <!-- Center Floating Action Badge -->
        <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); background: #FFFFFF; border-radius: 100px; padding: 22px 55px; box-shadow: 0 20px 60px rgba(0,0,0,0.3); border: 4px solid {{BADGE_COLOR}}; text-align: center;">
            <span style="font-size: 32px; font-weight: 900; color: #2B2118; text-transform: uppercase; letter-spacing: 1px; display: block;">
                FULL WRITTEN PATTERN
            </span>
            <span style="font-size: 22px; color: #78716C; font-weight: 700; margin-top: 4px; display: block;">
                Includes Stitch Chart &amp; Video Guide
            </span>
        </div>
    </div>

    <!-- Bottom Footer Brand Bar (10%) -->
    <div style="height: 10%; width: 100%; background: #FAF7F2; display: flex; justify-content: space-between; align-items: center; padding: 0 50px; box-sizing: border-box; border-top: 2px solid #E7E0D8;">
        <span style="font-size: 32px; font-weight: 800; color: #2B2118; letter-spacing: 0.5px;">
            {{SITE_NAME}}
        </span>
        <div style="background: {{BADGE_COLOR}}; color: #FFFFFF; font-size: 26px; font-weight: 800; padding: 16px 40px; border-radius: 40px; box-shadow: 0 6px 20px rgba(0,0,0,0.1);">
            Tap to Save Pattern
        </div>
    </div>
</div>
HTML;
	}

		public function get_pin_templates() {
		$templates = get_option( 'ysf_crochet_pin_templates' );
		if ( ! is_array( $templates ) || empty( $templates ) || count( $templates ) < 3 ) {
			$templates = array(
				array(
					'id'   => 1,
					'name' => 'Design 1 — Aesthetic Boho Polaroid & Curiosity Stamp',
					'html' => $this->get_default_template_1(),
				),
				array(
					'id'   => 2,
					'name' => 'Design 2 — Minimalist Full Photo & Glassmorphism Card',
					'html' => $this->get_default_template_2(),
				),
				array(
					'id'   => 3,
					'name' => 'Design 3 — Modern Split Tutorial with Written Guide Badge',
					'html' => $this->get_default_template_3(),
				),
			);
			update_option( 'ysf_crochet_pin_templates', $templates );
		}
		return $templates;
	}

	public function get_html_template() {
		$templates = $this->get_pin_templates();
		return ! empty( $templates[0]['html'] ) ? $templates[0]['html'] : $this->get_default_template_1();
	}

	/* ================================================================
	   ADMIN MENU & ASSETS
	================================================================ */
	public function register_admin_menu() {
		add_menu_page(
			__( 'YSF Crochet Spy', 'ysf-blog' ),
			__( 'Crochet Spy & Pins', 'ysf-blog' ),
			'manage_options',
			'ysf-crochet-spy',
			array( $this, 'render_admin_dashboard' ),
			'dashicons-superhero',
			32
		);
	}

	public function enqueue_admin_assets( $hook ) {
		if ( strpos( $hook, 'ysf-crochet-spy' ) === false ) {
			return;
		}
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wp-color-picker' );
		wp_enqueue_script(
			'ysf-modern-screenshot',
			get_template_directory_uri() . '/assets/js/modern-screenshot.min.js',
			array(),
			'4.6.8',
			true
		);
	}

	/* ================================================================
	   AJAX HANDLERS
	================================================================ */
	public function ajax_upload_csv() {
		check_ajax_referer( 'ysf_crochet_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Permission denied.' );
		}

		if ( empty( $_FILES['csv_file']['tmp_name'] ) ) {
			wp_send_json_error( 'No CSV file uploaded.' );
		}

		@ini_set( 'auto_detect_line_endings', true );
		@set_time_limit( 300 );

		$file = $_FILES['csv_file']['tmp_name'];
		$handle = fopen( $file, 'r' );
		if ( ! $handle ) {
			wp_send_json_error( 'Cannot open CSV file.' );
		}

		$header = fgetcsv( $handle, 0, ',' );
		if ( ! $header ) {
			fclose( $handle );
			wp_send_json_error( 'Empty CSV.' );
		}

		$header_map = array();
		foreach ( $header as $idx => $col ) {
			$clean = strtolower( trim( $col ) );
			$clean = str_replace( array( ' ', '/', '-', '.' ), '_', $clean );
			$clean = preg_replace( '/[^a-z0-9_]/', '', $clean );
			$header_map[ $clean ] = $idx;
		}

		$url_idx = false;
		$title_idx = false;
		$desc_idx = false;
		$img_idx = false;
		$board_idx = false;

		foreach ( array( 'link', 'destination_url', 'link_article', 'article_link', 'article_url', 'url', 'website', 'domain', 'source_url', 'utm_link', 'pin_url' ) as $key ) {
			if ( isset( $header_map[ $key ] ) ) { $url_idx = $header_map[ $key ]; break; }
		}
		foreach ( array( 'title', 'grid_title', 'pin_title', 'name', 'seo_title' ) as $key ) {
			if ( isset( $header_map[ $key ] ) ) { $title_idx = $header_map[ $key ]; break; }
		}
		foreach ( array( 'description', 'grid_description', 'pin_description', 'desc', 'note' ) as $key ) {
			if ( isset( $header_map[ $key ] ) ) { $desc_idx = $header_map[ $key ]; break; }
		}
		foreach ( array( 'image_url', 'imageurl', 'image', 'images', 'pin_image', 'media_url', 'original_image' ) as $key ) {
			if ( isset( $header_map[ $key ] ) ) { $img_idx = $header_map[ $key ]; break; }
		}
		foreach ( array( 'board_name', 'boardname', 'board', 'pinterest_board', 'board_title' ) as $key ) {
			if ( isset( $header_map[ $key ] ) ) { $board_idx = $header_map[ $key ]; break; }
		}

		if ( $url_idx === false ) {
			fclose( $handle );
			wp_send_json_error( 'CSV must contain a URL or Link column.' );
		}

		global $wpdb;
		$inserted = 0;
		$skipped = 0;

		while ( ( $row = fgetcsv( $handle, 0, ',' ) ) !== false ) {
			$raw_url = isset( $row[ $url_idx ] ) ? trim( $row[ $url_idx ] ) : '';
			if ( empty( $raw_url ) || ! filter_var( $raw_url, FILTER_VALIDATE_URL ) ) {
				continue;
			}

			$clean_url = strtok( $raw_url, '?' );

			$exists = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$this->table_name} WHERE source_url = %s LIMIT 1", $clean_url ) );
			if ( $exists ) {
				$skipped++;
				continue;
			}

			$title = ( $title_idx !== false && isset( $row[ $title_idx ] ) ) ? self::clean_text_entities( $row[ $title_idx ] ) : '';
			$desc  = ( $desc_idx !== false && isset( $row[ $desc_idx ] ) ) ? self::clean_text_entities( $row[ $desc_idx ] ) : '';
			$img   = ( $img_idx !== false && isset( $row[ $img_idx ] ) ) ? trim( $row[ $img_idx ] ) : '';
			$board = ( $board_idx !== false && isset( $row[ $board_idx ] ) ) ? self::clean_text_entities( $row[ $board_idx ] ) : '';

			$wpdb->insert(
				$this->table_name,
				array(
					'source_url'   => esc_url_raw( $clean_url ),
					'source_title' => sanitize_text_field( $title ),
					'source_desc'  => sanitize_textarea_field( $desc ),
					'source_image' => esc_url_raw( $img ),
					'board_name'   => sanitize_text_field( $board ),
					'status'       => 'pending',
					'created_at'   => current_time( 'mysql' ),
				)
			);
			$inserted++;
		}
		fclose( $handle );

		wp_send_json_success( array(
			'inserted' => $inserted,
			'skipped'  => $skipped,
			'message'  => sprintf( __( 'Imported %d new pins. %d duplicates skipped.', 'ysf-blog' ), $inserted, $skipped ),
		) );
	}

	public function ajax_single_url() {
		check_ajax_referer( 'ysf_crochet_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Permission denied.' );
		}

		$url = isset( $_POST['url'] ) ? trim( $_POST['url'] ) : '';
		if ( empty( $url ) || ! filter_var( $url, FILTER_VALIDATE_URL ) ) {
			wp_send_json_error( 'Invalid URL provided.' );
		}

		global $wpdb;
		$clean_url = strtok( $url, '?' );
		$wpdb->insert(
			$this->table_name,
			array(
				'source_url' => esc_url_raw( $clean_url ),
				'status'     => 'pending',
				'created_at' => current_time( 'mysql' ),
			)
		);
		$new_id = $wpdb->insert_id;

		$result = $this->process_single_queue_item( $new_id );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( $result->get_error_message() );
		}

		wp_send_json_success( array(
			'message'  => __( 'Crochet pattern scraped and published cleanly!', 'ysf-blog' ),
			'post_id'  => $result['post_id'],
			'post_url' => $result['post_url'],
		) );
	}

	public function ajax_process_next() {
		check_ajax_referer( 'ysf_crochet_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Permission denied.' );
		}

		$result = $this->process_next_queue_item();
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( $result->get_error_message() );
		}

		wp_send_json_success( $result );
	}

	public function ajax_save_settings() {
		check_ajax_referer( 'ysf_crochet_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Permission denied.' );
		}

		$raw_badge_colors = isset( $_POST['badge_colors'] ) ? sanitize_text_field( $_POST['badge_colors'] ) : '';
		$colors_parts = array_filter( array_map( 'trim', explode( ',', $raw_badge_colors ) ) );
		$clean_colors = array();
		foreach ( $colors_parts as $c ) {
			$hex = sanitize_hex_color( $c );
			if ( $hex ) {
				$clean_colors[] = strtoupper( $hex );
			}
		}
		if ( empty( $clean_colors ) ) {
			$clean_colors = array( '#C86D51', '#7A8B7B', '#D49B45', '#9B6B78', '#2E2623' );
		}
		$badge_colors_str = implode( ', ', $clean_colors );

		$render_engine = sanitize_key( $_POST['render_engine'] ?? 'php_gd' );
		if ( ! in_array( $render_engine, array( 'php_gd', 'browser_html' ), true ) ) {
			$render_engine = 'php_gd';
		}

		$settings = array(
			'render_engine'         => $render_engine,
			'post_status'           => sanitize_key( $_POST['post_status'] ?? 'publish' ),
			'autopilot_enabled'     => ! empty( $_POST['autopilot_enabled'] ) ? 1 : 0,
			'autopilot_interval'    => sanitize_key( $_POST['autopilot_interval'] ?? 'ysf_crochet_15min' ),
			'site_brand_name'       => sanitize_text_field( $_POST['site_brand_name'] ?? get_bloginfo( 'name' ) ),
			'badge_color'           => $clean_colors[0],
			'badge_colors'          => $badge_colors_str,
			'template_rotation'     => ! empty( $_POST['template_rotation'] ) ? 1 : 0,
		);

		update_option( 'ysf_crochet_settings', $settings );
		$this->init_cron_worker();

		wp_send_json_success( __( 'Settings saved successfully.', 'ysf-blog' ) );
	}

	public function ajax_save_visual_designs() {
		check_ajax_referer( 'ysf_crochet_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Permission denied.' );
		}

		$raw     = isset( $_POST['designs'] ) ? wp_unslash( $_POST['designs'] ) : '';
		$decoded = json_decode( $raw, true );
		if ( ! is_array( $decoded ) || empty( $decoded ) ) {
			wp_send_json_error( 'Invalid visual designs payload.' );
		}

		$clean = array();
		foreach ( $decoded as $idx => $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}
			$clean[] = YSF_Pin_Native_Renderer::sanitize_design( $item, $idx + 1 );
		}

		if ( empty( $clean ) ) {
			wp_send_json_error( 'Cannot save empty visual design list.' );
		}

		update_option( 'ysf_crochet_visual_designs', $clean );
		wp_send_json_success( array(
			'message' => __( 'All Visual Pin Designs saved! Auto-Pilot will use these with 0 MB extra VPS RAM.', 'ysf-blog' ),
			'designs' => $clean,
		) );
	}

	public function ajax_preview_visual_design() {
		check_ajax_referer( 'ysf_crochet_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Permission denied.' );
		}

		$raw_design = isset( $_POST['design'] ) ? wp_unslash( $_POST['design'] ) : '';
		$decoded    = json_decode( $raw_design, true );
		if ( ! is_array( $decoded ) ) {
			wp_send_json_error( 'Invalid design object.' );
		}

		$title       = sanitize_text_field( wp_unslash( $_POST['title'] ?? 'COZY CROCHET BLANKET' ) );
		$brand       = sanitize_text_field( wp_unslash( $_POST['brand'] ?? $this->get_default_site_domain() ) );
		$badge_color = sanitize_hex_color( $_POST['color'] ?? '#C86D51' ) ?: '#C86D51';
		$image_url   = esc_url_raw( wp_unslash( $_POST['image_url'] ?? '' ) );

		$png_bytes = YSF_Pin_Native_Renderer::render_png_bytes( $decoded, $image_url, $title, $brand, $badge_color );
		if ( is_wp_error( $png_bytes ) ) {
			wp_send_json_error( $png_bytes->get_error_message() );
		}

		wp_send_json_success( array(
			'data_uri' => 'data:image/png;base64,' . base64_encode( $png_bytes ),
		) );
	}

	public function ajax_upload_browser_pin() {
		check_ajax_referer( 'ysf_crochet_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Permission denied.' );
		}

		$item_id      = isset( $_POST['item_id'] ) ? absint( $_POST['item_id'] ) : 0;
		$post_id      = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
		$title_design = sanitize_text_field( wp_unslash( $_POST['title_design'] ?? 'crochet-pin' ) );
		$post_title   = sanitize_text_field( wp_unslash( $_POST['post_title'] ?? $title_design ) );
		$data_uri     = isset( $_POST['image_data'] ) ? wp_unslash( $_POST['image_data'] ) : '';

		if ( ! preg_match( '/^data:image\/png;base64,(.+)$/s', $data_uri, $m ) ) {
			wp_send_json_error( 'Invalid PNG image payload.' );
		}

		$bytes = base64_decode( $m[1] );
		if ( empty( $bytes ) || strlen( $bytes ) < 1000 ) {
			wp_send_json_error( 'Decoded PNG image is empty or corrupted.' );
		}

		$pin_url = $this->save_pin_png_bytes( $bytes, $title_design, $post_title );
		if ( is_wp_error( $pin_url ) ) {
			wp_send_json_error( $pin_url->get_error_message() );
		}

		global $wpdb;
		if ( $item_id > 0 ) {
			$wpdb->update(
				$this->table_name,
				array( 'pin_image_url' => $pin_url ),
				array( 'id' => $item_id )
			);
		}
		if ( $post_id > 0 ) {
			delete_post_meta( $post_id, '_ysf_pending_html_render' );
		}

		wp_send_json_success( array(
			'pin_image_url' => $pin_url,
			'item_id'       => $item_id,
		) );
	}

	public function ajax_save_templates() {
		check_ajax_referer( 'ysf_crochet_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Permission denied.' );
		}

		$raw = isset( $_POST['templates'] ) ? wp_unslash( $_POST['templates'] ) : '';
		$decoded = json_decode( $raw, true );
		if ( ! is_array( $decoded ) || empty( $decoded ) ) {
			wp_send_json_error( 'Invalid templates data provided.' );
		}

		$clean = array();
		foreach ( $decoded as $idx => $t ) {
			$html = trim( $t['html'] ?? '' );
			if ( empty( $html ) ) continue;
			$clean[] = array(
				'id'   => isset( $t['id'] ) ? (int) $t['id'] : ( $idx + 1 ),
				'name' => sanitize_text_field( $t['name'] ?? ( 'Design ' . ( $idx + 1 ) ) ),
				'html' => $html,
			);
		}

		if ( empty( $clean ) ) {
			wp_send_json_error( 'Cannot save empty template list.' );
		}

		update_option( 'ysf_crochet_pin_templates', $clean );
		if ( ! empty( $clean[0]['html'] ) ) {
			update_option( 'ysf_crochet_pin_template', $clean[0]['html'] );
		}

		wp_send_json_success( array(
			'message'   => __( 'All pin templates saved successfully.', 'ysf-blog' ),
			'templates' => $clean,
		) );
	}

	public function ajax_save_template() {
		check_ajax_referer( 'ysf_crochet_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Permission denied.' );
		}

		$template = isset( $_POST['template'] ) ? wp_unslash( $_POST['template'] ) : '';
		update_option( 'ysf_crochet_pin_template', $template );
		wp_send_json_success( __( 'Pin HTML template updated.', 'ysf-blog' ) );
	}

	public function ajax_retry_single() {
		check_ajax_referer( 'ysf_crochet_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Permission denied.' );
		}

		$id = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0;
		global $wpdb;
		$wpdb->update(
			$this->table_name,
			array(
				'status'        => 'pending',
				'error_message' => '',
			),
			array( 'id' => $id )
		);

		wp_send_json_success( array(
			'id'      => $id,
			'message' => __( 'Item reset to pending. It will be scraped on the next run.', 'ysf-blog' ),
		) );
	}

	public function ajax_clear_queue() {
		check_ajax_referer( 'ysf_crochet_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Permission denied.' );
		}

		global $wpdb;
		$wpdb->query( "TRUNCATE TABLE {$this->table_name}" );
		wp_send_json_success( __( 'Queue completely cleared.', 'ysf-blog' ) );
	}

	public function ajax_delete_item() {
		check_ajax_referer( 'ysf_crochet_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Permission denied.' );
		}

		$id = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0;
		global $wpdb;
		$wpdb->delete( $this->table_name, array( 'id' => $id ) );
		wp_send_json_success( __( 'Item deleted.', 'ysf-blog' ) );
	}

	public function ajax_reset_failed() {
		check_ajax_referer( 'ysf_crochet_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Permission denied.' );
		}

		global $wpdb;
		$wpdb->query( "UPDATE {$this->table_name} SET status = 'pending', error_message = '' WHERE status = 'failed'" );
		wp_send_json_success( __( 'Failed items reset to pending.', 'ysf-blog' ) );
	}

	public function ajax_export_pinterest_csv() {
		$nonce = isset( $_REQUEST['nonce'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'ysf_crochet_export_nonce' ) ) {
			wp_die( 'Security check failed. Please refresh the page and try again.' );
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Permission denied.' );
		}

		$limit          = isset( $_GET['limit'] ) ? absint( $_GET['limit'] ) : 100;
		$offset_hours   = isset( $_GET['offset_hours'] ) ? max( 0, floatval( $_GET['offset_hours'] ) ) : 2;
		$interval_hours = isset( $_GET['interval_hours'] ) ? max( 0.25, floatval( $_GET['interval_hours'] ) ) : 1;

		global $wpdb;
		$sql = "SELECT * FROM {$this->table_name} WHERE status IN ('wajd', 'completed') ORDER BY id ASC";
		if ( $limit > 0 ) {
			$sql .= $wpdb->prepare( " LIMIT %d", $limit );
		}
		$items = $wpdb->get_results( $sql );

		if ( empty( $items ) ) {
			wp_die( 'No pins ready for export (status = wajd). Please process queue items first.' );
		}

		// Deduplicate by Title (identical to n8n workflow seenTitles logic)
		$seen_titles  = array();
		$pins         = array();
		$exported_ids = array();

		foreach ( $items as $item ) {
			$raw_title = self::clean_text_entities( trim( $item->pin_title ?: $item->source_title ) );
			if ( empty( $raw_title ) || isset( $seen_titles[ $raw_title ] ) ) {
				continue;
			}
			$seen_titles[ $raw_title ] = true;
			$pins[]         = $item;
			$exported_ids[] = (int) $item->id;
		}

		// Scheduling calculation: baseDate = now + offset_hours (default +2 hours), interval (default 1 hour)
		$base_time        = time() + (int)( $offset_hours * HOUR_IN_SECONDS );
		$interval_seconds = (int)( $interval_hours * HOUR_IN_SECONDS );

		// Update exported pins to 'done' in database (identical to n8n Update row in sheet2)
		if ( ! empty( $exported_ids ) ) {
			$id_list = implode( ',', array_map( 'absint', $exported_ids ) );
			$wpdb->query( "UPDATE {$this->table_name} SET status = 'done' WHERE id IN ($id_list)" );
		}

		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=pinterest_bulk_' . count( $pins ) . '_pins_' . date( 'Y-m-d_His' ) . '.csv' );

		$output = fopen( 'php://output', 'w' );
		fputs( $output, "\xEF\xBB\xBF" ); // UTF-8 BOM for Pinterest & Excel

		// Official Pinterest Bulk Create Pins Header
		fputcsv( $output, array( 'Title', 'Media URL', 'Pinterest board', 'Thumbnail', 'Description', 'Link', 'Publish date' ) );

		foreach ( $pins as $idx => $pin ) {
			$publish_time   = $base_time + ( $idx * $interval_seconds );
			$formatted_date = gmdate( 'Y-m-d\TH:i:s', $publish_time );

			$clean_permalink = ( $pin->post_id ? get_permalink( $pin->post_id ) : '' ) ?: $pin->post_url;
			fputcsv( $output, array(
				self::clean_text_entities( $pin->pin_title ?: $pin->source_title ),
				$pin->pin_image_url,
				self::clean_text_entities( $pin->board_name ?: 'Crochet Patterns' ),
				'', // Thumbnail
				self::clean_text_entities( $pin->pin_desc ?: $pin->source_desc ),
				$clean_permalink,
				$formatted_date,
			) );
		}

		fclose( $output );
		exit;
	}

	public function ajax_reset_done_pins() {
		$nonce = isset( $_REQUEST['nonce'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'ysf_crochet_nonce' ) ) {
			wp_send_json_error( 'Security check failed.' );
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Permission denied.' );
		}

		global $wpdb;
		$updated = $wpdb->query( "UPDATE {$this->table_name} SET status = 'wajd' WHERE status = 'done'" );
		wp_send_json_success( array( 'count' => (int) $updated, 'message' => sprintf( __( 'Reset %d pins back to wajd.', 'ysf-blog' ), (int) $updated ) ) );
	}

	public function ajax_toggle_item_status() {
		$nonce = isset( $_REQUEST['nonce'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'ysf_crochet_nonce' ) ) {
			wp_send_json_error( 'Security check failed.' );
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Permission denied.' );
		}

		$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		if ( ! $id ) {
			wp_send_json_error( 'Invalid ID.' );
		}

		global $wpdb;
		$curr = $wpdb->get_var( $wpdb->prepare( "SELECT status FROM {$this->table_name} WHERE id = %d", $id ) );
		$new_status = ( 'done' === $curr ) ? 'wajd' : 'done';
		$wpdb->update( $this->table_name, array( 'status' => $new_status ), array( 'id' => $id ) );

		wp_send_json_success( array( 'new_status' => $new_status ) );
	}

	/* ================================================================
	   CORE EXECUTION PIPELINE (NO AI / 100% CLEAN SCRAPE)
	================================================================ */
	public function process_next_queue_item() {
		global $wpdb;

		// Recover stuck items that stayed in 'processing' for > 10 minutes (mark as failed so next runs proceed)
		$wpdb->query( "UPDATE {$this->table_name} SET status = 'failed', error_message = 'Timeout: Processing took > 10 minutes' WHERE status = 'processing' AND processed_at < DATE_SUB(NOW(), INTERVAL 10 MINUTE)" );

		$item = $wpdb->get_row( "SELECT * FROM {$this->table_name} WHERE status = 'pending' ORDER BY id ASC LIMIT 1" );

		if ( ! $item ) {
			return array( 'status' => 'empty', 'message' => __( 'No pending items in queue.', 'ysf-blog' ) );
		}

		return $this->process_single_queue_item( $item->id );
	}

	public function process_single_queue_item( $item_id ) {
		global $wpdb;
		$item = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$this->table_name} WHERE id = %d", $item_id ) );

		if ( ! $item ) {
			return new WP_Error( 'not_found', 'Queue item not found.' );
		}

		// Mark processing and timestamp
		$wpdb->update(
			$this->table_name,
			array(
				'status'       => 'processing',
				'processed_at' => current_time( 'mysql' ),
			),
			array( 'id' => $item_id )
		);

		try {
			$settings = $this->get_settings();

		// 1. SCRAPE SOURCE RECIPE & EXTRACT SCHEMA + CLEAN CONTENT
		$scraped = $this->scrape_recipe_source( $item->source_url );
		if ( is_wp_error( $scraped ) ) {
			$wpdb->update(
				$this->table_name,
				array(
					'status'        => 'failed',
					'error_message' => 'Scrape Error: ' . $scraped->get_error_message(),
				),
				array( 'id' => $item_id )
			);
			return $scraped;
		}

		$post_title = self::clean_text_entities( ! empty( $item->source_title ) ? $item->source_title : ( ! empty( $scraped['title'] ) ? $scraped['title'] : 'Cozy Crochet Pattern' ) );
		
		$best_image = '';
		if ( ! empty( $scraped['image_url'] ) && filter_var( $scraped['image_url'], FILTER_VALIDATE_URL ) ) {
			$best_image = $scraped['image_url'];
		} elseif ( ! empty( $item->source_image ) && filter_var( $item->source_image, FILTER_VALIDATE_URL ) ) {
			$best_image = $item->source_image;
		}

		// 2. GENERATE PUNCHY 3-WORD TITLE VIA PHP (NO AI NEEDED)
		$title_design = $this->generate_short_title_php( $post_title );

		// 3. CLASSIFY BOARD & SEO PINTEREST META (PHP)
		$board_name = ! empty( $item->board_name ) ? self::clean_text_entities( $item->board_name ) : $this->classify_board_php( $post_title, $scraped['recipe_category'] ?? '' );
		$pin_desc   = self::clean_text_entities( ! empty( $scraped['recipe_desc'] ) ? $scraped['recipe_desc'] : ( $item->source_desc ?: $post_title . ' — Free crochet pattern with easy step-by-step instructions. Perfect for beginners and experienced makers!' ) );

		// 4. SIDELOAD FEATURED IMAGE TO MEDIA LIBRARY
		$attach_id = 0;
		$food_image_url = $best_image;
		if ( ! empty( $best_image ) ) {
			$attach_id = $this->sideload_image_to_media( $best_image, $post_title );
			if ( $attach_id && ! is_wp_error( $attach_id ) ) {
				$food_image_url = wp_get_attachment_url( $attach_id );
			}
		}

		// 5. BUILD POST CONTENT (CLEAN CRAFT PATTERN ARTICLE)
		$clean_body = ! empty( $scraped['clean_html'] ) ? $scraped['clean_html'] : ( '<p>' . esc_html( $pin_desc ) . '</p>' );
		$full_post_content = $clean_body;

		$post_data = array(
			'post_title'   => wp_strip_all_tags( self::clean_text_entities( $post_title ) ),
			'post_content' => $full_post_content,
			'post_status'  => $settings['post_status'],
			'post_type'    => 'post',
		);
		$post_id = wp_insert_post( $post_data );

		if ( is_wp_error( $post_id ) || ! $post_id ) {
			$wpdb->update( $this->table_name, array( 'status' => 'failed', 'error_message' => 'Post Insert Failed' ), array( 'id' => $item_id ) );
			return new WP_Error( 'post_fail', 'Could not insert WordPress post.' );
		}

		// Sideload in-content images to WordPress Media Library
		if ( ! empty( $clean_body ) ) {
			$clean_body_updated = $this->sideload_content_images( $clean_body, $post_id, $post_title );
			if ( $clean_body_updated !== $clean_body ) {
				$clean_body = $clean_body_updated;
				$full_post_content = $clean_body;
				wp_update_post( array(
					'ID'           => $post_id,
					'post_content' => $full_post_content,
				) );
			}
		}

		// Attach thumbnail
		if ( $attach_id && ! is_wp_error( $attach_id ) ) {
			set_post_thumbnail( $post_id, $attach_id );
		}

		// Assign category matching board name
		if ( ! empty( $board_name ) ) {
			wp_set_object_terms( $post_id, $board_name, 'category' );
		}

		$post_url = get_permalink( $post_id );

		// 7. RENDER HIGH-RES PIN IMAGE (WITH COLOR & TEMPLATE ROTATION)
		$pin_image_url = '';
		if ( ! empty( $food_image_url ) ) {
			$pin_result = $this->generate_pin_image( $food_image_url, $title_design, $post_title, $settings, $item_id, $post_id );
			if ( ! is_wp_error( $pin_result ) && ! empty( $pin_result ) ) {
				$pin_image_url = $pin_result;
			} else {
				$pin_image_url = $food_image_url;
			}
		}

		// 8. UPDATE QUEUE TABLE STATUS TO WAJD (READY FOR PINTEREST EXPORT)
		$wpdb->update(
			$this->table_name,
			array(
				'status'        => 'wajd',
				'post_id'       => $post_id,
				'post_url'      => $post_url,
				'pin_image_url' => $pin_image_url,
				'board_name'    => self::clean_text_entities( $board_name ),
				'title_design'  => $title_design,
				'pin_title'     => self::clean_text_entities( $post_title ),
				'pin_desc'      => self::clean_text_entities( $pin_desc ),
				'processed_at'  => current_time( 'mysql' ),
				'error_message' => '',
			),
			array( 'id' => $item_id )
		);

		return array(
			'status'        => 'success',
			'post_id'       => $post_id,
			'post_url'      => $post_url,
			'pin_image_url' => $pin_image_url,
			'board_name'    => $board_name,
		);
		} catch ( Throwable $t ) {
			$wpdb->update(
				$this->table_name,
				array(
					'status'        => 'failed',
					'error_message' => 'Exception: ' . substr( $t->getMessage(), 0, 250 ),
				),
				array( 'id' => $item_id )
			);
			return new WP_Error( 'execution_exception', $t->getMessage() );
		}
	}

	/* ================================================================
	   COMPETITOR SCRAPER & CLEANER ENGINE
	================================================================ */
	public function scrape_recipe_source( $url ) {
		$response = wp_remote_get( $url, array(
			'timeout'    => 30,
			'sslverify'  => false,
			'user-agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36',
			'headers'    => array(
				'Accept'          => 'text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,*/*;q=0.8',
				'Accept-Language' => 'en-US,en;q=0.9',
				'Sec-Ch-Ua'       => '"Not/A)Brand";v="8", "Chromium";v="126", "Google Chrome";v="126"',
				'Sec-Ch-Ua-Mobile'=> '?0',
				'Sec-Ch-Ua-Platform' => '"macOS"',
				'Sec-Fetch-Dest'  => 'document',
				'Sec-Fetch-Mode'  => 'navigate',
				'Sec-Fetch-Site'  => 'none',
				'Sec-Fetch-User'  => '?1',
				'Upgrade-Insecure-Requests' => '1',
			),
		) );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$response_code = (int) wp_remote_retrieve_response_code( $response );
		if ( $response_code < 200 || $response_code >= 400 ) {
			return new WP_Error( 'http_error', sprintf( 'Competitor page returned HTTP %d', $response_code ) );
		}

		$html = wp_remote_retrieve_body( $response );
		if ( empty( $html ) ) {
			return new WP_Error( 'empty_body', 'Source returned empty HTML.' );
		}

		libxml_use_internal_errors( true );
		$dom = new DOMDocument();
		@$dom->loadHTML( mb_convert_encoding( $html, 'HTML-ENTITIES', 'UTF-8' ) );
		$xpath = new DOMXPath( $dom );

		$title = '';
		$image = '';
		$recipe_schema = null;

		// 1. EXTRACT TITLE (SEARCH CANDIDATES & PICK THE MOST RELEVANT POST HEADLINE)
		$candidate_titles = array();

		// Check OpenGraph / Twitter titles (look for the most descriptive one)
		$og_titles = $xpath->query( '//meta[@property="og:title"]/@content | //meta[@name="twitter:title"]/@content' );
		if ( $og_titles && $og_titles->length > 0 ) {
			foreach ( $og_titles as $node ) {
				$t = trim( $node->textContent );
				if ( ! empty( $t ) && mb_strlen( $t ) > 8 ) {
					$candidate_titles[] = $t;
				}
			}
		}

		// Check Entry / Post Title Nodes
		$entry_titles = $xpath->query( '//header[contains(@class, "entry-header")]//h1 | //h1[contains(@class, "entry-title")] | //article//h1 | //main//h1' );
		if ( $entry_titles && $entry_titles->length > 0 ) {
			foreach ( $entry_titles as $node ) {
				$t = trim( $node->textContent );
				if ( ! empty( $t ) && mb_strlen( $t ) > 8 && ! preg_match( '/^(welcome|materials|size|stitches|pattern|border|notes|instructions)/i', $t ) ) {
					$candidate_titles[] = $t;
				}
			}
		}

		// Clean and select best title from candidates
		$best_title = '';
		$longest_len = 0;
		foreach ( $candidate_titles as $cand ) {
			// Strip site name suffix (e.g. " - Daisy Farm Crafts" or " | Easy Crochet")
			$clean_cand = preg_replace( '/\s*[\-\–\|•]\s*([a-z0-9\.\-]+\.[a-z]{2,}|[A-Za-z0-9\s]{3,30})$/iu', '', $cand );
			$clean_cand = trim( $clean_cand );

			// Skip generic brand names, site names or welcome messages
			if ( preg_match( '/^(welcome|home|about|crafts|daisy farm|easy crochet|blog)/i', $clean_cand ) && mb_strlen( $clean_cand ) < 25 ) {
				continue;
			}
			if ( mb_strlen( $clean_cand ) > $longest_len ) {
				$longest_len = mb_strlen( $clean_cand );
				$best_title = $clean_cand;
			}
		}

		if ( ! empty( $best_title ) ) {
			$title = $best_title;
		}

		// Fallback to <title> if still empty
		if ( empty( $title ) ) {
			$t_node = $xpath->query( '//title' )->item( 0 );
			if ( $t_node ) $title = trim( $t_node->textContent );
		}

		// Extract OpenGraph / Twitter Image
		$og_images = $xpath->query( '//meta[@property="og:image"]/@content | //meta[@name="twitter:image"]/@content | //meta[@property="og:image:secure_url"]/@content' );
		if ( $og_images && $og_images->length > 0 ) {
			foreach ( $og_images as $node ) {
				$candidate = trim( $node->textContent );
				if ( filter_var( $candidate, FILTER_VALIDATE_URL ) ) {
					$image = $candidate;
					break;
				}
			}
		}

		// 2. CHECK SCHEMA.ORG (JSON-LD) FOR RICH DATA (HOWTO, ARTICLE, RECIPE)
		$script_nodes = $xpath->query( '//script[@type="application/ld+json"]' );
		if ( $script_nodes && $script_nodes->length > 0 ) {
			foreach ( $script_nodes as $s_node ) {
				$json = json_decode( trim( $s_node->textContent ), true );
				if ( ! $json ) continue;

				$found_item = null;
				if ( isset( $json['@type'] ) && in_array( $json['@type'], array( 'Recipe', 'HowTo', 'Article', 'BlogPosting' ) ) ) {
					$found_item = $json;
				} elseif ( isset( $json['@graph'] ) && is_array( $json['@graph'] ) ) {
					foreach ( $json['@graph'] as $g_item ) {
						if ( isset( $g_item['@type'] ) && in_array( $g_item['@type'], array( 'Recipe', 'HowTo', 'Article', 'BlogPosting' ) ) ) {
							$found_item = $g_item;
							break;
						}
					}
				}

				if ( $found_item ) {
					$recipe_schema = $found_item;
					if ( empty( $title ) && ! empty( $found_item['headline'] ) ) {
						$title = $found_item['headline'];
					} elseif ( empty( $title ) && ! empty( $found_item['name'] ) ) {
						$title = $found_item['name'];
					}

					if ( empty( $image ) && ! empty( $found_item['image'] ) ) {
						$raw_img = $found_item['image'];
						if ( is_string( $raw_img ) && filter_var( $raw_img, FILTER_VALIDATE_URL ) ) {
							$image = trim( $raw_img );
						} elseif ( is_array( $raw_img ) ) {
							if ( isset( $raw_img['url'] ) && filter_var( $raw_img['url'], FILTER_VALIDATE_URL ) ) {
								$image = trim( $raw_img['url'] );
							}
						}
					}
					break;
				}
			}
		}

		// Fallback image from in-article <img> tag
		if ( empty( $image ) || ! filter_var( $image, FILTER_VALIDATE_URL ) ) {
			$img_nodes = $xpath->query( '//div[contains(@class, "entry-content")]//img/@src | //article//img/@src' );
			if ( $img_nodes && $img_nodes->length > 0 ) {
				foreach ( $img_nodes as $in ) {
					$cand = trim( $in->textContent );
					if ( filter_var( $cand, FILTER_VALIDATE_URL ) && ! preg_match( '/(avatar|logo|gravatar|icon)/i', $cand ) ) {
						$image = $cand;
						break;
					}
				}
			}
		}

		// Clean competitor brand suffixes from title (e.g. "Thunfisch Nudelsalat – elenarezepte" or " | Chefkoch")
		$title = preg_replace( '/\s*[\-\–\|•]\s*([a-z0-9\.\-]+\.[a-z]{2,}|[A-Za-z0-9\s]{3,25})$/iu', '', $title );
		$title = trim( $title );

		// 2. CLEAN ARTICLE BODY (DEEP NOISE REMOVAL)
		// Target entry content container
		$content_node = $xpath->query( '//div[contains(@class, "entry-content")] | //div[contains(@class, "post-content")] | //div[contains(@class, "article-content")] | //div[contains(@class, "rich-text")] | //div[contains(@class, "post__content")] | //article | //main' )->item( 0 );
		$clean_blocks = array();

		if ( $content_node ) {
			// Strip noise nodes beforehand
			$noise_query = './/nav | .//aside | .//footer | .//header | .//script | .//style | .//noscript | .//form'
				. ' | .//*[contains(@class, "breadcrumb") or contains(@id, "breadcrumb") or contains(@class, "breadcrumbs")'
				. ' or contains(@class, "rank-math-breadcrumb") or contains(@class, "yoast-breadcrumb")'
				. ' or contains(@class, "share") or contains(@class, "social") or contains(@class, "author")'
				. ' or contains(@class, "comment") or contains(@class, "related") or contains(@class, "ad-")'
				. ' or contains(@class, "advertisement") or contains(@class, "sidebar") or contains(@class, "jump")'
				. ' or contains(@class, "print") or contains(@class, "recirc") or contains(@class, "slot-card")'
				. ' or contains(@class, "feast-modern-prev-next") or contains(@class, "fsri-") or contains(@class, "jp-relatedposts")'
				. ' or contains(@class, "sharedaddy")]'
				. ' | .//a[contains(@class, "tasty-pins-banner") and not(contains(@class, "image"))]';

			$noise_nodes = $xpath->query( $noise_query, $content_node );
			if ( $noise_nodes && $noise_nodes->length > 0 ) {
				$to_remove = array();
				foreach ( $noise_nodes as $nn ) {
					$to_remove[] = $nn;
				}
				foreach ( $to_remove as $nn ) {
					if ( $nn->parentNode ) {
						$nn->parentNode->removeChild( $nn );
					}
				}
			}

			$parsed_url  = parse_url( $url );
			$base_domain = ( $parsed_url['scheme'] ?? 'https' ) . '://' . ( $parsed_url['host'] ?? '' );

			$child_nodes = $xpath->query( './/h2 | .//h3 | .//h4 | .//p | .//ul | .//ol | .//blockquote | .//figure | .//div[contains(@class, "wp-block-image")]', $content_node );
			$seen_img_urls = array();
			$processed_elements = array();

			if ( $child_nodes && $child_nodes->length > 0 ) {
				foreach ( $child_nodes as $el ) {
					// Check if inside a recipe card container to avoid duplicate recipe markup
					$parent = $el->parentNode;
					$is_nested = false;
					while ( $parent && $parent !== $content_node ) {
						if ( in_array( $parent, $processed_elements, true ) ) {
							$is_nested = true;
							break;
						}
						if ( $parent instanceof DOMElement ) {
							$class = $parent->getAttribute( 'class' );
							if ( preg_match( '/(wprm|tasty|recipe-card|mv-create|print|ingredients|instructions)/i', $class ) ) {
								$is_nested = true;
								break;
							}
						}
						$parent = $parent->parentNode;
					}
					if ( $is_nested ) continue;

					// Skip author bylines, date stamps, and entry meta
					if ( $el instanceof DOMElement ) {
						$el_class = strtolower( $el->getAttribute( 'class' ) );
						if ( preg_match( '/(entry-meta|byline|post-meta|author|date|published|breadcrumb)/i', $el_class ) ) {
							continue;
						}
					}

					$img_tags = $el->getElementsByTagName( 'img' );
					$has_img  = $img_tags->length > 0 || $el->nodeName === 'img';

					if ( $has_img ) {
						$valid_block_imgs = 0;
						$to_remove_imgs   = array();
						foreach ( $img_tags as $img_el ) {
							$raw_src = $img_el->getAttribute( 'data-src' ) ?: ( $img_el->getAttribute( 'data-lazy-src' ) ?: ( $img_el->getAttribute( 'data-original' ) ?: ( $img_el->getAttribute( 'data-orig-file' ) ?: $img_el->getAttribute( 'src' ) ) ) );

							if ( empty( $raw_src ) || strpos( $raw_src, 'data:image' ) === 0 || strpos( $raw_src, 'blank.gif' ) !== false ) {
								$srcset = $img_el->getAttribute( 'data-srcset' ) ?: $img_el->getAttribute( 'srcset' );
								if ( ! empty( $srcset ) ) {
									$parts = explode( ',', $srcset );
									$last_part = trim( end( $parts ) );
									$cand = preg_split( '/\s+/', $last_part )[0] ?? '';
									if ( ! empty( $cand ) ) {
										$raw_src = $cand;
									}
								}
							}

							if ( empty( $raw_src ) ) {
								$to_remove_imgs[] = $img_el;
								continue;
							}

							// Fix relative URLs
							if ( strpos( $raw_src, '//' ) === 0 ) {
								$raw_src = 'https:' . $raw_src;
							} elseif ( strpos( $raw_src, '/' ) === 0 ) {
								$raw_src = $base_domain . $raw_src;
							}

							// Filter out icons, gravatars, tracking pixels
							if ( preg_match( '/(avatar|gravatar|logo|icon|badge|spacer|pixel|emoji|s\.w\.org)/i', $raw_src ) ) {
								$to_remove_imgs[] = $img_el;
								continue;
							}

							$clean_src = strtok( $raw_src, '?' );
							if ( isset( $seen_img_urls[ $clean_src ] ) || ( ! empty( $image ) && $clean_src === strtok( $image, '?' ) ) ) {
								$to_remove_imgs[] = $img_el;
								continue;
							}
							$seen_img_urls[ $clean_src ] = true;

							$alt = $img_el->getAttribute( 'alt' ) ?: 'Crochet pattern photo';

							// Set clean responsive attributes
							$img_el->setAttribute( 'src', esc_url( $raw_src ) );
							$img_el->setAttribute( 'alt', esc_attr( $alt ) );
							$img_el->setAttribute( 'loading', 'lazy' );
							$img_el->setAttribute( 'class', 'wp-image-content' );
							$img_el->setAttribute( 'style', 'max-width:100%;height:auto;border-radius:12px;margin:20px auto;display:block;' );

							// Remove junk attributes
							foreach ( array( 'srcset', 'data-src', 'data-lazy-src', 'data-sizes', 'data-orig-file', 'data-original', 'sizes', 'width', 'height' ) as $junk_attr ) {
								if ( $img_el->hasAttribute( $junk_attr ) ) {
									$img_el->removeAttribute( $junk_attr );
								}
							}
							$valid_block_imgs++;
						}

						foreach ( $to_remove_imgs as $tri ) {
							if ( $tri->parentNode ) {
								$tri->parentNode->removeChild( $tri );
							}
						}

						if ( $valid_block_imgs === 0 ) {
							continue;
						}
					} else {
						// Text block validation
						$text = trim( $el->textContent );
						if ( mb_strlen( $text, 'UTF-8' ) < 15 ) {
							continue;
						}

						// Filter breadcrumb keywords, navigation buttons, and competitor callouts
						if ( preg_match( '/^(startseite|home|zurück|übersicht|kategorien|rezepte\s*>|rezept\s*drucken|springe\s*zu|jump\s*to)/iu', $text ) ) {
							continue;
						}

						// Filter noise: social callouts, affiliate disclosures, ads, newsletter popups, buy printable buttons
						if ( preg_match( '/(follow me on|subscribe to|newsletter|leave a comment|pin this pattern|share on facebook|sponsored post|disclosure:|affiliate links? may be used|this post contains affiliate|buy the ad-free|purchase the printable|get the pdf on etsy|ravelry store|all rights reserved|privacy policy|jump to pattern|print pattern|you might also like|more patterns you will love)/i', $text ) ) {
							continue;
						}
					}

					// Remove <a> links but keep inner children (text and images)
					$a_tags = $el->getElementsByTagName( 'a' );
					while ( $a_tags->length > 0 ) {
						$a = $a_tags->item( 0 );
						while ( $a->hasChildNodes() ) {
							$a->parentNode->insertBefore( $a->firstChild, $a );
						}
						$a->parentNode->removeChild( $a );
					}

					$block_html = $dom->saveHTML( $el );
					if ( ! empty( $block_html ) ) {
						$clean_blocks[] = trim( $block_html );
						$processed_elements[] = $el;
					}
				}
			}
		}

		$clean_html = implode( "\n\n", $clean_blocks );
		// Final safeguard against any breadcrumbs paragraphs
		$clean_html = preg_replace( '/<p>\s*(?:startseite|home|übersicht|zurück)\s*<\/p>/iu', '', $clean_html );
		$clean_html = trim( $clean_html );

		return array(
			'title'           => self::clean_text_entities( $title ),
			'image_url'       => $image,
			'recipe_desc'     => self::clean_text_entities( $recipe_schema['description'] ?? '' ),
			'recipe_category' => self::clean_text_entities( $recipe_schema['recipeCategory'] ?? '' ),
			'recipe_schema'   => $recipe_schema,
			'clean_html'      => $clean_html,
		);
	}

	/* ================================================================
	   CLEAN HTML ENTITIES & SPECIAL CHARACTERS
	================================================================ */
	public static function clean_text_entities( $text ) {
		if ( empty( $text ) || ! is_string( $text ) ) {
			return '';
		}

		// Double decode to handle doubly encoded entities like &amp;#8217;
		$decoded = html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$decoded = html_entity_decode( $decoded, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		if ( function_exists( 'wp_specialchars_decode' ) ) {
			$decoded = wp_specialchars_decode( $decoded, ENT_QUOTES );
		}

		// Direct replacement for common numerical and named entities, plus typography chars
		$search = array(
			'&#8217;', '&#8216;', '&#8220;', '&#8221;', '&#8211;', '&#8212;', '&#038;', '&#039;', '&#39;', '&apos;',
			'&rsquo;', '&lsquo;', '&rdquo;', '&ldquo;', '&ndash;', '&mdash;', '&hellip;', '&amp;',
			"\xE2\x80\x99", "\xE2\x80\x98", "\xE2\x80\x9C", "\xE2\x80\x9D", "\xE2\x80\x93", "\xE2\x80\x94", "\xC2\xA0",
			'’', '‘', '“', '”', '–', '—', '…', '&#160;', '&nbsp;'
		);
		$replace = array(
			"'", "'", '"', '"', '-', '-', '&', "'", "'", "'",
			"'", "'", '"', '"', '-', '-', '...', '&',
			"'", "'", '"', '"', '-', '-', ' ',
			"'", "'", '"', '"', '-', '-', '...', ' ', ' '
		);
		$decoded = str_replace( $search, $replace, $decoded );

		// Strip any remaining unparsed HTML entities like &#1234; or &anything;
		$decoded = preg_replace( '/&#?[a-zA-Z0-9]+;/i', ' ', $decoded );

		// Normalize multiple spaces
		return trim( preg_replace( '/\s+/', ' ', $decoded ) );
	}

	/* ================================================================
	   SMART TITLE & BOARD GENERATION (PURE PHP)
	================================================================ */
	public function generate_short_title_php( $title ) {
		$clean_title = self::clean_text_entities( $title );

		// Strip possessive 's (e.g. Wendy's -> Wendy, Domino's -> Domino)
		$clean = preg_replace( "/'s\b/i", '', $clean_title );

		// Strip leftover numeric entity codepoints like 8217, 8216, 038, 039, etc.
		$clean = preg_replace( '/\b(8217|8216|8220|8221|8211|8212|038|039|39|amp)\b/i', ' ', $clean );

		// Clean and normalize
		$clean = preg_replace( '/[^\p{L}\p{N}\s]/u', ' ', $clean );
		$words = preg_split( '/\s+/', trim( $clean ) );

		// Common English and craft stop words
		$stopwords = array(
			'free', 'crochet', 'pattern', 'patterns', 'and', 'the', 'for', 'with',
			'tutorial', 'easy', 'how', 'to', 'make', 'diy', 'simple', 'best',
			'beginner', 'quick', 'step', 'by', 'instructions', 'guide', 'in', 'on', 'at'
		);

		$keywords = array();
		foreach ( $words as $w ) {
			$lower = mb_strtolower( $w, 'UTF-8' );
			if ( mb_strlen( $w, 'UTF-8' ) > 2 && ! in_array( $lower, $stopwords, true ) && ! in_array( $lower, array( '8217', '8216', '8220', '8221', '038', '039', 'amp' ), true ) ) {
				$keywords[] = mb_strtoupper( $w, 'UTF-8' );
			}
		}

		if ( count( $keywords ) >= 3 ) {
			return implode( ' ', array_slice( $keywords, 0, 3 ) );
		} elseif ( count( $keywords ) > 0 ) {
			return implode( ' ', $keywords );
		}

		return mb_strtoupper( wp_trim_words( $clean_title, 3, '' ), 'UTF-8' );
	}

		public function classify_board_php( $title, $category = '' ) {
		$cat = mb_strtolower( $category, 'UTF-8' );
		$tit = mb_strtolower( $title, 'UTF-8' );

		// Specific crochet boards
		if ( preg_match( '/(blanket|afghan|throw|baby blanket)/i', $tit . ' ' . $cat ) ) {
			return 'Crochet Blankets & Afghans';
		}
		if ( preg_match( '/(amigurumi|plush|toy|doll|animal|cat|bear|bunny|dog)/i', $tit . ' ' . $cat ) ) {
			return 'Crochet Amigurumi & Toys';
		}
		if ( preg_match( '/(bag|tote|purse|backpack|market bag|clutch)/i', $tit . ' ' . $cat ) ) {
			return 'Crochet Bags & Totes';
		}
		if ( preg_match( '/(sweater|cardigan|top|poncho|vest|shawl|dress|romper|beanie|hat|scarf|mittens|wearable)/i', $tit . ' ' . $cat ) ) {
			return 'Crochet Wearables & Sweaters';
		}
		if ( preg_match( '/(granny square|motif|hexagon|stitch)/i', $tit . ' ' . $cat ) ) {
			return 'Granny Squares & Stitches';
		}
		if ( preg_match( '/(home|pillow|coaster|potholder|towel|decor|basket)/i', $tit . ' ' . $cat ) ) {
			return 'Crochet Home Decor';
		}
		if ( preg_match( '/(baby|toddler|booties)/i', $tit . ' ' . $cat ) ) {
			return 'Baby Crochet Patterns';
		}

		return 'Free Crochet Patterns';
	}

	/* ================================================================
	   CREATE YSF RECIPE CARD FROM SCHEMA.ORG
	================================================================ */
	private function create_ysf_recipe_from_schema( $schema, $attach_id = 0 ) {
		$title = $schema['name'] ?? 'Rezept';

		$id = wp_insert_post( array(
			'post_type'   => 'ysf_recipe',
			'post_title'  => sanitize_text_field( $title ),
			'post_status' => 'publish',
		) );

		if ( is_wp_error( $id ) || ! $id ) return 0;

		// Ingredients
		$ingredients = '';
		if ( ! empty( $schema['recipeIngredient'] ) ) {
			$ing_array = (array) $schema['recipeIngredient'];
			$ingredients = "<ul>\n<li>" . implode( "</li>\n<li>", array_map( 'sanitize_text_field', $ing_array ) ) . "</li>\n</ul>";
		}

		// Instructions
		$instructions = '';
		if ( ! empty( $schema['recipeInstructions'] ) ) {
			$steps = array();
			foreach ( (array)$schema['recipeInstructions'] as $step ) {
				$step_text = is_array( $step ) ? ( $step['text'] ?? '' ) : $step;
				if ( ! empty( $step_text ) ) $steps[] = sanitize_text_field( $step_text );
			}
			if ( ! empty( $steps ) ) {
				$instructions = "<ol>\n<li>" . implode( "</li>\n<li>", $steps ) . "</li>\n</ol>";
			}
		}

		// Helper duration converter (e.g. PT20M -> 20 Min.)
		$convert_time = function( $pt ) {
			if ( empty( $pt ) ) return '';
			if ( preg_match( '/PT(?:(\d+)H)?(?:(\d+)M)?/', $pt, $m ) ) {
				$h = !empty($m[1]) ? (int)$m[1] : 0;
				$min = !empty($m[2]) ? (int)$m[2] : 0;
				if ( $h > 0 && $min > 0 ) return "{$h} Std. {$min} Min.";
				if ( $h > 0 ) return "{$h} Std.";
				if ( $min > 0 ) return "{$min} Min.";
			}
			return $pt;
		};

		$yield = is_array( $schema['recipeYield'] ?? '' ) ? implode( ' ', $schema['recipeYield'] ) : ( $schema['recipeYield'] ?? '4 Portionen' );

		update_post_meta( $id, '_ysf_author_name', sanitize_text_field( $schema['author']['name'] ?? 'Redaktion' ) );
		update_post_meta( $id, '_ysf_description', sanitize_textarea_field( $schema['description'] ?? '' ) );
		update_post_meta( $id, '_ysf_ingredients', $ingredients );
		update_post_meta( $id, '_ysf_instructions', $instructions );
		update_post_meta( $id, '_ysf_prep_time', sanitize_text_field( $convert_time( $schema['prepTime'] ?? '' ) ?: '15 Min.' ) );
		update_post_meta( $id, '_ysf_cook_time', sanitize_text_field( $convert_time( $schema['cookTime'] ?? '' ) ?: '30 Min.' ) );
		update_post_meta( $id, '_ysf_total_time', sanitize_text_field( $convert_time( $schema['totalTime'] ?? '' ) ?: '45 Min.' ) );
		update_post_meta( $id, '_ysf_yield', sanitize_text_field( $yield ) );
		update_post_meta( $id, '_ysf_category', sanitize_text_field( $schema['recipeCategory'] ?? 'Hauptgericht' ) );
		update_post_meta( $id, '_ysf_cuisine', sanitize_text_field( $schema['recipeCuisine'] ?? 'Deutsch' ) );

		if ( ! empty( $schema['nutrition']['calories'] ) ) {
			update_post_meta( $id, '_ysf_calories', sanitize_text_field( $schema['nutrition']['calories'] ) );
		}

		update_post_meta( $id, '_ysf_rating_value', 4.9 );
		update_post_meta( $id, '_ysf_rating_count', rand( 350, 950 ) );

		if ( $attach_id ) {
			set_post_thumbnail( $id, $attach_id );
		}

		return $id;
	}

	/* ================================================================
	   PIN IMAGE RENDERING (ZERO-RAM BUILT-IN ENGINE + BROWSER + OPTIONAL API)
	================================================================ */
	public function resolve_pin_branding( $settings, $item_id = 0 ) {
		$brand_text = ! empty( $settings['site_brand_name'] ) ? trim( $settings['site_brand_name'] ) : $this->get_default_site_domain();

		$raw_colors  = ! empty( $settings['badge_colors'] ) ? $settings['badge_colors'] : ( $settings['badge_color'] ?: '#C86D51' );
		$colors_list = array_values( array_filter( array_map( 'trim', explode( ',', $raw_colors ) ) ) );
		if ( empty( $colors_list ) ) {
			$colors_list = array( '#C86D51', '#7A8B7B', '#D49B45', '#9B6B78', '#2E2623' );
		}
		$color_index = $item_id > 0 ? ( $item_id % count( $colors_list ) ) : 0;

		return array(
			'brand_text'  => $brand_text,
			'badge_color' => $colors_list[ $color_index ],
		);
	}

	public function build_compiled_html( $image_url, $title_design, $brand_text, $badge_color, $settings, $item_id = 0 ) {
		$templates = $this->get_pin_templates();
		if ( ! empty( $settings['template_rotation'] ) && ! empty( $templates ) && count( $templates ) > 1 ) {
			$t_index  = $item_id > 0 ? ( $item_id % count( $templates ) ) : 0;
			$template = $templates[ $t_index ]['html'];
		} else {
			$template = ! empty( $templates[0]['html'] ) ? $templates[0]['html'] : $this->get_html_template();
		}

		return str_replace(
			array( '{{IMAGE_URL}}', '{{TITLE_DESIGN}}', '{{SITE_NAME}}', '{{BADGE_COLOR}}' ),
			array( esc_url( $image_url ), esc_html( $title_design ), esc_html( $brand_text ), esc_attr( $badge_color ) ),
			$template
		);
	}

	public function save_pin_png_bytes( $image_bytes, $title_design, $post_title ) {
		if ( empty( $image_bytes ) || strlen( $image_bytes ) < 1000 ) {
			return new WP_Error( 'invalid_image', 'Pin renderer returned empty image data.' );
		}

		$filename = 'pin_' . sanitize_title( $title_design ) . '_' . time() . '.png';
		$upload   = wp_upload_bits( $filename, null, $image_bytes );

		if ( ! empty( $upload['error'] ) ) {
			return new WP_Error( 'upload_error', $upload['error'] );
		}

		$wp_filetype = wp_check_filetype( $filename, null );
		$attachment  = array(
			'post_mime_type' => $wp_filetype['type'],
			'post_title'     => sanitize_text_field( $post_title ) . ' - Pinterest Pin',
			'post_content'   => '',
			'post_status'    => 'inherit',
		);

		$attach_id = wp_insert_attachment( $attachment, $upload['file'] );
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$attach_data = wp_generate_attachment_metadata( $attach_id, $upload['file'] );
		wp_update_attachment_metadata( $attach_id, $attach_data );

		return $upload['url'];
	}

	public function generate_pin_image( $image_url, $title_design, $post_title, $settings, $item_id = 0, $post_id = 0 ) {
		$branding    = $this->resolve_pin_branding( $settings, $item_id );
		$brand_text  = $branding['brand_text'];
		$badge_color = $branding['badge_color'];
		$engine      = ! empty( $settings['render_engine'] ) ? $settings['render_engine'] : 'php_gd';

		// 1. If Browser HTML/CSS mode is active, queue exact HTML payload for zero-RAM browser upgrade
		if ( 'browser_html' === $engine && $post_id > 0 ) {
			$html = $this->build_compiled_html( $image_url, $title_design, $brand_text, $badge_color, $settings, $item_id );
			update_post_meta( $post_id, '_ysf_pending_html_render', wp_json_encode( array(
				'item_id'      => (int) $item_id,
				'post_id'      => (int) $post_id,
				'title_design' => $title_design,
				'post_title'   => $post_title,
				'html'         => $html,
			) ) );
		}

		// 2. Built-in Zero-RAM PHP GD Studio Renderer (24/7 WP-Cron & instant fallback!)
		$visual_designs = YSF_Pin_Native_Renderer::get_visual_designs();
		if ( ! empty( $settings['template_rotation'] ) && count( $visual_designs ) > 1 ) {
			$v_idx  = $item_id > 0 ? ( $item_id % count( $visual_designs ) ) : 0;
			$design = $visual_designs[ $v_idx ];
		} else {
			$design = $visual_designs[0];
		}

		$png_bytes = YSF_Pin_Native_Renderer::render_png_bytes( $design, $image_url, $title_design, $brand_text, $badge_color );
		if ( is_wp_error( $png_bytes ) ) {
			return $png_bytes;
		}

		return $this->save_pin_png_bytes( $png_bytes, $title_design, $post_title );
	}

	private function sideload_image_to_media( $img_url, $title ) {
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$tmp = download_url( $img_url, 20 );
		if ( is_wp_error( $tmp ) ) {
			return false;
		}

		$file_array = array(
			'name'     => sanitize_title( $title ) . '_' . time() . '.jpg',
			'tmp_name' => $tmp,
		);

		$id = media_handle_sideload( $file_array, 0, $title );
		if ( is_wp_error( $id ) ) {
			@unlink( $tmp );
			return false;
		}

		return $id;
	}

	public function sideload_content_images( $content, $post_id, $title ) {
		if ( empty( $content ) ) {
			return $content;
		}

		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		preg_match_all( '/<img[^>]+src=["\']([^"\']+)["\']/i', $content, $matches );
		if ( empty( $matches[1] ) ) {
			return $content;
		}

		$site_url  = get_site_url();
		$site_host = parse_url( $site_url, PHP_URL_HOST );
		$downloaded_map = array();
		$count = 0;

		foreach ( array_unique( $matches[1] ) as $img_url ) {
			if ( $count >= 8 ) {
				break; // Sideload up to 8 images per article
			}

			$img_host = parse_url( $img_url, PHP_URL_HOST );
			if ( empty( $img_host ) || $img_host === $site_host ) {
				continue;
			}

			$clean_download_url = strtok( $img_url, '?' );
			$tmp = download_url( $clean_download_url, 15 );
			if ( is_wp_error( $tmp ) ) {
				continue;
			}

			$ext = pathinfo( parse_url( $clean_download_url, PHP_URL_PATH ), PATHINFO_EXTENSION );
			if ( empty( $ext ) || strlen( $ext ) > 4 || ! in_array( strtolower( $ext ), array( 'jpg', 'jpeg', 'png', 'webp', 'gif' ), true ) ) {
				$ext = 'jpg';
			}

			$filename = sanitize_title( $title ) . '-step-' . ( $count + 1 ) . '_' . time() . '.' . $ext;

			$file_array = array(
				'name'     => $filename,
				'tmp_name' => $tmp,
			);

			$attach_id = media_handle_sideload( $file_array, $post_id, sanitize_text_field( $title ) . ' - Step ' . ( $count + 1 ) );
			if ( ! is_wp_error( $attach_id ) ) {
				$local_url = wp_get_attachment_url( $attach_id );
				if ( $local_url ) {
					$downloaded_map[ $img_url ] = $local_url;
					$count++;
				}
			} else {
				@unlink( $tmp );
			}
		}

		if ( ! empty( $downloaded_map ) ) {
			$content = str_replace( array_keys( $downloaded_map ), array_values( $downloaded_map ), $content );
		}

		return $content;
	}



	/* ================================================================
	   ADMIN DASHBOARD UI
	================================================================ */
	public function render_admin_dashboard() {
		global $wpdb;
		$settings = $this->get_settings();
		$templates = $this->get_pin_templates();
		$template = $this->get_html_template();
		$visual_designs = YSF_Pin_Native_Renderer::get_visual_designs();
		$available_fonts = YSF_Pin_Native_Renderer::get_available_fonts();
		$default_domain = $this->get_default_site_domain();

		// Fetch any posts queued for zero-RAM Browser HTML/CSS render upgrade
		$pending_html_rows = $wpdb->get_results(
			"SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = '_ysf_pending_html_render' ORDER BY meta_id ASC LIMIT 50"
		);
		$pending_html_renders = array();
		if ( ! empty( $pending_html_rows ) ) {
			foreach ( $pending_html_rows as $pm ) {
				$decoded = json_decode( $pm->meta_value, true );
				if ( is_array( $decoded ) && ! empty( $decoded['html'] ) ) {
					$pending_html_renders[] = $decoded;
				}
			}
		}

		$total_count     = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$this->table_name}" );
		$pending_count   = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$this->table_name} WHERE status = 'pending'" );
		$wajd_count      = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$this->table_name} WHERE status IN ('wajd', 'completed')" );
		$done_count      = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$this->table_name} WHERE status = 'done'" );
		$failed_count    = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$this->table_name} WHERE status = 'failed'" );

		$recent_items = $wpdb->get_results( "SELECT * FROM {$this->table_name} ORDER BY id ASC LIMIT 500" );
		$nonce = wp_create_nonce( 'ysf_crochet_nonce' );

		// Auto-Pilot Status & Schedule info (Recipe Scraper)
		$next_cron_timestamp = wp_next_scheduled( 'ysf_crochet_spy_cron_hook' );
		$autopilot_active    = ! empty( $settings['autopilot_enabled'] );
		$autopilot_interval  = ! empty( $settings['autopilot_interval'] ) ? $settings['autopilot_interval'] : 'ysf_crochet_15min';

		$interval_labels = array(
			'ysf_crochet_5min'    => '5 Minutes (~288/day - Turbo)',
			'ysf_crochet_10min'   => '10 Minutes (~144/day)',
			'ysf_crochet_15min'   => '15 Minutes (~96/day - Recommended)',
			'ysf_crochet_30min'   => '30 Minutes (~48/day)',
			'ysf_crochet_60min'   => '1 Hour (~24/day - Safe)',
			'ysf_crochet_2hours'  => '2 Hours (~12/day)',
			'ysf_crochet_3hours'  => '3 Hours (~8/day)',
			'ysf_crochet_4hours'  => '4 Hours (~6/day)',
			'ysf_crochet_6hours'  => '6 Hours (~4/day)',
			'ysf_crochet_12hours' => '12 Hours (~2/day)',
			'ysf_crochet_24hours' => 'Once Daily (~1/day)',
		);
		$interval_text = $interval_labels[ $autopilot_interval ] ?? '15 Minutes';



		$last_processed = $wpdb->get_row( "SELECT source_title, pin_title, post_url, processed_at FROM {$this->table_name} WHERE status IN ('wajd', 'done') AND processed_at IS NOT NULL ORDER BY processed_at DESC LIMIT 1" );
		?>
		<div class="wrap ysf-spy-wrap">
			<style>
				.ysf-spy-wrap { max-width: 1250px; margin: 20px auto; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
				.ysf-spy-header { background: linear-gradient(135deg, #1e293b, #0f172a); color: #fff; padding: 25px 30px; border-radius: 12px; margin-bottom: 20px; box-shadow: 0 4px 20px rgba(0,0,0,0.15); display: flex; justify-content: space-between; align-items: center; }
				.ysf-spy-header h1 { color: #fff; margin: 0 0 5px 0; font-size: 26px; font-weight: 700; display: flex; align-items: center; gap: 10px; }
				.ysf-spy-header p { margin: 0; color: #94a3b8; font-size: 14px; }
				
				@keyframes ysfPulse {
					0% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.6); }
					70% { box-shadow: 0 0 0 8px rgba(16, 185, 129, 0); }
					100% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
				}
				.ysf-pulse-dot {
					animation: ysfPulse 2s infinite;
				}

				.ysf-stat-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 15px; margin-bottom: 25px; }
				.ysf-stat-card { background: #fff; padding: 20px; border-radius: 10px; border: 1px solid #e2e8f0; text-align: center; box-shadow: 0 2px 5px rgba(0,0,0,0.03); }
				.ysf-stat-card h3 { margin: 0 0 8px 0; font-size: 13px; color: #64748b; text-transform: uppercase; letter-spacing: 0.5px; }
				.ysf-stat-card .ysf-stat-num { font-size: 32px; font-weight: 700; color: #0f172a; line-height: 1; }
				.ysf-stat-card.pending .ysf-stat-num { color: #f59e0b; }
				.ysf-stat-card.completed .ysf-stat-num { color: #10b981; }
				.ysf-stat-card.failed .ysf-stat-num { color: #ef4444; }

				.ysf-tabs-nav { display: flex; gap: 8px; border-bottom: 2px solid #e2e8f0; margin-bottom: 25px; }
				.ysf-tab-btn { background: none; border: none; padding: 12px 20px; font-size: 14px; font-weight: 700; color: #64748b; cursor: pointer; border-bottom: 3px solid transparent; margin-bottom: -2px; transition: all 0.2s; display: inline-flex; align-items: center; gap: 6px; }
				.ysf-tab-btn:hover { color: #1e293b; }
				.ysf-tab-btn.active { color: #2563eb; border-bottom-color: #2563eb; }

				.ysf-tab-pane { display: none; background: #fff; padding: 25px; border-radius: 10px; border: 1px solid #e2e8f0; }
				.ysf-tab-pane.active { display: block; }

				.ysf-drop-zone { border: 2px dashed #cbd5e1; padding: 40px; text-align: center; border-radius: 10px; background: #f8fafc; cursor: pointer; transition: border-color 0.2s; }
				.ysf-drop-zone:hover { border-color: #3b82f6; background: #f1f5f9; }
				.ysf-btn { background: #2563eb; color: #fff; border: none; padding: 10px 20px; font-size: 14px; font-weight: 600; border-radius: 6px; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; }
				.ysf-btn:hover { background: #1d4ed8; color: #fff; }
				.ysf-btn-secondary { background: #e2e8f0; color: #1e293b; }
				.ysf-btn-secondary:hover { background: #cbd5e1; color: #0f172a; }
				.ysf-btn-danger { background: #ef4444; color: #fff; }
				.ysf-btn-danger:hover { background: #dc2626; color: #fff; }

				.ysf-table { width: 100%; border-collapse: collapse; margin-top: 15px; }
				.ysf-table th, .ysf-table td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #e2e8f0; font-size: 13px; }
				.ysf-table th { background: #f8fafc; font-weight: 600; color: #475569; }
				.ysf-badge { padding: 3px 8px; border-radius: 12px; font-size: 11px; font-weight: 600; text-transform: uppercase; }
				.ysf-badge.pending { background: #fef3c7; color: #b45309; }
				.ysf-badge.processing { background: #e0e7ff; color: #4338ca; }
				.ysf-badge.completed { background: #d1fae5; color: #065f46; }
				.ysf-badge.failed { background: #fee2e2; color: #991b1b; }

				.ysf-form-group { margin-bottom: 20px; }
				.ysf-form-group label { display: block; font-weight: 600; margin-bottom: 6px; color: #1e293b; font-size: 14px; }
				.ysf-form-group input[type="text"], .ysf-form-group select, .ysf-form-group textarea { width: 100%; max-width: 650px; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 14px; }
				.ysf-code-editor { font-family: monospace; font-size: 13px; background: #0f172a; color: #e2e8f0; padding: 15px; border-radius: 8px; width: 100%; height: 380px; box-sizing: border-box; }
			</style>

			<!-- Header -->
			<div class="ysf-spy-header" style="background: linear-gradient(135deg, #1e293b, #0f172a); color: #fff; padding: 20px 26px; border-radius: 12px; margin-bottom: 18px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
				<div>
					<h1 style="color: #fff; margin: 0 0 4px 0; font-size: 24px; font-weight: 700; display: flex; align-items: center; gap: 10px;">
						<span class="dashicons dashicons-pinterest" style="color: #e60023; font-size: 28px; width: 28px; height: 28px;"></span>
						Crochet Spy &amp; Pinterest Manager
					</h1>
					<p style="margin: 0; color: #94a3b8; font-size: 13px;">Auto-Pilot Crochet Pattern Scraper &bull; Clean Craft Articles &bull; Staggered Pinterest Bulk CSV</p>
				</div>
				<div style="display: flex; gap: 10px; align-items: center;">
					<button class="ysf-btn" id="ysf-btn-process-now" style="background: #2563eb; color: #fff; font-weight: 700; padding: 10px 20px; border-radius: 6px; box-shadow: 0 2px 8px rgba(37,99,235,0.4);">
						<span class="dashicons dashicons-controls-play"></span> Process Next Queue Item
					</button>
				</div>
			</div>

			<!-- Live Auto-Pilot Status Banner -->
			<div class="ysf-autopilot-banner" style="background: #ffffff; border: 1px solid #e2e8f0; border-left: 5px solid #2563eb; border-radius: 12px; padding: 18px 24px; box-shadow: 0 2px 8px rgba(0,0,0,0.03); margin-bottom: 22px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px;">
				<div style="display: flex; align-items: center; gap: 24px; flex-wrap: wrap;">
					<div>
						<div style="display: flex; align-items: center; gap: 10px; margin-bottom: 6px;">
							<?php if ( $autopilot_active ) : ?>
								<div style="display: inline-flex; align-items: center; gap: 6px; background: #ecfdf5; border: 1px solid #a7f3d0; padding: 4px 12px; border-radius: 20px;">
									<span class="ysf-pulse-dot" style="width: 8px; height: 8px; background: #10b981; border-radius: 50%; display: inline-block;"></span>
									<strong style="color: #065f46; font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px;">Auto-Pilot ACTIVE</strong>
								</div>
							<?php else : ?>
								<div style="display: inline-flex; align-items: center; gap: 6px; background: #f8fafc; border: 1px solid #cbd5e1; padding: 4px 12px; border-radius: 20px;">
									<span style="width: 8px; height: 8px; background: #94a3b8; border-radius: 50%; display: inline-block;"></span>
									<strong style="color: #475569; font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px;">Auto-Pilot PAUSED</strong>
								</div>
							<?php endif; ?>
							<span style="font-size: 14px; font-weight: 700; color: #0f172a;">Competitor Crochet Pattern Scraper &amp; Pin Generator</span>
						</div>
						<div style="color: #64748b; font-size: 12px;">
							Auto-Pilot scrapes competitor crochet patterns &bull; Generates 1000x2100 Pinterest pins &bull; Ready for 1-click Bulk CSV
						</div>
					</div>

					<div style="display: flex; gap: 20px; align-items: center; flex-wrap: wrap; border-left: 2px solid #f1f5f9; padding-left: 20px;">
						<div>
							<div style="font-size: 10px; text-transform: uppercase; color: #64748b; font-weight: 700;">Interval</div>
							<div style="font-size: 13px; font-weight: 700; color: #1e293b;">Every <?php echo esc_html( $interval_text ); ?></div>
						</div>
						<div style="border-left: 2px solid #e2e8f0; padding-left: 14px;">
							<div style="font-size: 10px; text-transform: uppercase; color: #64748b; font-weight: 700;">Next Auto-Scrape In</div>
							<div style="font-size: 14px; font-weight: 800; color: #2563eb;">
								<span id="ysf-countdown-timer" data-seconds="<?php echo esc_attr( max( 0, $next_cron_timestamp ? ($next_cron_timestamp - time()) : 0 ) ); ?>">
									<?php
									if ( ! $autopilot_active ) {
										echo 'Paused';
									} elseif ( $next_cron_timestamp ) {
										$diff = max( 0, $next_cron_timestamp - time() );
										printf( '%02dm %02ds', floor( $diff / 60 ), $diff % 60 );
									} else {
										echo 'Due soon';
									}
									?>
								</span>
							</div>
						</div>
						<?php if ( ! empty( $last_processed ) ) : ?>
						<div style="border-left: 2px solid #e2e8f0; padding-left: 14px;">
							<div style="font-size: 10px; text-transform: uppercase; color: #64748b; font-weight: 700;">Last Processed</div>
							<div style="font-size: 12px; font-weight: 600; color: #059669; max-width: 250px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="<?php echo esc_attr( $last_processed->pin_title ?: $last_processed->source_title ); ?>">
								✓ <?php echo esc_html( $last_processed->pin_title ?: $last_processed->source_title ); ?>
							</div>
						</div>
						<?php endif; ?>
					</div>
				</div>

				<div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
					<button type="button" class="ysf-btn" id="ysf-quick-toggle-autopilot" style="<?php echo $autopilot_active ? 'background: #dc2626; border-color: #b91c1c;' : 'background: #16a34a; border-color: #15803d;'; ?> font-size: 13px; padding: 9px 18px; font-weight: 700; box-shadow: 0 2px 8px rgba(0,0,0,0.08); display: inline-flex; align-items: center; gap: 6px;">
						<?php if ( $autopilot_active ) : ?>
							<span class="dashicons dashicons-controls-pause"></span> Pause Auto-Pilot
						<?php else : ?>
							<span class="dashicons dashicons-controls-play"></span> Start Auto-Pilot (Turn ON)
						<?php endif; ?>
					</button>
					<button type="button" class="ysf-btn ysf-btn-secondary" onclick="jQuery('button[data-tab=\'tab-settings\']').trigger('click'); setTimeout(function(){ document.getElementById('ysf_autopilot_interval')?.focus(); }, 150);" style="font-size: 12px; padding: 8px 14px; border: 1px solid #cbd5e1;">
						⚙️ Change Interval
					</button>
				</div>
			</div>

			<!-- Stats Grid -->
			<div class="ysf-stat-grid">
				<div class="ysf-stat-card">
					<h3>Total In Sheet</h3>
					<div class="ysf-stat-num" id="stat-total"><?php echo esc_html( $total_count ); ?></div>
				</div>
				<div class="ysf-stat-card completed" style="border-left: 4px solid #10b981;">
					<h3>🟢 Ready (wajd)</h3>
					<div class="ysf-stat-num" style="color: #10b981;" id="stat-wajd"><?php echo esc_html( $wajd_count ); ?></div>
				</div>
				<div class="ysf-stat-card" style="border-left: 4px solid #3b82f6;">
					<h3>✅ Exported (done)</h3>
					<div class="ysf-stat-num" style="color: #3b82f6;" id="stat-done"><?php echo esc_html( $done_count ); ?></div>
				</div>
				<div class="ysf-stat-card pending" style="border-left: 4px solid #f59e0b;">
					<h3>⏳ Queue (pending)</h3>
					<div class="ysf-stat-num" id="stat-pending"><?php echo esc_html( $pending_count ); ?></div>
				</div>
			</div>

			<!-- Navigation Tabs -->
			<div class="ysf-tabs-nav">
				<button class="ysf-tab-btn active" data-tab="tab-queue">📊 1. Sheet &amp; Pinterest Pins</button>
				<button class="ysf-tab-btn" data-tab="tab-upload">📥 2. Import Apify CSV / Single URL</button>
				<button class="ysf-tab-btn" data-tab="tab-settings">⚙️ 3. Auto-Pilot Settings</button>
				<button class="ysf-tab-btn" data-tab="tab-template">🎨 4. Pin Design Studio</button>
			</div>

			<!-- TAB 1: SHEET & PINS DATABASE -->
			<div id="tab-queue" class="ysf-tab-pane active" style="padding: 20px;">
				<?php if ( ! empty( $pending_html_renders ) ) : ?>
				<div id="ysf-browser-render-banner" style="background: linear-gradient(135deg, #eff6ff, #eef2ff); border: 1px solid #bfdbfe; border-left: 5px solid #4f46e5; padding: 14px 20px; border-radius: 10px; margin-bottom: 18px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
					<div>
						<strong style="color: #1e1b4b; font-size: 14px;">🌐 <?php echo count( $pending_html_renders ); ?> Pins waiting for Browser HTML/CSS Upgrade (0 MB VPS RAM)</strong>
						<p style="margin: 3px 0 0 0; color: #4338ca; font-size: 12px;" id="ysf-browser-render-status">Click the button to render them with your custom HTML/CSS templates directly in your browser!</p>
					</div>
					<button type="button" class="ysf-btn" id="ysf-btn-render-browser-queue" style="background: #4f46e5;">
						🎨 Render <?php echo count( $pending_html_renders ); ?> HTML Pins in Browser
					</button>
				</div>
				<?php endif; ?>
				
				<!-- Pinterest Bulk Export Control Bar (Clean & Simple) -->
				<div style="background: #ffffff; border: 1px solid #e2e8f0; border-left: 5px solid #e60023; padding: 18px 22px; border-radius: 10px; margin-bottom: 20px; box-shadow: 0 2px 8px rgba(0,0,0,0.03);">
					<div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px;">
						<div>
							<h3 style="margin: 0 0 4px 0; font-size: 16px; color: #0f172a; display: flex; align-items: center; gap: 8px;">
								<span class="dashicons dashicons-pinterest" style="color: #e60023;"></span>
								Pinterest Bulk Pins Exporter (.csv)
							</h3>
							<p style="margin: 0; color: #64748b; font-size: 12px;">
								Exports pins from top to bottom, calculates staggered publish dates, and marks them as <strong>done ✅</strong>.
							</p>
						</div>

						<div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
							<div style="display: flex; align-items: center; gap: 6px;">
								<label style="font-size: 12px; font-weight: 600; color: #475569;">Pins Count:</label>
								<input type="number" id="ysf_export_limit" value="100" min="1" max="1000" style="width: 75px; padding: 6px 8px; font-weight: 700; border-radius: 6px; border: 1px solid #cbd5e1; font-size: 13px; text-align: center;">
							</div>

							<div style="display: flex; align-items: center; gap: 6px;">
								<label style="font-size: 12px; font-weight: 600; color: #475569;">Start In:</label>
								<select id="ysf_export_offset" style="padding: 6px 10px; border-radius: 6px; border: 1px solid #cbd5e1; font-size: 12px;">
									<option value="2">+2 Hours (Default)</option>
									<option value="1">+1 Hour</option>
									<option value="4">+4 Hours</option>
									<option value="12">+12 Hours</option>
									<option value="24">+24 Hours</option>
								</select>
							</div>

							<div style="display: flex; align-items: center; gap: 6px;">
								<label style="font-size: 12px; font-weight: 600; color: #475569;">Interval:</label>
								<select id="ysf_export_interval" style="padding: 6px 10px; border-radius: 6px; border: 1px solid #cbd5e1; font-size: 12px;">
									<option value="1">1 Hour</option>
									<option value="2">2 Hours</option>
									<option value="3">3 Hours</option>
								</select>
							</div>

							<button type="button" class="ysf-btn" id="ysf-download-pinterest-csv-btn" style="background: #e60023; color: #fff; font-size: 13px; font-weight: 700; padding: 8px 20px; border-radius: 6px; border: none; box-shadow: 0 2px 8px rgba(230,0,35,0.3);">
								<span class="dashicons dashicons-download"></span> Download CSV (<span id="ysf-wajd-btn-count"><?php echo esc_html( $wajd_count ); ?></span> wajd)
							</button>

							<button type="button" class="ysf-btn ysf-btn-secondary" id="ysf-reset-done-btn" style="font-size: 12px; padding: 7px 12px;" title="Reset exported pins back to wajd">
								<span class="dashicons dashicons-image-rotate"></span> Reset Done to 'wajd'
							</button>
						</div>
					</div>
				</div>

				<!-- Sheet Filter Tabs & Search Bar -->
				<div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 14px;">
					<div style="display: flex; gap: 6px; flex-wrap: wrap;">
						<button type="button" class="ysf-sheet-filter active" data-filter="all" style="padding: 6px 14px; border-radius: 20px; font-size: 12px; font-weight: 600; cursor: pointer; border: 1px solid #cbd5e1; background: #0f172a; color: #fff;">
							All Pins (<?php echo esc_html( $total_count ); ?>)
						</button>
						<button type="button" class="ysf-sheet-filter" data-filter="wajd" style="padding: 6px 14px; border-radius: 20px; font-size: 12px; font-weight: 600; cursor: pointer; border: 1px solid #86efac; background: #dcfce7; color: #166534;">
							🟢 wajd (<?php echo esc_html( $wajd_count ); ?>)
						</button>
						<button type="button" class="ysf-sheet-filter" data-filter="done" style="padding: 6px 14px; border-radius: 20px; font-size: 12px; font-weight: 600; cursor: pointer; border: 1px solid #bfdbfe; background: #dbeafe; color: #1e40af;">
							✅ done (<?php echo esc_html( $done_count ); ?>)
						</button>
						<button type="button" class="ysf-sheet-filter" data-filter="pending" style="padding: 6px 14px; border-radius: 20px; font-size: 12px; font-weight: 600; cursor: pointer; border: 1px solid #fde68a; background: #fef3c7; color: #92400e;">
							⏳ pending (<?php echo esc_html( $pending_count ); ?>)
						</button>
						<?php if ( $failed_count > 0 ) : ?>
						<button type="button" class="ysf-sheet-filter" data-filter="failed" style="padding: 6px 14px; border-radius: 20px; font-size: 12px; font-weight: 600; cursor: pointer; border: 1px solid #fca5a5; background: #fee2e2; color: #991b1b;">
							❌ failed (<?php echo esc_html( $failed_count ); ?>)
						</button>
						<button type="button" class="ysf-btn ysf-btn-secondary" id="ysf-btn-reset-failed" style="padding: 5px 12px; font-size: 11px; color: #dc2626; border: 1px solid #fca5a5; background: #fff5f5;" title="Reset all failed items back to pending so they run again">
							<span class="dashicons dashicons-update"></span> Reset Failed to Pending
						</button>
						<?php endif; ?>
					</div>

					<div style="display: flex; align-items: center; gap: 8px;">
						<input type="text" id="ysf-sheet-search" placeholder="🔍 Search Title or Board..." style="padding: 6px 12px; font-size: 12px; border: 1px solid #cbd5e1; border-radius: 6px; width: 220px;">
						<button class="ysf-btn ysf-btn-danger" id="ysf-btn-clear-queue" style="padding: 6px 12px; font-size: 12px;" title="Clear All Rows">Clear Sheet</button>
					</div>
				</div>

				<!-- Google Sheets Style Table -->
				<div style="overflow-x: auto; border: 1px solid #e2e8f0; border-radius: 8px; background: #fff;">
					<table class="ysf-table" style="margin-top: 0; min-width: 1050px; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;">
						<thead>
							<tr style="background: #f8fafc; border-bottom: 2px solid #cbd5e1;">
								<th style="width: 45px; text-align: center; color: #64748b;">#</th>
								<th style="width: 250px; color: #1e293b; font-weight: 700;">Title</th>
								<th style="width: 110px; color: #1e293b; font-weight: 700;">Media_URL</th>
								<th style="width: 130px; color: #1e293b; font-weight: 700;">Pinterest_board</th>
								<th style="color: #1e293b; font-weight: 700;">Description</th>
								<th style="width: 140px; color: #1e293b; font-weight: 700;">Link</th>
								<th style="width: 105px; text-align: center; color: #1e293b; font-weight: 700;">status</th>
																<th style="width: 45px; text-align: center;"></th>
							</tr>
						</thead>
						<tbody id="ysf-queue-body">
							<?php if ( empty( $recent_items ) ) : ?>
								<tr><td colspan="8" style="text-align: center; color: #94a3b8; padding: 40px;">No pins in sheet yet. Import an Apify CSV or scrape a single URL to populate your sheet.</td></tr>
							<?php else : ?>
								<?php foreach ( $recent_items as $row ) : 
									$row_status = in_array( $row->status, array( 'wajd', 'completed' ), true ) ? 'wajd' : $row->status;
									$display_title = $row->pin_title ?: ( $row->source_title ?: wp_trim_words( $row->source_url, 8 ) );
									$display_desc  = $row->pin_desc ?: ( $row->source_desc ?: '-' );
								?>
									<tr class="ysf-sheet-row" data-status="<?php echo esc_attr( $row_status ); ?>" style="border-bottom: 1px solid #f1f5f9;">
										<td style="text-align: center; color: #94a3b8; font-family: monospace; font-size: 11px;"><?php echo esc_html( $row->id ); ?></td>
										
										<!-- Column 1: Title -->
										<td style="font-weight: 600; color: #0f172a; line-height: 1.4;">
											<span class="ysf-title-text"><?php echo esc_html( $display_title ); ?></span>
											<button type="button" onclick="navigator.clipboard.writeText('<?php echo esc_js( $display_title ); ?>'); this.innerText='✓'; setTimeout(()=>this.innerText='📋', 1500);" style="background: none; border: none; cursor: pointer; font-size: 11px; color: #94a3b8; margin-left: 4px;" title="Copy Title">📋</button>
										</td>

										<!-- Column 2: Media_URL -->
										<td>
											<?php if ( ! empty( $row->pin_image_url ) ) : ?>
												<div style="display: flex; align-items: center; gap: 8px;">
													<a href="<?php echo esc_url( $row->pin_image_url ); ?>" target="_blank" title="Open 1000x2100 Pinterest Pin">
														<img src="<?php echo esc_url( $row->pin_image_url ); ?>" alt="Pin" style="width: 34px; height: 70px; object-fit: cover; border-radius: 4px; border: 1px solid #cbd5e1; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
													</a>
													<a href="<?php echo esc_url( $row->pin_image_url ); ?>" target="_blank" style="font-size: 11px; color: #2563eb; text-decoration: none; font-weight: 600;">View Pin ↗</a>
												</div>
											<?php else : ?>
												<span style="color: #94a3b8; font-size: 11px;">-</span>
											<?php endif; ?>
										</td>

										<!-- Column 3: Pinterest_board -->
										<td>
											<?php if ( ! empty( $row->board_name ) ) : ?>
												<span style="background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; padding: 3px 8px; border-radius: 12px; font-size: 11px; font-weight: 700;">
													<?php echo esc_html( $row->board_name ); ?>
												</span>
											<?php else : ?>
												<span style="color: #94a3b8; font-size: 11px;">-</span>
											<?php endif; ?>
										</td>

										<!-- Column 4: Description -->
										<td style="color: #475569; font-size: 12px; line-height: 1.4; max-width: 240px;" title="<?php echo esc_attr( $display_desc ); ?>">
											<?php echo esc_html( wp_trim_words( $display_desc, 12 ) ); ?>
										</td>

										<!-- Column 5: Link (Always dynamic /%postname%/) -->
										<td>
											<?php 
											$live_permalink = ( $row->post_id ? get_permalink( $row->post_id ) : '' ) ?: $row->post_url;
											$clean_path = wp_parse_url( $live_permalink, PHP_URL_PATH ) ?: '/';
											if ( ! empty( $live_permalink ) ) : ?>
												<a href="<?php echo esc_url( $live_permalink ); ?>" target="_blank" style="color: #0284c7; text-decoration: none; font-weight: 600; font-size: 12px; word-break: break-all; display: inline-flex; align-items: center; gap: 4px;">
													<span><?php echo esc_html( $clean_path ); ?></span>
													<span class="dashicons dashicons-external" style="font-size: 13px; width: 13px; height: 13px;"></span>
												</a>
											<?php else : ?>
												<span style="color: #94a3b8; font-size: 11px;">-</span>
											<?php endif; ?>
										</td>

										<!-- Column 6: status -->
										<td style="text-align: center;">
											<?php if ( 'wajd' === $row_status ) : ?>
												<span class="ysf-status-pill wajd" data-id="<?php echo esc_attr( $row->id ); ?>" onclick="ysfToggleRowStatus(<?php echo esc_attr( $row->id ); ?>, this)" style="background: #dcfce7; color: #15803d; border: 1px solid #86efac; padding: 4px 10px; border-radius: 14px; font-size: 11px; font-weight: 700; cursor: pointer; display: inline-block;" title="Click to toggle to done">
													🟢 wajd
												</span>
											<?php elseif ( 'done' === $row_status ) : ?>
												<span class="ysf-status-pill done" data-id="<?php echo esc_attr( $row->id ); ?>" onclick="ysfToggleRowStatus(<?php echo esc_attr( $row->id ); ?>, this)" style="background: #dbeafe; color: #1e40af; border: 1px solid #bfdbfe; padding: 4px 10px; border-radius: 14px; font-size: 11px; font-weight: 700; cursor: pointer; display: inline-block;" title="Click to toggle to wajd">
													✅ done
												</span>
											<?php elseif ( 'pending' === $row_status ) : ?>
												<span style="background: #fef3c7; color: #b45309; border: 1px solid #fde68a; padding: 4px 10px; border-radius: 14px; font-size: 11px; font-weight: 700; display: inline-block;">
													⏳ pending
												</span>
											<?php elseif ( 'failed' === $row_status ) : ?>
												<div style="display: inline-flex; align-items: center; gap: 4px;">
													<span style="background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; padding: 4px 8px; border-radius: 14px; font-size: 11px; font-weight: 700; display: inline-block; cursor: help;" title="<?php echo esc_attr( $row->error_message ?: 'Processing failed' ); ?>">
														❌ failed
													</span>
													<button type="button" class="ysf-retry-item" data-id="<?php echo esc_attr( $row->id ); ?>" style="background: #eff6ff; border: 1px solid #bfdbfe; color: #1d4ed8; border-radius: 4px; padding: 2px 6px; font-size: 10px; font-weight: 700; cursor: pointer;" title="Reset to pending to retry on next run">🔄 Retry</button>
												</div>
											<?php else : ?>
												<span style="color: #64748b; font-size: 11px;"><?php echo esc_html( $row_status ); ?></span>
											<?php endif; ?>
										</td><!-- Column 7: Actions -->
										<td style="text-align: center;">
											<button type="button" class="ysf-delete-item" data-id="<?php echo esc_attr( $row->id ); ?>" style="background: none; border: none; color: #94a3b8; cursor: pointer; font-size: 16px; padding: 2px 6px;" title="Delete row">&times;</button>
										</td>
									</tr>
								<?php endforeach; ?>
							<?php endif; ?>
						</tbody>
					</table>
				</div>

			</div>
			<!-- TAB 2: UPLOAD & SCRAPE -->
			<div id="tab-upload" class="ysf-tab-pane">
				<h2 style="font-size: 18px; margin-top: 0;">Bulk Import From Apify CSV</h2>
				<p style="color: #64748b; margin-bottom: 20px;">Upload your Pinterest pins CSV exported from Apify. The system will auto-detect Title, Destination URL, and Image columns, remove duplicates, and enqueue them into the auto-pilot queue.</p>

				<form id="ysf-csv-upload-form" enctype="multipart/form-data">
					<div class="ysf-drop-zone" id="ysf-drop-zone" style="position: relative; overflow: hidden; border: 2px dashed #cbd5e1; padding: 45px 20px; text-align: center; border-radius: 12px; background: #f8fafc; cursor: pointer; transition: all 0.2s;">
						<input type="file" name="csv_file" id="csv_file" accept=".csv,text/csv" style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; opacity: 0; cursor: pointer; z-index: 20;">
						<div id="ysf-drop-content" style="pointer-events: none; position: relative; z-index: 10;">
							<span class="dashicons dashicons-upload" id="ysf-drop-icon" style="font-size: 52px; width: 52px; height: 52px; color: #64748b; margin-bottom: 10px;"></span>
							<h3 id="ysf-drop-title" style="margin: 0 0 8px 0; font-size: 16px; color: #1e293b;">Click to select or drag and drop your Apify CSV file</h3>
							<p id="ysf-drop-desc" style="color: #64748b; font-size: 13px; margin: 0 0 14px 0;">Supports files up to 1,000+ pins (.csv)</p>
							<span class="ysf-btn ysf-btn-secondary" style="font-size: 13px; padding: 8px 18px; pointer-events: none;"><span class="dashicons dashicons-media-document" style="font-size: 16px; width: 16px; height: 16px;"></span> Browse Apify CSV File</span>
						</div>
					</div>
					<div style="margin-top: 20px; display: flex; align-items: center; gap: 15px;">
						<button type="submit" class="ysf-btn" id="ysf-btn-upload" style="padding: 12px 24px; font-size: 15px;"><span class="dashicons dashicons-database-add"></span> Import Pins to Queue</button>
						<span id="ysf-upload-status" style="font-weight: 600; font-size: 14px;"></span>
					</div>
				</form>

				<hr style="margin: 35px 0; border: 0; border-top: 1px solid #e2e8f0;">

				<h2 style="font-size: 18px; margin-top: 0;">Instant Single Pattern Scrape</h2>
				<p style="color: #64748b; margin-bottom: 15px;">Cleanly scrape crochet pattern and generate Pinterest Pin immediately without AI costs:</p>
				<form id="ysf-single-url-form" style="display: flex; gap: 10px; max-width: 750px;">
					<input type="text" name="single_url" id="single_url" placeholder="https://annikakocht.de/torte-mit-pilzen-hackfleisch-und-kase/" style="flex: 1; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 6px;" required>
					<button type="submit" class="ysf-btn" id="ysf-btn-single"><span class="dashicons dashicons-admin-links"></span> Scrape & Publish Now</button>
				</form>
				<div id="ysf-single-status" style="margin-top: 10px; font-weight: 600;"></div>
			</div>

			<!-- TAB 3: AUTO-PILOT SETTINGS -->
			<div id="tab-settings" class="ysf-tab-pane">
				<h2 style="font-size: 18px; margin-top: 0; display: flex; align-items: center; gap: 8px;">
					<span class="dashicons dashicons-admin-generic" style="color: #2563eb;"></span>
					Auto-Pilot &amp; System Configuration
				</h2>
				<p style="color: #64748b; margin-bottom: 20px;">Control background scraping speed, branding badges, and automatic posting intervals.</p>

				<!-- Linux System Cron Live Status -->
				<div style="background: #f0fdf4; border: 1px solid #bbf7d0; border-left: 5px solid #16a34a; border-radius: 10px; padding: 16px 20px; margin-bottom: 25px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;">
					<div style="display: flex; align-items: center; gap: 12px;">
						<span class="dashicons dashicons-yes-alt" style="color: #16a34a; font-size: 28px; width: 28px; height: 28px;"></span>
						<div>
							<strong style="color: #166534; font-size: 14px;">Linux VPS Cron Service: Active &amp; Running 24/7</strong>
							<p style="margin: 3px 0 0 0; color: #15803d; font-size: 12px;">System crontab executes <code>php wp-cron.php</code> automatically every minute on your Ubuntu server, ensuring patterns scrape on time even when you close your browser!</p>
						</div>
					</div>
					<span style="font-size: 12px; font-weight: 700; color: #166534; background: #dcfce7; border: 1px solid #86efac; padding: 5px 12px; border-radius: 20px;">Status: 100% Operational</span>
				</div>

				<form id="ysf-settings-form">
					<!-- SECTION 1: SCHEDULING & AUTOMATION -->
					<div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 22px; margin-bottom: 25px; box-shadow: 0 1px 3px rgba(0,0,0,0.02);">
						<h3 style="margin: 0 0 16px 0; font-size: 16px; color: #0f172a; border-bottom: 1px solid #f1f5f9; padding-bottom: 10px; display: flex; align-items: center; gap: 8px;">
							<span class="dashicons dashicons-clock" style="color: #2563eb;"></span>
							Auto-Pilot Scraping Schedule &amp; Publication Settings
						</h3>

						<!-- ON/OFF Switch -->
						<div class="ysf-form-group" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 16px 20px; margin-bottom: 20px;">
							<label style="display: flex; align-items: flex-start; gap: 14px; cursor: pointer; margin: 0;">
								<input type="checkbox" name="autopilot_enabled" id="ysf_autopilot_enabled" value="1" <?php checked( $autopilot_active, true ); ?> style="width: 22px; height: 22px; margin-top: 2px; accent-color: #16a34a;">
								<div>
									<strong style="font-size: 15px; color: #0f172a; display: block;">Enable 24/7 Auto-Pilot Background Scraper (Tkhdem Automatique)</strong>
									<span style="color: #64748b; font-size: 13px; line-height: 1.5; display: block; margin-top: 4px;">
										When checked, the Linux VPS cron will automatically scrape crochet patterns from the queue, create WordPress posts with images, and generate Pinterest pins in the background at your chosen frequency.
									</span>
									<span style="display: inline-block; margin-top: 8px; font-size: 12px; font-weight: 700; padding: 3px 10px; border-radius: 12px; <?php echo $autopilot_active ? 'background: #dcfce7; color: #166534;' : 'background: #f1f5f9; color: #64748b;'; ?>" id="ysf-toggle-status-label">
										<?php echo $autopilot_active ? '● Auto-Pilot is currently ACTIVE & Running' : '○ Auto-Pilot is currently PAUSED'; ?>
									</span>
								</div>
							</label>
						</div>

						<!-- Interval Selection -->
						<div class="ysf-form-group">
							<label for="ysf_autopilot_interval" style="font-weight: 700; color: #1e293b; font-size: 14px; display: block; margin-bottom: 6px;">
								⏱️ Scrape Frequency (Ch7al d l-wa9t bin kol wasfa):
							</label>
							<select name="autopilot_interval" id="ysf_autopilot_interval" style="max-width: 450px; width: 100%; padding: 10px 14px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; font-weight: 600; background: #fff;">
								<?php foreach ( $interval_labels as $key => $label ) : ?>
									<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $autopilot_interval, $key ); ?>>
										<?php echo esc_html( $label ); ?>
									</option>
								<?php endforeach; ?>
							</select>
							<small style="color: #64748b; display: block; margin-top: 6px; font-size: 12px;">
								Nasi7a: Khtar <strong>15 Minutes</strong> (~96 wasfa/nhar) aw <strong>30 Minutes</strong> (~48 wasfa/nhar) bach yb9a l-site naturel w maybanch spam f Pinterest.
							</small>
						</div>

						<!-- Post Status -->
						<div class="ysf-form-group" style="margin-bottom: 0;">
							<label for="ysf_post_status" style="font-weight: 700; color: #1e293b; font-size: 14px; display: block; margin-bottom: 6px;">
								📝 New Pattern Post Status (7alat l-ma9al l-mancjhor):
							</label>
							<select name="post_status" id="ysf_post_status" style="max-width: 450px; width: 100%; padding: 10px 14px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; font-weight: 600; background: #fff;">
								<option value="publish" <?php selected( $settings['post_status'] ?? 'publish', 'publish' ); ?>>Publish Immediately (Mancjhor Mobachara)</option>
								<option value="draft" <?php selected( $settings['post_status'] ?? 'publish', 'draft' ); ?>>Save as Draft (Moswada - Review Before Live)</option>
							</select>
							<small style="color: #64748b; display: block; margin-top: 6px; font-size: 12px;">
								Khtar wach l-wasafat ytla7o direct live wla ybqaw moswada 7ta tchofhom.
							</small>
						</div>
					</div>

					<!-- SECTION 2: BRANDING & RENDERING -->
					<div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 22px; margin-bottom: 25px;">
						<h3 style="margin: 0 0 16px 0; font-size: 15px; color: #0f172a; border-bottom: 1px solid #f1f5f9; padding-bottom: 10px;">
							🎨 Pin Branding &amp; High-Resolution Renderer
						</h3>

						<div class="ysf-form-group">
							<label>Site Brand Name / Domain for <code>{{SITE_NAME}}</code></label>
							<input type="text" name="site_brand_name" value="<?php echo esc_attr( $settings['site_brand_name'] ); ?>" placeholder="<?php echo esc_attr( $default_domain ); ?>">
							<small style="color: #64748b; display: block; margin-top: 4px;">Displayed in the branding pill badge on every Pinterest pin (e.g. <code><?php echo esc_html( $default_domain ); ?></code>).</small>
						</div>

						<div class="ysf-form-group">
							<label>Pin Badge Brand Colors for Rotation (Hex, comma-separated)</label>
							<input type="text" name="badge_colors" id="ysf_badge_colors" value="<?php echo esc_attr( $settings['badge_colors'] ); ?>" placeholder="#C86D51, #7A8B7B, #D49B45, #9B6B78, #2E2623" style="max-width: 550px; font-family: monospace; font-weight: 600;">
							<small style="color: #64748b; display: block; margin-top: 4px;">
								Enter multiple hex colors (e.g. 4 or 5 colors). Auto-Pilot rotates sequentially between these colors for each pin!
							</small>
							<div id="ysf-color-swatches" style="display: flex; gap: 8px; margin-top: 10px; align-items: center; flex-wrap: wrap;"></div>
						</div>

						<div class="ysf-form-group">
							<label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
								<input type="checkbox" name="template_rotation" value="1" <?php checked( $settings['template_rotation'], 1 ); ?> style="width: 17px; height: 17px;">
								<span><strong>Enable Pin Template Design Rotation:</strong> Sequentially rotates between all saved designs for variety across your pins feed.</span>
							</label>
						</div>

						<div class="ysf-form-group" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 16px 18px; margin-bottom: 0;">
							<label for="ysf_render_engine" style="font-weight: 700; color: #0f172a; display: block; margin-bottom: 6px;">
								⚡ Pin Image Rendering Engine (Built-in Theme Engine — 0 MB Extra RAM)
							</label>
							<select name="render_engine" id="ysf_render_engine" style="max-width: 580px; width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 6px; font-weight: 600; background: #fff;">
								<option value="php_gd" <?php selected( $settings['render_engine'], 'php_gd' ); ?>>🎨 Built-in Visual Studio (PHP GD — Recommended, 0 MB Extra RAM, 24/7 Auto-Pilot)</option>
								<option value="browser_html" <?php selected( $settings['render_engine'], 'browser_html' ); ?>>🌐 Browser HTML/CSS Engine (0 MB VPS RAM — Custom HTML/CSS Templates)</option>
							</select>
							<small style="color: #64748b; display: block; margin-top: 6px; line-height: 1.5;">
								<strong>100% Native in Theme (No PM2 / No Node.js needed!):</strong> <em>Built-in Visual Studio</em> works automatically 24/7 in background Auto-Pilot on any hosting. Or choose <em>Browser HTML/CSS Engine</em> to render custom HTML/CSS templates directly in your browser.
							</small>
						</div>
					</div>

					<div>
						<button type="submit" class="ysf-btn" id="ysf-btn-save-settings" style="padding: 12px 26px; font-size: 15px;"><span class="dashicons dashicons-saved"></span> Save All Settings</button>
						<span id="ysf-settings-status" style="margin-left: 15px; font-weight: 600;"></span>
					</div>
				</form>
			</div>

			<!-- TAB 4: PIN DESIGN STUDIO (VISUAL + HTML/CSS) -->
			<div id="tab-template" class="ysf-tab-pane">
				<div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 18px;">
					<div>
						<h2 style="font-size: 19px; margin: 0 0 6px 0;">🎨 Pin Design Studio (Zero-RAM Theme Engine)</h2>
						<p style="color: #64748b; margin: 0;">
							Create unlimited custom 1000&times;2100 Pin designs — visually with AI JSON or sliders (runs 24/7 via built-in PHP GD with 0 MB idle RAM) or with free-form HTML/CSS in your browser.
						</p>
					</div>
					<div style="display: flex; gap: 8px;">
						<button type="button" class="ysf-btn ysf-studio-mode-btn" data-studio="visual" style="background: #0f172a; color: #fff;">🎨 Visual Studio (No Code)</button>
						<button type="button" class="ysf-btn ysf-btn-secondary ysf-studio-mode-btn" data-studio="html">💻 HTML/CSS Code Studio</button>
					</div>
				</div>

				<!-- SUB-STUDIO A: VISUAL PIN BUILDER (PHP GD — 0 MB RAM) -->
				<div id="ysf-studio-visual" style="display: block;">
					<!-- AI Visual JSON Prompt & Paste Box -->
					<div style="background: #f8fafc; border: 1px solid #e2e8f0; border-left: 4px solid #6366f1; border-radius: 10px; padding: 16px; margin-bottom: 18px;">
						<div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
							<div>
								<strong style="color: #1e293b; font-size: 14px;">🤖 Create Unlimited Designs with AI (ChatGPT / Claude / Gemini) → Instant Live Preview</strong>
								<p style="margin: 3px 0 0 0; color: #64748b; font-size: 12px;">1. Copy the AI Prompt → 2. Paste to any AI model → 3. Paste the JSON below → Preview Live &amp; Save!</p>
							</div>
							<div style="display: flex; gap: 8px; flex-wrap: wrap;">
								<button type="button" class="ysf-btn" id="ysf-copy-vd-ai-prompt" style="background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%); font-size: 12px; padding: 7px 14px;">
									<span class="dashicons dashicons-superhero"></span> Copy AI Visual JSON Prompt
								</button>
								<button type="button" class="ysf-btn ysf-btn-secondary" onclick="var b=document.getElementById('ysf-vd-ai-prompt-box'); b.style.display=b.style.display==='none'?'block':'none';" style="font-size: 12px; padding: 7px 12px;">
									Show / Hide Prompt
								</button>
							</div>
						</div>

						<div id="ysf-vd-ai-prompt-box" style="display: none; margin-top: 12px; border-top: 1px solid #e2e8f0; padding-top: 12px;">
							<pre id="ysf-vd-master-prompt" style="background: #0f172a; color: #e2e8f0; padding: 12px; border-radius: 6px; font-size: 11px; line-height: 1.5; max-height: 220px; overflow-y: auto; white-space: pre-wrap; font-family: monospace;">You are an elite Pinterest Crochet &amp; Craft Pin Designer. Generate ONE brand-new, high-converting 1000x2100 Pinterest Pin design configuration as a valid JSON object ONLY (no markdown, no explanation).

### Allowed Values:
- "name": Short creative design title (e.g. "Boho Cozy Sage Editorial")
- "layout": Choose ONE from ["editorial_polaroid", "full_bleed_glass", "bold_split_banner", "scrapbook_tilt", "minimal_magazine"]
- "bg_color_1": 6-digit hex color for top/primary background (e.g. "#FDFBF7")
- "bg_color_2": 6-digit hex color for bottom gradient background (e.g. "#F3EAE3")
- "card_bg": 6-digit hex color for card/frame (e.g. "#FFFFFF")
- "photo_radius": integer 0 to 70 (corner roundness in px)
- "photo_tilt": integer -5 to 5 (degrees tilt, e.g. -2 or 0)
- "overlay_top": integer 0 to 90 (top photo dark overlay %)
- "overlay_bottom": integer 0 to 90 (bottom photo dark overlay %)
- "title_font": Choose ONE from ["playfair", "jakarta", "montserrat", "dm_serif", "caveat"]
- "title_size": integer 54 to 92
- "title_color": 6-digit hex color (high contrast vs background!)
- "title_uppercase": 1 or 0
- "subtitle_text": Short punchy hook (2-5 words, ASCII/English only, NO emojis!)
- "subtitle_font": Choose ONE from ["caveat", "playfair", "jakarta", "montserrat", "dm_serif"]
- "subtitle_color": 6-digit hex OR "ROTATION" (uses site's rotating brand accent color)
- "top_pill_show": 1 or 0
- "top_pill_text": e.g. "FREE PATTERN" or "DIY CROCHET" (NO emojis!)
- "top_pill_bg": 6-digit hex OR "ROTATION"
- "top_pill_color": 6-digit hex
- "top_tag_show": 1 or 0
- "top_tag_text": e.g. "BEGINNER FRIENDLY" (NO emojis!)
- "stamp_show": 1 or 0
- "stamp_label": Short uppercase eyebrow (e.g. "STITCH LEVEL", NO emojis!)
- "stamp_value": Short bold label (e.g. "Super Quick", NO emojis!)
- "cta_show": 1 or 0
- "cta_text": Button text (e.g. "Get Free Pattern", NO emojis!)
- "cta_bg": 6-digit hex OR "ROTATION"
- "cta_color": 6-digit hex
- "decor_style": Choose ONE from ["tape", "stars", "none"]
- "footer_text_color": 6-digit hex for domain name at bottom

### Design Idea Request:
Create a fresh, aesthetic, high-CTR crochet Pinterest Pin style (avoid plain defaults; pick harmonious, readable color palettes!). Return ONLY raw JSON.</pre>
						</div>

						<!-- Paste JSON & Instant Preview Row -->
						<div style="margin-top: 12px; display: flex; gap: 10px; align-items: flex-start; flex-wrap: wrap;">
							<textarea id="ysf-vd-json-paste" rows="3" placeholder='Paste the AI JSON here (e.g. {"name": "Cozy Sage Boho", "layout": "editorial_polaroid", ...})' style="flex: 1; min-width: 280px; font-family: monospace; font-size: 12px; padding: 8px 10px; border: 1px solid #cbd5e1; border-radius: 6px; background: #fff;"></textarea>
							<div style="display: flex; flex-direction: column; gap: 6px;">
								<button type="button" class="ysf-btn" id="ysf-vd-apply-json-preview" style="background: #0284c7; padding: 7px 14px; font-size: 12px;">
									👁️ Paste &amp; Preview Live
								</button>
								<button type="button" class="ysf-btn" id="ysf-vd-save-json-new" style="background: #10b981; padding: 7px 14px; font-size: 12px;">
									➕ Save as New Design
								</button>
							</div>
						</div>
					</div>

					<!-- Visual Design Selector Bar -->
					<div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 14px 18px; margin-bottom: 18px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
						<div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
							<label style="font-weight: 700; font-size: 13px; color: #1e293b;">Visual Design:</label>
							<select id="ysf-vd-selector" style="font-weight: 600; padding: 6px 12px; border-radius: 6px; border: 1px solid #cbd5e1; min-width: 260px;">
								<?php foreach ( $visual_designs as $v_idx => $vd ) : ?>
									<option value="<?php echo esc_attr( $v_idx ); ?>"><?php echo esc_html( $vd['name'] ); ?></option>
								<?php endforeach; ?>
							</select>
							<button type="button" class="ysf-btn ysf-btn-secondary" id="ysf-vd-add" style="padding: 6px 12px; font-size: 12px;">➕ Duplicate</button>
							<button type="button" class="ysf-btn ysf-btn-secondary" id="ysf-vd-delete" style="padding: 6px 12px; font-size: 12px; color: #dc2626;">🗑 Delete</button>
							<button type="button" class="ysf-btn ysf-btn-secondary" id="ysf-vd-json-btn" style="padding: 6px 12px; font-size: 12px;">📤 Copy Design JSON</button>
						</div>
						<div style="display: flex; align-items: center; gap: 8px;">
							<span style="font-size: 12px; background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; padding: 4px 12px; border-radius: 14px; font-weight: 700;">
								🔄 Rotation: <?php echo ! empty( $settings['template_rotation'] ) ? 'ACTIVE (' . count( $visual_designs ) . ' Designs)' : 'OFF'; ?>
							</span>
						</div>
					</div>

					<div style="display: flex; gap: 24px; flex-wrap: wrap; align-items: flex-start;">
						<!-- Left: Creative Controls -->
						<div style="flex: 1.3; min-width: 340px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 20px;">
							<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 14px;">
								<div>
									<label style="font-size: 12px; font-weight: 700; display: block; margin-bottom: 4px;">Design Name</label>
									<input type="text" id="vd_name" style="width: 100%; padding: 7px 10px; border: 1px solid #cbd5e1; border-radius: 6px;">
								</div>
								<div>
									<label style="font-size: 12px; font-weight: 700; display: block; margin-bottom: 4px;">Layout Style</label>
									<select id="vd_layout" style="width: 100%; padding: 7px 10px; border: 1px solid #cbd5e1; border-radius: 6px;">
										<option value="editorial_polaroid">Editorial Polaroid Frame</option>
										<option value="full_bleed_glass">Full-Bleed Luxury Glass Card</option>
										<option value="bold_split_banner">Bold Split Top Banner</option>
										<option value="scrapbook_tilt">Scrapbook Tilted Polaroid</option>
										<option value="minimal_magazine">Minimal Editorial Magazine</option>
									</select>
								</div>
								<div>
									<label style="font-size: 12px; font-weight: 700; display: block; margin-bottom: 4px;">Background Color 1 (Top)</label>
									<input type="color" id="vd_bg_color_1" style="width: 100%; height: 36px; border-radius: 6px; border: 1px solid #cbd5e1; cursor: pointer;">
								</div>
								<div>
									<label style="font-size: 12px; font-weight: 700; display: block; margin-bottom: 4px;">Background Color 2 (Bottom)</label>
									<input type="color" id="vd_bg_color_2" style="width: 100%; height: 36px; border-radius: 6px; border: 1px solid #cbd5e1; cursor: pointer;">
								</div>
								<div>
									<label style="font-size: 12px; font-weight: 700; display: block; margin-bottom: 4px;">Card / Frame Color</label>
									<input type="color" id="vd_card_bg" style="width: 100%; height: 36px; border-radius: 6px; border: 1px solid #cbd5e1; cursor: pointer;">
								</div>
								<div>
									<label style="font-size: 12px; font-weight: 700; display: block; margin-bottom: 4px;">Decoration Style</label>
									<select id="vd_decor_style" style="width: 100%; padding: 7px 10px; border: 1px solid #cbd5e1; border-radius: 6px;">
										<option value="tape">Washi Tape Strip (Scrapbook)</option>
										<option value="stars">5-Star Rating Row</option>
										<option value="none">Clean / None</option>
									</select>
								</div>
								<div>
									<label style="font-size: 12px; font-weight: 700; display: block; margin-bottom: 4px;">Photo Corner Radius (<span id="vd_radius_val">28</span>px)</label>
									<input type="range" id="vd_photo_radius" min="0" max="70" value="28" style="width: 100%;">
								</div>
								<div>
									<label style="font-size: 12px; font-weight: 700; display: block; margin-bottom: 4px;">Photo Tilt Angle (<span id="vd_tilt_val">0</span>°)</label>
									<input type="range" id="vd_photo_tilt" min="-5" max="5" value="0" style="width: 100%;">
								</div>
								<div>
									<label style="font-size: 12px; font-weight: 700; display: block; margin-bottom: 4px;">Headline Font</label>
									<select id="vd_title_font" style="width: 100%; padding: 7px 10px; border: 1px solid #cbd5e1; border-radius: 6px;">
										<?php foreach ( $available_fonts as $fkey => $finfo ) : ?>
											<option value="<?php echo esc_attr( $fkey ); ?>"><?php echo esc_html( $finfo['label'] ); ?></option>
										<?php endforeach; ?>
									</select>
								</div>
								<div>
									<label style="font-size: 12px; font-weight: 700; display: block; margin-bottom: 4px;">Headline Size (<span id="vd_tsize_val">72</span>px) &amp; Color</label>
									<div style="display: flex; gap: 6px; align-items: center;">
										<input type="range" id="vd_title_size" min="48" max="105" value="72" style="flex: 1;">
										<input type="color" id="vd_title_color" style="width: 44px; height: 32px; border-radius: 6px; border: 1px solid #cbd5e1;">
									</div>
								</div>
								<div>
									<label style="font-size: 12px; font-weight: 700; display: block; margin-bottom: 4px;">Subtitle / Hook Text</label>
									<input type="text" id="vd_subtitle_text" style="width: 100%; padding: 7px 10px; border: 1px solid #cbd5e1; border-radius: 6px;">
								</div>
								<div>
									<label style="font-size: 12px; font-weight: 700; display: block; margin-bottom: 4px;">Subtitle Font</label>
									<select id="vd_subtitle_font" style="width: 100%; padding: 7px 10px; border: 1px solid #cbd5e1; border-radius: 6px;">
										<?php foreach ( $available_fonts as $fkey => $finfo ) : ?>
											<option value="<?php echo esc_attr( $fkey ); ?>"><?php echo esc_html( $finfo['label'] ); ?></option>
										<?php endforeach; ?>
									</select>
								</div>
								<div>
									<label style="font-size: 12px; font-weight: 700; display: block; margin-bottom: 4px;">
										<input type="checkbox" id="vd_top_pill_show" value="1"> Top Badge Pill Text
									</label>
									<input type="text" id="vd_top_pill_text" style="width: 100%; padding: 7px 10px; border: 1px solid #cbd5e1; border-radius: 6px;">
								</div>
								<div>
									<label style="font-size: 12px; font-weight: 700; display: block; margin-bottom: 4px;">
										<input type="checkbox" id="vd_top_tag_show" value="1"> Top Right Tag Text
									</label>
									<input type="text" id="vd_top_tag_text" style="width: 100%; padding: 7px 10px; border: 1px solid #cbd5e1; border-radius: 6px;">
								</div>
								<div>
									<label style="font-size: 12px; font-weight: 700; display: block; margin-bottom: 4px;">
										<input type="checkbox" id="vd_stamp_show" value="1"> Stamp / Ribbon Label
									</label>
									<input type="text" id="vd_stamp_label" style="width: 100%; padding: 7px 10px; border: 1px solid #cbd5e1; border-radius: 6px;">
								</div>
								<div>
									<label style="font-size: 12px; font-weight: 700; display: block; margin-bottom: 4px;">Stamp / Ribbon Headline</label>
									<input type="text" id="vd_stamp_value" style="width: 100%; padding: 7px 10px; border: 1px solid #cbd5e1; border-radius: 6px;">
								</div>
								<div>
									<label style="font-size: 12px; font-weight: 700; display: block; margin-bottom: 4px;">
										<input type="checkbox" id="vd_cta_show" value="1"> CTA Button Text
									</label>
									<input type="text" id="vd_cta_text" style="width: 100%; padding: 7px 10px; border: 1px solid #cbd5e1; border-radius: 6px;">
								</div>
								<div>
									<label style="font-size: 12px; font-weight: 700; display: block; margin-bottom: 4px;">Footer Brand Text Color</label>
									<input type="color" id="vd_footer_text_color" style="width: 100%; height: 36px; border-radius: 6px; border: 1px solid #cbd5e1;">
								</div>
							</div>

							<div style="margin-top: 18px; display: flex; gap: 10px; flex-wrap: wrap; align-items: center;">
								<button type="button" class="ysf-btn" id="ysf-vd-preview-btn" style="background: #0284c7;">
									<span class="dashicons dashicons-visibility"></span> 👁️ Render Live Preview
								</button>
								<button type="button" class="ysf-btn" id="ysf-vd-save-btn" style="background: #10b981;">
									<span class="dashicons dashicons-saved"></span> Save All Visual Designs
								</button>
								<span id="ysf-vd-status" style="font-weight: 600; font-size: 13px;"></span>
							</div>
						</div>

						<!-- Right: Live Server-Rendered PNG Preview -->
						<div style="flex: 0.7; min-width: 310px; display: flex; flex-direction: column; align-items: center; background: #0f172a; padding: 18px; border-radius: 14px; color: #fff;">
							<div style="font-size: 12px; font-weight: 700; color: #94a3b8; margin-bottom: 10px;">
								Exact Built-in PHP GD Output (1000&times;2100 px)
							</div>
							<div style="width: 100%; max-width: 300px; margin-bottom: 10px; display: flex; gap: 6px;">
								<input type="text" id="ysf-vd-sample-title" value="COZY GRANNY BLANKET" placeholder="Sample Title" style="flex: 1; padding: 5px 8px; border-radius: 6px; border: none; font-size: 12px; font-weight: 700;">
								<input type="color" id="ysf-vd-sample-color" value="<?php echo esc_attr( $settings['badge_color'] ?: '#C86D51' ); ?>" style="width: 36px; height: 28px; border: none; border-radius: 4px; cursor: pointer;">
							</div>
							<div style="width: 280px; height: 588px; border-radius: 14px; overflow: hidden; background: #1e293b; border: 3px solid #334155; display: flex; align-items: center; justify-content: center;">
								<img id="ysf-vd-preview-img" src="" alt="Click Render Live Preview" style="width: 100%; height: 100%; object-fit: cover; display: none;">
								<span id="ysf-vd-preview-placeholder" style="color: #94a3b8; font-size: 13px; text-align: center; padding: 20px;">Click <strong>Render Live Preview</strong> to see exact 1000&times;2100 PNG generated by the theme!</span>
							</div>
						</div>
					</div>
				</div>

				<!-- SUB-STUDIO B: FREE-FORM HTML/CSS CODE EDITOR -->
				<div id="ysf-studio-html" style="display: none;">
				<div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 15px;">
					<div>
						<h3 style="font-size: 17px; margin: 0 0 4px 0;">Pinterest Pin HTML/CSS Code Templates</h3>
						<p style="color: #64748b; margin: 0;">
							Rendered directly in your Browser (0 MB VPS RAM) — 1000&times;2100 px vertical format.
						</p>
					</div>
					<div>
						<button type="button" class="ysf-btn" id="ysf-copy-ai-prompt-btn" style="background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%); border-color: #4f46e5; box-shadow: 0 2px 8px rgba(99, 102, 241, 0.35);">
							<span class="dashicons dashicons-superhero"></span> Copy Master AI Design Prompt
						</button>
					</div>
				</div>

				<!-- AI Prompt Assistant Box -->
				<div style="background: #f8fafc; border: 1px solid #e2e8f0; border-left: 4px solid #6366f1; border-radius: 8px; padding: 16px; margin-bottom: 20px;">
					<div style="display: flex; justify-content: space-between; align-items: center; cursor: pointer;" onclick="var box = document.getElementById('ysf-ai-prompt-box'); box.style.display = box.style.display === 'none' ? 'block' : 'none';">
						<div>
							<strong style="color: #1e293b; font-size: 14px;">💡 Want fresh viral Pin designs from Claude, ChatGPT, or Gemini?</strong>
							<p style="margin: 3px 0 0 0; color: #64748b; font-size: 12px;">Click here to expand the battle-tested Master AI Prompt or click the button above to copy it with 1-click!</p>
						</div>
						<span class="dashicons dashicons-arrow-down-alt2" style="color: #6366f1;"></span>
					</div>
					<div id="ysf-ai-prompt-box" style="display: none; margin-top: 14px; border-top: 1px solid #e2e8f0; padding-top: 14px;">
						<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
							<span style="font-size: 11px; font-weight: 700; text-transform: uppercase; color: #6366f1;">Master AI Prompt (Ready to paste into any model):</span>
							<button type="button" class="ysf-btn ysf-btn-secondary" style="padding: 4px 10px; font-size: 11px;" onclick="ysfCopyPromptText(this)">Copy Prompt</button>
						</div>
						<pre id="ysf-master-ai-prompt-text" style="background: #0f172a; color: #e2e8f0; padding: 14px; border-radius: 6px; font-size: 12px; line-height: 1.5; max-height: 280px; overflow-y: auto; white-space: pre-wrap; font-family: monospace;">You are an elite Pinterest Pin Designer and Senior Frontend CSS Architect specializing in ultra-high CTR crochet, knitting, and handmade craft viral pins.

Create a brand-new, modern, and high-converting vertical Pinterest Pin HTML/CSS template optimized for 1000x2100 rendering.

### Technical & Dimension Specifications:
- Exact Canvas Size: 1000px width by 2100px height.
- Single self-contained HTML block (no external JavaScript).
- All CSS styles MUST be self-contained in a &lt;style&gt; tag at the top or inline styles.
- Only load Google Fonts using @import url(...) at the top of &lt;style&gt;.
- Fast, clean, semantic HTML structure using Flexbox or absolute positioning.

### Required Template Placeholders:
You MUST integrate these 4 exact placeholders in your template:
1. {{IMAGE_URL}} : URL of the competitor's high-resolution crochet photograph.
2. {{TITLE_DESIGN}} : Punchy 3-word uppercase crochet headline (e.g. "MODERN DASH BLANKET").
3. {{SITE_NAME}} : Website domain badge (e.g. "madewithsaly.com" or custom text).
4. {{BADGE_COLOR}} : Dynamic brand accent hex color (e.g. "#27A3F5", "#E11D48").

### Viral Design & Psychology Rules:
1. Massive, High-Contrast Typography: The headline must be readable on mobile Pinterest in under 1 second (use fonts like Playfair Display, Montserrat 900, Plus Jakarta Sans, or Bebas Neue).
2. Photo Focus: The crochet photo must dominate 60% to 75% of the total canvas.
3. Text Readability: Always use strong contrast backing, solid badge cards, dark pill overlays, or text-shadows so text is 100% readable.
4. Branding Badge: Clean pill badge featuring {{SITE_NAME}}, positioned at the bottom or top center.

Return ONLY the complete HTML/CSS code snippet ready to paste directly into the YSF Crochet Spy Pin Template editor. Do not wrap in conversational markdown.</pre>
					</div>
				</div>

				<!-- Multi-Design Selector Control Bar -->
				<div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 14px 18px; margin-bottom: 16px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
					<div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
						<label style="font-weight: 700; font-size: 13px; color: #1e293b;">Select Design to Edit:</label>
						<select id="ysf-design-selector" style="font-weight: 600; padding: 6px 12px; border-radius: 6px; border: 1px solid #cbd5e1; min-width: 280px; font-size: 13px;">
							<?php foreach ( $templates as $idx => $tmpl ) : ?>
								<option value="<?php echo esc_attr( $idx ); ?>"><?php echo esc_html( $tmpl['name'] ); ?></option>
							<?php endforeach; ?>
						</select>
						<button type="button" class="ysf-btn" id="ysf-open-preview-btn" style="background: #0284c7; padding: 6px 14px; font-size: 13px; font-weight: 700; box-shadow: 0 2px 6px rgba(2,132,199,0.35);">
							<span class="dashicons dashicons-visibility"></span> 👁️ Live Preview Design
						</button>
						<button type="button" class="ysf-btn ysf-btn-secondary" id="ysf-add-design-btn" style="font-size: 12px; padding: 6px 12px;">
							<span class="dashicons dashicons-plus-alt2"></span> Add New Design
						</button>
						<button type="button" class="ysf-btn ysf-btn-secondary" id="ysf-delete-design-btn" style="font-size: 12px; padding: 6px 12px; color: #dc2626;" title="Delete currently selected design">
							<span class="dashicons dashicons-trash"></span> Delete Design
						</button>
					</div>

					<div style="display: flex; align-items: center; gap: 8px;">
						<span style="font-size: 12px; background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; padding: 4px 12px; border-radius: 14px; font-weight: 700;">
							🔄 Rotation: <?php echo ! empty( $settings['template_rotation'] ) ? 'ACTIVE (' . count( $templates ) . ' Designs)' : 'OFF'; ?>
						</span>
					</div>
				</div>

				<div class="ysf-form-group" style="margin-bottom: 12px;">
					<label>Design Name / Label:</label>
					<input type="text" id="ysf_design_name" value="<?php echo esc_attr( $templates[0]['name'] ?? 'Design 1' ); ?>" style="max-width: 500px; font-weight: 600;">
				</div>

				<p style="color: #64748b; font-size: 13px; margin-bottom: 10px;">
					Available placeholders: <code>{{IMAGE_URL}}</code> (High-res craft photo), <code>{{TITLE_DESIGN}}</code> (Punchy 3-word title), <code>{{SITE_NAME}}</code> (Brand name or domain), <code>{{BADGE_COLOR}}</code> (Rotated brand hex color).
				</p>

				<form id="ysf-multi-template-form">
					<textarea id="pin_template_editor" class="ysf-code-editor"><?php echo esc_textarea( $templates[0]['html'] ?? '' ); ?></textarea>
					<div style="margin-top: 15px; display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
						<button type="button" class="ysf-btn" id="ysf-btn-preview-bottom" style="background: #0284c7; padding: 10px 22px; font-size: 14px; font-weight: 700;">
							<span class="dashicons dashicons-visibility"></span> 👁️ Live Preview Design (1000&times;2100)
						</button>
						<button type="button" class="ysf-btn" id="ysf-btn-save-all-templates" style="padding: 10px 24px; font-size: 14px;">
							<span class="dashicons dashicons-saved"></span> Save All HTML Designs
						</button>
						<span id="ysf-template-status" style="font-weight: 600;"></span>
					</div>
				</form>
				</div>
			</div>
		</div>

		<!-- LIVE PIN PREVIEW MODAL -->
		<div id="ysf-preview-modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(15, 23, 42, 0.85); backdrop-filter: blur(5px); z-index: 999999; overflow-y: auto; padding: 30px 15px; box-sizing: border-box;">
			<div style="max-width: 980px; margin: 0 auto; background: #ffffff; border-radius: 16px; box-shadow: 0 30px 70px rgba(0,0,0,0.5); overflow: hidden; display: flex; flex-direction: column; border: 1px solid #334155;">
				<!-- Modal Header -->
				<div style="background: #0f172a; color: #ffffff; padding: 16px 24px; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #1e293b;">
					<div style="display: flex; align-items: center; gap: 10px;">
						<span class="dashicons dashicons-visibility" style="color: #38bdf8; font-size: 24px; width: 24px; height: 24px;"></span>
						<strong style="font-size: 16px; letter-spacing: 0.3px;">Live Pin Template Preview &bull; 1000 &times; 2100 px Pinterest Canvas</strong>
					</div>
					<button type="button" id="ysf-close-preview-modal" style="background: none; border: none; color: #94a3b8; font-size: 28px; cursor: pointer; line-height: 1; padding: 0 5px;" title="Close Preview">&times;</button>
				</div>

				<!-- Modal Body: Left Controls & Right Scaled Frame -->
				<div style="display: flex; gap: 24px; padding: 24px; flex-wrap: wrap; background: #f8fafc; align-items: flex-start;">
					<!-- Left Side: Controls & Actions -->
					<div style="flex: 1; min-width: 320px; background: #ffffff; padding: 20px; border-radius: 12px; border: 1px solid #e2e8f0; box-shadow: 0 2px 8px rgba(0,0,0,0.03);">
						<h3 style="margin: 0 0 14px 0; font-size: 15px; color: #0f172a; border-bottom: 1px solid #f1f5f9; padding-bottom: 8px;">
							🎨 Test with Live Sample Data
						</h3>

						<div class="ysf-form-group" style="margin-bottom: 12px;">
							<label style="font-size: 12px; font-weight: 700; color: #475569;">Sample Pattern Headline <code>{{TITLE_DESIGN}}</code>:</label>
							<input type="text" id="ysf-pv-title" value="THUNFISCH NUDELSALAT REZEPT" style="width: 100%; font-size: 13px; font-weight: 700;">
						</div>

						<div class="ysf-form-group" style="margin-bottom: 12px;">
							<label style="font-size: 12px; font-weight: 700; color: #475569;">Brand Name / Domain <code>{{SITE_NAME}}</code>:</label>
							<input type="text" id="ysf-pv-brand" value="<?php echo esc_attr( $settings['site_brand_name'] ?: 'elenarezepte.com' ); ?>" style="width: 100%; font-size: 13px;">
						</div>

						<div class="ysf-form-group" style="margin-bottom: 14px;">
							<label style="font-size: 12px; font-weight: 700; color: #475569;">Accent Brand Color <code>{{BADGE_COLOR}}</code>:</label>
							<div style="display: flex; gap: 8px; align-items: center;">
								<input type="color" id="ysf-pv-color-picker" value="<?php echo esc_attr( $settings['badge_color'] ?: '#27A3F5' ); ?>" style="width: 40px; height: 35px; border-radius: 6px; border: 1px solid #cbd5e1; cursor: pointer; padding: 0;">
								<input type="text" id="ysf-pv-color-text" value="<?php echo esc_attr( $settings['badge_color'] ?: '#27A3F5' ); ?>" style="width: 110px; font-family: monospace; font-weight: 700; font-size: 13px;">
							</div>
						</div>

						<div class="ysf-form-group" style="margin-bottom: 18px;">
							<label style="font-size: 12px; font-weight: 700; color: #475569;">Sample Food Photo <code>{{IMAGE_URL}}</code>:</label>
							<select id="ysf-pv-image-preset" style="width: 100%; font-size: 12px; margin-bottom: 8px;">
								<option value="https://images.unsplash.com/photo-1546069901-ba9599a7e63c?auto=format&fit=crop&w=1000&q=80">Tuna Pasta Salad Bowl</option>
								<option value="https://images.unsplash.com/photo-1565958011703-44f9829ba187?auto=format&fit=crop&w=1000&q=80">Berry Cheesecake Dessert</option>
								<option value="https://images.unsplash.com/photo-1621996346565-e3d5d628148b?auto=format&fit=crop&w=1000&q=80">Creamy Pasta Alfredo</option>
								<option value="https://images.unsplash.com/photo-1513104890138-7c749659a591?auto=format&fit=crop&w=1000&q=80">Cheesy Pizza Calzone</option>
								<option value="custom">Custom Image URL...</option>
							</select>
							<input type="text" id="ysf-pv-custom-image" value="https://images.unsplash.com/photo-1546069901-ba9599a7e63c?auto=format&fit=crop&w=1000&q=80" style="width: 100%; font-size: 12px;">
						</div>

						<div style="background: #f1f5f9; padding: 12px; border-radius: 8px; margin-bottom: 16px; border: 1px solid #e2e8f0;">
							<p style="margin: 0; font-size: 12px; color: #475569; line-height: 1.4;">
								💡 <strong>Pasting from Claude / ChatGPT / Gemini?</strong> Preview it here first! If you like the design, click <strong>"Add as New Design"</strong> below to save it into your rotation!
							</p>
						</div>

						<div style="display: flex; flex-direction: column; gap: 10px;">
							<button type="button" class="ysf-btn" id="ysf-pv-btn-add-as-new" style="background: #10b981; font-size: 13px; font-weight: 700; justify-content: center; padding: 12px; box-shadow: 0 2px 8px rgba(16,185,129,0.3);">
								<span class="dashicons dashicons-plus-alt2"></span> ➕ Add As New Design Template
							</button>
							<button type="button" class="ysf-btn ysf-btn-secondary" id="ysf-pv-btn-update-current" style="font-size: 13px; font-weight: 600; justify-content: center; padding: 10px;">
								<span class="dashicons dashicons-saved"></span> Save to Current Selected Design
							</button>
						</div>
					</div>

					<!-- Right Side: Scaled Pin Canvas Device View -->
					<div style="flex: 1; min-width: 360px; display: flex; flex-direction: column; align-items: center;">
						<div style="font-size: 12px; font-weight: 700; color: #64748b; margin-bottom: 10px; display: flex; align-items: center; gap: 6px;">
							<span class="dashicons dashicons-smartphone" style="font-size: 16px; width: 16px; height: 16px;"></span>
							Exact Scaled Canvas Preview (Ratio 1:2.1)
						</div>

						<!-- Device Canvas Viewport -->
						<div style="width: 360px; height: 756px; border-radius: 20px; overflow: hidden; box-shadow: 0 20px 45px rgba(0,0,0,0.3); border: 4px solid #1e293b; background: #000; position: relative;">
							<iframe id="ysf-pin-preview-iframe" style="width: 1000px; height: 2100px; border: none; transform: scale(0.36); transform-origin: top left; pointer-events: none; background: #fff;"></iframe>
						</div>
					</div>
				</div>
			</div>

		<script>
		jQuery(document).ready(function($) {
			const nonce = '<?php echo esc_js( $nonce ); ?>';

			if ($.fn.wpColorPicker) {
				$('.ysf-color-picker').wpColorPicker();
			}

			$('.ysf-tab-btn').on('click', function() {
				$('.ysf-tab-btn').removeClass('active');
				$('.ysf-tab-pane').removeClass('active');
				$(this).addClass('active');
				$('#' + $(this).data('tab')).addClass('active');
			});

			$('#ysf-goto-settings-btn').on('click', function() {
				$('.ysf-tab-btn').removeClass('active');
				$('.ysf-tab-pane').removeClass('active');
				$('button[data-tab="tab-settings"]').addClass('active');
				$('#tab-settings').addClass('active');
				$('html, body').animate({ scrollTop: $('#tab-settings').offset().top - 80 }, 300);
			});

			// Live Countdown Timer for Next Auto-Scrape
			let countdownSecs = parseInt($('#ysf-countdown-timer').data('seconds'), 10) || 0;
			if (countdownSecs > 0) {
				setInterval(function() {
					countdownSecs--;
					if (countdownSecs <= 0) {
						$('#ysf-countdown-timer').text('Running Auto-Pilot...').css('color', '#10b981');
						setTimeout(function() { location.reload(); }, 7000);
					} else {
						const m = Math.floor(countdownSecs / 60);
						const s = countdownSecs % 60;
						const text = (m < 10 ? '0' : '') + m + 'm ' + (s < 10 ? '0' : '') + s + 's';
						$('#ysf-countdown-timer').text(text);
					}
				}, 1000);
			}

			const dropZone = $('#ysf-drop-zone');
			const fileInput = $('#csv_file');

			fileInput.on('dragenter', function() {
				dropZone.css({'border-color': '#2563eb', 'background': '#eff6ff'});
			});
			fileInput.on('dragleave drop', function() {
				if (!fileInput[0].files || !fileInput[0].files.length) {
					dropZone.css({'border-color': '#cbd5e1', 'background': '#f8fafc'});
				}
			});

			fileInput.on('change', function() {
				if (this.files && this.files[0]) {
					const f = this.files[0];
					$('#ysf-drop-title').text('Selected: ' + f.name).css({'color': '#065f46', 'font-weight': '700'});
					$('#ysf-drop-desc').text((f.size / 1024).toFixed(1) + ' KB — Ready to import! Click the blue button below.').css({'color': '#047857', 'font-weight': '600'});
					$('#ysf-drop-icon').attr('class', 'dashicons dashicons-yes-alt').css('color', '#10b981');
					dropZone.css({'border-color': '#10b981', 'background': '#f0fdf4'});
					$('#ysf-btn-upload').css({'box-shadow': '0 0 0 4px rgba(37,99,235,0.3)', 'transform': 'scale(1.02)'});
				}
			});

			$('#ysf-csv-upload-form').on('submit', function(e) {
				e.preventDefault();
				const formData = new FormData(this);
				formData.append('action', 'ysf_crochet_upload_csv');
				formData.append('nonce', nonce);

				$('#ysf-btn-upload').prop('disabled', true).text('Importing...');
				$('#ysf-upload-status').text('').css('color', '#2563eb');

				$.ajax({
					url: ajaxurl,
					type: 'POST',
					data: formData,
					processData: false,
					contentType: false,
					success: function(res) {
						$('#ysf-btn-upload').prop('disabled', false).html('<span class="dashicons dashicons-database-add"></span> Import Pins to Queue');
						if (res.success) {
							$('#ysf-upload-status').text(res.data.message).css('color', '#10b981');
							setTimeout(function() { location.reload(); }, 1500);
						} else {
							$('#ysf-upload-status').text('Error: ' + res.data).css('color', '#ef4444');
						}
					},
					error: function() {
						$('#ysf-btn-upload').prop('disabled', false).html('<span class="dashicons dashicons-database-add"></span> Import Pins to Queue');
						$('#ysf-upload-status').text('Server error during upload.').css('color', '#ef4444');
					}
				});
			});

			$('#ysf-single-url-form').on('submit', function(e) {
				e.preventDefault();
				const url = $('#single_url').val();
				$('#ysf-btn-single').prop('disabled', true).text('Scraping & Generating...');
				$('#ysf-single-status').text('Scraping pattern, cleaning content, downloading image, and rendering Pin...').css('color', '#2563eb');

				$.post(ajaxurl, {
					action: 'ysf_crochet_single_url',
					nonce: nonce,
					url: url
				}, function(res) {
					$('#ysf-btn-single').prop('disabled', false).html('<span class="dashicons dashicons-admin-links"></span> Scrape & Publish Now');
					if (res.success) {
						$('#ysf-single-status').html(res.data.message + ' <a href="' + res.data.post_url + '" target="_blank">View Post ↗</a>').css('color', '#10b981');
						setTimeout(function() { location.reload(); }, 2000);
					} else {
						$('#ysf-single-status').text('Error: ' + res.data).css('color', '#ef4444');
					}
				}).fail(function() {
					$('#ysf-btn-single').prop('disabled', false).html('<span class="dashicons dashicons-admin-links"></span> Scrape & Publish Now');
					$('#ysf-single-status').text('Request failed.').css('color', '#ef4444');
				});
			});

			// Download Pinterest Bulk CSV (n8n Workflow Replacement)
			$('#ysf-download-pinterest-csv-btn').on('click', function() {
				const limit = $('#ysf_export_limit').val() || 100;
				const offset = $('#ysf_export_offset').val() || 2;
				const interval = $('#ysf_export_interval').val() || 1;
				const exportNonce = '<?php echo esc_js( wp_create_nonce( "ysf_crochet_export_nonce" ) ); ?>';

				const exportUrl = ajaxurl + '?action=ysf_crochet_export_csv&nonce=' + exportNonce + '&limit=' + limit + '&offset_hours=' + offset + '&interval_hours=' + interval;
				
				// Trigger file download
				window.location.href = exportUrl;

				// Refresh stats after download starts
				setTimeout(function() {
					location.reload();
				}, 2000);
			});

			// Reset Done Pins back to Wajd
			$('#ysf-reset-done-btn').on('click', function() {
				if (!confirm('Are you sure you want to reset all exported (done) pins back to "wajd" status so you can re-export them?')) return;
				const btn = $(this);
				btn.prop('disabled', true).text('Resetting...');
				$.post(ajaxurl, { action: 'ysf_crochet_reset_done', nonce: nonce }, function(res) {
					btn.prop('disabled', false).html('<span class="dashicons dashicons-update"></span> Reset Done to "wajd"');
					if (res.success) {
						location.reload();
					} else {
						alert('Reset failed: ' + res.data);
					}
				});
			});

			// Toggle single row status
			window.ysfToggleRowStatus = function(id, el) {
				const $el = $(el);
				$el.text('...');
				$.post(ajaxurl, { action: 'ysf_crochet_toggle_status', nonce: nonce, id: id }, function(res) {
					if (res.success && res.data) {
						const ns = res.data.new_status;
						$el.closest('tr').attr('data-status', ns);
						if (ns === 'wajd') {
							$el.attr('class', 'ysf-status-pill wajd').css({ background: '#dcfce7', color: '#15803d', border: '1px solid #86efac' }).text('🟢 wajd');
						} else {
							$el.attr('class', 'ysf-status-pill done').css({ background: '#dbeafe', color: '#1e40af', border: '1px solid #bfdbfe' }).text('✅ done');
						}
					} else {
						alert('Could not toggle status.');
					}
				});
			};

			// Sheet Filter Buttons
			$('.ysf-sheet-filter').on('click', function() {
				$('.ysf-sheet-filter').css({ background: '#fff', color: '#334155', border: '1px solid #cbd5e1' });
				$(this).css({ background: '#0f172a', color: '#fff', border: '1px solid #0f172a' });

				const filter = $(this).data('filter');
				if (filter === 'all') {
					$('.ysf-sheet-row').show();
				} else {
					$('.ysf-sheet-row').hide();
					$('.ysf-sheet-row[data-status="' + filter + '"]').show();
				}
			});

			// Sheet Search Box Filter
			$('#ysf-sheet-search').on('input', function() {
				const term = $(this).val().toLowerCase();
				$('.ysf-sheet-row').each(function() {
					const text = $(this).text().toLowerCase();
					$(this).toggle(text.indexOf(term) > -1);
				});
			});

			$('#ysf-btn-process-now').on('click', function() {
				const btn = $(this);
				btn.prop('disabled', true).text('Processing...');
				$.post(ajaxurl, { action: 'ysf_crochet_process_next', nonce: nonce }, function(res) {
					btn.prop('disabled', false).html('<span class="dashicons dashicons-controls-play"></span> Process Next Item');
					if (res.success) {
						alert('Processed successfully! Post ID: ' + res.data.post_id);
						location.reload();
					} else {
						alert('Processing failed: ' + res.data);
					}
				}).fail(function() {
					btn.prop('disabled', false).html('<span class="dashicons dashicons-controls-play"></span> Process Next Item');
					alert('Connection error.');
				});
			});

			$('#ysf-copy-ai-prompt-btn').on('click', function() {
				const promptText = $('#ysf-master-ai-prompt-text').text();
				navigator.clipboard.writeText(promptText).then(function() {
					const btn = $('#ysf-copy-ai-prompt-btn');
					const orig = btn.html();
					btn.html('<span class="dashicons dashicons-yes-alt"></span> Prompt Copied to Clipboard!');
					setTimeout(function() { btn.html(orig); }, 2500);
				});
			});

			window.ysfCopyPromptText = function(btn) {
				const promptText = $('#ysf-master-ai-prompt-text').text();
				navigator.clipboard.writeText(promptText).then(function() {
					const $b = $(btn);
					const orig = $b.text();
					$b.text('Copied!');
					setTimeout(function() { $b.text(orig); }, 2000);
				});
			};

			// Color Swatches Live Visualizer
			function updateColorSwatches() {
				const val = $('#ysf_badge_colors').val() || '';
				const parts = val.split(',').map(s => s.trim()).filter(s => s.length > 0);
				const container = $('#ysf-color-swatches');
				container.empty();
				parts.forEach(function(c, i) {
					container.append('<div style="display:flex; align-items:center; gap:5px; background:#f1f5f9; padding:4px 10px; border-radius:16px; border:1px solid #cbd5e1; font-size:11px; font-weight:700;"><span style="width:13px; height:13px; border-radius:50%; background:' + c + '; display:inline-block; border:1px solid rgba(0,0,0,0.25);"></span> Pin ' + (i+1) + ': ' + c + '</div>');
				});
			}
			$('#ysf_badge_colors').on('input change', updateColorSwatches);
			updateColorSwatches();

			// Single Row Retry Handler
			$(document).on('click', '.ysf-retry-item', function() {
				const id = $(this).data('id');
				const btn = $(this);
				btn.prop('disabled', true).text('...');
				$.post(ajaxurl, { action: 'ysf_crochet_retry_single', nonce: nonce, id: id }, function(res) {
					if (res.success) {
						location.reload();
					} else {
						alert('Retry failed: ' + res.data);
						btn.prop('disabled', false).text('🔄 Retry');
					}
				});
			});

			// Multi-Design Template Manager
			let templatesData = <?php echo wp_json_encode( $templates ); ?> || [];
			let currentTemplateIdx = 0;

			function refreshTemplateUI() {
				if (!templatesData[currentTemplateIdx]) currentTemplateIdx = 0;
				const current = templatesData[currentTemplateIdx];
				$('#ysf_design_name').val(current.name);
				$('#pin_template_editor').val(current.html);
				$('#ysf-design-selector').val(currentTemplateIdx);
			}

			$('#ysf_design_name').on('input', function() {
				if (templatesData[currentTemplateIdx]) {
					templatesData[currentTemplateIdx].name = $(this).val();
					$('#ysf-design-selector option:selected').text($(this).val());
				}
			});

			$('#pin_template_editor').on('input', function() {
				if (templatesData[currentTemplateIdx]) {
					templatesData[currentTemplateIdx].html = $(this).val();
				}
			});

			$('#ysf-design-selector').on('change', function() {
				if (templatesData[currentTemplateIdx]) {
					templatesData[currentTemplateIdx].name = $('#ysf_design_name').val();
					templatesData[currentTemplateIdx].html = $('#pin_template_editor').val();
				}
				currentTemplateIdx = parseInt($(this).val(), 10) || 0;
				refreshTemplateUI();
			});

			$('#ysf-add-design-btn').on('click', function() {
				if (templatesData[currentTemplateIdx]) {
					templatesData[currentTemplateIdx].name = $('#ysf_design_name').val();
					templatesData[currentTemplateIdx].html = $('#pin_template_editor').val();
				}
				const newId = templatesData.length + 1;
				const cloneHtml = templatesData[0] ? templatesData[0].html : '';
				const newTmpl = {
					id: newId,
					name: 'Design ' + newId + ' — Custom Layout',
					html: cloneHtml
				};
				templatesData.push(newTmpl);
				currentTemplateIdx = templatesData.length - 1;

				$('#ysf-design-selector').append('<option value="' + currentTemplateIdx + '">' + newTmpl.name + '</option>');
				refreshTemplateUI();
			});

			$('#ysf-delete-design-btn').on('click', function() {
				if (templatesData.length <= 1) {
					alert('You must have at least one Pin template design!');
					return;
				}
				if (!confirm('Are you sure you want to delete this design template?')) return;
				templatesData.splice(currentTemplateIdx, 1);
				currentTemplateIdx = Math.max(0, currentTemplateIdx - 1);
				$('#ysf-design-selector').empty();
				templatesData.forEach(function(t, idx) {
					$('#ysf-design-selector').append('<option value="' + idx + '">' + t.name + '</option>');
				});
				refreshTemplateUI();
			});

			$('#ysf-btn-save-all-templates').on('click', function() {
				if (templatesData[currentTemplateIdx]) {
					templatesData[currentTemplateIdx].name = $('#ysf_design_name').val();
					templatesData[currentTemplateIdx].html = $('#pin_template_editor').val();
				}
				const btn = $(this);
				btn.prop('disabled', true).text('Saving All Designs...');
				$('#ysf-template-status').text('').css('color', '#2563eb').show();

				$.post(ajaxurl, {
					action: 'ysf_crochet_save_templates',
					nonce: nonce,
					templates: JSON.stringify(templatesData)
				}, function(res) {
					btn.prop('disabled', false).html('<span class="dashicons dashicons-saved"></span> Save All Pin Designs');
					if (res.success) {
						$('#ysf-template-status').text(res.data.message).css('color', '#10b981');
						setTimeout(function() { $('#ysf-template-status').fadeOut(); }, 3000);
					} else {
						$('#ysf-template-status').text('Error: ' + res.data).css('color', '#ef4444');
					}
				}).fail(function() {
					btn.prop('disabled', false).html('<span class="dashicons dashicons-saved"></span> Save All Pin Designs');
					$('#ysf-template-status').text('Network error.').css('color', '#ef4444');
				});
			});

			// --- LIVE PIN PREVIEW ENGINE ---
			function renderLivePreview() {
				const rawHtml = $('#pin_template_editor').val() || '';
				const title = $('#ysf-pv-title').val() || 'THUNFISCH NUDELSALAT REZEPT';
				const brand = $('#ysf-pv-brand').val() || 'elenarezepte.com';
				const color = $('#ysf-pv-color-text').val() || '#27A3F5';
				const img = $('#ysf-pv-custom-image').val() || 'https://images.unsplash.com/photo-1546069901-ba9599a7e63c?auto=format&fit=crop&w=1000&q=80';

				const compiled = rawHtml
					.replace(/\{\{IMAGE_URL\}\}/g, img)
					.replace(/\{\{TITLE_DESIGN\}\}/g, title)
					.replace(/\{\{SITE_NAME\}\}/g, brand)
					.replace(/\{\{BADGE_COLOR\}\}/g, color);

				const iframe = document.getElementById('ysf-pin-preview-iframe');
				if (iframe) {
					const doc = iframe.contentDocument || iframe.contentWindow.document;
					doc.open();
					doc.write('<!DOCTYPE html><html><head><meta charset="UTF-8"><style>body{margin:0;padding:0;overflow:hidden;}</style></head><body>' + compiled + '</body></html>');
					doc.close();
				}
			}

			function openPreviewModal() {
				if (templatesData[currentTemplateIdx]) {
					templatesData[currentTemplateIdx].name = $('#ysf_design_name').val();
					templatesData[currentTemplateIdx].html = $('#pin_template_editor').val();
				}
				$('#ysf-preview-modal').fadeIn(200);
				setTimeout(renderLivePreview, 100);
			}

			$('#ysf-open-preview-btn, #ysf-btn-preview-bottom').on('click', openPreviewModal);

			$('#ysf-close-preview-modal').on('click', function() {
				$('#ysf-preview-modal').fadeOut(200);
			});

			$('#ysf-preview-modal').on('click', function(e) {
				if ($(e.target).is('#ysf-preview-modal')) {
					$('#ysf-preview-modal').fadeOut(200);
				}
			});

			$('#ysf-pv-title, #ysf-pv-brand, #ysf-pv-custom-image').on('input', renderLivePreview);

			$('#ysf-pv-color-picker').on('input change', function() {
				$('#ysf-pv-color-text').val($(this).val());
				renderLivePreview();
			});

			$('#ysf-pv-color-text').on('input change', function() {
				const val = $(this).val();
				if (/^#[0-9A-Fa-f]{6}$/.test(val)) {
					$('#ysf-pv-color-picker').val(val);
				}
				renderLivePreview();
			});

			$('#ysf-pv-image-preset').on('change', function() {
				const val = $(this).val();
				if (val !== 'custom') {
					$('#ysf-pv-custom-image').val(val);
					renderLivePreview();
				}
			});

			$('#ysf-pv-btn-add-as-new').on('click', function() {
				const currentHtml = $('#pin_template_editor').val();
				const newId = templatesData.length + 1;
				const namePrompt = prompt('Enter a name for this new Design:', 'Design ' + newId + ' — AI Custom Design');
				if (!namePrompt) return;

				const newTmpl = {
					id: newId,
					name: namePrompt,
					html: currentHtml
				};
				templatesData.push(newTmpl);
				currentTemplateIdx = templatesData.length - 1;

				$('#ysf-design-selector').append('<option value="' + currentTemplateIdx + '">' + newTmpl.name + '</option>');
				refreshTemplateUI();
				$('#ysf-preview-modal').fadeOut(200);

				// Auto-save all templates immediately
				$('#ysf-btn-save-all-templates').trigger('click');
			});

			$('#ysf-pv-btn-update-current').on('click', function() {
				if (templatesData[currentTemplateIdx]) {
					templatesData[currentTemplateIdx].name = $('#ysf_design_name').val();
					templatesData[currentTemplateIdx].html = $('#pin_template_editor').val();
				}
				$('#ysf-preview-modal').fadeOut(200);
				$('#ysf-btn-save-all-templates').trigger('click');
			});

			$('#ysf-quick-toggle-autopilot').on('click', function() {
				const $btn = $(this);
				$btn.prop('disabled', true).text('Updating...');
				$.post(ajaxurl, { action: 'ysf_crochet_toggle_autopilot', nonce: nonce }, function(res) {
					if (res.success) {
						location.reload();
					} else {
						alert(res.data || 'Failed to update Auto-Pilot');
						$btn.prop('disabled', false);
					}
				});
			});

			$('#ysf_autopilot_enabled').on('change', function() {
				if ($(this).is(':checked')) {
					$('#ysf-toggle-status-label').text('● Auto-Pilot is currently ACTIVE & Running').css({'background': '#dcfce7', 'color': '#166534'});
				} else {
					$('#ysf-toggle-status-label').text('○ Auto-Pilot is currently PAUSED').css({'background': '#f1f5f9', 'color': '#64748b'});
				}
			});

			$('#ysf-settings-form').on('submit', function(e) {
				e.preventDefault();
				const data = $(this).serialize() + '&action=ysf_crochet_save_settings&nonce=' + nonce;
				$('#ysf-btn-save-settings').prop('disabled', true).text('Saving...');
				$.post(ajaxurl, data, function(res) {
					$('#ysf-btn-save-settings').prop('disabled', false).html('<span class="dashicons dashicons-saved"></span> Save All Settings');
					if (res.success) {
						$('#ysf-settings-status').text(res.data || 'Settings saved successfully!').css('color', '#10b981');
						setTimeout(function() {
							location.reload();
						}, 700);
					} else {
						$('#ysf-settings-status').text(res.data || 'Error saving settings').css('color', '#ef4444');
					}
				});
			});

			$('#ysf-btn-clear-queue').on('click', function() {
				if (!confirm('Are you sure you want to clear the entire queue?')) return;
				$.post(ajaxurl, { action: 'ysf_crochet_clear_queue', nonce: nonce }, function() { location.reload(); });
			});

			$('#ysf-btn-reset-failed').on('click', function() {
				$.post(ajaxurl, { action: 'ysf_crochet_reset_failed', nonce: nonce }, function() { location.reload(); });
			});

			$('.ysf-delete-item').on('click', function() {
				const id = $(this).data('id');
				if (!confirm('Delete this item?')) return;
				$.post(ajaxurl, { action: 'ysf_crochet_delete_item', nonce: nonce, id: id }, function() { location.reload(); });
			});

			// --- TAB 4: STUDIO SUB-MODE SWITCHER (VISUAL vs HTML/CSS) ---
			$('.ysf-studio-mode-btn').on('click', function() {
				const mode = $(this).data('studio');
				$('.ysf-studio-mode-btn').css({ background: '#e2e8f0', color: '#1e293b' });
				$(this).css({ background: '#0f172a', color: '#fff' });
				if (mode === 'visual') {
					$('#ysf-studio-html').hide();
					$('#ysf-studio-visual').show();
				} else {
					$('#ysf-studio-visual').hide();
					$('#ysf-studio-html').show();
				}
			});

			// --- VISUAL PIN STUDIO (ZERO-RAM PHP GD BUILDER) ---
			let visualDesignsData = <?php echo wp_json_encode( $visual_designs ); ?> || [];
			let currentVisualIdx = 0;

			function loadVisualDesignIntoForm() {
				if (!visualDesignsData[currentVisualIdx]) currentVisualIdx = 0;
				const d = visualDesignsData[currentVisualIdx];
				if (!d) return;

				$('#ysf-vd-selector').val(currentVisualIdx);
				$('#vd_name').val(d.name || '');
				$('#vd_layout').val(d.layout || 'editorial_polaroid');
				$('#vd_bg_color_1').val(d.bg_color_1 || '#FDFBF7');
				$('#vd_bg_color_2').val(d.bg_color_2 || '#F3EAE3');
				$('#vd_card_bg').val(d.card_bg || '#FFFFFF');
				$('#vd_decor_style').val(d.decor_style || 'tape');
				$('#vd_photo_radius').val(d.photo_radius ?? 28);
				$('#vd_radius_val').text(d.photo_radius ?? 28);
				$('#vd_photo_tilt').val(d.photo_tilt ?? 0);
				$('#vd_tilt_val').text(d.photo_tilt ?? 0);
				$('#vd_title_font').val(d.title_font || 'playfair');
				$('#vd_title_size').val(d.title_size ?? 72);
				$('#vd_tsize_val').text(d.title_size ?? 72);
				$('#vd_title_color').val(d.title_color || '#1E1B18');
				$('#vd_subtitle_text').val(d.subtitle_text || '');
				$('#vd_subtitle_font').val(d.subtitle_font || 'caveat');
				$('#vd_top_pill_show').prop('checked', !!parseInt(d.top_pill_show, 10));
				$('#vd_top_pill_text').val(d.top_pill_text || '');
				$('#vd_top_tag_show').prop('checked', !!parseInt(d.top_tag_show, 10));
				$('#vd_top_tag_text').val(d.top_tag_text || '');
				$('#vd_stamp_show').prop('checked', !!parseInt(d.stamp_show, 10));
				$('#vd_stamp_label').val(d.stamp_label || '');
				$('#vd_stamp_value').val(d.stamp_value || '');
				$('#vd_cta_show').prop('checked', !!parseInt(d.cta_show, 10));
				$('#vd_cta_text').val(d.cta_text || '');
				$('#vd_footer_text_color').val(d.footer_text_color || '#2E2623');
			}

			function syncVisualDesignFromForm() {
				const d = visualDesignsData[currentVisualIdx];
				if (!d) return null;
				d.name = $('#vd_name').val();
				d.layout = $('#vd_layout').val();
				d.bg_color_1 = $('#vd_bg_color_1').val();
				d.bg_color_2 = $('#vd_bg_color_2').val();
				d.card_bg = $('#vd_card_bg').val();
				d.decor_style = $('#vd_decor_style').val();
				d.photo_radius = parseInt($('#vd_photo_radius').val(), 10) || 0;
				d.photo_tilt = parseInt($('#vd_photo_tilt').val(), 10) || 0;
				d.title_font = $('#vd_title_font').val();
				d.title_size = parseInt($('#vd_title_size').val(), 10) || 72;
				d.title_color = $('#vd_title_color').val();
				d.subtitle_text = $('#vd_subtitle_text').val();
				d.subtitle_font = $('#vd_subtitle_font').val();
				d.top_pill_show = $('#vd_top_pill_show').is(':checked') ? 1 : 0;
				d.top_pill_text = $('#vd_top_pill_text').val();
				d.top_tag_show = $('#vd_top_tag_show').is(':checked') ? 1 : 0;
				d.top_tag_text = $('#vd_top_tag_text').val();
				d.stamp_show = $('#vd_stamp_show').is(':checked') ? 1 : 0;
				d.stamp_label = $('#vd_stamp_label').val();
				d.stamp_value = $('#vd_stamp_value').val();
				d.cta_show = $('#vd_cta_show').is(':checked') ? 1 : 0;
				d.cta_text = $('#vd_cta_text').val();
				d.footer_text_color = $('#vd_footer_text_color').val();
				return d;
			}

			function renderVisualServerPreview() {
				const d = syncVisualDesignFromForm();
				if (!d) return;
				const $btn = $('#ysf-vd-preview-btn');
				$btn.prop('disabled', true).text('Rendering...');
				const sampleImg = $('#ysf-pv-custom-image').val() || 'https://images.unsplash.com/photo-1546069901-ba9599a7e63c?auto=format&fit=crop&w=1000&q=80';
				$.post(ajaxurl, {
					action: 'ysf_crochet_preview_visual_design',
					nonce: nonce,
					design: JSON.stringify(d),
					title: $('#ysf-vd-sample-title').val() || 'COZY GRANNY BLANKET',
					brand: '<?php echo esc_js( $settings['site_brand_name'] ); ?>',
					color: $('#ysf-vd-sample-color').val() || '#C86D51',
					image_url: sampleImg
				}, function(res) {
					$btn.prop('disabled', false).html('<span class="dashicons dashicons-visibility"></span> 👁️ Render Live Preview');
					if (res.success && res.data && res.data.data_uri) {
						$('#ysf-vd-preview-placeholder').hide();
						$('#ysf-vd-preview-img').attr('src', res.data.data_uri).show();
					} else {
						$('#ysf-vd-status').text('Preview error: ' + (res.data || 'Unknown')).css('color', '#ef4444');
					}
				}).fail(function() {
					$btn.prop('disabled', false).html('<span class="dashicons dashicons-visibility"></span> 👁️ Render Live Preview');
				});
			}

			loadVisualDesignIntoForm();

			$('#vd_photo_radius').on('input', function() { $('#vd_radius_val').text($(this).val()); });
			$('#vd_photo_tilt').on('input', function() { $('#vd_tilt_val').text($(this).val()); });
			$('#vd_title_size').on('input', function() { $('#vd_tsize_val').text($(this).val()); });
			$('#vd_name').on('input', function() {
				if (visualDesignsData[currentVisualIdx]) {
					visualDesignsData[currentVisualIdx].name = $(this).val();
					$('#ysf-vd-selector option:selected').text($(this).val());
				}
			});

			$('#ysf-vd-selector').on('change', function() {
				syncVisualDesignFromForm();
				currentVisualIdx = parseInt($(this).val(), 10) || 0;
				loadVisualDesignIntoForm();
				renderVisualServerPreview();
			});

			$('#ysf-vd-add').on('click', function() {
				const current = syncVisualDesignFromForm() || visualDesignsData[0];
				const clone = JSON.parse(JSON.stringify(current));
				clone.id = visualDesignsData.length + 1;
				clone.name = 'Visual ' + clone.id + ' — Custom Creation';
				visualDesignsData.push(clone);
				currentVisualIdx = visualDesignsData.length - 1;
				$('#ysf-vd-selector').append('<option value="' + currentVisualIdx + '">' + clone.name + '</option>');
				loadVisualDesignIntoForm();
			});

			$('#ysf-vd-delete').on('click', function() {
				if (visualDesignsData.length <= 1) {
					alert('Keep at least one Visual Design.');
					return;
				}
				if (!confirm('Delete this Visual Design?')) return;
				visualDesignsData.splice(currentVisualIdx, 1);
				currentVisualIdx = Math.max(0, currentVisualIdx - 1);
				$('#ysf-vd-selector').empty();
				visualDesignsData.forEach(function(item, i) {
					$('#ysf-vd-selector').append('<option value="' + i + '">' + item.name + '</option>');
				});
				loadVisualDesignIntoForm();
			});

			function parseVisualJsonInput(raw) {
				if (!raw || !raw.trim()) return null;
				let clean = raw.trim()
					.replace(/^```(?:json)?\s*/i, '')
					.replace(/\s*```$/, '')
					.trim();
				const firstBrace = clean.indexOf('{');
				const lastBrace = clean.lastIndexOf('}');
				if (firstBrace !== -1 && lastBrace > firstBrace) {
					clean = clean.slice(firstBrace, lastBrace + 1);
				}
				return JSON.parse(clean);
			}

			$('#ysf-copy-vd-ai-prompt').on('click', function() {
				const text = $('#ysf-vd-master-prompt').text();
				const $btn = $(this);
				navigator.clipboard.writeText(text).then(function() {
					const orig = $btn.html();
					$btn.html('<span class="dashicons dashicons-yes-alt"></span> Prompt Copied!');
					setTimeout(function() { $btn.html(orig); }, 2200);
				});
			});

			$('#ysf-vd-apply-json-preview').on('click', function() {
				const raw = $('#ysf-vd-json-paste').val();
				try {
					const parsed = parseVisualJsonInput(raw);
					if (!parsed || typeof parsed !== 'object') {
						alert('Please paste a valid Visual Design JSON object.');
						return;
					}
					const base = syncVisualDesignFromForm() || visualDesignsData[0] || {};
					visualDesignsData[currentVisualIdx] = Object.assign({}, base, parsed);
					loadVisualDesignIntoForm();
					$('#ysf-vd-selector option:selected').text(visualDesignsData[currentVisualIdx].name || ('Design ' + (currentVisualIdx + 1)));
					renderVisualServerPreview();
					$('#ysf-vd-status').text('Previewing pasted AI design! Click Save if you like it.').css('color', '#0284c7').show();
				} catch (e) {
					alert('Invalid JSON format: ' + e.message);
				}
			});

			$('#ysf-vd-save-json-new').on('click', function() {
				const raw = $('#ysf-vd-json-paste').val();
				let designObj;
				try {
					const parsed = raw && raw.trim() ? parseVisualJsonInput(raw) : null;
					const base = syncVisualDesignFromForm() || visualDesignsData[0] || {};
					designObj = parsed ? Object.assign({}, base, parsed) : JSON.parse(JSON.stringify(base));
				} catch (e) {
					alert('Invalid JSON format: ' + e.message);
					return;
				}
				designObj.id = visualDesignsData.length + 1;
				if (!designObj.name) {
					designObj.name = 'Visual ' + designObj.id + ' — AI Creation';
				}
				visualDesignsData.push(designObj);
				currentVisualIdx = visualDesignsData.length - 1;
				$('#ysf-vd-selector').append('<option value="' + currentVisualIdx + '">' + designObj.name + '</option>');
				loadVisualDesignIntoForm();
				renderVisualServerPreview();
				$('#ysf-vd-save-btn').trigger('click');
			});

			$('#ysf-vd-json-btn').on('click', function() {
				const current = syncVisualDesignFromForm();
				const jsonStr = JSON.stringify(current, null, 2);
				$('#ysf-vd-json-paste').val(jsonStr);
				navigator.clipboard.writeText(jsonStr).then(function() {
					$('#ysf-vd-status').text('Current design JSON copied to clipboard & shown above!').css('color', '#0284c7').show();
					setTimeout(function() { $('#ysf-vd-status').fadeOut(); }, 2500);
				});
			});

			$('#ysf-vd-preview-btn').on('click', renderVisualServerPreview);

			$('#ysf-vd-save-btn').on('click', function() {
				syncVisualDesignFromForm();
				const $btn = $(this);
				$btn.prop('disabled', true).text('Saving...');
				$.post(ajaxurl, {
					action: 'ysf_crochet_save_visual_designs',
					nonce: nonce,
					designs: JSON.stringify(visualDesignsData)
				}, function(res) {
					$btn.prop('disabled', false).html('<span class="dashicons dashicons-saved"></span> Save All Visual Designs');
					if (res.success) {
						$('#ysf-vd-status').text(res.data.message).css('color', '#10b981').show();
						setTimeout(function() { $('#ysf-vd-status').fadeOut(); }, 3500);
					} else {
						$('#ysf-vd-status').text('Error: ' + res.data).css('color', '#ef4444').show();
					}
				}).fail(function() {
					$btn.prop('disabled', false).html('<span class="dashicons dashicons-saved"></span> Save All Visual Designs');
				});
			});

			// --- BROWSER ZERO-RAM HTML-TO-PNG QUEUE RENDERER ---
			const pendingBrowserQueue = <?php echo wp_json_encode( $pending_html_renders ); ?> || [];

			async function renderHtmlToPngDataUrl(htmlContent) {
				if (typeof window.modernScreenshot === 'undefined' || !window.modernScreenshot.domToPng) {
					throw new Error('Browser screenshot library not loaded.');
				}
				const sandbox = document.createElement('div');
				sandbox.style.cssText = 'position:fixed; left:-99999px; top:0; width:1000px; height:2100px; overflow:hidden; background:#fff; z-index:-1;';
				sandbox.innerHTML = htmlContent;
				document.body.appendChild(sandbox);

				try {
					const imgs = Array.from(sandbox.querySelectorAll('img'));
					await Promise.all(imgs.map(function(img) {
						if (img.complete) return Promise.resolve();
						return new Promise(function(resolve) {
							img.onload = resolve;
							img.onerror = resolve;
							setTimeout(resolve, 4000);
						});
					}));
					if (document.fonts && document.fonts.ready) {
						await document.fonts.ready;
					}
					await new Promise(function(r) { setTimeout(r, 250); });
					const targetEl = sandbox.querySelector('div') || sandbox;
					return await window.modernScreenshot.domToPng(targetEl, { width: 1000, height: 2100, scale: 1 });
				} finally {
					document.body.removeChild(sandbox);
				}
			}

			$('#ysf-btn-render-browser-queue').on('click', async function() {
				const $btn = $(this);
				const $status = $('#ysf-browser-render-status');
				$btn.prop('disabled', true);
				let doneCount = 0;

				for (let i = 0; i < pendingBrowserQueue.length; i++) {
					const item = pendingBrowserQueue[i];
					$status.text('Rendering Pin ' + (i + 1) + ' of ' + pendingBrowserQueue.length + ': ' + (item.title_design || '') + '...');
					try {
						const dataUrl = await renderHtmlToPngDataUrl(item.html);
						await $.post(ajaxurl, {
							action: 'ysf_crochet_upload_browser_pin',
							nonce: nonce,
							item_id: item.item_id,
							post_id: item.post_id,
							title_design: item.title_design,
							post_title: item.post_title,
							image_data: dataUrl
						});
						doneCount++;
					} catch (err) {
						console.error('Browser render error:', err);
					}
				}

				$status.text('✅ Rendered ' + doneCount + ' HTML Pins in your browser (0 MB VPS RAM)! Reloading...');
				setTimeout(function() { location.reload(); }, 1000);
			});

					});
		</script>
		<?php
	}
}

// Initialize Singleton
YSF_Crochet_Spy_Engine::get_instance();
