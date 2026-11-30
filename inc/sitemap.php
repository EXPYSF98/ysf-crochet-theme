<?php
/**
 * YSF Native SEO XML Sitemap System
 * Provides standard, clean XML Sitemaps at /sitemap.xml for Posts, Pages, and Categories.
 * Matches standard sitemapindex specification without unnecessary user or recipe sitemaps.
 *
 * @package YSF_Blog
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// 1. Disable WordPress Core Default Sitemaps (/wp-sitemap.xml)
add_filter( 'wp_sitemaps_enabled', '__return_false' );

/**
 * Register Sitemap Rewrite Rules
 */
function ysf_sitemap_rewrite_rules() {
	add_rewrite_rule( '^sitemap\.xml$', 'index.php?ysf_sitemap=index', 'top' );
	add_rewrite_rule( '^sitemap-posts\.xml$', 'index.php?ysf_sitemap=posts', 'top' );
	add_rewrite_rule( '^sitemap-pages\.xml$', 'index.php?ysf_sitemap=pages', 'top' );
	add_rewrite_rule( '^sitemap-categories\.xml$', 'index.php?ysf_sitemap=categories', 'top' );
}
add_action( 'init', 'ysf_sitemap_rewrite_rules' );

/**
 * Register query var
 */
function ysf_sitemap_query_vars( $vars ) {
	$vars[] = 'ysf_sitemap';
	return $vars;
}
add_filter( 'query_vars', 'ysf_sitemap_query_vars' );

/**
 * Intercept Sitemap Requests early at init priority 1.
 * Ensures instant routing without requiring permalinks to be re-saved.
 */
function ysf_sitemap_early_router() {
	$request_uri = $_SERVER['REQUEST_URI'] ?? '';
	$path = trim( (string) parse_url( $request_uri, PHP_URL_PATH ), '/' );

	// Strip subdirectory if WordPress is installed in a subfolder
	$home_path = trim( (string) parse_url( home_url(), PHP_URL_PATH ), '/' );
	if ( ! empty( $home_path ) && 0 === strpos( $path, $home_path ) ) {
		$path = trim( substr( $path, strlen( $home_path ) ), '/' );
	}

	$lower = strtolower( $path );

	// 301 Redirects for old or core URLs
	if ( 'wp-sitemap.xml' === $lower || 'sitemap_index.xml' === $lower ) {
		wp_safe_redirect( home_url( '/sitemap.xml' ), 301 );
		exit;
	}

	// Route Sitemap Index: /sitemap.xml
	if ( 'sitemap.xml' === $lower ) {
		ysf_render_sitemap_index();
		exit;
	}

	// Route Posts Sitemap: /sitemap-posts.xml (or /sitemap-post.xml)
	if ( 'sitemap-posts.xml' === $lower || 'sitemap-post.xml' === $lower || 'sitemap/posts.xml' === $lower ) {
		ysf_render_sitemap_posts();
		exit;
	}

	// Route Pages Sitemap: /sitemap-pages.xml (or /sitemap-page.xml)
	if ( 'sitemap-pages.xml' === $lower || 'sitemap-page.xml' === $lower || 'sitemap/pages.xml' === $lower ) {
		ysf_render_sitemap_pages();
		exit;
	}

	// Route Categories Sitemap: /sitemap-categories.xml (or /sitemap-category.xml)
	if ( 'sitemap-categories.xml' === $lower || 'sitemap-category.xml' === $lower || 'sitemap/categories.xml' === $lower ) {
		ysf_render_sitemap_categories();
		exit;
	}
}
add_action( 'init', 'ysf_sitemap_early_router', 1 );

/**
 * Clean output buffer and send valid XML headers
 */
function ysf_sitemap_send_headers() {
	while ( ob_get_level() > 0 ) {
		ob_end_clean();
	}
	header( 'Content-Type: application/xml; charset=UTF-8' );
	header( 'X-Robots-Tag: noindex, follow', true );
	status_header( 200 );
}

