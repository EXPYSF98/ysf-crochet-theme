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
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>">home</a> &raquo; <?php echo esc_html( single_term_title( '', false ) ?: ( is_archive() ? get_the_archive_title() : 'Rezepte' ) ); ?>
			</div>
			<h1 class="archive-title">
				<?php echo esc_html( single_term_title( '', false ) ?: ( is_archive() ? get_the_archive_title() : 'Rezepte' ) ); ?>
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
					'prev_text' => '&larr; ' . esc_html__( 'Zurück', 'ysf-blog' ),
					'next_text' => esc_html__( 'Weiter', 'ysf-blog' ) . ' &rarr;',
				) ); ?>
			</div>

		<?php else : ?>
			<!-- Fallback Demo Recipes Matching Reference Image 3 -->
			<div class="recipes-grid-4">
				<?php
				$demo_archive = array(
					array( 'title' => 'Einfacher Halloumi Bowl Mit Reis Und Tzatziki Rezept', 'image' => 'salad.webp' ),
					array( 'title' => 'Cremige Zitronen-Feta-Pasta – Einfach...', 'image' => 'main-course.webp' ),
					array( 'title' => 'Saftige Blätterteig-Puten-Käse-Snacks Zum...', 'image' => 'baking.webp' ),
					array( 'title' => 'Cremige Nudeln Mit Gemüse In Tomatensauce', 'image' => 'soup.webp' ),
					array( 'title' => 'Orientalischer Rote Linsensalat Mit Feta Einfach...', 'image' => 'salad.webp' ),
					array( 'title' => 'Knuspriger Gnocchi-Salat Mit Cremigem Joghurt...', 'image' => 'hero.webp' ),
					array( 'title' => 'Saftige Pizza-Muffins Mit Salami Und Käse – Einfac...', 'image' => 'pastry.webp' ),
					array( 'title' => 'Schnelle Pizzaschnecken Genießen – Saftig...', 'image' => 'baking.webp' ),
					array( 'title' => 'Einfache Baguettescheiben Mit Tomaten &...', 'image' => 'hero.webp' ),
					array( 'title' => 'Herzhafte Toskanische Suppe: Perfektes...', 'image' => 'soup.webp' ),
				);
				foreach ( $demo_archive as $item ) :
					?>
					<a href="#" class="recipe-card-box-item">
						<div class="recipe-card-box-item__img-wrap">
							<img src="<?php echo esc_url( get_template_directory_uri() . '/assets/images/' . $item['image'] ); ?>" alt="<?php echo esc_attr( $item['title'] ); ?>" class="recipe-card-box-item__img" width="300" height="300" loading="lazy" decoding="async" />
						</div>
						<div class="recipe-card-box-item__body">
							<?php ysf_blog_rating_stars( 5.0 ); ?>
							<h3 class="recipe-card-box-item__title"><?php echo esc_html( $item['title'] ); ?></h3>
						</div>
					</a>
					<?php
				endforeach;
				?>
			</div>

			<div class="pagination-wrap" style="text-align: center; margin-top: 40px;">
				<span class="page-numbers current">1</span>
				<a class="page-numbers" href="#">2</a>
				<a class="page-numbers" href="#">3</a>
				<a class="page-numbers" href="#">4</a>
				<span class="page-numbers dots">&hellip;</span>
				<a class="page-numbers" href="#">28</a>
			</div>
		<?php endif; ?>
	</div>

</main>

<?php get_footer(); ?>
