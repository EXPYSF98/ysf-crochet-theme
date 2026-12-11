<?php
/**
 * YSF Crochet Theme Customizer Pro
 *
 * @package YSF_Crochet
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Helper to retrieve WordPress categories as array for select controls
 */
function ysf_customizer_get_categories() {
	$cats = array( '' => __( '— Auto (Category by Slug) —', 'ysf-blog' ) );
	$categories = get_categories( array( 'hide_empty' => false ) );
	if ( ! empty( $categories ) && ! is_wp_error( $categories ) ) {
		foreach ( $categories as $c ) {
			$cats[ $c->term_id ] = $c->name;
		}
	}
	return $cats;
}

function ysf_blog_customize_register_pro( $wp_customize ) {

	// =========================================================================
	// MAIN PANEL: YSF CROCHET THEME CUSTOMIZER PRO
	// =========================================================================
	$wp_customize->add_panel( 'ysf_blog_pro_panel', array(
		'title'       => __( 'YSF Crochet Theme Customizer', 'ysf-blog' ),
		'priority'    => 20,
		'description' => __( 'Customize all colors, fonts, hero section, polaroids, 8 categories, and pattern showcase grids.', 'ysf-blog' ),
	) );

	// =========================================================================
	// SECTION 1: HEADER & LOGO
	// =========================================================================
	$wp_customize->add_section( 'ysf_header_section', array(
		'title'    => __( '1. Header & Logo Options', 'ysf-blog' ),
		'panel'    => 'ysf_blog_pro_panel',
		'priority' => 10,
	) );

	// Logo Max Width
	$wp_customize->add_setting( 'ysf_logo_width', array(
		'default'           => 180,
		'sanitize_callback' => 'absint',
	) );
	$wp_customize->add_control( 'ysf_logo_width', array(
		'label'       => __( 'Logo Max Width (in pixels)', 'ysf-blog' ),
		'section'     => 'ysf_header_section',
		'type'        => 'number',
		'input_attrs' => array( 'min' => 60, 'max' => 450, 'step' => 5 ),
	) );

	// Logo Subtitle / Accent Text
	$wp_customize->add_setting( 'ysf_logo_subtitle', array(
		'default'           => 'CROCHET & CRAFTS',
		'sanitize_callback' => 'sanitize_text_field',
	) );
	$wp_customize->add_control( 'ysf_logo_subtitle', array(
		'label'       => __( 'Logo Subtitle / Accent (e.g. CROCHET & CRAFTS)', 'ysf-blog' ),
		'section'     => 'ysf_header_section',
		'type'        => 'text',
	) );

	// Sticky Header Toggle
	$wp_customize->add_setting( 'ysf_enable_sticky_header', array(
		'default'           => true,
		'sanitize_callback' => 'ysf_sanitize_checkbox',
	) );
	$wp_customize->add_control( 'ysf_enable_sticky_header', array(
		'label'   => __( 'Enable Sticky Navigation Bar', 'ysf-blog' ),
		'section' => 'ysf_header_section',
		'type'    => 'checkbox',
	) );

	// Show Top Bar Toggle
	$wp_customize->add_setting( 'ysf_show_top_bar', array(
		'default'           => false,
		'sanitize_callback' => 'ysf_sanitize_checkbox',
	) );
	$wp_customize->add_control( 'ysf_show_top_bar', array(
		'label'   => __( 'Show Top Announcement Bar', 'ysf-blog' ),
		'section' => 'ysf_header_section',
		'type'    => 'checkbox',
	) );

	// Top Bar Text
	$wp_customize->add_setting( 'ysf_top_bar_text', array(
		'default'           => 'Explore 100+ Free Crochet Patterns →',
		'sanitize_callback' => 'sanitize_text_field',
	) );
	$wp_customize->add_control( 'ysf_top_bar_text', array(
		'label'   => __( 'Top Announcement Text', 'ysf-blog' ),
		'section' => 'ysf_header_section',
		'type'    => 'text',
	) );

	// Top Bar Link URL
	$wp_customize->add_setting( 'ysf_top_bar_link', array(
		'default'           => '#',
		'sanitize_callback' => 'esc_url_raw',
	) );
	$wp_customize->add_control( 'ysf_top_bar_link', array(
		'label'   => __( 'Top Announcement Link URL', 'ysf-blog' ),
		'section' => 'ysf_header_section',
		'type'    => 'url',
	) );

	// Pinterest Domain Verification Tag
	$wp_customize->add_setting( 'ysf_pinterest_verify', array(
		'default'           => '',
		'sanitize_callback' => 'ysf_sanitize_pinterest_verify',
	) );
	$wp_customize->add_control( 'ysf_pinterest_verify', array(
		'label'       => __( 'Pinterest Claim Domain Meta Tag Code (p:domain_verify)', 'ysf-blog' ),
		'description' => __( 'Insert your Pinterest domain verification meta tag code here.', 'ysf-blog' ),
		'section'     => 'ysf_header_section',
		'type'        => 'text',
	) );


	// =========================================================================
	// SECTION 2: COLOR PALETTE & CRAFT ACCENTS
	// =========================================================================
	$wp_customize->add_section( 'ysf_colors_section', array(
		'title'       => __( '2. Color Palette & Craft Accents', 'ysf-blog' ),
		'panel'       => 'ysf_blog_pro_panel',
		'priority'    => 15,
		'description' => __( 'Select from 10 professionally curated color palettes for crochet & craft blogs, or choose Custom Colors.', 'ysf-blog' ),
	) );

	// 10 Curated Palettes Dropdown
	$palette_choices = array(
		'palette_1'  => __( '1. Terracotta Rose & Linen (Default Signature)', 'ysf-blog' ),
		'palette_2'  => __( '2. Sage Green & Oatmeal (Botanical & Organic)', 'ysf-blog' ),
		'palette_3'  => __( '3. Dusty Blush & Cashmere (Soft & Feminine)', 'ysf-blog' ),
		'palette_4'  => __( '4. Warm Cinnamon & Toasted Pecan (Cozy Autumn Knits)', 'ysf-blog' ),
		'palette_5'  => __( '5. Honey Amber & Espresso (Vintage Golden Wool)', 'ysf-blog' ),
		'palette_6'  => __( '6. Dusty Lavender & Lilac Cloud (Pastel & Whimsical)', 'ysf-blog' ),
		'palette_7'  => __( '7. Coastal Seafoam & Driftwood (Nordic & Fresh)', 'ysf-blog' ),
		'palette_8'  => __( '8. Rustic Clay & Olive Forest (Boho & Cottagecore)', 'ysf-blog' ),
		'palette_9'  => __( '9. Sweet Berry & Cotton Candy (Baby & Amigurumi)', 'ysf-blog' ),
		'palette_10' => __( '10. Deep Eucalyptus & Wool (Modern Scandinavian)', 'ysf-blog' ),
		'custom'     => __( 'Custom Colors (Use Custom Pickers Below)', 'ysf-blog' ),
	);

	$wp_customize->add_setting( 'ysf_global_color_palette', array(
		'default'           => 'palette_1',
		'sanitize_callback' => 'sanitize_text_field',
	) );
	$wp_customize->add_control( 'ysf_global_color_palette', array(
		'label'       => __( 'Select Ready-Made Color Palette (10 Styles)', 'ysf-blog' ),
		'description' => __( 'Choose one of the 10 harmonious color palettes designed for crochet sites.', 'ysf-blog' ),
		'section'     => 'ysf_colors_section',
		'type'        => 'select',
		'choices'     => $palette_choices,
		'priority'    => 1,
	) );

	$colors = array(
		'ysf_primary_color'    => array( 'Primary Accent Color (Terracotta Rose #B76E69)', '#B76E69' ),
		'ysf_primary_hover'    => array( 'Primary Hover Color (#A15A55)', '#A15A55' ),
		'ysf_sage_color'       => array( 'Sage Green Accent (#8FA286)', '#8FA286' ),
		'ysf_plum_color'       => array( 'Dark Charcoal / Espresso (#2E2727)', '#2E2727' ),
		'ysf_gold_color'       => array( 'Warm Amber / Yarn Accent (#D99B52)', '#D99B52' ),
		'ysf_bg_color'         => array( 'Cozy Linen Background Color (#FAF6F0)', '#FAF6F0' ),
		'ysf_card_bg_color'    => array( 'Card Surface Background Color (#FFFFFF)', '#FFFFFF' ),
		'ysf_text_main_color'  => array( 'Main Text Color (#2E2727)', '#2E2727' ),
		'ysf_text_muted_color' => array( 'Secondary / Muted Text Color (#786E6E)', '#786E6E' ),
		'ysf_footer_bg_color'  => array( 'Footer Background (Unified Single Color #B76E69)', '#B76E69' ),
		'ysf_footer_text_color'=> array( 'Footer Text & Links Color (Pure White #FFFFFF)', '#FFFFFF' ),
	);

	$p_prio = 5;
	foreach ( $colors as $id => $data ) {
		$wp_customize->add_setting( $id, array(
			'default'           => $data[1],
			'sanitize_callback' => 'sanitize_hex_color',
		) );
		$wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, $id, array(
			'label'    => $data[0],
			'section'  => 'ysf_colors_section',
			'priority' => $p_prio++,
		) ) );
	}

	// =========================================================================
	// SECTION 3: TYPOGRAPHY
	// =========================================================================
	$wp_customize->add_section( 'ysf_typography_section', array(
		'title'    => __( '3. Typography & Fonts', 'ysf-blog' ),
		'panel'    => 'ysf_blog_pro_panel',
		'priority' => 20,
	) );

	$wp_customize->add_setting( 'ysf_heading_font', array(
		'default'           => 'Playfair Display',
		'sanitize_callback' => 'sanitize_text_field',
	) );
	$wp_customize->add_control( 'ysf_heading_font', array(
		'label'   => __( 'Headings Font Family', 'ysf-blog' ),
		'section' => 'ysf_typography_section',
		'type'    => 'select',
		'choices' => array(
			'Playfair Display'   => 'Playfair Display (Handcrafted Editorial Serif)',
			'Plus Jakarta Sans'  => 'Plus Jakarta Sans',
			'Poppins'            => 'Poppins',
			'Outfit'             => 'Outfit',
			'Lora'               => 'Lora',
		),
	) );

	$wp_customize->add_setting( 'ysf_body_font', array(
		'default'           => 'Plus Jakarta Sans',
		'sanitize_callback' => 'sanitize_text_field',
	) );
	$wp_customize->add_control( 'ysf_body_font', array(
		'label'   => __( 'Body Text Font Family', 'ysf-blog' ),
		'section' => 'ysf_typography_section',
		'type'    => 'select',
		'choices' => array(
			'Plus Jakarta Sans' => 'Plus Jakarta Sans (Clean & Modern)',
			'Inter'             => 'Inter',
			'Poppins'           => 'Poppins',
			'Outfit'            => 'Outfit',
		),
	) );


	// =========================================================================
	// SECTION 4: HOMEPAGE CRAFT HERO & POLAROIDS
	// =========================================================================
	$wp_customize->add_section( 'ysf_craft_hero_section', array(
		'title'    => __( '4. Homepage: Hero & Polaroids', 'ysf-blog' ),
		'panel'    => 'ysf_blog_pro_panel',
		'priority' => 30,
	) );

	// Hero Badge
	$wp_customize->add_setting( 'ysf_hero_badge', array(
		'default'           => 'Welcome to my crochet corner',
		'sanitize_callback' => 'sanitize_text_field',
	) );
	$wp_customize->add_control( 'ysf_hero_badge', array(
		'label'   => __( 'Hero Top Tag / Badge', 'ysf-blog' ),
		'section' => 'ysf_craft_hero_section',
		'type'    => 'text',
	) );

	// Hero Title
	$wp_customize->add_setting( 'ysf_hero_title', array(
		'default'           => 'Free, easy crochet patterns for <em>every season</em>.',
		'sanitize_callback' => 'wp_kses_post',
	) );
	$wp_customize->add_control( 'ysf_hero_title', array(
		'label'       => __( 'Hero Main Heading (Supports <em> for italics)', 'ysf-blog' ),
		'section'     => 'ysf_craft_hero_section',
		'type'        => 'text',
	) );

	// Hero Description
	$wp_customize->add_setting( 'ysf_hero_desc', array(
		'default'           => "Simple, modern patterns designed for real life. Whether you're making your first granny square or your fiftieth sweater, you'll find something cozy to make today.",
		'sanitize_callback' => 'sanitize_textarea_field',
	) );
	$wp_customize->add_control( 'ysf_hero_desc', array(
		'label'   => __( 'Hero Description Paragraph', 'ysf-blog' ),
		'section' => 'ysf_craft_hero_section',
		'type'    => 'textarea',
	) );

	// Stat 1
	$wp_customize->add_setting( 'ysf_stat1_num', array( 'default' => '100+', 'sanitize_callback' => 'sanitize_text_field' ) );
	$wp_customize->add_control( 'ysf_stat1_num', array( 'label' => __( 'Stat 1: Number (e.g. 100+)', 'ysf-blog' ), 'section' => 'ysf_craft_hero_section', 'type' => 'text' ) );
	$wp_customize->add_setting( 'ysf_stat1_label', array( 'default' => 'Free Patterns', 'sanitize_callback' => 'sanitize_text_field' ) );
	$wp_customize->add_control( 'ysf_stat1_label', array( 'label' => __( 'Stat 1: Label', 'ysf-blog' ), 'section' => 'ysf_craft_hero_section', 'type' => 'text' ) );

	// Stat 2
	$wp_customize->add_setting( 'ysf_stat2_num', array( 'default' => '8', 'sanitize_callback' => 'sanitize_text_field' ) );
	$wp_customize->add_control( 'ysf_stat2_num', array( 'label' => __( 'Stat 2: Number (e.g. 8)', 'ysf-blog' ), 'section' => 'ysf_craft_hero_section', 'type' => 'text' ) );
	$wp_customize->add_setting( 'ysf_stat2_label', array( 'default' => 'Categories', 'sanitize_callback' => 'sanitize_text_field' ) );
	$wp_customize->add_control( 'ysf_stat2_label', array( 'label' => __( 'Stat 2: Label', 'ysf-blog' ), 'section' => 'ysf_craft_hero_section', 'type' => 'text' ) );

	// Stat 3
	$wp_customize->add_setting( 'ysf_stat3_num', array( 'default' => '4', 'sanitize_callback' => 'sanitize_text_field' ) );
	$wp_customize->add_control( 'ysf_stat3_num', array( 'label' => __( 'Stat 3: Number (e.g. 4)', 'ysf-blog' ), 'section' => 'ysf_craft_hero_section', 'type' => 'text' ) );
	$wp_customize->add_setting( 'ysf_stat3_label', array( 'default' => 'Skill Levels', 'sanitize_callback' => 'sanitize_text_field' ) );
	$wp_customize->add_control( 'ysf_stat3_label', array( 'label' => __( 'Stat 3: Label', 'ysf-blog' ), 'section' => 'ysf_craft_hero_section', 'type' => 'text' ) );

	// Search Placeholder
	$wp_customize->add_setting( 'ysf_search_placeholder', array(
		'default'           => 'Search 100+ free crochet patterns...',
		'sanitize_callback' => 'sanitize_text_field',
	) );
	$wp_customize->add_control( 'ysf_search_placeholder', array(
		'label'   => __( 'Hero Search Placeholder', 'ysf-blog' ),
		'section' => 'ysf_craft_hero_section',
		'type'    => 'text',
	) );

	// Polaroid 1 (Top Left)
	$wp_customize->add_setting( 'ysf_polaroid1_img', array( 'default' => '', 'sanitize_callback' => 'esc_url_raw' ) );
	$wp_customize->add_control( new WP_Customize_Image_Control( $wp_customize, 'ysf_polaroid1_img', array(
		'label'       => __( 'Hero Polaroid 1: Image', 'ysf-blog' ),
		'section'     => 'ysf_craft_hero_section',
	) ) );
	$wp_customize->add_setting( 'ysf_polaroid1_caption', array( 'default' => 'Daisy Granny Bag', 'sanitize_callback' => 'sanitize_text_field' ) );
	$wp_customize->add_control( 'ysf_polaroid1_caption', array( 'label' => __( 'Hero Polaroid 1: Caption Text', 'ysf-blog' ), 'section' => 'ysf_craft_hero_section', 'type' => 'text' ) );

	// Polaroid 2 (Bottom Right)
	$wp_customize->add_setting( 'ysf_polaroid2_img', array( 'default' => '', 'sanitize_callback' => 'esc_url_raw' ) );
	$wp_customize->add_control( new WP_Customize_Image_Control( $wp_customize, 'ysf_polaroid2_img', array(
		'label'       => __( 'Hero Polaroid 2: Image', 'ysf-blog' ),
		'section'     => 'ysf_craft_hero_section',
	) ) );
	$wp_customize->add_setting( 'ysf_polaroid2_caption', array( 'default' => 'Sleepy Bear Plushie', 'sanitize_callback' => 'sanitize_text_field' ) );
	$wp_customize->add_control( 'ysf_polaroid2_caption', array( 'label' => __( 'Hero Polaroid 2: Caption Text', 'ysf-blog' ), 'section' => 'ysf_craft_hero_section', 'type' => 'text' ) );


	// =========================================================================
	// SECTION 5: HOMEPAGE 8 CROCHET CATEGORIES
	// =========================================================================
	$wp_customize->add_section( 'ysf_craft_categories_section', array(
		'title'    => __( '5. Homepage: 8 Categories Grid', 'ysf-blog' ),
		'panel'    => 'ysf_blog_pro_panel',
		'priority' => 35,
	) );

	$wp_customize->add_setting( 'ysf_show_cat_grid', array( 'default' => true, 'sanitize_callback' => 'ysf_sanitize_checkbox' ) );
	$wp_customize->add_control( 'ysf_show_cat_grid', array( 'label' => __( 'Show Categories Grid', 'ysf-blog' ), 'section' => 'ysf_craft_categories_section', 'type' => 'checkbox' ) );

	$wp_customize->add_setting( 'ysf_cat_sec_title', array( 'default' => 'Browse By Category', 'sanitize_callback' => 'sanitize_text_field' ) );
	$wp_customize->add_control( 'ysf_cat_sec_title', array( 'label' => __( 'Section Title', 'ysf-blog' ), 'section' => 'ysf_craft_categories_section', 'type' => 'text' ) );

	$wp_customize->add_setting( 'ysf_cat_sec_subtitle', array( 'default' => 'Find exactly what you want to <em>make next</em>.', 'sanitize_callback' => 'wp_kses_post' ) );
	$wp_customize->add_control( 'ysf_cat_sec_subtitle', array( 'label' => __( 'Section Subtitle', 'ysf-blog' ), 'section' => 'ysf_craft_categories_section', 'type' => 'text' ) );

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

	for ( $ci = 1; $ci <= 8; $ci++ ) {
		// Title
		$wp_customize->add_setting( "ysf_cat_{$ci}_name", array( 'default' => $cat_defaults[ $ci ]['name'], 'sanitize_callback' => 'sanitize_text_field' ) );
		$wp_customize->add_control( "ysf_cat_{$ci}_name", array( 'label' => sprintf( __( 'Category %d: Name', 'ysf-blog' ), $ci ), 'section' => 'ysf_craft_categories_section', 'type' => 'text' ) );

		// Description
		$wp_customize->add_setting( "ysf_cat_{$ci}_desc", array( 'default' => $cat_defaults[ $ci ]['desc'], 'sanitize_callback' => 'sanitize_text_field' ) );
		$wp_customize->add_control( "ysf_cat_{$ci}_desc", array( 'label' => sprintf( __( 'Category %d: Subtitle', 'ysf-blog' ), $ci ), 'section' => 'ysf_craft_categories_section', 'type' => 'text' ) );

		// Slug
		$wp_customize->add_setting( "ysf_cat_{$ci}_slug", array( 'default' => $cat_defaults[ $ci ]['slug'], 'sanitize_callback' => 'sanitize_title' ) );
		$wp_customize->add_control( "ysf_cat_{$ci}_slug", array( 'label' => sprintf( __( 'Category %d: Category Slug', 'ysf-blog' ), $ci ), 'section' => 'ysf_craft_categories_section', 'type' => 'text' ) );
	}


	// =========================================================================
	// SECTION 6: HOMEPAGE CURATED PATTERN SHOWCASES
	// =========================================================================
	$wp_customize->add_section( 'ysf_craft_showcases_section', array(
		'title'    => __( '6. Homepage: Pattern Showcases (3 Grids)', 'ysf-blog' ),
		'panel'    => 'ysf_blog_pro_panel',
		'priority' => 40,
	) );

	$cat_choices = ysf_customizer_get_categories();

	// Showcase 1 (Amigurumi)
	$wp_customize->add_setting( 'ysf_show_showcase_1', array( 'default' => true, 'sanitize_callback' => 'ysf_sanitize_checkbox' ) );
	$wp_customize->add_control( 'ysf_show_showcase_1', array( 'label' => __( 'Show Showcase 1 (Amigurumi)', 'ysf-blog' ), 'section' => 'ysf_craft_showcases_section', 'type' => 'checkbox' ) );

	$wp_customize->add_setting( 'ysf_showcase_1_title', array( 'default' => 'Amigurumi', 'sanitize_callback' => 'sanitize_text_field' ) );
	$wp_customize->add_control( 'ysf_showcase_1_title', array( 'label' => __( 'Showcase 1: Title', 'ysf-blog' ), 'section' => 'ysf_craft_showcases_section', 'type' => 'text' ) );

	$wp_customize->add_setting( 'ysf_showcase_1_sub', array( 'default' => 'Cuddly creatures, <em>made with love</em>.', 'sanitize_callback' => 'wp_kses_post' ) );
	$wp_customize->add_control( 'ysf_showcase_1_sub', array( 'label' => __( 'Showcase 1: Subtitle', 'ysf-blog' ), 'section' => 'ysf_craft_showcases_section', 'type' => 'text' ) );

	$wp_customize->add_setting( 'ysf_showcase_1_cat', array( 'default' => '', 'sanitize_callback' => 'sanitize_text_field' ) );
	$wp_customize->add_control( 'ysf_showcase_1_cat', array( 'label' => __( 'Showcase 1: Select Category', 'ysf-blog' ), 'section' => 'ysf_craft_showcases_section', 'type' => 'select', 'choices' => $cat_choices ) );

	$wp_customize->add_setting( 'ysf_showcase_1_more_text', array( 'default' => 'View All Amigurumi →', 'sanitize_callback' => 'sanitize_text_field' ) );
	$wp_customize->add_control( 'ysf_showcase_1_more_text', array( 'label' => __( 'Showcase 1: "View All" Button Text', 'ysf-blog' ), 'section' => 'ysf_craft_showcases_section', 'type' => 'text' ) );


	// Showcase 2 (Baby Items)
	$wp_customize->add_setting( 'ysf_show_showcase_2', array( 'default' => true, 'sanitize_callback' => 'ysf_sanitize_checkbox' ) );
	$wp_customize->add_control( 'ysf_show_showcase_2', array( 'label' => __( 'Show Showcase 2 (Baby Items)', 'ysf-blog' ), 'section' => 'ysf_craft_showcases_section', 'type' => 'checkbox' ) );

	$wp_customize->add_setting( 'ysf_showcase_2_title', array( 'default' => 'Baby Items', 'sanitize_callback' => 'sanitize_text_field' ) );
	$wp_customize->add_control( 'ysf_showcase_2_title', array( 'label' => __( 'Showcase 2: Title', 'ysf-blog' ), 'section' => 'ysf_craft_showcases_section', 'type' => 'text' ) );

	$wp_customize->add_setting( 'ysf_showcase_2_sub', array( 'default' => 'Sweet little <em>handmade keepsakes</em>.', 'sanitize_callback' => 'wp_kses_post' ) );
	$wp_customize->add_control( 'ysf_showcase_2_sub', array( 'label' => __( 'Showcase 2: Subtitle', 'ysf-blog' ), 'section' => 'ysf_craft_showcases_section', 'type' => 'text' ) );

	$wp_customize->add_setting( 'ysf_showcase_2_cat', array( 'default' => '', 'sanitize_callback' => 'sanitize_text_field' ) );
	$wp_customize->add_control( 'ysf_showcase_2_cat', array( 'label' => __( 'Showcase 2: Select Category', 'ysf-blog' ), 'section' => 'ysf_craft_showcases_section', 'type' => 'select', 'choices' => $cat_choices ) );

	$wp_customize->add_setting( 'ysf_showcase_2_more_text', array( 'default' => 'View All Baby Items →', 'sanitize_callback' => 'sanitize_text_field' ) );
	$wp_customize->add_control( 'ysf_showcase_2_more_text', array( 'label' => __( 'Showcase 2: "View All" Button Text', 'ysf-blog' ), 'section' => 'ysf_craft_showcases_section', 'type' => 'text' ) );


	// Showcase 3 (Clothing)
	$wp_customize->add_setting( 'ysf_show_showcase_3', array( 'default' => true, 'sanitize_callback' => 'ysf_sanitize_checkbox' ) );
	$wp_customize->add_control( 'ysf_show_showcase_3', array( 'label' => __( 'Show Showcase 3 (Clothing)', 'ysf-blog' ), 'section' => 'ysf_craft_showcases_section', 'type' => 'checkbox' ) );

	$wp_customize->add_setting( 'ysf_showcase_3_title', array( 'default' => 'Clothing', 'sanitize_callback' => 'sanitize_text_field' ) );
	$wp_customize->add_control( 'ysf_showcase_3_title', array( 'label' => __( 'Showcase 3: Title', 'ysf-blog' ), 'section' => 'ysf_craft_showcases_section', 'type' => 'text' ) );

	$wp_customize->add_setting( 'ysf_showcase_3_sub', array( 'default' => 'Tops & garments <em>worth wearing</em>.', 'sanitize_callback' => 'wp_kses_post' ) );
	$wp_customize->add_control( 'ysf_showcase_3_sub', array( 'label' => __( 'Showcase 3: Subtitle', 'ysf-blog' ), 'section' => 'ysf_craft_showcases_section', 'type' => 'text' ) );

	$wp_customize->add_setting( 'ysf_showcase_3_cat', array( 'default' => '', 'sanitize_callback' => 'sanitize_text_field' ) );
	$wp_customize->add_control( 'ysf_showcase_3_cat', array( 'label' => __( 'Showcase 3: Select Category', 'ysf-blog' ), 'section' => 'ysf_craft_showcases_section', 'type' => 'select', 'choices' => $cat_choices ) );

	$wp_customize->add_setting( 'ysf_showcase_3_more_text', array( 'default' => 'View All Clothing →', 'sanitize_callback' => 'sanitize_text_field' ) );
	$wp_customize->add_control( 'ysf_showcase_3_more_text', array( 'label' => __( 'Showcase 3: "View All" Button Text', 'ysf-blog' ), 'section' => 'ysf_craft_showcases_section', 'type' => 'text' ) );


	// =========================================================================
	// SECTION 7: AUTHOR & ABOUT IDENTITY (HOMEPAGE, ARTICLES & SIDEBAR)
	// =========================================================================
	$wp_customize->add_section( 'ysf_welcome_section', array(
		'title'       => __( '7. Author & About (Homepage + Articles)', 'ysf-blog' ),
		'description' => __( 'One single place to edit your Name, Photo, Bio, and Signature — changes sync automatically across the Homepage, Article Bylaws, Article Sidebar, and About Page.', 'ysf-blog' ),
		'panel'       => 'ysf_blog_pro_panel',
		'priority'    => 45,
	) );

	$wp_customize->add_setting( 'ysf_show_welcome_section', array(
		'default'           => true,
		'sanitize_callback' => 'ysf_sanitize_checkbox',
	) );
	$wp_customize->add_control( 'ysf_show_welcome_section', array(
		'label'   => __( 'Show Author / About Section on Homepage', 'ysf-blog' ),
		'section' => 'ysf_welcome_section',
		'type'    => 'checkbox',
	) );

	$wp_customize->add_setting( 'ysf_author_name', array(
		'default'           => 'Clara',
		'sanitize_callback' => 'sanitize_text_field',
	) );
	$wp_customize->add_control( 'ysf_author_name', array(
		'label'       => __( 'Author Name (Homepage, Articles & Sidebar)', 'ysf-blog' ),
		'description' => __( 'Updates author name on articles, sidebar "Hi, I\'m..." title, and homepage.', 'ysf-blog' ),
		'section'     => 'ysf_welcome_section',
		'type'        => 'text',
	) );

	$wp_customize->add_setting( 'ysf_author_role', array(
		'default'           => 'Crochet Designer & Pattern Maker',
		'sanitize_callback' => 'sanitize_text_field',
	) );
	$wp_customize->add_control( 'ysf_author_role', array(
		'label'   => __( 'Author Role / Subtitle (Article Sidebar)', 'ysf-blog' ),
		'section' => 'ysf_welcome_section',
		'type'    => 'text',
	) );

	$wp_customize->add_setting( 'ysf_welcome_badge', array(
		'default'           => 'BEHIND THE PATTERNS',
		'sanitize_callback' => 'sanitize_text_field',
	) );
	$wp_customize->add_control( 'ysf_welcome_badge', array(
		'label'   => __( 'Section Sub-badge', 'ysf-blog' ),
		'section' => 'ysf_welcome_section',
		'type'    => 'text',
	) );

	$wp_customize->add_setting( 'ysf_welcome_title', array(
		'default'           => "Hi, I'm Clara! Welcome to my cozy crochet corner.",
		'sanitize_callback' => 'sanitize_text_field',
	) );
	$wp_customize->add_control( 'ysf_welcome_title', array(
		'label'   => __( 'Homepage / About Heading', 'ysf-blog' ),
		'section' => 'ysf_welcome_section',
		'type'    => 'text',
	) );

	$wp_customize->add_setting( 'ysf_welcome_img', array(
		'default'           => '',
		'sanitize_callback' => 'esc_url_raw',
	) );
	$wp_customize->add_control( new WP_Customize_Image_Control( $wp_customize, 'ysf_welcome_img', array(
		'label'       => __( 'Author Photo (Homepage, Articles Sidebar & About)', 'ysf-blog' ),
		'section'     => 'ysf_welcome_section',
	) ) );

	$wp_customize->add_setting( 'ysf_welcome_img_caption', array(
		'default'           => 'Clara at work ♡',
		'sanitize_callback' => 'sanitize_text_field',
	) );
	$wp_customize->add_control( 'ysf_welcome_img_caption', array(
		'label'   => __( 'Polaroid Caption (Homepage, Sidebar & About)', 'ysf-blog' ),
		'section' => 'ysf_welcome_section',
		'type'    => 'text',
	) );

	$wp_customize->add_setting( 'ysf_welcome_p1', array(
		'default'           => "I started crocheting over ten years ago when my grandmother handed me a hook and a ball of dusty lavender yarn. Since then, I've designed hundreds of beginner-friendly patterns made for everyday cozy living.",
		'sanitize_callback' => 'sanitize_textarea_field',
	) );
	$wp_customize->add_control( 'ysf_welcome_p1', array(
		'label'       => __( 'Paragraph 1 Text (Homepage + Default Article Sidebar Bio)', 'ysf-blog' ),
		'section'     => 'ysf_welcome_section',
		'type'        => 'textarea',
	) );

	$wp_customize->add_setting( 'ysf_welcome_p2', array(
		'default'           => "My mission is simple: clear, stress-free patterns that you can actually finish, with no confusing jargon or complicated abbreviations. Grab your hook, make a cup of tea, and let's create something beautiful together!",
		'sanitize_callback' => 'sanitize_textarea_field',
	) );
	$wp_customize->add_control( 'ysf_welcome_p2', array(
		'label'   => __( 'Paragraph 2 Text (Homepage & About Page)', 'ysf-blog' ),
		'section' => 'ysf_welcome_section',
		'type'    => 'textarea',
	) );

	$wp_customize->add_setting( 'ysf_author_bio', array(
		'default'           => '',
		'sanitize_callback' => 'sanitize_textarea_field',
	) );
	$wp_customize->add_control( 'ysf_author_bio', array(
		'label'       => __( 'Short Sidebar Bio Override (Optional)', 'ysf-blog' ),
		'description' => __( 'Leave empty to automatically display Paragraph 1 on the article sidebar.', 'ysf-blog' ),
		'section'     => 'ysf_welcome_section',
		'type'        => 'textarea',
	) );

	$wp_customize->add_setting( 'ysf_welcome_signature', array(
		'default'           => 'xoxo, Clara',
		'sanitize_callback' => 'sanitize_text_field',
	) );
	$wp_customize->add_control( 'ysf_welcome_signature', array(
		'label'   => __( 'Cursive Signature (Homepage, Articles Sidebar & About)', 'ysf-blog' ),
		'section' => 'ysf_welcome_section',
		'type'    => 'text',
	) );

	$wp_customize->add_setting( 'ysf_welcome_btn_text', array(
		'default'           => 'READ MY STORY →',
		'sanitize_callback' => 'sanitize_text_field',
	) );
	$wp_customize->add_control( 'ysf_welcome_btn_text', array(
		'label'   => __( 'Button Text', 'ysf-blog' ),
		'section' => 'ysf_welcome_section',
		'type'    => 'text',
	) );

	$wp_customize->add_setting( 'ysf_welcome_btn_url', array(
		'default'           => '/about-us/',
		'sanitize_callback' => 'sanitize_text_field',
	) );
	$wp_customize->add_control( 'ysf_welcome_btn_url', array(
		'label'   => __( 'Button Link URL', 'ysf-blog' ),
		'section' => 'ysf_welcome_section',
		'type'    => 'text',
	) );


	// =========================================================================
	// SECTION 8: SINGLE PATTERN & SIDEBAR OPTIONS
	// =========================================================================
	$wp_customize->add_section( 'ysf_single_recipe_section', array(
		'title'       => __( '8. Single Pattern & Sidebar Display', 'ysf-blog' ),
		'description' => __( 'Toggle visibility of article elements. Author Name, Photo & Bio are edited once in Section 7.', 'ysf-blog' ),
		'panel'       => 'ysf_blog_pro_panel',
		'priority'    => 50,
	) );

	$wp_customize->add_setting( 'ysf_show_single_featured_img', array( 'default' => true, 'sanitize_callback' => 'ysf_sanitize_checkbox' ) );
	$wp_customize->add_control( 'ysf_show_single_featured_img', array( 'label' => __( 'Show Featured Image on Single Patterns', 'ysf-blog' ), 'section' => 'ysf_single_recipe_section', 'type' => 'checkbox' ) );

	$wp_customize->add_setting( 'ysf_sidebar_show_author', array( 'default' => true, 'sanitize_callback' => 'ysf_sanitize_checkbox' ) );
	$wp_customize->add_control( 'ysf_sidebar_show_author', array( 'label' => __( 'Show Author Polaroid in Sidebar', 'ysf-blog' ), 'section' => 'ysf_single_recipe_section', 'type' => 'checkbox' ) );

	$wp_customize->add_setting( 'ysf_sidebar_author_tag', array( 'default' => 'MEET THE DESIGNER', 'sanitize_callback' => 'sanitize_text_field' ) );
	$wp_customize->add_control( 'ysf_sidebar_author_tag', array( 'label' => __( 'Sidebar Author Tag', 'ysf-blog' ), 'section' => 'ysf_single_recipe_section', 'type' => 'text' ) );

	$wp_customize->add_setting( 'ysf_sidebar_show_popular', array( 'default' => true, 'sanitize_callback' => 'ysf_sanitize_checkbox' ) );
	$wp_customize->add_control( 'ysf_sidebar_show_popular', array( 'label' => __( 'Show Popular Patterns in Sidebar', 'ysf-blog' ), 'section' => 'ysf_single_recipe_section', 'type' => 'checkbox' ) );

	$wp_customize->add_setting( 'ysf_show_related_posts', array( 'default' => true, 'sanitize_callback' => 'ysf_sanitize_checkbox' ) );
	$wp_customize->add_control( 'ysf_show_related_posts', array( 'label' => __( 'Show Related Patterns Below Content', 'ysf-blog' ), 'section' => 'ysf_single_recipe_section', 'type' => 'checkbox' ) );


	// =========================================================================
	// SECTION 9: SOCIAL MEDIA & PINTEREST
	// =========================================================================
	$wp_customize->add_section( 'ysf_social_section', array(
		'title'    => __( '9. Social Media & Pinterest', 'ysf-blog' ),
		'panel'    => 'ysf_blog_pro_panel',
		'priority' => 55,
	) );

	$socials = array(
		'ysf_social_pinterest' => array( 'Pinterest Profile URL', 'https://pinterest.com/' ),
		'ysf_social_instagram' => array( 'Instagram Profile URL', 'https://instagram.com/' ),
		'ysf_social_facebook'  => array( 'Facebook Profile URL', 'https://facebook.com/' ),
		'ysf_social_youtube'   => array( 'YouTube Channel URL', '' ),
	);
	foreach ( $socials as $sid => $sdata ) {
		$wp_customize->add_setting( $sid, array(
			'default'           => $sdata[1],
			'sanitize_callback' => 'esc_url_raw',
		) );
		$wp_customize->add_control( $sid, array(
			'label'   => $sdata[0],
			'section' => 'ysf_social_section',
			'type'    => 'url',
		) );
	}


	// =========================================================================
		// --- Pinterest Hover Pin Button Settings ---
	$wp_customize->add_setting( 'ysf_enable_hover_pin_btn', array(
		'default'           => true,
		'sanitize_callback' => 'ysf_sanitize_checkbox',
	) );
	$wp_customize->add_control( 'ysf_enable_hover_pin_btn', array(
		'label'       => __( 'Enable Pinterest Hover Pin Button on Images', 'ysf-blog' ),
		'description' => __( 'Show a floating Pinterest button when visitors hover over images in articles.', 'ysf-blog' ),
		'section'     => 'ysf_social_section',
		'type'        => 'checkbox',
	) );

	$wp_customize->add_setting( 'ysf_hover_pin_btn_text', array(
		'default'           => 'Save pin',
		'sanitize_callback' => 'sanitize_text_field',
	) );
	$wp_customize->add_control( 'ysf_hover_pin_btn_text', array(
		'label'       => __( 'Pinterest Hover Button Text (e.g. Save pin, Pin it)', 'ysf-blog' ),
		'description' => __( 'Customize the label shown on the hover button. Default is "Save pin".', 'ysf-blog' ),
		'section'     => 'ysf_social_section',
		'type'        => 'text',
	) );

	$wp_customize->add_setting( 'ysf_hover_pin_btn_pos', array(
		'default'           => 'top_left',
		'sanitize_callback' => 'sanitize_text_field',
	) );
	$wp_customize->add_control( 'ysf_hover_pin_btn_pos', array(
		'label'       => __( 'Button Position on Image', 'ysf-blog' ),
		'section'     => 'ysf_social_section',
		'type'        => 'select',
		'choices'     => array(
			'top_left'     => __( 'Top Left (Recommended)', 'ysf-blog' ),
			'top_right'    => __( 'Top Right', 'ysf-blog' ),
			'bottom_left'  => __( 'Bottom Left', 'ysf-blog' ),
			'bottom_right' => __( 'Bottom Right', 'ysf-blog' ),
			'center'       => __( 'Center', 'ysf-blog' ),
		),
	) );

	$wp_customize->add_setting( 'ysf_hover_pin_btn_bg', array(
		'default'           => '#E60023',
		'sanitize_callback' => 'sanitize_hex_color',
	) );
	$wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, 'ysf_hover_pin_btn_bg', array(
		'label'       => __( 'Button Background Color (Default: #E60023)', 'ysf-blog' ),
		'section'     => 'ysf_social_section',
	) ) );

	$wp_customize->add_setting( 'ysf_hover_pin_btn_color', array(
		'default'           => '#FFFFFF',
		'sanitize_callback' => 'sanitize_hex_color',
	) );
	$wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, 'ysf_hover_pin_btn_color', array(
		'label'       => __( 'Button Text Color (Default: #FFFFFF)', 'ysf-blog' ),
		'section'     => 'ysf_social_section',
	) ) );


	// SECTION 10: ADVERTISING SLOTS
	// =========================================================================
	$wp_customize->add_section( 'ysf_ads_section', array(
		'title'    => __( '10. Advertising Slots', 'ysf-blog' ),
		'panel'    => 'ysf_blog_pro_panel',
		'priority' => 60,
	) );

	$ad_slots = array(
		'ysf_ad_header'        => 'Ad Slot 1: Below Header (728x90 or Responsive)',
		'ysf_ad_below_content' => 'Ad Slot 2: Below Pattern Content',
		'ysf_ad_sidebar'       => 'Ad Slot 3: Sidebar Sticky Banner',
	);
	foreach ( $ad_slots as $aid => $alabel ) {
		$wp_customize->add_setting( $aid, array(
			'default'           => '',
			'sanitize_callback' => 'ysf_sanitize_ad_code',
		) );
		$wp_customize->add_control( $aid, array(
			'label'   => $alabel,
			'section' => 'ysf_ads_section',
			'type'    => 'textarea',
		) );
	}


	// =========================================================================
	// SECTION 11: GDPR COOKIE BANNER
	// =========================================================================
	$wp_customize->add_section( 'ysf_cookies_section', array(
		'title'    => __( '11. GDPR Cookie Banner', 'ysf-blog' ),
		'panel'    => 'ysf_blog_pro_panel',
		'priority' => 65,
	) );

	$wp_customize->add_setting( 'ysf_enable_cookie', array( 'default' => false, 'sanitize_callback' => 'ysf_sanitize_checkbox' ) );
	$wp_customize->add_control( 'ysf_enable_cookie', array( 'label' => __( 'Enable Cookie Notice Banner', 'ysf-blog' ), 'section' => 'ysf_cookies_section', 'type' => 'checkbox' ) );

	$wp_customize->add_setting( 'ysf_cookie_text', array( 'default' => 'This website uses cookies to enhance your crafting experience.', 'sanitize_callback' => 'sanitize_text_field' ) );
	$wp_customize->add_control( 'ysf_cookie_text', array( 'label' => __( 'Cookie Banner Message', 'ysf-blog' ), 'section' => 'ysf_cookies_section', 'type' => 'text' ) );

	$wp_customize->add_setting( 'ysf_cookie_btn', array( 'default' => 'Got it', 'sanitize_callback' => 'sanitize_text_field' ) );
	$wp_customize->add_control( 'ysf_cookie_btn', array( 'label' => __( 'Accept Button Text', 'ysf-blog' ), 'section' => 'ysf_cookies_section', 'type' => 'text' ) );

}
add_action( 'customize_register', 'ysf_blog_customize_register_pro' );