/**
 * Format a GMT date string into ISO 8601 (W3C standard)
 */
function ysf_sitemap_format_date( $date_str ) {
	if ( empty( $date_str ) || '0000-00-00 00:00:00' === $date_str ) {
		return gmdate( 'c' );
	}
	$time = strtotime( $date_str . ' GMT' );
	if ( false === $time || $time <= 0 ) {
		return gmdate( 'c' );
	}
	return gmdate( 'c', $time );
}

/**
 * Render Master Sitemap Index (/sitemap.xml)
 */
function ysf_render_sitemap_index() {
	global $wpdb;
	ysf_sitemap_send_headers();

	// Calculate latest modified dates
	$post_modified = $wpdb->get_var( "SELECT post_modified_gmt FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_type = 'post' ORDER BY post_modified_gmt DESC LIMIT 1" );
	$page_modified = $wpdb->get_var( "SELECT post_modified_gmt FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_type = 'page' ORDER BY post_modified_gmt DESC LIMIT 1" );

	$posts_lastmod      = ysf_sitemap_format_date( $post_modified );
	$pages_lastmod      = ysf_sitemap_format_date( $page_modified );
	$categories_lastmod = $posts_lastmod; // Categories updated when posts are modified

	echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
	?>
<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
  <sitemap>
    <loc><?php echo esc_url( home_url( '/sitemap-posts.xml' ) ); ?></loc>
    <lastmod><?php echo esc_html( $posts_lastmod ); ?></lastmod>
  </sitemap>
  <sitemap>
    <loc><?php echo esc_url( home_url( '/sitemap-pages.xml' ) ); ?></loc>
    <lastmod><?php echo esc_html( $pages_lastmod ); ?></lastmod>
  </sitemap>
  <sitemap>
    <loc><?php echo esc_url( home_url( '/sitemap-categories.xml' ) ); ?></loc>
    <lastmod><?php echo esc_html( $categories_lastmod ); ?></lastmod>
  </sitemap>
</sitemapindex>
<?php
}

/**
 * Render Posts Sitemap (/sitemap-posts.xml)
 */
function ysf_render_sitemap_posts() {
	global $wpdb;
	ysf_sitemap_send_headers();

	$posts = $wpdb->get_results(
		"SELECT ID, post_title, post_modified_gmt FROM {$wpdb->posts} 
		 WHERE post_status = 'publish' AND post_type = 'post' 
		 ORDER BY post_modified_gmt DESC 
		 LIMIT 1500"
	);

	echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
	?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">
<?php
	foreach ( $posts as $p ) :
		$permalink = get_permalink( $p->ID );
		if ( empty( $permalink ) ) {
			continue;
		}
		$lastmod   = ysf_sitemap_format_date( $p->post_modified_gmt );
		$thumb_id  = get_post_thumbnail_id( $p->ID );
		$thumb_url = $thumb_id ? wp_get_attachment_image_url( $thumb_id, 'full' ) : '';
		?>
  <url>
    <loc><?php echo esc_url( $permalink ); ?></loc>
    <lastmod><?php echo esc_html( $lastmod ); ?></lastmod>
    <changefreq>weekly</changefreq>
    <priority>0.8</priority>
<?php if ( ! empty( $thumb_url ) ) : ?>
    <image:image>
      <image:loc><?php echo esc_url( $thumb_url ); ?></image:loc>
      <image:title><?php echo esc_html( $p->post_title ); ?></image:title>
    </image:image>
<?php endif; ?>
  </url>
<?php endforeach; ?>
</urlset>
<?php
}

/**
 * Render Pages Sitemap (/sitemap-pages.xml)
 */
