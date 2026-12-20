<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * YSF Blog functions and definitions
 *
 * @package YSF_Blog
 */

if ( ! defined( 'YSF_BLOG_VERSION' ) ) {
	define( 'YSF_BLOG_VERSION', '11.5.0' );
}

/**
 * Setup theme defaults and registers support for various WordPress features.
 */
function ysf_blog_setup() {
	// Make theme available for translation.
	load_theme_textdomain( 'ysf-blog', get_template_directory() . '/languages' );

	// Add default posts and comments RSS feed links to head.
	add_theme_support( 'automatic-feed-links' );

	// Let WordPress manage the document title.
	add_theme_support( 'title-tag' );

	// Prevent duplicate <link rel="canonical"> alongside ysf_seo_meta_tags().
	remove_action( 'wp_head', 'rel_canonical' );

	// Enable support for Post Thumbnails on posts and pages.
	add_theme_support( 'post-thumbnails' );

	// Add custom image sizes for food blog templates
	add_image_size( 'ysf-hero', 1200, 675, true );
	add_image_size( 'ysf-grid', 600, 450, true );
	add_image_size( 'ysf-square', 600, 600, true );
	add_image_size( 'ysf-card', 360, 360, true ); // Mobile & desktop card thumbnail
	add_image_size( 'ysf-thumb', 150, 150, true );
	add_image_size( 'ysf-pinterest', 1000, 1500, true ); // Pinterest optimal 2:3 ratio

	// Register Navigation Menus
	register_nav_menus( array(
		'primary' => esc_html__( 'Primary Menu', 'ysf-blog' ),
		'topbar'  => esc_html__( 'Top Bar Menu', 'ysf-blog' ),
		'footer'  => esc_html__( 'Footer Menu', 'ysf-blog' ),
	) );

	// Switch default core markup to output valid HTML5.
	add_theme_support( 'html5', array(
		'search-form',
		'comment-form',
		'comment-list',
		'gallery',
		'caption',
		'style',
		'script',
	) );

	// Add support for Custom Logo.
	add_theme_support( 'custom-logo', array(
		'height'      => 120,
		'width'       => 400,
		'flex-height' => true,
		'flex-width'  => true,
	) );

	// Add theme support for selective refresh for widgets.
	add_theme_support( 'customize-selective-refresh-widgets' );

	// Add support for Gutenberg wide images & responsive embeds
	add_theme_support( 'align-wide' );
	add_theme_support( 'responsive-embeds' );
}
add_action( 'after_setup_theme', 'ysf_blog_setup' );

/**
 * Custom WordPress Widget: YSF About Author Box
 */
class YSF_About_Author_Widget extends WP_Widget {

	public function __construct() {
		parent::__construct(
			'ysf_about_author_widget',
			__( 'YSF About Author Box', 'ysf-blog' ),
			array( 'description' => __( 'Displays an elegant Author Card with profile picture, bio text, and action button.', 'ysf-blog' ) )
		);
	}

	public function widget( $args, $instance ) {
		echo $args['before_widget'];
		$author_prof = function_exists( 'ysf_get_author_profile' ) ? ysf_get_author_profile() : array();
		$title       = ! empty( $instance['title'] ) ? $instance['title'] : ( ! empty( $author_prof['sidebar_title'] ) ? $author_prof['sidebar_title'] : 'Welcome!' );
		$bio         = ! empty( $instance['bio'] ) ? $instance['bio'] : ( ! empty( $author_prof['sidebar_bio'] ) ? $author_prof['sidebar_bio'] : '' );
		$img         = ! empty( $instance['img'] ) ? $instance['img'] : ( ! empty( $author_prof['img'] ) ? $author_prof['img'] : '' );
		if ( empty( $img ) || false !== strpos( $img, 'portrait.jpg' ) || false !== strpos( $img, 'portrait.webp' ) ) {
			$img = get_template_directory_uri() . '/assets/images/portrait-avatar.jpg?ver=3.1';
		}
		$btn_text = ! empty( $instance['btn_text'] ) ? $instance['btn_text'] : get_theme_mod( 'ysf_welcome_btn_text', 'READ MY STORY →' );
		$btn_url  = ! empty( $instance['btn_url'] ) ? $instance['btn_url'] : get_theme_mod( 'ysf_welcome_btn_url', '/about-us/' );
		if ( empty( $btn_url ) || '/ueber-mich/' === $btn_url || '/ueber-uns/' === $btn_url ) {
			$btn_url = '/about-us/';
		}
		?>
		<div class="sidebar-author-widget">
			<div class="sidebar-author__avatar-wrap">
				<img src="<?php echo esc_url( $img ); ?>" alt="<?php echo esc_attr( $title ); ?>" class="sidebar-author__avatar" width="130" height="130" loading="lazy" decoding="async" />
			</div>

			<div class="sidebar-author__box">
				<p class="sidebar-author__bio"><strong><?php echo esc_html( $title ); ?></strong> <?php echo esc_html( $bio ); ?></p>
			</div>

			<div class="sidebar-author__action">
				<a href="<?php echo esc_url( home_url( $btn_url ) ); ?>" class="btn btn--outline btn--small sidebar-author__btn">
					<?php echo esc_html( $btn_text ); ?>
				</a>
			</div>
		</div>
		<?php
		echo $args['after_widget'];
	}

	public function form( $instance ) {
		$title    = ! empty( $instance['title'] ) ? $instance['title'] : 'Welcome to YSF BLOG!';
		$bio      = ! empty( $instance['bio'] ) ? $instance['bio'] : 'Daily recipe inspiration and food ideas...';
		$img      = ! empty( $instance['img'] ) ? $instance['img'] : '';
		$btn_text = ! empty( $instance['btn_text'] ) ? $instance['btn_text'] : 'more About Me →';
		$btn_url  = ! empty( $instance['btn_url'] ) ? $instance['btn_url'] : '/about-us/';
		?>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>">Title / Greeting:</label>
			<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>" type="text" value="<?php echo esc_attr( $title ); ?>">
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'img' ) ); ?>">Profile Picture URL:</label>
			<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'img' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'img' ) ); ?>" type="text" value="<?php echo esc_attr( $img ); ?>" placeholder="https://...">
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'bio' ) ); ?>">Bio Text:</label>
			<textarea class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'bio' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'bio' ) ); ?>"><?php echo esc_textarea( $bio ); ?></textarea>
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'btn_text' ) ); ?>">Button Text:</label>
			<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'btn_text' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'btn_text' ) ); ?>" type="text" value="<?php echo esc_attr( $btn_text ); ?>">
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'btn_url' ) ); ?>">Button Link:</label>
			<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'btn_url' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'btn_url' ) ); ?>" type="text" value="<?php echo esc_attr( $btn_url ); ?>">
		</p>
		<?php
	}

	public function update( $new_instance, $old_instance ) {
		$instance             = array();
		$instance['title']    = ( ! empty( $new_instance['title'] ) ) ? sanitize_text_field( $new_instance['title'] ) : '';
		$instance['img']      = ( ! empty( $new_instance['img'] ) ) ? esc_url_raw( $new_instance['img'] ) : '';
		$instance['bio']      = ( ! empty( $new_instance['bio'] ) ) ? sanitize_textarea_field( $new_instance['bio'] ) : '';
		$instance['btn_text'] = ( ! empty( $new_instance['btn_text'] ) ) ? sanitize_text_field( $new_instance['btn_text'] ) : '';
		$instance['btn_url']  = ( ! empty( $new_instance['btn_url'] ) ) ? sanitize_text_field( $new_instance['btn_url'] ) : '';
		return $instance;
	}
}

/**
 * Register widget area and custom YSF Author Widget.
 */
function ysf_blog_widgets_init() {
	register_sidebar( array(
		'name'          => esc_html__( 'Main Sidebar', 'ysf-blog' ),
		'id'            => 'sidebar-main',
		'description'   => esc_html__( 'Main Sidebar for single posts and category pages.', 'ysf-blog' ),
		'before_widget' => '<section id="%1$s" class="widget %2$s">',
		'after_widget'  => '</section>',
		'before_title'  => '<h3 class="widget-title">',
		'after_title'   => '</h3>',
	) );

	register_sidebar( array(
		'name'          => esc_html__( 'Footer Column 1', 'ysf-blog' ),
		'id'            => 'footer-1',
		'before_widget' => '<div id="%1$s" class="footer-widget %2$s">',
		'after_widget'  => '</div>',
		'before_title'  => '<h3 class="footer__heading">',
		'after_title'   => '</h3>',
	) );

	register_widget( 'YSF_About_Author_Widget' );
}
add_action( 'widgets_init', 'ysf_blog_widgets_init' );

/**
 * Dynamic Google Fonts Loader
 */
function ysf_blog_fonts_url() {
	$heading_font = get_theme_mod( 'ysf_heading_font', 'Playfair Display' );
	$body_font    = get_theme_mod( 'ysf_body_font', 'Plus Jakarta Sans' );

	$fonts = array();
	$fonts[] = $heading_font . ':wght@600;700';
	if ( $body_font !== $heading_font ) {
		$fonts[] = $body_font . ':wght@400;500;600';
	}

	$families = array_map( function( $font ) {
		return str_replace( ' ', '+', $font );
	}, array_unique( $fonts ) );

	return 'https://fonts.googleapis.com/css2?family=' . implode( '&family=', $families ) . '&display=swap';
}

/**
 * Theme Multilingual Dictionary (Deutsch, English, Français, Italiano, Español)
 */
