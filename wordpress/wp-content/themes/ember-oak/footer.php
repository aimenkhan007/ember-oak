<?php
/**
 * Site footer.
 *
 * @package EmberOak
 */

?>
</main>

<footer class="site-footer">
	<div class="container site-footer__grid">
		<div class="site-footer__brand">
			<p class="brand brand--footer"><span>Ember</span> <span class="brand__amp" aria-hidden="true">&amp;</span><span class="screen-reader-text">and</span> <span>Oak</span></p>
			<p><?php esc_html_e( 'A wood-fired kitchen and bar. Everything here is cooked over oak.', 'ember-oak' ); ?></p>
			<?php eo_demo_notice( __( 'No payments, no real bookings, no emails sent. Reviews are sample content.', 'ember-oak' ) ); ?>
		</div>
		<div>
			<h2 class="site-footer__heading"><?php esc_html_e( 'Hours', 'ember-oak' ); ?></h2>
			<?php eo_hours_list(); ?>
		</div>
		<div>
			<h2 class="site-footer__heading"><?php esc_html_e( 'Find us', 'ember-oak' ); ?></h2>
			<?php eo_address(); ?>
		</div>
		<div>
			<h2 class="site-footer__heading"><?php esc_html_e( 'Explore', 'ember-oak' ); ?></h2>
			<?php eo_nav( 'footer', 'footer-nav' ); ?>
			<ul class="footer-nav footer-nav--small">
				<li><a href="<?php echo esc_url( home_url( '/reservations/' ) ); ?>"><?php esc_html_e( 'Book a table', 'ember-oak' ); ?></a></li>
				<li><a href="<?php echo esc_url( home_url( '/order-status/' ) ); ?>"><?php esc_html_e( 'Order status', 'ember-oak' ); ?></a></li>
				<li><a href="https://github.com/aimenkhan007/ember-oak/blob/main/assets/credits.md"><?php esc_html_e( 'Image credits', 'ember-oak' ); ?></a></li>
			</ul>
		</div>
	</div>
	<div class="container site-footer__legal">
		<p class="attribution"><?php echo esc_html( eo_attribution() ); ?></p>
		<p>© <?php echo esc_html( gmdate( 'Y' ) ); ?> Ember &amp; Oak (fictional). <?php esc_html_e( 'Photos: Pixabay, credited in the repository.', 'ember-oak' ); ?></p>
	</div>
</footer>

<?php get_template_part( 'template-parts/cart-drawer' ); ?>
<?php wp_footer(); ?>
</body>
</html>
