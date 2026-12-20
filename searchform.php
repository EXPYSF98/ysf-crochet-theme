<?php if ( ! defined( 'ABSPATH' ) ) { exit; } ?>
<form role="search" method="get" class="search-form" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<label class="sr-only" for="search-input"><?php echo esc_html( ysf_t( 'search', 'Suchen' ) ); ?></label>
	<input type="search" id="search-input" class="search-field" placeholder="<?php echo esc_attr( ysf_t( 'search_placeholder', 'Search crochet patterns...' ) ); ?>" value="<?php echo get_search_query(); ?>" name="s" style="padding: 12px 18px; border: 1px solid var(--clr-border); border-radius: var(--radius-pill) 0 0 var(--radius-pill); outline: none; font-family: var(--ff-body); font-size: 0.95rem; width: 280px;" />
	<button type="submit" class="btn btn--primary" style="border-radius: 0 var(--radius-pill) var(--radius-pill) 0; padding: 12px 24px;"><?php echo esc_html( ysf_t( 'search', 'Suchen' ) ); ?></button>
</form>