function ysf_get_i18n_strings( $lang = null ) {
	if ( null === $lang ) {
		$lang = get_theme_mod( 'ysf_theme_language', 'en' );
	}

	$translations = array(
		'de' => array(
			'home'                     => 'Startseite',
			'all_recipes'              => 'Alle Rezepte',
			'read_recipe'              => 'Zum Rezept',
			'read_more'                => 'Weiterlesen',
			'search'                   => 'Suchen',
			'search_placeholder'       => 'Search free patterns...',
			'search_results'           => 'Suchergebnisse für',
			'no_results'               => 'Keine Rezepte gefunden',
			'page_not_found'           => 'Seite nicht gefunden',
			'back_to_home'             => 'Zurück zur Startseite',
			'next'                     => 'Weiter →',
			'prev'                     => '← Zurück',
			'categories'               => 'Kategorien',
			'categories_title'         => 'Was möchtest du heute zaubern?',
			'hero_headline'            => 'EINFACH KOCHEN. BESSER GENIESSEN',
			'top_bar_text'             => 'Hol Dir Mein Kostenloses Rezept-EBook →',
			'cat_sweet_baking'         => 'Süßes & Backen',
			'cat_main_courses'         => 'Hauptgerichte',
			'cat_fresh_salads'         => 'Frische Salate',
			'cat_desserts_creams'      => 'Desserts & Cremes',
			'cat_soups_stews'          => 'Suppen & Eintöpfe',
			'cat_breakfast_brunch'     => 'Frühstück & Brunch',
			'cat1_title'               => 'ABENDESSEN',
			'cat2_title'               => 'FRÜHSTÜCK',
			'cat3_title'               => 'MITTAGESSEN',
			'cat4_title'               => 'NACHTISCH',
			'welcome_title'            => 'willkommen!',
			'welcome_p1'               => 'Hallo! Ich habe diesen Blog gegründet, weil Kochen für mich mehr ist als nur Alltag – es ist pure Freude. Schon seit meiner Kindheit begleitet mich die Liebe zu gutem Essen und zur kreativen Küche.',
			'welcome_p2'               => 'Hier findest du einfache, köstliche Rezepte für Frühstück, Mittagessen, Abendessen und süße Desserts – perfekt für jeden Tag und jeden Anlass. Mein Ziel ist es, dir zu zeigen, wie du mit Leichtigkeit Gerichte zauberst, die begeistern – ganz ohne Stress.',
			'welcome_btn'              => 'MEHR ERFAHREN →',
			'sec1_title'               => 'FRÜHSTÜCKIDEEN',
			'sec1_sub'                 => 'Leichte, köstliche Rezepte für einen perfekten Start in den Tag.',
			'sec1_more'                => 'Mehr Frühstück Rezepte →',
			'about_author_tag'         => 'ÜBER DIE AUTORIN',
			'author_role'              => 'Crochet Designer & Pattern Maker',
			'author_bio'               => 'Hallo! Ich habe diesen Blog gegründet, weil Kochen für mich pure Freude ist. Hier findest du einfache, köstliche Rezepte für jeden Tag!',
			'about_heading'            => 'Über mich',
			'about_bio_default'        => 'Ich bin leidenschaftliche Hobbyköchin, Food-Fotografin und Rezeptentwicklerin.',
			'about_btn'                => 'Mehr erfahren →',
			'footer_desc'              => 'Leckere Rezepte, wunderschöne Food-Fotografie und jede Menge Inspiration für deine Küche.',
			'footer_col1_title'        => 'REZEPTE',
			'footer_col2_title'        => 'ÜBER MICH',
			'footer_col3_title'        => 'KONTAKT',
			'footer_meet_emma'         => 'Lerne mich kennen',
			'footer_contact_form'      => 'Kontaktformular',
			'footer_privacy'           => 'Datenschutzerklärung',
			'footer_imprint'           => 'Impressum',
			'about_us'                 => 'Über uns',
			'privacy_policy'           => 'Datenschutzrichtlinie',
			'information'              => 'Informationen',
			'footer_popular_tags'      => 'Beliebte Tags',
			'tag_quick_recipes'        => 'Schnelle Rezepte',
			'tag_classic_dishes'       => 'Deutsche Klassiker',
			'tag_holiday_cakes'        => 'Festtags-Torten',
			'tag_healthy_food'         => 'Gesunde Küche',
			'all_rights_reserved'      => 'Alle Rechte vorbehalten.',
			'about_me'                 => 'Über mich',
			'contact'                  => 'Kontakt',
			'impressum'                => 'Impressum',
			'datenschutz'              => 'Datenschutz',
			'print_recipe'             => 'Rezept drucken',
			'prep_time'                => 'Vorbereitung',
			'cook_time'                => 'Zubereitungszeit',
			'total_time'               => 'Gesamtzeit',
			'servings'                 => 'Portionen',
			'ingredients'              => 'Zutaten',
			'instructions'             => 'Zubereitung',
			'notes'                    => 'Tipps & Hinweise',
			'nutrition'                => 'Nährwerte',
			'reviews'                  => 'Bewertungen',
			'rate_recipe'              => 'Bewerten Sie dieses Rezept',
			'save_on_pinterest'        => 'Auf Pinterest merken',
			'pin_hover_text'           => 'Save pin',
			'share_whatsapp'           => 'Auf WhatsApp teilen',
			'pin_banner_title'         => 'Gefällt dir dieses Rezept?',
			'pin_banner_desc'          => 'Speichere es auf deinem Pinterest-Board für später!',
			'load_more'                => 'Load More Patterns',
			'loading'                  => 'Loading more patterns...',
			'no_more'                  => 'All patterns loaded',
			'prev_recipe'              => 'Vorheriges Rezept',
			'next_recipe'              => 'Nächstes Rezept',
			'related_recipes'          => 'Ähnliche Rezepte',
			'popular_recipes'          => 'Beliebte Rezepte',
			'other_suggestions'        => 'Weitere Rezepte',
			'reading_time_label'       => 'Min. Lesezeit',
			'ad_label'                 => 'ANZEIGE',
			'contact_title'            => 'Kontakt',
			'contact_sub'              => 'Hast du Fragen, Anregungen oder möchtest zusammenarbeiten? Schreibe mir gerne eine Nachricht!',
			'your_name'                => 'Dein Name',
			'your_email'               => 'Deine E-Mail-Adresse',
			'subject'                  => 'Betreff',
			'your_message'             => 'Deine Nachricht',
			'send_message'             => 'Nachricht senden',
			'contact_success'          => 'Vielen Dank! Deine Nachricht wurde erfolgreich versendet.',
			'contact_error'            => 'Bitte fülle alle erforderlichen Felder korrekt aus.',
			'close'                    => 'Schließen',
			'explore_recipes'          => 'Rezepte entdecken',
			'jump_to_recipe'           => 'Springe zu Rezept',
			'pin_recipe'               => 'Pin Recipe',
			'tried_recipe'             => 'Hast du dieses Rezept ausprobiert?',
			'share_photo'              => 'Teile dein Foto auf Instagram oder Pinterest und markiere uns!',
		),
		'en' => array(
			'home'                     => 'Home',
			'all_recipes'              => 'All Recipes',
			'read_recipe'              => 'Read Recipe',
			'read_more'                => 'Read More',
			'search'                   => 'Search',
			'search_placeholder'       => 'Search recipes or ingredients...',
			'search_results'           => 'Search results for',
			'no_results'               => 'No recipes found',
			'page_not_found'           => 'Page Not Found',
			'back_to_home'             => 'Back to Home',
			'next'                     => 'Next →',
			'prev'                     => '← Previous',
			'categories'               => 'Categories',
			'categories_title'         => 'What would you like to cook today?',
			'hero_headline'            => 'EASY COOKING. BETTER ENJOYMENT',
			'top_bar_text'             => 'Get My Free Recipe E-Book →',
			'cat_sweet_baking'         => 'Sweets & Baking',
			'cat_main_courses'         => 'Main Courses',
			'cat_fresh_salads'         => 'Fresh Salads',
			'cat_desserts_creams'      => 'Desserts & Creams',
			'cat_soups_stews'          => 'Soups & Stews',
			'cat_breakfast_brunch'     => 'Breakfast & Brunch',
			'cat1_title'               => 'DINNER',
			'cat2_title'               => 'BREAKFAST',
			'cat3_title'               => 'LUNCH',
			'cat4_title'               => 'DESSERT',
			'welcome_title'            => 'welcome!',
			'welcome_p1'               => 'Hello! I founded this food blog because cooking for me is pure joy. Ever since my childhood, I have loved sharing good food, family dishes, and creative recipes.',
			'welcome_p2'               => 'Here you will find simple, delicious recipes for breakfast, lunch, dinner, and sweet treats — perfect for every single day. My goal is to make cooking effortless, stress-free, and delightful.',
			'welcome_btn'              => 'LEARN MORE →',
			'sec1_title'               => 'BREAKFAST IDEAS',
			'sec1_sub'                 => 'Delicious and light recipes for a wonderful start to your day.',
			'sec1_more'                => 'More Breakfast Recipes →',
			'about_author_tag'         => 'ABOUT THE AUTHOR',
			'author_role'              => 'Recipe Developer & Food Blogger',
			'author_bio'               => 'Hello! I founded this blog because cooking brings me pure joy. Here you will find simple, delicious recipes for every day!',
			'about_heading'            => 'About Me',
			'about_bio_default'        => 'Passionate home cook, food photographer, and recipe developer.',
			'about_btn'                => 'Learn More →',
			'footer_desc'              => 'Delicious recipes, food photography, and daily inspiration for your kitchen.',
			'footer_col1_title'        => 'RECIPES',
			'footer_col2_title'        => 'ABOUT ME',
			'footer_col3_title'        => 'CONTACT',
			'footer_meet_emma'         => 'About the Author',
			'footer_contact_form'      => 'Contact Form',
			'footer_privacy'           => 'Privacy Policy',
			'footer_imprint'           => 'Imprint',
			'about_us'                 => 'About Us',
			'privacy_policy'           => 'Privacy Policy',
			'information'              => 'Information',
			'footer_popular_tags'      => 'Popular Tags',
			'tag_quick_recipes'        => 'Quick Recipes',
			'tag_classic_dishes'       => 'Home Classics',
			'tag_holiday_cakes'        => 'Celebration Cakes',
			'tag_healthy_food'         => 'Healthy Food',
			'all_rights_reserved'      => 'All rights reserved.',
			'about_me'                 => 'About Me',
			'contact'                  => 'Contact',
			'impressum'                => 'Imprint',
			'datenschutz'              => 'Privacy Policy',
			'print_recipe'             => 'Print Recipe',
			'prep_time'                => 'Prep Time',
			'cook_time'                => 'Cook Time',
			'total_time'               => 'Total Time',
			'servings'                 => 'Servings',
			'ingredients'              => 'Ingredients',
			'instructions'             => 'Instructions',
			'notes'                    => 'Tips & Notes',
			'nutrition'                => 'Nutrition',
			'reviews'                  => 'reviews',
			'rate_recipe'              => 'Rate this recipe',
			'save_on_pinterest'        => 'Save on Pinterest',
			'pin_hover_text'           => 'Save',
			'share_whatsapp'           => 'Share on WhatsApp',
			'pin_banner_title'         => 'Do you love this recipe?',
			'pin_banner_desc'          => 'Save it to your Pinterest board for later!',
			'load_more'                => 'Load More Recipes',
			'loading'                  => 'Loading more recipes...',
			'no_more'                  => 'All recipes loaded',
			'prev_recipe'              => 'Previous Recipe',
			'next_recipe'              => 'Next Recipe',
			'related_recipes'          => 'Related Recipes',
			'popular_recipes'          => 'Popular Recipes',
			'other_suggestions'        => 'More Recipes',
			'reading_time_label'       => 'min read',
			'ad_label'                 => 'ADVERTISEMENT',
			'contact_title'            => 'Contact Us',
			'contact_sub'              => 'Have questions, feedback, or want to collaborate? Send me a message!',
			'your_name'                => 'Your Name',
			'your_email'               => 'Your Email Address',
			'subject'                  => 'Subject',
			'your_message'             => 'Your Message',
			'send_message'             => 'Send Message',
			'contact_success'          => 'Thank you! Your message has been sent successfully.',
			'contact_error'            => 'Please fill in all required fields correctly.',
			'close'                    => 'Close',
			'explore_recipes'          => 'Discover Recipes',
			'jump_to_recipe'           => 'Jump to Recipe',
			'pin_recipe'               => 'Pin Recipe',
			'tried_recipe'             => 'Did you make this recipe?',
			'share_photo'              => 'Share a photo on Instagram or Pinterest and tag us!',
		),
		'fr' => array(
			'home'                     => 'Accueil',
			'all_recipes'              => 'Toutes les Recettes',
			'read_recipe'              => 'Voir la Recette',
			'read_more'                => 'Lire la suite',
			'search'                   => 'Rechercher',
			'search_placeholder'       => 'Rechercher des recettes ou ingrédients...',
			'search_results'           => 'Résultats de recherche pour',
			'no_results'               => 'Aucune recette trouvée',
			'page_not_found'           => 'Page Non Trouvée',
			'back_to_home'             => 'Retour à l\'Accueil',
			'next'                     => 'Suivant →',
			'prev'                     => '← Précédent',
			'categories'               => 'Catégories',
			'categories_title'         => 'Que souhaitez-vous préparer aujourd\'hui ?',
			'hero_headline'            => 'CUISINER SIMPLE. MIEUX SAVOURER',
			'top_bar_text'             => 'Téléchargez mon E-Book de recettes gratuit →',
			'cat_sweet_baking'         => 'Pâtisserie & Gâteaux',
			'cat_main_courses'         => 'Plats Principaux',
			'cat_fresh_salads'         => 'Salades Fraîches',
			'cat_desserts_creams'      => 'Desserts & Crèmes',
			'cat_soups_stews'          => 'Soupes & Potages',
			'cat_breakfast_brunch'     => 'Petit-déjeuner & Brunch',
			'cat1_title'               => 'DÎNER',
			'cat2_title'               => 'PETIT-DÉJEUNER',
			'cat3_title'               => 'DÉJEUNER',
			'cat4_title'               => 'DESSERT',
			'welcome_title'            => 'bienvenue !',
			'welcome_p1'               => 'Bonjour ! J\'ai créé ce carnet gourmand car cuisiner est pour moi un pur bonheur. Depuis mon enfance, j\'aime partager des recettes savoureuses, faciles et généreuses.',
			'welcome_p2'               => 'Retrouvez ici des recettes simples et gourmandes pour le petit-déjeuner, le déjeuner, le dîner et de délicieux desserts — parfaites pour tous les jours sans le moindre stress.',
			'welcome_btn'              => 'EN SAVOIR PLUS →',
			'sec1_title'               => 'IDÉES PETIT-DÉJEUNER',
			'sec1_sub'                 => 'Des recettes légères et délicieuses pour bien débuter la journée.',
			'sec1_more'                => 'Plus de recettes petit-déjeuner →',
			'about_author_tag'         => 'À PROPOS DE L\'AUTEURE',
			'author_role'              => 'Créatrice Culinaire & Blogueuse',
			'author_bio'               => 'Bonjour ! J\'ai créé ce blog car cuisiner est pour moi un pur bonheur. Retrouvez ici des recettes simples et gourmandes pour tous les jours !',
			'about_heading'            => 'À Propos',
			'about_bio_default'        => 'Passionnée par la cuisine maison, la photographie culinaire et les recettes simples.',
			'about_btn'                => 'En savoir plus →',
			'footer_desc'              => 'Délicieuses recettes, photographie culinaire et inspiration quotidienne pour votre cuisine.',
			'footer_col1_title'        => 'RECETTES',
			'footer_col2_title'        => 'À PROPOS',
			'footer_col3_title'        => 'CONTACT',
			'footer_meet_emma'         => 'En savoir plus',
			'footer_contact_form'      => 'Formulaire de Contact',
			'footer_privacy'           => 'Politique de Confidentialité',
			'footer_imprint'           => 'Mentions Légales',
			'about_us'                 => 'À Propos de Nous',
			'privacy_policy'           => 'Politique de Confidentialité',
			'information'              => 'Informations',
			'footer_popular_tags'      => 'Tags Populaires',
			'tag_quick_recipes'        => 'Recettes Rapides',
			'tag_classic_dishes'       => 'Classiques Maison',
			'tag_holiday_cakes'        => 'Gâteaux de Fête',
			'tag_healthy_food'         => 'Cuisine Saine',
			'all_rights_reserved'      => 'Tous droits réservés.',
			'about_me'                 => 'À Propos de Moi',
			'contact'                  => 'Contact',
			'impressum'                => 'Mentions Légales',
			'datenschutz'              => 'Confidentialité',
			'print_recipe'             => 'Imprimer la Recette',
			'prep_time'                => 'Préparation',
			'cook_time'                => 'Cuisson',
			'total_time'               => 'Temps Total',
			'servings'                 => 'Portions',
			'ingredients'              => 'Ingrédients',
			'instructions'             => 'Instructions',
			'notes'                    => 'Astuces & Conseils',
			'nutrition'                => 'Nutrition',
			'reviews'                  => 'avis',
			'rate_recipe'              => 'Noter cette recette',
			'save_on_pinterest'        => 'Enregistrer sur Pinterest',
			'pin_hover_text'           => 'Enregistrer',
			'share_whatsapp'           => 'Partager sur WhatsApp',
			'pin_banner_title'         => 'Vous aimez cette recette ?',
			'pin_banner_desc'          => 'Enregistrez-la sur votre tableau Pinterest pour plus tard !',
			'load_more'                => 'Charger plus de recettes',
			'loading'                  => 'Chargement des recettes...',
			'no_more'                  => 'Toutes les recettes sont affichées',
			'prev_recipe'              => 'Recette Précédente',
			'next_recipe'              => 'Recette Suivante',
			'related_recipes'          => 'Recettes Similaires',
			'popular_recipes'          => 'Recettes Populaires',
			'other_suggestions'        => 'Autres Recettes',
			'reading_time_label'       => 'min de lecture',
			'ad_label'                 => 'PUBLICITÉ',
			'contact_title'            => 'Contactez-moi',
			'contact_sub'              => 'Vous avez des questions ou souhaitez collaborer ? Envoyez-moi un message !',
			'your_name'                => 'Votre Nom',
			'your_email'               => 'Votre Adresse E-mail',
			'subject'                  => 'Sujet',
			'your_message'             => 'Votre Message',
			'send_message'             => 'Envoyer le message',
			'contact_success'          => 'Merci ! Votre message a été envoyé avec succès.',
			'contact_error'            => 'Veuillez remplir correctement tous les champs obligatoires.',
			'close'                    => 'Fermer',
			'explore_recipes'          => 'Découvrir les recettes',
			'jump_to_recipe'           => 'Aller à la Recette',
			'pin_recipe'               => 'Épingler la Recette',
			'tried_recipe'             => 'Avez-vous essayé cette recette ?',
			'share_photo'              => 'Partagez votre photo sur Instagram ou Pinterest en nous identifiant !',
		),
		'it' => array(
			'home'                     => 'Home',
			'all_recipes'              => 'Tutte le Ricette',
			'read_recipe'              => 'Vai alla Ricetta',
			'read_more'                => 'Leggi di più',
			'search'                   => 'Cerca',
			'search_placeholder'       => 'Cerca ricette o ingredienti...',
			'search_results'           => 'Risultati della ricerca per',
			'no_results'               => 'Nessuna ricetta trovata',
			'page_not_found'           => 'Pagina Non Trovata',
			'back_to_home'             => 'Torna alla Home',
			'next'                     => 'Avanti →',
			'prev'                     => '← Indietro',
			'categories'               => 'Categorie',
			'categories_title'         => 'Cosa vorresti cucinare oggi?',
			'hero_headline'            => 'CUCINARE SEMPLICE. GUSTARE MEGLIO',
			'top_bar_text'             => 'Scarica il mio E-Book di ricette gratuito →',
			'cat_sweet_baking'         => 'Dolci & Prodotti da Forno',
			'cat_main_courses'         => 'Piatti Principali',
			'cat_fresh_salads'         => 'Insalate Fresche',
			'cat_desserts_creams'      => 'Dessert & Creme',
			'cat_soups_stews'          => 'Zuppe & Minestre',
			'cat_breakfast_brunch'     => 'Colazione & Brunch',
			'cat1_title'               => 'CENA',
			'cat2_title'               => 'COLAZIONE',
			'cat3_title'               => 'PRANZO',
			'cat4_title'               => 'DESSERT',
			'welcome_title'            => 'benvenuti!',
			'welcome_p1'               => 'Ciao! Ho creato questo blog perché cucinare per me è pura gioia. Sin da piccola, ho sempre amato condividere piatti genuini e ricette creative.',
			'welcome_p2'               => 'Qui troverai ricette facili e deliziose per colazione, pranzo, cena e dolci invitanti — perfette per ogni occasione quotidiana senza stress.',
			'welcome_btn'              => 'SCOPRI DI PIÙ →',
			'sec1_title'               => 'IDEE COLAZIONE',
			'sec1_sub'                 => 'Ricette facili e deliziose per iniziare al meglio la giornata.',
			'sec1_more'                => 'Altre ricette colazione →',
			'about_author_tag'         => 'L\'AUTRICE',
			'author_role'              => 'Creatrice di Ricette & Food Blogger',
			'author_bio'               => 'Ciao! Ho fondato questo blog perché cucinare è pura gioia. Qui troverai ricette semplici e deliziose per ogni giorno!',
			'about_heading'            => 'Chi Sono',
			'about_bio_default'        => 'Appassionata di cucina casalinga, fotografia gastronomica e ricette semplici.',
			'about_btn'                => 'Scopri di più →',
			'footer_desc'              => 'Deliziose ricette, fotografia culinaria e tanta ispirazione per la tua cucina.',
			'footer_col1_title'        => 'RICETTE',
			'footer_col2_title'        => 'CHI SONO',
			'footer_col3_title'        => 'CONTATTI',
			'footer_meet_emma'         => 'Scopri di più',
			'footer_contact_form'      => 'Modulo di Contatto',
			'footer_privacy'           => 'Informativa sulla Privacy',
			'footer_imprint'           => 'Note Legali',
			'about_us'                 => 'Chi Siamo',
			'privacy_policy'           => 'Informativa Privacy',
			'information'              => 'Informazioni',
			'footer_popular_tags'      => 'Tag Popolari',
			'tag_quick_recipes'        => 'Ricette Veloci',
			'tag_classic_dishes'       => 'Grandi Classici',
			'tag_holiday_cakes'        => 'Torte per Feste',
			'tag_healthy_food'         => 'Cucina Sana',
			'all_rights_reserved'      => 'Tutti i diritti riservati.',
			'about_me'                 => 'Chi Sono',
			'contact'                  => 'Contatti',
			'impressum'                => 'Note Legali',
			'datenschutz'              => 'Privacy Policy',
			'print_recipe'             => 'Stampa Ricetta',
			'prep_time'                => 'Preparazione',
			'cook_time'                => 'Cottura',
			'total_time'               => 'Tempo Totale',
			'servings'                 => 'Porzioni',
			'ingredients'              => 'Ingredienti',
			'instructions'             => 'Istruzioni',
			'notes'                    => 'Consigli & Note',
			'nutrition'                => 'Nutrizione',
			'reviews'                  => 'recensioni',
			'rate_recipe'              => 'Valuta questa ricetta',
			'save_on_pinterest'        => 'Salva su Pinterest',
			'pin_hover_text'           => 'Salva',
			'share_whatsapp'           => 'Condividi su WhatsApp',
			'pin_banner_title'         => 'Ti piace questa ricetta?',
			'pin_banner_desc'          => 'Salvala sulla tua bacheca Pinterest per dopo!',
			'load_more'                => 'Carica Altre Ricette',
			'loading'                  => 'Caricamento ricette...',
			'no_more'                  => 'Tutte le ricette caricate',
			'prev_recipe'              => 'Ricetta Precedente',
			'next_recipe'              => 'Ricetta Successiva',
			'related_recipes'          => 'Ricette Simili',
			'popular_recipes'          => 'Ricette Popolari',
			'other_suggestions'        => 'Altre Ricette',
			'reading_time_label'       => 'min di lettura',
			'ad_label'                 => 'ANNUNCIO',
			'contact_title'            => 'Contattaci',
			'contact_sub'              => 'Hai domande, feedback o vuoi collaborare? Inviami un messaggio!',
			'your_name'                => 'Il Tuo Nome',
			'your_email'               => 'La Tua E-mail',
			'subject'                  => 'Oggetto',
			'your_message'             => 'Il Tuo Messaggio',
			'send_message'             => 'Invia Messaggio',
			'contact_success'          => 'Grazie! Il tuo messaggio è stato inviato con successo.',
			'contact_error'            => 'Per favore compila correttamente tutti i campi obbligatori.',
			'close'                    => 'Chiudi',
			'explore_recipes'          => 'Scopri le ricette',
			'jump_to_recipe'           => 'Salta alla Ricetta',
			'pin_recipe'               => 'Salva su Pinterest',
			'tried_recipe'             => 'Hai provato questa ricetta?',
			'share_photo'              => 'Condividi la tua foto su Instagram o Pinterest e taggaci!',
		),
		'es' => array(
			'home'                     => 'Inicio',
			'all_recipes'              => 'Todas las Recetas',
			'read_recipe'              => 'Ver Receta',
			'read_more'                => 'Leer más',
			'search'                   => 'Buscar',
			'search_placeholder'       => 'Buscar recetas o ingredientes...',
			'search_results'           => 'Resultados de búsqueda para',
			'no_results'               => 'No se encontraron recetas',
			'page_not_found'           => 'Página No Encontrada',
			'back_to_home'             => 'Volver al Inicio',
			'next'                     => 'Siguiente →',
			'prev'                     => '← Anterior',
			'categories'               => 'Categorías',
			'categories_title'         => '¿Qué te gustaría cocinar hoy?',
			'hero_headline'            => 'COCINAR FÁCIL. DISFRUTAR MEJOR',
			'top_bar_text'             => 'Descarga mi E-Book de recetas gratis →',
			'cat_sweet_baking'         => 'Dulces & Repostería',
			'cat_main_courses'         => 'Platos Principales',
			'cat_fresh_salads'         => 'Ensaladas Frescas',
			'cat_desserts_creams'      => 'Postres & Cremas',
			'cat_soups_stews'          => 'Sopas & Guisos',
			'cat_breakfast_brunch'     => 'Desayuno & Brunch',
			'cat1_title'               => 'CENA',
			'cat2_title'               => 'DESAYUNO',
			'cat3_title'               => 'ALMUERZO',
			'cat4_title'               => 'POSTRES',
			'welcome_title'            => '¡bienvenidos!',
			'welcome_p1'               => '¡Hola! Creé este espacio culinario porque cocinar para mí es pura alegría. Desde mi infancia, comparto el amor por la buena comida casera y la repostería.',
			'welcome_p2'               => 'Aquí encontrarás recetas sencillas y deliciosas para el desayuno, el almuerzo, la cena y postres irresistibles — ideales para el día a día sin complicaciones.',
			'welcome_btn'              => 'SABER MÁS →',
			'sec1_title'               => 'IDEAS DE DESAYUNO',
			'sec1_sub'                 => 'Recetas ligeras y deliciosas para empezar el día con la mejor energía.',
			'sec1_more'                => 'Más recetas de desayuno →',
			'about_author_tag'         => 'SOBRE LA AUTORA',
			'author_role'              => 'Creadora de Recetas & Food Blogger',
			'author_bio'               => '¡Hola! Fundé este blog porque cocinar me llena de felicidad. ¡Aquí encontrarás recetas sencillas y deliciosas para cada día!',
			'about_heading'            => 'Sobre Mí',
			'about_bio_default'        => 'Apasionada cocinera, fotógrafa culinaria y creadora de recetas.',
			'about_btn'                => 'Saber más →',
			'footer_desc'              => 'Deliciosas recetas, fotografía gastronómica e inspiración diaria para tu cocina.',
			'footer_col1_title'        => 'RECETAS',
			'footer_col2_title'        => 'SOBRE MÍ',
			'footer_col3_title'        => 'CONTACTO',
			'footer_meet_emma'         => 'Conoce a la autora',
			'footer_contact_form'      => 'Formulario de Contacto',
			'footer_privacy'           => 'Política de Privacidad',
			'footer_imprint'           => 'Aviso Legal',
			'about_us'                 => 'Sobre Nosotros',
			'privacy_policy'           => 'Política de Privacidad',
			'information'              => 'Información',
			'footer_popular_tags'      => 'Etiquetas Populares',
			'tag_quick_recipes'        => 'Recetas Rápidas',
			'tag_classic_dishes'       => 'Clásicos Caseros',
			'tag_holiday_cakes'        => 'Tartas Festivas',
			'tag_healthy_food'         => 'Comida Saludable',
			'all_rights_reserved'      => 'Todos los derechos reservados.',
			'about_me'                 => 'Sobre Mí',
			'contact'                  => 'Contacto',
			'impressum'                => 'Aviso Legal',
			'datenschutz'              => 'Privacidad',
			'print_recipe'             => 'Imprimir Receta',
			'prep_time'                => 'Preparación',
			'cook_time'                => 'Cocción',
			'total_time'               => 'Tiempo Total',
			'servings'                 => 'Porciones',
			'ingredients'              => 'Ingredientes',
			'instructions'             => 'Instrucciones',
			'notes'                    => 'Consejos & Notas',
			'nutrition'                => 'Nutrición',
			'reviews'                  => 'reseñas',
			'rate_recipe'              => 'Califica esta receta',
			'save_on_pinterest'        => 'Guardar en Pinterest',
			'pin_hover_text'           => 'Guardar',
			'share_whatsapp'           => 'Compartir en WhatsApp',
			'pin_banner_title'         => '¿Te gusta esta receta?',
			'pin_banner_desc'          => '¡Guárdala en tu tablero de Pinterest para después!',
			'load_more'                => 'Cargar Más Recetas',
			'loading'                  => 'Cargando más recetas...',
			'no_more'                  => 'Todas las recetas cargadas',
			'prev_recipe'              => 'Receta Anterior',
			'next_recipe'              => 'Receta Siguiente',
			'related_recipes'          => 'Recetas Similaires',
			'popular_recipes'          => 'Recetas Populares',
			'other_suggestions'        => 'Más Recetas',
			'reading_time_label'       => 'min de lectura',
			'ad_label'                 => 'PUBLICIDAD',
			'contact_title'            => 'Contáctanos',
			'contact_sub'              => '¿Tienes preguntas o quieres colaborar? ¡Envíame un mensaje!',
			'your_name'                => 'Tu Nombre',
			'your_email'               => 'Tu Correo Electrónico',
			'subject'                  => 'Asunto',
			'your_message'             => 'Tu Mensaje',
			'send_message'             => 'Enviar Mensaje',
			'contact_success'          => '¡Muchas gracias! Tu mensaje ha sido enviado con éxito.',
			'contact_error'            => 'Por favor completa todos los campos requeridos.',
			'close'                    => 'Cerrar',
			'explore_recipes'          => 'Descubrir recetas',
			'jump_to_recipe'           => 'Ir a la Receta',
			'pin_recipe'               => 'Guardar en Pinterest',
			'tried_recipe'             => '¿Has probado esta receta?',
			'share_photo'              => '¡Comparte tu foto en Instagram o Pinterest y etiquétanos!',
		),
	);

	return isset( $translations[ $lang ] ) ? $translations[ $lang ] : $translations['en'];
}

