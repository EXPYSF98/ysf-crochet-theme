<?php if ( ! defined( 'ABSPATH' ) ) { exit; } ?>
<div class="no-results not-found section-pad" style="text-align: center; width: 100%;">
	<h2 class="section__title"><?php echo esc_html( ysf_t( 'no_results', 'Keine Rezepte gefunden' ) ); ?></h2>
	<p class="section__subtitle" style="margin-bottom: 24px;"><?php echo esc_html( ysf_t( 'search_placeholder', 'Leider wurden keine passenden Inhalte für deine Anfrage gefunden. Probiere es mit der Suche:' ) ); ?></p>
	<div style="display: flex; justify-content: center; margin-bottom: 24px;">
		<?php get_search_form(); ?>
	</div>
</div>
