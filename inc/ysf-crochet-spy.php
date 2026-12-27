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
 * - CSV Bulk Import & Anti-Ban Background Worker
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
		add_action( 'wp_ajax_ysf_crochet_save_visual_designs', array( $this, 'ajax_save_visual_designs' ) );
		add_action( 'wp_ajax_ysf_crochet_preview_visual_design', array( $this, 'ajax_preview_visual_design' ) );
		add_action( 'wp_ajax_ysf_crochet_retry_single', array( $this, 'ajax_retry_single' ) );
		add_action( 'wp_ajax_ysf_crochet_clear_queue', array( $this, 'ajax_clear_queue' ) );
		add_action( 'wp_ajax_ysf_crochet_delete_item', array( $this, 'ajax_delete_item' ) );
		add_action( 'wp_ajax_ysf_crochet_reset_failed', array( $this, 'ajax_reset_failed' ) );
		add_action( 'wp_ajax_ysf_crochet_export_csv', array( $this, 'ajax_export_pinterest_csv' ) );
		add_action( 'wp_ajax_ysf_crochet_reset_done', array( $this, 'ajax_reset_done_pins' ) );
		add_action( 'wp_ajax_ysf_crochet_fix_missing_images', array( $this, 'ajax_fix_missing_images' ) );
		add_action( 'wp_ajax_ysf_crochet_toggle_status', array( $this, 'ajax_toggle_item_status' ) );
		add_action( 'wp_ajax_ysf_crochet_toggle_autopilot', array( $this, 'ajax_toggle_autopilot' ) );
		add_action( 'wp_ajax_ysf_crochet_bg_tick', array( $this, 'ajax_bg_tick' ) );
		add_action( 'wp_ajax_ysf_crochet_gemini_fetch_models', array( $this, 'ajax_gemini_fetch_models' ) );
		add_action( 'wp_ajax_ysf_crochet_gemini_test', array( $this, 'ajax_gemini_test' ) );
		add_action( 'wp_ajax_ysf_crochet_regen_desc', array( $this, 'ajax_regen_desc' ) );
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
			'gemini_enabled'        => 0,
			'gemini_api_key'        => '',
			'gemini_model'          => 'gemini-3.5-flash-lite',
			'gemini_hashtags_count' => 5,
			'gemini_custom_prompt'  => '',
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
		$merged['gemini_enabled']        = ! empty( $merged['gemini_enabled'] ) ? 1 : 0;
		$merged['gemini_api_key']        = trim( (string) $merged['gemini_api_key'] );
		$merged['gemini_model']          = preg_replace( '/[^a-zA-Z0-9._-]/', '', (string) $merged['gemini_model'] ) ?: 'gemini-3.5-flash-lite';
		if ( in_array( $merged['gemini_model'], array( 'gemini-2.5-flash', 'gemini-2.5-pro' ), true ) ) {
			$merged['gemini_model'] = 'gemini-3.5-flash-lite';
		}
		$merged['gemini_hashtags_count'] = max( 0, min( 10, absint( $merged['gemini_hashtags_count'] ) ) );
		$merged['gemini_custom_prompt']  = (string) $merged['gemini_custom_prompt'];
		return $merged;
	}

	/**
	 * Detect boilerplate/affiliate disclosure text that should never become a Pin description.
	 */
	public static function is_noise_description( $text ) {
		$t = trim( wp_strip_all_tags( self::clean_text_entities( (string) $text ) ) );
		if ( $t === '' || mb_strlen( $t, 'UTF-8' ) < 15 ) {
			return true;
		}
		if ( preg_match( '/\bdisclosure\s*:|\b(amazon associate|this post contains affiliate|affiliate links? may be used|may earn a (small )?commission|sponsored post|buy the ad-free|purchase the printable|privacy policy|all rights reserved|jump to pattern|print pattern)\b/i', $t ) ) {
			return true;
		}
		return false;
	}

	/**
	 * Curated default Gemini / Gemma models ordered by Free Tier RPM/TPM/RPD quota.
	 */
	public static function get_default_gemini_models() {
		return array(
			'gemini-3.5-flash-lite' => 'Gemini 3.5 Flash Lite ★ Recommended (15 RPM / 250K TPM / 500 RPD)',
			'gemini-3.1-flash-lite' => 'Gemini 3.1 Flash Lite (15 RPM / 250K TPM / 500 RPD)',
			'gemma-4-31b-it'        => 'Gemma 4 31B (30 RPM / 16K TPM / 14.4K RPD — Huge Free Quota)',
			'gemma-4-26b-a4b-it'    => 'Gemma 4 26B (30 RPM / 16K TPM / 14.4K RPD — Ultra Fast)',
			'gemini-2.5-flash-lite' => 'Gemini 2.5 Flash Lite (10 RPM / 250K TPM / 20 RPD)',
			'gemini-3.8-flash'      => 'Gemini 3.8 Flash (5 RPM / 250K TPM / 20 RPD — Auto-Fallback)',
			'gemini-3.6-flash'      => 'Gemini 3.6 Flash (5 RPM / 250K TPM / 20 RPD — Auto-Fallback)',
			'gemini-3-flash'        => 'Gemini 3 Flash (5 RPM / 250K TPM / 20 RPD — Auto-Fallback)',
			'gemini-helium'         => 'Gemini Helium (5 RPM / 250K TPM / 20 RPD — Auto-Fallback)',
			'gemini-4-hydrogen'     => 'Gemini 4 Hydrogen (5 RPM / 250K TPM / 20 RPD — Auto-Fallback)',
		);
	}

	/**
	 * Built-in expert Pinterest SEO system prompt for crochet & craft pins.
	 */
	public static function get_default_pinterest_prompt( $hashtags_count = 5 ) {
		$hashtags_count = max( 0, min( 10, absint( $hashtags_count ) ) );
		$hashtag_rule   = $hashtags_count > 0
			? "End with EXACTLY {$hashtags_count} highly relevant, niche-specific Pinterest hashtags separated by single spaces (mix of broad + long-tail, e.g. #CrochetPattern #Amigurumi #BeginnerCrochet). NO generic spam hashtags like #fyp #viral #love #trending."
			: 'Do NOT include any hashtags.';

		return "You are a senior Pinterest SEO strategist and viral copywriter specializing in crochet, amigurumi, baby crafts, and handmade DIY patterns.\n\n"
			. "Write ONE high-converting Pinterest Pin description that maximizes search impressions, saves, and outbound clicks.\n\n"
			. "STRICT PINTEREST SEO RULES:\n"
			. "1. LENGTH: Keep the entire output (including hashtags) between 240 and 450 characters, strictly under 490 characters so Pinterest never cuts it off.\n"
			. "2. HOOK (FIRST 95 CHARS): Start immediately with the primary target keyword + emotional/curiosity benefit so the feed preview wins the click.\n"
			. "3. NATURAL LONG-TAIL KEYWORDS: Weave in 2-3 high-intent search phrases based strictly on the provided title, board, and article snippet (e.g., item type, skill level, gift/nursery/winter occasion, free pattern/tutorial angle). Zero keyword stuffing.\n"
			. "4. SAVE + CLICK CTA: End the sentence body with a warm, natural call-to-action encouraging the reader to save the pin and click through for the step-by-step pattern.\n"
			. "5. HASHTAGS: {$hashtag_rule}\n"
			. "6. ACCURACY: Only mention facts supported by the input. Never invent hook sizes, yarn weights, yardage, or exact stitch counts unless present in the snippet.\n"
			. "7. CLEAN OUTPUT: Return plain text ONLY. No quotes around the answer, no markdown (**bold**, headings, bullets), no preamble like 'Here is your description:'. Use at most 1-2 tasteful emojis total.\n"
			. "8. FORBIDDEN: Never mention affiliate links, disclosures, Amazon Associate, Etsy, Ravelry, or competitor website names.";
	}

	/**
	 * Trim a Pin description under Pinterest's 500-char limit while keeping trailing hashtags intact.
	 */
	public static function trim_pinterest_description( $text, $max_len = 495 ) {
		$text = trim( preg_replace( '/\s+/', ' ', (string) $text ) );
		if ( mb_strlen( $text, 'UTF-8' ) <= $max_len ) {
			return $text;
		}

		// Separate trailing hashtag block if present so hashtags are never sliced mid-word.
		$body     = $text;
		$hashtags = '';
		if ( preg_match( '/^(.*?)\s+((?:#[A-Za-z0-9_]+\s*)+)$/u', $text, $m ) ) {
			$body     = trim( $m[1] );
			$hashtags = trim( $m[2] );
		}

		if ( $hashtags !== '' ) {
			$allowed_body = $max_len - mb_strlen( $hashtags, 'UTF-8' ) - 1;
			if ( $allowed_body >= 80 ) {
				$cut = mb_substr( $body, 0, $allowed_body, 'UTF-8' );
				$cut = preg_replace( '/\s+\S*$/u', '', $cut );
				$cut = rtrim( $cut, " ,;:-–—" );
				return trim( $cut . ' ' . $hashtags );
			}
		}

		$cut = mb_substr( $text, 0, $max_len - 1, 'UTF-8' );
		$cut = preg_replace( '/\s+\S*$/u', '', $cut );
		return rtrim( $cut, " ,;:-–—" ) . '…';
	}

	/**
	 * Generate a viral Pinterest SEO description using the Gemini API.
	 * Automatically falls back to high-quota models on HTTP 429/404 when $allow_fallback is true.
	 * Returns string on success or WP_Error on failure.
	 */
	public function generate_gemini_pinterest_description( $title, $board_name = '', $article_excerpt = '', $existing_desc = '', $settings = null, $allow_fallback = true ) {
		if ( ! is_array( $settings ) ) {
			$settings = $this->get_settings();
		}

		$api_key = trim( (string) ( $settings['gemini_api_key'] ?? '' ) );
		if ( $api_key === '' ) {
			return new WP_Error( 'gemini_missing_key', 'Gemini API key is not configured.' );
		}

		$primary_model = preg_replace( '/[^a-zA-Z0-9._-]/', '', (string) ( $settings['gemini_model'] ?? 'gemini-3.5-flash-lite' ) );
		if ( $primary_model === '' ) {
			$primary_model = 'gemini-3.5-flash-lite';
		}

		$models_to_try = array( $primary_model );
		if ( $allow_fallback ) {
			foreach ( array( 'gemini-3.5-flash-lite', 'gemini-3.1-flash-lite', 'gemma-4-31b-it', 'gemma-4-26b-a4b-it' ) as $fb_model ) {
				if ( ! in_array( $fb_model, $models_to_try, true ) ) {
					$models_to_try[] = $fb_model;
				}
			}
		}

		$hashtags_count = max( 0, min( 10, absint( $settings['gemini_hashtags_count'] ?? 5 ) ) );
		$system_prompt  = self::get_default_pinterest_prompt( $hashtags_count );
		$custom_extra   = trim( (string) ( $settings['gemini_custom_prompt'] ?? '' ) );
		if ( $custom_extra !== '' ) {
			$system_prompt .= "\n\nADDITIONAL USER INSTRUCTIONS:\n" . $custom_extra;
		}

		$safe_existing = ( ! self::is_noise_description( $existing_desc ) ) ? trim( $existing_desc ) : '';
		$safe_excerpt  = trim( wp_strip_all_tags( self::clean_text_entities( (string) $article_excerpt ) ) );
		if ( mb_strlen( $safe_excerpt, 'UTF-8' ) > 700 ) {
			$safe_excerpt = mb_substr( $safe_excerpt, 0, 700, 'UTF-8' );
		}

		$user_lines = array(
			'Pin Title: ' . self::clean_text_entities( (string) $title ),
		);
		if ( ! empty( $board_name ) ) {
			$user_lines[] = 'Pinterest Board / Category: ' . self::clean_text_entities( (string) $board_name );
		}
		if ( $safe_existing !== '' ) {
			$user_lines[] = 'Reference Pin Note: ' . $safe_existing;
		}
		if ( $safe_excerpt !== '' ) {
			$user_lines[] = 'Article Snippet: ' . $safe_excerpt;
		}
		$user_lines[] = "\nWrite the final Pinterest Pin description now:";

		$payload = array(
			'systemInstruction' => array(
				'parts' => array(
					array( 'text' => $system_prompt ),
				),
			),
			'contents' => array(
				array(
					'role'  => 'user',
					'parts' => array(
						array( 'text' => implode( "\n", $user_lines ) ),
					),
				),
			),
			'generationConfig' => array(
				'temperature'     => 0.75,
				'maxOutputTokens' => 1024,
			),
		);

		$last_error = null;
		foreach ( $models_to_try as $try_model ) {
			$endpoint = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode( $try_model ) . ':generateContent';
			$response = wp_remote_post(
				$endpoint,
				array(
					'timeout' => 30,
					'headers' => array(
						'Content-Type'   => 'application/json',
						'x-goog-api-key' => $api_key,
					),
					'body'    => wp_json_encode( $payload ),
				)
			);

			if ( is_wp_error( $response ) ) {
				$last_error = new WP_Error( 'gemini_http_error', $response->get_error_message() );
				break;
			}

			$code = (int) wp_remote_retrieve_response_code( $response );
			$raw  = wp_remote_retrieve_body( $response );
			$data = json_decode( $raw, true );

			if ( $code < 200 || $code >= 300 ) {
				$err_msg    = $data['error']['message'] ?? ( 'HTTP ' . $code );
				$last_error = new WP_Error( 'gemini_api_error', $err_msg );
				// Retry next high-quota model only on quota/rate-limit or unavailable/deprecated model.
				if ( $allow_fallback && ( in_array( $code, array( 404, 429, 503 ), true ) || stripos( $err_msg, 'no longer available' ) !== false || stripos( $err_msg, 'quota' ) !== false ) ) {
					error_log( '[YSF Crochet Spy Gemini] Model ' . $try_model . ' failed (' . $code . '), trying fallback...' );
					continue;
				}
				return $last_error;
			}

			$parts = $data['candidates'][0]['content']['parts'] ?? array();
			if ( empty( $parts ) || ! is_array( $parts ) ) {
				$last_error = new WP_Error( 'gemini_empty_response', 'Gemini returned an empty response.' );
				continue;
			}

			$chunks = array();
			foreach ( $parts as $part ) {
				if ( ! is_array( $part ) || ! empty( $part['thought'] ) ) {
					continue;
				}
				if ( isset( $part['text'] ) && is_string( $part['text'] ) && trim( $part['text'] ) !== '' ) {
					$chunks[] = trim( $part['text'] );
				}
			}

			$output = trim( implode( ' ', $chunks ) );
			// Strip accidental wrapping quotes, markdown bold/italics/code ticks, or preamble labels.
			$output = preg_replace( '/^```[a-z]*\s*|\s*```$/i', '', $output );
			$output = preg_replace( '/^(?:pinterest\s+)?description\s*:\s*/i', '', $output );
			$output = str_replace( array( '**', '__', '`' ), '', $output );
			$output = trim( $output, " \t\n\r\0\x0B\"'" );
			$output = trim( preg_replace( '/\s+/u', ' ', $output ) );

			if ( $output === '' || self::is_noise_description( $output ) ) {
				$last_error = new WP_Error( 'gemini_invalid_output', 'Gemini output was empty or filtered.' );
				continue;
			}

			return self::trim_pinterest_description( $output, 495 );
		}

		return $last_error ?: new WP_Error( 'gemini_failed', 'Gemini request failed.' );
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

		// Auto-detect CSV delimiter (comma, semicolon, or tab) for Excel/Google Sheets compatibility
		$first_line = fgets( $handle );
		if ( false === $first_line ) {
			fclose( $handle );
			wp_send_json_error( 'Empty CSV.' );
		}
		$delimiter = ',';
		$comma_count = substr_count( $first_line, ',' );
		$semi_count  = substr_count( $first_line, ';' );
		$tab_count   = substr_count( $first_line, "\t" );
		if ( $semi_count > $comma_count && $semi_count >= $tab_count ) {
			$delimiter = ';';
		} elseif ( $tab_count > $comma_count && $tab_count > $semi_count ) {
			$delimiter = "\t";
		}
		rewind( $handle );

		$header = fgetcsv( $handle, 0, $delimiter );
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

		while ( ( $row = fgetcsv( $handle, 0, $delimiter ) ) !== false ) {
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

	private function is_safe_remote_url( $url ) {
		$url = trim( (string) $url );
		if ( empty( $url ) || ! filter_var( $url, FILTER_VALIDATE_URL ) ) {
			return false;
		}
		$parsed = wp_parse_url( $url );
		$scheme = strtolower( $parsed['scheme'] ?? '' );
		$host   = strtolower( $parsed['host'] ?? '' );
		if ( ! in_array( $scheme, array( 'http', 'https' ), true ) || empty( $host ) ) {
			return false;
		}
		if ( in_array( $host, array( 'localhost', '127.0.0.1', '::1', '0.0.0.0', '169.254.169.254' ), true ) || preg_match( '/\.(local|internal|localhost)$/', $host ) ) {
			return false;
		}
		if ( function_exists( 'wp_http_validate_url' ) && ! wp_http_validate_url( $url ) ) {
			return false;
		}
		$ip = filter_var( $host, FILTER_VALIDATE_IP ) ? $host : gethostbyname( $host );
		if ( filter_var( $ip, FILTER_VALIDATE_IP ) && ! filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
			return false;
		}
		return true;
	}

	public function ajax_single_url() {
		check_ajax_referer( 'ysf_crochet_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Permission denied.' );
		}

		$url = isset( $_POST['url'] ) ? trim( wp_unslash( $_POST['url'] ) ) : '';
		if ( ! $this->is_safe_remote_url( $url ) ) {
			wp_send_json_error( 'Invalid or disallowed URL provided.' );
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

		$existing = $this->get_settings();
		$gemini_api_key = isset( $_POST['gemini_api_key'] )
			? trim( sanitize_text_field( wp_unslash( $_POST['gemini_api_key'] ) ) )
			: $existing['gemini_api_key'];
		$gemini_model = isset( $_POST['gemini_model'] )
			? preg_replace( '/[^a-zA-Z0-9._-]/', '', sanitize_text_field( wp_unslash( $_POST['gemini_model'] ) ) )
			: $existing['gemini_model'];
		if ( $gemini_model === '' ) {
			$gemini_model = 'gemini-3.5-flash-lite';
		}
		$gemini_hashtags_count = isset( $_POST['gemini_hashtags_count'] )
			? max( 0, min( 10, absint( $_POST['gemini_hashtags_count'] ) ) )
			: $existing['gemini_hashtags_count'];
		$gemini_custom_prompt = isset( $_POST['gemini_custom_prompt'] )
			? sanitize_textarea_field( wp_unslash( $_POST['gemini_custom_prompt'] ) )
			: $existing['gemini_custom_prompt'];

		$settings = array(
			'render_engine'         => 'php_gd',
			'post_status'           => sanitize_key( $_POST['post_status'] ?? 'publish' ),
			'autopilot_enabled'     => ! empty( $_POST['autopilot_enabled'] ) ? 1 : 0,
			'autopilot_interval'    => sanitize_key( $_POST['autopilot_interval'] ?? 'ysf_crochet_15min' ),
			'site_brand_name'       => sanitize_text_field( $_POST['site_brand_name'] ?? get_bloginfo( 'name' ) ),
			'badge_color'           => $clean_colors[0],
			'badge_colors'          => $badge_colors_str,
			'template_rotation'     => ! empty( $_POST['template_rotation'] ) ? 1 : 0,
			'gemini_enabled'        => ! empty( $_POST['gemini_enabled'] ) ? 1 : 0,
			'gemini_api_key'        => $gemini_api_key,
			'gemini_model'          => $gemini_model,
			'gemini_hashtags_count' => $gemini_hashtags_count,
			'gemini_custom_prompt'  => $gemini_custom_prompt,
		);

		update_option( 'ysf_crochet_settings', $settings );
		$this->init_cron_worker();

		wp_send_json_success( __( 'Settings saved successfully.', 'ysf-blog' ) );
	}

	/**
	 * Fetch live text-generation Gemini models available for the given API key.
	 */
	public function ajax_gemini_fetch_models() {
		check_ajax_referer( 'ysf_crochet_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Permission denied.' );
		}

		$settings = $this->get_settings();
		$api_key  = isset( $_POST['api_key'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['api_key'] ) ) ) : '';
		if ( $api_key === '' ) {
			$api_key = $settings['gemini_api_key'];
		}
		if ( $api_key === '' ) {
			wp_send_json_error( 'Please enter your Gemini API Key first.' );
		}

		$response = wp_remote_get(
			'https://generativelanguage.googleapis.com/v1beta/models?pageSize=100',
			array(
				'timeout' => 20,
				'headers' => array(
					'x-goog-api-key' => $api_key,
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			wp_send_json_error( 'Request failed: ' . $response->get_error_message() );
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( $code < 200 || $code >= 300 ) {
			$msg = $data['error']['message'] ?? ( 'HTTP ' . $code );
			wp_send_json_error( 'Gemini API error: ' . $msg );
		}

		$models = array();
		foreach ( (array) ( $data['models'] ?? array() ) as $m ) {
			if ( ! is_array( $m ) ) {
				continue;
			}
			$methods = isset( $m['supportedGenerationMethods'] ) ? (array) $m['supportedGenerationMethods'] : array();
			if ( ! in_array( 'generateContent', $methods, true ) ) {
				continue;
			}
			$raw_name = (string) ( $m['name'] ?? '' );
			$id       = preg_replace( '#^models/#', '', $raw_name );
			if ( $id === '' || ( strpos( $id, 'gemini' ) === false && strpos( $id, 'gemma' ) === false ) ) {
				continue;
			}
			// Filter out non-copywriting specialized models.
			if ( preg_match( '/(embedding|imagen|veo|tts|aqa|native-audio|audio|robotics|computer-use|image-generation|live)/i', $id ) ) {
				continue;
			}
			$label    = ! empty( $m['displayName'] ) ? ( $m['displayName'] . ' (' . $id . ')' ) : $id;
			$models[] = array(
				'id'    => $id,
				'label' => $label,
			);
		}

		usort( $models, function( $a, $b ) {
			return strcmp( $b['id'], $a['id'] );
		} );

		if ( empty( $models ) ) {
			wp_send_json_error( 'No compatible Gemini text models were returned for this API key.' );
		}

		wp_send_json_success( array( 'models' => $models ) );
	}

	/**
	 * Test Gemini connection & preview a generated Pinterest SEO description.
	 */
	public function ajax_gemini_test() {
		check_ajax_referer( 'ysf_crochet_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Permission denied.' );
		}

		$settings = $this->get_settings();
		if ( isset( $_POST['api_key'] ) && trim( (string) wp_unslash( $_POST['api_key'] ) ) !== '' ) {
			$settings['gemini_api_key'] = trim( sanitize_text_field( wp_unslash( $_POST['api_key'] ) ) );
		}
		if ( isset( $_POST['model'] ) && trim( (string) wp_unslash( $_POST['model'] ) ) !== '' ) {
			$settings['gemini_model'] = preg_replace( '/[^a-zA-Z0-9._-]/', '', sanitize_text_field( wp_unslash( $_POST['model'] ) ) );
		}
		if ( isset( $_POST['hashtags_count'] ) ) {
			$settings['gemini_hashtags_count'] = max( 0, min( 10, absint( $_POST['hashtags_count'] ) ) );
		}
		if ( isset( $_POST['custom_prompt'] ) ) {
			$settings['gemini_custom_prompt'] = sanitize_textarea_field( wp_unslash( $_POST['custom_prompt'] ) );
		}

		$sample_title   = 'Puffy Penguin Crochet Pattern – Easy Amigurumi Tutorial for Beginners';
		$sample_board   = 'Crochet Amigurumi & Toys';
		$sample_excerpt = 'Learn how to crochet an adorable puffy penguin with this easy-to-follow amigurumi tutorial. Soft plushie perfect for beginners, baby gifts, and cozy winter nursery decor.';

		$result = $this->generate_gemini_pinterest_description( $sample_title, $sample_board, $sample_excerpt, '', $settings, false );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( $result->get_error_message() );
		}

		wp_send_json_success( array(
			'description' => $result,
			'char_count'  => mb_strlen( $result, 'UTF-8' ),
			'model'       => $settings['gemini_model'],
		) );
	}

	/**
	 * Regenerate Pinterest description(s) using Gemini (single row or fix bad/disclosure rows).
	 */
	public function ajax_regen_desc() {
		check_ajax_referer( 'ysf_crochet_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Permission denied.' );
		}

		global $wpdb;
		$settings = $this->get_settings();
		if ( empty( $settings['gemini_api_key'] ) ) {
			wp_send_json_error( 'Please add your Gemini API Key in Tab 3 (Auto-Pilot Settings) first.' );
		}

		$item_id = isset( $_POST['item_id'] ) ? absint( $_POST['item_id'] ) : 0;
		$mode    = isset( $_POST['mode'] ) ? sanitize_key( $_POST['mode'] ) : 'single';

		$rows = array();
		if ( $mode === 'single' && $item_id > 0 ) {
			$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$this->table_name} WHERE id = %d", $item_id ) );
			if ( $row ) {
				$rows[] = $row;
			}
		} elseif ( $mode === 'fix_bad' ) {
			$candidates = $wpdb->get_results( "SELECT * FROM {$this->table_name} WHERE status IN ('wajd', 'completed', 'done') ORDER BY id DESC LIMIT 50" );
			foreach ( (array) $candidates as $cand ) {
				if ( self::is_noise_description( $cand->pin_desc ) ) {
					$rows[] = $cand;
				}
				if ( count( $rows ) >= 15 ) {
					break;
				}
			}
		}

		if ( empty( $rows ) ) {
			wp_send_json_success( array(
				'updated' => 0,
				'message' => 'No disclosure or empty descriptions found to fix.',
			) );
		}

		$updated = 0;
		$last_desc = '';
		$errors = array();
		foreach ( $rows as $row ) {
			$title = self::clean_text_entities( $row->pin_title ?: $row->source_title );
			if ( $title === '' ) {
				continue;
			}
			$excerpt = '';
			if ( ! empty( $row->post_id ) ) {
				$post_obj = get_post( (int) $row->post_id );
				if ( $post_obj && ! empty( $post_obj->post_content ) ) {
					$excerpt = wp_strip_all_tags( $post_obj->post_content );
				}
			}
			$ai_desc = $this->generate_gemini_pinterest_description( $title, $row->board_name, $excerpt, $row->source_desc, $settings );
			if ( is_wp_error( $ai_desc ) ) {
				$errors[] = '#' . $row->id . ': ' . $ai_desc->get_error_message();
				continue;
			}
			$wpdb->update(
				$this->table_name,
				array( 'pin_desc' => $ai_desc ),
				array( 'id' => $row->id )
			);
			$last_desc = $ai_desc;
			$updated++;
		}

		if ( $updated === 0 && ! empty( $errors ) ) {
			wp_send_json_error( implode( ' | ', $errors ) );
		}

		wp_send_json_success( array(
			'updated'     => $updated,
			'description' => $last_desc,
			'trimmed'     => wp_trim_words( $last_desc, 12 ),
			'message'     => sprintf( 'Regenerated %d description(s) with %s!', $updated, $settings['gemini_model'] ),
		) );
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

		$bytes = base64_decode( $m[1], true );
		if ( empty( $bytes ) || strlen( $bytes ) < 1000 || strlen( $bytes ) > 8 * 1024 * 1024 ) {
			wp_send_json_error( 'Decoded PNG image is invalid or exceeds 8 MB limit.' );
		}
		if ( 0 !== strpos( $bytes, "\x89PNG\r\n\x1a\n" ) ) {
			wp_send_json_error( 'Uploaded payload is not a valid PNG file.' );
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
			$export_desc = ( ! self::is_noise_description( $pin->pin_desc ) )
				? $pin->pin_desc
				: ( ( ! self::is_noise_description( $pin->source_desc ) ) ? $pin->source_desc : $pin->pin_desc );
			fputcsv( $output, array(
				self::clean_text_entities( $pin->pin_title ?: $pin->source_title ),
				$pin->pin_image_url,
				self::clean_text_entities( $pin->board_name ?: 'Crochet Patterns' ),
				'', // Thumbnail
				self::clean_text_entities( $export_desc ),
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

	/**
	 * Repair already-published posts in the queue that are missing a Featured Image
	 * (e.g. WebP sideload failures prior to v1.5.7).
	 */
	public function ajax_fix_missing_images() {
		$nonce = isset( $_REQUEST['nonce'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'ysf_crochet_nonce' ) ) {
			wp_send_json_error( 'Security check failed.' );
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Permission denied.' );
		}

		global $wpdb;
		$rows = $wpdb->get_results( "SELECT * FROM {$this->table_name} WHERE post_id > 0 AND status IN ('wajd','done','completed') ORDER BY id DESC LIMIT 100" );

		$fixed   = 0;
		$skipped = 0;
		$failed  = 0;

		foreach ( (array) $rows as $row ) {
			$post_id = (int) $row->post_id;
			if ( ! $post_id || ! get_post( $post_id ) ) {
				continue;
			}
			if ( has_post_thumbnail( $post_id ) ) {
				$skipped++;
				continue;
			}

			$title      = $row->pin_title ?: ( $row->source_title ?: get_the_title( $post_id ) );
			$candidates = array();
			if ( ! empty( $row->source_url ) && filter_var( $row->source_url, FILTER_VALIDATE_URL ) ) {
				$re_scraped = $this->scrape_recipe_source( $row->source_url );
				if ( ! is_wp_error( $re_scraped ) && ! empty( $re_scraped['image_url'] ) ) {
					$candidates[] = $re_scraped['image_url'];
				}
			}
			if ( ! empty( $row->source_image ) && filter_var( $row->source_image, FILTER_VALIDATE_URL ) ) {
				$candidates[] = $row->source_image;
			}

			$attached = false;
			foreach ( array_unique( $candidates ) as $cand_url ) {
				$aid = $this->sideload_image_to_media( $cand_url, $title, $post_id );
				if ( $aid && ! is_wp_error( $aid ) ) {
					set_post_thumbnail( $post_id, $aid );
					$attached = true;
					break;
				}
			}

			if ( $attached ) {
				$fixed++;
			} else {
				$failed++;
			}
		}

		wp_send_json_success( array(
			'fixed'   => $fixed,
			'skipped' => $skipped,
			'failed'  => $failed,
			'message' => sprintf( 'Fixed %d posts missing Featured Image (%d already OK, %d failed).', $fixed, $skipped, $failed ),
		) );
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
		
		$image_candidates = array();
		if ( ! empty( $scraped['image_url'] ) && filter_var( $scraped['image_url'], FILTER_VALIDATE_URL ) ) {
			$image_candidates[] = $scraped['image_url'];
		}
		if ( ! empty( $item->source_image ) && filter_var( $item->source_image, FILTER_VALIDATE_URL ) ) {
			$image_candidates[] = $item->source_image;
		}
		$image_candidates = array_values( array_unique( $image_candidates ) );
		$best_image       = $image_candidates[0] ?? '';

		// 2. GENERATE PUNCHY 3-WORD TITLE VIA PHP (NO AI NEEDED)
		$title_design = $this->generate_short_title_php( $post_title );

		// 3. CLASSIFY BOARD & SEO PINTEREST META (GEMINI AI WITH CLEAN FALLBACK)
		$board_name = ! empty( $item->board_name ) ? self::clean_text_entities( $item->board_name ) : $this->classify_board_php( $post_title, $scraped['recipe_category'] ?? '' );

		// Build a clean fallback description — prefer CSV source_desc over scraped schema, and never keep disclosures.
		$fallback_desc = '';
		if ( ! self::is_noise_description( $item->source_desc ?? '' ) ) {
			$fallback_desc = self::clean_text_entities( $item->source_desc );
		} elseif ( ! self::is_noise_description( $scraped['recipe_desc'] ?? '' ) ) {
			$fallback_desc = self::clean_text_entities( $scraped['recipe_desc'] );
		} else {
			$fallback_desc = $post_title . ' — Free crochet pattern with easy step-by-step instructions. Perfect for beginners and experienced makers!';
		}

		$pin_desc = $fallback_desc;
		if ( ! empty( $settings['gemini_enabled'] ) && ! empty( $settings['gemini_api_key'] ) ) {
			$excerpt_for_ai = ! empty( $scraped['clean_html'] ) ? wp_strip_all_tags( $scraped['clean_html'] ) : '';
			$ai_desc        = $this->generate_gemini_pinterest_description( $post_title, $board_name, $excerpt_for_ai, $fallback_desc, $settings );
			if ( ! is_wp_error( $ai_desc ) && ! empty( $ai_desc ) ) {
				$pin_desc = $ai_desc;
			} else {
				$err_text = is_wp_error( $ai_desc ) ? $ai_desc->get_error_message() : 'Empty AI output';
				error_log( '[YSF Crochet Spy Gemini] Failed for item #' . $item_id . ': ' . $err_text );
			}
		}

		// 4. SIDELOAD FEATURED IMAGE TO MEDIA LIBRARY (Try scraped image, then CSV fallback)
		$attach_id      = 0;
		$food_image_url = $best_image;
		foreach ( $image_candidates as $cand_img ) {
			$try_id = $this->sideload_image_to_media( $cand_img, $post_title );
			if ( $try_id && ! is_wp_error( $try_id ) ) {
				$attach_id      = $try_id;
				$food_image_url = wp_get_attachment_url( $attach_id ) ?: $cand_img;
				break;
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
		if ( ! $this->is_safe_remote_url( $url ) ) {
			return new WP_Error( 'invalid_url', 'Disallowed or unsafe source URL.' );
		}
		$response = wp_safe_remote_get( $url, array(
			'timeout'    => 30,
			'sslverify'  => true,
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
		$json_ld_image_map = array();
		if ( $script_nodes && $script_nodes->length > 0 ) {
			$parsed_json_blocks = array();
			foreach ( $script_nodes as $s_node ) {
				$json = json_decode( trim( $s_node->textContent ), true );
				if ( ! $json || ! is_array( $json ) ) {
					continue;
				}
				$parsed_json_blocks[] = $json;
				if ( isset( $json['@graph'] ) && is_array( $json['@graph'] ) ) {
					foreach ( $json['@graph'] as $g_item ) {
						if ( is_array( $g_item ) && ! empty( $g_item['@id'] ) ) {
							$img_url_cand = $g_item['url'] ?? ( $g_item['contentUrl'] ?? '' );
							if ( ! empty( $img_url_cand ) && is_string( $img_url_cand ) ) {
								$json_ld_image_map[ $g_item['@id'] ] = trim( $img_url_cand );
							}
						}
					}
				}
			}

			$target_types = array( 'Recipe', 'HowTo', 'Article', 'BlogPosting', 'NewsArticle' );
			foreach ( $parsed_json_blocks as $json ) {
				$candidates = array();
				if ( isset( $json['@type'] ) ) {
					$candidates[] = $json;
				}
				if ( isset( $json['@graph'] ) && is_array( $json['@graph'] ) ) {
					foreach ( $json['@graph'] as $g_item ) {
						if ( is_array( $g_item ) ) {
							$candidates[] = $g_item;
						}
					}
				}

				$found_item = null;
				foreach ( $candidates as $cand_item ) {
					$types = isset( $cand_item['@type'] ) ? (array) $cand_item['@type'] : array();
					if ( array_intersect( $types, $target_types ) ) {
						$found_item = $cand_item;
						break;
					}
				}

				if ( $found_item ) {
					$recipe_schema = $found_item;
					if ( empty( $title ) && ! empty( $found_item['headline'] ) && is_string( $found_item['headline'] ) ) {
						$title = $found_item['headline'];
					} elseif ( empty( $title ) && ! empty( $found_item['name'] ) && is_string( $found_item['name'] ) ) {
						$title = $found_item['name'];
					}

					if ( empty( $image ) ) {
						$img_candidates = array();
						if ( ! empty( $found_item['image'] ) ) {
							$raw_img = $found_item['image'];
							if ( is_string( $raw_img ) ) {
								$img_candidates[] = $raw_img;
							} elseif ( is_array( $raw_img ) ) {
								if ( ! empty( $raw_img['url'] ) ) {
									$img_candidates[] = $raw_img['url'];
								}
								if ( ! empty( $raw_img['contentUrl'] ) ) {
									$img_candidates[] = $raw_img['contentUrl'];
								}
								if ( ! empty( $raw_img['@id'] ) && isset( $json_ld_image_map[ $raw_img['@id'] ] ) ) {
									$img_candidates[] = $json_ld_image_map[ $raw_img['@id'] ];
								}
								if ( isset( $raw_img[0] ) ) {
									if ( is_string( $raw_img[0] ) ) {
										$img_candidates[] = $raw_img[0];
									} elseif ( is_array( $raw_img[0] ) && ! empty( $raw_img[0]['url'] ) ) {
										$img_candidates[] = $raw_img[0]['url'];
									}
								}
							}
						}
						if ( ! empty( $found_item['thumbnailUrl'] ) && is_string( $found_item['thumbnailUrl'] ) ) {
							$img_candidates[] = $found_item['thumbnailUrl'];
						}
						foreach ( $img_candidates as $cand_url ) {
							$cand_url = trim( (string) $cand_url );
							if ( filter_var( $cand_url, FILTER_VALIDATE_URL ) ) {
								$image = $cand_url;
								break;
							}
						}
					}
					break;
				}
			}
		}

		// Clean competitor brand suffixes from title (e.g. "Thunfisch Nudelsalat – elenarezepte" or " | Chefkoch")
		$title = preg_replace( '/\s*[\-\–\|•]\s*([a-z0-9\.\-]+\.[a-z]{2,}|[A-Za-z0-9\s]{3,25})$/iu', '', $title );
		$title = trim( $title );

		// 3. SELECT MAIN ARTICLE CONTAINER (SCORE CANDIDATES TO AVOID GRABBING SIDEBAR/HEADER CARDS)
		$content_node = $this->find_best_content_node( $xpath );

		// Fallback image from selected article container or featured image (never from unrelated header/sidebar cards)
		if ( empty( $image ) || ! filter_var( $image, FILTER_VALIDATE_URL ) ) {
			$img_search_scope = $content_node ?: $dom->documentElement;
			$img_nodes = $xpath->query(
				'.//img[contains(@class, "l-single-featured") or contains(@class, "wp-post-image") or contains(@class, "featured")] | .//figure//img | .//img',
				$img_search_scope
			);
			if ( $img_nodes && $img_nodes->length > 0 ) {
				foreach ( $img_nodes as $in ) {
					// Skip card thumbnails from related-post widgets
					$in_class = $in instanceof DOMElement ? strtolower( $in->getAttribute( 'class' ) ) : '';
					if ( strpos( $in_class, 'card' ) !== false && strpos( $in_class, 'featured' ) === false ) {
						continue;
					}
					$cand = $in->getAttribute( 'data-src' ) ?: ( $in->getAttribute( 'data-lazy-src' ) ?: ( $in->getAttribute( 'data-orig-file' ) ?: $in->getAttribute( 'src' ) ) );
					$cand = trim( (string) $cand );
					if ( filter_var( $cand, FILTER_VALIDATE_URL ) && ! preg_match( '/(avatar|logo|gravatar|icon|emoji|s\.w\.org)/i', $cand ) ) {
						$image = $cand;
						break;
					}
				}
			}
		}

		// 4. CLEAN ARTICLE BODY (DEEP NOISE REMOVAL)
		$clean_blocks = array();

		if ( $content_node ) {
			// Strip noise nodes beforehand
			$noise_query = './/nav | .//aside | .//footer | .//header | .//script | .//style | .//noscript | .//form | .//button'
				. ' | .//*[contains(@class, "breadcrumb") or contains(@id, "breadcrumb") or contains(@class, "breadcrumbs")'
				. ' or contains(@class, "rank-math-breadcrumb") or contains(@class, "yoast-breadcrumb")'
				. ' or contains(@id, "toc_container") or contains(@class, "toc_numbered") or contains(@class, "ez-toc") or contains(@class, "lwptoc")'
				. ' or contains(@class, "share") or contains(@class, "social") or contains(@class, "author")'
				. ' or contains(@class, "comment") or contains(@class, "related") or contains(@class, "ad-")'
				. ' or contains(@class, "advertisement") or contains(@class, "sidebar") or contains(@class, "jump")'
				. ' or contains(@class, "print") or contains(@class, "recirc") or contains(@class, "slot-card")'
				. ' or contains(@class, "postmeta") or contains(@class, "sharetop") or contains(@class, "endshare")'
				. ' or contains(@class, "pg-bar") or contains(@class, "pdfend") or contains(@class, "luna-card")'
				. ' or contains(@class, "feast-modern-prev-next") or contains(@class, "fsri-") or contains(@class, "jp-relatedposts")'
				. ' or contains(@class, "sharedaddy")]'
				. ' | .//a[contains(@class, "tasty-pins-banner") and not(contains(@class, "image"))]';

			$noise_nodes = $xpath->query( $noise_query, $content_node );
			if ( $noise_nodes && $noise_nodes->length > 0 ) {
				$to_remove = array();
				foreach ( $noise_nodes as $nn ) {
					if ( $nn === $content_node ) {
						continue;
					}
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

			$child_nodes = $xpath->query( './/h2 | .//h3 | .//h4 | .//p | .//ul | .//ol | .//table | .//blockquote | .//figure | .//picture | .//div[contains(@class, "wp-block-image") or contains(@class, "wp-caption") or contains(@class, "gallery") or contains(@class, "post-image") or contains(@class, "entry-image")] | .//img[not(ancestor::figure) and not(ancestor::p) and not(ancestor::picture) and not(ancestor::div[contains(@class,"wp-block-image") or contains(@class,"wp-caption")])]', $content_node );
			$seen_img_urls = array();
			$processed_elements = array();

			if ( $child_nodes && $child_nodes->length > 0 ) {
				foreach ( $child_nodes as $el ) {
					// Check if inside an already-processed block or embedded printable recipe card plugin container
					$parent = $el->parentNode;
					$is_nested = false;
					while ( $parent && $parent !== $content_node ) {
						if ( in_array( $parent, $processed_elements, true ) ) {
							$is_nested = true;
							break;
						}
						if ( $parent instanceof DOMElement ) {
							$class = $parent->getAttribute( 'class' );
							if ( preg_match( '/\b(wprm-recipe|tasty-recipes|recipe-card|mv-create-card)\b/i', $class ) ) {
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
						if ( preg_match( '/(entry-meta|byline|post-meta|postmeta|author|date|published|breadcrumb)/i', $el_class ) ) {
							continue;
						}
					}

					$img_tags = array();
					if ( 'img' === strtolower( $el->nodeName ) ) {
						$img_tags[] = $el;
					} else {
						foreach ( $el->getElementsByTagName( 'img' ) as $child_img ) {
							$img_tags[] = $child_img;
						}
					}
					$has_img = ! empty( $img_tags );

					if ( $has_img ) {
						$valid_block_imgs = 0;
						$to_remove_imgs   = array();
						foreach ( $img_tags as $img_el ) {
							$raw_src = $img_el->getAttribute( 'data-src' ) ?: ( $img_el->getAttribute( 'data-lazy-src' ) ?: ( $img_el->getAttribute( 'data-original' ) ?: ( $img_el->getAttribute( 'data-orig-file' ) ?: $img_el->getAttribute( 'src' ) ) ) );

							if ( empty( $raw_src ) || 0 === strpos( $raw_src, 'data:' ) || false !== strpos( $raw_src, 'blank.gif' ) ) {
								$srcset = $img_el->getAttribute( 'data-srcset' ) ?: $img_el->getAttribute( 'srcset' );
								if ( empty( $srcset ) && $img_el->parentNode && 'picture' === strtolower( $img_el->parentNode->nodeName ) ) {
									foreach ( $img_el->parentNode->getElementsByTagName( 'source' ) as $src_node ) {
										$cand_set = $src_node->getAttribute( 'data-srcset' ) ?: $src_node->getAttribute( 'srcset' );
										if ( ! empty( $cand_set ) ) {
											$srcset = $cand_set;
											break;
										}
									}
								}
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
						// Text block validation: keep headings (>= 2 chars, e.g. "FAQ", "Gauge"), tables, lists, and meaningful paragraphs
						$tag  = strtolower( $el->nodeName );
						$text = trim( preg_replace( '/\s+/', ' ', $el->textContent ) );
						$min_len = in_array( $tag, array( 'h2', 'h3', 'h4' ), true ) ? 2 : 5;
						if ( mb_strlen( $text, 'UTF-8' ) < $min_len ) {
							continue;
						}

						// Filter breadcrumb keywords, navigation buttons, and competitor callouts
						if ( preg_match( '/^(startseite|home|zurück|übersicht|kategorien|rezepte\s*>|rezept\s*drucken|springe\s*zu|jump\s*to)/iu', $text ) ) {
							continue;
						}

						// Filter noise: social callouts, affiliate disclosures, ads, newsletter popups, buy printable buttons
						if ( preg_match( '/(follow me on|subscribe to|newsletter|leave a comment|pin this pattern|share on facebook|sponsored post|disclosure:|affiliate links? may be used|this post contains affiliate|buy the ad-free|purchase the printable|get the pdf on etsy|ravelry store|all rights reserved|privacy policy|jump to pattern|print pattern|you might also like|more patterns you will love|download your free pdf|preparing your free pdf)/i', $text ) ) {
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

	/**
	 * Score and select the primary article body container across diverse WP themes
	 * without falling victim to document-order sidebar/header <article> cards.
	 */
	private function find_best_content_node( DOMXPath $xpath ) {
		$priority_selectors = array(
			'//div[contains(@class, "entry-content")]',
			'//div[contains(@class, "post-content")]',
			'//div[contains(@class, "page-content")]',
			'//div[contains(@class, "article-content")]',
			'//div[contains(@class, "post__content")]',
			'//div[contains(@class, "single-content")]',
			'//div[contains(@class, "post-body")]',
			'//div[contains(@class, "article-body")]',
			'//div[contains(@class, "rich-text")]',
			'//div[contains(@class, "elementor-widget-theme-post-content")]',
			'//*[@itemprop="articleBody"]',
		);

		$best_node  = null;
		$best_score = 0;

		foreach ( $priority_selectors as $sel ) {
			$nodes = $xpath->query( $sel );
			if ( ! $nodes || $nodes->length === 0 ) {
				continue;
			}
			foreach ( $nodes as $node ) {
				$score = $this->score_content_candidate( $xpath, $node );
				if ( $score > $best_score ) {
					$best_score = $score;
					$best_node  = $node;
				}
			}
		}

		if ( $best_node && $best_score >= 300 ) {
			return $best_node;
		}

		// Fallback: score semantic <main> and <article> elements so rich containers beat tiny cards
		$fallback_nodes = $xpath->query( '//main | //article' );
		if ( $fallback_nodes && $fallback_nodes->length > 0 ) {
			foreach ( $fallback_nodes as $node ) {
				$cls = $node instanceof DOMElement ? strtolower( $node->getAttribute( 'class' ) ) : '';
				if ( preg_match( '/\b(card|teaser|related|grid-item|mini)\b/', $cls ) ) {
					continue;
				}
				$score = $this->score_content_candidate( $xpath, $node );
				if ( $score > $best_score ) {
					$best_score = $score;
					$best_node  = $node;
				}
			}
		}

		return $best_node;
	}

	/**
	 * Compute richness score for a DOM content container candidate.
	 */
	private function score_content_candidate( DOMXPath $xpath, DOMNode $node ) {
		$p_count  = $xpath->query( './/p', $node )->length;
		$h_count  = $xpath->query( './/h2 | .//h3 | .//h4', $node )->length;
		$st_count = $xpath->query( './/ul | .//ol | .//table', $node )->length;
		$text_len = mb_strlen( trim( preg_replace( '/\s+/', ' ', $node->textContent ) ), 'UTF-8' );
		return ( $p_count * 120 ) + ( $h_count * 80 ) + ( $st_count * 100 ) + $text_len;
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
		$title = $schema['name'] ?? 'Crochet Pattern';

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

		// Built-in Zero-RAM PHP GD Visual Studio Renderer (24/7 Auto-Pilot!)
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

	/**
	 * Shared remote image downloader + MIME-safe WordPress Media Library sideloader.
	 * Handles .webp, .png, .gif, .jpg accurately and auto-converts WebP/AVIF to JPG via GD if WP rejects MIME.
	 */
	private function download_and_sideload_image( $img_url, $post_id, $file_slug, $desc = '' ) {
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$tmp = download_url( $img_url, 20 );

		// Fallback with Chrome headers if download_url() was blocked by hotlink/UA filters
		if ( is_wp_error( $tmp ) ) {
			$parsed  = wp_parse_url( $img_url );
			$referer = ( ! empty( $parsed['scheme'] ) && ! empty( $parsed['host'] ) ) ? ( $parsed['scheme'] . '://' . $parsed['host'] . '/' ) : '';
			if ( ! $this->is_safe_remote_url( $img_url ) ) {
				return false;
			}
			$res     = wp_safe_remote_get( $img_url, array(
				'timeout'    => 20,
				'sslverify'  => true,
				'user-agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36',
				'headers'    => array(
					'Accept'  => 'image/avif,image/webp,image/png,image/jpeg,*/*;q=0.8',
					'Referer' => $referer,
				),
			) );
			if ( is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) ) {
				return false;
			}
			$body = wp_remote_retrieve_body( $res );
			if ( empty( $body ) ) {
				return false;
			}
			$tmp = wp_tempnam( $file_slug );
			if ( ! $tmp || false === @file_put_contents( $tmp, $body ) ) {
				return false;
			}
		}

		// Resolve real image extension from bytes first, then URL path
		$mime_map = array(
			'image/jpeg' => 'jpg',
			'image/png'  => 'png',
			'image/gif'  => 'gif',
			'image/webp' => 'webp',
			'image/avif' => 'avif',
		);
		$detected_mime = function_exists( 'wp_get_image_mime' ) ? wp_get_image_mime( $tmp ) : false;
		if ( $detected_mime && isset( $mime_map[ $detected_mime ] ) ) {
			$ext = $mime_map[ $detected_mime ];
		} else {
			$path_ext = strtolower( pathinfo( parse_url( $img_url, PHP_URL_PATH ), PATHINFO_EXTENSION ) );
			$ext      = in_array( $path_ext, array( 'jpg', 'jpeg', 'png', 'webp', 'gif' ), true ) ? ( 'jpeg' === $path_ext ? 'jpg' : $path_ext ) : 'jpg';
		}

		$file_array = array(
			'name'     => sanitize_title( $file_slug ) . '_' . time() . '.' . $ext,
			'tmp_name' => $tmp,
		);

		$id = media_handle_sideload( $file_array, $post_id, $desc );
		if ( ! is_wp_error( $id ) ) {
			return $id;
		}

		// Auto-convert WebP/AVIF/unaccepted MIME to JPEG via GD if WordPress rejected native format
		if ( function_exists( 'imagecreatefromstring' ) && function_exists( 'imagejpeg' ) && file_exists( $tmp ) ) {
			$raw_bytes = @file_get_contents( $tmp );
			$gd_img    = $raw_bytes ? @imagecreatefromstring( $raw_bytes ) : false;
			if ( $gd_img ) {
				$jpg_tmp = wp_tempnam( $file_slug . '.jpg' );
				if ( $jpg_tmp && @imagejpeg( $gd_img, $jpg_tmp, 92 ) ) {
					imagedestroy( $gd_img );
					@unlink( $tmp );
					$id = media_handle_sideload( array(
						'name'     => sanitize_title( $file_slug ) . '_' . time() . '.jpg',
						'tmp_name' => $jpg_tmp,
					), $post_id, $desc );
					if ( ! is_wp_error( $id ) ) {
						return $id;
					}
					@unlink( $jpg_tmp );
					return false;
				}
				imagedestroy( $gd_img );
			}
		}

		@unlink( $tmp );
		return false;
	}

	private function sideload_image_to_media( $img_url, $title, $post_id = 0 ) {
		return $this->download_and_sideload_image( $img_url, $post_id, $title, $title );
	}

	public function sideload_content_images( $content, $post_id, $title ) {
		if ( empty( $content ) ) {
			return $content;
		}

		preg_match_all( '/<img[^>]+src=["\']([^"\']+)["\']/i', $content, $matches );
		if ( empty( $matches[1] ) ) {
			return $content;
		}

		$site_url       = get_site_url();
		$site_host      = parse_url( $site_url, PHP_URL_HOST );
		$downloaded_map = array();
		$count          = 0;

		foreach ( array_unique( $matches[1] ) as $img_url ) {
			if ( $count >= 8 ) {
				break; // Sideload up to 8 images per article
			}

			$img_host = parse_url( $img_url, PHP_URL_HOST );
			if ( empty( $img_host ) || $img_host === $site_host ) {
				continue;
			}

			$clean_download_url = strtok( $img_url, '?' );
			$attach_id          = $this->download_and_sideload_image(
				$clean_download_url,
				$post_id,
				$title . '-step-' . ( $count + 1 ),
				sanitize_text_field( $title ) . ' - Step ' . ( $count + 1 )
			);

			if ( $attach_id && ! is_wp_error( $attach_id ) ) {
				$local_url = wp_get_attachment_url( $attach_id );
				if ( $local_url ) {
					$downloaded_map[ $img_url ] = $local_url;
					$count++;
				}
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
		$visual_designs = YSF_Pin_Native_Renderer::get_visual_designs();
		$available_fonts = YSF_Pin_Native_Renderer::get_available_fonts();
		$default_domain = $this->get_default_site_domain();

		// Pick a clean text-free crochet photo for Visual Studio preview
		$sample_preview_image = 'https://images.unsplash.com/photo-1584992236310-6edddc08acff?auto=format&fit=crop&w=1000&q=80';
		$upload_dir = wp_upload_dir();
		$clean_rel  = '/2026/09/lavender-dream-mermaid-plush-free-crochet-pattern.jpg';
		if ( ! empty( $upload_dir['basedir'] ) && file_exists( $upload_dir['basedir'] . $clean_rel ) ) {
			$sample_preview_image = $upload_dir['baseurl'] . $clean_rel;
		} else {
			$latest_posts = get_posts( array( 'numberposts' => 5, 'post_status' => 'publish', 'meta_key' => '_thumbnail_id' ) );
			foreach ( $latest_posts as $lp ) {
				$thumb_url = get_the_post_thumbnail_url( $lp->ID, 'large' );
				if ( $thumb_url ) {
					$sample_preview_image = $thumb_url;
					break;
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
				.ysf-spy-wrap { max-width: 1420px; margin: 18px 18px 40px 0; font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Arial, sans-serif; color: #0f172a; }
				.ysf-spy-wrap * { box-sizing: border-box; }
				@keyframes ysfPulse { 0% { box-shadow: 0 0 0 0 rgba(16,185,129,.55); } 70% { box-shadow: 0 0 0 7px rgba(16,185,129,0); } 100% { box-shadow: 0 0 0 0 rgba(16,185,129,0); } }
				.ysf-pulse-dot { animation: ysfPulse 2s infinite; }

				/* Unified Top Bar */
				.ysf-topbar { background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 16px 22px; margin-bottom: 14px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px; box-shadow: 0 1px 3px rgba(15,23,42,.04); }
				.ysf-topbar-left { display: flex; align-items: center; gap: 14px; flex-wrap: wrap; }
				.ysf-brand-badge { width: 42px; height: 42px; border-radius: 11px; background: linear-gradient(135deg, #e60023, #b8001b); color: #fff; display: flex; align-items: center; justify-content: center; flex-shrink: 0; box-shadow: 0 3px 10px rgba(230,0,35,.22); }
				.ysf-topbar h1 { margin: 0; font-size: 19px; font-weight: 800; color: #0f172a; letter-spacing: -0.01em; line-height: 1.2; }
				.ysf-topbar-sub { font-size: 12px; color: #64748b; margin-top: 2px; display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
				.ysf-status-pill { display: inline-flex; align-items: center; gap: 6px; padding: 3px 10px; border-radius: 99px; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; }
				.ysf-status-pill.is-on { background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; }
				.ysf-status-pill.is-off { background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1; }
				.ysf-topbar-actions { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }

				/* Compact Stats Row */
				.ysf-stat-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; margin-bottom: 14px; }
				.ysf-stat-card { background: #fff; padding: 14px 18px; border-radius: 12px; border: 1px solid #e2e8f0; display: flex; align-items: center; justify-content: space-between; box-shadow: 0 1px 2px rgba(15,23,42,.03); }
				.ysf-stat-card h3 { margin: 0; font-size: 11.5px; color: #64748b; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; }
				.ysf-stat-card .ysf-stat-sub { font-size: 11px; color: #94a3b8; margin-top: 2px; }
				.ysf-stat-card .ysf-stat-num { font-size: 28px; font-weight: 800; color: #0f172a; line-height: 1; letter-spacing: -0.02em; }
				.ysf-stat-card.is-ready { border-left: 4px solid #10b981; }
				.ysf-stat-card.is-ready .ysf-stat-num { color: #059669; }
				.ysf-stat-card.is-done { border-left: 4px solid #2563eb; }
				.ysf-stat-card.is-done .ysf-stat-num { color: #2563eb; }
				.ysf-stat-card.pending { border-left: 4px solid #f59e0b; }
				.ysf-stat-card.pending .ysf-stat-num { color: #d97706; }

				/* Pill Step Tabs */
				.ysf-tabs-nav { display: flex; gap: 6px; background: #f1f5f9; padding: 5px; border-radius: 12px; margin-bottom: 16px; border: 1px solid #e2e8f0; flex-wrap: wrap; }
				.ysf-tab-btn { background: transparent; border: none; padding: 9px 16px; font-size: 13px; font-weight: 700; color: #475569; cursor: pointer; border-radius: 8px; transition: all .15s ease; display: inline-flex; align-items: center; gap: 7px; }
				.ysf-tab-btn:hover { color: #0f172a; background: rgba(255,255,255,.55); }
				.ysf-tab-btn.active { color: #0f172a; background: #ffffff; box-shadow: 0 1px 4px rgba(15,23,42,.09); }
				.ysf-step-num { width: 20px; height: 20px; border-radius: 50%; background: #cbd5e1; color: #334155; font-size: 11px; font-weight: 800; display: inline-flex; align-items: center; justify-content: center; }
				.ysf-tab-btn.active .ysf-step-num { background: #0f172a; color: #fff; }

				/* Panes & Controls */
				.ysf-tab-pane { display: none; background: #fff; padding: 20px; border-radius: 14px; border: 1px solid #e2e8f0; box-shadow: 0 1px 3px rgba(15,23,42,.03); }
				.ysf-tab-pane.active { display: block; }
				.ysf-drop-zone { border: 2px dashed #cbd5e1; padding: 36px; text-align: center; border-radius: 12px; background: #f8fafc; cursor: pointer; transition: border-color .2s; }
				.ysf-drop-zone:hover { border-color: #2563eb; background: #eff6ff; }
				.ysf-btn { background: #2563eb; color: #fff; border: 1px solid transparent; padding: 8px 15px; font-size: 12.5px; font-weight: 700; border-radius: 8px; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; transition: all .15s; line-height: 1.3; }
				.ysf-btn:hover { background: #1d4ed8; color: #fff; }
				.ysf-btn .dashicons { font-size: 16px; width: 16px; height: 16px; line-height: 16px; }
				.ysf-btn-secondary { background: #f8fafc; color: #1e293b; border-color: #cbd5e1; }
				.ysf-btn-secondary:hover { background: #e2e8f0; color: #0f172a; }
				.ysf-btn-danger { background: #fee2e2; color: #b91c1c; border-color: #fecaca; }
				.ysf-btn-danger:hover { background: #ef4444; color: #fff; border-color: #ef4444; }
				.ysf-btn-green { background: #10b981; color: #fff; }
				.ysf-btn-green:hover { background: #059669; color: #fff; }

				.ysf-table { width: 100%; border-collapse: collapse; margin-top: 0; }
				.ysf-table th, .ysf-table td { padding: 11px 14px; text-align: left; border-bottom: 1px solid #f1f5f9; font-size: 13px; }
				.ysf-table th { background: #f8fafc; font-weight: 700; color: #475569; font-size: 11.5px; text-transform: uppercase; letter-spacing: .03em; }
				.ysf-badge { padding: 3px 9px; border-radius: 99px; font-size: 11px; font-weight: 700; text-transform: uppercase; }
				.ysf-badge.pending { background: #fef3c7; color: #b45309; }
				.ysf-badge.processing { background: #e0e7ff; color: #4338ca; }
				.ysf-badge.completed { background: #d1fae5; color: #065f46; }
				.ysf-badge.failed { background: #fee2e2; color: #991b1b; }
				.ysf-form-group { margin-bottom: 18px; }
				.ysf-form-group label { display: block; font-weight: 700; margin-bottom: 6px; color: #1e293b; font-size: 13px; }
				.ysf-form-group input[type="text"], .ysf-form-group select, .ysf-form-group textarea { width: 100%; max-width: 650px; padding: 9px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 13.5px; }

				/* Studio Redesign */
				.ysf-preset-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(156px, 1fr)); gap: 8px; margin-top: 10px; }
				.ysf-preset-card { display: flex; align-items: center; gap: 9px; padding: 9px 11px; border-radius: 10px; border: 1.5px solid #e2e8f0; background: #fff; cursor: pointer; text-align: left; transition: all .15s; font-size: 12px; font-weight: 700; color: #1e293b; line-height: 1.25; }
				.ysf-preset-card:hover { border-color: #94a3b8; background: #f8fafc; transform: translateY(-1px); }
				.ysf-preset-card.is-selected { border-color: #2563eb; background: #eff6ff; color: #1d4ed8; box-shadow: 0 0 0 2px rgba(37,99,235,.15); }
				.ysf-swatch-pair { display: flex; flex-shrink: 0; border-radius: 6px; overflow: hidden; border: 1px solid rgba(15,23,42,.15); width: 28px; height: 28px; }
				.ysf-swatch-pair span { flex: 1; display: block; }

				.ysf-studio-grid { display: grid; grid-template-columns: minmax(0, 1.35fr) minmax(300px, 380px); gap: 20px; align-items: start; }
				.ysf-acc { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; margin-bottom: 10px; overflow: hidden; }
				.ysf-acc summary { list-style: none; padding: 13px 16px; font-size: 13.5px; font-weight: 700; color: #0f172a; cursor: pointer; display: flex; align-items: center; justify-content: space-between; background: #f8fafc; user-select: none; }
				.ysf-acc summary::-webkit-details-marker { display: none; }
				.ysf-acc summary::after { content: '▸'; color: #64748b; font-size: 12px; transition: transform .15s; }
				.ysf-acc[open] summary { border-bottom: 1px solid #e2e8f0; background: #fff; }
				.ysf-acc[open] summary::after { transform: rotate(90deg); }
				.ysf-acc-body { padding: 16px; display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
				.ysf-field label { display: block; font-size: 11.5px; font-weight: 700; color: #475569; margin-bottom: 5px; }
				.ysf-field input[type="text"], .ysf-field input[type="number"], .ysf-field select { width: 100%; padding: 7px 10px; border: 1px solid #cbd5e1; border-radius: 7px; font-size: 13px; background: #fff; }
				.ysf-field input[type="color"] { width: 100%; height: 34px; padding: 2px; border: 1px solid #cbd5e1; border-radius: 7px; cursor: pointer; background: #fff; }
				.ysf-field-full { grid-column: 1 / -1; }
				.ysf-check-row { display: flex; gap: 16px; flex-wrap: wrap; align-items: center; }
				.ysf-check-row label { display: inline-flex; align-items: center; gap: 6px; margin: 0; font-size: 12.5px; font-weight: 600; color: #1e293b; cursor: pointer; }

				.ysf-preview-sticky { position: sticky; top: 44px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 14px; padding: 16px; display: flex; flex-direction: column; align-items: center; }
				.ysf-preview-frame { width: 100%; max-width: 310px; aspect-ratio: 1000 / 2100; border-radius: 14px; overflow: hidden; background: #e2e8f0; border: 1px solid #cbd5e1; display: flex; align-items: center; justify-content: center; position: relative; box-shadow: 0 10px 26px rgba(15,23,42,.1); }
				.ysf-preview-loading { position: absolute; inset: 0; background: rgba(255,255,255,.78); display: none; align-items: center; justify-content: center; font-size: 12.5px; font-weight: 700; color: #0f172a; backdrop-filter: blur(2px); }

				@media (max-width: 1024px) {
					.ysf-stat-grid { grid-template-columns: repeat(2, 1fr); }
					.ysf-studio-grid { grid-template-columns: 1fr; }
					.ysf-acc-body { grid-template-columns: 1fr; }
					.ysf-preview-sticky { position: static; }
				}
			</style>

			<!-- Unified Compact Header + Auto-Pilot Bar -->
			<div class="ysf-topbar">
				<div class="ysf-topbar-left">
					<div class="ysf-brand-badge">
						<span class="dashicons dashicons-pinterest" style="font-size: 22px; width: 22px; height: 22px;"></span>
					</div>
					<div>
						<h1>Crochet Spy &amp; Pin Studio</h1>
						<div class="ysf-topbar-sub">
							<?php if ( $autopilot_active ) : ?>
								<span class="ysf-status-pill is-on"><span class="ysf-pulse-dot" style="width:7px;height:7px;background:#10b981;border-radius:50%;display:inline-block;"></span> Running</span>
							<?php else : ?>
								<span class="ysf-status-pill is-off"><span style="width:7px;height:7px;background:#94a3b8;border-radius:50%;display:inline-block;"></span> Paused</span>
							<?php endif; ?>
							<span>Every <strong><?php echo esc_html( $interval_text ); ?></strong></span>
							<span>&bull;</span>
							<span>Next run: <strong id="ysf-countdown-timer" style="color:#2563eb;" data-seconds="<?php echo esc_attr( max( 0, $next_cron_timestamp ? ( $next_cron_timestamp - time() ) : 0 ) ); ?>"><?php
								if ( ! $autopilot_active ) {
									echo 'Paused';
								} elseif ( $next_cron_timestamp ) {
									$diff = max( 0, $next_cron_timestamp - time() );
									printf( '%02dm %02ds', floor( $diff / 60 ), $diff % 60 );
								} else {
									echo 'Due soon';
								}
							?></strong></span>
							<?php if ( ! empty( $last_processed ) ) : ?>
								<span>&bull;</span>
								<span style="color:#059669;max-width:220px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="<?php echo esc_attr( $last_processed->pin_title ?: $last_processed->source_title ); ?>">Last: <?php echo esc_html( $last_processed->pin_title ?: $last_processed->source_title ); ?></span>
							<?php endif; ?>
						</div>
					</div>
				</div>
				<div class="ysf-topbar-actions">
					<button type="button" class="ysf-btn" id="ysf-quick-toggle-autopilot" style="<?php echo $autopilot_active ? 'background:#dc2626;' : 'background:#16a34a;'; ?>">
						<?php if ( $autopilot_active ) : ?>
							<span class="dashicons dashicons-controls-pause"></span> Pause Auto-Pilot
						<?php else : ?>
							<span class="dashicons dashicons-controls-play"></span> Start Auto-Pilot
						<?php endif; ?>
					</button>
					<button type="button" class="ysf-btn ysf-btn-secondary" id="ysf-btn-process-now">
						<span class="dashicons dashicons-skip-next"></span> Run Next Now
					</button>
				</div>
			</div>

			<!-- Compact Stats Row -->
			<div class="ysf-stat-grid">
				<div class="ysf-stat-card">
					<div><h3>Total Pins</h3><div class="ysf-stat-sub">All imported rows</div></div>
					<div class="ysf-stat-num" id="stat-total"><?php echo esc_html( $total_count ); ?></div>
				</div>
				<div class="ysf-stat-card is-ready">
					<div><h3>Ready to Export</h3><div class="ysf-stat-sub">Finished &amp; pin ready</div></div>
					<div class="ysf-stat-num" id="stat-wajd"><?php echo esc_html( $wajd_count ); ?></div>
				</div>
				<div class="ysf-stat-card is-done">
					<div><h3>Exported</h3><div class="ysf-stat-sub">Downloaded to CSV</div></div>
					<div class="ysf-stat-num" id="stat-done"><?php echo esc_html( $done_count ); ?></div>
				</div>
				<div class="ysf-stat-card pending">
					<div><h3>In Queue</h3><div class="ysf-stat-sub">Waiting for Auto-Pilot</div></div>
					<div class="ysf-stat-num" id="stat-pending"><?php echo esc_html( $pending_count ); ?></div>
				</div>
			</div>

			<!-- Clean 4-Step Tabs -->
			<div class="ysf-tabs-nav">
				<button class="ysf-tab-btn active" data-tab="tab-queue"><span class="ysf-step-num">1</span> Pins &amp; Export</button>
				<button class="ysf-tab-btn" data-tab="tab-upload"><span class="ysf-step-num">2</span> Import CSV / URL</button>
				<button class="ysf-tab-btn" data-tab="tab-settings"><span class="ysf-step-num">3</span> Auto-Pilot Settings</button>
				<button class="ysf-tab-btn" data-tab="tab-template"><span class="ysf-step-num">4</span> Pin Designs</button>
			</div>

			<!-- TAB 1: SHEET & PINS DATABASE -->
			<div id="tab-queue" class="ysf-tab-pane active" style="padding: 20px;">
				
				<!-- Pinterest Bulk Export Control Bar (Clean & Simple) -->
				<div style="background: #ffffff; border: 1px solid #e2e8f0; border-left: 5px solid #e60023; padding: 18px 22px; border-radius: 10px; margin-bottom: 20px; box-shadow: 0 2px 8px rgba(0,0,0,0.03);">
					<div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px;">
						<div>
							<h3 style="margin: 0 0 4px 0; font-size: 16px; color: #0f172a; display: flex; align-items: center; gap: 8px;">
								<span class="dashicons dashicons-pinterest" style="color: #e60023;"></span>
								Pinterest Bulk Pins Exporter (.csv)
							</h3>
							<p style="margin: 0; color: #64748b; font-size: 12px;">
								Downloads ready pins with staggered publish dates and marks them as <strong>Exported</strong>.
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
								<span class="dashicons dashicons-download"></span> Download CSV (<span id="ysf-wajd-btn-count"><?php echo esc_html( $wajd_count ); ?></span> ready)
							</button>

							<button type="button" class="ysf-btn ysf-btn-secondary" id="ysf-reset-done-btn" style="font-size: 12px; padding: 7px 12px;" title="Reset exported pins back to wajd">
								<span class="dashicons dashicons-image-rotate"></span> Reset Exported → Ready
							</button>

							<button type="button" class="ysf-btn ysf-btn-secondary" id="ysf-fix-missing-images-btn" style="font-size: 12px; padding: 7px 12px;" title="Attach missing Featured Images on published posts">
								<span class="dashicons dashicons-format-image"></span> Fix Missing Images
							</button>

							<?php if ( ! empty( $settings['gemini_api_key'] ) ) : ?>
							<button type="button" class="ysf-btn ysf-btn-secondary" id="ysf-fix-ai-descs-btn" style="font-size: 12px; padding: 7px 12px; border-color: #c4b5fd; background: #f5f3ff; color: #5b21b6;" title="Regenerate empty or disclosure Pin descriptions using Gemini AI">
								✨ Fix AI Descs
							</button>
							<?php endif; ?>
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
							🟢 Ready (<?php echo esc_html( $wajd_count ); ?>)
						</button>
						<button type="button" class="ysf-sheet-filter" data-filter="done" style="padding: 6px 14px; border-radius: 20px; font-size: 12px; font-weight: 600; cursor: pointer; border: 1px solid #bfdbfe; background: #dbeafe; color: #1e40af;">
							✅ Exported (<?php echo esc_html( $done_count ); ?>)
						</button>
						<button type="button" class="ysf-sheet-filter" data-filter="pending" style="padding: 6px 14px; border-radius: 20px; font-size: 12px; font-weight: 600; cursor: pointer; border: 1px solid #fde68a; background: #fef3c7; color: #92400e;">
							⏳ Pending (<?php echo esc_html( $pending_count ); ?>)
						</button>
						<?php if ( $failed_count > 0 ) : ?>
						<button type="button" class="ysf-sheet-filter" data-filter="failed" style="padding: 6px 14px; border-radius: 20px; font-size: 12px; font-weight: 600; cursor: pointer; border: 1px solid #fca5a5; background: #fee2e2; color: #991b1b;">
							❌ Failed (<?php echo esc_html( $failed_count ); ?>)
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
					<table class="ysf-table" style="margin-top: 0; min-width: 1050px; font-family: 'Plus Jakarta Sans', 'Helvetica Neue', Arial, sans-serif;">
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
								<tr><td colspan="8" style="text-align: center; color: #94a3b8; padding: 40px;">No pins in sheet yet. Import a CSV file or scrape a single URL to populate your sheet.</td></tr>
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

										<!-- Column 2: Media_URL (Link only — zero image bandwidth) -->
										<td>
											<?php if ( ! empty( $row->pin_image_url ) ) : ?>
												<a href="<?php echo esc_url( $row->pin_image_url ); ?>" target="_blank" rel="noopener" title="<?php echo esc_attr( $row->pin_image_url ); ?>" style="display: inline-flex; align-items: center; gap: 5px; font-size: 12px; color: #2563eb; background: #eff6ff; border: 1px solid #bfdbfe; padding: 4px 10px; border-radius: 6px; text-decoration: none; font-weight: 600; white-space: nowrap;">
													<span class="dashicons dashicons-admin-links" style="font-size: 14px; width: 14px; height: 14px; line-height: 14px;"></span>
													<span>View Pin ↗</span>
												</a>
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
										<td style="color: #475569; font-size: 12px; line-height: 1.4; max-width: 240px;" title="<?php echo esc_attr( $display_desc ); ?>" data-desc-cell="<?php echo esc_attr( $row->id ); ?>">
											<span class="ysf-desc-text"><?php echo esc_html( wp_trim_words( $display_desc, 12 ) ); ?></span>
											<?php if ( 'wajd' === $row_status && ! empty( $settings['gemini_api_key'] ) ) : ?>
												<button type="button" class="ysf-regen-desc-btn" data-id="<?php echo esc_attr( $row->id ); ?>" style="background: none; border: none; cursor: pointer; font-size: 12px; color: #7c3aed; margin-left: 4px; padding: 0;" title="Regenerate viral Pinterest SEO description with Gemini AI">✨</button>
											<?php endif; ?>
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
				<div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 12px; margin-bottom: 14px;">
					<div>
						<h2 style="font-size: 18px; margin: 0 0 6px 0;">Bulk Import From CSV</h2>
						<p style="color: #64748b; margin: 0;">Upload any standard CSV file (<code>.csv</code>, UTF-8 — comma or semicolon separated). The importer auto-detects your columns, skips duplicate URLs, and queues them for Auto-Pilot.</p>
					</div>
					<button type="button" class="ysf-btn ysf-btn-secondary" id="ysf-download-sample-csv" style="white-space: nowrap;">
						<span class="dashicons dashicons-download" style="font-size: 16px; width: 16px; height: 16px;"></span> Download Sample CSV Template
					</button>
				</div>

				<!-- Clean CSV Template Explanation Box -->
				<div style="background: #f8fafc; border: 1px solid #e2e8f0; border-left: 4px solid #2563eb; border-radius: 8px; padding: 14px 18px; margin-bottom: 20px;">
					<div style="font-weight: 700; color: #1e293b; font-size: 13.5px; margin-bottom: 8px;">📋 Required &amp; Optional CSV Columns (First Row Header)</div>
					<div style="overflow-x: auto;">
						<table style="width: 100%; border-collapse: collapse; font-size: 12.5px; background: #fff; border: 1px solid #e2e8f0; border-radius: 6px;">
							<thead>
								<tr style="background: #f1f5f9; text-align: left; color: #334155;">
									<th style="padding: 8px 10px; border-bottom: 1px solid #e2e8f0;">Recommended Column</th>
									<th style="padding: 8px 10px; border-bottom: 1px solid #e2e8f0;">Status</th>
									<th style="padding: 8px 10px; border-bottom: 1px solid #e2e8f0;">Also Accepted Aliases</th>
									<th style="padding: 8px 10px; border-bottom: 1px solid #e2e8f0;">Example Value</th>
								</tr>
							</thead>
							<tbody style="color: #475569;">
								<tr>
									<td style="padding: 7px 10px; border-bottom: 1px solid #f1f5f9;"><code>Destination URL</code></td>
									<td style="padding: 7px 10px; border-bottom: 1px solid #f1f5f9;"><span style="background: #fee2e2; color: #b91c1c; padding: 2px 7px; border-radius: 99px; font-weight: 600; font-size: 11px;">Required</span></td>
									<td style="padding: 7px 10px; border-bottom: 1px solid #f1f5f9;"><code>Link</code>, <code>URL</code>, <code>Source URL</code>, <code>Article URL</code></td>
									<td style="padding: 7px 10px; border-bottom: 1px solid #f1f5f9;"><code>https://example.com/cozy-blanket-pattern/</code></td>
								</tr>
								<tr>
									<td style="padding: 7px 10px; border-bottom: 1px solid #f1f5f9;"><code>Title</code></td>
									<td style="padding: 7px 10px; border-bottom: 1px solid #f1f5f9;"><span style="background: #e0f2fe; color: #0369a1; padding: 2px 7px; border-radius: 99px; font-weight: 600; font-size: 11px;">Optional</span></td>
									<td style="padding: 7px 10px; border-bottom: 1px solid #f1f5f9;"><code>Pin Title</code>, <code>Name</code>, <code>SEO Title</code></td>
									<td style="padding: 7px 10px; border-bottom: 1px solid #f1f5f9;">Cozy Granny Square Blanket Pattern</td>
								</tr>
								<tr>
									<td style="padding: 7px 10px; border-bottom: 1px solid #f1f5f9;"><code>Description</code></td>
									<td style="padding: 7px 10px; border-bottom: 1px solid #f1f5f9;"><span style="background: #e0f2fe; color: #0369a1; padding: 2px 7px; border-radius: 99px; font-weight: 600; font-size: 11px;">Optional</span></td>
									<td style="padding: 7px 10px; border-bottom: 1px solid #f1f5f9;"><code>Pin Description</code>, <code>Desc</code>, <code>Note</code></td>
									<td style="padding: 7px 10px; border-bottom: 1px solid #f1f5f9;">Easy beginner crochet blanket with step-by-step guide...</td>
								</tr>
								<tr>
									<td style="padding: 7px 10px; border-bottom: 1px solid #f1f5f9;"><code>Image URL</code></td>
									<td style="padding: 7px 10px; border-bottom: 1px solid #f1f5f9;"><span style="background: #e0f2fe; color: #0369a1; padding: 2px 7px; border-radius: 99px; font-weight: 600; font-size: 11px;">Optional</span></td>
									<td style="padding: 7px 10px; border-bottom: 1px solid #f1f5f9;"><code>Image</code>, <code>Pin Image</code>, <code>Media URL</code></td>
									<td style="padding: 7px 10px; border-bottom: 1px solid #f1f5f9;"><code>https://i.pinimg.com/originals/.../photo.jpg</code></td>
								</tr>
								<tr>
									<td style="padding: 7px 10px;"><code>Board Name</code></td>
									<td style="padding: 7px 10px;"><span style="background: #e0f2fe; color: #0369a1; padding: 2px 7px; border-radius: 99px; font-weight: 600; font-size: 11px;">Optional</span></td>
									<td style="padding: 7px 10px;"><code>Board</code>, <code>Pinterest Board</code></td>
									<td style="padding: 7px 10px;">Crochet Blankets &amp; Afghans (auto-detected if empty)</td>
								</tr>
							</tbody>
						</table>
					</div>
					<p style="color: #64748b; font-size: 12px; margin: 8px 0 0 0;">💡 Tip: Export from Google Sheets or Excel as <strong>CSV (UTF-8)</strong>. Column order does not matter — only <code>Destination URL</code> (or <code>Link</code>) is required; if <code>Title</code>, <code>Image URL</code>, or <code>Board Name</code> are blank, the scraper fills them automatically from the article.</p>
				</div>

				<form id="ysf-csv-upload-form" enctype="multipart/form-data">
					<div class="ysf-drop-zone" id="ysf-drop-zone" style="position: relative; overflow: hidden; border: 2px dashed #cbd5e1; padding: 40px 20px; text-align: center; border-radius: 12px; background: #f8fafc; cursor: pointer; transition: all 0.2s;">
						<input type="file" name="csv_file" id="csv_file" accept=".csv,text/csv" style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; opacity: 0; cursor: pointer; z-index: 20;">
						<div id="ysf-drop-content" style="pointer-events: none; position: relative; z-index: 10;">
							<span class="dashicons dashicons-upload" id="ysf-drop-icon" style="font-size: 52px; width: 52px; height: 52px; color: #64748b; margin-bottom: 10px;"></span>
							<h3 id="ysf-drop-title" style="margin: 0 0 8px 0; font-size: 16px; color: #1e293b;">Click to select or drag and drop your CSV file</h3>
							<p id="ysf-drop-desc" style="color: #64748b; font-size: 13px; margin: 0 0 14px 0;">Supports files up to 1,000+ pins (.csv)</p>
							<span class="ysf-btn ysf-btn-secondary" style="font-size: 13px; padding: 8px 18px; pointer-events: none;"><span class="dashicons dashicons-media-document" style="font-size: 16px; width: 16px; height: 16px;"></span> Browse CSV File</span>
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
					<input type="text" name="single_url" id="single_url" placeholder="https://example.com/free-crochet-pattern/" style="flex: 1; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 6px;" required>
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

						<div class="ysf-form-group" style="background: #f0fdf4; border: 1px solid #bbf7d0; border-left: 4px solid #16a34a; border-radius: 8px; padding: 14px 18px; margin-bottom: 0;">
							<strong style="color: #166534; font-size: 14px; display: block;">🎨 Pin Engine: Built-in Visual Studio (PHP GD — 0 MB Extra RAM, 24/7 Auto-Pilot)</strong>
							<small style="color: #15803d; display: block; margin-top: 4px;">
								100% built into the theme — works out of the box on any WordPress server without PM2, Node.js, or Chromium. Customize or generate designs via AI JSON in <strong>Tab 4: Pin Design Studio</strong>.
							</small>
						</div>
					</div>

					<!-- SECTION 3: GEMINI AI PINTEREST SEO DESCRIPTIONS -->
					<?php
						$gemini_enabled = ! empty( $settings['gemini_enabled'] );
						$gemini_models  = self::get_default_gemini_models();
						$saved_model    = $settings['gemini_model'] ?: 'gemini-3.5-flash-lite';
						if ( ! isset( $gemini_models[ $saved_model ] ) ) {
							$gemini_models = array( $saved_model => $saved_model . ' (Current Saved Model)' ) + $gemini_models;
						}
					?>
					<div style="background: #ffffff; border: 1px solid #ddd6fe; border-left: 5px solid #7c3aed; border-radius: 10px; padding: 22px; margin-bottom: 25px; box-shadow: 0 1px 3px rgba(124,58,237,0.06);">
						<h3 style="margin: 0 0 16px 0; font-size: 16px; color: #0f172a; border-bottom: 1px solid #f1f5f9; padding-bottom: 10px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px;">
							<span style="display: inline-flex; align-items: center; gap: 8px;">
								<span>✨ Gemini AI — Viral Pinterest SEO Descriptions</span>
							</span>
							<span id="ysf-gemini-status-badge" style="font-size: 11px; font-weight: 700; padding: 3px 10px; border-radius: 12px; <?php echo ( $gemini_enabled && ! empty( $settings['gemini_api_key'] ) ) ? 'background: #ede9fe; color: #5b21b6;' : 'background: #f1f5f9; color: #64748b;'; ?>">
								<?php echo ( $gemini_enabled && ! empty( $settings['gemini_api_key'] ) ) ? '● AI Descriptions ACTIVE (' . esc_html( $saved_model ) . ')' : '○ AI Descriptions OFF (Clean Fallback)'; ?>
							</span>
						</h3>

						<!-- Enable Toggle -->
						<div class="ysf-form-group" style="background: #f5f3ff; border: 1px solid #ddd6fe; border-radius: 8px; padding: 14px 18px; margin-bottom: 18px;">
							<label style="display: flex; align-items: flex-start; gap: 12px; cursor: pointer; margin: 0;">
								<input type="checkbox" name="gemini_enabled" id="ysf_gemini_enabled" value="1" <?php checked( $gemini_enabled, true ); ?> style="width: 20px; height: 20px; margin-top: 2px; accent-color: #7c3aed;">
								<div>
									<strong style="font-size: 14px; color: #3b0764; display: block;">Generate Viral Pinterest SEO Descriptions with Gemini AI</strong>
									<span style="color: #6b21a8; font-size: 12px; line-height: 1.5; display: block; margin-top: 3px;">
										Every pin gets a unique, click-worthy description (240–450 chars, hook in first 95 chars, long-tail crochet SEO keywords, Save + Click CTA, and niche hashtags — zero affiliate disclosures). If Gemini fails or is OFF, it cleanly falls back to the CSV description.
									</span>
								</div>
							</label>
						</div>

						<!-- API Key -->
						<div class="ysf-form-group" style="margin-bottom: 16px;">
							<label for="ysf_gemini_api_key" style="font-weight: 700; color: #1e293b; font-size: 13px; display: block; margin-bottom: 6px;">
								🔑 Gemini API Key
							</label>
							<div style="display: flex; gap: 8px; max-width: 560px; align-items: center;">
								<input type="password" name="gemini_api_key" id="ysf_gemini_api_key" value="<?php echo esc_attr( $settings['gemini_api_key'] ); ?>" placeholder="AIzaSy..." autocomplete="off" style="flex: 1; padding: 9px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-family: monospace; font-size: 13px;">
								<button type="button" class="ysf-btn ysf-btn-secondary" id="ysf-gemini-toggle-key" style="padding: 8px 12px; font-size: 12px; white-space: nowrap;">Show</button>
							</div>
							<small style="color: #64748b; display: block; margin-top: 5px; font-size: 12px;">
								Get or manage your key from <a href="https://aistudio.google.com/apikey" target="_blank" rel="noopener">Google AI Studio ↗</a>. Stored locally in your WordPress database and sent via <code>x-goog-api-key</code> header.
							</small>
						</div>

						<!-- Model Selector + Live Fetch + Custom Model -->
						<div class="ysf-form-group" style="margin-bottom: 16px;">
							<label for="ysf_gemini_model" style="font-weight: 700; color: #1e293b; font-size: 13px; display: block; margin-bottom: 6px;">
								🤖 Gemini Model
							</label>
							<div style="display: flex; gap: 8px; max-width: 680px; flex-wrap: wrap; align-items: center;">
								<select name="gemini_model" id="ysf_gemini_model" style="flex: 1; min-width: 260px; padding: 9px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 13px; font-weight: 600; background: #fff;">
									<?php foreach ( $gemini_models as $m_id => $m_label ) : ?>
										<option value="<?php echo esc_attr( $m_id ); ?>" <?php selected( $saved_model, $m_id ); ?>>
											<?php echo esc_html( $m_label ); ?>
										</option>
									<?php endforeach; ?>
								</select>
								<button type="button" class="ysf-btn ysf-btn-secondary" id="ysf-gemini-fetch-models" style="padding: 8px 14px; font-size: 12px; white-space: nowrap;">
									🔄 Load Models from API
								</button>
							</div>
							<small id="ysf-gemini-models-msg" style="color: #64748b; display: block; margin-top: 5px; font-size: 12px;">
								Best Free Tier limits: <strong>Gemini 3.5 / 3.1 Flash Lite</strong> (500 RPD) &amp; <strong>Gemma 4 31B / 26B</strong> (14.4K RPD). On 20 RPD models (3.8 Flash, Helium), Auto-Pilot auto-falls back to high-quota models when rate-limited.
							</small>
						</div>

						<!-- Hashtags Count -->
						<div class="ysf-form-group" style="margin-bottom: 16px;">
							<label for="ysf_gemini_hashtags_count" style="font-weight: 700; color: #1e293b; font-size: 13px; display: block; margin-bottom: 6px;">
								#️⃣ Hashtags Count (0–10)
							</label>
							<input type="number" name="gemini_hashtags_count" id="ysf_gemini_hashtags_count" min="0" max="10" value="<?php echo esc_attr( $settings['gemini_hashtags_count'] ); ?>" style="width: 110px; padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-weight: 700; font-size: 13px; text-align: center;">
							<small style="color: #64748b; margin-left: 10px; font-size: 12px;">
								Recommended for Pinterest SEO: <strong>4–5</strong> hyper-relevant niche hashtags (no spam walls).
							</small>
						</div>

						<!-- Optional Custom Prompt Instructions -->
						<div class="ysf-form-group" style="margin-bottom: 18px;">
							<label for="ysf_gemini_custom_prompt" style="font-weight: 700; color: #1e293b; font-size: 13px; display: block; margin-bottom: 6px;">
								📝 Extra Instructions (Optional)
							</label>
							<textarea name="gemini_custom_prompt" id="ysf_gemini_custom_prompt" rows="3" placeholder="Optional: e.g. Always write in warm friendly US English, target moms & gift-givers, mention 'easy beginner crochet' when relevant..." style="width: 100%; max-width: 680px; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 13px; line-height: 1.5;"><?php echo esc_textarea( $settings['gemini_custom_prompt'] ); ?></textarea>
							<small style="color: #64748b; display: block; margin-top: 4px; font-size: 12px;">
								Leave blank to use our built-in expert Pinterest SEO prompt (Hook → Long-tail keywords → Save/Click CTA → Niche hashtags, strictly &lt; 500 chars).
							</small>
						</div>

						<!-- Live Test Button & Preview -->
						<div style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
							<button type="button" class="ysf-btn" id="ysf-gemini-test-btn" style="background: #7c3aed; color: #fff; font-size: 13px; padding: 9px 18px;">
								✨ Test API &amp; Preview Description
							</button>
							<span id="ysf-gemini-test-status" style="font-size: 12px; font-weight: 600;"></span>
						</div>
						<div id="ysf-gemini-test-preview" style="display: none; margin-top: 14px; background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 8px; padding: 14px 16px;">
							<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px; font-size: 11px; font-weight: 700; color: #475569;">
								<span>SAMPLE OUTPUT (Puffy Penguin Crochet Pattern)</span>
								<span id="ysf-gemini-test-meta" style="color: #7c3aed;"></span>
							</div>
							<p id="ysf-gemini-test-output" style="margin: 0; font-size: 13px; line-height: 1.55; color: #0f172a;"></p>
						</div>
					</div>

					<div>
						<button type="submit" class="ysf-btn" id="ysf-btn-save-settings" style="padding: 12px 26px; font-size: 15px;"><span class="dashicons dashicons-saved"></span> Save All Settings</button>
						<span id="ysf-settings-status" style="margin-left: 15px; font-weight: 600;"></span>
					</div>
				</form>
			</div>

			<!-- TAB 4: PIN DESIGN STUDIO (CLEAN REDESIGN) -->
			<div id="tab-template" class="ysf-tab-pane">
				<?php $ysf_viral_presets = YSF_Pin_Native_Renderer::get_viral_presets(); ?>

				<!-- Studio Top Row: Saved Design Switcher + AI Toggle -->
				<div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; padding-bottom: 14px; border-bottom: 1px solid #e2e8f0; margin-bottom: 16px;">
					<div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
						<strong style="font-size: 13px; color: #334155;">Saved Design:</strong>
						<select id="ysf-vd-selector" style="font-weight: 700; padding: 7px 12px; border-radius: 8px; border: 1px solid #cbd5e1; min-width: 240px; font-size: 13px;">
							<?php foreach ( $visual_designs as $v_idx => $vd ) : ?>
								<option value="<?php echo esc_attr( $v_idx ); ?>"><?php echo esc_html( $vd['name'] ); ?></option>
							<?php endforeach; ?>
						</select>
						<button type="button" class="ysf-btn ysf-btn-secondary" id="ysf-vd-add" title="Duplicate current design">Duplicate</button>
						<button type="button" class="ysf-btn ysf-btn-danger" id="ysf-vd-delete" title="Delete current design">Delete</button>
						<button type="button" class="ysf-btn ysf-btn-secondary" id="ysf-vd-json-btn" title="Copy current JSON">Copy JSON</button>
					</div>
					<div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
						<span id="ysf-vd-rotation-badge" class="ysf-status-pill is-on">
							Rotation: <?php echo ! empty( $settings['template_rotation'] ) ? 'ON (' . count( $visual_designs ) . ')' : 'OFF'; ?>
						</span>
						<button type="button" class="ysf-btn" id="ysf-toggle-ai-drawer" style="background: linear-gradient(135deg,#6366f1,#4f46e5);">
							<span class="dashicons dashicons-superhero"></span> Generate with AI
						</button>
					</div>
				</div>

				<!-- Collapsible AI JSON Drawer (Hidden by default so studio stays clean!) -->
				<div id="ysf-ai-drawer" style="display: none; background: #f8fafc; border: 1px solid #c7d2fe; border-radius: 12px; padding: 16px; margin-bottom: 16px;">
					<div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px; margin-bottom: 10px;">
						<span style="font-size: 13px; color: #312e81; font-weight: 700;">1. Copy prompt → 2. Paste in ChatGPT/Claude/Gemini → 3. Paste JSON below</span>
						<div style="display: flex; gap: 6px;">
							<button type="button" class="ysf-btn" id="ysf-copy-vd-ai-prompt" style="background:#4f46e5;">Copy Prompt</button>
							<button type="button" class="ysf-btn ysf-btn-secondary" onclick="var b=document.getElementById('ysf-vd-ai-prompt-box'); b.style.display=b.style.display==='none'?'block':'none';">View Prompt</button>
						</div>
					</div>
					<div id="ysf-vd-ai-prompt-box" style="display: none; margin-bottom: 10px;">
						<pre id="ysf-vd-master-prompt" style="background: #0f172a; color: #e2e8f0; padding: 12px; border-radius: 6px; font-size: 11px; line-height: 1.5; max-height: 220px; overflow-y: auto; white-space: pre-wrap; font-family: monospace;">You are an elite Pinterest Crochet &amp; Craft Pin Designer. Generate ONE brand-new, high-converting 1000x2100 Pinterest Pin design configuration as a valid JSON object ONLY (no markdown, no explanation).

### Allowed Values:
- "name": Short creative design title (e.g. "Boho Cozy Sage Editorial")
- "layout": Choose ONE from [
    "editorial_polaroid",
    "full_bleed_glass",
    "bold_split_banner",
    "scrapbook_tilt",
    "minimal_magazine",
    "center_white_band",       (Split 2-photo top+bottom + crisp horizontal center band)
    "double_border_box",       (Full-bleed photo + floating double-bordered label box)
    "dark_center_band",        (Full/split photo + bold dark or warm gold color strip)
    "editorial_header_cta",    (Clean top header + framed photo + bottom CTA pill button)
    "top_soft_overlay",        (Borderless photo + smooth gradient fade + shadow headline)
    "torn_label_badge",        (Full-bleed photo + organic torn-paper paint card)
    "sticker_corner_circle"    (Clean hero photo + bold band + circular dashed stamp badge)
  ]
- "bg_color_1": 6-digit hex color for top/primary background (e.g. "#FDFBF7")
- "bg_color_2": 6-digit hex color for bottom gradient background (e.g. "#F3EAE3")
- "card_bg": 6-digit hex color for card/frame/sticker (e.g. "#FFFFFF")
- "band_color": 6-digit hex OR "ROTATION" (center/header strip color for band layouts, e.g. "#1F2421" or "#F5D26B")
- "band_opacity": integer 20 to 100 (card/band opacity %, e.g. 95)
- "border_color": 6-digit hex OR "ROTATION" (double-border frame, band accent lines, circle stamp ring)
- "photo_radius": integer 0 to 70 (corner roundness in px)
- "photo_tilt": integer -5 to 5 (degrees tilt, e.g. -2 or 0)
- "split_zoom": integer 100 to 200 (bottom photo zoom % for 2-photo split layouts, e.g. 140)
- "overlay_top": integer 0 to 90 (top photo dark fade %)
- "overlay_bottom": integer 0 to 90 (bottom photo dark fade %)
- "title_font": Choose ONE from ["playfair", "jakarta", "montserrat", "dm_serif", "caveat"]
- "title_size": integer 50 to 96
- "title_color": 6-digit hex color (high contrast vs background/band!)
- "title_uppercase": 1 or 0
- "title_position": Choose ONE from ["top", "center", "bottom"]
- "title_shadow": 1 or 0 (drop shadow for borderless overlay text)
- "subtitle_text": Short punchy hook (2-5 words, ASCII/English only, NO emojis!)
- "subtitle_font": Choose ONE from ["caveat", "playfair", "jakarta", "montserrat", "dm_serif"]
- "subtitle_color": 6-digit hex OR "ROTATION"
- "top_pill_show": 1 or 0
- "top_pill_text": e.g. "FREE PATTERN" or "SO EASY" (NO emojis!)
- "top_pill_bg": 6-digit hex OR "ROTATION"
- "top_pill_color": 6-digit hex
- "top_tag_show": 1 or 0
- "top_tag_text": e.g. "BEGINNER FRIENDLY" (NO emojis!)
- "stamp_show": 1 or 0 (also toggles Circle Stamp Badge on sticker_corner_circle)
- "stamp_label": Short uppercase line 1 (e.g. "FREE", NO emojis!)
- "stamp_value": Short bold line 2 (e.g. "PATTERN", NO emojis!)
- "sticker_text": Short circle badge line 3 (e.g. "LINK ON PIN", NO emojis!)
- "cta_show": 1 or 0
- "cta_text": Button text (e.g. "GET THE FREE PATTERN", NO emojis!)
- "cta_bg": 6-digit hex OR "ROTATION"
- "cta_color": 6-digit hex
- "domain_pill_show": 1 or 0 (show rounded pill behind domain footer)
- "decor_style": Choose ONE from ["tape", "stars", "none"]
- "footer_text_color": 6-digit hex for domain name at bottom

### Design Idea Request:
Create a fresh, aesthetic, high-CTR crochet Pinterest Pin style (avoid plain defaults; pick harmonious, readable color palettes!). Return ONLY raw JSON.</pre>
					</div>
					<div style="display: flex; gap: 8px; flex-wrap: wrap; align-items: stretch;">
						<textarea id="ysf-vd-json-paste" rows="2" placeholder='Paste AI JSON here (e.g. {"name": "Cozy Sage", "layout": "center_white_band", ...})' style="flex: 1; min-width: 260px; font-family: monospace; font-size: 12px; padding: 8px 10px; border: 1px solid #cbd5e1; border-radius: 8px; background: #fff;"></textarea>
						<button type="button" class="ysf-btn" id="ysf-vd-apply-json-preview" style="background: #0284c7;">Preview JSON</button>
					</div>
				</div>

				<!-- 1-Click Starter Styles -->
				<div style="margin-bottom: 18px;">
					<div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 6px;">
						<strong style="font-size: 12.5px; color: #475569; text-transform: uppercase; letter-spacing: .04em;">Start from a Viral Style (12 Layouts &bull; Works on Any Hosting)</strong>
						<span style="font-size: 12px; color: #64748b;">Click any card → tweak below → save to rotation</span>
					</div>
					<div class="ysf-preset-grid">
						<?php foreach ( $ysf_viral_presets as $pi => $preset ) :
							$sw1 = ( ! empty( $preset['band_color'] ) && $preset['band_color'] !== 'ROTATION' ) ? $preset['band_color'] : ( $preset['bg_color_1'] ?? '#FFFFFF' );
							$sw2 = ( ! empty( $preset['title_color'] ) && $preset['title_color'] !== 'ROTATION' ) ? $preset['title_color'] : '#1E1B18';
						?>
							<button type="button" class="ysf-preset-card ysf-vd-preset-btn" data-preset-idx="<?php echo (int) $pi; ?>">
								<span class="ysf-swatch-pair"><span style="background:<?php echo esc_attr( $sw1 ); ?>;"></span><span style="background:<?php echo esc_attr( $sw2 ); ?>;"></span></span>
								<span><?php echo esc_html( $preset['name'] ); ?></span>
							</button>
						<?php endforeach; ?>
					</div>
				</div>

				<!-- Main Studio Workspace: Clean Accordions + Sticky Preview -->
				<div id="ysf-studio-visual">
					<div class="ysf-studio-grid">
						<!-- Left: Grouped Collapsible Controls -->
						<div>
							<!-- Section 1: Open by Default (Only the Essentials!) -->
							<details class="ysf-acc" open>
								<summary>1. Layout &amp; Text</summary>
								<div class="ysf-acc-body">
									<div class="ysf-field">
										<label>Design Name</label>
										<input type="text" id="vd_name" placeholder="My Viral Pin">
									</div>
									<div class="ysf-field">
										<label>Layout Style (12 Built-in)</label>
										<select id="vd_layout">
											<?php foreach ( YSF_Pin_Native_Renderer::get_layout_options() as $lkey => $llabel ) : ?>
												<option value="<?php echo esc_attr( $lkey ); ?>"><?php echo esc_html( $llabel ); ?></option>
											<?php endforeach; ?>
										</select>
									</div>
									<div class="ysf-field">
										<label>Headline Font</label>
										<select id="vd_title_font">
											<?php foreach ( $available_fonts as $fkey => $finfo ) : ?>
												<option value="<?php echo esc_attr( $fkey ); ?>"><?php echo esc_html( $finfo['label'] ); ?></option>
											<?php endforeach; ?>
										</select>
									</div>
									<div class="ysf-field">
										<label>Headline Size (<span id="vd_tsize_val">72</span>px) &amp; Color</label>
										<div style="display: flex; gap: 8px; align-items: center;">
											<input type="range" id="vd_title_size" min="48" max="105" value="72" style="flex: 1;">
											<input type="color" id="vd_title_color" style="width: 44px; flex-shrink: 0;">
										</div>
									</div>
									<div class="ysf-field">
										<label>Subtitle / Hook Text</label>
										<input type="text" id="vd_subtitle_text" placeholder="Easy Step-by-Step Pattern">
									</div>
									<div class="ysf-field">
										<label>Subtitle Font</label>
										<select id="vd_subtitle_font">
											<?php foreach ( $available_fonts as $fkey => $finfo ) : ?>
												<option value="<?php echo esc_attr( $fkey ); ?>"><?php echo esc_html( $finfo['label'] ); ?></option>
											<?php endforeach; ?>
										</select>
									</div>
								</div>
							</details>

							<!-- Section 2: Colors & Frame -->
							<details class="ysf-acc">
								<summary>2. Colors, Band &amp; Photo Frame</summary>
								<div class="ysf-acc-body">
									<div class="ysf-field">
										<label>Background Top / Bottom</label>
										<div style="display: flex; gap: 6px;">
											<input type="color" id="vd_bg_color_1" title="Top background">
											<input type="color" id="vd_bg_color_2" title="Bottom background">
										</div>
									</div>
									<div class="ysf-field">
										<label>Card / Frame Color</label>
										<input type="color" id="vd_card_bg">
									</div>
									<div class="ysf-field">
										<label>Band / Strip Color &amp; Opacity (<span id="vd_band_op_val">95</span>%)</label>
										<div style="display: flex; gap: 8px; align-items: center;">
											<input type="color" id="vd_band_color" style="width: 44px; flex-shrink: 0;">
											<input type="range" id="vd_band_opacity" min="20" max="100" value="95" style="flex: 1;">
										</div>
									</div>
									<div class="ysf-field">
										<label>Border / Accent Ring Color</label>
										<input type="color" id="vd_border_color">
									</div>
									<div class="ysf-field">
										<label>Photo Corner Radius (<span id="vd_radius_val">28</span>px)</label>
										<input type="range" id="vd_photo_radius" min="0" max="70" value="28" style="width: 100%;">
									</div>
									<div class="ysf-field">
										<label>Photo Tilt (<span id="vd_tilt_val">0</span>°)</label>
										<input type="range" id="vd_photo_tilt" min="-5" max="5" value="0" style="width: 100%;">
									</div>
									<div class="ysf-field">
										<label>Split Bottom Zoom (<span id="vd_split_zoom_val">138</span>%)</label>
										<input type="range" id="vd_split_zoom" min="100" max="200" value="138" style="width: 100%;">
									</div>
									<div class="ysf-field">
										<label>Decoration Style</label>
										<select id="vd_decor_style">
											<option value="tape">Washi Tape Strip</option>
											<option value="stars">5-Star Rating Row</option>
											<option value="none">Clean / None</option>
										</select>
									</div>
								</div>
							</details>

							<!-- Section 3: Badges, CTA & Circle Stamp -->
							<details class="ysf-acc">
								<summary>3. Badges, CTA Button &amp; Stamp</summary>
								<div class="ysf-acc-body">
									<div class="ysf-field">
										<label><input type="checkbox" id="vd_top_pill_show" value="1"> Top Badge Pill</label>
										<div style="display: flex; gap: 6px;">
											<input type="text" id="vd_top_pill_text" placeholder="FREE PATTERN" style="flex: 1;">
											<input type="color" id="vd_top_pill_bg" title="Pill Color" style="width: 44px; flex-shrink: 0;">
										</div>
									</div>
									<div class="ysf-field">
										<label><input type="checkbox" id="vd_top_tag_show" value="1"> Top Right Tag</label>
										<input type="text" id="vd_top_tag_text" placeholder="BEGINNER FRIENDLY">
									</div>
									<div class="ysf-field">
										<label><input type="checkbox" id="vd_cta_show" value="1"> CTA Button</label>
										<div style="display: flex; gap: 6px;">
											<input type="text" id="vd_cta_text" placeholder="GET THE FREE PATTERN" style="flex: 1;">
											<input type="color" id="vd_cta_bg" title="Button Color" style="width: 44px; flex-shrink: 0;">
										</div>
									</div>
									<div class="ysf-field">
										<label>Footer Domain Text Color</label>
										<input type="color" id="vd_footer_text_color">
									</div>
									<div class="ysf-field">
										<label><input type="checkbox" id="vd_stamp_show" value="1"> Stamp / Circle Badge (Line 1)</label>
										<input type="text" id="vd_stamp_label" placeholder="FREE">
									</div>
									<div class="ysf-field">
										<label>Stamp / Circle Badge (Line 2)</label>
										<input type="text" id="vd_stamp_value" placeholder="PATTERN">
									</div>
									<div class="ysf-field ysf-field-full">
										<label>Circle Badge Bottom Line (Line 3)</label>
										<input type="text" id="vd_sticker_text" placeholder="LINK ON PIN">
									</div>
								</div>
							</details>

							<!-- Section 4: Advanced Layout Options -->
							<details class="ysf-acc">
								<summary>4. Position, Fade &amp; Text Effects</summary>
								<div class="ysf-acc-body">
									<div class="ysf-field">
										<label>Title / Band Position</label>
										<select id="vd_title_position">
											<option value="top">Top</option>
											<option value="center">Center</option>
											<option value="bottom">Bottom</option>
										</select>
									</div>
									<div class="ysf-field">
										<label>Overlay Fade Top / Bottom (%)</label>
										<div style="display: flex; gap: 6px;">
											<input type="number" id="vd_overlay_top" min="0" max="90" value="0" title="Top Fade %">
											<input type="number" id="vd_overlay_bottom" min="0" max="90" value="10" title="Bottom Fade %">
										</div>
									</div>
									<div class="ysf-field ysf-field-full">
										<div class="ysf-check-row">
											<label><input type="checkbox" id="vd_title_uppercase" value="1"> UPPERCASE Title</label>
											<label><input type="checkbox" id="vd_title_shadow" value="1"> Overlay Text Shadow</label>
											<label><input type="checkbox" id="vd_domain_pill_show" value="1"> Footer Domain Pill</label>
										</div>
									</div>
								</div>
							</details>

							<!-- Primary Action Bar -->
							<div style="display: flex; gap: 8px; flex-wrap: wrap; align-items: center; margin-top: 14px; padding: 14px 16px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px;">
								<button type="button" class="ysf-btn ysf-btn-green" id="ysf-vd-save-btn">
									<span class="dashicons dashicons-saved"></span> Save Changes
								</button>
								<button type="button" class="ysf-btn" id="ysf-vd-save-json-new" style="background: #2563eb;">
									+ Save as New Design
								</button>
								<button type="button" class="ysf-btn ysf-btn-secondary" id="ysf-vd-preview-btn">
									<span class="dashicons dashicons-visibility"></span> Refresh Preview
								</button>
								<span id="ysf-vd-status" style="font-weight: 600; font-size: 12.5px; margin-left: 4px;"></span>
							</div>
						</div>

						<!-- Right: Clean Sticky Live Preview -->
						<div class="ysf-preview-sticky">
							<div style="width: 100%; display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
								<strong style="font-size: 12.5px; color: #0f172a;">Live Preview</strong>
								<span style="font-size: 11px; color: #64748b; font-weight: 600;">1000 &times; 2100 PNG</span>
							</div>
							<div style="width: 100%; display: flex; gap: 6px; margin-bottom: 8px;">
								<input type="text" id="ysf-vd-sample-title" value="COZY GRANNY BLANKET" placeholder="Sample Title" style="flex: 1; padding: 6px 9px; border-radius: 7px; border: 1px solid #cbd5e1; font-size: 12px; font-weight: 600;">
								<input type="color" id="ysf-vd-sample-color" value="<?php echo esc_attr( $settings['badge_color'] ?: '#C86D51' ); ?>" title="Sample Accent Color" style="width: 38px; height: 32px; border: 1px solid #cbd5e1; border-radius: 7px; cursor: pointer; padding: 2px;">
							</div>
							<input type="text" id="ysf-vd-sample-image" value="<?php echo esc_attr( $sample_preview_image ); ?>" placeholder="Sample Photo URL" style="width: 100%; padding: 5px 9px; border-radius: 7px; border: 1px solid #cbd5e1; font-size: 11px; color: #475569; margin-bottom: 12px;">
							<div class="ysf-preview-frame">
								<img id="ysf-vd-preview-img" src="" alt="Pin Preview" style="width: 100%; height: 100%; object-fit: cover; display: none;">
								<span id="ysf-vd-preview-placeholder" style="color: #64748b; font-size: 12.5px; text-align: center; padding: 20px;">Loading preview...</span>
								<div class="ysf-preview-loading" id="ysf-vd-loading">Updating preview...</div>
							</div>
						</div>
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
				const targetTab = $(this).data('tab');
				$('#' + targetTab).addClass('active');
				if (targetTab === 'tab-template' && !$('#ysf-vd-preview-img').attr('src')) {
					renderVisualServerPreview();
				}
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

			$('#ysf-download-sample-csv').on('click', function() {
				const sampleCsv = [
					'Title,Description,Destination URL,Image URL,Board Name',
					'"Cozy Granny Square Blanket Pattern","Easy beginner-friendly crochet blanket tutorial with step-by-step stitch guide.","https://example.com/cozy-granny-square-blanket/","https://images.unsplash.com/photo-1584992236310-6edddc08acff?auto=format&fit=crop&w=1000&q=80","Crochet Blankets & Afghans"',
					'"Cute Amigurumi Teddy Bear Pattern","Quick handmade crochet teddy bear plushie pattern using cotton yarn.","https://example.com/amigurumi-teddy-bear/","https://images.unsplash.com/photo-1615485290382-441e4d049cb5?auto=format&fit=crop&w=1000&q=80","Crochet Amigurumi & Toys"'
				].join('\n');
				const blob = new Blob(['\uFEFF' + sampleCsv], { type: 'text/csv;charset=utf-8;' });
				const url = URL.createObjectURL(blob);
				const a = document.createElement('a');
				a.href = url;
				a.download = 'ysf-pins-template.csv';
				document.body.appendChild(a);
				a.click();
				document.body.removeChild(a);
				URL.revokeObjectURL(url);
			});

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
					btn.prop('disabled', false).html('<span class="dashicons dashicons-update"></span> Reset Exported → Ready');
					if (res.success) {
						location.reload();
					} else {
						alert('Reset failed: ' + res.data);
					}
				});
			});

			// Repair published posts missing Featured Images
			$('#ysf-fix-missing-images-btn').on('click', function() {
				const btn = $(this);
				const origHtml = btn.html();
				btn.prop('disabled', true).text('Fixing images...');
				$.post(ajaxurl, { action: 'ysf_crochet_fix_missing_images', nonce: nonce }, function(res) {
					btn.prop('disabled', false).html(origHtml);
					if (res.success) {
						alert(res.data.message);
						location.reload();
					} else {
						alert('Error: ' + res.data);
					}
				}).fail(function() {
					btn.prop('disabled', false).html(origHtml);
					alert('Request failed.');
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

			// --- GEMINI AI SETTINGS & DESCRIPTION REGENERATION ---
			$('#ysf-gemini-toggle-key').on('click', function() {
				const $inp = $('#ysf_gemini_api_key');
				const isPass = $inp.attr('type') === 'password';
				$inp.attr('type', isPass ? 'text' : 'password');
				$(this).text(isPass ? 'Hide' : 'Show');
			});

			$('#ysf_gemini_enabled, #ysf_gemini_model').on('change', function() {
				const on = $('#ysf_gemini_enabled').is(':checked');
				const m = $('#ysf_gemini_model').val() || 'gemini-3.5-flash-lite';
				if (on) {
					$('#ysf-gemini-status-badge').text('● AI Descriptions ACTIVE (' + m + ')').css({'background': '#ede9fe', 'color': '#5b21b6'});
				} else {
					$('#ysf-gemini-status-badge').text('○ AI Descriptions OFF (Clean Fallback)').css({'background': '#f1f5f9', 'color': '#64748b'});
				}
			});

			$('#ysf-gemini-fetch-models').on('click', function() {
				const $btn = $(this);
				const $msg = $('#ysf-gemini-models-msg');
				const $sel = $('#ysf_gemini_model');
				const currentVal = $sel.val();
				$btn.prop('disabled', true).text('Loading...');
				$msg.text('Fetching live models from Gemini API...').css('color', '#7c3aed');

				$.post(ajaxurl, {
					action: 'ysf_crochet_gemini_fetch_models',
					nonce: nonce,
					api_key: $('#ysf_gemini_api_key').val()
				}, function(res) {
					$btn.prop('disabled', false).text('🔄 Load Models from API');
					if (res.success && res.data && Array.isArray(res.data.models)) {
						$sel.empty();
						res.data.models.forEach(function(item) {
							$sel.append($('<option>').val(item.id).text(item.label));
						});
						if (currentVal && $sel.find('option[value="' + currentVal.replace(/"/g, '') + '"]').length) {
							$sel.val(currentVal);
						}
						$msg.text('✓ Loaded ' + res.data.models.length + ' compatible models from your API key. Remember to click Save All Settings!').css('color', '#16a34a');
					} else {
						$msg.text('Error: ' + (res.data || 'Could not fetch models.')).css('color', '#ef4444');
					}
				}).fail(function() {
					$btn.prop('disabled', false).text('🔄 Load Models from API');
					$msg.text('Request failed while contacting Gemini API.').css('color', '#ef4444');
				});
			});

			$('#ysf-gemini-test-btn').on('click', function() {
				const $btn = $(this);
				const $st  = $('#ysf-gemini-test-status');
				const $box = $('#ysf-gemini-test-preview');
				$btn.prop('disabled', true).text('Generating sample...');
				$st.text('Calling Gemini API...').css('color', '#7c3aed');

				$.post(ajaxurl, {
					action: 'ysf_crochet_gemini_test',
					nonce: nonce,
					api_key: $('#ysf_gemini_api_key').val(),
					model: $('#ysf_gemini_model').val(),
					hashtags_count: $('#ysf_gemini_hashtags_count').val(),
					custom_prompt: $('#ysf_gemini_custom_prompt').val()
				}, function(res) {
					$btn.prop('disabled', false).text('✨ Test API & Preview Description');
					if (res.success && res.data) {
						$st.text('✓ Connected! Remember to Save All Settings.').css('color', '#16a34a');
						$('#ysf-gemini-test-output').text(res.data.description);
						$('#ysf-gemini-test-meta').text(res.data.char_count + ' / 500 chars • ' + res.data.model);
						$box.slideDown(150);
					} else {
						$st.text('Error: ' + (res.data || 'API test failed.')).css('color', '#ef4444');
						$box.hide();
					}
				}).fail(function() {
					$btn.prop('disabled', false).text('✨ Test API & Preview Description');
					$st.text('Request failed.').css('color', '#ef4444');
				});
			});

			$('#ysf-fix-ai-descs-btn').on('click', function() {
				const $btn = $(this);
				$btn.prop('disabled', true).text('Fixing...');
				$.post(ajaxurl, { action: 'ysf_crochet_regen_desc', nonce: nonce, mode: 'fix_bad' }, function(res) {
					$btn.prop('disabled', false).text('✨ Fix AI Descs');
					if (res.success) {
						alert(res.data.message || 'Done!');
						if (res.data.updated > 0) location.reload();
					} else {
						alert('Error: ' + (res.data || 'Failed to regenerate descriptions.'));
					}
				}).fail(function() {
					$btn.prop('disabled', false).text('✨ Fix AI Descs');
					alert('Request failed.');
				});
			});

			$(document).on('click', '.ysf-regen-desc-btn', function() {
				const $btn = $(this);
				const id = $btn.data('id');
				const $cell = $('[data-desc-cell="' + id + '"]');
				$btn.prop('disabled', true).text('…');
				$.post(ajaxurl, { action: 'ysf_crochet_regen_desc', nonce: nonce, mode: 'single', item_id: id }, function(res) {
					$btn.prop('disabled', false).text('✨');
					if (res.success && res.data && res.data.description) {
						$cell.attr('title', res.data.description);
						$cell.find('.ysf-desc-text').text(res.data.trimmed || res.data.description);
					} else {
						alert('Gemini error: ' + (res.data || 'Could not regenerate description.'));
					}
				}).fail(function() {
					$btn.prop('disabled', false).text('✨');
					alert('Request failed.');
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

			// --- VISUAL PIN STUDIO (ZERO-RAM PHP GD BUILDER) ---
			let visualDesignsData = <?php echo wp_json_encode( $visual_designs ); ?> || [];
			const viralPresetsData = <?php echo wp_json_encode( YSF_Pin_Native_Renderer::get_viral_presets() ); ?> || [];
			let currentVisualIdx = 0;
			let isPreviewingUnsavedJson = false;
			const rotationEnabled = <?php echo ! empty( $settings['template_rotation'] ) ? 'true' : 'false'; ?>;

			function rebuildVisualSelector() {
				const $sel = $('#ysf-vd-selector').empty();
				visualDesignsData.forEach(function(item, i) {
					$sel.append($('<option>').val(i).text(item.name || ('Design ' + (i + 1))));
				});
				$sel.val(currentVisualIdx);
				$('#ysf-vd-rotation-badge').text(rotationEnabled ? ('Rotation: ON (' + visualDesignsData.length + ')') : 'Rotation: OFF').toggleClass('is-on', rotationEnabled).toggleClass('is-off', !rotationEnabled);
			}

			function populateFormFields(d) {
				if (!d) return;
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
				$('#vd_band_color').val((d.band_color && d.band_color !== 'ROTATION') ? d.band_color : '#1F2421');
				$('#vd_band_opacity').val(d.band_opacity ?? 95);
				$('#vd_band_op_val').text(d.band_opacity ?? 95);
				$('#vd_title_position').val(d.title_position || 'center');
				$('#vd_border_color').val((d.border_color && d.border_color !== 'ROTATION') ? d.border_color : '#2E2623');
				$('#vd_split_zoom').val(d.split_zoom ?? 138);
				$('#vd_split_zoom_val').text(d.split_zoom ?? 138);
				$('#vd_overlay_top').val(d.overlay_top ?? 0);
				$('#vd_overlay_bottom').val(d.overlay_bottom ?? 10);
				$('#vd_sticker_text').val(d.sticker_text || 'LINK ON PIN');
				$('#vd_top_pill_bg').val((d.top_pill_bg && d.top_pill_bg !== 'ROTATION') ? d.top_pill_bg : '#2E2623');
				$('#vd_cta_bg').val((d.cta_bg && d.cta_bg !== 'ROTATION') ? d.cta_bg : '#303431');
				$('#vd_title_uppercase').prop('checked', !!parseInt(d.title_uppercase ?? 1, 10));
				$('#vd_title_shadow').prop('checked', parseInt(d.title_shadow ?? 1, 10) === 1);
				$('#vd_domain_pill_show').prop('checked', parseInt(d.domain_pill_show ?? 1, 10) === 1);
			}

			function loadVisualDesignIntoForm() {
				if (!visualDesignsData[currentVisualIdx]) currentVisualIdx = 0;
				isPreviewingUnsavedJson = false;
				$('#ysf-vd-selector').val(currentVisualIdx);
				populateFormFields(visualDesignsData[currentVisualIdx]);
			}

			function readFormDesignObj(baseObj) {
				const d = JSON.parse(JSON.stringify(baseObj || visualDesignsData[currentVisualIdx] || {}));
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
				d.band_color = $('#vd_band_color').val();
				d.band_opacity = parseInt($('#vd_band_opacity').val(), 10) || 95;
				d.title_position = $('#vd_title_position').val() || 'center';
				d.border_color = $('#vd_border_color').val();
				d.split_zoom = parseInt($('#vd_split_zoom').val(), 10) || 138;
				d.overlay_top = Math.max(0, Math.min(90, parseInt($('#vd_overlay_top').val(), 10) || 0));
				d.overlay_bottom = Math.max(0, Math.min(90, parseInt($('#vd_overlay_bottom').val(), 10) || 0));
				d.sticker_text = $('#vd_sticker_text').val() || 'LINK ON PIN';
				d.top_pill_bg = $('#vd_top_pill_bg').val();
				d.cta_bg = $('#vd_cta_bg').val();
				d.title_uppercase = $('#vd_title_uppercase').is(':checked') ? 1 : 0;
				d.title_shadow = $('#vd_title_shadow').is(':checked') ? 1 : 0;
				d.domain_pill_show = $('#vd_domain_pill_show').is(':checked') ? 1 : 0;
				return d;
			}

			function syncVisualDesignFromForm() {
				if (!visualDesignsData[currentVisualIdx]) return null;
				const updated = readFormDesignObj(visualDesignsData[currentVisualIdx]);
				visualDesignsData[currentVisualIdx] = updated;
				return updated;
			}

			function saveVisualDesignsToServer(syncCurrent) {
				if (syncCurrent) {
					syncVisualDesignFromForm();
					isPreviewingUnsavedJson = false;
				}
				const $btn = $('#ysf-vd-save-btn');
				$btn.prop('disabled', true).text('Saving...');
				$.post(ajaxurl, {
					action: 'ysf_crochet_save_visual_designs',
					nonce: nonce,
					designs: JSON.stringify(visualDesignsData)
				}, function(res) {
					$btn.prop('disabled', false).html('<span class="dashicons dashicons-saved"></span> Save Changes');
					if (res.success) {
						if (res.data && Array.isArray(res.data.designs)) {
							visualDesignsData = res.data.designs;
							if (currentVisualIdx >= visualDesignsData.length) {
								currentVisualIdx = Math.max(0, visualDesignsData.length - 1);
							}
							rebuildVisualSelector();
						}
						$('#ysf-vd-status').text(res.data.message || 'Saved!').css('color', '#10b981').show();
						setTimeout(function() { $('#ysf-vd-status').fadeOut(); }, 3500);
					} else {
						$('#ysf-vd-status').text('Error: ' + res.data).css('color', '#ef4444').show();
					}
				}).fail(function() {
					$btn.prop('disabled', false).html('<span class="dashicons dashicons-saved"></span> Save Changes');
				});
			}

			function renderVisualServerPreview(overrideObj) {
				const d = overrideObj || readFormDesignObj();
				if (!d) return;
				const $btn = $('#ysf-vd-preview-btn');
				$btn.prop('disabled', true).text('Rendering...');
				$('#ysf-vd-loading').css('display', 'flex');
				const sampleImg = $('#ysf-vd-sample-image').val() || '<?php echo esc_js( $sample_preview_image ); ?>';
				$.post(ajaxurl, {
					action: 'ysf_crochet_preview_visual_design',
					nonce: nonce,
					design: JSON.stringify(d),
					title: $('#ysf-vd-sample-title').val() || 'COZY GRANNY BLANKET',
					brand: '<?php echo esc_js( $settings['site_brand_name'] ); ?>',
					color: $('#ysf-vd-sample-color').val() || '#C86D51',
					image_url: sampleImg
				}, function(res) {
					$btn.prop('disabled', false).html('<span class="dashicons dashicons-visibility"></span> Refresh Preview');
					$('#ysf-vd-loading').hide();
					if (res.success && res.data && res.data.data_uri) {
						$('#ysf-vd-preview-placeholder').hide();
						$('#ysf-vd-preview-img').attr('src', res.data.data_uri).show();
					} else {
						$('#ysf-vd-status').text('Preview error: ' + (res.data || 'Unknown')).css('color', '#ef4444').show();
					}
				}).fail(function() {
					$btn.prop('disabled', false).html('<span class="dashicons dashicons-visibility"></span> Refresh Preview');
					$('#ysf-vd-loading').hide();
				});
			}

			loadVisualDesignIntoForm();

			$('#vd_photo_radius').on('input', function() { $('#vd_radius_val').text($(this).val()); });
			$('#vd_photo_tilt').on('input', function() { $('#vd_tilt_val').text($(this).val()); });
			$('#vd_title_size').on('input', function() { $('#vd_tsize_val').text($(this).val()); });
			$('#vd_band_opacity').on('input', function() { $('#vd_band_op_val').text($(this).val()); });
			$('#vd_split_zoom').on('input', function() { $('#vd_split_zoom_val').text($(this).val()); });

			$('#ysf-toggle-ai-drawer').on('click', function() {
				$('#ysf-ai-drawer').slideToggle(180);
			});

			let ysfPreviewTimer = null;
			function scheduleAutoPreview() {
				clearTimeout(ysfPreviewTimer);
				ysfPreviewTimer = setTimeout(function() { renderVisualServerPreview(); }, 450);
			}
			$('#ysf-studio-visual').on('change', 'select, input[type="color"], input[type="checkbox"], input[type="range"], input[type="number"]', function() {
				if (this.id === 'ysf-vd-selector') return;
				scheduleAutoPreview();
			});
			$('#ysf-vd-sample-title, #ysf-vd-sample-image, #ysf-vd-sample-color').on('change', scheduleAutoPreview);

			$(document).on('click', '.ysf-vd-preset-btn', function() {
				const idx = parseInt($(this).data('preset-idx'), 10);
				const preset = viralPresetsData[idx];
				if (!preset) return;
				$('.ysf-vd-preset-btn').removeClass('is-selected');
				$(this).addClass('is-selected');
				isPreviewingUnsavedJson = true;
				populateFormFields(preset);
				renderVisualServerPreview(preset);
				$('#ysf-vd-status').text('Previewing "' + preset.name + '" — click "+ Save as New Design" to add it.').css('color', '#2563eb').show();
			});
			$('#vd_name').on('input', function() {
				if (!isPreviewingUnsavedJson && visualDesignsData[currentVisualIdx]) {
					visualDesignsData[currentVisualIdx].name = $(this).val();
					$('#ysf-vd-selector option:selected').text($(this).val());
				}
			});

			$('#ysf-vd-selector').on('change', function() {
				if (!isPreviewingUnsavedJson) {
					syncVisualDesignFromForm();
				}
				currentVisualIdx = parseInt($(this).val(), 10) || 0;
				loadVisualDesignIntoForm();
				renderVisualServerPreview();
			});

			$('#ysf-vd-add').on('click', function() {
				const current = readFormDesignObj();
				const clone = JSON.parse(JSON.stringify(current));
				clone.id = visualDesignsData.length + 1;
				clone.name = 'Visual ' + clone.id + ' — Custom Creation';
				visualDesignsData.push(clone);
				currentVisualIdx = visualDesignsData.length - 1;
				rebuildVisualSelector();
				loadVisualDesignIntoForm();
				saveVisualDesignsToServer(false);
			});

			$('#ysf-vd-delete').on('click', function() {
				if (visualDesignsData.length <= 1) {
					alert('Keep at least one Visual Design.');
					return;
				}
				if (!confirm('Delete this Visual Design?')) return;
				visualDesignsData.splice(currentVisualIdx, 1);
				currentVisualIdx = Math.max(0, currentVisualIdx - 1);
				rebuildVisualSelector();
				loadVisualDesignIntoForm();
				renderVisualServerPreview();
				saveVisualDesignsToServer(false);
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
					const base = visualDesignsData[currentVisualIdx] || visualDesignsData[0] || {};
					const previewObj = Object.assign({}, base, parsed);
					isPreviewingUnsavedJson = true;
					populateFormFields(previewObj);
					renderVisualServerPreview(previewObj);
					$('#ysf-vd-status').text('Previewing AI design! Click "➕ Save as New Design" to keep it, or "Save All Visual Designs" to replace current.').css('color', '#0284c7').show();
				} catch (e) {
					alert('Invalid JSON format: ' + e.message);
				}
			});

			$('#ysf-vd-save-json-new').on('click', function() {
				const raw = $('#ysf-vd-json-paste').val();
				let designObj;
				try {
					const parsed = raw && raw.trim() ? parseVisualJsonInput(raw) : null;
					const base = isPreviewingUnsavedJson ? readFormDesignObj() : (visualDesignsData[currentVisualIdx] || visualDesignsData[0] || {});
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
				isPreviewingUnsavedJson = false;
				$('#ysf-vd-json-paste').val('');
				rebuildVisualSelector();
				loadVisualDesignIntoForm();
				renderVisualServerPreview();
				saveVisualDesignsToServer(false);
			});

			$('#ysf-vd-json-btn').on('click', function() {
				const current = readFormDesignObj();
				const jsonStr = JSON.stringify(current, null, 2);
				$('#ysf-vd-json-paste').val(jsonStr);
				navigator.clipboard.writeText(jsonStr).then(function() {
					$('#ysf-vd-status').text('Current design JSON copied to clipboard & shown above!').css('color', '#0284c7').show();
					setTimeout(function() { $('#ysf-vd-status').fadeOut(); }, 2500);
				});
			});

			$('#ysf-vd-preview-btn').on('click', function() {
				renderVisualServerPreview();
			});

			$('#ysf-vd-save-btn').on('click', function() {
				saveVisualDesignsToServer(true);
			});

					});
		</script>
		<?php
	}
}

// Initialize Singleton
YSF_Crochet_Spy_Engine::get_instance();