function ysf_t( $key, $fallback = '' ) {
	$strings = ysf_get_i18n_strings();
	if ( isset( $strings[ $key ] ) ) {
		return $strings[ $key ];
	}
	return ! empty( $fallback ) ? $fallback : $key;
}

/**
 * Helper to fetch a theme mod with automatic multilingual fallback.
 * If user hasn't explicitly customized the value, OR if the stored value is the default
 * of the default language (German) and the current language is NOT German,
 * it returns the translation in the currently active language!
 */
function ysf_i18n_mod( $mod_key, $i18n_key, $custom_fallback = '' ) {
	$val          = get_theme_mod( $mod_key );
	$current_lang = get_theme_mod( 'ysf_theme_language', 'en' );
	$translated   = ysf_t( $i18n_key, $custom_fallback );

	if ( empty( $val ) ) {
		return $translated;
	}

	// Check if the saved value matches the German or default translation:
	$de_strings = ysf_get_i18n_strings( 'de' );
	if ( isset( $de_strings[ $i18n_key ] ) && $current_lang !== 'de' ) {
		$de_val  = trim( (string) $de_strings[ $i18n_key ] );
		$cur_val = trim( (string) $val );
		if ( strcasecmp( $cur_val, $de_val ) === 0 ) {
			return $translated;
		}
	}

	return $val;
}

