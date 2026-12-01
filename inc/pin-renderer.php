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
	 * Sanitize one visual design array against defaults
	 */
	public static function sanitize_design( $raw, $fallback_id = 1 ) {
		$defaults = self::get_default_visual_designs()[0];
		$allowed_layouts = array( 'editorial_polaroid', 'full_bleed_glass', 'bold_split_banner', 'scrapbook_tilt', 'minimal_magazine' );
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
		$d['decor_style']    = in_array( $raw['decor_style'] ?? '', $allowed_decor, true ) ? $raw['decor_style'] : 'tape';
		$d['footer_text_color'] = self::clean_hex( $raw['footer_text_color'] ?? '#2E2623', '#2E2623' );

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

	private static function load_source_image( $source ) {
		if ( empty( $source ) ) {
			return null;
		}
		$bytes = '';
		if ( file_exists( $source ) ) {
			$bytes = @file_get_contents( $source );
		} else {
			// Check if URL maps directly to local wp-content/uploads path (zero HTTP roundtrip!)
			$upload_dir = wp_upload_dir();
			if ( ! empty( $upload_dir['baseurl'] ) && 0 === strpos( $source, $upload_dir['baseurl'] ) ) {
				$local_path = str_replace( $upload_dir['baseurl'], $upload_dir['basedir'], $source );
				if ( file_exists( $local_path ) ) {
					$bytes = @file_get_contents( $local_path );
				}
			}
			if ( empty( $bytes ) ) {
				$res = wp_remote_get( $source, array( 'timeout' => 15, 'sslverify' => false ) );
				if ( ! is_wp_error( $res ) && 200 === wp_remote_retrieve_response_code( $res ) ) {
					$bytes = wp_remote_retrieve_body( $res );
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
