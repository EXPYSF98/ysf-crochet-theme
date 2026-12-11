<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * Template Name: Über uns / About Us Page (Made With Sally)
 * Template Post Type: page
 *
 * @package YSF_Crochet
 */

get_header();

$author         = function_exists( 'ysf_get_author_profile' ) ? ysf_get_author_profile() : array();
$sally_img      = ! empty( $author['img'] ) ? $author['img'] : get_template_directory_uri() . '/assets/images/portrait-avatar.webp?ver=3.1';
$author_name    = ! empty( $author['name'] ) ? $author['name'] : 'Clara';
$site_brand     = ! empty( $author['site_brand'] ) ? $author['site_brand'] : ( get_bloginfo( 'name' ) ?: 'CrochetWithClara' );
$about_caption  = ! empty( $author['caption'] ) ? $author['caption'] : "{$author_name} in studio ♡";
$about_sign     = ! empty( $author['signature'] ) ? $author['signature'] : "xoxo, {$author_name}";
$about_p1       = ! empty( $author['p1'] ) ? $author['p1'] : '';
$about_p2       = ! empty( $author['p2'] ) ? $author['p2'] : '';

$page_post      = get_queried_object();
$raw_page_body  = ( $page_post instanceof WP_Post && ! empty( $page_post->post_content ) ) ? trim( (string) $page_post->post_content ) : '';
?>

