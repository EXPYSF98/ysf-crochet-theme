<?php if ( ! defined( 'ABSPATH' ) ) { exit; } ?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<link rel="profile" href="https://gmpg.org/xfn/11">
	<link rel="dns-prefetch" href="//fonts.googleapis.com">
	<link rel="dns-prefetch" href="//fonts.gstatic.com">
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

	<?php if ( is_front_page() || is_home() ) : ?>
		<meta name="description" content="<?php echo esc_attr( function_exists( 'ysf_default_site_description' ) ? ysf_default_site_description() : get_bloginfo( 'description' ) ); ?>">
	<?php elseif ( is_single() ) : ?>
		<meta name="description" content="<?php echo esc_attr( get_the_excerpt() ); ?>">
	<?php endif; ?>

	<?php
	// Pinterest Domain Verification Meta Tag
	$ysf_p_verify = get_theme_mod( 'ysf_pinterest_verify' );
	if ( ! empty( $ysf_p_verify ) ) {
		if ( preg_match( '/content=[\'"]([^\'"]+)[\'"]/i', $ysf_p_verify, $m ) ) {
			$ysf_p_verify = $m[1];
		}
		$ysf_p_verify = trim( strip_tags( $ysf_p_verify ) );
		$ysf_p_verify = preg_replace( '/[^a-zA-Z0-9_-]/', '', $ysf_p_verify );
		if ( ! empty( $ysf_p_verify ) ) {
			echo '<meta name="p:domain_verify" content="' . esc_attr( $ysf_p_verify ) . '">' . "\n\t";
		}
	}
	?>
		<?php if ( is_singular() && has_post_thumbnail() ) :
		$ysf_lcp_img = get_the_post_thumbnail_url( get_the_ID(), 'large' );
		if ( $ysf_lcp_img ) : ?>
	<link rel="preload" as="image" href="<?php echo esc_url( $ysf_lcp_img ); ?>" fetchpriority="high">
	<?php endif; endif; ?>
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<!-- Top Announcement & Social Bar -->
<?php if ( get_theme_mod( 'ysf_show_top_bar', true ) ) : ?>
<div class="top-bar">
	<div class="container top-bar__inner">
		<div class="top-bar__notice">
			<?php
			$top_text = ysf_i18n_mod( 'ysf_top_bar_text', 'top_bar_text', 'Explore Free Crochet Patterns →' );
			$top_link = get_theme_mod( 'ysf_top_bar_link', '#' );
			?>
			<a href="<?php echo esc_url( $top_link ); ?>" class="top-bar__link">
				<?php echo esc_html( $top_text ); ?>
			</a>
		</div>
		<div class="top-bar__social">
			<?php $pin = get_theme_mod( 'ysf_social_pinterest', home_url( '/' ) ); ?>
			<a href="<?php echo esc_url( $pin ?: home_url( '/' ) ); ?>" aria-label="Pinterest" target="_blank" rel="noopener">
				<svg viewBox="0 0 24 24"><path d="M12 0c-6.627 0-12 5.372-12 12 0 5.084 3.163 9.426 7.627 11.174-.105-.949-.2-2.405.042-3.441.218-.937 1.407-5.965 1.407-5.965s-.359-.719-.359-1.782c0-1.668.967-2.914 2.171-2.914 1.023 0 1.518.769 1.518 1.69 0 1.029-.655 2.568-.994 3.995-.283 1.194.599 2.169 1.777 2.169 2.133 0 3.772-2.249 3.772-5.495 0-2.873-2.064-4.882-5.012-4.882-3.414 0-5.418 2.561-5.418 5.207 0 1.031.397 2.138.893 2.738.098.119.112.224.083.345l-.333 1.36c-.053.22-.174.267-.402.161-1.499-.698-2.436-2.889-2.436-4.649 0-3.785 2.75-7.262 7.929-7.262 4.163 0 7.398 2.967 7.398 6.931 0 4.136-2.607 7.464-6.227 7.464-1.216 0-2.359-.631-2.75-1.378l-.748 2.853c-.271 1.043-1.002 2.35-1.492 3.146 1.124.347 2.317.535 3.554.535 6.627 0 12-5.373 12-12 0-6.628-5.373-12-12-12z"/></svg>
			</a>
		</div>
	</div>
