<?php
/**
 * YSF WPCode — Global Header, Body and Footer Code Manager
 * Allows inserting tracking scripts (Histats, Google Analytics, Pinterest Tag, Meta Pixel, etc.)
 * directly into <head>, <body>, and </body> without editing theme files.
 *
 * @package YSF_Blog
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class YSF_WPCode {

	public function __construct() {
		// Register Admin Menu under YSF Profile (Position 33)
		add_action( 'admin_menu', array( $this, 'register_admin_menu' ) );

		// Enqueue CodeMirror code editor on YSF WPCode page
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_scripts' ) );

		// Output scripts on the frontend
		add_action( 'wp_head', array( $this, 'output_header_scripts' ), 99 );
		add_action( 'wp_body_open', array( $this, 'output_body_scripts' ), 1 );
		add_action( 'wp_footer', array( $this, 'output_footer_scripts' ), 99 );
	}

	/**
	 * Register Top-Level Admin Menu at Position 33 (directly below YSF Profile at 32)
	 */
	public function register_admin_menu() {
		add_menu_page(
			__( 'YSF WPCode', 'ysf-blog' ),
			__( 'YSF WPCode', 'ysf-blog' ),
			'manage_options',
			'ysf-wpcode',
			array( $this, 'render_admin_page' ),
			'dashicons-editor-code',
			33
		);
	}

	/**
	 * Enqueue WordPress Core CodeMirror editor for syntax-highlighted code editing
	 */
	public function enqueue_admin_scripts( $hook ) {
		if ( 'toplevel_page_ysf-wpcode' !== $hook ) {
			return;
		}

		// Enqueue WordPress built-in code editor
		$settings = wp_enqueue_code_editor( array( 'type' => 'text/html' ) );
		if ( false !== $settings ) {
			$init_script = sprintf(
				'jQuery(document).ready(function($){
					if (typeof wp !== "undefined" && wp.codeEditor) {
						var cfg = %s;
						wp.codeEditor.initialize("ysf_header_code", cfg);
						wp.codeEditor.initialize("ysf_body_code", cfg);
						wp.codeEditor.initialize("ysf_footer_code", cfg);
					}
				});',
				wp_json_encode( $settings )
			);
			wp_add_inline_script( 'code-editor', $init_script );
		}
	}

	/**
	 * Render YSF WPCode Settings Page
	 */
	public function render_admin_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'ysf-blog' ) );
		}

		$notice = '';

		// Save Settings
		if ( isset( $_POST['ysf_wpcode_save'] ) && check_admin_referer( 'ysf_wpcode_action', 'ysf_wpcode_nonce' ) ) {
			if ( ! current_user_can( 'unfiltered_html' ) ) {
				wp_die( esc_html__( 'You do not have permission to save unfiltered scripts.', 'ysf-blog' ) );
			}
			// Use wp_unslash to preserve exact HTML / JS / Histats tracking codes without corruption
			$header_code = isset( $_POST['ysf_header_code'] ) ? wp_unslash( $_POST['ysf_header_code'] ) : '';
			$body_code   = isset( $_POST['ysf_body_code'] ) ? wp_unslash( $_POST['ysf_body_code'] ) : '';
			$footer_code = isset( $_POST['ysf_footer_code'] ) ? wp_unslash( $_POST['ysf_footer_code'] ) : '';

			update_option( 'ysf_header_code', $header_code );
			update_option( 'ysf_body_code', $body_code );
			update_option( 'ysf_footer_code', $footer_code );

			$notice = '<div class="notice notice-success is-dismissible" style="border-left-color:#22c55e;"><p><strong>' . esc_html__( 'Settings Saved. Your header, body, and footer scripts are active!', 'ysf-blog' ) . '</strong></p></div>';
		}

		$header_code = get_option( 'ysf_header_code', '' );
		$body_code   = get_option( 'ysf_body_code', '' );
		$footer_code = get_option( 'ysf_footer_code', '' );
		?>
		<div class="wrap" style="max-width:1120px;margin-top:20px;font-family:'Plus Jakarta Sans', 'Helvetica Neue', Arial, sans-serif;">
			
			<form method="post" action="">
				<?php wp_nonce_field( 'ysf_wpcode_action', 'ysf_wpcode_nonce' ); ?>
				<input type="hidden" name="ysf_wpcode_save" value="1" />

				<!-- Top Action Bar -->
				<div style="background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:20px 24px;margin-bottom:24px;box-shadow:0 2px 10px rgba(0,0,0,0.03);display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:16px;">
					<div>
						<div style="display:flex;align-items:center;gap:10px;margin-bottom:4px;">
							<span style="background:#0284c7;color:#fff;padding:4px 8px;border-radius:6px;font-size:12px;font-weight:bold;display:flex;align-items:center;gap:4px;">
								<span class="dashicons dashicons-editor-code" style="font-size:16px;width:16px;height:16px;"></span> YSF WPCode
							</span>
							<h1 style="margin:0;font-size:22px;font-weight:700;color:#0f172a;">Global Header and Footer</h1>
						</div>
						<p style="margin:0;color:#64748b;font-size:13px;">
							Easily insert tracking codes (Histats, Google Analytics, Pixel, Pinterest), meta tags, and custom CSS/JS across your entire site.
						</p>
					</div>

					<div>
						<button type="submit" class="button button-primary" style="background:#0284c7;border-color:#0284c7;padding:8px 24px;font-size:14px;font-weight:700;height:auto;border-radius:6px;box-shadow:0 2px 8px rgba(2,132,199,0.35);">
							Save Changes
						</button>
					</div>
				</div>

				<?php echo $notice; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

				<!-- Section 1: Header Scripts -->
				<div style="background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:24px;margin-bottom:24px;box-shadow:0 2px 10px rgba(0,0,0,0.03);">
					<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
						<h2 style="margin:0;font-size:16px;font-weight:700;color:#1e293b;display:flex;align-items:center;gap:8px;">
							<span class="dashicons dashicons-arrow-up-alt2" style="color:#0284c7;"></span> Header
						</h2>
						<span style="font-size:11px;background:#f1f5f9;color:#475569;padding:3px 8px;border-radius:4px;font-weight:600;">
							&lt;head&gt; section
						</span>
					</div>

					<div style="border:1px solid #cbd5e1;border-radius:6px;overflow:hidden;">
						<textarea name="ysf_header_code" id="ysf_header_code" rows="9" style="width:100%;box-sizing:border-box;font-family:'SFMono-Regular',Consolas,'Liberation Mono',Menlo,Courier,monospace;font-size:13px;line-height:1.5;padding:12px;border:none;background:#f8fafc;color:#0f172a;display:block;" placeholder="<!-- Insert scripts to print in the <head> section (e.g. Google Analytics, Meta Verification, Custom CSS) -->" spellcheck="false"><?php echo esc_textarea( $header_code ); ?></textarea>
					</div>
					<p style="margin:8px 0 0 0;color:#64748b;font-size:12px;">
						These scripts will be printed inside the <code>&lt;head&gt;</code> section of every page on your website.
					</p>
				</div>

				<!-- Section 2: Body Scripts -->
				<div style="background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:24px;margin-bottom:24px;box-shadow:0 2px 10px rgba(0,0,0,0.03);">
					<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
						<h2 style="margin:0;font-size:16px;font-weight:700;color:#1e293b;display:flex;align-items:center;gap:8px;">
							<span class="dashicons dashicons-layout" style="color:#0284c7;"></span> Body
						</h2>
						<span style="font-size:11px;background:#f1f5f9;color:#475569;padding:3px 8px;border-radius:4px;font-weight:600;">
							Below &lt;body&gt; tag
						</span>
					</div>

					<div style="border:1px solid #cbd5e1;border-radius:6px;overflow:hidden;">
						<textarea name="ysf_body_code" id="ysf_body_code" rows="9" style="width:100%;box-sizing:border-box;font-family:'SFMono-Regular',Consolas,'Liberation Mono',Menlo,Courier,monospace;font-size:13px;line-height:1.5;padding:12px;border:none;background:#f8fafc;color:#0f172a;display:block;" placeholder="<!-- Insert scripts to print just below the opening <body> tag (e.g. Google Tag Manager noscript, Histats, background trackers) -->" spellcheck="false"><?php echo esc_textarea( $body_code ); ?></textarea>
					</div>
					<p style="margin:8px 0 0 0;color:#64748b;font-size:12px;">
						These scripts will be printed just below the opening <code>&lt;body&gt;</code> tag on every page.
					</p>
				</div>

				<!-- Section 3: Footer Scripts -->
				<div style="background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:24px;margin-bottom:24px;box-shadow:0 2px 10px rgba(0,0,0,0.03);">
					<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
						<h2 style="margin:0;font-size:16px;font-weight:700;color:#1e293b;display:flex;align-items:center;gap:8px;">
							<span class="dashicons dashicons-arrow-down-alt2" style="color:#0284c7;"></span> Footer
						</h2>
						<span style="font-size:11px;background:#f1f5f9;color:#475569;padding:3px 8px;border-radius:4px;font-weight:600;">
							Above &lt;/body&gt; tag
						</span>
					</div>

					<div style="border:1px solid #cbd5e1;border-radius:6px;overflow:hidden;">
						<textarea name="ysf_footer_code" id="ysf_footer_code" rows="9" style="width:100%;box-sizing:border-box;font-family:'SFMono-Regular',Consolas,'Liberation Mono',Menlo,Courier,monospace;font-size:13px;line-height:1.5;padding:12px;border:none;background:#f8fafc;color:#0f172a;display:block;" placeholder="<!-- Insert scripts to print above the closing </body> tag (e.g. Histats tracking counters, live chat, Pinterest analytics, external widgets) -->" spellcheck="false"><?php echo esc_textarea( $footer_code ); ?></textarea>
					</div>
					<p style="margin:8px 0 0 0;color:#64748b;font-size:12px;">
						These scripts will be printed just above the closing <code>&lt;/body&gt;</code> tag on every page. Perfect for <strong>Histats</strong>, live stats counters, and tracking scripts.
					</p>
				</div>

				<div style="margin-top:20px;">
					<button type="submit" class="button button-primary" style="background:#0284c7;border-color:#0284c7;padding:10px 32px;font-size:14px;font-weight:700;height:auto;border-radius:6px;box-shadow:0 2px 8px rgba(2,132,199,0.35);">
						Save Changes
					</button>
				</div>
			</form>

			<style>
			/* Enhancements for CodeMirror editor if active */
			.CodeMirror {
				height: 220px !important;
				font-size: 13px !important;
				font-family: 'SFMono-Regular', Consolas, 'Liberation Mono', Menlo, Courier, monospace !important;
				border: none !important;
			}
			</style>
		</div>
		<?php
	}

	/**
	 * Output Header Scripts into <head>
	 */
	public function output_header_scripts() {
		$code = get_option( 'ysf_header_code', '' );
		if ( ! empty( $code ) ) {
			echo "\n<!-- YSF WPCode: Header Scripts -->\n";
			echo $code; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo "\n<!-- /YSF WPCode: Header Scripts -->\n";
		}
	}

	/**
	 * Output Body Scripts right after <body>
	 */
	public function output_body_scripts() {
		$code = get_option( 'ysf_body_code', '' );
		if ( ! empty( $code ) ) {
			echo "\n<!-- YSF WPCode: Body Scripts -->\n";
			echo $code; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo "\n<!-- /YSF WPCode: Body Scripts -->\n";
		}
	}

	/**
	 * Output Footer Scripts right before </body>
	 */
	public function output_footer_scripts() {
		$code = get_option( 'ysf_footer_code', '' );
		if ( ! empty( $code ) ) {
			echo "\n<!-- YSF WPCode: Footer Scripts -->\n";
			echo $code; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo "\n<!-- /YSF WPCode: Footer Scripts -->\n";
		}
	}
}

new YSF_WPCode();
