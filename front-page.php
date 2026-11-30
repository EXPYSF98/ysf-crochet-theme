<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * The Front Page Template — YSF Crochet (Made With Sally)
 *
 * @package YSF_Crochet
 */

get_header(); ?>

<main id="primary" class="site-main">

	<!-- 1. CRAFT HERO SECTION -->
	<section class="craft-hero">
		<div class="container">
			<div class="craft-hero-inner">
				
				<!-- Hero Left: Text, Stats, Search -->
				<div class="craft-hero-content">
					<?php $hero_badge = get_theme_mod( 'ysf_hero_badge', 'Welcome to my crochet corner' ); ?>
					<?php if ( ! empty( $hero_badge ) ) : ?>
						<span class="craft-hero-badge">
							✦ <?php echo esc_html( $hero_badge ); ?>
						</span>
					<?php endif; ?>
					
					<h1 class="craft-hero-title">
						<?php echo wp_kses_post( get_theme_mod( 'ysf_hero_title', 'Free, easy crochet patterns for <em>every season</em>.' ) ); ?>
					</h1>
					
					<p class="craft-hero-desc">
						<?php echo esc_html( get_theme_mod( 'ysf_hero_desc', "Simple, modern patterns designed for real life. Whether you're making your first granny square or your fiftieth sweater, you'll find something cozy to make today." ) ); ?>
					</p>

					<!-- Stats Counter -->
					<div class="craft-hero-stats">
						<div class="craft-stat-item">
							<span class="craft-stat-number"><?php echo esc_html( get_theme_mod( 'ysf_stat1_num', '100+' ) ); ?></span>
							<span class="craft-stat-label"><?php echo esc_html( get_theme_mod( 'ysf_stat1_label', 'Free Patterns' ) ); ?></span>
						</div>
						<div class="craft-stat-item">
							<span class="craft-stat-number"><?php echo esc_html( get_theme_mod( 'ysf_stat2_num', '8' ) ); ?></span>
							<span class="craft-stat-label"><?php echo esc_html( get_theme_mod( 'ysf_stat2_label', 'Categories' ) ); ?></span>
						</div>
						<div class="craft-stat-item">
							<span class="craft-stat-number"><?php echo esc_html( get_theme_mod( 'ysf_stat3_num', '4' ) ); ?></span>
							<span class="craft-stat-label"><?php echo esc_html( get_theme_mod( 'ysf_stat3_label', 'Skill Levels' ) ); ?></span>
						</div>
					</div>

					<!-- Search Bar -->
					<div class="craft-hero-search">
						<form role="search" method="get" class="craft-search-box" action="<?php echo esc_url( home_url( '/' ) ); ?>">
							<input type="search" class="craft-search-input" placeholder="<?php echo esc_attr( get_theme_mod( 'ysf_search_placeholder', 'Search 100+ free crochet patterns...' ) ); ?>" value="<?php echo get_search_query(); ?>" name="s" />
							<button type="submit" class="craft-search-btn" aria-label="Search">
								<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
								<span>Search</span>
							</button>
						</form>
					</div>
				</div>

				<!-- Hero Right: Organic Blob + Polaroid Collage with Washi Tape -->
				<?php
				$polaroid1_img     = get_theme_mod( 'ysf_polaroid1_img' ) ?: get_template_directory_uri() . '/assets/images/pastry.webp';
				$polaroid1_caption = get_theme_mod( 'ysf_polaroid1_caption', 'Daisy Granny Bag' );
				$polaroid2_img     = get_theme_mod( 'ysf_polaroid2_img' ) ?: get_template_directory_uri() . '/assets/images/dessert.webp';
				$polaroid2_caption = get_theme_mod( 'ysf_polaroid2_caption', 'Sleepy Bear Plushie' );
				?>
				<div class="craft-hero-visual">
					<div class="craft-hero-blob"></div>
					<div class="craft-hero-polaroids">
						
						<!-- Polaroid 1 -->
						<div class="polaroid-card craft-hero-polaroid-1">
							<div class="washi-tape washi-tape--sage"></div>
							<div class="polaroid-img-wrap">
								<img src="<?php echo esc_url( $polaroid1_img ); ?>" alt="<?php echo esc_attr( $polaroid1_caption ); ?>" width="280" height="280" loading="eager" decoding="async" />
							</div>
							<div class="polaroid-caption"><?php echo esc_html( $polaroid1_caption ); ?></div>
						</div>

						<!-- Polaroid 2 -->
						<div class="polaroid-card craft-hero-polaroid-2">
							<div class="washi-tape washi-tape--rose"></div>
							<div class="polaroid-img-wrap">
								<img src="<?php echo esc_url( $polaroid2_img ); ?>" alt="<?php echo esc_attr( $polaroid2_caption ); ?>" width="280" height="280" loading="eager" decoding="async" />
							</div>
							<div class="polaroid-caption"><?php echo esc_html( $polaroid2_caption ); ?></div>
						</div>

					</div>
				</div>

			</div>
		</div>
	</section>


	<!-- 2. 8 CATEGORIES GRID -->
	<?php if ( get_theme_mod( 'ysf_show_cat_grid', true ) ) : ?>
		<section class="craft-cat-section">
			<div class="container">
				<div class="craft-section-header">
					<div>
						<h2 class="craft-section-title"><?php echo esc_html( get_theme_mod( 'ysf_cat_sec_title', 'Browse By Category' ) ); ?></h2>
						<p class="craft-section-subtitle"><?php echo wp_kses_post( get_theme_mod( 'ysf_cat_sec_subtitle', 'Find exactly what you want to <em>make next</em>.' ) ); ?></p>
					</div>
				</div>

				<?php
				$cat_defaults = array(
					1 => array( 'slug' => 'amigurumi',    'name' => 'Amigurumi',       'desc' => 'Cuddly plushies & creatures' ),
					2 => array( 'slug' => 'blankets',      'name' => 'Blankets',        'desc' => 'Afghans & cozy throws' ),
					3 => array( 'slug' => 'baby-items',    'name' => 'Baby Items',      'desc' => 'Booties, hats & keepsakes' ),
					4 => array( 'slug' => 'clothing',      'name' => 'Clothing',        'desc' => 'Cardigans, tops & sweaters' ),
					5 => array( 'slug' => 'bags-purses',   'name' => 'Bags & Purses',   'desc' => 'Totes, market bags & clutches' ),
					6 => array( 'slug' => 'holidays',      'name' => 'Holidays',        'desc' => 'Christmas & seasonal makes' ),
					7 => array( 'slug' => 'home-decor',    'name' => 'Home Decor',      'desc' => 'Pillows, baskets & coasters' ),
					8 => array( 'slug' => 'stitches-tips', 'name' => 'Stitches & Tips', 'desc' => 'Tutorials & stitch library' ),
				);
				?>
				<div class="craft-cat-grid">
					<?php for ( $ci = 1; $ci <= 8; $ci++ ) : 
						$c_name = get_theme_mod( "ysf_cat_{$ci}_name", $cat_defaults[ $ci ]['name'] );
						$c_desc = get_theme_mod( "ysf_cat_{$ci}_desc", $cat_defaults[ $ci ]['desc'] );
						$c_slug = get_theme_mod( "ysf_cat_{$ci}_slug", $cat_defaults[ $ci ]['slug'] );
						$c_term = get_category_by_slug( $c_slug );
						$c_link = $c_term ? get_category_link( $c_term->term_id ) : home_url( '/category/' . $c_slug . '/' );
					?>
						<a href="<?php echo esc_url( $c_link ); ?>" class="craft-cat-card">
							<div>
								<h3 class="craft-cat-card__title"><?php echo esc_html( $c_name ); ?></h3>
								<span class="craft-cat-card__sub"><?php echo esc_html( $c_desc ); ?></span>
							</div>
							<div class="craft-cat-card__arrow" aria-hidden="true">&rarr;</div>
						</a>
					<?php endfor; ?>
				</div>
			</div>
		</section>
	<?php endif; ?>


	<!-- 3. CURATED PATTERN SHOWCASE SECTIONS (Amigurumi, Baby Items, Clothing) -->
	<?php
	$showcase_sections = array(
		1 => array(
			'default_title'    => 'Amigurumi',
			'default_sub_em'   => 'Cuddly creatures, <em>made with love</em>.',
			'default_slug'     => 'amigurumi',
			'default_view_all' => 'View All Amigurumi &rarr;',
			'placeholder'      => 'dessert.webp',
			'fallback_items'   => array(
				array( 'title' => 'Sleepy Teddy Bear Amigurumi', 'level' => 'Beginner', 'meta' => 'Hook: 3.5mm • 2h make' ),
				array( 'title' => 'Mini Crochet Strawberry Keychain', 'level' => 'Easy', 'meta' => 'Hook: 2.5mm • 45m make' ),
				array( 'title' => 'Baby Dino Plushie Free Pattern', 'level' => 'Intermediate', 'meta' => 'Hook: 4.0mm • 3h make' ),
				array( 'title' => 'Cozy Bunny with Floppy Ears', 'level' => 'Beginner', 'meta' => 'Hook: 3.5mm • 2.5h make' ),
			)
		),
		2 => array(
			'default_title'    => 'Baby Items',
			'default_sub_em'   => 'Sweet little <em>handmade keepsakes</em>.',
			'default_slug'     => 'baby-items',
			'default_view_all' => 'View All Baby Items &rarr;',
			'placeholder'      => 'baking.webp',
			'fallback_items'   => array(
				array( 'title' => 'Classic Ribbed Baby Booties', 'level' => 'Beginner', 'meta' => 'Hook: 4.0mm • 1.5h make' ),
				array( 'title' => 'Heirloom Shell Stitch Baby Blanket', 'level' => 'Easy', 'meta' => 'Hook: 5.0mm • 8h make' ),
				array( 'title' => 'Sweet Bear Ear Baby Beanie', 'level' => 'Beginner', 'meta' => 'Hook: 4.5mm • 1h make' ),
				array( 'title' => 'Pastel Granny Square Baby Cardigan', 'level' => 'Intermediate', 'meta' => 'Hook: 4.0mm • 5h make' ),
			)
		),
		3 => array(
			'default_title'    => 'Clothing',
			'default_sub_em'   => 'Tops & garments <em>worth wearing</em>.',
			'default_slug'     => 'clothing',
			'default_view_all' => 'View All Clothing &rarr;',
			'placeholder'      => 'pastry.webp',
			'fallback_items'   => array(
				array( 'title' => 'Chunky Oversized Everyday Cardigan', 'level' => 'Easy', 'meta' => 'Hook: 6.5mm • 12h make' ),
				array( 'title' => 'Summer Breeze Crochet Crop Top', 'level' => 'Beginner', 'meta' => 'Hook: 4.0mm • 3h make' ),
				array( 'title' => 'Waffle Stitch Cozy Pullover', 'level' => 'Intermediate', 'meta' => 'Hook: 5.5mm • 14h make' ),
				array( 'title' => 'Boho Granny Square Festival Vest', 'level' => 'Easy', 'meta' => 'Hook: 4.5mm • 6h make' ),
			)
		),
	);

	for ( $si = 1; $si <= 3; $si++ ) :
		$sec_cfg = $showcase_sections[ $si ];
		if ( ! get_theme_mod( "ysf_show_showcase_{$si}", true ) ) {
			continue;
		}

		$sec_title    = get_theme_mod( "ysf_showcase_{$si}_title", $sec_cfg['default_title'] );
		$sec_sub      = get_theme_mod( "ysf_showcase_{$si}_sub", $sec_cfg['default_sub_em'] );
		$sec_view_txt = get_theme_mod( "ysf_showcase_{$si}_more_text", $sec_cfg['default_view_all'] );
		$sec_cat_id   = get_theme_mod( "ysf_showcase_{$si}_cat", '' );
		$sec_view_url = get_theme_mod( "ysf_showcase_{$si}_more_url", '' );

		// Query up to 4 posts from this category
		$cat_query_args = array(
			'posts_per_page'      => 4,
			'post_status'         => 'publish',
			'ignore_sticky_posts' => 1,
		);

		if ( ! empty( $sec_cat_id ) ) {
			$cat_query_args['cat'] = $sec_cat_id;
			if ( empty( $sec_view_url ) ) {
				$sec_view_url = get_category_link( $sec_cat_id );
			}
		} else {
			$cat_term = get_category_by_slug( $sec_cfg['default_slug'] );
			if ( $cat_term ) {
				$cat_query_args['cat'] = $cat_term->term_id;
				if ( empty( $sec_view_url ) ) {
					$sec_view_url = get_category_link( $cat_term->term_id );
				}
			} else {
				if ( empty( $sec_view_url ) ) {
					$sec_view_url = home_url( '/category/' . $sec_cfg['default_slug'] . '/' );
				}
			}
		}

		$sec_posts = new WP_Query( $cat_query_args );
	?>
		<section class="craft-pattern-section">
			<div class="container">
				<div class="craft-section-header">
					<div>
						<h2 class="craft-section-title"><?php echo esc_html( $sec_title ); ?></h2>
						<p class="craft-section-subtitle"><?php echo wp_kses_post( $sec_sub ); ?></p>
					</div>
					<?php if ( ! empty( $sec_view_txt ) ) : ?>
						<a href="<?php echo esc_url( $sec_view_url ); ?>" class="craft-view-all-link">
							<?php echo wp_kses_post( $sec_view_txt ); ?>
						</a>
					<?php endif; ?>
				</div>

				<div class="craft-pattern-grid">
					<?php
					$count = 1;
					if ( $sec_posts->have_posts() ) :
						while ( $sec_posts->have_posts() ) :
							$sec_posts->the_post();
							$level_tag = get_post_meta( get_the_ID(), '_ysf_skill_level', true ) ?: 'Free Pattern';
					?>
							<a href="<?php the_permalink(); ?>" class="craft-pattern-card">
								<div class="craft-pattern-card__img-wrap">
									<div class="craft-num-badge"><?php echo (int) $count; ?></div>
									<div class="craft-skill-badge"><?php echo esc_html( $level_tag ); ?></div>
									<?php
									if ( has_post_thumbnail() ) {
										the_post_thumbnail( 'medium', array(
											'loading'  => 'lazy',
											'decoding' => 'async',
										) );
									} else {
										echo '<img src="' . esc_url( get_template_directory_uri() . '/assets/images/' . $sec_cfg['placeholder'] ) . '" alt="' . esc_attr( get_the_title() ) . '" width="300" height="300" loading="lazy" decoding="async" />';
									}
									?>
								</div>
								<div class="craft-pattern-card__body">
									<span class="craft-pattern-card__category"><?php echo esc_html( $sec_title ); ?></span>
									<h3 class="craft-pattern-card__title"><?php the_title(); ?></h3>
									<div class="craft-pattern-card__meta">
										<span>📅 <?php echo esc_html( get_the_date( 'M j, Y' ) ); ?></span>
										<span>🧶 Free Pattern</span>
									</div>
								</div>
							</a>
					<?php
							$count++;
						endwhile;
						wp_reset_postdata();
					else :
						// Elegant fallbacks matching Image 1
						foreach ( $sec_cfg['fallback_items'] as $item ) :
					?>
							<a href="<?php echo esc_url( $sec_view_url ); ?>" class="craft-pattern-card">
								<div class="craft-pattern-card__img-wrap">
									<div class="craft-num-badge"><?php echo (int) $count; ?></div>
									<div class="craft-skill-badge"><?php echo esc_html( $item['level'] ); ?></div>
									<img src="<?php echo esc_url( get_template_directory_uri() . '/assets/images/' . $sec_cfg['placeholder'] ); ?>" alt="<?php echo esc_attr( $item['title'] ); ?>" width="300" height="300" loading="lazy" decoding="async" />
								</div>
								<div class="craft-pattern-card__body">
									<span class="craft-pattern-card__category"><?php echo esc_html( $sec_title ); ?></span>
									<h3 class="craft-pattern-card__title"><?php echo esc_html( $item['title'] ); ?></h3>
									<div class="craft-pattern-card__meta">
										<span><?php echo esc_html( $item['meta'] ); ?></span>
									</div>
								</div>
							</a>
					<?php
							$count++;
						endforeach;
					endif;
					?>
				</div>
			</div>
		</section>
	<?php endfor; ?>


	<!-- 4. MEET SALLY SECTION -->
	<?php if ( get_theme_mod( 'ysf_show_welcome_section', true ) ) : ?>
		<?php
		$sally_img = get_theme_mod( 'ysf_welcome_img' );
		if ( empty( $sally_img ) ) {
			$author_id = 1;
			$local_avatar_id = get_user_meta( $author_id, 'ysf_user_avatar', true );
			if ( $local_avatar_id ) {
				$sally_img = wp_get_attachment_image_url( $local_avatar_id, 'full' );
			}
		}
		if ( empty( $sally_img ) ) {
			$sally_img = get_template_directory_uri() . '/assets/images/portrait-avatar.webp?ver=3.0';
		}
		$welcome_badge     = get_theme_mod( 'ysf_welcome_badge', 'BEHIND THE PATTERNS' );
		$welcome_title     = get_theme_mod( 'ysf_welcome_title', "Hi, I'm Sally! Welcome to my cozy crochet corner." );
		$welcome_caption   = get_theme_mod( 'ysf_welcome_img_caption', 'Sally at work ♡' );
		$welcome_p1        = get_theme_mod( 'ysf_welcome_p1', "I started crocheting over ten years ago when my grandmother handed me a hook and a ball of dusty rose yarn. Since then, I've designed hundreds of beginner-friendly patterns made for everyday cozy living." );
		$welcome_p2        = get_theme_mod( 'ysf_welcome_p2', "My mission is simple: clear, stress-free patterns that you can actually finish, with no confusing jargon or complicated abbreviations. Grab your hook, make a cup of tea, and let's create something beautiful together!" );
		$welcome_signature = get_theme_mod( 'ysf_welcome_signature', 'xoxo, Sally' );
		$welcome_btn_text  = get_theme_mod( 'ysf_welcome_btn_text', 'READ MY STORY →' );
		$welcome_btn_url   = get_theme_mod( 'ysf_welcome_btn_url', '/about-us/' );
		?>
		<section class="container">
			<div class="craft-meet-sally">
				<div class="craft-meet-sally-inner">
					
					<!-- Sally Polaroid -->
					<div class="craft-meet-sally__photo-col">
						<div class="polaroid-card craft-meet-sally__polaroid">
							<div class="washi-tape washi-tape--sage"></div>
							<div class="polaroid-img-wrap">
								<img src="<?php echo esc_url( $sally_img ); ?>" alt="<?php echo esc_attr( $welcome_title ); ?>" width="250" height="250" loading="lazy" decoding="async" />
							</div>
							<div class="polaroid-caption"><?php echo esc_html( $welcome_caption ); ?></div>
						</div>
					</div>

					<!-- Sally Story Content -->
					<div class="craft-meet-sally__content-col">
						<?php if ( ! empty( $welcome_badge ) ) : ?>
							<span class="craft-meet-sally__badge">✦ <?php echo esc_html( $welcome_badge ); ?></span>
						<?php endif; ?>

						<h2 class="craft-meet-sally__title"><?php echo esc_html( $welcome_title ); ?></h2>
						
						<p class="craft-meet-sally__p"><?php echo esc_html( $welcome_p1 ); ?></p>
						
						<?php if ( ! empty( $welcome_p2 ) ) : ?>
							<p class="craft-meet-sally__p"><?php echo esc_html( $welcome_p2 ); ?></p>
						<?php endif; ?>

						<div class="craft-meet-sally__footer">
							<?php if ( ! empty( $welcome_signature ) ) : ?>
								<span class="craft-signature"><?php echo esc_html( $welcome_signature ); ?></span>
							<?php endif; ?>
							<a href="<?php echo esc_url( home_url( $welcome_btn_url ) ); ?>" class="craft-btn">
								<?php echo esc_html( $welcome_btn_text ); ?>
							</a>
						</div>
					</div>

				</div>
			</div>
		</section>
	<?php endif; ?>

</main>

<?php get_footer(); ?>
