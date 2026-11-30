<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
 get_header(); ?>

<main id="primary" class="site-main">
	<header class="page-header-banner">
		<div class="container">
			<span class="page-header-banner__tag">404</span>
			<h1 class="page-header-banner__title"><?php echo esc_html( ysf_t( 'page_not_found', 'Seite nicht gefunden' ) ); ?></h1>
			<p class="page-header-banner__desc"><?php echo esc_html( ysf_t( 'no_results', 'Die von dir gesuchte Seite existiert leider nicht mehr oder wurde verschoben.' ) ); ?></p>
		</div>
	</header>

	<section class="section-pad">
		<div class="container" style="max-width: 600px; text-align: center;">
			<p style="margin-bottom: 24px; font-size: 1.1rem; color: var(--clr-text-muted);"><?php echo esc_html( ysf_t( 'search_placeholder', 'Rezept oder Zutaten suchen...' ) ); ?></p>
			
			<div style="display: flex; justify-content: center; margin-bottom: 30px;">
				<?php get_search_form(); ?>
			</div>

			<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="btn btn--primary"><?php echo esc_html( ysf_t( 'back_to_home', 'Zurück zur Startseite' ) ); ?></a>
		</div>
	</section>
</main>

<?php get_footer(); ?>
