<?php
/**
 * Contact: hours, map link, parking, accessibility, FAQ.
 *
 * @package EmberOak
 */

get_header();
eo_page_header( __( 'Contact & visit', 'ember-oak' ), __( 'Hours, directions, parking and accessibility.', 'ember-oak' ), 'dining-3' );
$eo_info = eo_restaurant();
?>
<div class="container section contact">
	<div class="contact__grid">
		<section aria-labelledby="c-hours">
			<h2 class="h3" id="c-hours"><?php esc_html_e( 'Hours', 'ember-oak' ); ?></h2>
			<?php eo_hours_list(); ?>
		</section>
		<section aria-labelledby="c-find">
			<h2 class="h3" id="c-find"><?php esc_html_e( 'Find us', 'ember-oak' ); ?></h2>
			<?php eo_address(); ?>
			<p><a class="link-arrow" href="<?php echo esc_url( $eo_info['map_url'] ); ?>" rel="noopener"><?php esc_html_e( 'Open in OpenStreetMap', 'ember-oak' ); ?></a></p>
			<p class="muted"><?php esc_html_e( 'The address is fictional, so the map will not find it.', 'ember-oak' ); ?></p>
		</section>
		<section aria-labelledby="c-park">
			<h2 class="h3" id="c-park"><?php esc_html_e( 'Parking', 'ember-oak' ); ?></h2>
			<p><?php esc_html_e( 'Cinder Row car park is a two-minute walk and free after 6 pm. Two accessible bays are right outside the door. Bike racks by the side gate.', 'ember-oak' ); ?></p>
		</section>
		<section aria-labelledby="c-access">
			<h2 class="h3" id="c-access"><?php esc_html_e( 'Accessibility', 'ember-oak' ); ?></h2>
			<ul class="check-list">
				<li><?php esc_html_e( 'Step-free entrance and dining room', 'ember-oak' ); ?></li>
				<li><?php esc_html_e( 'Accessible restroom on the ground floor', 'ember-oak' ); ?></li>
				<li><?php esc_html_e( 'Lowered section at the bar', 'ember-oak' ); ?></li>
				<li><?php esc_html_e( 'Large-print menus on request; assistance dogs welcome', 'ember-oak' ); ?></li>
				<li><?php esc_html_e( 'The dining room is dimly lit; ask for a table near the windows', 'ember-oak' ); ?></li>
			</ul>
		</section>
	</div>

	<section class="faq" aria-labelledby="faq-title">
		<h2 class="section-title" id="faq-title"><?php esc_html_e( 'Questions', 'ember-oak' ); ?></h2>
		<?php foreach ( ( function_exists( 'eo_faqs' ) ? eo_faqs() : array() ) as $eo_f ) : ?>
			<details class="faq__item">
				<summary><?php echo esc_html( $eo_f['q'] ); ?></summary>
				<p><?php echo esc_html( $eo_f['a'] ); ?></p>
			</details>
		<?php endforeach; ?>
	</section>
	<?php eo_demo_notice(); ?>
</div>
<?php
get_footer();
