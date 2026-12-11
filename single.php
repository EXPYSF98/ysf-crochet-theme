<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * Single Pattern / Post Template — Made With Sally (YSF Crochet)
 *
 * @package YSF_Crochet
 */

get_header(); ?>

<main id="primary" class="site-main">
	<?php
	while ( have_posts() ) :
		the_post();
		$categories = get_the_category();
		$cat_name   = ! empty( $categories ) ? $categories[0]->name : 'Crochet Patterns';
		$cat_link   = ! empty( $categories ) ? get_category_link( $categories[0]->term_id ) : home_url( '/' );
		$post_url    = get_permalink();
		$post_title  = get_the_title();
		$thumb_url   = has_post_thumbnail() ? get_the_post_thumbnail_url( get_the_ID(), 'large' ) : '';
		?>
		<article id="post-<?php the_ID(); ?>" <?php post_class( 'single-post-article single-craft-pattern' ); ?>>

			<div class="container single-post-layout-grid" style="margin-top: 35px; margin-bottom: 60px;">

				<!-- LEFT MAIN COLUMN -->
				<div class="single-post-main-column">

					<!-- Header -->
					<header class="single-post-header">
						<?php if ( ! empty( $categories ) ) : ?>
							<div>
								<a href="<?php echo esc_url( $cat_link ); ?>" class="craft-single-badge">
									<?php echo esc_html( $cat_name ); ?>
								</a>
							</div>
						<?php endif; ?>

						<h1 class="craft-single-title"><?php the_title(); ?></h1>

						<!-- Meta bar (Author & Date) -->
						<?php $ysf_post_author = function_exists( 'ysf_get_author_profile' ) ? ysf_get_author_profile() : array( 'name' => ( get_the_author() ?: 'Clara' ) ); ?>
						<div class="craft-meta-bar" style="margin-bottom: 25px;">
							<div class="craft-meta-info">
								<span class="craft-meta-author"><?php echo esc_html( $ysf_post_author['name'] ); ?></span>
								<span>•</span>
								<time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date( 'F j, Y' ) ); ?></time>
							</div>
						</div>
					</header>

					<!-- Featured Image (Full Image without cropping) -->
					<?php if ( has_post_thumbnail() ) : ?>
						<div class="single-post-hero-img" style="margin-bottom: 35px; border-radius: 18px; overflow: hidden; box-shadow: 0 6px 24px rgba(46,39,39,0.06);">
							<?php the_post_thumbnail( 'large', array(
								'style'         => 'width:100%; height:auto; display:block;',
								'loading'       => 'eager',
								'fetchpriority' => 'high',
								'decoding'      => 'async',
							) ); ?>
						</div>
					<?php endif; ?>

					<!-- Article Body Content -->
					<div id="pattern-content" class="entry-content" style="font-size: 1.05rem; line-height: 1.8;">
						<?php the_content(); ?>
					</div>

					<!-- In-Content Pinterest Pin Banner (Image 2) -->
					<div class="craft-pin-banner">
						<div class="craft-pin-banner__text">
							<h4>Love this crochet pattern?</h4>
							<p>Pin it to your favorite Pinterest board so you don't lose it!</p>
						</div>
						<a href="https://pinterest.com/pin/create/button/?url=<?php echo urlencode( $post_url ); ?>&media=<?php echo urlencode( $thumb_url ); ?>&description=<?php echo urlencode( $post_title ); ?>" target="_blank" rel="noopener" class="craft-btn" style="background: #E60023;">
							<svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M12 0c-6.627 0-12 5.372-12 12 0 5.084 3.163 9.426 7.627 11.174-.105-.949-.2-2.405.042-3.441.218-.937 1.407-5.965 1.407-5.965s-.359-.719-.359-1.782c0-1.668.967-2.914 2.171-2.914 1.023 0 1.518.769 1.518 1.69 0 1.029-.655 2.568-.994 3.995-.283 1.194.599 2.169 1.777 2.169 2.133 0 3.772-2.249 3.772-5.495 0-2.873-2.064-4.882-5.012-4.882-3.414 0-5.418 2.561-5.418 5.207 0 1.031.397 2.138.893 2.738.098.119.112.224.083.345l-.333 1.36c-.053.22-.174.267-.402.161-1.499-.698-2.436-2.889-2.436-4.649 0-3.785 2.75-7.262 7.929-7.262 4.163 0 7.398 2.967 7.398 6.931 0 4.136-2.607 7.464-6.227 7.464-1.216 0-2.359-.631-2.75-1.378l-.748 2.853c-.271 1.043-1.002 2.35-1.492 3.146 1.124.347 2.317.535 3.554.535 6.627 0 12-5.373 12-12 0-6.628-5.373-12-12-12z"/></svg>
							Pin This Pattern
						</a>
					</div>


					<!-- Next / Prev Pattern Navigation -->
					<div class="post-navigation-custom" style="margin-top: 40px; display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
						<?php
						$prev_post = get_previous_post();
						$next_post = get_next_post();
						?>
						<?php if ( $prev_post ) : ?>
							<a href="<?php echo esc_url( get_permalink( $prev_post->ID ) ); ?>" class="post-nav-card" style="display: block; padding: 18px 20px; background: #FFFFFF; border: 1px solid #EAE1D4; border-radius: 12px; text-decoration: none;">
								<span style="font-size: 0.78rem; font-weight: 700; color: var(--clr-primary); text-transform: uppercase;">&larr; Previous Pattern</span>
								<span style="display: block; font-family: var(--ff-heading); font-size: 0.98rem; font-weight: 700; color: #2E2727; margin-top: 4px;"><?php echo esc_html( get_the_title( $prev_post->ID ) ); ?></span>
							</a>
						<?php else : ?>
							<div></div>
						<?php endif; ?>

						<?php if ( $next_post ) : ?>
							<a href="<?php echo esc_url( get_permalink( $next_post->ID ) ); ?>" class="post-nav-card" style="display: block; padding: 18px 20px; background: #FFFFFF; border: 1px solid #EAE1D4; border-radius: 12px; text-decoration: none; text-align: right;">
								<span style="font-size: 0.78rem; font-weight: 700; color: var(--clr-primary); text-transform: uppercase;">Next Pattern &rarr;</span>
								<span style="display: block; font-family: var(--ff-heading); font-size: 0.98rem; font-weight: 700; color: #2E2727; margin-top: 4px;"><?php echo esc_html( get_the_title( $next_post->ID ) ); ?></span>
							</a>
						<?php endif; ?>
					</div>

					<!-- Related Patterns -->
					<?php
					if ( ! empty( $categories ) ) :
						$related_posts = new WP_Query( array(
							'category__in'        => array( $categories[0]->term_id ),
							'post__not_in'        => array( get_the_ID() ),
							'posts_per_page'      => 2,
							'ignore_sticky_posts' => 1,
						) );

						if ( $related_posts->have_posts() ) :
							?>
							<section class="related-posts-section" style="margin-top: 50px;">
								<h3 style="font-family: var(--ff-heading); font-size: 1.4rem; font-weight: 700; margin-bottom: 20px;">You Might Also Love</h3>
								<div class="craft-pattern-grid" style="grid-template-columns: repeat(2, 1fr);">
									<?php
									while ( $related_posts->have_posts() ) :
										$related_posts->the_post();
										?>
										<a href="<?php the_permalink(); ?>" class="craft-pattern-card">
											<div class="craft-pattern-card__img-wrap">
												<?php
												if ( has_post_thumbnail() ) {
													the_post_thumbnail( 'medium' );
												} else {
													echo '<img src="' . esc_url( get_template_directory_uri() . '/assets/images/pastry.webp' ) . '" alt="" width="300" height="300" />';
												}
												?>
											</div>
											<div class="craft-pattern-card__body">
												<h4 class="craft-pattern-card__title"><?php the_title(); ?></h4>
												<div class="craft-pattern-card__meta">
													<span>Free Pattern</span>
												</div>
											</div>
										</a>
										<?php
									endwhile;
									wp_reset_postdata();
									?>
								</div>
							</section>
							<?php
						endif;
					endif;
					?>

					<!-- Comments -->
					<?php
					if ( comments_open() || get_comments_number() ) :
						comments_template();
					endif;
					?>
				</div>

				<!-- RIGHT SIDEBAR COLUMN -->
				<aside class="single-post-sidebar">
					<!-- Sally Polaroid Author Widget (Image 2) -->
					<?php get_template_part( 'template-parts/sidebar-author' ); ?>

					<!-- Trending Patterns Widget (Image-Only Grid) -->
					<div class="sidebar-widget" style="background: #FFFFFF; border: 1px solid #EAE1D4; border-radius: 18px; padding: 24px; box-shadow: 0 4px 20px rgba(46,39,39,0.03); margin-bottom: 30px;">
						<h4 style="font-family: var(--ff-heading); font-size: 1.15rem; font-weight: 700; margin-bottom: 18px; color: #2E2727; display: flex; align-items: center; gap: 8px;">
							<span>✨</span> Popular Patterns
						</h4>
						<div class="sidebar-popular-grid" style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 12px;">
							<?php
							$pop_patterns = new WP_Query( array(
								'posts_per_page'      => 4,
								'post__not_in'        => array( get_the_ID() ),
								'post_status'         => 'publish',
								'ignore_sticky_posts' => 1,
							) );

							if ( $pop_patterns->have_posts() ) :
								while ( $pop_patterns->have_posts() ) :
									$pop_patterns->the_post();
									?>
									<a href="<?php the_permalink(); ?>" class="sidebar-popular-photo" title="<?php the_title_attribute(); ?>" style="display: block; border-radius: 12px; overflow: hidden; aspect-ratio: 1 / 1; box-shadow: 0 2px 8px rgba(46,39,39,0.06); border: 1px solid #EAE1D4; text-decoration: none;">
										<?php
										if ( has_post_thumbnail() ) {
											the_post_thumbnail( 'medium', array(
												'style'    => 'width: 100%; height: 100%; object-fit: cover; display: block;',
												'loading'  => 'lazy',
												'decoding' => 'async',
											) );
										} else {
											echo '<img src="' . esc_url( get_template_directory_uri() . '/assets/images/dessert.webp' ) . '" style="width: 100%; height: 100%; object-fit: cover; display: block;" loading="lazy" decoding="async" />';
										}
										?>
									</a>
									<?php
								endwhile;
								wp_reset_postdata();
							else :
								$demo_side = array(
									array( 'title' => 'Sleepy Bear Plushie', 'img' => 'dessert.webp' ),
									array( 'title' => 'Daisy Granny Bag', 'img' => 'pastry.webp' ),
									array( 'title' => 'Heirloom Baby Blanket', 'img' => 'baking.webp' ),
									array( 'title' => 'Chunky Knit Beanie', 'img' => 'hero.webp' ),
								);
								foreach ( $demo_side as $ds ) :
									?>
									<a href="#" class="sidebar-popular-photo" title="<?php echo esc_attr( $ds['title'] ); ?>" style="display: block; border-radius: 12px; overflow: hidden; aspect-ratio: 1 / 1; box-shadow: 0 2px 8px rgba(46,39,39,0.06); border: 1px solid #EAE1D4; text-decoration: none;">
										<img src="<?php echo esc_url( get_template_directory_uri() . '/assets/images/' . $ds['img'] ); ?>" width="150" height="150" loading="lazy" decoding="async" style="width: 100%; height: 100%; object-fit: cover; display: block;" />
									</a>
									<?php
								endforeach;
							endif;
							?>
						</div>
					</div>



					<?php if ( is_active_sidebar( 'sidebar-main' ) ) : ?>
						<div class="sidebar-extra-widgets">
							<?php dynamic_sidebar( 'sidebar-main' ); ?>
						</div>
					<?php endif; ?>
				</aside>

			</div>

		</article>
	<?php endwhile; ?>
</main>

<?php get_footer(); ?>
