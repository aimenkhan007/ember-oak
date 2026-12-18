<?php
/**
 * Search form.
 *
 * @package EmberOak
 */

$eo_search_id = wp_unique_id( 'search-' );
?>
<form role="search" method="get" class="search-form" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<label class="field__label" for="<?php echo esc_attr( $eo_search_id ); ?>"><?php esc_html_e( 'Search the site', 'ember-oak' ); ?></label>
	<div class="search-form__row">
		<input class="input" type="search" id="<?php echo esc_attr( $eo_search_id ); ?>" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="<?php esc_attr_e( 'Octopus, vegan, cheesecake…', 'ember-oak' ); ?>">
		<button class="btn btn--ember" type="submit"><?php esc_html_e( 'Search', 'ember-oak' ); ?></button>
	</div>
</form>
