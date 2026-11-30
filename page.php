<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
 get_header(); ?>

<main id="primary" class="site-main">
	<?php
	while ( have_posts() ) :
		the_post();
		?>
		<article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
			<header class="page-header-banner">
				<div class="container">
					<h1 class="page-header-banner__title"><?php the_title(); ?></h1>
				</div>
			</header>

			<div class="single-post-container" style="padding-top: 60px;">
				<div class="entry-content">
					<?php
					the_content();

					wp_link_pages( array(
						'before' => '<div class="page-links">' . esc_html__( 'Seiten:', 'ysf-blog' ),
						'after'  => '</div>',
					) );
					?>
				</div>

				<?php
				if ( comments_open() || get_comments_number() ) :
					comments_template();
				endif;
				?>
			</div>
		</article>
	<?php endwhile; ?>
</main>

<?php get_footer(); ?>
