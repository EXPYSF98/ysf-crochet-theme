<?php
/**
 * The Footer Template — YSF Crochet
 *
 * @package YSF_Crochet
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>

<footer class="footer craft-footer" id="colophon">
	<div class="container craft-footer__container">
		<div class="craft-footer__links">
			<?php
			$footer_pages = function_exists( 'ysf_get_footer_page_links' ) ? ysf_get_footer_page_links() : array();
			if ( ! empty( $footer_pages ) ) :
				foreach ( $footer_pages as $fp ) :
					?>
					<a href="<?php echo esc_url( $fp['url'] ); ?>"><?php echo esc_html( $fp['label'] ); ?></a>
					<?php
				endforeach;
			endif;
			?>
		</div>

		<div class="craft-footer__divider" aria-hidden="true"></div>

		<div class="craft-footer__bottom">
			<?php
			$site_identity = function_exists( 'ysf_get_site_identity' ) ? ysf_get_site_identity() : array();
			$footer_brand  = ! empty( $site_identity['site_name'] ) ? $site_identity['site_name'] : ( get_bloginfo( 'name' ) ?: 'CROCHETWITHCLARA' );
			?>
			<span class="craft-footer__copy">&copy; <?php echo esc_html( date( 'Y' ) ); ?> <?php echo esc_html( $footer_brand ); ?>. <?php echo esc_html__( 'ALL RIGHTS RESERVED.', 'ysf-blog' ); ?></span>
			<?php
			$pin_link = get_theme_mod( 'ysf_social_pinterest', 'https://pinterest.com/' );
			if ( ! empty( $pin_link ) ) :
			?>
			<a href="<?php echo esc_url( $pin_link ); ?>" target="_blank" rel="noopener" class="craft-footer__pin-link" aria-label="Pinterest">
				<svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M12 0c-6.627 0-12 5.372-12 12 0 5.084 3.163 9.426 7.627 11.174-.105-.949-.2-2.405.042-3.441.218-.937 1.407-5.965 1.407-5.965s-.359-.719-.359-1.782c0-1.668.967-2.914 2.171-2.914 1.023 0 1.518.769 1.518 1.69 0 1.029-.655 2.568-.994 3.995-.283 1.194.599 2.169 1.777 2.169 2.133 0 3.772-2.249 3.772-5.495 0-2.873-2.064-4.882-5.012-4.882-3.414 0-5.418 2.561-5.418 5.207 0 1.031.397 2.138.893 2.738.098.119.112.224.083.345l-.333 1.36c-.053.22-.174.267-.402.161-1.499-.698-2.436-2.889-2.436-4.649 0-3.785 2.75-7.262 7.929-7.262 4.163 0 7.398 2.967 7.398 6.931 0 4.136-2.607 7.464-6.227 7.464-1.216 0-2.359-.631-2.75-1.378l-.748 2.853c-.271 1.043-1.002 2.35-1.492 3.146 1.124.347 2.317.535 3.554.535 6.627 0 12-5.373 12-12 0-6.628-5.373-12-12-12z"/></svg>
			</a>
			<?php endif; ?>
		</div>
	</div>
</footer>

<?php if ( get_theme_mod( 'ysf_enable_cookie', false ) ) : ?>
	<div id="ysf-cookie-banner" class="ysf-cookie-banner">
		<div class="ysf-cookie-banner__inner container">
			<p class="ysf-cookie-banner__text">
				<?php echo esc_html( get_theme_mod( 'ysf_cookie_text', ysf_t( 'cookies_text', 'This website uses cookies to enhance your crafting experience.' ) ) ); ?>
			</p>
			<button id="ysf-cookie-accept" class="btn btn--primary btn--small ysf-cookie-banner__btn">
				<?php echo esc_html( get_theme_mod( 'ysf_cookie_btn', ysf_t( 'cookies_btn', 'Got it' ) ) ); ?>
			</button>
		</div>
	</div>
<?php endif; ?>

<?php wp_footer(); ?>
</body>
</html>