/**
 * Sanitization Helpers
 */
if ( ! function_exists( 'ysf_sanitize_checkbox' ) ) {
	function ysf_sanitize_checkbox( $checked ) {
		return ( ( isset( $checked ) && true === (bool) $checked ) ? true : false );
	}
}

if ( ! function_exists( 'ysf_sanitize_pinterest_verify' ) ) {
	function ysf_sanitize_pinterest_verify( $input ) {
		if ( preg_match( '#content=[\'"]([a-f0-9]+)[\'"]#i', (string) $input, $matches ) ) {
			return sanitize_text_field( $matches[1] );
		}
		return sanitize_text_field( $input );
	}
}

/**
 * Sync Author Name edited in Customizer Section 7 across Pages Identity & WP User Display Name.
 */
function ysf_sync_author_identity_on_customizer_save() {
	$author_name = trim( (string) get_theme_mod( 'ysf_author_name', '' ) );
	if ( '' !== $author_name ) {
		update_option( 'ysf_pages_owner_name', $author_name );
		$current_user_id = get_current_user_id();
		if ( $current_user_id > 0 ) {
			wp_update_user( array(
				'ID'           => $current_user_id,
				'display_name' => $author_name,
			) );
		}
	}
}
add_action( 'customize_save_after', 'ysf_sync_author_identity_on_customizer_save' );


