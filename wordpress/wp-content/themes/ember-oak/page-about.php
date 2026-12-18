<?php
/**
 * About.
 *
 * @package EmberOak
 */

get_header();
eo_page_header( __( 'About Ember & Oak', 'ember-oak' ), __( 'One oven, one long grill, a lot of oak.', 'ember-oak' ), 'dining-1' );
?>
<div class="container section about">
	<div class="about__grid">
		<div class="prose">
			<?php
			while ( have_posts() ) :
				the_post();
				the_content();
			endwhile;
			?>
		</div>
		<figure class="about__figure">
			<?php echo eo_img( 'kitchen-3', array( 'sizes' => '(min-width: 900px) 40vw, 100vw' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<figcaption><?php esc_html_e( 'Finishing plates at the pass (stock photo).', 'ember-oak' ); ?></figcaption>
		</figure>
	</div>
	<h2 class="section-title"><?php esc_html_e( 'The (fictional) team', 'ember-oak' ); ?></h2>
	<ul class="team">
		<li class="card"><h3><?php esc_html_e( 'Mara Quill', 'ember-oak' ); ?></h3><p class="muted"><?php esc_html_e( 'Head of fire', 'ember-oak' ); ?></p><p><?php esc_html_e( 'Lights the oven at noon and decides when it is ready.', 'ember-oak' ); ?></p></li>
		<li class="card"><h3><?php esc_html_e( 'Theo Ashdown', 'ember-oak' ); ?></h3><p class="muted"><?php esc_html_e( 'Grill', 'ember-oak' ); ?></p><p><?php esc_html_e( 'Runs the three heat zones and the cast iron.', 'ember-oak' ); ?></p></li>
		<li class="card"><h3><?php esc_html_e( 'Ines Cole', 'ember-oak' ); ?></h3><p class="muted"><?php esc_html_e( 'Front of house', 'ember-oak' ); ?></p><p><?php esc_html_e( 'Knows every table and every allergy.', 'ember-oak' ); ?></p></li>
	</ul>
	<p class="sample-label"><?php esc_html_e( 'Names and roles are fictional. No photos of people are used on this site.', 'ember-oak' ); ?></p>
	<?php eo_demo_notice(); ?>
</div>
<?php
get_footer();