/**
 * Sanitization callback for Monetization & Ad codes
 * Allows script tags for administrators / users who can edit unfiltered HTML
 */
function ysf_sanitize_ad_code( $content ) {
	if ( current_user_can( 'unfiltered_html' ) ) {
		return $content;
	}
	return wp_kses_post( $content );
}

/**
 * Automatically insert In-Article Ad after 2nd or 3rd paragraph on single posts
 */
function ysf_insert_in_article_ad( $content ) {
	if ( ! is_single() || is_admin() ) {
		return $content;
	}

	$ad_code = get_theme_mod( 'ysf_ad_article', '' );
	if ( empty( $ad_code ) ) {
		return $content;
	}

	$ad_html = '<div class="ysf-ad-container in-article-ad"><span class="ysf-ad-label">' . esc_html( ysf_t( 'ad_label', 'ADVERTISEMENT' ) ) . '</span>' . $ad_code . '</div>';

	$closing_p = '</p>';
	$paragraphs = explode( $closing_p, $content );
	$total_p    = count( $paragraphs );

	if ( $total_p > 2 ) {
		$paragraphs[1] .= $closing_p . $ad_html;
		for ( $i = 2; $i < $total_p; $i++ ) {
			if ( $i < $total_p - 1 ) {
				$paragraphs[ $i ] .= $closing_p;
			}
		}
		return implode( '', $paragraphs );
	}

	return $content . $ad_html;
}
add_filter( 'the_content', 'ysf_insert_in_article_ad', 20 );

/**
 * SEO Meta Tags: OpenGraph, Twitter Cards, Robots & Canonical Link
 */
function ysf_default_site_description() {
	$desc = trim( (string) get_theme_mod( 'ysf_footer_desc', '' ) );
	if ( '' === $desc ) {
		$desc = trim( (string) get_bloginfo( 'description' ) );
	}
	if ( '' === $desc ) {
		$desc = 'Free crochet patterns, step-by-step tutorials, amigurumi, blankets, and DIY yarn projects for every skill level.';
	}
	return $desc;
}

function ysf_filter_document_title_parts( $title ) {
	if ( is_front_page() || is_home() ) {
		$title['title']   = get_bloginfo( 'name' );
		$title['tagline'] = 'Free Crochet Patterns & Step-by-Step Tutorials';
	}
	return $title;
}
add_filter( 'document_title_parts', 'ysf_filter_document_title_parts', 20 );