function ysf_render_sitemap_pages() {
	global $wpdb;
	ysf_sitemap_send_headers();

	// Home Page Lastmod
	$latest_post_date = $wpdb->get_var( "SELECT post_modified_gmt FROM {$wpdb->posts} WHERE post_status = 'publish' ORDER BY post_modified_gmt DESC LIMIT 1" );
	$home_lastmod = ysf_sitemap_format_date( $latest_post_date );

	// Fetch published pages
	$pages = $wpdb->get_results(
		"SELECT ID, post_title, post_name, post_modified_gmt FROM {$wpdb->posts} 
		 WHERE post_status = 'publish' AND post_type = 'page' 
		 ORDER BY post_modified_gmt DESC"
	);

	echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
	?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
  <!-- Homepage -->
  <url>
    <loc><?php echo esc_url( home_url( '/' ) ); ?></loc>
    <lastmod><?php echo esc_html( $home_lastmod ); ?></lastmod>
    <changefreq>daily</changefreq>
    <priority>1.0</priority>
  </url>
<?php
	$seen_urls = array( rtrim( home_url( '/' ), '/' ) => true );

	foreach ( $pages as $p ) :
		$permalink = get_permalink( $p->ID );
		if ( empty( $permalink ) ) {
			continue;
		}
		$clean_url = rtrim( $permalink, '/' );
		if ( isset( $seen_urls[ $clean_url ] ) ) {
			continue;
		}
		$seen_urls[ $clean_url ] = true;
		$lastmod = ysf_sitemap_format_date( $p->post_modified_gmt );
		?>
  <url>
    <loc><?php echo esc_url( $permalink ); ?></loc>
    <lastmod><?php echo esc_html( $lastmod ); ?></lastmod>
    <changefreq>monthly</changefreq>
    <priority>0.7</priority>
  </url>
<?php endforeach; ?>

<?php
	// Include Virtual Routes if not already existing as physical pages
	$virtual_routes = array(
		'/about-us/'   => 0.7,
		'/contact-us/' => 0.6,
	);
	foreach ( $virtual_routes as $route => $pri ) :
		$v_url = home_url( $route );
		$clean_v = rtrim( $v_url, '/' );
		if ( ! isset( $seen_urls[ $clean_v ] ) ) :
			$seen_urls[ $clean_v ] = true;
			?>
  <url>
    <loc><?php echo esc_url( $v_url ); ?></loc>
    <lastmod><?php echo esc_html( $home_lastmod ); ?></lastmod>
    <changefreq>monthly</changefreq>
    <priority><?php echo esc_html( number_format( $pri, 1 ) ); ?></priority>
  </url>
<?php
		endif;
	endforeach;
?>
</urlset>
<?php
}

/**
 * Render Categories Sitemap (/sitemap-categories.xml)
 */
function ysf_render_sitemap_categories() {
	global $wpdb;
	ysf_sitemap_send_headers();

	$categories = get_categories( array(
		'hide_empty' => true,
		'taxonomy'   => 'category',
	) );

	// Latest post date for categories
	$latest_post_date = $wpdb->get_var( "SELECT post_modified_gmt FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_type = 'post' ORDER BY post_modified_gmt DESC LIMIT 1" );
	$cat_lastmod = ysf_sitemap_format_date( $latest_post_date );

	echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
	?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
<?php
	foreach ( $categories as $cat ) :
		$cat_link = get_category_link( $cat->term_id );
		if ( empty( $cat_link ) || is_wp_error( $cat_link ) ) {
			continue;
		}
		?>
  <url>
    <loc><?php echo esc_url( $cat_link ); ?></loc>
    <lastmod><?php echo esc_html( $cat_lastmod ); ?></lastmod>
    <changefreq>weekly</changefreq>
    <priority>0.8</priority>
  </url>
<?php endforeach; ?>
</urlset>
<?php
}

/**
 * Add Sitemap index URL to robots.txt automatically
 */
function ysf_sitemap_robots_txt( $output, $public ) {
	$sitemap_url = home_url( '/sitemap.xml' );
	if ( false === strpos( $output, 'Sitemap:' ) ) {
		$output .= "\nSitemap: " . esc_url( $sitemap_url ) . "\n";
	}
	return $output;
}
add_filter( 'robots_txt', 'ysf_sitemap_robots_txt', 10, 2 );
