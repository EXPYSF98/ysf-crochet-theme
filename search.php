<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * Search Results Template — Genussvoll Kochen
 *
 * @package YSF_Blog
 */

get_header(); ?>

<main id="primary" class="site-main">

	<!-- Dark Plum Doodle Hero Banner -->
	<header class="archive-hero-banner">
		<div class="container archive-hero-content">
			<div class="archive-breadcrumb">
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>">home</a> &raquo; <?php echo esc_html( ysf_t( 'search', 'Suche' ) ); ?>
			</div>
			<h1 class="archive-title">
				<?php echo esc_html( ysf_t( 'search_results', 'Suchergebnisse für' ) ); ?>: &ldquo;<?php echo esc_html( get_search_query() ); ?>&rdquo;
			</h1>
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
					'prev_text' => '&larr; ' . esc_html__( 'Zurück', 'ysf-blog' ),
					'next_text' => esc_html__( 'Weiter', 'ysf-blog' ) . ' &rarr;',
				) ); ?>
			</div>

		<?php else : ?>
			<div style="text-align: center; padding: 50px 20px;">
				<h3 style="margin-bottom: 16px;"><?php echo esc_html( ysf_t( 'no_results', 'Keine Rezepte gefunden' ) ); ?></h3>
				<p style="color: var(--clr-text-muted); margin-bottom: 24px;">Versuche es mit einem anderen Suchbegriff.</p>
				<div style="max-width: 400px; margin: 0 auto;">
					<?php get_search_form(); ?>
				</div>
			</div>
		<?php endif; ?>
	</div>

</main>

<?php get_footer(); ?>