<main id="primary" class="site-main craft-about-page">

	<!-- 1. HERO HEADER -->
	<section class="craft-about-hero container">
		<span class="craft-hero-badge" style="margin-bottom: 16px;">✦ ABOUT <?php echo esc_html( strtoupper( $site_brand ) ); ?></span>
		<h1>Welcome to <em><?php echo esc_html( $site_brand ); ?></em>.</h1>
		<p>Meet <?php echo esc_html( $author_name ); ?>, the creator behind <?php echo esc_html( $site_brand ); ?>, and discover our story, values, and everyday inspiration.</p>
	</section>

	<!-- 2. STORY SPLIT -->
	<section class="craft-story-section container">
		<div class="craft-story-grid">
			
			<!-- Left: Author Polaroid Photo with Washi Tape -->
			<div style="display: flex; justify-content: center;">
				<div class="polaroid-card" style="width: 320px; transform: rotate(-2deg);">
					<div class="washi-tape washi-tape--sage"></div>
					<div class="polaroid-img-wrap">
						<img src="<?php echo esc_url( $sally_img ); ?>" alt="<?php echo esc_attr( $author_name ); ?>" width="300" height="300" loading="lazy" decoding="async" />
					</div>
					<div class="polaroid-caption"><?php echo esc_html( $about_caption ); ?></div>
				</div>
			</div>

			<!-- Right: Story Narrative -->
			<div class="craft-story-content">
				<span style="font-size: 0.82rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.08em; color: var(--clr-primary, #B76E69); display: block; margin-bottom: 8px;">OUR STORY</span>
				<h2>Hi, I'm <?php echo esc_html( $author_name ); ?> — Welcome to <?php echo esc_html( $site_brand ); ?></h2>
				<?php if ( '' !== $raw_page_body ) : ?>
					<div class="entry-content">
						<?php echo wp_kses_post( apply_filters( 'the_content', $raw_page_body ) ); ?>
					</div>
				<?php else : ?>
					<p><?php echo esc_html( $about_p1 ); ?></p>
					<?php if ( ! empty( $about_p2 ) ) : ?>
						<p><?php echo esc_html( $about_p2 ); ?></p>
					<?php endif; ?>
				<?php endif; ?>
				<div style="margin-top: 24px;">
					<span class="craft-signature" style="font-size: 2.4rem;"><?php echo esc_html( $about_sign ); ?></span>
				</div>
			</div>

		</div>
	</section>

	<!-- 3. CORE VALUES SECTION (Image 3) -->
	<section class="craft-values-section container">
		<div style="text-align: center; margin-bottom: 40px;">
			<h2 style="font-size: 2.2rem; margin-bottom: 8px;">What I Believe In</h2>
			<p style="color: #786E6E; font-size: 1.05rem;">Three simple promises behind every pattern I publish.</p>
		</div>

		<div class="craft-values-grid">
			<div class="craft-value-card">
				<div class="craft-value-card__icon">🌱</div>
				<h3 class="craft-value-card__title">Beginner-Friendly Always</h3>
				<p class="craft-value-card__desc">
					Every pattern is written in clear, plain language with full abbreviation keys, stitch tutorials, and helpful photos so you never feel stuck.
				</p>
			</div>

			<div class="craft-value-card">
				<div class="craft-value-card__icon">☕</div>
				<h3 class="craft-value-card__title">No Pressure, Just Joy</h3>
				<p class="craft-value-card__desc">
					Crafting should be relaxing, never stressful. It's about enjoying the gentle rhythm of your hands and celebrating every handmade imperfection.
				</p>
			</div>

			<div class="craft-value-card">
				<div class="craft-value-card__icon">🎁</div>
				<h3 class="craft-value-card__title">Free Forever</h3>
				<p class="craft-value-card__desc">
					Creative inspiration should be open to all. I believe in providing high-quality, beautifully designed patterns 100% free for makers worldwide.
				</p>
			</div>
		</div>
	</section>

	<!-- 4. LARGE QUOTE BANNER (Image 3) -->
	<section class="container">
		<div class="craft-quote-banner">
			<p class="craft-quote-text">
				“Crochet isn't just about making things out of yarn. It's about slowing down, making something with your hands, and wrapping someone in love.”
			</p>
		</div>
	</section>

	<!-- 5. CURRENT FAVORITES GRID (Image 3) -->
	<section class="craft-favorites-section container" style="padding: 20px 0 50px 0;">
		<div class="craft-section-header">
			<div>
				<h2 class="craft-section-title"><?php echo esc_html( $author_name ); ?>'s Current Favorites</h2>
				<p class="craft-section-subtitle">The makes I find myself reaching for <em>again and again</em>.</p>
			</div>
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="craft-view-all-link">
				Browse All Patterns &rarr;
			</a>
		</div>

		<div class="craft-pattern-grid">
			<?php
			$fav_query = new WP_Query( array(
				'posts_per_page'      => 4,
				'post_status'         => 'publish',
				'ignore_sticky_posts' => 1,
			) );

			if ( $fav_query->have_posts() ) :
				$count = 1;
				while ( $fav_query->have_posts() ) :
					$fav_query->the_post();
					?>
					<a href="<?php the_permalink(); ?>" class="craft-pattern-card">
						<div class="craft-pattern-card__img-wrap">
							<div class="craft-num-badge"><?php echo (int) $count; ?></div>
							<?php
							if ( has_post_thumbnail() ) {
								the_post_thumbnail( 'medium' );
							} else {
								echo '<img src="' . esc_url( get_template_directory_uri() . '/assets/images/dessert.webp' ) . '" alt="" width="300" height="300" />';
							}
							?>
						</div>
						<div class="craft-pattern-card__body">
							<span class="craft-pattern-card__category">Favorite Make</span>
							<h3 class="craft-pattern-card__title"><?php the_title(); ?></h3>
							<div class="craft-pattern-card__meta">
								<span>Free Pattern</span>
							</div>
						</div>
					</a>
					<?php
					$count++;
				endwhile;
				wp_reset_postdata();
			else :
				$demo_favs = array(
					array( 'title' => 'Sleepy Bear Amigurumi', 'img' => 'dessert.webp' ),
					array( 'title' => 'Daisy Granny Square Bag', 'img' => 'pastry.webp' ),
					array( 'title' => 'Chunky Knit Beanie Pattern', 'img' => 'hero.webp' ),
					array( 'title' => 'Heirloom Shell Baby Blanket', 'img' => 'baking.webp' ),
				);
				$count = 1;
				foreach ( $demo_favs as $df ) :
					?>
					<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="craft-pattern-card">
						<div class="craft-pattern-card__img-wrap">
							<div class="craft-num-badge"><?php echo (int) $count; ?></div>
							<img src="<?php echo esc_url( get_template_directory_uri() . '/assets/images/' . $df['img'] ); ?>" alt="" width="300" height="300" />
						</div>
						<div class="craft-pattern-card__body">
							<span class="craft-pattern-card__category">Favorite Make</span>
							<h3 class="craft-pattern-card__title"><?php echo esc_html( $df['title'] ); ?></h3>
							<div class="craft-pattern-card__meta">
								<span>Free Pattern</span>
							</div>
						</div>
					</a>
					<?php
					$count++;
				endforeach;
			endif;
			?>
		</div>
	</section>

	<!-- 6. DARK CHARCOAL CTA BANNER (Image 3) -->
	<section class="container">
		<div class="craft-cta-dark">
			<h2>Ready to <em>pick up your hook</em>?</h2>
			<p>Explore our library of 100+ free crochet patterns for blankets, amigurumi, baby keepsakes, and cozy garments.</p>
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="craft-cta-btn">
				BROWSE ALL PATTERNS &rarr;
			</a>
		</div>
	</section>

	<!-- Extra Editor Content if needed -->
	<?php
	$content = trim( get_the_content() );
	if ( ! empty( $content ) ) :
		?>
		<div class="container" style="margin-top: 40px;">
			<div class="about-page-extra-content entry-content" style="background: #FFFFFF; border: 1px solid #E8DFD3; border-radius: 18px; padding: 40px; box-shadow: 0 4px 20px rgba(46,39,39,0.03);">
				<?php echo wp_kses_post( $content ); ?>
			</div>
		</div>
	<?php endif; ?>

</main>

<?php get_footer(); ?>
