<?php
/**
 * Reservations page.
 *
 * @package EmberOak
 */

get_header();
eo_page_header( __( 'Book a table', 'ember-oak' ), __( 'Pick a date and party size, choose a time from live availability, and you are done in under a minute.', 'ember-oak' ), 'dining-2' );
?>
<div class="container section res-page">
	<div class="res-page__form">
		<?php
		while ( have_posts() ) :
			the_post();
			the_content();
		endwhile;
		?>
	</div>
	<aside class="res-page__aside" aria-labelledby="res-know">
		<h2 id="res-know" class="h4"><?php esc_html_e( 'Good to know', 'ember-oak' ); ?></h2>
		<ul class="check-list">
			<li><?php esc_html_e( 'Online bookings for up to 8 guests.', 'ember-oak' ); ?></li>
			<li><?php esc_html_e( 'Tables are yours for 90 minutes.', 'ember-oak' ); ?></li>
			<li><?php esc_html_e( 'Change or cancel any time with your private link.', 'ember-oak' ); ?></li>
			<li><?php esc_html_e( 'Step-free entrance and accessible restroom.', 'ember-oak' ); ?></li>
		</ul>
		<h2 class="h4"><?php esc_html_e( 'Hours', 'ember-oak' ); ?></h2>
		<?php eo_hours_list( 'hours--compact' ); ?>
		<p><a class="link-arrow" href="<?php echo esc_url( home_url( '/events/' ) ); ?>"><?php esc_html_e( 'Larger group? Private dining', 'ember-oak' ); ?></a></p>
	</aside>
</div>
<?php
get_footer();
