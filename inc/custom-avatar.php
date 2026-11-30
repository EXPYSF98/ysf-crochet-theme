<?php
/**
 * YSF Native Local Avatars & Profile System
 * Provides a dedicated "YSF Profile" menu under "YSF Posts" and profile fields in Users -> Profile.
 * Replaces get_avatar() across the theme automatically.
 *
 * @package YSF_Blog
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class YSF_Local_Avatars {

	public function __construct() {
		// Admin Menu under YSF Posts (Position 32)
		add_action( 'admin_menu', array( $this, 'register_admin_menu' ) );

		// Profile fields on core WP profile pages
		add_action( 'show_user_profile', array( $this, 'edit_user_profile' ) );
		add_action( 'edit_user_profile', array( $this, 'edit_user_profile' ) );

		// Save profile fields on core WP profile pages
		add_action( 'personal_options_update', array( $this, 'edit_user_profile_update' ) );
		add_action( 'edit_user_profile_update', array( $this, 'edit_user_profile_update' ) );

		// Filter get_avatar_data
		add_filter( 'get_avatar_data', array( $this, 'get_avatar_data' ), 10, 2 );

		// Enqueue media script on profile & YSF Profile pages
		add_action( 'admin_enqueue_scripts', array( $this, 'admin_scripts' ) );
	}

	/**
	 * Register "YSF Profile" Top-Level Menu item at Position 32 (directly below YSF Posts at 31)
	 */
	public function register_admin_menu() {
		add_menu_page(
			__( 'YSF Profile', 'ysf-blog' ),
			__( 'YSF Profile', 'ysf-blog' ),
			'read',
			'ysf-profile',
			array( $this, 'render_ysf_profile_page' ),
			'dashicons-admin-users',
			32
		);
	}

	/**
	 * Enqueue WordPress Media modal & Dashicons on relevant admin screens
	 */
	public function admin_scripts( $hook ) {
		$valid_hooks = array( 'profile.php', 'user-edit.php', 'toplevel_page_ysf-profile' );
		if ( in_array( $hook, $valid_hooks, true ) ) {
			wp_enqueue_media();
			wp_enqueue_style( 'dashicons' );
		}
	}

	/**
	 * Render the dedicated YSF Profile Dashboard
	 */
	public function render_ysf_profile_page() {
		if ( ! current_user_can( 'read' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'ysf-blog' ) );
		}

		$current_user = wp_get_current_user();
		$user_id      = $current_user->ID;
		$notice       = '';

		// Handle Form Submission
		if ( isset( $_POST['ysf_profile_submitted'] ) && check_admin_referer( 'ysf_save_profile_action', 'ysf_profile_nonce' ) ) {
			// 1. Avatar
			$avatar_id = isset( $_POST['ysf_user_avatar'] ) ? absint( $_POST['ysf_user_avatar'] ) : 0;
			if ( $avatar_id > 0 ) {
				update_user_meta( $user_id, 'ysf_user_avatar', $avatar_id );
				$avatar_url = wp_get_attachment_image_url( $avatar_id, 'full' );
				if ( $avatar_url ) {
					set_theme_mod( 'ysf_welcome_img', $avatar_url );
				}
			} else {
				delete_user_meta( $user_id, 'ysf_user_avatar' );
			}

			// 2. Display Name & Bio
			$display_name = isset( $_POST['display_name'] ) ? sanitize_text_field( wp_unslash( $_POST['display_name'] ) ) : '';
			$bio          = isset( $_POST['description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['description'] ) ) : '';

			$user_data = array( 'ID' => $user_id );
			if ( ! empty( $display_name ) ) {
				$user_data['display_name'] = $display_name;
			}
			$user_data['description'] = $bio;
			wp_update_user( $user_data );

			// 3. Theme Mods (Author Role & Bio for sidebar)
			if ( isset( $_POST['ysf_author_role'] ) ) {
				set_theme_mod( 'ysf_author_role', sanitize_text_field( wp_unslash( $_POST['ysf_author_role'] ) ) );
			}
			if ( isset( $_POST['ysf_author_bio'] ) ) {
				set_theme_mod( 'ysf_author_bio', sanitize_textarea_field( wp_unslash( $_POST['ysf_author_bio'] ) ) );
			}
			if ( ! empty( $bio ) && empty( get_theme_mod( 'ysf_welcome_p1' ) ) ) {
				set_theme_mod( 'ysf_welcome_p1', $bio );
			}

			$notice = '<div class="notice notice-success is-dismissible" style="border-left-color:#22c55e;"><p><strong>' . esc_html__( 'Profile and Avatar updated successfully!', 'ysf-blog' ) . '</strong></p></div>';
		}

		$avatar_id   = get_user_meta( $user_id, 'ysf_user_avatar', true );
		$avatar_url  = $avatar_id ? wp_get_attachment_image_url( $avatar_id, 'medium' ) : '';
		$author_role = get_theme_mod( 'ysf_author_role', 'Crochet Designer & Pattern Maker' );
		$author_bio  = get_theme_mod( 'ysf_author_bio', $current_user->description );
		if ( empty( $author_bio ) ) {
			$author_bio = get_theme_mod( 'ysf_welcome_p1', $current_user->description );
		}
		?>
		<div class="wrap" style="max-width:980px;margin-top:20px;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;">
			
			<!-- Header Banner -->
			<div style="background:linear-gradient(135deg,#1e293b 0%,#0f172a 100%);color:#fff;padding:28px 32px;border-radius:12px;box-shadow:0 4px 20px rgba(0,0,0,0.08);margin-bottom:24px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:16px;">
				<div>
					<span style="display:inline-block;background:rgba(255,255,255,0.12);color:#38bdf8;padding:4px 10px;border-radius:20px;font-size:11px;font-weight:700;letter-spacing:0.5px;text-transform:uppercase;margin-bottom:8px;">
						YSF BLOG &bull; Author Profile
					</span>
					<h1 style="color:#fff;margin:0 0 6px 0;font-size:24px;font-weight:700;">YSF Profile & Avatar Settings</h1>
					<p style="margin:0;color:#94a3b8;font-size:13px;">
						Upload your custom author picture and set your public profile details. Changes apply immediately across your entire website!
					</p>
				</div>
				<div style="background:rgba(34,197,94,0.15);border:1px solid rgba(34,197,94,0.3);color:#4ade80;padding:6px 14px;border-radius:20px;font-size:12px;font-weight:600;display:flex;align-items:center;gap:6px;">
					<span style="width:8px;height:8px;background:#22c55e;border-radius:50%;display:inline-block;"></span>
					Active & Synchronized
				</div>
			</div>

			<?php echo $notice; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

			<form method="post" action="">
				<?php wp_nonce_field( 'ysf_save_profile_action', 'ysf_profile_nonce' ); ?>
				<input type="hidden" name="ysf_profile_submitted" value="1" />

				<div style="display:grid;grid-template-columns:1fr;gap:24px;">

					<!-- Card 1: Local Profile Avatar -->
					<div style="background:#fff;border-radius:12px;box-shadow:0 2px 12px rgba(0,0,0,0.04);border:1px solid #e2e8f0;padding:28px;">
						<h2 style="margin-top:0;font-size:17px;font-weight:700;color:#0f172a;display:flex;align-items:center;gap:8px;border-bottom:1px solid #f1f5f9;padding-bottom:14px;">
							<span class="dashicons dashicons-format-image" style="color:#0284c7;"></span>
							Local Profile Picture / Avatar
						</h2>

						<div style="display:flex;align-items:center;gap:24px;margin-top:20px;flex-wrap:wrap;">
							<!-- Avatar Preview Box -->
							<div id="ysf-avatar-preview-box" style="width:110px;height:110px;border-radius:50%;overflow:hidden;background:#f8fafc;border:3px solid #cbd5e1;box-shadow:0 4px 10px rgba(0,0,0,0.06);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
								<?php if ( $avatar_url ) : ?>
									<img src="<?php echo esc_url( $avatar_url ); ?>" alt="Avatar" style="width:100%;height:100%;object-fit:cover;" />
								<?php else : ?>
									<span class="dashicons dashicons-admin-users" style="font-size:54px;width:54px;height:54px;color:#94a3b8;"></span>
								<?php endif; ?>
							</div>

							<!-- Controls -->
							<div style="flex:1;min-width:260px;">
								<input type="hidden" name="ysf_user_avatar" id="ysf_user_avatar" value="<?php echo esc_attr( $avatar_id ); ?>" />

								<div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin-bottom:10px;">
									<button type="button" class="button button-primary" id="ysf_pick_avatar_btn" style="padding:6px 16px;height:auto;font-weight:600;display:inline-flex;align-items:center;gap:6px;background:#0284c7;border-color:#0284c7;">
										<span class="dashicons dashicons-upload" style="font-size:18px;margin-top:1px;"></span> Choose / Upload Image
									</button>
									<button type="button" class="button" id="ysf_delete_avatar_btn" style="<?php echo $avatar_id ? '' : 'display:none;'; ?>color:#ef4444;border-color:#fca5a5;padding:6px 14px;height:auto;font-weight:600;">
										<span class="dashicons dashicons-trash" style="font-size:16px;margin-top:1px;"></span> Remove
									</button>
								</div>

								<p style="margin:0;color:#64748b;font-size:12px;line-height:1.5;">
									Upload any square JPG, PNG, or WebP. This replaces Gravatar across the entire website, recipe cards, comments, and the article sidebar author widget.
								</p>
							</div>
						</div>
					</div>

					<!-- Card 2: Author Details -->
					<div style="background:#fff;border-radius:12px;box-shadow:0 2px 12px rgba(0,0,0,0.04);border:1px solid #e2e8f0;padding:28px;">
						<h2 style="margin-top:0;font-size:17px;font-weight:700;color:#0f172a;display:flex;align-items:center;gap:8px;border-bottom:1px solid #f1f5f9;padding-bottom:14px;">
							<span class="dashicons dashicons-admin-users" style="color:#0284c7;"></span>
							Author Information & Sidebar Bio
						</h2>

						<div style="margin-top:18px;">
							<label for="display_name" style="display:block;font-weight:600;font-size:13px;color:#334155;margin-bottom:6px;">
								Display Name (Public Author Name):
							</label>
							<input type="text" name="display_name" id="display_name" class="regular-text" value="<?php echo esc_attr( $current_user->display_name ); ?>" style="width:100%;max-width:480px;padding:8px 12px;border:1px solid #cbd5e1;border-radius:6px;" />
							<p style="margin:4px 0 16px 0;color:#64748b;font-size:12px;">This name is displayed as the author on all published recipes and blog posts.</p>
						</div>

						<div style="margin-bottom:18px;">
							<label for="ysf_author_role" style="display:block;font-weight:600;font-size:13px;color:#334155;margin-bottom:6px;">
								Author Role / Subtitle:
							</label>
							<input type="text" name="ysf_author_role" id="ysf_author_role" class="regular-text" value="<?php echo esc_attr( $author_role ); ?>" style="width:100%;max-width:480px;padding:8px 12px;border:1px solid #cbd5e1;border-radius:6px;" />
							<p style="margin:4px 0 16px 0;color:#64748b;font-size:12px;">Subtitle shown right below your author name (e.g. <code>Crochet Designer &amp; Pattern Maker</code>).</p>
						</div>

						<div style="margin-bottom:18px;">
							<label for="ysf_author_bio" style="display:block;font-weight:600;font-size:13px;color:#334155;margin-bottom:6px;">
								Author Biography (Sidebar &amp; Recipe Cards):
							</label>
							<textarea name="ysf_author_bio" id="ysf_author_bio" rows="4" style="width:100%;max-width:680px;padding:10px 12px;border:1px solid #cbd5e1;border-radius:6px;font-size:13px;line-height:1.5;"><?php echo esc_textarea( $author_bio ); ?></textarea>
							<p style="margin:4px 0 0 0;color:#64748b;font-size:12px;">The bio paragraph displayed in the sidebar author widget on every article page.</p>
						</div>
					</div>

				</div>

				<div style="margin-top:24px;">
					<button type="submit" class="button button-primary" style="padding:10px 28px;font-size:14px;font-weight:700;height:auto;border-radius:8px;background:#0284c7;border-color:#0284c7;box-shadow:0 2px 8px rgba(2,132,199,0.35);">
						Save Profile Changes
					</button>
				</div>
			</form>

			<!-- Media Uploader Script -->
			<script type="text/javascript">
			jQuery(document).ready(function($) {
				var avatarFrame;
				$('#ysf_pick_avatar_btn').on('click', function(e) {
					e.preventDefault();
					if (avatarFrame) {
						avatarFrame.open();
						return;
					}
					avatarFrame = wp.media({
						title: 'Select or Upload Profile Picture',
						button: { text: 'Use this Image as Avatar' },
						library: { type: 'image' },
						multiple: false
					});
					avatarFrame.on('select', function() {
						var attachment = avatarFrame.state().get('selection').first().toJSON();
						var url = attachment.url;
						if (attachment.sizes && attachment.sizes.medium) {
							url = attachment.sizes.medium.url;
						} else if (attachment.sizes && attachment.sizes.thumbnail) {
							url = attachment.sizes.thumbnail.url;
						}
						$('#ysf_user_avatar').val(attachment.id);
						$('#ysf-avatar-preview-box').html('<img src="' + url + '" alt="Avatar" style="width:100%;height:100%;object-fit:cover;" />');
						$('#ysf_delete_avatar_btn').show();
					});
					avatarFrame.open();
				});

				$('#ysf_delete_avatar_btn').on('click', function(e) {
					e.preventDefault();
					$('#ysf_user_avatar').val('');
					$('#ysf-avatar-preview-box').html('<span class="dashicons dashicons-admin-users" style="font-size:54px;width:54px;height:54px;color:#94a3b8;"></span>');
					$(this).hide();
				});
			});
			</script>
		</div>
		<?php
	}

	/**
	 * Render fields in core WordPress Users -> Profile
	 */
	public function edit_user_profile( $user ) {
		$avatar_id  = get_user_meta( $user->ID, 'ysf_user_avatar', true );
		$avatar_url = $avatar_id ? wp_get_attachment_image_url( $avatar_id, 'thumbnail' ) : '';
		?>
		<h2>Local Profile Avatar</h2>
		<table class="form-table">
			<tr>
				<th><label for="ysf_user_avatar">Upload Profile Avatar</label></th>
				<td>
					<div style="display:flex;align-items:center;gap:16px;">
						<div id="ysf-avatar-preview" style="width:80px;height:80px;border-radius:50%;overflow:hidden;background:#eee;border:2px solid #ccc;display:flex;align-items:center;justify-content:center;">
							<?php if ( $avatar_url ) : ?>
								<img src="<?php echo esc_url( $avatar_url ); ?>" style="width:100%;height:100%;object-fit:cover;" />
							<?php else : ?>
								<span class="dashicons dashicons-admin-users" style="font-size:40px;width:40px;height:40px;color:#cbd5e1;"></span>
							<?php endif; ?>
						</div>
						<div>
							<input type="hidden" name="ysf_user_avatar" id="ysf_user_avatar" value="<?php echo esc_attr( $avatar_id ); ?>" />
							<button type="button" class="button" id="ysf_upload_avatar_btn">Choose / Upload Image</button>
							<button type="button" class="button button-link-delete" id="ysf_remove_avatar_btn" style="<?php echo $avatar_id ? '' : 'display:none;'; ?>">Remove</button>
							<p class="description">
								Upload your custom profile picture. It automatically replaces Gravatar across the entire theme!<br />
								<em>Tip: You can also manage your full profile anytime under <a href="<?php echo esc_url( admin_url( 'admin.php?page=ysf-profile' ) ); ?>">YSF Profile</a>.</em>
							</p>
						</div>
					</div>

					<script type="text/javascript">
					jQuery(document).ready(function($){
						var frame;
						$('#ysf_upload_avatar_btn').on('click', function(e){
							e.preventDefault();
							if (frame) { frame.open(); return; }
							frame = wp.media({
								title: 'Select Profile Avatar Image',
								button: { text: 'Use as Profile Avatar' },
								library: { type: 'image' },
								multiple: false
							});
							frame.on('select', function(){
								var attachment = frame.state().get('selection').first().toJSON();
								var url = attachment.url;
								if (attachment.sizes && attachment.sizes.thumbnail) {
									url = attachment.sizes.thumbnail.url;
								}
								$('#ysf_user_avatar').val(attachment.id);
								$('#ysf-avatar-preview').html('<img src="' + url + '" style="width:100%;height:100%;object-fit:cover;" />');
								$('#ysf_remove_avatar_btn').show();
							});
							frame.open();
						});

						$('#ysf_remove_avatar_btn').on('click', function(e){
							e.preventDefault();
							$('#ysf_user_avatar').val('');
							$('#ysf-avatar-preview').html('<span class="dashicons dashicons-admin-users" style="font-size:40px;width:40px;height:40px;color:#cbd5e1;"></span>');
							$(this).hide();
						});
					});
					</script>
				</td>
			</tr>
		</table>
		<?php
	}

	/**
	 * Save fields from core WordPress Users -> Profile
	 */
	public function edit_user_profile_update( $user_id ) {
		if ( ! current_user_can( 'edit_user', $user_id ) ) {
			return false;
		}
		if ( isset( $_POST['ysf_user_avatar'] ) ) {
			$avatar_id = absint( $_POST['ysf_user_avatar'] );
			if ( $avatar_id > 0 ) {
				update_user_meta( $user_id, 'ysf_user_avatar', $avatar_id );
				$avatar_url = wp_get_attachment_image_url( $avatar_id, 'full' );
				if ( $avatar_url ) {
					set_theme_mod( 'ysf_welcome_img', $avatar_url );
				}
			} else {
				delete_user_meta( $user_id, 'ysf_user_avatar' );
			}
		}
	}

	/**
	 * Replace get_avatar() with custom avatar
	 */
	public function get_avatar_data( $args, $id_or_email ) {
		$user_id = 0;

		if ( is_numeric( $id_or_email ) ) {
			$user_id = (int) $id_or_email;
		} elseif ( is_object( $id_or_email ) && ! empty( $id_or_email->user_id ) ) {
			$user_id = (int) $id_or_email->user_id;
		} elseif ( is_string( $id_or_email ) ) {
			$user = get_user_by( 'email', $id_or_email );
			if ( $user ) {
				$user_id = $user->ID;
			}
		}

		if ( $user_id > 0 ) {
			$avatar_id = get_user_meta( $user_id, 'ysf_user_avatar', true );
			if ( $avatar_id ) {
				$url = wp_get_attachment_image_url( $avatar_id, 'full' );
				if ( $url ) {
					$args['url'] = $url;
				}
			}
		}

		return $args;
	}
}

new YSF_Local_Avatars();
