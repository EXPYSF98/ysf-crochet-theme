<?php if ( ! defined( 'ABSPATH' ) ) { exit; } ?>
<article id="post-<?php the_ID(); ?>" <?php post_class( 'recipe-card-box-item' ); ?>>
	<a href="<?php the_permalink(); ?>" class="recipe-card-box-item__img-wrap" aria-label="<?php the_title_attribute(); ?>">
		<?php if ( has_post_thumbnail() ) : ?>
			<?php the_post_thumbnail( 'medium', array(
				'class'    => 'recipe-card-box-item__img',
				'loading'  => 'lazy',
				'decoding' => 'async',
				'sizes'    => '(max-width: 600px) 48vw, (max-width: 1024px) 25vw, 300px',
			) ); ?>
		<?php else : ?>
			<img src="<?php echo esc_url( get_template_directory_uri() . '/assets/images/salad.webp' ); ?>" alt="<?php the_title_attribute(); ?>" class="recipe-card-box-item__img" width="300" height="300" loading="lazy" decoding="async" />
		<?php endif; ?>
	</a>

	<div class="recipe-card-box-item__body">
		<?php ysf_blog_rating_stars( 5.0 ); ?>
		<h3 class="recipe-card-box-item__title">
			<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
		</h3>
	</div>
</article>
