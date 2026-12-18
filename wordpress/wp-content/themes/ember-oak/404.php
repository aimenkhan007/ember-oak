<?php
/**
 * 404 template.
 *
 * @package EmberOak
 */

get_header();
eo_page_header( __( 'This table is empty', 'ember-oak' ), __( 'The page you were looking for has burned down to embers, or never existed.', 'ember-oak' ) );
?>
<div class="container section">
	<div class="prose">
		<p><?php esc_html_e( 'Try one of these instead, or search below.', 'ember-oak' ); ?></p>
		<div class="button-row">
			<a class="btn btn--ember" href="<?php echo esc_url( home_url( '/menu/' ) ); ?>"><?php esc_html_e( 'See the menu', 'ember-oak' ); ?></a>
			<a class="btn btn--ghost" href="<?php echo esc_url( home_url( '/reservations/' ) ); ?>"><?php esc_html_e( 'Book a table', 'ember-oak' ); ?></a>
			<a class="btn btn--ghost" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'ember-oak' ); ?></a>
		</div>
		<?php get_search_form(); ?>
	</div>
</div>
<?php
get_footer();
