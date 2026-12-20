<?php
/**
 * YSF Zero-RAM Native Pin Renderer (PHP GD + Visual Design Studio)
 *
 * Generates crisp 1000x2100 Pinterest Pin PNGs directly inside WordPress using PHP GD
 * and bundled TrueType fonts — ZERO Node.js, ZERO PM2, ZERO Chromium, 0 MB idle RAM.
 * Supports unlimited customizable JSON Visual Designs created in Tab 4 or via AI.
 *
 * @package YSF_Blog
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class YSF_Pin_Native_Renderer {

	const WIDTH  = 1000;
	const HEIGHT = 2100;

	/**
	 * Map font keys to bundled TTF files in assets/fonts/pin-fonts/
	 */
	public static function get_available_fonts() {
		$base = get_template_directory() . '/assets/fonts/pin-fonts/';
		return array(
			'playfair' => array(
				'label' => 'Playfair Display (Editorial Serif)',
				'file'  => $base . 'PlayfairDisplay-Black.ttf',
				'css'   => "'Playfair Display', Georgia, serif",
			),
			'jakarta' => array(
				'label' => 'Plus Jakarta Sans (Modern Bold)',
				'file'  => $base . 'PlusJakartaSans-ExtraBold.ttf',
				'css'   => "'Plus Jakarta Sans', sans-serif",
			),
			'montserrat' => array(
				'label' => 'Montserrat Black (Viral Impact)',
				'file'  => $base . 'Montserrat-Black.ttf',
				'css'   => "'Montserrat', sans-serif",
			),
			'dm_serif' => array(
				'label' => 'DM Serif Display (Classic Magazine)',
				'file'  => $base . 'DMSerifDisplay.ttf',
				'css'   => "'DM Serif Display', Georgia, serif",
			),
			'caveat' => array(
				'label' => 'Caveat Bold (Handwritten Script)',
				'file'  => $base . 'Caveat-Bold.ttf',
				'css'   => "'Caveat', cursive",
			),
		);
	}

	/**
	 * Built-in starter Visual Designs (users can duplicate, edit every control, or create new ones)
	 */
	public static function get_default_visual_designs() {
		return array(
			array(
				'id'                 => 1,
				'name'               => 'Visual 1 — Warm Editorial Polaroid',
				'layout'             => 'editorial_polaroid',
				'bg_color_1'         => '#FDFBF7',
				'bg_color_2'         => '#F3EAE3',
				'card_bg'            => '#FFFFFF',
				'photo_radius'       => 28,
				'photo_tilt'         => 0,
				'overlay_top'        => 0,
				'overlay_bottom'     => 10,
				'title_font'         => 'playfair',
				'title_size'         => 72,
				'title_color'        => '#1E1B18',
				'title_uppercase'    => 1,
				'subtitle_text'      => 'Easy Step-by-Step Tutorial',
				'subtitle_font'      => 'caveat',
				'subtitle_color'     => 'ROTATION',
				'top_pill_show'      => 1,
				'top_pill_text'      => 'FREE PATTERN',
				'top_pill_bg'        => '#2E2623',
				'top_pill_color'     => '#FFFFFF',
				'top_tag_show'       => 1,
				'top_tag_text'       => 'BEGINNER FRIENDLY',
				'stamp_show'         => 1,
				'stamp_label'        => 'STITCH LEVEL',
				'stamp_value'        => 'Super Quick',
				'cta_show'           => 1,
				'cta_text'           => 'Get Free Pattern',
				'cta_bg'             => 'ROTATION',
				'cta_color'          => '#FFFFFF',
				'decor_style'        => 'tape',
				'footer_text_color'  => '#2E2623',
			),
			array(
				'id'                 => 2,
				'name'               => 'Visual 2 — Full-Bleed Luxury Glass Card',
				'layout'             => 'full_bleed_glass',
				'bg_color_1'         => '#0E0F12',
				'bg_color_2'         => '#18181B',
				'card_bg'            => '#FFFFFF',
				'photo_radius'       => 0,
				'photo_tilt'         => 0,
				'overlay_top'        => 55,
				'overlay_bottom'     => 82,
				'title_font'         => 'dm_serif',
				'title_size'         => 72,
				'title_color'        => '#111827',
				'title_uppercase'    => 1,
				'subtitle_text'      => 'Step-by-Step Instructions',
				'subtitle_font'      => 'jakarta',
				'subtitle_color'     => '#FFFFFF',
				'top_pill_show'      => 1,
				'top_pill_text'      => 'EASY FREE PATTERN',
				'top_pill_bg'        => '#FFFFFF',
				'top_pill_color'     => '#0E0F12',
				'top_tag_show'       => 1,
				'top_tag_text'       => 'NO EXPERIENCE NEEDED',
				'stamp_show'         => 1,
				'stamp_label'        => 'HANDMADE FAVORITE',
				'stamp_value'        => 'So Easy to Make!',
				'cta_show'           => 1,
				'cta_text'           => 'Click To View',
				'cta_bg'             => '#111827',
				'cta_color'          => '#FFFFFF',
				'decor_style'        => 'stars',
				'footer_text_color'  => '#4B5563',
			),
			array(
				'id'                 => 3,
				'name'               => 'Visual 3 — Bold Split Headline Banner',
				'layout'             => 'bold_split_banner',
				'bg_color_1'         => '#2B2118',
				'bg_color_2'         => '#FAF7F2',
				'card_bg'            => '#FFFFFF',
				'photo_radius'       => 0,
				'photo_tilt'         => 0,
				'overlay_top'        => 10,
				'overlay_bottom'     => 15,
				'title_font'         => 'montserrat',
				'title_size'         => 76,
				'title_color'        => '#FFFFFF',
				'title_uppercase'    => 1,
				'subtitle_text'      => '100% FREE CROCHET PATTERN',
				'subtitle_font'      => 'jakarta',
				'subtitle_color'     => '#FFFFFF',
				'top_pill_show'      => 1,
				'top_pill_text'      => '100% FREE PATTERN',
				'top_pill_bg'        => 'ROTATION',
				'top_pill_color'     => '#FFFFFF',
				'top_tag_show'       => 0,
				'top_tag_text'       => '',
				'stamp_show'         => 1,
				'stamp_label'        => 'FULL WRITTEN PATTERN',
				'stamp_value'        => 'Includes Stitch Guide',
				'cta_show'           => 1,
				'cta_text'           => 'Save Pattern',
				'cta_bg'             => 'ROTATION',
				'cta_color'          => '#FFFFFF',
				'decor_style'        => 'none',
				'footer_text_color'  => '#2B2118',
			),
			array(
				'id'                 => 4,
				'name'               => 'Visual 4 — Scrapbook Tilted Polaroid',
				'layout'             => 'scrapbook_tilt',
				'bg_color_1'         => '#FFF5F2',
				'bg_color_2'         => '#FDE8E1',
				'card_bg'            => '#FFFFFF',
				'photo_radius'       => 18,
				'photo_tilt'         => -2,
				'overlay_top'        => 0,
				'overlay_bottom'     => 5,
				'title_font'         => 'playfair',
				'title_size'         => 70,
				'title_color'        => '#2D1E1A',
				'title_uppercase'    => 1,
				'subtitle_text'      => 'Cozy Handmade Idea',
				'subtitle_font'      => 'caveat',
				'subtitle_color'     => 'ROTATION',
				'top_pill_show'      => 1,
				'top_pill_text'      => 'DIY CROCHET',
				'top_pill_bg'        => 'ROTATION',
				'top_pill_color'     => '#FFFFFF',
				'top_tag_show'       => 1,
				'top_tag_text'       => 'WEEKEND PROJECT',
				'stamp_show'         => 1,
				'stamp_label'        => 'READERS CHOICE',
				'stamp_value'        => 'Free Pattern Inside',
				'cta_show'           => 1,
				'cta_text'           => 'See Tutorial',
				'cta_bg'             => '#2D1E1A',
				'cta_color'          => '#FFFFFF',
				'decor_style'        => 'tape',
				'footer_text_color'  => '#2D1E1A',
			),
		);
	}

	/**
	 * Resolve saved visual designs list (with sensible defaults)
	 */
	public static function get_visual_designs() {
		$saved = get_option( 'ysf_crochet_visual_designs' );
		if ( ! is_array( $saved ) || empty( $saved ) ) {
			$saved = self::get_default_visual_designs();
			update_option( 'ysf_crochet_visual_designs', $saved );
		}
		return $saved;
	}

	/**
	 * All available layout options (used by Studio dropdown & AI prompt)
	 */
	public static function get_layout_options() {
		return array(
			'editorial_polaroid'    => 'Editorial Polaroid Frame',
			'full_bleed_glass'      => 'Full-Bleed Luxury Glass Card',
			'bold_split_banner'     => 'Bold Split Top Banner',
			'scrapbook_tilt'        => 'Scrapbook Tilted Polaroid',
			'minimal_magazine'      => 'Minimal Editorial Magazine',
			'center_white_band'     => 'Split 2-Photo + Center Band',
			'double_border_box'     => 'Double-Border Label Box',
			'dark_center_band'      => 'Full/Split + Bold Color Band',
			'editorial_header_cta'  => 'Clean Header + Bottom CTA Pill',
			'top_soft_overlay'      => 'Borderless Photo + Soft Overlay',
			'torn_label_badge'      => 'Torn Paper Paint Card',
			'sticker_corner_circle' => 'Hero Photo + Circle Stamp Badge',
		);
	}

	/**
	 * Ready-to-click Viral Pinterest Preset Designs (modeled on top-performing Crochet pins)
	 */
	public static function get_viral_presets() {
		return array(
			array(
				'name'              => 'Split Center White Band',
				'layout'            => 'center_white_band',
				'bg_color_1'        => '#FFFFFF',
				'bg_color_2'        => '#F6F3EE',
				'card_bg'           => '#FFFFFF',
				'band_color'        => '#FFFFFF',
				'band_opacity'      => 100,
				'border_color'      => '#2E2623',
				'photo_radius'      => 0,
				'photo_tilt'        => 0,
				'split_zoom'        => 145,
				'overlay_top'       => 0,
				'overlay_bottom'    => 0,
				'title_font'        => 'dm_serif',
				'title_size'        => 76,
				'title_color'       => '#1E1B18',
				'title_uppercase'   => 1,
				'title_position'    => 'center',
				'title_shadow'      => 0,
				'subtitle_text'     => 'Easy Crochet Pattern',
				'subtitle_font'     => 'caveat',
				'subtitle_color'    => 'ROTATION',
				'top_pill_show'     => 0,
				'top_pill_text'     => 'FREE PATTERN',
				'top_pill_bg'       => '#1E1B18',
				'top_pill_color'    => '#FFFFFF',
				'top_tag_show'      => 0,
				'top_tag_text'      => '',
				'stamp_show'        => 0,
				'stamp_label'       => '',
				'stamp_value'       => '',
				'cta_show'          => 0,
				'cta_text'          => 'Get Free Pattern',
				'cta_bg'            => '#1E1B18',
				'cta_color'         => '#FFFFFF',
				'domain_pill_show'  => 0,
				'decor_style'       => 'none',
				'footer_text_color' => '#4A433E',
			),
			array(
				'name'              => 'Double-Border Tote Box',
				'layout'            => 'double_border_box',
				'bg_color_1'        => '#F6F3EE',
				'bg_color_2'        => '#EAE3DA',
				'card_bg'           => '#FDFBF7',
				'band_color'        => '#FDFBF7',
				'band_opacity'      => 95,
				'border_color'      => '#2B2623',
				'photo_radius'      => 28,
				'photo_tilt'        => 0,
				'split_zoom'        => 100,
				'overlay_top'       => 0,
				'overlay_bottom'    => 18,
				'title_font'        => 'playfair',
				'title_size'        => 68,
				'title_color'       => '#1E1B18',
				'title_uppercase'   => 0,
				'title_position'    => 'bottom',
				'title_shadow'      => 0,
				'subtitle_text'     => 'Easy Handmade Pattern',
				'subtitle_font'     => 'caveat',
				'subtitle_color'    => '#4E4742',
				'top_pill_show'     => 0,
				'top_pill_text'     => 'FREE PATTERN',
				'top_pill_bg'       => 'ROTATION',
				'top_pill_color'    => '#FFFFFF',
				'top_tag_show'      => 0,
				'top_tag_text'      => '',
				'stamp_show'        => 0,
				'stamp_label'       => '',
				'stamp_value'       => '',
				'cta_show'          => 0,
				'cta_text'          => 'Get Free Pattern',
				'cta_bg'            => '#2B2623',
				'cta_color'         => '#FFFFFF',
				'domain_pill_show'  => 1,
				'decor_style'       => 'none',
				'footer_text_color' => '#2B2623',
			),
			array(
				'name'              => 'Bold Dark Split Band',
				'layout'            => 'dark_center_band',
				'bg_color_1'        => '#1D211E',
				'bg_color_2'        => '#141715',
				'card_bg'           => '#1D211E',
				'band_color'        => '#242925',
				'band_opacity'      => 96,
				'border_color'      => '#E5D3B3',
				'photo_radius'      => 0,
				'photo_tilt'        => 0,
				'split_zoom'        => 140,
				'overlay_top'       => 0,
				'overlay_bottom'    => 12,
				'title_font'        => 'playfair',
				'title_size'        => 66,
				'title_color'       => '#FFFFFF',
				'title_uppercase'   => 0,
				'title_position'    => 'center',
				'title_shadow'      => 0,
				'subtitle_text'     => 'Beginner Friendly Guide',
				'subtitle_font'     => 'caveat',
				'subtitle_color'    => '#E8D6B9',
				'top_pill_show'     => 1,
				'top_pill_text'     => 'FREE PATTERN',
				'top_pill_bg'       => 'ROTATION',
				'top_pill_color'    => '#FFFFFF',
				'top_tag_show'      => 0,
				'top_tag_text'      => '',
				'stamp_show'        => 0,
				'stamp_label'       => '',
				'stamp_value'       => '',
				'cta_show'          => 0,
				'cta_text'          => 'Get Pattern',
				'cta_bg'            => '#FFFFFF',
				'cta_color'         => '#1E1B18',
				'domain_pill_show'  => 1,
				'decor_style'       => 'none',
				'footer_text_color' => '#FFFFFF',
			),
			array(
				'name'              => 'Warm Gold Impact Band',
				'layout'            => 'dark_center_band',
				'bg_color_1'        => '#1A1612',
				'bg_color_2'        => '#120F0C',
				'card_bg'           => '#F5D26B',
				'band_color'        => '#F5D26B',
				'band_opacity'      => 97,
				'border_color'      => '#1A1612',
				'photo_radius'      => 0,
				'photo_tilt'        => 0,
				'split_zoom'        => 145,
				'overlay_top'       => 0,
				'overlay_bottom'    => 10,
				'title_font'        => 'montserrat',
				'title_size'        => 64,
				'title_color'       => '#16130F',
				'title_uppercase'   => 1,
				'title_position'    => 'center',
				'title_shadow'      => 0,
				'subtitle_text'     => '',
				'subtitle_font'     => 'jakarta',
				'subtitle_color'    => '#16130F',
				'top_pill_show'     => 1,
				'top_pill_text'     => 'SO EASY',
				'top_pill_bg'       => '#16130F',
				'top_pill_color'    => '#F5D26B',
				'top_tag_show'      => 0,
				'top_tag_text'      => '',
				'stamp_show'        => 0,
				'stamp_label'       => '',
				'stamp_value'       => '',
				'cta_show'          => 0,
				'cta_text'          => '',
				'cta_bg'            => '#16130F',
				'cta_color'         => '#F5D26B',
				'domain_pill_show'  => 1,
				'decor_style'       => 'none',
				'footer_text_color' => '#F5D26B',
			),
			array(
				'name'              => 'Clean Header + Bottom CTA',
				'layout'            => 'editorial_header_cta',
				'bg_color_1'        => '#FBF9F5',
				'bg_color_2'        => '#F4EFE8',
				'card_bg'           => '#FFFFFF',
				'band_color'        => '#303431',
				'band_opacity'      => 100,
				'border_color'      => '#DDD5C9',
				'photo_radius'      => 20,
				'photo_tilt'        => 0,
				'split_zoom'        => 100,
				'overlay_top'       => 0,
				'overlay_bottom'    => 0,
				'title_font'        => 'dm_serif',
				'title_size'        => 72,
				'title_color'       => '#2C302D',
				'title_uppercase'   => 1,
				'title_position'    => 'top',
				'title_shadow'      => 0,
				'subtitle_text'     => 'Free Pattern',
				'subtitle_font'     => 'caveat',
				'subtitle_color'    => 'ROTATION',
				'top_pill_show'     => 1,
				'top_pill_text'     => 'CROCHET',
				'top_pill_bg'       => '#EAE4DC',
				'top_pill_color'    => '#2C302D',
				'top_tag_show'      => 0,
				'top_tag_text'      => '',
				'stamp_show'        => 0,
				'stamp_label'       => '',
				'stamp_value'       => '',
				'cta_show'          => 1,
				'cta_text'          => 'GET THE FREE PATTERN',
				'cta_bg'            => '#303431',
				'cta_color'         => '#FFFFFF',
				'domain_pill_show'  => 0,
				'decor_style'       => 'none',
				'footer_text_color' => '#6E665F',
			),
			array(
				'name'              => 'Borderless Soft Overlay',
				'layout'            => 'top_soft_overlay',
				'bg_color_1'        => '#1A1612',
				'bg_color_2'        => '#120F0C',
				'card_bg'           => '#FFFFFF',
				'band_color'        => '#000000',
				'band_opacity'      => 60,
				'border_color'      => '#FFFFFF',
				'photo_radius'      => 0,
				'photo_tilt'        => 0,
				'split_zoom'        => 100,
				'overlay_top'       => 62,
				'overlay_bottom'    => 28,
				'title_font'        => 'playfair',
				'title_size'        => 76,
				'title_color'       => '#FFFFFF',
				'title_uppercase'   => 0,
				'title_position'    => 'top',
				'title_shadow'      => 1,
				'subtitle_text'     => 'Cozy Handmade Stitches',
				'subtitle_font'     => 'caveat',
				'subtitle_color'    => '#FFF4E6',
				'top_pill_show'     => 0,
				'top_pill_text'     => 'FREE PATTERN',
				'top_pill_bg'       => 'ROTATION',
				'top_pill_color'    => '#FFFFFF',
				'top_tag_show'      => 0,
				'top_tag_text'      => '',
				'stamp_show'        => 0,
				'stamp_label'       => '',
				'stamp_value'       => '',
				'cta_show'          => 0,
				'cta_text'          => '',
				'cta_bg'            => 'ROTATION',
				'cta_color'         => '#FFFFFF',
				'domain_pill_show'  => 1,
				'decor_style'       => 'none',
				'footer_text_color' => '#FFFFFF',
			),
			array(
				'name'              => 'Torn Paper Brush Card',
				'layout'            => 'torn_label_badge',
				'bg_color_1'        => '#1A1612',
				'bg_color_2'        => '#1A1612',
				'card_bg'           => '#FDFDFB',
				'band_color'        => '#FDFDFB',
				'band_opacity'      => 98,
				'border_color'      => '#C9C0B5',
				'photo_radius'      => 0,
				'photo_tilt'        => 0,
				'split_zoom'        => 100,
				'overlay_top'       => 18,
				'overlay_bottom'    => 25,
				'title_font'        => 'dm_serif',
				'title_size'        => 74,
				'title_color'       => '#1E1B18',
				'title_uppercase'   => 1,
				'title_position'    => 'top',
				'title_shadow'      => 0,
				'subtitle_text'     => 'Easy & Cozy',
				'subtitle_font'     => 'caveat',
				'subtitle_color'    => 'ROTATION',
				'top_pill_show'     => 0,
				'top_pill_text'     => '',
				'top_pill_bg'       => 'ROTATION',
				'top_pill_color'    => '#FFFFFF',
				'top_tag_show'      => 0,
				'top_tag_text'      => '',
				'stamp_show'        => 0,
				'stamp_label'       => '',
				'stamp_value'       => '',
				'cta_show'          => 0,
				'cta_text'          => '',
				'cta_bg'            => '#1E1B18',
				'cta_color'         => '#FFFFFF',
				'domain_pill_show'  => 1,
				'decor_style'       => 'none',
				'footer_text_color' => '#1E1B18',
			),
			array(
				'name'              => 'Hero + Circle Stamp Badge',
				'layout'            => 'sticker_corner_circle',
				'bg_color_1'        => '#E9E6E1',
				'bg_color_2'        => '#DDD7CE',
				'card_bg'           => '#FFFFFF',
				'band_color'        => '#EAE6DF',
				'band_opacity'      => 96,
				'border_color'      => '#2B2623',
				'photo_radius'      => 0,
				'photo_tilt'        => 0,
				'split_zoom'        => 100,
				'overlay_top'       => 0,
				'overlay_bottom'    => 10,
				'title_font'        => 'montserrat',
				'title_size'        => 66,
				'title_color'       => '#1E1B18',
				'title_uppercase'   => 1,
				'title_position'    => 'top',
				'title_shadow'      => 0,
				'subtitle_text'     => 'Free Patterns Collection',
				'subtitle_font'     => 'jakarta',
				'subtitle_color'    => '#4E4742',
				'top_pill_show'     => 0,
				'top_pill_text'     => '',
				'top_pill_bg'       => 'ROTATION',
				'top_pill_color'    => '#FFFFFF',
				'top_tag_show'      => 0,
				'top_tag_text'      => '',
				'stamp_show'        => 1,
				'stamp_label'       => 'FREE',
				'stamp_value'       => 'PATTERN',
				'sticker_text'      => 'LINK ON PIN',
				'cta_show'          => 0,
				'cta_text'          => '',
				'cta_bg'            => 'ROTATION',
				'cta_color'         => '#FFFFFF',
				'domain_pill_show'  => 0,
				'decor_style'       => 'none',
				'footer_text_color' => '#2B2623',
			),
		);
	}

	/**
	 * Sanitize one visual design array against defaults
	 */
	public static function sanitize_design( $raw, $fallback_id = 1 ) {
		$defaults = self::get_default_visual_designs()[0];
		$allowed_layouts = array(
			'editorial_polaroid',
			'full_bleed_glass',
			'bold_split_banner',
			'scrapbook_tilt',
			'minimal_magazine',
			'center_white_band',
			'double_border_box',
			'dark_center_band',
			'editorial_header_cta',
			'top_soft_overlay',
			'torn_label_badge',
			'sticker_corner_circle',
		);
		$allowed_fonts   = array_keys( self::get_available_fonts() );
		$allowed_decor   = array( 'none', 'tape', 'stars', 'dashed' );

		$d = array();
		$d['id']             = isset( $raw['id'] ) ? absint( $raw['id'] ) : $fallback_id;
		$d['name']           = sanitize_text_field( $raw['name'] ?? ( 'Visual Design ' . $fallback_id ) );
		$d['layout']         = in_array( $raw['layout'] ?? '', $allowed_layouts, true ) ? $raw['layout'] : 'editorial_polaroid';
		$d['bg_color_1']     = self::clean_hex( $raw['bg_color_1'] ?? $defaults['bg_color_1'], $defaults['bg_color_1'] );
		$d['bg_color_2']     = self::clean_hex( $raw['bg_color_2'] ?? $defaults['bg_color_2'], $defaults['bg_color_2'] );
		$d['card_bg']        = self::clean_hex( $raw['card_bg'] ?? $defaults['card_bg'], '#FFFFFF' );
		$d['photo_radius']   = max( 0, min( 80, intval( $raw['photo_radius'] ?? 28 ) ) );
		$d['photo_tilt']     = max( -6, min( 6, intval( $raw['photo_tilt'] ?? 0 ) ) );
		$d['overlay_top']    = max( 0, min( 95, intval( $raw['overlay_top'] ?? 0 ) ) );
		$d['overlay_bottom'] = max( 0, min( 95, intval( $raw['overlay_bottom'] ?? 10 ) ) );
		$d['title_font']     = in_array( $raw['title_font'] ?? '', $allowed_fonts, true ) ? $raw['title_font'] : 'playfair';
		$d['title_size']     = max( 40, min( 115, intval( $raw['title_size'] ?? 72 ) ) );
		$d['title_color']    = self::clean_hex( $raw['title_color'] ?? '#1E1B18', '#1E1B18' );
		$d['title_uppercase'] = ! empty( $raw['title_uppercase'] ) ? 1 : 0;
		$d['subtitle_text']  = sanitize_text_field( $raw['subtitle_text'] ?? 'Easy Step-by-Step Tutorial' );
		$d['subtitle_font']  = in_array( $raw['subtitle_font'] ?? '', $allowed_fonts, true ) ? $raw['subtitle_font'] : 'caveat';
		$d['subtitle_color'] = self::clean_color_or_rotation( $raw['subtitle_color'] ?? 'ROTATION', 'ROTATION' );
		$d['top_pill_show']  = ! empty( $raw['top_pill_show'] ) ? 1 : 0;
		$d['top_pill_text']  = sanitize_text_field( $raw['top_pill_text'] ?? 'FREE PATTERN' );
		$d['top_pill_bg']    = self::clean_color_or_rotation( $raw['top_pill_bg'] ?? '#2E2623', '#2E2623' );
		$d['top_pill_color'] = self::clean_hex( $raw['top_pill_color'] ?? '#FFFFFF', '#FFFFFF' );
		$d['top_tag_show']   = ! empty( $raw['top_tag_show'] ) ? 1 : 0;
		$d['top_tag_text']   = sanitize_text_field( $raw['top_tag_text'] ?? 'BEGINNER FRIENDLY' );
		$d['stamp_show']     = ! empty( $raw['stamp_show'] ) ? 1 : 0;
		$d['stamp_label']    = sanitize_text_field( $raw['stamp_label'] ?? 'STITCH LEVEL' );
		$d['stamp_value']    = sanitize_text_field( $raw['stamp_value'] ?? 'Super Quick' );
		$d['cta_show']       = ! empty( $raw['cta_show'] ) ? 1 : 0;
		$d['cta_text']       = sanitize_text_field( $raw['cta_text'] ?? 'Get Free Pattern' );
		$d['cta_bg']         = self::clean_color_or_rotation( $raw['cta_bg'] ?? 'ROTATION', 'ROTATION' );
		$d['cta_color']      = self::clean_hex( $raw['cta_color'] ?? '#FFFFFF', '#FFFFFF' );
		$d['decor_style']       = in_array( $raw['decor_style'] ?? '', $allowed_decor, true ) ? $raw['decor_style'] : 'tape';
		$d['footer_text_color'] = self::clean_hex( $raw['footer_text_color'] ?? '#2E2623', '#2E2623' );
		$d['band_color']        = self::clean_color_or_rotation( $raw['band_color'] ?? '#1F2421', '#1F2421' );
		$d['band_opacity']      = max( 20, min( 100, intval( $raw['band_opacity'] ?? 95 ) ) );
		$allowed_pos            = array( 'top', 'center', 'bottom' );
		$d['title_position']    = in_array( $raw['title_position'] ?? '', $allowed_pos, true ) ? $raw['title_position'] : 'center';
		$d['title_shadow']      = isset( $raw['title_shadow'] ) ? ( ! empty( $raw['title_shadow'] ) ? 1 : 0 ) : 1;
		$d['domain_pill_show']  = isset( $raw['domain_pill_show'] ) ? ( ! empty( $raw['domain_pill_show'] ) ? 1 : 0 ) : 1;
		$d['border_color']      = self::clean_color_or_rotation( $raw['border_color'] ?? '#2E2623', '#2E2623' );
		$d['sticker_text']      = sanitize_text_field( $raw['sticker_text'] ?? 'LINK ON PIN' );
		$d['split_zoom']        = max( 100, min( 200, intval( $raw['split_zoom'] ?? 138 ) ) );

		return $d;
	}

	/**
	 * Render a Pin to PNG binary string using PHP GD
	 *
	 * @param array  $design       Visual design configuration.
	 * @param string $image_source URL or local file path of craft photo.
	 * @param string $title_design Headline text.
	 * @param string $brand_text   Site brand / domain name.
	 * @param string $badge_color  Rotated hex accent color.
	 * @return string|WP_Error     Raw PNG binary bytes or WP_Error.
	 */
	public static function render_png_bytes( $design, $image_source, $title_design, $brand_text, $badge_color = '#C86D51' ) {
		if ( ! function_exists( 'imagecreatetruecolor' ) || ! function_exists( 'imagettftext' ) ) {
			return new WP_Error( 'gd_missing', 'PHP GD with FreeType support is required for built-in rendering.' );
		}

		$d = self::sanitize_design( $design );
		$w = self::WIDTH;
		$h = self::HEIGHT;

		$canvas = imagecreatetruecolor( $w, $h );
		imagealphablending( $canvas, true );
		imagesavealpha( $canvas, true );

		// 1. Background vertical gradient
		self::fill_vertical_gradient( $canvas, 0, 0, $w, $h, $d['bg_color_1'], $d['bg_color_2'] );

		// Load source craft photo
		$photo = self::load_source_image( $image_source );

		$title_clean = self::strip_unsupported_chars( $title_design );
		if ( ! empty( $d['title_uppercase'] ) ) {
			$title_clean = mb_strtoupper( $title_clean, 'UTF-8' );
		}
		$brand_clean = self::strip_unsupported_chars( $brand_text );
		$accent_hex  = self::clean_hex( $badge_color, '#C86D51' );

		$resolve = function( $val ) use ( $accent_hex ) {
			return ( 'ROTATION' === strtoupper( (string) $val ) ) ? $accent_hex : self::clean_hex( $val, $accent_hex );
		};

		// Dispatch layout renderer
		switch ( $d['layout'] ) {
			case 'full_bleed_glass':
				self::render_layout_full_bleed( $canvas, $photo, $d, $title_clean, $brand_clean, $accent_hex, $resolve );
				break;

			case 'bold_split_banner':
				self::render_layout_bold_split( $canvas, $photo, $d, $title_clean, $brand_clean, $accent_hex, $resolve );
				break;

			case 'scrapbook_tilt':
				self::render_layout_editorial_polaroid( $canvas, $photo, $d, $title_clean, $brand_clean, $accent_hex, $resolve, true );
				break;

			case 'minimal_magazine':
				self::render_layout_minimal_magazine( $canvas, $photo, $d, $title_clean, $brand_clean, $accent_hex, $resolve );
				break;

			case 'center_white_band':
				self::render_layout_center_white_band( $canvas, $photo, $d, $title_clean, $brand_clean, $accent_hex, $resolve );
				break;

			case 'double_border_box':
				self::render_layout_double_border_box( $canvas, $photo, $d, $title_clean, $brand_clean, $accent_hex, $resolve );
				break;

			case 'dark_center_band':
				self::render_layout_dark_center_band( $canvas, $photo, $d, $title_clean, $brand_clean, $accent_hex, $resolve );
				break;

			case 'editorial_header_cta':
				self::render_layout_editorial_header_cta( $canvas, $photo, $d, $title_clean, $brand_clean, $accent_hex, $resolve );
				break;

			case 'top_soft_overlay':
				self::render_layout_top_soft_overlay( $canvas, $photo, $d, $title_clean, $brand_clean, $accent_hex, $resolve );
				break;

			case 'torn_label_badge':
				self::render_layout_torn_label_badge( $canvas, $photo, $d, $title_clean, $brand_clean, $accent_hex, $resolve );
				break;

			case 'sticker_corner_circle':
				self::render_layout_sticker_corner_circle( $canvas, $photo, $d, $title_clean, $brand_clean, $accent_hex, $resolve );
				break;

			case 'editorial_polaroid':
			default:
				self::render_layout_editorial_polaroid( $canvas, $photo, $d, $title_clean, $brand_clean, $accent_hex, $resolve, false );
				break;
		}

		if ( $photo ) {
			imagedestroy( $photo );
		}

		ob_start();
		imagepng( $canvas, null, 6 );
		$png_bytes = ob_get_clean();
		imagedestroy( $canvas );

		if ( empty( $png_bytes ) || strlen( $png_bytes ) < 1000 ) {
			return new WP_Error( 'gd_render_fail', 'PHP GD failed to generate valid PNG bytes.' );
		}

		return $png_bytes;
	}

	/* ================================================================
	   LAYOUT 1 & 4: EDITORIAL POLAROID / SCRAPBOOK TILT
	================================================================ */
	private static function render_layout_editorial_polaroid( $canvas, $photo, $d, $title, $brand, $accent, $resolve, $force_scrapbook = false ) {
		$w = self::WIDTH;
		$h = self::HEIGHT;

		// Top Pill & Tag
		$y = 55;
		if ( ! empty( $d['top_pill_show'] ) && ! empty( $d['top_pill_text'] ) ) {
			self::draw_pill(
				$canvas,
				50,
				$y,
				self::strip_unsupported_chars( $d['top_pill_text'] ),
				'jakarta',
				21,
				$resolve( $d['top_pill_bg'] ),
				$d['top_pill_color'],
				32,
				16
			);
		}
		if ( ! empty( $d['top_tag_show'] ) && ! empty( $d['top_tag_text'] ) ) {
			$tag_text = self::strip_unsupported_chars( $d['top_tag_text'] );
			$tag_box  = self::measure_pill( $tag_text, 'jakarta', 18, 26, 14 );
			self::draw_pill(
				$canvas,
				$w - 50 - $tag_box['w'],
				$y + 2,
				$tag_text,
				'jakarta',
				18,
				'#E8DFD7',
				'#2E2623',
				26,
				14
			);
		}

		// Subtitle + Headline
		$cursor_y = 165;
		if ( ! empty( $d['subtitle_text'] ) ) {
			$sub_font = self::font_path( $d['subtitle_font'] );
			$sub_size = ( 'caveat' === $d['subtitle_font'] ) ? 46 : 26;
			self::draw_centered_text( $canvas, self::strip_unsupported_chars( $d['subtitle_text'] ), $w / 2, $cursor_y, $sub_font, $sub_size, $resolve( $d['subtitle_color'] ) );
			$cursor_y += 96;
		}

		$title_font = self::font_path( $d['title_font'] );
		$title_end_y = self::draw_wrapped_centered_text(
			$canvas,
			$title,
			$w / 2,
			$cursor_y,
			$w - 110,
			$title_font,
			$d['title_size'],
			$d['title_color'],
			1.12,
			3
		);

		// Polaroid Frame Box
		$frame_top    = max( 410, $title_end_y + 42 );
		$frame_bottom = $h - 175;
		$frame_left   = 52;
		$frame_right  = $w - 52;
		$frame_w      = $frame_right - $frame_left;
		$frame_h      = $frame_bottom - $frame_top;
		$tilt         = $force_scrapbook && 0 === (int) $d['photo_tilt'] ? -2 : (int) $d['photo_tilt'];

		if ( 0 !== $tilt ) {
			self::draw_tilted_polaroid_photo( $canvas, $photo, $frame_left, $frame_top, $frame_w, $frame_h, $d['card_bg'], $d['photo_radius'], $tilt, $accent );
		} else {
			// Soft drop shadow + white card
			self::fill_rounded_rect_alpha( $canvas, $frame_left + 4, $frame_top + 14, $frame_w, $frame_h, 36, '#000000', 112 );
			self::fill_rounded_rect( $canvas, $frame_left, $frame_top, $frame_w, $frame_h, 36, $d['card_bg'] );

			$pad = 26;
			$px  = $frame_left + $pad;
			$py  = $frame_top + $pad;
			$pw  = $frame_w - ( $pad * 2 );
			$ph  = $frame_h - ( $pad * 2 );

			if ( $photo ) {
				self::draw_cover_photo_rounded( $canvas, $photo, $px, $py, $pw, $ph, $d['photo_radius'] );
			} else {
				self::fill_rounded_rect( $canvas, $px, $py, $pw, $ph, $d['photo_radius'], '#E5DED8' );
			}

			if ( $d['overlay_bottom'] > 0 ) {
				self::draw_gradient_overlay( $canvas, $px, $py + (int) ( $ph * 0.65 ), $pw, (int) ( $ph * 0.35 ), '#000000', 0, $d['overlay_bottom'] );
			}
		}

		// Masking tape or stars decor
		if ( 'tape' === $d['decor_style'] ) {
			self::draw_washi_tape( $canvas, (int) ( $w / 2 ) - 110, $frame_top - 22, 220, 48, $accent );
		} elseif ( 'stars' === $d['decor_style'] ) {
			self::draw_star_row( $canvas, (int) ( $w / 2 ), $frame_top + 46, 5, 16, '#FBBF24' );
		}

		// Floating Stamp Card (bottom right inside photo)
		if ( ! empty( $d['stamp_show'] ) && ( ! empty( $d['stamp_label'] ) || ! empty( $d['stamp_value'] ) ) ) {
			$sw = 370;
			$sh = 118;
			$sx = $frame_right - $sw - 55;
			$sy = $frame_bottom - $sh - 55;
			self::fill_rounded_rect_alpha( $canvas, $sx + 4, $sy + 8, $sw, $sh, 24, '#000000', 102 );
			self::fill_rounded_rect_alpha( $canvas, $sx, $sy, $sw, $sh, 24, '#FFFFFF', 6 );
			self::stroke_rounded_rect( $canvas, $sx, $sy, $sw, $sh, 24, $accent, 3 );
			self::draw_centered_text( $canvas, strtoupper( self::strip_unsupported_chars( $d['stamp_label'] ) ), $sx + ( $sw / 2 ), $sy + 44, self::font_path( 'jakarta' ), 16, '#64748B' );
			self::draw_centered_text( $canvas, self::strip_unsupported_chars( $d['stamp_value'] ), $sx + ( $sw / 2 ), $sy + 88, self::font_path( 'playfair' ), 26, '#1E1B18' );
		}

		// Bottom Brand & CTA Bar
		self::draw_footer_bar( $canvas, $h - 118, $brand, $accent, $d, $resolve );
	}

	/* ================================================================
	   LAYOUT 2: FULL BLEED IMMERSIVE + GLASS CARD
	================================================================ */
	private static function render_layout_full_bleed( $canvas, $photo, $d, $title, $brand, $accent, $resolve ) {
		$w = self::WIDTH;
		$h = self::HEIGHT;

		if ( $photo ) {
			self::draw_cover_photo_rounded( $canvas, $photo, 0, 0, $w, $h, 0 );
		}

		// Top & Bottom Dark Overlays
		if ( $d['overlay_top'] > 0 ) {
			self::draw_gradient_overlay( $canvas, 0, 0, $w, 650, '#0E0F12', $d['overlay_top'], 0 );
		}
		if ( $d['overlay_bottom'] > 0 ) {
			self::draw_gradient_overlay( $canvas, 0, (int) ( $h * 0.45 ), $w, (int) ( $h * 0.55 ), '#0E0F12', 0, $d['overlay_bottom'] );
		}

		// Top Floating Pills
		if ( ! empty( $d['top_pill_show'] ) && ! empty( $d['top_pill_text'] ) ) {
			self::draw_pill( $canvas, 55, 55, self::strip_unsupported_chars( $d['top_pill_text'] ), 'jakarta', 20, $resolve( $d['top_pill_bg'] ), $d['top_pill_color'], 32, 16 );
		}
		if ( ! empty( $d['top_tag_show'] ) && ! empty( $d['top_tag_text'] ) ) {
			$tag = self::strip_unsupported_chars( $d['top_tag_text'] );
			$tb  = self::measure_pill( $tag, 'jakarta', 18, 28, 14 );
			self::fill_rounded_rect_alpha( $canvas, $w - 55 - $tb['w'], 57, $tb['w'], $tb['h'], 26, '#FFFFFF', 95 );
			self::draw_centered_text( $canvas, $tag, $w - 55 - ( $tb['w'] / 2 ), 57 + ( $tb['h'] / 2 ) + 7, self::font_path( 'jakarta' ), 18, '#FFFFFF' );
		}

		// Optional Center Floating Pill Stamp
		if ( ! empty( $d['stamp_show'] ) && ! empty( $d['stamp_value'] ) ) {
			$quote = self::strip_unsupported_chars( $d['stamp_value'] );
			$qb    = self::measure_pill( $quote, 'dm_serif', 30, 44, 18 );
			$qx    = (int) ( ( $w - $qb['w'] ) / 2 );
			$qy    = (int) ( $h * 0.40 );
			self::fill_rounded_rect_alpha( $canvas, $qx + 4, $qy + 10, $qb['w'], $qb['h'], 40, '#000000', 85 );
			self::fill_rounded_rect_alpha( $canvas, $qx, $qy, $qb['w'], $qb['h'], 40, '#FFFFFF', 10 );
			self::stroke_rounded_rect( $canvas, $qx, $qy, $qb['w'], $qb['h'], 40, $accent, 3 );
			self::draw_centered_text( $canvas, $quote, $w / 2, $qy + ( $qb['h'] / 2 ) + 11, self::font_path( 'dm_serif' ), 30, '#0E0F12' );
		}

		// Bottom Glass Card
		$card_x = 50;
		$card_w = $w - 100;
		$card_h = 570;
		$card_y = $h - $card_h - 55;

		self::fill_rounded_rect_alpha( $canvas, $card_x + 4, $card_y + 18, $card_w, $card_h, 40, '#000000', 80 );
		self::fill_rounded_rect_alpha( $canvas, $card_x, $card_y, $card_w, $card_h, 40, $d['card_bg'], 6 );

		// Accent subtitle pill inside card
		$pill_y = $card_y + 38;
		if ( ! empty( $d['subtitle_text'] ) ) {
			$sub = strtoupper( self::strip_unsupported_chars( $d['subtitle_text'] ) );
			$sb  = self::measure_pill( $sub, 'jakarta', 18, 28, 12 );
			self::draw_pill( $canvas, (int) ( ( $w - $sb['w'] ) / 2 ), $pill_y, $sub, 'jakarta', 18, $accent, '#FFFFFF', 28, 12 );
		}

		if ( 'stars' === $d['decor_style'] ) {
			self::draw_star_row( $canvas, (int) ( $w / 2 ), $card_y + 115, 5, 14, '#F59E0B' );
			$title_start_y = $card_y + 215;
		} else {
			$title_start_y = $card_y + 175;
		}

		self::draw_wrapped_centered_text(
			$canvas,
			$title,
			$w / 2,
			$title_start_y,
			$card_w - 80,
			self::font_path( $d['title_font'] ),
			$d['title_size'],
			$d['title_color'],
			1.12,
			3
		);

		// Dashed Divider + Card Footer
		$div_y = $card_y + $card_h - 125;
		self::draw_dashed_line( $canvas, $card_x + 45, $div_y, $card_x + $card_w - 45, $div_y, '#E5E7EB', 3 );

		$brand_font = self::font_path( 'jakarta' );
		imagettftext( $canvas, 24, 0, $card_x + 50, $div_y + 72, self::alloc_hex( $canvas, $d['footer_text_color'] ), $brand_font, $brand );

		if ( ! empty( $d['cta_show'] ) && ! empty( $d['cta_text'] ) ) {
			$cta = self::strip_unsupported_chars( $d['cta_text'] );
			$cb  = self::measure_pill( $cta, 'jakarta', 20, 34, 16 );
			self::draw_pill( $canvas, $card_x + $card_w - 45 - $cb['w'], $div_y + 30, $cta, 'jakarta', 20, $resolve( $d['cta_bg'] ), $d['cta_color'], 34, 16 );
		}
	}

	/* ================================================================
	   LAYOUT 3: BOLD SPLIT BANNER
	================================================================ */
	private static function render_layout_bold_split( $canvas, $photo, $d, $title, $brand, $accent, $resolve ) {
		$w = self::WIDTH;
		$h = self::HEIGHT;

		$top_h    = 580;
		$footer_h = 200;
		$photo_y  = $top_h + 10;
		$photo_h  = $h - $top_h - $footer_h - 10;

		// Top Bold Banner
		self::fill_rect( $canvas, 0, 0, $w, $top_h, $d['bg_color_1'] );
		self::fill_rect( $canvas, 0, $top_h, $w, 10, $accent );

		if ( ! empty( $d['top_pill_show'] ) && ! empty( $d['top_pill_text'] ) ) {
			$pt = strtoupper( self::strip_unsupported_chars( $d['top_pill_text'] ) );
			$pb = self::measure_pill( $pt, 'jakarta', 19, 30, 12 );
			self::draw_pill( $canvas, (int) ( ( $w - $pb['w'] ) / 2 ), 65, $pt, 'jakarta', 19, $resolve( $d['top_pill_bg'] ), $d['top_pill_color'], 30, 12 );
		}

		self::draw_wrapped_centered_text(
			$canvas,
			$title,
			$w / 2,
			205,
			$w - 90,
			self::font_path( $d['title_font'] ),
			$d['title_size'],
			$d['title_color'],
			1.12,
			4
		);

		// Middle Massive Photo
		if ( $photo ) {
			self::draw_cover_photo_rounded( $canvas, $photo, 0, $photo_y, $w, $photo_h, 0 );
		} else {
			self::fill_rect( $canvas, 0, $photo_y, $w, $photo_h, '#E5DED8' );
		}

		// Center Floating Action Badge
		if ( ! empty( $d['stamp_show'] ) && ( ! empty( $d['stamp_label'] ) || ! empty( $d['stamp_value'] ) ) ) {
			$bw = 660;
			$bh = 150;
			$bx = (int) ( ( $w - $bw ) / 2 );
			$by = $photo_y + (int) ( ( $photo_h - $bh ) / 2 );
			self::fill_rounded_rect_alpha( $canvas, $bx + 4, $by + 12, $bw, $bh, 75, '#000000', 85 );
			self::fill_rounded_rect( $canvas, $bx, $by, $bw, $bh, 75, '#FFFFFF' );
			self::stroke_rounded_rect( $canvas, $bx, $by, $bw, $bh, 75, $accent, 5 );
			self::draw_centered_text( $canvas, strtoupper( self::strip_unsupported_chars( $d['stamp_label'] ) ), $w / 2, $by + 64, self::font_path( 'jakarta' ), 25, $d['bg_color_1'] );
			self::draw_centered_text( $canvas, self::strip_unsupported_chars( $d['stamp_value'] ), $w / 2, $by + 114, self::font_path( 'jakarta' ), 19, '#78716C' );
		}

		// Bottom Footer Bar
		self::fill_rect( $canvas, 0, $h - $footer_h, $w, $footer_h, $d['bg_color_2'] );
		self::fill_rect( $canvas, 0, $h - $footer_h, $w, 3, '#E7E0D8' );
		self::draw_footer_bar( $canvas, $h - (int) ( $footer_h / 2 ) - 36, $brand, $accent, $d, $resolve );
	}

	/* ================================================================
	   LAYOUT 5: MINIMAL EDITORIAL MAGAZINE
	================================================================ */
	private static function render_layout_minimal_magazine( $canvas, $photo, $d, $title, $brand, $accent, $resolve ) {
		$w = self::WIDTH;
		$h = self::HEIGHT;

		// Crisp inner magazine border
		self::stroke_rounded_rect( $canvas, 34, 34, $w - 68, $h - 68, 24, $accent, 3 );

		// Brand top header
		self::draw_centered_text( $canvas, strtoupper( $brand ), $w / 2, 110, self::font_path( 'jakarta' ), 22, $d['footer_text_color'] );
		self::fill_rect( $canvas, 340, 134, 320, 4, $accent );

		// Large Photo Upper-Center
		$px = 75;
		$py = 175;
		$pw = $w - 150;
		$ph = 1220;
		if ( $photo ) {
			self::draw_cover_photo_rounded( $canvas, $photo, $px, $py, $pw, $ph, $d['photo_radius'] );
		}

		if ( ! empty( $d['top_pill_show'] ) && ! empty( $d['top_pill_text'] ) ) {
			$pt = strtoupper( self::strip_unsupported_chars( $d['top_pill_text'] ) );
			$pb = self::measure_pill( $pt, 'jakarta', 19, 32, 13 );
			self::draw_pill( $canvas, (int) ( ( $w - $pb['w'] ) / 2 ), $py + $ph - 36, $pt, 'jakarta', 19, $resolve( $d['top_pill_bg'] ), $d['top_pill_color'], 32, 13 );
		}

		// Editorial Lower Headline Block
		$ty = $py + $ph + 115;
		if ( ! empty( $d['subtitle_text'] ) ) {
			self::draw_centered_text( $canvas, self::strip_unsupported_chars( $d['subtitle_text'] ), $w / 2, $ty - 20, self::font_path( $d['subtitle_font'] ), 34, $resolve( $d['subtitle_color'] ) );
			$ty += 55;
		}
		self::draw_wrapped_centered_text(
			$canvas,
			$title,
			$w / 2,
			$ty,
			$w - 140,
			self::font_path( $d['title_font'] ),
			$d['title_size'],
			$d['title_color'],
			1.14,
			3
		);

		// Bottom CTA Centered
		if ( ! empty( $d['cta_show'] ) && ! empty( $d['cta_text'] ) ) {
			$cta = self::strip_unsupported_chars( $d['cta_text'] );
			$cb  = self::measure_pill( $cta, 'jakarta', 22, 42, 18 );
			self::draw_pill( $canvas, (int) ( ( $w - $cb['w'] ) / 2 ), $h - 155, $cta, 'jakarta', 22, $resolve( $d['cta_bg'] ), $d['cta_color'], 42, 18 );
		}
	}

	/* ================================================================
	   SHARED FOOTER & DRAWING PRIMITIVES
	================================================================ */
	private static function draw_footer_bar( $canvas, $y, $brand, $accent, $d, $resolve ) {
		$w = self::WIDTH;

		// Accent dot + brand name
		$dot_color = self::alloc_hex( $canvas, $accent );
		imagefilledellipse( $canvas, 68, $y + 34, 18, 18, $dot_color );
		imagettftext( $canvas, 25, 0, 92, $y + 44, self::alloc_hex( $canvas, $d['footer_text_color'] ), self::font_path( 'jakarta' ), $brand );

		if ( ! empty( $d['cta_show'] ) && ! empty( $d['cta_text'] ) ) {
			$cta = self::strip_unsupported_chars( $d['cta_text'] );
			$cb  = self::measure_pill( $cta, 'jakarta', 21, 36, 17 );
			self::draw_pill( $canvas, $w - 52 - $cb['w'], $y + 2, $cta, 'jakarta', 21, $resolve( $d['cta_bg'] ), $d['cta_color'], 36, 17 );
		}
	}

	/* ================================================================
	   7 NEW VIRAL PINTEREST LAYOUTS (PHP GD — 0 MB Extra RAM)
	================================================================ */

	/**
	 * Layout 6: Split 2-Photo Top & Bottom + Crisp Horizontal Center Band
	 * (Inspired by "CHRISTMAS TREE STOCKING" / "PRIMAVERA FLOWER BABY BLANKET")
	 */
	private static function render_layout_center_white_band( $canvas, $photo, $d, $title, $brand, $accent, $resolve ) {
		$w = self::WIDTH;
		$h = self::HEIGHT;
		$band_h = 520;
		$top_h  = (int) ( ( $h - $band_h ) / 2 );
		$bot_y  = $top_h + $band_h;
		$bot_h  = $h - $bot_y;

		if ( $photo ) {
			self::draw_cover_photo_rounded( $canvas, $photo, 0, 0, $w, $top_h, 0 );
			self::draw_cover_photo_zoomed( $canvas, $photo, 0, $bot_y, $w, $bot_h, $d['split_zoom'] / 100.0, 0.58 );
		}

		// Optional subtle edge shading on split photos
		self::fill_vertical_gradient_alpha( $canvas, 0, $top_h - 60, $w, 60, '#000000', 127, 108 );
		self::fill_vertical_gradient_alpha( $canvas, 0, $bot_y, $w, 60, '#000000', 108, 127 );

		// Center band
		$band_hex = $resolve( $d['band_color'] === '#1F2421' ? $d['card_bg'] : $d['band_color'] );
		$alpha    = self::pct_to_gd_alpha( $d['band_opacity'] );
		self::fill_rounded_rect_alpha( $canvas, 0, $top_h, $w, $band_h, 0, $band_hex, $alpha );

		// Thin horizontal rule borders (top & bottom of band)
		$border_hex = $resolve( $d['border_color'] );
		self::fill_rounded_rect_alpha( $canvas, 0, $top_h, $w, 4, 0, $border_hex, 85 );
		self::fill_rounded_rect_alpha( $canvas, 0, $bot_y - 4, $w, 4, 0, $border_hex, 85 );

		// Decorative vertical side lines inside band
		self::fill_rounded_rect_alpha( $canvas, 58, $top_h + 70, 3, $band_h - 140, 2, $border_hex, 90 );
		self::fill_rounded_rect_alpha( $canvas, $w - 61, $top_h + 70, 3, $band_h - 140, 2, $border_hex, 90 );

		$cy = $top_h + 78;
		if ( ! empty( $d['subtitle_text'] ) ) {
			$sub_col = $resolve( $d['subtitle_color'] );
			self::draw_centered_text( $canvas, self::strip_unsupported_chars( $d['subtitle_text'] ), $w / 2, $cy, self::font_path( $d['subtitle_font'] ), 38, $sub_col );
			$cy += 98;
		} else {
			$cy += 58;
		}

		$title_end = self::draw_wrapped_centered_text( $canvas, $title, $w / 2, $cy, $w - 170, self::font_path( $d['title_font'] ), min( $d['title_size'], 70 ), $d['title_color'], 1.04, 3 );

		if ( '' !== $brand ) {
			$by = min( $bot_y - 36, max( $title_end + 56, $bot_y - 48 ) );
			self::draw_centered_text( $canvas, strtolower( $brand ), $w / 2, $by, self::font_path( 'jakarta' ), 26, $d['footer_text_color'] );
		}
	}

	/**
	 * Layout 7: Full-Bleed Photo + Floating Double-Bordered Label Box
	 * (Inspired by "Crochet Tote Bag — Easy Handmade Pattern")
	 */
	private static function render_layout_double_border_box( $canvas, $photo, $d, $title, $brand, $accent, $resolve ) {
		$w = self::WIDTH;
		$h = self::HEIGHT;
		if ( $photo ) {
			self::draw_cover_photo_rounded( $canvas, $photo, 0, 0, $w, $h, $d['photo_radius'] );
		}
		if ( $d['overlay_top'] > 0 ) {
			self::fill_vertical_gradient_alpha( $canvas, 0, 0, $w, 420, '#000000', self::opacity_to_gd_alpha( $d['overlay_top'] ), 127 );
		}
		if ( $d['overlay_bottom'] > 0 ) {
			self::fill_vertical_gradient_alpha( $canvas, 0, $h - 520, $w, 520, '#000000', 127, self::opacity_to_gd_alpha( $d['overlay_bottom'] ) );
		}

		$box_w = $w - 130;
		$box_h = 350;
		$box_x = 70;
		if ( 'top' === $d['title_position'] ) {
			$box_y = 140;
		} elseif ( 'center' === $d['title_position'] ) {
			$box_y = (int) ( ( $h - $box_h ) / 2 );
		} else {
			$box_y = $h - $box_h - 170;
		}

		// Soft shadow behind card
		self::fill_rounded_rect_alpha( $canvas, $box_x + 8, $box_y + 12, $box_w, $box_h, 12, '#000000', 100 );

		// Main card fill
		$card_alpha = self::pct_to_gd_alpha( $d['band_opacity'] );
		self::fill_rounded_rect_alpha( $canvas, $box_x, $box_y, $box_w, $box_h, 10, $d['card_bg'], $card_alpha );

		// Double border frame (crisp outer + delicate inner)
		$border_hex = $resolve( $d['border_color'] );
		self::stroke_rounded_rect( $canvas, $box_x, $box_y, $box_w, $box_h, 10, $border_hex, 4 );
		self::stroke_rounded_rect( $canvas, $box_x + 14, $box_y + 14, $box_w - 28, $box_h - 28, 6, $border_hex, 2 );

		// Title + subtitle inside box
		$title_y = $box_y + 120;
		$end_y = self::draw_wrapped_centered_text( $canvas, $title, $w / 2, $title_y, $box_w - 100, self::font_path( $d['title_font'] ), $d['title_size'], $d['title_color'], 1.05, 2 );

		if ( ! empty( $d['subtitle_text'] ) ) {
			$sub_col = $resolve( $d['subtitle_color'] );
			self::draw_centered_text( $canvas, self::strip_unsupported_chars( $d['subtitle_text'] ), $w / 2, min( $box_y + $box_h - 52, $end_y + 64 ), self::font_path( $d['subtitle_font'] ), 34, $sub_col );
		}

		if ( ! empty( $d['top_pill_show'] ) && ! empty( $d['top_pill_text'] ) ) {
			$pt = self::strip_unsupported_chars( $d['top_pill_text'] );
			$m  = self::measure_pill( $pt, 'jakarta', 20, 28, 12 );
			self::draw_pill( $canvas, (int) ( ( $w - $m['w'] ) / 2 ), $box_y - (int) ( $m['h'] / 2 ), $pt, 'jakarta', 20, $resolve( $d['top_pill_bg'] ), $d['top_pill_color'], 28, 12 );
		}

		if ( '' !== $brand && ! empty( $d['domain_pill_show'] ) ) {
			self::draw_domain_pill( $canvas, strtolower( $brand ), $w / 2, $h - 110, '#1E1B18', '#FFFFFF' );
		}
	}

	/**
	 * Layout 8: Bold Contrast Strip (Dark Luxury OR Warm Gold Impact Band)
	 * (Inspired by "Round Crochet Placemat" & "Crochet Mini Backpack" & Yellow Band viral pins)
	 */
	private static function render_layout_dark_center_band( $canvas, $photo, $d, $title, $brand, $accent, $resolve ) {
		$w = self::WIDTH;
		$h = self::HEIGHT;
		$band_h = 440;
		$band_y = ( 'top' === $d['title_position'] ) ? 150 : ( ( 'bottom' === $d['title_position'] ) ? ( $h - $band_h - 210 ) : (int) ( ( $h - $band_h ) / 2 ) );

		if ( $photo ) {
			if ( 'center' === $d['title_position'] && $d['split_zoom'] > 105 ) {
				self::draw_cover_photo_rounded( $canvas, $photo, 0, 0, $w, $band_y, 0 );
				self::draw_cover_photo_zoomed( $canvas, $photo, 0, $band_y + $band_h, $w, $h - ( $band_y + $band_h ), $d['split_zoom'] / 100.0, 0.62 );
			} else {
				self::draw_cover_photo_rounded( $canvas, $photo, 0, 0, $w, $h, $d['photo_radius'] );
			}
		}

		// Subtle dark vignette at bottom for domain readability
		if ( $d['overlay_bottom'] > 0 ) {
			self::fill_vertical_gradient_alpha( $canvas, 0, $h - 320, $w, 320, '#000000', 127, self::opacity_to_gd_alpha( max( 35, $d['overlay_bottom'] ) ) );
		}

		// Full-width bold strip
		$band_hex   = $resolve( $d['band_color'] );
		$band_alpha = self::pct_to_gd_alpha( $d['band_opacity'] );
		self::fill_rounded_rect_alpha( $canvas, 0, $band_y, $w, $band_h, 0, $band_hex, $band_alpha );

		// Crisp top & bottom accent lines
		$border_hex = $resolve( $d['border_color'] );
		self::fill_rounded_rect_alpha( $canvas, 0, $band_y, $w, 6, 0, $border_hex, 20 );
		self::fill_rounded_rect_alpha( $canvas, 0, $band_y + $band_h - 6, $w, 6, 0, $border_hex, 20 );

		// Eyebrow pill overlapping top edge of strip
		if ( ! empty( $d['top_pill_show'] ) && ! empty( $d['top_pill_text'] ) ) {
			$pt = strtoupper( self::strip_unsupported_chars( $d['top_pill_text'] ) );
			$m  = self::measure_pill( $pt, 'montserrat', 22, 30, 12 );
			self::draw_pill( $canvas, (int) ( ( $w - $m['w'] ) / 2 ), $band_y - (int) ( $m['h'] / 2 ), $pt, 'montserrat', 22, $resolve( $d['top_pill_bg'] ), $d['top_pill_color'], 30, 12 );
		}

		// Big bold headline centered inside strip
		$ty = $band_y + ( ! empty( $d['subtitle_text'] ) ? 128 : 155 );
		$end_y = self::draw_wrapped_centered_text( $canvas, $title, $w / 2, $ty, $w - 110, self::font_path( $d['title_font'] ), $d['title_size'], $d['title_color'], 1.08, 3 );

		if ( ! empty( $d['subtitle_text'] ) ) {
			self::draw_centered_text( $canvas, self::strip_unsupported_chars( $d['subtitle_text'] ), $w / 2, min( $band_y + $band_h - 46, $end_y + 58 ), self::font_path( $d['subtitle_font'] ), 34, $resolve( $d['subtitle_color'] ) );
		}

		if ( '' !== $brand ) {
			if ( ! empty( $d['domain_pill_show'] ) ) {
				self::draw_domain_pill( $canvas, strtolower( $brand ), $w / 2, $h - 108, '#16130F', $d['footer_text_color'] );
			} else {
				self::draw_centered_text( $canvas, strtolower( $brand ), $w / 2, $h - 68, self::font_path( 'jakarta' ), 26, $d['footer_text_color'] );
			}
		}
	}

	/**
	 * Layout 9: Clean Editorial Header + Framed Photo + Bottom Pill CTA Button
	 * (Inspired by "Cozy Christmas Slipper Socks" & "One Cozy Scarf")
	 */
	private static function render_layout_editorial_header_cta( $canvas, $photo, $d, $title, $brand, $accent, $resolve ) {
		$w = self::WIDTH;
		$h = self::HEIGHT;
		$y = 66;

		// Top small eyebrow tag
		if ( ! empty( $d['top_pill_show'] ) && ! empty( $d['top_pill_text'] ) ) {
			$pt = strtoupper( self::strip_unsupported_chars( $d['top_pill_text'] ) );
			$m  = self::measure_pill( $pt, 'jakarta', 20, 28, 10 );
			self::draw_pill( $canvas, (int) ( ( $w - $m['w'] ) / 2 ), $y, $pt, 'jakarta', 20, $resolve( $d['top_pill_bg'] ), $d['top_pill_color'], 28, 10 );
			$y += $m['h'] + 94;
		} else {
			$y += 50;
		}

		// Main editorial headline
		$title_end = self::draw_wrapped_centered_text( $canvas, $title, $w / 2, $y, $w - 110, self::font_path( $d['title_font'] ), $d['title_size'], $d['title_color'], 1.06, 3 );
		$y = $title_end + 58;

		// Script subtitle hook
		if ( ! empty( $d['subtitle_text'] ) ) {
			self::draw_centered_text( $canvas, self::strip_unsupported_chars( $d['subtitle_text'] ), $w / 2, $y, self::font_path( $d['subtitle_font'] ), 48, $resolve( $d['subtitle_color'] ) );
			$y += 42;
		}

		// Reserve footer space for CTA + domain
		$footer_reserve = ! empty( $d['cta_show'] ) ? 235 : 130;
		$photo_h = max( 680, $h - $y - $footer_reserve );
		$photo_w = $w - 76;
		$photo_x = 38;

		// Crisp thin frame around photo
		self::fill_rounded_rect_alpha( $canvas, $photo_x + 6, $y + 8, $photo_w, $photo_h, $d['photo_radius'], '#000000', 112 );
		if ( $photo ) {
			self::draw_cover_photo_rounded( $canvas, $photo, $photo_x, $y, $photo_w, $photo_h, $d['photo_radius'] );
		}
		self::stroke_rounded_rect( $canvas, $photo_x, $y, $photo_w, $photo_h, $d['photo_radius'], $resolve( $d['border_color'] ), 2 );

		// Bottom CTA pill button
		$cta_y = $y + $photo_h + 44;
		if ( ! empty( $d['cta_show'] ) && ! empty( $d['cta_text'] ) ) {
			$ct = strtoupper( self::strip_unsupported_chars( $d['cta_text'] ) );
			$m  = self::measure_pill( $ct, 'montserrat', 24, 48, 22 );
			self::draw_pill( $canvas, (int) ( ( $w - $m['w'] ) / 2 ), $cta_y, $ct, 'montserrat', 24, $resolve( $d['cta_bg'] ), $d['cta_color'], 48, 22 );
			$cta_y += $m['h'] + 52;
		} else {
			$cta_y += 44;
		}

		if ( '' !== $brand ) {
			self::draw_centered_text( $canvas, strtolower( $brand ), $w / 2, min( $h - 40, $cta_y ), self::font_path( 'jakarta' ), 26, $d['footer_text_color'] );
		}
	}

	/**
	 * Layout 10: Borderless Full-Bleed Photo + Smooth Soft Gradient Overlay
	 * (Inspired by "Free Seamless Crochet Raglan Sweater" / "Vintage Wedding Dress" / "Daisy Bouquet")
	 */
	private static function render_layout_top_soft_overlay( $canvas, $photo, $d, $title, $brand, $accent, $resolve ) {
		$w = self::WIDTH;
		$h = self::HEIGHT;
		if ( $photo ) {
			self::draw_cover_photo_rounded( $canvas, $photo, 0, 0, $w, $h, $d['photo_radius'] );
		}

		$top_op = max( 10, (int) $d['overlay_top'] );
		$bot_op = max( 15, (int) $d['overlay_bottom'] );
		if ( 'top' === $d['title_position'] ) {
			self::fill_vertical_gradient_alpha( $canvas, 0, 0, $w, 920, '#000000', self::opacity_to_gd_alpha( max( 52, $top_op ) ), 127 );
			self::fill_vertical_gradient_alpha( $canvas, 0, $h - 360, $w, 360, '#000000', 127, self::opacity_to_gd_alpha( $bot_op ) );
			$ty = 185;
		} else {
			self::fill_vertical_gradient_alpha( $canvas, 0, 0, $w, 320, '#000000', self::opacity_to_gd_alpha( $top_op ), 127 );
			self::fill_vertical_gradient_alpha( $canvas, 0, $h - 960, $w, 960, '#000000', 127, self::opacity_to_gd_alpha( max( 58, $bot_op ) ) );
			$ty = $h - 490;
		}

		if ( ! empty( $d['top_pill_show'] ) && ! empty( $d['top_pill_text'] ) ) {
			$pt = strtoupper( self::strip_unsupported_chars( $d['top_pill_text'] ) );
			$m  = self::measure_pill( $pt, 'jakarta', 20, 28, 11 );
			self::draw_pill( $canvas, (int) ( ( $w - $m['w'] ) / 2 ), $ty - 105, $pt, 'jakarta', 20, $resolve( $d['top_pill_bg'] ), $d['top_pill_color'], 28, 11 );
		}

		$shadow = ! empty( $d['title_shadow'] );
		$end_y = self::draw_wrapped_centered_text_shadow( $canvas, $title, $w / 2, $ty, $w - 110, self::font_path( $d['title_font'] ), $d['title_size'], $d['title_color'], 1.1, 4, $shadow );

		if ( ! empty( $d['subtitle_text'] ) ) {
			$sub = self::strip_unsupported_chars( $d['subtitle_text'] );
			$sub_y = $end_y + 66;
			if ( $shadow ) {
				self::draw_centered_text( $canvas, $sub, $w / 2 + 2, $sub_y + 3, self::font_path( $d['subtitle_font'] ), 44, '#000000' );
			}
			self::draw_centered_text( $canvas, $sub, $w / 2, $sub_y, self::font_path( $d['subtitle_font'] ), 44, $resolve( $d['subtitle_color'] ) );
		}

		if ( '' !== $brand ) {
			if ( ! empty( $d['domain_pill_show'] ) ) {
				self::draw_domain_pill( $canvas, strtolower( $brand ), $w / 2, $h - 108, '#000000', $d['footer_text_color'], 52 );
			} else {
				self::draw_centered_text( $canvas, strtolower( $brand ), $w / 2, $h - 68, self::font_path( 'jakarta' ), 26, $d['footer_text_color'] );
			}
		}
	}

	/**
	 * Layout 11: Full-Bleed Photo + Organic Torn Paper / Paint Brush Card
	 * (Inspired by "Easy & Tasty German Potato Pancakes" / "Crochet A Succulent")
	 */
	private static function render_layout_torn_label_badge( $canvas, $photo, $d, $title, $brand, $accent, $resolve ) {
		$w = self::WIDTH;
		$h = self::HEIGHT;
		if ( $photo ) {
			self::draw_cover_photo_rounded( $canvas, $photo, 0, 0, $w, $h, $d['photo_radius'] );
		}
		if ( $d['overlay_top'] > 0 ) {
			self::fill_vertical_gradient_alpha( $canvas, 0, 0, $w, 420, '#000000', self::opacity_to_gd_alpha( $d['overlay_top'] ), 127 );
		}
		if ( $d['overlay_bottom'] > 0 ) {
			self::fill_vertical_gradient_alpha( $canvas, 0, $h - 320, $w, 320, '#000000', 127, self::opacity_to_gd_alpha( $d['overlay_bottom'] ) );
		}

		$card_w = $w - 140;
		$card_h = ! empty( $d['subtitle_text'] ) ? 430 : 320;
		$card_x = 75;
		if ( 'center' === $d['title_position'] ) {
			$card_y = (int) ( ( $h - $card_h ) / 2 );
		} elseif ( 'bottom' === $d['title_position'] ) {
			$card_y = $h - $card_h - 190;
		} else {
			$card_y = 110;
		}

		self::draw_torn_paper_card( $canvas, $card_x, $card_y, $card_w, $card_h, $d['card_bg'], self::pct_to_gd_alpha( $d['band_opacity'] ) );

		$cy = $card_y + 78;
		if ( ! empty( $d['subtitle_text'] ) ) {
			self::draw_centered_text( $canvas, self::strip_unsupported_chars( $d['subtitle_text'] ), $w / 2, $cy, self::font_path( $d['subtitle_font'] ), 48, $resolve( $d['subtitle_color'] ) );
			$cy += 84;
		} else {
			$cy += 42;
		}

		self::draw_wrapped_centered_text( $canvas, $title, $w / 2, $cy, $card_w - 90, self::font_path( $d['title_font'] ), $d['title_size'], $d['title_color'], 1.05, 3 );

		if ( '' !== $brand ) {
			self::draw_domain_pill( $canvas, strtolower( $brand ), $w / 2, $h - 108, $d['card_bg'], $d['footer_text_color'], 8 );
		}
	}

	/**
	 * Layout 12: Clean Hero Photo + Top/Bottom Headline Band + Circular Dashed Corner Stamp
	 * (Inspired by "10 Crochet Hooded Cape Free Patterns")
	 */
	private static function render_layout_sticker_corner_circle( $canvas, $photo, $d, $title, $brand, $accent, $resolve ) {
		$w = self::WIDTH;
		$h = self::HEIGHT;
		$band_h = ! empty( $d['subtitle_text'] ) ? 410 : 340;

		if ( 'bottom' === $d['title_position'] ) {
			$photo_y = 0;
			$photo_h = $h - $band_h;
			$band_y  = $photo_h;
		} else {
			$band_y  = 0;
			$photo_y = $band_h;
			$photo_h = $h - $band_h;
		}

		if ( $photo ) {
			self::draw_cover_photo_rounded( $canvas, $photo, 0, $photo_y, $w, $photo_h, 0 );
		}

		$band_hex = $resolve( $d['band_color'] );
		self::fill_rounded_rect_alpha( $canvas, 0, $band_y, $w, $band_h, 0, $band_hex, self::pct_to_gd_alpha( $d['band_opacity'] ) );

		$ty = $band_y + ( ! empty( $d['subtitle_text'] ) ? 112 : 148 );
		$end_y = self::draw_wrapped_centered_text( $canvas, $title, $w / 2, $ty, $w - 110, self::font_path( $d['title_font'] ), min( $d['title_size'], 60 ), $d['title_color'], 1.06, 3 );

		if ( ! empty( $d['subtitle_text'] ) ) {
			$sub_y = min( $band_y + $band_h - 38, $end_y + 56 );
			self::draw_centered_text( $canvas, self::strip_unsupported_chars( $d['subtitle_text'] ), $w / 2, $sub_y, self::font_path( $d['subtitle_font'] ), 30, $resolve( $d['subtitle_color'] ) );
		}

		// Circular corner stamp badge ("FREE PATTERN / LINK ON PIN")
		if ( ! empty( $d['stamp_show'] ) ) {
			$cx = $w - 190;
			$cy = ( 'bottom' === $d['title_position'] ) ? ( $photo_y + $photo_h - 190 ) : ( $h - 195 );
			self::draw_circle_sticker(
				$canvas,
				$cx,
				$cy,
				142,
				$d['card_bg'],
				$resolve( $d['border_color'] ),
				$accent,
				strtoupper( self::strip_unsupported_chars( $d['stamp_label'] ?: 'FREE' ) ),
				strtoupper( self::strip_unsupported_chars( $d['stamp_value'] ?: 'PATTERN' ) ),
				strtoupper( self::strip_unsupported_chars( $d['sticker_text'] ?: 'LINK ON PIN' ) )
			);
		}

		if ( '' !== $brand ) {
			$bx = ! empty( $d['stamp_show'] ) ? 230 : ( $w / 2 );
			$by = ( 'bottom' === $d['title_position'] ) ? 76 : ( $h - 76 );
			self::draw_domain_pill( $canvas, strtolower( $brand ), $bx, $by, '#1E1B18', '#FFFFFF', 40 );
		}
	}

	/* ---- Extra GD Quality Helpers ---- */

	private static function pct_to_gd_alpha( $pct ) {
		$pct = max( 0, min( 100, (int) $pct ) );
		return (int) round( ( 100 - $pct ) * 1.27 );
	}

	private static function opacity_to_gd_alpha( $pct ) {
		return self::pct_to_gd_alpha( $pct );
	}

	private static function fill_vertical_gradient_alpha( $canvas, $x, $y, $w, $h, $hex, $alpha_top, $alpha_bot ) {
		if ( $h <= 0 || $w <= 0 ) {
			return;
		}
		list( $cr, $cg, $cb ) = self::hex_to_rgb( $hex );
		$steps = max( 1, (int) $h );
		imagealphablending( $canvas, true );
		for ( $i = 0; $i < $steps; $i++ ) {
			$t = ( $steps > 1 ) ? ( $i / ( $steps - 1 ) ) : 0;
			$a = (int) max( 0, min( 127, round( $alpha_top + ( $alpha_bot - $alpha_top ) * $t ) ) );
			if ( $a >= 127 ) {
				continue;
			}
			$col = imagecolorallocatealpha( $canvas, $cr, $cg, $cb, $a );
			imageline( $canvas, (int) $x, (int) ( $y + $i ), (int) ( $x + $w - 1 ), (int) ( $y + $i ), $col );
		}
	}

	private static function draw_cover_photo_zoomed( $canvas, $photo, $dx, $dy, $dw, $dh, $zoom = 1.35, $focus_y = 0.55 ) {
		$sw = imagesx( $photo );
		$sh = imagesy( $photo );
		if ( $sw <= 0 || $sh <= 0 || $dw <= 0 || $dh <= 0 ) {
			return;
		}
		$zoom = max( 1.0, min( 2.2, (float) $zoom ) );
		$target_ratio = $dw / $dh;
		$src_ratio    = $sw / $sh;
		if ( $src_ratio > $target_ratio ) {
			$crop_h = $sh / $zoom;
			$crop_w = $crop_h * $target_ratio;
		} else {
			$crop_w = $sw / $zoom;
			$crop_h = $crop_w / $target_ratio;
		}
		$crop_w = (int) max( 10, min( $sw, round( $crop_w ) ) );
		$crop_h = (int) max( 10, min( $sh, round( $crop_h ) ) );
		$sx = (int) max( 0, min( $sw - $crop_w, round( ( $sw - $crop_w ) / 2 ) ) );
		$sy = (int) max( 0, min( $sh - $crop_h, round( ( $sh - $crop_h ) * $focus_y ) ) );
		imagecopyresampled( $canvas, $photo, (int) $dx, (int) $dy, $sx, $sy, (int) $dw, (int) $dh, $crop_w, $crop_h );
	}

	private static function draw_domain_pill( $canvas, $text, $cx, $cy, $bg_hex, $fg_hex, $alpha = 20 ) {
		$font_file = self::font_path( 'jakarta' );
		$size = 24;
		$m = self::measure_pill( $text, 'jakarta', $size, 32, 13 );
		$x = (int) ( $cx - $m['w'] / 2 );
		$y = (int) ( $cy - $m['h'] / 2 );
		self::fill_rounded_rect_alpha( $canvas, $x, $y, $m['w'], $m['h'], (int) ( $m['h'] / 2 ), $bg_hex, $alpha );
		imagettftext( $canvas, $size, 0, $x + 32, (int) round( $y + 13 + $m['th'] - 2 ), self::alloc_hex( $canvas, $fg_hex ), $font_file, $text );
	}

	private static function draw_torn_paper_card( $canvas, $x, $y, $w, $h, $hex, $alpha = 4 ) {
		$pts = array();
		$seed = 13;
		$step = 28;
		// Top jagged edge
		for ( $px = 0; $px <= $w; $px += $step ) {
			$jitter = ( ( ( $px * 7 + $seed ) % 15 ) - 7 );
			$pts[] = (int) ( $x + $px );
			$pts[] = (int) ( $y + $jitter );
		}
		// Right jagged edge
		for ( $py = $step; $py <= $h; $py += $step ) {
			$jitter = ( ( ( $py * 11 + $seed ) % 13 ) - 6 );
			$pts[] = (int) ( $x + $w + $jitter );
			$pts[] = (int) ( $y + $py );
		}
		// Bottom jagged edge
		for ( $px = $w - $step; $px >= 0; $px -= $step ) {
			$jitter = ( ( ( $px * 13 + $seed ) % 17 ) - 8 );
			$pts[] = (int) ( $x + $px );
			$pts[] = (int) ( $y + $h + $jitter );
		}
		// Left jagged edge
		for ( $py = $h - $step; $py >= $step; $py -= $step ) {
			$jitter = ( ( ( $py * 9 + $seed ) % 13 ) - 6 );
			$pts[] = (int) ( $x + $jitter );
			$pts[] = (int) ( $y + $py );
		}
		// Soft drop shadow polygon
		$shadow_pts = array();
		for ( $i = 0; $i < count( $pts ); $i += 2 ) {
			$shadow_pts[] = $pts[ $i ] + 6;
			$shadow_pts[] = $pts[ $i + 1 ] + 10;
		}
		list( $sr, $sg, $sb ) = array( 0, 0, 0 );
		$sh_col = imagecolorallocatealpha( $canvas, $sr, $sg, $sb, 102 );
		imagealphablending( $canvas, true );
		imagefilledpolygon( $canvas, $shadow_pts, $sh_col );

		list( $cr, $cg, $cb ) = self::hex_to_rgb( $hex );
		$col = imagecolorallocatealpha( $canvas, $cr, $cg, $cb, $alpha );
		imagefilledpolygon( $canvas, $pts, $col );
	}

	private static function draw_circle_sticker( $canvas, $cx, $cy, $r, $bg_hex, $ring_hex, $accent_hex, $line1, $line2, $line3 ) {
		// Soft drop shadow
		list( $sr, $sg, $sb ) = array( 0, 0, 0 );
		$sh = imagecolorallocatealpha( $canvas, $sr, $sg, $sb, 104 );
		imagealphablending( $canvas, true );
		imagefilledellipse( $canvas, (int) ( $cx + 5 ), (int) ( $cy + 8 ), $r * 2 + 4, $r * 2 + 4, $sh );

		// Solid sticker circle
		imagefilledellipse( $canvas, (int) $cx, (int) $cy, $r * 2, $r * 2, self::alloc_hex( $canvas, $bg_hex ) );

		// Dashed inner circle ring
		$ring_col = self::alloc_hex( $canvas, $ring_hex );
		$inner_r  = $r - 14;
		for ( $deg = 0; $deg < 360; $deg += 12 ) {
			imagearc( $canvas, (int) $cx, (int) $cy, $inner_r * 2, $inner_r * 2, $deg, $deg + 6, $ring_col );
			imagearc( $canvas, (int) $cx, (int) $cy, $inner_r * 2 - 2, $inner_r * 2 - 2, $deg, $deg + 6, $ring_col );
		}

		// Stacked crisp typography
		self::draw_centered_text( $canvas, $line1, $cx, $cy - 34, self::font_path( 'montserrat' ), 26, $ring_hex );
		self::draw_centered_text( $canvas, $line2, $cx, $cy + 6, self::font_path( 'montserrat' ), 28, $ring_hex );
		// Small divider bar
		self::fill_rounded_rect_alpha( $canvas, $cx - 56, $cy + 20, 112, 3, 2, $accent_hex, 0 );
		self::draw_centered_text( $canvas, $line3, $cx, $cy + 58, self::font_path( 'jakarta' ), 22, $accent_hex );
	}

	private static function draw_wrapped_centered_text_shadow( $canvas, $text, $cx, $start_y, $max_width, $font_file, $size, $hex, $line_height = 1.12, $max_lines = 4, $with_shadow = true ) {
		if ( '' === trim( $text ) ) {
			return $start_y;
		}
		$words = preg_split( '/\s+/', trim( $text ) );
		while ( $size > 38 ) {
			$lines = self::wrap_lines( $words, $font_file, $size, $max_width );
			if ( count( $lines ) <= $max_lines ) {
				break;
			}
			$size -= 4;
		}
		$lines = array_slice( self::wrap_lines( $words, $font_file, $size, $max_width ), 0, $max_lines );
		$step  = (int) round( $size * $line_height * 1.25 );
		$y     = $start_y;
		foreach ( $lines as $line ) {
			if ( $with_shadow ) {
				$sh_col = imagecolorallocatealpha( $canvas, 0, 0, 0, 92 );
				$bbox   = imagettfbbox( $size, 0, $font_file, $line );
				$tw     = $bbox[2] - $bbox[0];
				$tx     = (int) round( $cx - ( $tw / 2 ) - $bbox[0] );
				imagettftext( $canvas, $size, 0, $tx + 2, (int) round( $y ) + 3, $sh_col, $font_file, $line );
				imagettftext( $canvas, $size, 0, $tx + 4, (int) round( $y ) + 6, imagecolorallocatealpha( $canvas, 0, 0, 0, 108 ), $font_file, $line );
			}
			self::draw_centered_text( $canvas, $line, $cx, $y, $font_file, $size, $hex );
			$y += $step;
		}
		return $y - $step + (int) round( $size * 0.25 );
	}

	private static function load_source_image( $source ) {
		if ( empty( $source ) ) {
			return null;
		}
		$bytes = '';
		$upload_dir   = wp_upload_dir();
		$allowed_dirs = array_filter( array( realpath( $upload_dir['basedir'] ?? '' ), realpath( get_template_directory() ) ) );
		$real_source  = realpath( $source );
		$is_safe_file = false;
		if ( $real_source && is_file( $real_source ) ) {
			foreach ( $allowed_dirs as $base_dir ) {
				if ( 0 === strpos( $real_source, rtrim( $base_dir, DIRECTORY_SEPARATOR ) . DIRECTORY_SEPARATOR ) ) {
					$is_safe_file = true;
					break;
				}
			}
		}
		if ( $is_safe_file ) {
			$bytes = @file_get_contents( $real_source );
		} else {
			// Check if URL maps directly to local wp-content/uploads path (zero HTTP roundtrip!)
			if ( ! empty( $upload_dir['baseurl'] ) && 0 === strpos( $source, $upload_dir['baseurl'] ) ) {
				$local_path = realpath( str_replace( $upload_dir['baseurl'], $upload_dir['basedir'], $source ) );
				$base_up    = realpath( $upload_dir['basedir'] );
				if ( $local_path && $base_up && is_file( $local_path ) && 0 === strpos( $local_path, rtrim( $base_up, DIRECTORY_SEPARATOR ) . DIRECTORY_SEPARATOR ) ) {
					$bytes = @file_get_contents( $local_path );
				}
			}
			if ( empty( $bytes ) ) {
				$parsed = wp_parse_url( $source );
				$scheme = strtolower( $parsed['scheme'] ?? '' );
				if ( in_array( $scheme, array( 'http', 'https' ), true ) && function_exists( 'wp_http_validate_url' ) && wp_http_validate_url( $source ) ) {
					$res = wp_safe_remote_get( $source, array( 'timeout' => 15, 'sslverify' => true ) );
					if ( ! is_wp_error( $res ) && 200 === wp_remote_retrieve_response_code( $res ) ) {
						$bytes = wp_remote_retrieve_body( $res );
					}
				}
			}
		}

		if ( empty( $bytes ) ) {
			return null;
		}
		$img = @imagecreatefromstring( $bytes );
		return $img ?: null;
	}

	private static function draw_cover_photo_rounded( $canvas, $photo, $dx, $dy, $dw, $dh, $radius ) {
		$sw = imagesx( $photo );
		$sh = imagesy( $photo );
		if ( $sw <= 0 || $sh <= 0 || $dw <= 0 || $dh <= 0 ) {
			return;
		}

		// Center-crop ("object-fit: cover")
		$target_ratio = $dw / $dh;
		$src_ratio    = $sw / $sh;

		if ( $src_ratio > $target_ratio ) {
			$crop_h = $sh;
			$crop_w = (int) round( $sh * $target_ratio );
			$sx     = (int) round( ( $sw - $crop_w ) / 2 );
			$sy     = 0;
		} else {
			$crop_w = $sw;
			$crop_h = (int) round( $sw / $target_ratio );
			$sx     = 0;
			$sy     = (int) round( ( $sh - $crop_h ) / 2 );
		}

		if ( $radius <= 0 ) {
			imagecopyresampled( $canvas, $photo, $dx, $dy, $sx, $sy, $dw, $dh, $crop_w, $crop_h );
			return;
		}

		// Render cropped photo into a temporary buffer and apply smooth rounded-corner mask
		$tmp = imagecreatetruecolor( $dw, $dh );
		imagealphablending( $tmp, false );
		imagesavealpha( $tmp, true );
		imagecopyresampled( $tmp, $photo, 0, 0, $sx, $sy, $dw, $dh, $crop_w, $crop_h );

		$r = min( $radius, (int) ( $dw / 2 ), (int) ( $dh / 2 ) );
		$r2 = $r * $r;
		for ( $y = 0; $y < $r; $y++ ) {
			for ( $x = 0; $x < $r; $x++ ) {
				$cx = $r - $x - 0.5;
				$cy = $r - $y - 0.5;
				if ( ( $cx * $cx + $cy * $cy ) > $r2 ) {
					$corners = array(
						array( $x, $y ),
						array( $dw - 1 - $x, $y ),
						array( $x, $dh - 1 - $y ),
						array( $dw - 1 - $x, $dh - 1 - $y ),
					);
					foreach ( $corners as $pt ) {
						$rgb   = imagecolorat( $tmp, $pt[0], $pt[1] );
						$trans = imagecolorallocatealpha( $tmp, ( $rgb >> 16 ) & 0xFF, ( $rgb >> 8 ) & 0xFF, $rgb & 0xFF, 127 );
						imagesetpixel( $tmp, $pt[0], $pt[1], $trans );
					}
				}
			}
		}

		imagealphablending( $canvas, true );
		imagecopy( $canvas, $tmp, $dx, $dy, 0, 0, $dw, $dh );
		imagedestroy( $tmp );
	}

	private static function draw_tilted_polaroid_photo( $canvas, $photo, $fx, $fy, $fw, $fh, $card_bg, $radius, $angle, $accent ) {
		$pad  = 28;
		$card = imagecreatetruecolor( $fw, $fh );
		imagealphablending( $card, true );
		imagesavealpha( $card, true );
		$transparent = imagecolorallocatealpha( $card, 0, 0, 0, 127 );
		imagefill( $card, 0, 0, $transparent );

		self::fill_rounded_rect( $card, 0, 0, $fw, $fh, 30, $card_bg );
		if ( $photo ) {
			self::draw_cover_photo_rounded( $card, $photo, $pad, $pad, $fw - ( $pad * 2 ), $fh - ( $pad * 2 ) - 24, $radius );
		}

		$rotated = imagerotate( $card, $angle, $transparent );
		imagedestroy( $card );

		$rw = imagesx( $rotated );
		$rh = imagesy( $rotated );
		$rx = $fx - (int) ( ( $rw - $fw ) / 2 );
		$ry = $fy - (int) ( ( $rh - $fh ) / 2 );

		imagecopy( $canvas, $rotated, $rx, $ry, 0, 0, $rw, $rh );
		imagedestroy( $rotated );
	}

	private static function draw_washi_tape( $canvas, $x, $y, $w, $h, $hex ) {
		self::fill_rounded_rect_alpha( $canvas, $x, $y, $w, $h, 6, $hex, 45 );
	}

	private static function draw_star_row( $canvas, $cx, $cy, $count, $size, $hex ) {
		$gap     = $size * 2.6;
		$start_x = $cx - ( ( $count - 1 ) * $gap ) / 2;
		$color   = self::alloc_hex( $canvas, $hex );
		for ( $i = 0; $i < $count; $i++ ) {
			$sx  = $start_x + ( $i * $gap );
			$pts = array();
			for ( $p = 0; $p < 10; $p++ ) {
				$r     = ( 0 === $p % 2 ) ? $size : ( $size * 0.45 );
				$theta = deg2rad( -90 + ( $p * 36 ) );
				$pts[] = (int) round( $sx + cos( $theta ) * $r );
				$pts[] = (int) round( $cy + sin( $theta ) * $r );
			}
			imagefilledpolygon( $canvas, $pts, $color );
		}
	}

	private static function fill_vertical_gradient( $canvas, $x, $y, $w, $h, $hex1, $hex2 ) {
		list( $r1, $g1, $b1 ) = self::hex_to_rgb( $hex1 );
		list( $r2, $g2, $b2 ) = self::hex_to_rgb( $hex2 );
		if ( $r1 === $r2 && $g1 === $g2 && $b1 === $b2 ) {
			self::fill_rect( $canvas, $x, $y, $w, $h, $hex1 );
			return;
		}
		for ( $i = 0; $i < $h; $i++ ) {
			$t = $h > 1 ? ( $i / ( $h - 1 ) ) : 0;
			$r = (int) round( $r1 + ( $r2 - $r1 ) * $t );
			$g = (int) round( $g1 + ( $g2 - $g1 ) * $t );
			$b = (int) round( $b1 + ( $b2 - $b1 ) * $t );
			$col = imagecolorallocate( $canvas, $r, $g, $b );
			imageline( $canvas, $x, $y + $i, $x + $w, $y + $i, $col );
		}
	}

	private static function draw_gradient_overlay( $canvas, $x, $y, $w, $h, $hex, $top_pct, $bot_pct ) {
		list( $r, $g, $b ) = self::hex_to_rgb( $hex );
		for ( $i = 0; $i < $h; $i++ ) {
			$t       = $h > 1 ? ( $i / ( $h - 1 ) ) : 0;
			$opacity = $top_pct + ( $bot_pct - $top_pct ) * $t;
			if ( $opacity <= 0.5 ) {
				continue;
			}
			$alpha = max( 0, min( 127, (int) round( 127 - ( 127 * ( $opacity / 100 ) ) ) ) );
			$col   = imagecolorallocatealpha( $canvas, $r, $g, $b, $alpha );
			imageline( $canvas, $x, $y + $i, $x + $w, $y + $i, $col );
		}
	}

	private static function fill_rect( $canvas, $x, $y, $w, $h, $hex ) {
		imagefilledrectangle( $canvas, (int) $x, (int) $y, (int) ( $x + $w ), (int) ( $y + $h ), self::alloc_hex( $canvas, $hex ) );
	}

	private static function fill_rounded_rect( $canvas, $x, $y, $w, $h, $r, $hex ) {
		self::fill_rounded_rect_alpha( $canvas, $x, $y, $w, $h, $r, $hex, 0 );
	}

	private static function fill_rounded_rect_alpha( $canvas, $x, $y, $w, $h, $r, $hex, $alpha ) {
		list( $cr, $cg, $cb ) = self::hex_to_rgb( $hex );
		$x     = (int) round( $x );
		$y     = (int) round( $y );
		$w     = (int) round( $w );
		$h     = (int) round( $h );
		$r     = (int) min( $r, floor( $w / 2 ), floor( $h / 2 ) );
		$alpha = max( 0, min( 127, (int) $alpha ) );

		if ( 0 === $alpha ) {
			$col = imagecolorallocate( $canvas, $cr, $cg, $cb );
			if ( $r <= 0 ) {
				imagefilledrectangle( $canvas, $x, $y, $x + $w, $y + $h, $col );
				return;
			}
			imagefilledrectangle( $canvas, $x + $r, $y, $x + $w - $r, $y + $h, $col );
			imagefilledrectangle( $canvas, $x, $y + $r, $x + $r, $y + $h - $r, $col );
			imagefilledrectangle( $canvas, $x + $w - $r, $y + $r, $x + $w, $y + $h - $r, $col );
			$d = $r * 2;
			imagefilledellipse( $canvas, $x + $r, $y + $r, $d, $d, $col );
			imagefilledellipse( $canvas, $x + $w - $r, $y + $r, $d, $d, $col );
			imagefilledellipse( $canvas, $x + $r, $y + $h - $r, $d, $d, $col );
			imagefilledellipse( $canvas, $x + $w - $r, $y + $h - $r, $d, $d, $col );
			return;
		}

		// Render into offscreen buffer with blending OFF so overlapping corner ellipses never double-blend opacity
		$buf = imagecreatetruecolor( $w + 1, $h + 1 );
		imagealphablending( $buf, false );
		imagesavealpha( $buf, true );
		$trans = imagecolorallocatealpha( $buf, 0, 0, 0, 127 );
		imagefill( $buf, 0, 0, $trans );

		$col = imagecolorallocatealpha( $buf, $cr, $cg, $cb, $alpha );
		if ( $r <= 0 ) {
			imagefilledrectangle( $buf, 0, 0, $w, $h, $col );
		} else {
			imagefilledrectangle( $buf, $r, 0, $w - $r, $h, $col );
			imagefilledrectangle( $buf, 0, $r, $r, $h - $r, $col );
			imagefilledrectangle( $buf, $w - $r, $r, $w, $h - $r, $col );
			$d = $r * 2;
			imagefilledellipse( $buf, $r, $r, $d, $d, $col );
			imagefilledellipse( $buf, $w - $r, $r, $d, $d, $col );
			imagefilledellipse( $buf, $r, $h - $r, $d, $d, $col );
			imagefilledellipse( $buf, $w - $r, $h - $r, $d, $d, $col );
		}

		imagealphablending( $canvas, true );
		imagecopy( $canvas, $buf, $x, $y, 0, 0, $w + 1, $h + 1 );
		imagedestroy( $buf );
	}

	private static function stroke_rounded_rect( $canvas, $x, $y, $w, $h, $r, $hex, $thickness = 2 ) {
		$col = self::alloc_hex( $canvas, $hex );
		for ( $i = 0; $i < $thickness; $i++ ) {
			$xi = (int) ( $x + $i );
			$yi = (int) ( $y + $i );
			$wi = (int) ( $w - 2 * $i );
			$hi = (int) ( $h - 2 * $i );
			$ri = max( 0, (int) ( $r - $i ) );

			imageline( $canvas, $xi + $ri, $yi, $xi + $wi - $ri, $yi, $col );
			imageline( $canvas, $xi + $ri, $yi + $hi, $xi + $wi - $ri, $yi + $hi, $col );
			imageline( $canvas, $xi, $yi + $ri, $xi, $yi + $hi - $ri, $col );
			imageline( $canvas, $xi + $wi, $yi + $ri, $xi + $wi, $yi + $hi - $ri, $col );

			if ( $ri > 0 ) {
				imagearc( $canvas, $xi + $ri, $yi + $ri, $ri * 2, $ri * 2, 180, 270, $col );
				imagearc( $canvas, $xi + $wi - $ri, $yi + $ri, $ri * 2, $ri * 2, 270, 360, $col );
				imagearc( $canvas, $xi + $ri, $yi + $hi - $ri, $ri * 2, $ri * 2, 90, 180, $col );
				imagearc( $canvas, $xi + $wi - $ri, $yi + $hi - $ri, $ri * 2, $ri * 2, 0, 90, $col );
			}
		}
	}

	private static function draw_dashed_line( $canvas, $x1, $y1, $x2, $y2, $hex, $thickness = 2 ) {
		$col = self::alloc_hex( $canvas, $hex );
		for ( $x = $x1; $x < $x2; $x += 22 ) {
			imagefilledrectangle( $canvas, (int) $x, (int) $y1, (int) min( $x + 12, $x2 ), (int) ( $y1 + $thickness ), $col );
		}
	}

	private static function measure_pill( $text, $font_key, $font_size, $pad_x, $pad_y ) {
		$bbox = imagettfbbox( $font_size, 0, self::font_path( $font_key ), $text );
		$tw   = abs( $bbox[2] - $bbox[0] );
		$th   = abs( $bbox[7] - $bbox[1] );
		return array(
			'w'  => (int) ( $tw + ( $pad_x * 2 ) ),
			'h'  => (int) ( $th + ( $pad_y * 2 ) ),
			'tw' => $tw,
			'th' => $th,
		);
	}

	private static function draw_pill( $canvas, $x, $y, $text, $font_key, $font_size, $bg_hex, $fg_hex, $pad_x = 30, $pad_y = 14 ) {
		$m = self::measure_pill( $text, $font_key, $font_size, $pad_x, $pad_y );
		self::fill_rounded_rect( $canvas, $x, $y, $m['w'], $m['h'], (int) ( $m['h'] / 2 ), $bg_hex );
		$font_file = self::font_path( $font_key );
		$tx = (int) round( $x + $pad_x );
		$ty = (int) round( $y + $pad_y + $m['th'] - 2 );
		imagettftext( $canvas, $font_size, 0, $tx, $ty, self::alloc_hex( $canvas, $fg_hex ), $font_file, $text );
	}

	private static function draw_centered_text( $canvas, $text, $cx, $baseline_y, $font_file, $size, $hex ) {
		if ( '' === $text ) {
			return;
		}
		$bbox = imagettfbbox( $size, 0, $font_file, $text );
		$tw   = $bbox[2] - $bbox[0];
		$tx   = (int) round( $cx - ( $tw / 2 ) - $bbox[0] );
		imagettftext( $canvas, $size, 0, $tx, (int) round( $baseline_y ), self::alloc_hex( $canvas, $hex ), $font_file, $text );
	}

	private static function draw_wrapped_centered_text( $canvas, $text, $cx, $start_y, $max_width, $font_file, $size, $hex, $line_height = 1.15, $max_lines = 3 ) {
		if ( '' === trim( $text ) ) {
			return $start_y;
		}

		// Auto-shrink font slightly if single words exceed max_width
		$words = preg_split( '/\s+/', trim( $text ) );
		while ( $size > 38 ) {
			$lines = self::wrap_lines( $words, $font_file, $size, $max_width );
			if ( count( $lines ) <= $max_lines ) {
				break;
			}
			$size -= 4;
		}
		$lines = self::wrap_lines( $words, $font_file, $size, $max_width );
		if ( count( $lines ) > $max_lines ) {
			$lines = array_slice( $lines, 0, $max_lines );
		}

		$step = (int) round( $size * $line_height * 1.25 );
		$y    = $start_y;
		foreach ( $lines as $line ) {
			self::draw_centered_text( $canvas, $line, $cx, $y, $font_file, $size, $hex );
			$y += $step;
		}
		return $y - $step + (int) round( $size * 0.25 );
	}

	private static function wrap_lines( $words, $font_file, $size, $max_width ) {
		$lines   = array();
		$current = '';
		foreach ( $words as $word ) {
			$test = '' === $current ? $word : ( $current . ' ' . $word );
			$bbox = imagettfbbox( $size, 0, $font_file, $test );
			if ( ( $bbox[2] - $bbox[0] ) <= $max_width || '' === $current ) {
				$current = $test;
			} else {
				$lines[] = $current;
				$current = $word;
			}
		}
		if ( '' !== $current ) {
			$lines[] = $current;
		}
		return $lines;
	}

	private static function font_path( $key ) {
		$fonts = self::get_available_fonts();
		if ( isset( $fonts[ $key ]['file'] ) && file_exists( $fonts[ $key ]['file'] ) ) {
			return $fonts[ $key ]['file'];
		}
		foreach ( $fonts as $f ) {
			if ( file_exists( $f['file'] ) ) {
				return $f['file'];
			}
		}
		return '';
	}

	private static function strip_unsupported_chars( $text ) {
		// Replace common arrows/emojis with safe ASCII/Latin equivalents so FreeType never prints tofu boxes
		$text = str_replace( array( '→', '👉', '✨', '🧶', '★' ), array( '', '', '', '', '' ), (string) $text );
		$text = preg_replace( '/[\x{10000}-\x{10FFFF}]/u', '', $text );
		return trim( preg_replace( '/\s+/', ' ', $text ) );
	}

	private static function clean_hex( $hex, $fallback = '#000000' ) {
		$h = trim( (string) $hex );
		if ( preg_match( '/^#[0-9a-fA-F]{6}$/', $h ) ) {
			return strtoupper( $h );
		}
		return $fallback;
	}

	private static function clean_color_or_rotation( $val, $fallback = 'ROTATION' ) {
		if ( 'ROTATION' === strtoupper( trim( (string) $val ) ) ) {
			return 'ROTATION';
		}
		return self::clean_hex( $val, $fallback );
	}

	private static function hex_to_rgb( $hex ) {
		$h = ltrim( self::clean_hex( $hex, '#000000' ), '#' );
		return array(
			hexdec( substr( $h, 0, 2 ) ),
			hexdec( substr( $h, 2, 2 ) ),
			hexdec( substr( $h, 4, 2 ) ),
		);
	}

	private static function alloc_hex( $canvas, $hex ) {
		list( $r, $g, $b ) = self::hex_to_rgb( $hex );
		return imagecolorallocate( $canvas, $r, $g, $b );
	}
}
