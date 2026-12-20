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
	} elseif ( ! isset( $_POST['ysf_contact_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ysf_contact_nonce'] ) ), 'ysf_contact_action' ) ) {
		$ysf_form_error = true;
		$ysf_error_msg  = __( 'Security check failed. Please refresh the page and try again.', 'ysf-blog' );
	} else {
		$remote_ip = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ) );
		$client_ip = $remote_ip ?: 'unknown';
		$cf_ip     = isset( $_SERVER['HTTP_CF_CONNECTING_IP'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_CF_CONNECTING_IP'] ) ) : '';
		if ( $cf_ip && filter_var( $cf_ip, FILTER_VALIDATE_IP ) && $remote_ip ) {
			$cf_cidrs = array( '173.245.48.0/20','103.21.244.0/22','103.22.200.0/22','103.31.4.0/22','141.101.64.0/18','108.162.192.0/18','190.93.240.0/20','188.114.96.0/20','197.234.240.0/22','198.41.128.0/17','162.158.0.0/15','104.16.0.0/13','104.24.0.0/14','172.64.0.0/13','131.0.72.0/22' );
			if ( filter_var( $remote_ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 ) ) {
				$ip_long = ip2long( $remote_ip );
				foreach ( $cf_cidrs as $cidr ) {
					list( $sub, $bits ) = explode( '/', $cidr );
					$mask = -1 << ( 32 - (int) $bits );
					if ( ( $ip_long & $mask ) === ( ip2long( $sub ) & $mask ) ) {
						$client_ip = $cf_ip;
						break;
					}
				}
			} elseif ( filter_var( $remote_ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 ) ) {
				$bin_ip = inet_pton( $remote_ip );
				foreach ( array( '2400:cb00::/32','2606:4700::/32','2803:f800::/32','2405:b500::/32','2405:8100::/32','2a06:98c0::/29','2c0f:f248::/32' ) as $cidr ) {
					list( $sub, $bits ) = explode( '/', $cidr );
					$bytes = intdiv( (int) $bits, 8 );
					if ( substr( $bin_ip, 0, $bytes ) === substr( inet_pton( $sub ), 0, $bytes ) ) {
						$client_ip = $cf_ip;
						break;
					}
				}
			}
		}
		$rate_key  = 'ysf_contact_rl_' . md5( $client_ip );
		$attempts  = (int) get_transient( $rate_key );

		if ( $attempts >= 5 ) {
			$ysf_form_error = true;
			$ysf_error_msg  = __( 'Too many messages sent. Please wait 15 minutes and try again.', 'ysf-blog' );
		} else {
			$name    = sanitize_text_field( wp_unslash( $_POST['ysf_contact_name'] ?? '' ) );
			$email   = sanitize_email( wp_unslash( $_POST['ysf_contact_email'] ?? '' ) );
			$subject = sanitize_text_field( wp_unslash( $_POST['ysf_contact_subject'] ?? '' ) );
			$message = sanitize_textarea_field( wp_unslash( $_POST['ysf_contact_message'] ?? '' ) );

			if ( empty( $name ) || empty( $email ) || empty( $message ) || ! is_email( $email ) ) {
				$ysf_form_error = true;
				$ysf_error_msg  = ysf_t( 'contact_error', 'Please fill out all required fields correctly.' );
			} else {
				$site_identity = function_exists( 'ysf_get_site_identity' ) ? ysf_get_site_identity() : array();
				$admin_email   = ! empty( $site_identity['contact_email'] ) && is_email( $site_identity['contact_email'] ) ? $site_identity['contact_email'] : get_option( 'admin_email' );
				$site_name     = ! empty( $site_identity['site_name'] ) ? $site_identity['site_name'] : get_bloginfo( 'name' );
				$safe_name     = trim( preg_replace( '/[\r\n<>,"]+/', ' ', $name ) );
				$safe_site     = trim( preg_replace( '/[\r\n<>,"]+/', ' ', $site_name ) );
				$mail_subject  = sprintf( '[%s Contact] %s', $safe_site, $subject ? $subject : 'New Message' );

				$body    = "Name: $name\nEmail: $email\nSubject: $subject\n\nMessage:\n$message\n";
				$headers = array(
					'Content-Type: text/plain; charset=UTF-8',
					'From: ' . $safe_site . ' <' . $admin_email . '>',
					'Reply-To: ' . $safe_name . ' <' . $email . '>',
				);

				if ( wp_mail( $admin_email, $mail_subject, $body, $headers ) ) {
					set_transient( $rate_key, $attempts + 1, 15 * MINUTE_IN_SECONDS );
					$ysf_form_sent = true;
				} else {
					$ysf_form_error = true;
					$ysf_error_msg  = ysf_t( 'contact_error', 'Error sending message. Please try again later.' );
				}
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
