<?php
/**
 * Printable demo gift card.
 *
 * @package EmberOak
 */

get_header();
$eo_card = function_exists( 'eo_gift_card_print_data' ) ? eo_gift_card_print_data() : null;
?>
<div class="container section">
	<?php if ( ! $eo_card ) : ?>
		<?php eo_page_header( __( 'Gift card not found', 'ember-oak' ), __( 'Open this page from the link on your order confirmation.', 'ember-oak' ) ); ?>
	<?php else : ?>
		<div class="print-card" aria-labelledby="gc-title">
			<p class="print-card__brand">Ember <span>&amp;</span> Oak</p>
			<h1 class="print-card__title" id="gc-title"><?php esc_html_e( 'Gift card', 'ember-oak' ); ?></h1>
			<p class="print-card__amount">$<?php echo (int) $eo_card['amount']; ?></p>
			<p class="print-card__to"><?php echo esc_html( sprintf( /* translators: %s name */ __( 'For %s', 'ember-oak' ), $eo_card['recipient'] ) ); ?></p>
			<?php if ( $eo_card['message'] ) : ?>
				<blockquote class="print-card__message"><p><?php echo esc_html( $eo_card['message'] ); ?></p></blockquote>
			<?php endif; ?>
			<?php if ( $eo_card['from'] ) : ?>
				<p class="print-card__from">— <?php echo esc_html( $eo_card['from'] ); ?></p>
			<?php endif; ?>
			<p class="print-card__code"><span><?php esc_html_e( 'Code', 'ember-oak' ); ?></span> <strong data-gc-code><?php echo esc_html( $eo_card['code'] ); ?></strong></p>
			<p class="print-card__warning"><?php esc_html_e( 'DEMO ONLY: this code has no value and cannot be redeemed. Ember & Oak is a demo restaurant, fictional brand.', 'ember-oak' ); ?></p>
		</div>
		<p class="no-print"><button class="btn btn--ember" type="button" data-print><?php esc_html_e( 'Print gift card', 'ember-oak' ); ?></button></p>
	<?php endif; ?>
</div>
<?php
get_footer();