function ysf_seo_meta_tags() {
	if ( is_admin() ) {
		return;
	}

	if ( is_404() || is_search() ) {
		echo "\n<!-- YSF Blog SEO -->\n";
		echo '<meta name="robots" content="noindex, follow">' . "\n";
		echo "<!-- /YSF Blog SEO -->\n\n";
		return;
	}

	$site_title  = get_bloginfo( 'name' );
	$site_desc   = ysf_default_site_description();
	$current_url = is_singular() ? get_permalink() : home_url( user_trailingslashit( $GLOBALS['wp']->request ?? '' ) );
	if ( is_front_page() || is_home() ) {
		$current_url = home_url( '/' );
	}
	$og_title    = $site_title . ' — Free Crochet Patterns & Tutorials';
	$og_desc     = $site_desc;
	$og_image    = get_theme_mod( 'ysf_welcome_img' ) ?: '';
	$og_img_w    = 0;
	$og_img_h    = 0;
	$og_img_alt  = $og_title;
	$og_type     = 'website';

	if ( is_singular() ) {
		$post_id  = get_the_ID();
		$og_type  = 'article';
		$og_title = get_the_title( $post_id ) . ' — ' . $site_title;
		$excerpt  = get_the_excerpt( $post_id );
		if ( ! empty( $excerpt ) ) {
			$og_desc = wp_strip_all_tags( $excerpt );
		}
		if ( has_post_thumbnail( $post_id ) ) {
			$thumb_id = get_post_thumbnail_id( $post_id );
			$img_src  = wp_get_attachment_image_src( $thumb_id, 'full' );
			if ( is_array( $img_src ) ) {
				$og_image = $img_src[0];
				$og_img_w = (int) $img_src[1];
				$og_img_h = (int) $img_src[2];
			}
			$alt_meta   = get_post_meta( $thumb_id, '_wp_attachment_image_alt', true );
			$og_img_alt = ! empty( $alt_meta ) ? $alt_meta : get_the_title( $post_id );
		}
	} elseif ( is_archive() ) {
		$term_name = single_term_title( '', false ) ?: wp_strip_all_tags( get_the_archive_title() );
		$og_title  = $term_name . ' — ' . $site_title;
		$term_desc = wp_strip_all_tags( term_description() );
		if ( ! empty( $term_desc ) ) {
			$og_desc = $term_desc;
		}
		$og_img_alt = $og_title;
	}

	if ( empty( $og_image ) ) {
		$site_icon_url = get_site_icon_url( 512 );
		if ( $site_icon_url ) {
			$og_image = $site_icon_url;
			$og_img_w = 512;
			$og_img_h = 512;
		}
	} elseif ( 0 === $og_img_w ) {
		$att_id = attachment_url_to_postid( $og_image );
		if ( $att_id ) {
			$img_src = wp_get_attachment_image_src( $att_id, 'full' );
			if ( is_array( $img_src ) ) {
				$og_img_w = (int) $img_src[1];
				$og_img_h = (int) $img_src[2];
			}
		}
	}

	$trimmed_desc = wp_trim_words( $og_desc, 28 );

	echo "\n<!-- YSF Blog SEO & Social Meta Tags -->\n";
	echo '<meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1">' . "\n";
	echo '<link rel="canonical" href="' . esc_url( $current_url ) . '">' . "\n";
	echo '<meta property="og:locale" content="' . esc_attr( get_locale() ) . '">' . "\n";
	echo '<meta property="og:type" content="' . esc_attr( $og_type ) . '">' . "\n";
	echo '<meta property="og:site_name" content="' . esc_attr( $site_title ) . '">' . "\n";
	echo '<meta property="og:title" content="' . esc_attr( $og_title ) . '">' . "\n";
	echo '<meta property="og:description" content="' . esc_attr( $trimmed_desc ) . '">' . "\n";
	echo '<meta property="og:url" content="' . esc_url( $current_url ) . '">' . "\n";
	if ( ! empty( $og_image ) ) {
		echo '<meta property="og:image" content="' . esc_url( $og_image ) . '">' . "\n";
		if ( $og_img_w > 0 && $og_img_h > 0 ) {
			echo '<meta property="og:image:width" content="' . (int) $og_img_w . '">' . "\n";
			echo '<meta property="og:image:height" content="' . (int) $og_img_h . '">' . "\n";
		}
		echo '<meta property="og:image:alt" content="' . esc_attr( $og_img_alt ) . '">' . "\n";
	}
	echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
	echo '<meta name="twitter:title" content="' . esc_attr( $og_title ) . '">' . "\n";
	echo '<meta name="twitter:description" content="' . esc_attr( $trimmed_desc ) . '">' . "\n";
	if ( ! empty( $og_image ) ) {
		echo '<meta name="twitter:image" content="' . esc_url( $og_image ) . '">' . "\n";
	}
	echo "<!-- /YSF Blog SEO -->\n\n";
}
add_action( 'wp_head', 'ysf_seo_meta_tags', 2 );

/**
 * Schema.org JSON-LD Structured Data for High Google Search Rankings
 */