</div>
<?php endif; ?>

<!-- Main Header -->
<header class="site-header">
	<!-- Centered Logo Section -->
	<div class="header-main">
		<div class="container header-main__inner">
			<div class="nav__logo">
				<?php
				if ( has_custom_logo() ) {
					the_custom_logo();
				} else {
					$site_title = get_bloginfo( 'name' );
					?>
					<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="brand-logo-custom" rel="home">
						<span class="brand-logo__hat">
							<svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
								<circle cx="24" cy="24" r="18" fill="rgba(183,110,105,0.12)"/>
								<path d="M12 20c4-4 12-6 20-2"/>
								<path d="M10 28c5 4 14 6 22 2"/>
								<path d="M18 10c4 5 6 14 2 22"/>
								<path d="M28 12c-4 5-6 14-2 22"/>
								<path d="M6 38l12-12" stroke-width="3"/>
							</svg>
						</span>
						<span class="brand-logo__main"><?php echo esc_html( $site_title ?: 'CROCHETWITHCLARA' ); ?></span>
						<span class="brand-logo__sub-wrap">
							<span class="brand-logo__line"></span>
							<span class="brand-logo__sub"><?php echo esc_html( get_theme_mod( 'ysf_logo_subtitle', 'CROCHET & CRAFTS' ) ); ?></span>
							<span class="brand-logo__line"></span>
						</span>
					</a>
					<?php
				}
				?>
			</div>
		</div>
	</div>

	<!-- Centered Navigation Bar Below Logo -->
	<div class="nav-bar">
		<div class="container nav-bar__inner">
			<nav class="nav__menu-wrapper" id="nav-menu-wrapper" aria-label="<?php echo esc_attr( ysf_t( 'categories', 'Hauptnavigation' ) ); ?>">
				<?php
				wp_nav_menu( array(
					'theme_location' => 'primary',
					'menu_id'        => 'primary-menu',
					'menu_class'     => 'nav__list',
					'container'      => false,
					'fallback_cb'    => function() {
						echo '<ul class="nav__list">';
						echo '<li><a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html__( 'Home', 'ysf-blog' ) . '</a></li>';
						echo '<li><a href="' . esc_url( home_url( '/category/amigurumi/' ) ) . '">' . esc_html__( 'Amigurumi', 'ysf-blog' ) . '</a></li>';
						echo '<li><a href="' . esc_url( home_url( '/category/baby-items/' ) ) . '">' . esc_html__( 'Baby Items', 'ysf-blog' ) . '</a></li>';
						echo '<li><a href="' . esc_url( home_url( '/category/clothing/' ) ) . '">' . esc_html__( 'Clothing', 'ysf-blog' ) . '</a></li>';
						echo '<li><a href="' . esc_url( home_url( '/category/blankets/' ) ) . '">' . esc_html__( 'Blankets', 'ysf-blog' ) . '</a></li>';
						echo '<li><a href="' . esc_url( home_url( '/about-us/' ) ) . '">' . esc_html__( 'About', 'ysf-blog' ) . '</a></li>';
						echo '<li><a href="' . esc_url( home_url( '/contact-us/' ) ) . '">' . esc_html__( 'Contact', 'ysf-blog' ) . '</a></li>';
						echo '</ul>';
					},
				) );
				?>
			</nav>

			<!-- Right Actions: Search Modal Trigger & Mobile Hamburger -->
			<div class="nav-bar__actions">
				<button class="nav__search-btn" id="search-toggle" aria-label="<?php echo esc_attr( ysf_t( 'search', 'Search patterns' ) ); ?>">
					<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
						<circle cx="11" cy="11" r="8"></circle>
						<line x1="21" y1="21" x2="16.65" y2="16.65"></line>
					</svg>
				</button>
				<button class="nav__hamburger" aria-controls="nav-menu-wrapper" aria-expanded="false" id="menu-toggle" aria-label="<?php echo esc_attr( ysf_t( 'categories', 'Menü' ) ); ?>">
					<span></span>
					<span></span>
					<span></span>
				</button>
			</div>
		</div>
	</div>

	<?php $header_ad = get_theme_mod( 'ysf_ad_header', '' ); ?>
	<?php if ( ! empty( $header_ad ) ) : ?>
		<div class="ysf-ad-container header-ad">
			<span class="ysf-ad-label"><?php echo esc_html( ysf_t( 'ad_label', 'ADVERTISEMENT' ) ); ?></span>
			<?php echo $header_ad; ?>
		</div>
	<?php endif; ?>
