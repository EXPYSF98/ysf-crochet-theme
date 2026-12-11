<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * Template Name: Kontakt / Contact Page
 * Template Post Type: page
 */

get_header();

// Process native form submission if used
$ysf_form_sent  = false;
$ysf_form_error = false;
$ysf_error_msg  = '';

if ( isset( $_POST['ysf_contact_submit'] ) ) {
	if ( ! empty( $_POST['ysf_hp_check'] ) ) {
		$ysf_form_sent = true;
	} elseif ( ! isset( $_POST['ysf_contact_nonce'] ) || ! wp_verify_nonce( $_POST['ysf_contact_nonce'], 'ysf_contact_action' ) ) {
		$ysf_form_error = true;
		$ysf_error_msg  = __( 'Sicherheitsprüfung fehlgeschlagen.', 'ysf-blog' );
	} else {
		$name    = sanitize_text_field( $_POST['ysf_contact_name'] ?? '' );
		$email   = sanitize_email( $_POST['ysf_contact_email'] ?? '' );
		$subject = sanitize_text_field( $_POST['ysf_contact_subject'] ?? '' );
		$message = sanitize_textarea_field( $_POST['ysf_contact_message'] ?? '' );

		if ( empty( $name ) || empty( $email ) || empty( $message ) || ! is_email( $email ) ) {
			$ysf_form_error = true;
			$ysf_error_msg  = ysf_t( 'contact_error', 'Bitte fülle alle Pflichtfelder korrekt aus.' );
		} else {
			$site_identity = function_exists( 'ysf_get_site_identity' ) ? ysf_get_site_identity() : array();
			$admin_email   = ! empty( $site_identity['contact_email'] ) ? $site_identity['contact_email'] : get_option( 'admin_email' );
			$site_name     = ! empty( $site_identity['site_name'] ) ? $site_identity['site_name'] : get_bloginfo( 'name' );
			$mail_subject  = sprintf( '[%s Contact] %s', $site_name, $subject ? $subject : 'New Message' );
			
			$body  = "Name: $name\nE-Mail: $email\nBetreff: $subject\n\nNachricht:\n$message\n";
			$headers = array(
				'Content-Type: text/plain; charset=UTF-8',
				'From: ' . $site_name . ' <' . $admin_email . '>',
				'Reply-To: ' . $name . ' <' . $email . '>',
			);

			if ( wp_mail( $admin_email, $mail_subject, $body, $headers ) ) {
				$ysf_form_sent = true;
			} else {
				$ysf_form_error = true;
				$ysf_error_msg  = ysf_t( 'contact_error', 'Fehler beim Senden.' );
			}
		}
	}
}
?>

<main id="primary" class="site-main contact-simple-page">
	<div class="container section-pad">
		<div class="contact-simple-container">
			
			<?php if ( $ysf_form_sent ) : ?>
				<div class="contact-alert contact-alert--success" style="background: #E8F5E9; color: #2E7D32; padding: 14px 18px; border-radius: 6px; margin-bottom: 24px; font-weight: 600;">
					<p style="margin:0;">✓ <?php echo esc_html( ysf_t( 'contact_success', 'Vielen Dank! Deine Nachricht wurde erfolgreich versendet.' ) ); ?></p>
				</div>
			<?php endif; ?>

			<?php if ( $ysf_form_error ) : ?>
				<div class="contact-alert contact-alert--error" style="background: #FFEBEE; color: #C62828; padding: 14px 18px; border-radius: 6px; margin-bottom: 24px; font-weight: 600;">
					<p style="margin:0;"><?php echo esc_html( $ysf_error_msg ); ?></p>
				</div>
			<?php endif; ?>

			<div class="contact-simple-form-wrapper">
				<?php
				$content = trim( get_the_content() );
				$has_existing_form = false;
				if ( ! empty( $content ) ) {
					echo '<div class="contact-page-intro" style="margin-bottom: 24px;">' . wp_kses_post( apply_filters( 'the_content', $content ) ) . '</div>';
					if ( strpos( $content, '<form' ) !== false ) {
						$has_existing_form = true;
					}
				}
				
				if ( ! $has_existing_form ) :
					?>
					<form action="" method="post" class="ysf-simple-form">
						<?php wp_nonce_field( 'ysf_contact_action', 'ysf_contact_nonce' ); ?>
						<div style="display:none;"><input type="text" name="ysf_hp_check" value="" autocomplete="off"></div>
						
						<div class="simple-form-group">
							<label for="ysf_contact_name"><?php echo esc_html( ysf_t( 'your_name', 'Dein Name' ) ); ?> *</label>
							<input type="text" id="ysf_contact_name" name="ysf_contact_name" required>
						</div>

						<div class="simple-form-group">
							<label for="ysf_contact_email"><?php echo esc_html( ysf_t( 'your_email', 'Deine E-Mail-Adresse' ) ); ?> *</label>
							<input type="email" id="ysf_contact_email" name="ysf_contact_email" required>
						</div>

						<div class="simple-form-group">
							<label for="ysf_contact_subject"><?php echo esc_html( ysf_t( 'subject', 'Betreff' ) ); ?></label>
							<input type="text" id="ysf_contact_subject" name="ysf_contact_subject">
						</div>

						<div class="simple-form-group">
							<label for="ysf_contact_message"><?php echo esc_html( ysf_t( 'your_message', 'Deine Nachricht' ) ); ?> *</label>
							<textarea id="ysf_contact_message" name="ysf_contact_message" rows="8" required></textarea>
						</div>

						<div class="simple-form-submit">
							<button type="submit" name="ysf_contact_submit" class="simple-submit-btn"><?php echo esc_html( ysf_t( 'send_message', 'Nachricht senden' ) ); ?></button>
						</div>
					</form>
				<?php endif; ?>
			</div>

		</div>
	</div>
</main>

<?php get_footer(); ?>
