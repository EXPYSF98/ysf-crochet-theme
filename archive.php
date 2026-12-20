<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * Archive Template — Genussvoll Kochen
 *
 * @package YSF_Blog
 */

get_header(); ?>

<main id="primary" class="site-main">

	<!-- Dark Plum Doodle Hero Banner -->
	<header class="archive-hero-banner">
		<div class="container archive-hero-content">
			<div class="archive-breadcrumb">
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>">home</a> &raquo; <?php echo esc_html( single_term_title( '', false ) ?: ( is_archive() ? get_the_archive_title() : 'Patterns' ) ); ?>
			</div>
			<h1 class="archive-title">
				<?php echo esc_html( single_term_title( '', false ) ?: ( is_archive() ? get_the_archive_title() : 'Patterns' ) ); ?>
			</h1>
			<?php if ( get_the_archive_description() ) : ?>
				<p class="archive-desc"><?php echo wp_kses_post( get_the_archive_description() ); ?></p>
			<?php endif; ?>
		</div>
	</header>

	<div class="container" style="padding-bottom: 60px;">
		<?php if ( have_posts() ) : ?>
			<div class="recipes-grid-4">
				<?php
				while ( have_posts() ) :
					the_post();
					?>
					<a href="<?php the_permalink(); ?>" class="recipe-card-box-item">
						<div class="recipe-card-box-item__img-wrap">
							<?php
							if ( has_post_thumbnail() ) {
								the_post_thumbnail( 'medium', array(
									'class'    => 'recipe-card-box-item__img',
									'loading'  => 'lazy',
									'decoding' => 'async',
									'sizes'    => '(max-width: 600px) 48vw, (max-width: 1024px) 25vw, 300px',
								) );
							} else {
								echo '<img src="' . esc_url( get_template_directory_uri() . '/assets/images/salad.webp' ) . '" alt="' . esc_attr( get_the_title() ) . '" class="recipe-card-box-item__img" width="300" height="300" loading="lazy" decoding="async" />';
							}
							?>
						</div>
						<div class="recipe-card-box-item__body">
							<?php ysf_blog_rating_stars( 5.0 ); ?>
							<h3 class="recipe-card-box-item__title"><?php the_title(); ?></h3>
						</div>
					</a>
					<?php
				endwhile;
				?>
			</div>

			<div class="pagination-wrap" style="text-align: center; margin-top: 40px;">
				<?php the_posts_pagination( array(
					'prev_text' => '&larr; ' . esc_html__( 'Previous', 'ysf-blog' ),
					'next_text' => esc_html__( 'Next', 'ysf-blog' ) . ' &rarr;',
				) ); ?>
			</div>

		<?php else : ?>
			<p style="text-align:center;padding:40px 0;color:var(--clr-text-muted);">No crochet patterns found in this category yet.</p>
		<?php endif; ?>
	</div>

</main>

<?php get_footer(); ?>
