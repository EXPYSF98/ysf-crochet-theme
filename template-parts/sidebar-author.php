<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * Sidebar About Author Component — Made With Sally (YSF Crochet)
 *
 * @package YSF_Crochet
 */

if ( ! get_theme_mod( 'ysf_sidebar_show_author', true ) && ! get_theme_mod( 'ysf_show_sidebar_author', true ) ) {
	return;
}

$author           = function_exists( 'ysf_get_author_profile' ) ? ysf_get_author_profile() : array();
$author_img       = ! empty( $author['img'] ) ? $author['img'] : get_template_directory_uri() . '/assets/images/portrait-avatar.webp?ver=3.1';
$author_name      = ! empty( $author['name'] ) ? $author['name'] : 'Clara';
$author_tag       = get_theme_mod( 'ysf_sidebar_author_tag', 'MEET THE DESIGNER' );
$author_title     = ! empty( $author['sidebar_title'] ) ? $author['sidebar_title'] : "Hi, I'm {$author_name}!";
$author_role      = ! empty( $author['role'] ) ? $author['role'] : 'Crochet Designer & Pattern Maker';
$author_bio       = ! empty( $author['sidebar_bio'] ) ? $author['sidebar_bio'] : '';
$author_caption   = ! empty( $author['caption'] ) ? $author['caption'] : "{$author_name} at work ♡";
$author_signature = ! empty( $author['signature'] ) ? $author['signature'] : "xoxo, {$author_name}";
$btn_text         = ! empty( $author['btn_text'] ) ? $author['btn_text'] : 'READ MY STORY →';
$btn_url          = ! empty( $author['btn_url'] ) ? $author['btn_url'] : '/about-us/';
?>

<div class="sidebar-author-widget craft-sidebar-polaroid" style="background: #FFFFFF; border: 1px solid #E8DFD3; border-radius: 18px; padding: 28px 24px; box-shadow: 0 4px 20px rgba(46,39,39,0.04); margin-bottom: 30px; text-align: center; position: relative;">
	
	<div class="sidebar-author__tag" style="font-size: 0.76rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.1em; color: var(--clr-primary, #B76E69); margin-bottom: 18px;">
		✦ <?php echo esc_html( $author_tag ); ?>
	</div>

	<!-- Polaroid Photo with Washi Tape -->
	<div class="polaroid-card" style="max-width: 200px; margin: 0 auto 20px auto; padding: 10px 10px 20px 10px; transform: rotate(-1.5deg);">
		<div class="washi-tape washi-tape--sage" style="width: 65px; height: 20px; top: -10px;"></div>
		<div class="polaroid-img-wrap" style="aspect-ratio: 1/1;">
			<img src="<?php echo esc_url( $author_img ); ?>" alt="<?php echo esc_attr( $author_title ); ?>" width="180" height="180" loading="lazy" decoding="async" style="width: 100%; height: 100%; object-fit: cover;" />
		</div>
		<div class="polaroid-caption" style="font-size: 1.15rem; margin-top: 8px;"><?php echo esc_html( $author_caption ); ?></div>
	</div>

	<h4 style="font-family: var(--ff-heading); font-size: 1.35rem; font-weight: 700; color: #2E2727; margin-bottom: 4px;">
		<?php echo esc_html( $author_title ); ?>
	</h4>
	<div style="font-size: 0.82rem; font-weight: 600; color: var(--clr-sage, #8FA286); text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 14px;">
		<?php echo esc_html( $author_role ); ?>
	</div>

	<p style="font-size: 0.92rem; line-height: 1.65; color: #615858; margin-bottom: 20px;">
		<?php echo esc_html( $author_bio ); ?>
	</p>

	<div style="margin-bottom: 18px;">
		<span class="craft-signature" style="font-size: 1.9rem;"><?php echo esc_html( $author_signature ); ?></span>
	</div>

	<div>
		<a href="<?php echo esc_url( home_url( $btn_url ) ); ?>" class="craft-btn" style="padding: 10px 22px; font-size: 0.82rem; width: 100%; justify-content: center;">
			READ MY STORY &rarr;
		</a>
	</div>
</div>