</header>

<!-- Search Modal Overlay (Root Level) -->
<div class="search-modal-overlay" id="search-modal">
	<div class="search-modal-content">
		<button class="search-modal-close" id="search-close" aria-label="<?php echo esc_attr( ysf_t( 'close', 'Schließen' ) ); ?>">&times;</button>
		<div class="search-modal-box">
			<h3><?php echo esc_html( ysf_t( 'search', 'Search patterns' ) ); ?></h3>
			<?php get_search_form(); ?>
		</div>
	</div>
</div>

<script>
(function() {
	function ysfSetupNav() {
		var hamburger = document.getElementById('menu-toggle');
		var navMenu = document.getElementById('nav-menu-wrapper');
		var searchToggle = document.getElementById('search-toggle');
		var searchModal = document.getElementById('search-modal');
		var searchClose = document.getElementById('search-close');

		if (hamburger && navMenu && !hamburger.dataset.bound) {
			hamburger.dataset.bound = '1';
			var menuJustToggled = false;

			hamburger.addEventListener('click', function(e) {
				e.preventDefault();
				e.stopPropagation();
				menuJustToggled = true;
				setTimeout(function() { menuJustToggled = false; }, 350);

				var isActive = navMenu.classList.toggle('active');
				hamburger.classList.toggle('active', isActive);
				hamburger.setAttribute('aria-expanded', isActive ? 'true' : 'false');
				document.body.classList.toggle('mobile-menu-open', isActive);
			});

			document.addEventListener('click', function(e) {
				if (menuJustToggled) return;
				if (navMenu.classList.contains('active') && !navMenu.contains(e.target) && !hamburger.contains(e.target)) {
					navMenu.classList.remove('active');
					hamburger.classList.remove('active');
					hamburger.setAttribute('aria-expanded', 'false');
					document.body.classList.remove('mobile-menu-open');
				}
			});

			document.addEventListener('keydown', function(e) {
				if (e.key === 'Escape' && navMenu.classList.contains('active')) {
					navMenu.classList.remove('active');
					hamburger.classList.remove('active');
					hamburger.setAttribute('aria-expanded', 'false');
					document.body.classList.remove('mobile-menu-open');
				}
			});
		}

		if (searchToggle && searchModal && !searchToggle.dataset.bound) {
			searchToggle.dataset.bound = '1';
			var searchJustOpened = false;

			searchToggle.addEventListener('click', function(e) {
				e.preventDefault();
				e.stopPropagation();
				searchJustOpened = true;
				setTimeout(function() { searchJustOpened = false; }, 350);

				searchModal.classList.add('active');
				var searchInput = searchModal.querySelector('input[type="search"]');
				if (searchInput) {
					setTimeout(function() { searchInput.focus(); }, 120);
				}
			});

			if (searchClose) {
				searchClose.addEventListener('click', function(e) {
					e.preventDefault();
					e.stopPropagation();
					searchModal.classList.remove('active');
				});
			}

			searchModal.addEventListener('click', function(e) {
				if (searchJustOpened) return;
				if (e.target === searchModal) {
					searchModal.classList.remove('active');
				}
			});

			document.addEventListener('keydown', function(e) {
				if (e.key === 'Escape' && searchModal.classList.contains('active')) {
					searchModal.classList.remove('active');
				}
			});
		}
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', ysfSetupNav);
	} else {
		ysfSetupNav();
	}
})();
</script>