function ysf_seo_structured_data() {
	if ( is_admin() || is_404() ) {
		return;
	}

	$site_name = get_bloginfo( 'name' );
	$home_url  = home_url( '/' );
	$logo_url  = '';
	$custom_logo_id = get_theme_mod( 'custom_logo' );
	if ( $custom_logo_id ) {
		$logo_url = wp_get_attachment_image_url( $custom_logo_id, 'full' ) ?: '';
	}
	if ( empty( $logo_url ) ) {
		$logo_url = get_site_icon_url( 512 ) ?: '';
	}

	// 1. WebSite Schema with Sitelinks Searchbox
	$website_schema = array(
		'@context'        => 'https://schema.org',
		'@type'           => 'WebSite',
		'name'            => $site_name,
		'url'             => $home_url,
		'description'     => ysf_default_site_description(),
		'potentialAction' => array(
			'@type'       => 'SearchAction',
			'target'      => $home_url . '?s={search_term_string}',
			'query-input' => 'required name=search_term_string',
		),
	);
	echo '<script type="application/ld+json">' . wp_json_encode( $website_schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n";

	// 2. Organization Schema
	$org_schema = array(
		'@context' => 'https://schema.org',
		'@type'    => 'Organization',
		'name'     => $site_name,
		'url'      => $home_url,
	);
	if ( ! empty( $logo_url ) ) {
		$org_schema['logo'] = array(
			'@type' => 'ImageObject',
			'url'   => $logo_url,
		);
	}
	echo '<script type="application/ld+json">' . wp_json_encode( $org_schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n";

	// 3. BlogPosting + BreadcrumbList Schema on Single Post
	if ( is_singular( 'post' ) ) {
		$post_id     = get_the_ID();
		$thumb_url   = has_post_thumbnail( $post_id ) ? get_the_post_thumbnail_url( $post_id, 'full' ) : '';
		$author_prof = function_exists( 'ysf_get_author_profile' ) ? ysf_get_author_profile() : array();
		$author_name = ! empty( $author_prof['name'] ) ? $author_prof['name'] : get_the_author_meta( 'display_name', get_post_field( 'post_author', $post_id ) );

		$publisher = array(
			'@type' => 'Organization',
			'name'  => $site_name,
		);
		if ( ! empty( $logo_url ) ) {
			$publisher['logo'] = array(
				'@type' => 'ImageObject',
				'url'   => $logo_url,
			);
		}

		$article_schema = array(
			'@context'         => 'https://schema.org',
			'@type'            => 'BlogPosting',
			'headline'         => get_the_title( $post_id ),
			'description'      => wp_strip_all_tags( get_the_excerpt( $post_id ) ),
			'url'              => get_permalink( $post_id ),
			'datePublished'    => get_the_date( 'c', $post_id ),
			'dateModified'     => get_the_modified_date( 'c', $post_id ),
			'mainEntityOfPage' => array(
				'@type' => 'WebPage',
				'@id'   => get_permalink( $post_id ),
			),
			'author'           => array(
				'@type' => 'Person',
				'name'  => $author_name ?: $site_name,
			),
			'publisher'        => $publisher,
		);

		if ( ! empty( $thumb_url ) ) {
			$article_schema['image'] = array(
				'@type' => 'ImageObject',
				'url'   => $thumb_url,
			);
		}

		echo '<script type="application/ld+json">' . wp_json_encode( $article_schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n";

		$crumbs = array(
			array(
				'@type'    => 'ListItem',
				'position' => 1,
				'name'     => 'Home',
				'item'     => $home_url,
			),
		);
		$cats = get_the_category( $post_id );
		$pos  = 2;
		if ( ! empty( $cats ) ) {
			$crumbs[] = array(
				'@type'    => 'ListItem',
				'position' => $pos++,
				'name'     => $cats[0]->name,
				'item'     => get_category_link( $cats[0]->term_id ),
			);
		}
		$crumbs[] = array(
			'@type'    => 'ListItem',
			'position' => $pos,
			'name'     => get_the_title( $post_id ),
			'item'     => get_permalink( $post_id ),
		);
		$bc_schema = array(
			'@context'        => 'https://schema.org',
			'@type'           => 'BreadcrumbList',
			'itemListElement' => $crumbs,
		);
		echo '<script type="application/ld+json">' . wp_json_encode( $bc_schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n";
	} elseif ( is_category() || is_tag() ) {
		$term = get_queried_object();
		if ( $term && ! is_wp_error( $term ) ) {
			$bc_schema = array(
				'@context'        => 'https://schema.org',
				'@type'           => 'BreadcrumbList',
				'itemListElement' => array(
					array(
						'@type'    => 'ListItem',
						'position' => 1,
						'name'     => 'Home',
						'item'     => $home_url,
					),
					array(
						'@type'    => 'ListItem',
						'position' => 2,
						'name'     => $term->name,
						'item'     => get_term_link( $term ),
					),
				),
			);
			echo '<script type="application/ld+json">' . wp_json_encode( $bc_schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n";
		}
	}
}
add_action( 'wp_head', 'ysf_seo_structured_data', 3 );

/**
 * Helper to determine if a hex color is perceptually dark
 */
function ysf_is_color_dark( $hex ) {
	$hex = str_replace( '#', '', trim( (string) $hex ) );
	if ( strlen( $hex ) === 3 ) {
		$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
	}
	if ( strlen( $hex ) < 6 ) {
		return false;
	}
	$r = hexdec( substr( $hex, 0, 2 ) );
	$g = hexdec( substr( $hex, 2, 2 ) );
	$b = hexdec( substr( $hex, 4, 2 ) );
	$luminance = ( 0.299 * $r + 0.587 * $g + 0.114 * $b ) / 255;
	return $luminance < 0.55;
}

/**
 * 10 Curated Harmonious Crochet, Yarn & Craft Color Palettes
 */
function ysf_get_color_palettes() {
	return array(
		'palette_1' => array(
			'name'           => __( '1. Terracotta Rose & Linen (Default Signature)', 'ysf-blog' ),
			'primary'        => '#B76E69',
			'primary_hover'  => '#A15A55',
			'sage'           => '#8FA286',
			'plum'           => '#2E2727',
			'gold'           => '#D99B52',
			'bg'             => '#FAF6F0',
			'card_bg'        => '#FFFFFF',
			'text_main'      => '#2E2727',
			'text_muted'     => '#786E6E',
			'footer_bg'      => '#B76E69',
			'footer_text'    => '#FFFFFF',
			'footer_heading' => '#FFFFFF',
			'footer_link'    => '#FFFFFF',
			'footer_muted'   => 'rgba(255, 255, 255, 0.85)',
			'footer_divider' => 'rgba(255, 255, 255, 0.20)',
		),
		'palette_2' => array(
			'name'           => __( '2. Sage Green & Oatmeal (Botanical & Organic)', 'ysf-blog' ),
			'primary'        => '#5E7D63',
			'primary_hover'  => '#4B6750',
			'sage'           => '#8FA693',
			'plum'           => '#242E26',
			'gold'           => '#C79A5E',
			'bg'             => '#F5F7F4',
			'card_bg'        => '#FFFFFF',
			'text_main'      => '#232B25',
			'text_muted'     => '#69756C',
			'footer_bg'      => '#5E7D63',
			'footer_text'    => '#FFFFFF',
			'footer_heading' => '#FFFFFF',
			'footer_link'    => '#FFFFFF',
			'footer_muted'   => 'rgba(255, 255, 255, 0.85)',
			'footer_divider' => 'rgba(255, 255, 255, 0.20)',
		),
		'palette_3' => array(
			'name'           => __( '3. Dusty Blush & Cashmere (Soft & Feminine)', 'ysf-blog' ),
			'primary'        => '#C07085',
			'primary_hover'  => '#A85B6F',
			'sage'           => '#9EA99C',
			'plum'           => '#2E2024',
			'gold'           => '#D4A373',
			'bg'             => '#FAF5F7',
			'card_bg'        => '#FFFFFF',
			'text_main'      => '#2A1E22',
			'text_muted'     => '#7A6A70',
			'footer_bg'      => '#C07085',
			'footer_text'    => '#FFFFFF',
			'footer_heading' => '#FFFFFF',
			'footer_link'    => '#FFFFFF',
			'footer_muted'   => 'rgba(255, 255, 255, 0.85)',
			'footer_divider' => 'rgba(255, 255, 255, 0.20)',
		),
		'palette_4' => array(
			'name'           => __( '4. Warm Cinnamon & Toasted Pecan (Cozy Autumn Knits)', 'ysf-blog' ),
			'primary'        => '#B35836',
			'primary_hover'  => '#9B4524',
			'sage'           => '#8A967F',
			'plum'           => '#2C1D18',
			'gold'           => '#DF9E52',
			'bg'             => '#FAF5EE',
			'card_bg'        => '#FFFFFF',
			'text_main'      => '#281A15',
			'text_muted'     => '#75645E',
			'footer_bg'      => '#B35836',
			'footer_text'    => '#FFFFFF',
			'footer_heading' => '#FFFFFF',
			'footer_link'    => '#FFFFFF',
			'footer_muted'   => 'rgba(255, 255, 255, 0.85)',
			'footer_divider' => 'rgba(255, 255, 255, 0.20)',
		),
		'palette_5' => array(
			'name'           => __( '5. Honey Amber & Espresso (Vintage Golden Wool)', 'ysf-blog' ),
			'primary'        => '#C07D2B',
			'primary_hover'  => '#A5681E',
			'sage'           => '#7E8F79',
			'plum'           => '#261C14',
			'gold'           => '#E5A93C',
			'bg'             => '#FAF7F2',
			'card_bg'        => '#FFFFFF',
			'text_main'      => '#291D16',
			'text_muted'     => '#766860',
			'footer_bg'      => '#C07D2B',
			'footer_text'    => '#FFFFFF',
			'footer_heading' => '#FFFFFF',
			'footer_link'    => '#FFFFFF',
			'footer_muted'   => 'rgba(255, 255, 255, 0.85)',
			'footer_divider' => 'rgba(255, 255, 255, 0.20)',
		),
		'palette_6' => array(
			'name'           => __( '6. Dusty Lavender & Lilac Cloud (Pastel & Whimsical)', 'ysf-blog' ),
			'primary'        => '#7F6D9B',
			'primary_hover'  => '#6B5987',
			'sage'           => '#8B9E90',
			'plum'           => '#251F2E',
			'gold'           => '#D8A468',
			'bg'             => '#F8F6FA',
			'card_bg'        => '#FFFFFF',
			'text_main'      => '#241E2B',
			'text_muted'     => '#70667B',
			'footer_bg'      => '#7F6D9B',
			'footer_text'    => '#FFFFFF',
			'footer_heading' => '#FFFFFF',
			'footer_link'    => '#FFFFFF',
			'footer_muted'   => 'rgba(255, 255, 255, 0.85)',
			'footer_divider' => 'rgba(255, 255, 255, 0.20)',
		),
		'palette_7' => array(
			'name'           => __( '7. Coastal Seafoam & Driftwood (Nordic & Fresh)', 'ysf-blog' ),
			'primary'        => '#4A827F',
			'primary_hover'  => '#376C69',
			'sage'           => '#8AA39B',
			'plum'           => '#1A2827',
			'gold'           => '#CCA46B',
			'bg'             => '#F4F8F8',
			'card_bg'        => '#FFFFFF',
			'text_main'      => '#1A2726',
			'text_muted'     => '#5F7372',
			'footer_bg'      => '#4A827F',
			'footer_text'    => '#FFFFFF',
			'footer_heading' => '#FFFFFF',
			'footer_link'    => '#FFFFFF',
			'footer_muted'   => 'rgba(255, 255, 255, 0.85)',
			'footer_divider' => 'rgba(255, 255, 255, 0.20)',
		),
		'palette_8' => array(
			'name'           => __( '8. Rustic Clay & Olive Forest (Boho & Cottagecore)', 'ysf-blog' ),
			'primary'        => '#9E4D3E',
			'primary_hover'  => '#853C2F',
			'sage'           => '#6D7D62',
			'plum'           => '#281B18',
			'gold'           => '#CFA055',
			'bg'             => '#FAF6F2',
			'card_bg'        => '#FFFFFF',
			'text_main'      => '#271C1A',
			'text_muted'     => '#746562',
			'footer_bg'      => '#9E4D3E',
			'footer_text'    => '#FFFFFF',
			'footer_heading' => '#FFFFFF',
			'footer_link'    => '#FFFFFF',
			'footer_muted'   => 'rgba(255, 255, 255, 0.85)',
			'footer_divider' => 'rgba(255, 255, 255, 0.20)',
		),
		'palette_9' => array(
			'name'           => __( '9. Sweet Berry & Cotton Candy (Baby & Amigurumi)', 'ysf-blog' ),
			'primary'        => '#CE5A78',
			'primary_hover'  => '#B34460',
			'sage'           => '#89A492',
			'plum'           => '#2E1922',
			'gold'           => '#E6AF65',
			'bg'             => '#FDF7F8',
			'card_bg'        => '#FFFFFF',
			'text_main'      => '#2B1921',
			'text_muted'     => '#7B646D',
			'footer_bg'      => '#CE5A78',
			'footer_text'    => '#FFFFFF',
			'footer_heading' => '#FFFFFF',
			'footer_link'    => '#FFFFFF',
			'footer_muted'   => 'rgba(255, 255, 255, 0.85)',
			'footer_divider' => 'rgba(255, 255, 255, 0.20)',
		),
		'palette_10' => array(
			'name'           => __( '10. Deep Eucalyptus & Wool (Modern Scandinavian)', 'ysf-blog' ),
			'primary'        => '#3E6B5C',
			'primary_hover'  => '#2F5448',
			'sage'           => '#7FA091',
			'plum'           => '#162420',
			'gold'           => '#D29E5B',
			'bg'             => '#F3F7F5',
			'card_bg'        => '#FFFFFF',
			'text_main'      => '#16231F',
			'text_muted'     => '#5C6E67',
			'footer_bg'      => '#3E6B5C',
			'footer_text'    => '#FFFFFF',
			'footer_heading' => '#FFFFFF',
			'footer_link'    => '#FFFFFF',
			'footer_muted'   => 'rgba(255, 255, 255, 0.85)',
			'footer_divider' => 'rgba(255, 255, 255, 0.20)',
		),
		'custom'     => array(
			'name' => __( 'Custom Colors (Choose your own colors below)', 'ysf-blog' ),
		),
	);
}

/**
 * Enqueue scripts and styles.
 */
function ysf_blog_scripts() {
	$css_rel  = file_exists( get_template_directory() . '/assets/css/theme.min.css' ) ? '/assets/css/theme.min.css' : '/assets/css/theme.css';
	$css_file = get_template_directory() . $css_rel;
	$js_file  = get_template_directory() . '/assets/js/theme.js';
	$ver_css  = file_exists( $css_file ) ? YSF_BLOG_VERSION . '.' . filemtime( $css_file ) : YSF_BLOG_VERSION;
	$ver_js   = file_exists( $js_file ) ? YSF_BLOG_VERSION . '.' . filemtime( $js_file ) : YSF_BLOG_VERSION;

	// Load Google Fonts only when Customizer overrides the self-hosted defaults
	if ( 'Playfair Display' !== get_theme_mod( 'ysf_heading_font', 'Playfair Display' ) || 'Plus Jakarta Sans' !== get_theme_mod( 'ysf_body_font', 'Plus Jakarta Sans' ) ) {
		wp_enqueue_style( 'ysf-blog-fonts', ysf_blog_fonts_url(), array(), null );
	}

	// Theme Stylesheet (Minified)
	wp_enqueue_style( 'ysf-blog-style', get_template_directory_uri() . $css_rel, array(), $ver_css );

	// Theme JavaScript - with defer strategy
	wp_enqueue_script( 'ysf-blog-script', get_template_directory_uri() . '/assets/js/theme.js', array(), $ver_js, array(
		'in_footer' => true,
		'strategy'  => 'defer',
	) );

	// Localize JS Variables for Pinterest Hover Pin Button & AJAX Load More
	wp_localize_script( 'ysf-blog-script', 'ysf_vars', array(
		'ajax_url'         => admin_url( 'admin-ajax.php' ),
		'enable_hover_pin' => (bool) get_theme_mod( 'ysf_enable_hover_pin_btn', true ),
		'hover_pin_text'   => get_theme_mod( 'ysf_hover_pin_btn_text', 'Save pin' ),
		'txt_loading'      => ysf_t( 'loading', 'Loading more patterns...' ),
		'txt_load_more'    => ysf_t( 'load_more', 'Load More Patterns' ),
		'txt_no_more'      => ysf_t( 'no_more', 'All patterns loaded' ),
	) );

	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}
}
add_action( 'wp_enqueue_scripts', 'ysf_blog_scripts' );

/**
 * Modern Performance Optimizations: Asynchronous Google Fonts & Script Deferral
 */
function ysf_optimize_style_loader_tag( $html, $handle, $href, $media ) {
	if ( 'ysf-blog-fonts' === $handle ) {
		return '<link rel="preload" as="style" href="' . esc_url( $href ) . '" crossorigin>' . "\n"
			. '<link rel="stylesheet" href="' . esc_url( $href ) . '" media="print" onload="this.media=\'all\'">' . "\n"
			. '<noscript><link rel="stylesheet" href="' . esc_url( $href ) . '"></noscript>' . "\n";
	}
	return $html;
}
add_filter( 'style_loader_tag', 'ysf_optimize_style_loader_tag', 10, 4 );

function ysf_defer_scripts( $tag, $handle, $src ) {
	if ( 'ysf-blog-script' === $handle && false === strpos( $tag, 'defer' ) ) {
		return str_replace( ' src=', ' defer src=', $tag );
	}
	return $tag;
}
add_filter( 'script_loader_tag', 'ysf_defer_scripts', 10, 3 );

function ysf_resource_hints( $urls, $relation_type ) {
	if ( 'preconnect' === $relation_type ) {
		$urls[] = array(
			'href'        => 'https://fonts.googleapis.com',
			'crossorigin' => 'anonymous',
		);
		$urls[] = array(
			'href'        => 'https://fonts.gstatic.com',
			'crossorigin' => 'anonymous',
		);
	}
	return $urls;
}
add_filter( 'wp_resource_hints', 'ysf_resource_hints', 10, 2 );

/**
 * Dynamic CSS Generator for Customizer Options
 */
function ysf_blog_dynamic_css() {
	$selected_palette = get_theme_mod( 'ysf_global_color_palette', 'palette_1' );
	$palettes         = ysf_get_color_palettes();

	if ( 'custom' !== $selected_palette && isset( $palettes[ $selected_palette ] ) && isset( $palettes[ $selected_palette ]['primary'] ) ) {
		$p              = $palettes[ $selected_palette ];
		$primary_color  = $p['primary'];
		$primary_hover  = $p['primary_hover'];
		$sage_color     = isset( $p['sage'] ) ? $p['sage'] : '#8FA286';
		$plum_color     = isset( $p['plum'] ) ? $p['plum'] : '#2E2727';
		$gold_color     = isset( $p['gold'] ) ? $p['gold'] : '#D99B52';
		$bg_color       = $p['bg'];
		$card_bg        = $p['card_bg'];
		$text_main      = $p['text_main'];
		$text_muted     = $p['text_muted'];
		$footer_bg      = $p['footer_bg'];
		$footer_text    = '#FFFFFF';
		$footer_heading = '#FFFFFF';
		$footer_link    = '#FFFFFF';
		$footer_muted   = 'rgba(255, 255, 255, 0.85)';
		$footer_divider = 'rgba(255, 255, 255, 0.20)';
	} else {
		$primary_color  = get_theme_mod( 'ysf_primary_color', '#B76E69' );
		$primary_hover  = get_theme_mod( 'ysf_primary_hover', '#A15A55' );
		$sage_color     = get_theme_mod( 'ysf_sage_color', '#8FA286' );
		$plum_color     = get_theme_mod( 'ysf_plum_color', '#2E2727' );
		$gold_color     = get_theme_mod( 'ysf_gold_color', '#D99B52' );
		$bg_color       = get_theme_mod( 'ysf_bg_color', '#FAF6F0' );
		$card_bg        = get_theme_mod( 'ysf_card_bg_color', '#FFFFFF' );
		$text_main      = get_theme_mod( 'ysf_text_main_color', '#2E2727' );
		$text_muted     = get_theme_mod( 'ysf_text_muted_color', '#786E6E' );
		$footer_bg      = get_theme_mod( 'ysf_footer_bg_color', '#B76E69' );
		$footer_text    = get_theme_mod( 'ysf_footer_text_color', '#FFFFFF' );
		$footer_heading = $footer_text;
		$footer_link    = $footer_text;
		$footer_muted   = 'rgba(255, 255, 255, 0.85)';
		$footer_divider = 'rgba(255, 255, 255, 0.20)';
	}

	$is_plum_dark = ysf_is_color_dark( $plum_color );
	$plum_text    = $is_plum_dark ? '#FFFFFF' : '#1E1B1D';

	$logo_width      = get_theme_mod( 'ysf_logo_width', 180 );
	$heading_font    = get_theme_mod( 'ysf_heading_font', 'Poppins' );
	$body_font       = get_theme_mod( 'ysf_body_font', 'Inter' );
	$base_font_size  = get_theme_mod( 'ysf_base_font_size', 16 );
	$sticky_header   = get_theme_mod( 'ysf_enable_sticky_header', true );
	$pin_hover_bg    = get_theme_mod( 'ysf_hover_pin_btn_bg', '#E60023' );
	$pin_hover_color = get_theme_mod( 'ysf_hover_pin_btn_color', '#FFFFFF' );
	$pin_hover_pos   = get_theme_mod( 'ysf_hover_pin_btn_pos', 'top_left' );

	$pos_css = 'top: 14px !important; left: 14px !important; right: auto !important; bottom: auto !important;';
	if ( 'top_right' === $pin_hover_pos ) {
		$pos_css = 'top: 14px !important; right: 14px !important; left: auto !important; bottom: auto !important;';
	} elseif ( 'bottom_left' === $pin_hover_pos ) {
		$pos_css = 'bottom: 14px !important; left: 14px !important; top: auto !important; right: auto !important;';
	} elseif ( 'bottom_right' === $pin_hover_pos ) {
		$pos_css = 'bottom: 14px !important; right: 14px !important; top: auto !important; left: auto !important;';
	} elseif ( 'center' === $pin_hover_pos ) {
		$pos_css = 'top: 50% !important; left: 50% !important; transform: translate(-50%, -50%) !important; right: auto !important; bottom: auto !important;';
	}
	?>
	<style id="ysf-dynamic-css">
		:root {
			--clr-primary: <?php echo esc_attr( $primary_color ); ?>;
			--clr-primary-hover: <?php echo esc_attr( $primary_hover ); ?>;
			--clr-terracotta: <?php echo esc_attr( $primary_color ); ?>;
			--clr-terracotta-soft: <?php echo esc_attr( $bg_color ); ?>;
			--clr-rose: <?php echo esc_attr( $primary_color ); ?>;
			--clr-rose-hover: <?php echo esc_attr( $primary_hover ); ?>;
			--clr-plum: <?php echo esc_attr( $plum_color ); ?>;
			--clr-plum-text: <?php echo esc_attr( $plum_text ); ?>;
			--clr-sage: <?php echo esc_attr( $sage_color ); ?>;
			--clr-sage-dark: <?php echo esc_attr( $primary_hover ); ?>;
			--clr-gold: <?php echo esc_attr( $gold_color ); ?>;
			--clr-bg: <?php echo esc_attr( $bg_color ); ?>;
			--clr-card: <?php echo esc_attr( $card_bg ); ?>;
			--clr-text-main: <?php echo esc_attr( $text_main ); ?>;
			--clr-text-muted: <?php echo esc_attr( $text_muted ); ?>;
			--clr-footer-bg: <?php echo esc_attr( $footer_bg ); ?>;
			--clr-footer-text: #FFFFFF;
			--clr-footer-heading: #FFFFFF;
			--clr-footer-link: #FFFFFF;
			--clr-footer-muted: rgba(255, 255, 255, 0.85);
			--clr-footer-divider: rgba(255, 255, 255, 0.20);
			--ff-heading: '<?php echo esc_attr( $heading_font ); ?>', 'Playfair Display', Georgia, 'Times New Roman', serif;
			--ff-body: '<?php echo esc_attr( $body_font ); ?>', 'Plus Jakarta Sans', 'Cairo', 'Helvetica Neue', Arial, sans-serif;
		}

		body {
			font-size: <?php echo intval( $base_font_size ); ?>px;
		}

		.nav__logo img, .custom-logo {
			max-width: <?php echo intval( $logo_width ); ?>px !important;
			height: auto !important;
		}

		/* UNIFIED SINGLE BACKGROUND FOOTER (WHITE TEXT ONLY) */
		.footer,
		.footer.craft-footer,
		.craft-footer {
			background-color: <?php echo esc_attr( $footer_bg ); ?> !important;
			color: #FFFFFF !important;
		}

		.craft-footer a,
		.craft-footer__links a,
		.craft-footer__bottom,
		.craft-footer__copy,
		.craft-footer__pin-link {
			color: #FFFFFF !important;
		}

		.craft-footer__pin-link svg {
			fill: #FFFFFF !important;
			color: #FFFFFF !important;
		}

		.pinterest-pin-hover-btn {
			background-color: <?php echo esc_attr( $pin_hover_bg ); ?> !important;
			color: <?php echo esc_attr( $pin_hover_color ); ?> !important;
			<?php echo $pos_css; ?>
		}

		.pinterest-pin-wrap:hover .pinterest-pin-hover-btn {
			opacity: 1 !important;
			<?php if ( 'center' === $pin_hover_pos ) : ?>
			transform: translate(-50%, -50%) scale(1.05) !important;
			<?php else : ?>
			transform: translateY(0) !important;
			<?php endif; ?>
		}

		<?php if ( ! $sticky_header ) : ?>
		.site-header {
			position: relative !important;
		}
		<?php endif; ?>
	</style>
	<?php
}
add_action( 'wp_head', 'ysf_blog_dynamic_css', 99 );

/**
 * Custom Template Tags
 */

// Output German formatted date
function ysf_blog_posted_on() {
	echo '<time class="entry-date published" datetime="' . esc_attr( get_the_date( DATE_W3C ) ) . '">' . esc_html( get_the_date( 'd. F Y' ) ) . '</time>';
}

// Calculate estimated reading time
function ysf_blog_reading_time() {
	$content = get_post_field( 'post_content', get_the_ID() );
	$word_count = str_word_count( strip_tags( $content ) );
	$reading_time = ceil( $word_count / 200 );
	if ( $reading_time < 1 ) {
		$reading_time = 1;
	}
	return sprintf( '%d %s', $reading_time, ysf_t( 'reading_time_label', 'Min. Lesezeit' ) );
}

// Category Badge (Span to avoid full-card link interference)
function ysf_blog_category_badge() {
	$categories = get_the_category();
	if ( ! empty( $categories ) ) {
		echo '<span class="post-card__badge">' . esc_html( $categories[0]->name ) . '</span>';
	}
}

// Rating Stars display
function ysf_blog_rating_stars( $rating = 5.0, $count = 0 ) {
	echo '<div class="recipe-stars-row" aria-label="' . esc_attr( $rating ) . ' von 5 Sternen">';
	echo '<span class="recipe-stars-gold">★★★★★</span>';
	if ( $count > 0 ) {
		echo '<span class="recipe-stars-count">(' . esc_html( $count ) . ')</span>';
	}
	echo '</div>';
}

/**
 * Filter Excerpt
 */
function ysf_blog_excerpt_length( $length ) {
	return 20;
}
add_filter( 'excerpt_length', 'ysf_blog_excerpt_length', 999 );

function ysf_blog_excerpt_more( $more ) {
	return '...';
}
add_filter( 'excerpt_more', 'ysf_blog_excerpt_more' );

/**
 * YSF Posts Automation Hub (n8n & Make.com Documentation & REST Guides)
 */
// require get_template_directory() . '/inc/ysf-posts-automation.php';

/**
 * Customizer Pro Addons
 */
require get_template_directory() . '/inc/customizer.php';

/**
 * Pinterest RSS Feed & n8n Auto-Publish Integration
 */
require get_template_directory() . '/inc/ysf-crochet-spy.php';

/**
 * YSF Recipe Manager Pro Integration (Can be enabled/disabled via Customizer)
 */
if ( get_theme_mod( 'ysf_enable_recipe_manager', true ) ) {
	// require get_template_directory() . '/inc/recipe-manager-pro.php';
}

/**
 * AJAX Load More Posts Callback
 */
function ysf_ajax_load_more_posts() {
	$paged          = isset( $_POST['page'] ) ? intval( $_POST['page'] ) : 2;
	$posts_per_page = 6;

	$args = array(
		'post_type'      => 'post',
		'post_status'    => 'publish',
		'posts_per_page' => $posts_per_page,
		'paged'          => $paged,
	);

	$query = new WP_Query( $args );

	ob_start();

	if ( $query->have_posts() ) {
		while ( $query->have_posts() ) {
			$query->the_post();
			get_template_part( 'template-parts/content', get_post_type() );
		}
		wp_reset_postdata();
		$content = ob_get_clean();
		wp_send_json_success( array(
			'html'      => $content,
			'max_pages' => $query->max_num_pages,
			'has_more'  => $paged < $query->max_num_pages,
		) );
	} else {
		// No more published posts
		if ( ob_get_level() > 0 ) {
			ob_end_clean();
		}
		wp_send_json_success( array(
			'html'      => '',
			'max_pages' => $paged,
			'has_more'  => false,
		) );
	}
}
add_action( 'wp_ajax_ysf_load_more_posts', 'ysf_ajax_load_more_posts' );
add_action( 'wp_ajax_nopriv_ysf_load_more_posts', 'ysf_ajax_load_more_posts' );

/**
 * YSF Pages Manager & Dynamic Site Identity Tokens
 */
require get_template_directory() . '/inc/ysf-pages-manager.php';

/**
 * Unified Author Profile Helper
 * Single source of truth across Homepage, Article Byline, Article Sidebar, Widget & About Page.
 */
function ysf_get_author_profile() {
	$identity   = function_exists( 'ysf_get_site_identity' ) ? ysf_get_site_identity() : array();
	$name       = ! empty( $identity['owner_name'] ) ? $identity['owner_name'] : 'Clara';
	$site_brand = ! empty( $identity['site_name'] ) ? $identity['site_name'] : ( get_bloginfo( 'name' ) ?: 'CrochetWithClara' );

	$img = get_theme_mod( 'ysf_welcome_img', '' );
	if ( empty( $img ) ) {
		$author_id       = get_the_ID() ? get_post_field( 'post_author', get_the_ID() ) : 1;
		$local_avatar_id = $author_id ? get_user_meta( $author_id, 'ysf_user_avatar', true ) : 0;
		if ( ! $local_avatar_id && 1 !== (int) $author_id ) {
			$local_avatar_id = get_user_meta( 1, 'ysf_user_avatar', true );
		}
		if ( $local_avatar_id ) {
			$img = wp_get_attachment_image_url( $local_avatar_id, 'full' );
		}
	}
	if ( empty( $img ) ) {
		$img = get_template_directory_uri() . '/assets/images/portrait-avatar.webp?ver=3.1';
	}

	$badge   = trim( (string) get_theme_mod( 'ysf_welcome_badge', '' ) ) ?: 'BEHIND THE PATTERNS';
	$title   = trim( (string) get_theme_mod( 'ysf_welcome_title', '' ) ) ?: "Hi, I'm {$name}! Welcome to my cozy crochet corner.";
	$caption = trim( (string) get_theme_mod( 'ysf_welcome_img_caption', '' ) ) ?: "{$name} at work ♡";
	$role    = trim( (string) get_theme_mod( 'ysf_author_role', '' ) ) ?: 'Crochet Designer & Pattern Maker';

	$default_p1 = "I started crocheting over ten years ago when my grandmother handed me a hook and a ball of dusty lavender yarn. Since then, I've designed hundreds of beginner-friendly patterns made for everyday cozy living.";
	$default_p2 = "My mission is simple: clear, stress-free patterns that you can actually finish, with no confusing jargon or complicated abbreviations. Grab your hook, make a cup of tea, and let's create something beautiful together!";

	$p1 = trim( (string) get_theme_mod( 'ysf_welcome_p1', '' ) ) ?: $default_p1;
	$p2 = trim( (string) get_theme_mod( 'ysf_welcome_p2', '' ) ) ?: $default_p2;

	$custom_bio = trim( (string) get_theme_mod( 'ysf_author_bio', '' ) );
	// Clear stale legacy bio mentioning Sally when author has been changed away from Sally
	if ( '' !== $custom_bio && false !== stripos( $custom_bio, 'sally' ) && false === stripos( $name, 'sally' ) ) {
		$custom_bio = '';
	}
	$sidebar_bio = '' !== $custom_bio ? $custom_bio : $p1;

	$signature = trim( (string) get_theme_mod( 'ysf_welcome_signature', '' ) ) ?: "xoxo, {$name}";
	$btn_text  = trim( (string) get_theme_mod( 'ysf_welcome_btn_text', '' ) ) ?: 'READ MY STORY →';
	$btn_url   = trim( (string) get_theme_mod( 'ysf_welcome_btn_url', '' ) ) ?: '/about-us/';

	return array(
		'name'          => $name,
		'site_brand'    => $site_brand,
		'email'         => ! empty( $identity['contact_email'] ) ? $identity['contact_email'] : get_option( 'admin_email' ),
		'img'           => $img,
		'badge'         => $badge,
		'title'         => $title,
		'sidebar_title' => "Hi, I'm {$name}!",
		'caption'       => $caption,
		'role'          => $role,
		'p1'            => $p1,
		'p2'            => $p2,
		'sidebar_bio'   => $sidebar_bio,
		'signature'     => $signature,
		'btn_text'      => $btn_text,
		'btn_url'       => $btn_url,
	);
}

/**
 * YSF Native Local Avatars Integration & Profile
 */
require get_template_directory() . '/inc/custom-avatar.php';

/**
 * YSF Native Clean XML Sitemap System (/sitemap.xml)
 */
require get_template_directory() . '/inc/sitemap.php';

/**
 * YSF WPCode — Global Header, Body & Footer Code Manager
 */
require get_template_directory() . '/inc/wpcode.php';
require get_template_directory() . '/inc/github-updater.php';

/**
 * Auto-route /contact-us/, /contact/, /kontakt/ and /about-us/, /about/, /ueber-mich/, /ueber-uns/.
 * Enables zero-plugin contact and about-us functionality immediately.
 */
function ysf_pages_auto_router() {
	$home_path = trim( (string) parse_url( home_url(), PHP_URL_PATH ), '/' );
	$req_path  = trim( (string) parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ), '/' );

	if ( ! empty( $home_path ) && 0 === strpos( $req_path, $home_path ) ) {
		$req_path = trim( substr( $req_path, strlen( $home_path ) ), '/' );
	}

	$lower = strtolower( $req_path );

	// Always redirect old contact slugs to the canonical /contact-us/
	if ( 'kontakt' === $lower || 'contact' === $lower ) {
		wp_safe_redirect( home_url( '/contact-us/' ), 301 );
		exit;
	}

	// If a real published WP page exists for /contact-us/ or /about-us/, let WordPress render it with full $post context.
	if ( 'contact-us' === $lower ) {
		$real_page = get_page_by_path( 'contact-us', OBJECT, 'page' );
		if ( $real_page && 'publish' === $real_page->post_status ) {
			return;
		}
		$template = get_template_directory() . '/page-contact-us.php';
		if ( file_exists( $template ) ) {
			global $wp_query;
			status_header( 200 );
			$wp_query->is_404  = false;
			$wp_query->is_page = true;
			include $template;
			exit;
		}
	}

	// Always redirect old about slugs to the canonical /about-us/
	if ( 'ueber-mich' === $lower || 'ueber-uns' === $lower || 'about' === $lower ) {
		wp_safe_redirect( home_url( '/about-us/' ), 301 );
		exit;
	}

	if ( 'about-us' === $lower ) {
		$real_page = get_page_by_path( 'about-us', OBJECT, 'page' );
		if ( $real_page && 'publish' === $real_page->post_status ) {
			return;
		}
		$template = get_template_directory() . '/page-about-us.php';
		if ( file_exists( $template ) ) {
			global $wp_query;
			status_header( 200 );
			$wp_query->is_404  = false;
			$wp_query->is_page = true;
			include $template;
			exit;
		}
	}

	// Zero-404 virtual fallback for selected managed legal pages if rewrite rules haven't flushed yet
	if ( function_exists( 'ysf_get_pages_catalog' ) && function_exists( 'ysf_get_selected_page_slugs' ) ) {
		$catalog  = ysf_get_pages_catalog();
		$selected = ysf_get_selected_page_slugs();
		if ( isset( $catalog[ $lower ] ) && in_array( $lower, $selected, true ) && ! get_page_by_path( $lower, OBJECT, 'page' ) ) {
			global $wp_query;
			status_header( 200 );
			$wp_query->is_404  = false;
			$wp_query->is_page = true;
			get_header();
			?>
			<main id="primary" class="site-main">
				<article class="page type-page status-publish">
					<header class="page-header-banner">
						<div class="container">
							<h1 class="page-header-banner__title"><?php echo esc_html( $catalog[ $lower ]['title'] ); ?></h1>
						</div>
					</header>
					<div class="single-post-container" style="padding-top: 60px;">
						<div class="entry-content">
							<?php echo wp_kses_post( do_shortcode( ysf_get_general_page_content( $lower ) ) ); ?>
						</div>
					</div>
				</article>
			</main>
			<?php
			get_footer();
			exit;
		}
	}
}
add_action( 'template_redirect', 'ysf_pages_auto_router', 1 );




/**
 * Ultimate PageSpeed & Core Web Vitals Performance Engine
 */
function ysf_cleanup_head_bloat() {
	// Remove WordPress Emoji script and CSS
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'admin_print_styles', 'print_emoji_styles' );
	remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
	remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
	remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );

	// Remove XML-RPC RSD, WLW Manifest, WP Version Generator
	remove_action( 'wp_head', 'rsd_link' );
	remove_action( 'wp_head', 'wlwmanifest_link' );
	remove_action( 'wp_head', 'wp_generator' );
	remove_action( 'wp_head', 'wp_shortlink_wp_head' );
	remove_action( 'wp_head', 'rest_output_link_wp_head', 10 );
	remove_action( 'wp_head', 'wp_oembed_add_discovery_links', 10 );
}
add_action( 'init', 'ysf_cleanup_head_bloat' );

// Remove jQuery Migrate for guests (speeds up mobile parsing)
function ysf_remove_jquery_migrate( $scripts ) {
	if ( ! is_admin() && isset( $scripts->registered['jquery'] ) ) {
		$script = $scripts->registered['jquery'];
		if ( ! empty( $script->deps ) ) {
			$script->deps = array_diff( $script->deps, array( 'jquery-migrate' ) );
		}
	}
}
add_action( 'wp_default_scripts', 'ysf_remove_jquery_migrate' );

// Force Native Lazy Loading for all images & iframe embeds
add_filter( 'wp_lazy_loading_enabled', '__return_true' );

// Add decoding=async to all images
function ysf_add_async_decoding_to_images( $attr ) {
	if ( ! isset( $attr['decoding'] ) ) {
		$attr['decoding'] = 'async';
	}
	return $attr;
}
add_filter( 'wp_get_attachment_image_attributes', 'ysf_add_async_decoding_to_images' );
