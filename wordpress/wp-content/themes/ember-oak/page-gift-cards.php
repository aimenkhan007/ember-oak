<?php
/**
 * Gift cards (demo codes, no value).
 *
 * @package EmberOak
 */

get_header();
eo_page_header( __( 'Gift cards', 'ember-oak' ), __( 'A night by the fire, wrapped up. Choose an amount, add a message and print it at home.', 'ember-oak' ), 'giftcard' );
$eo_gc = function_exists( 'eo_gift_card_product_id' ) ? eo_gift_card_product_id() : 0;
?>
<div class="container section giftcards">
	<?php do_action( 'eo_notices' ); ?>
	<div class="giftcards__grid">
		<div class="giftcard-preview" aria-hidden="true">
			<p class="giftcard-preview__brand">Ember <span>&amp;</span> Oak</p>
			<p class="giftcard-preview__amount" data-gc-preview-amount>$50</p>
			<p class="giftcard-preview__to" data-gc-preview-to><?php esc_html_e( 'For someone special', 'ember-oak' ); ?></p>
			<p class="giftcard-preview__demo"><?php esc_html_e( 'DEMO · NO VALUE', 'ember-oak' ); ?></p>
		</div>
		<?php if ( $eo_gc ) : ?>
			<form class="giftcard-form" method="post" action="<?php echo esc_url( get_permalink() ); ?>" data-add-form data-giftcard>
				<input type="hidden" name="add-to-cart" value="<?php echo (int) $eo_gc; ?>">
				<input type="hidden" name="product_id" value="<?php echo (int) $eo_gc; ?>">
				<input type="hidden" name="quantity" value="1">
				<fieldset class="choice-group choice-group--amounts">
					<legend><?php esc_html_e( 'Amount', 'ember-oak' ); ?></legend>
					<?php foreach ( eo_gift_card_amounts() as $eo_amt ) : ?>
						<label class="chip chip--large">
							<input type="radio" name="eo_gc_amount" value="<?php echo (int) $eo_amt; ?>" <?php checked( 50, $eo_amt ); ?> required data-price="<?php echo (int) $eo_amt; ?>">
							<span>$<?php echo (int) $eo_amt; ?></span>
						</label>
					<?php endforeach; ?>
				</fieldset>
				<div class="field"><label class="field__label" for="gc-recipient"><?php esc_html_e( 'Recipient’s name', 'ember-oak' ); ?></label><input class="input" id="gc-recipient" name="eo_gc_recipient" required maxlength="60" data-gc-recipient></div>
				<div class="field"><label class="field__label" for="gc-from"><?php esc_html_e( 'From (optional)', 'ember-oak' ); ?></label><input class="input" id="gc-from" name="eo_gc_from" maxlength="60"></div>
				<div class="field">
					<label class="field__label" for="gc-message"><?php esc_html_e( 'Message (optional)', 'ember-oak' ); ?></label>
					<textarea class="input" id="gc-message" name="eo_gc_message" rows="3" maxlength="200" aria-describedby="gc-message-count"></textarea>
					<p class="field__hint" id="gc-message-count" data-char-count="200"><?php esc_html_e( 'Up to 200 characters.', 'ember-oak' ); ?></p>
				</div>
				<?php eo_demo_notice( __( 'A demo code is generated when the order is confirmed. It has no value and cannot be redeemed.', 'ember-oak' ) ); ?>
				<button class="btn btn--ember btn--large" type="submit" data-add-submit><?php esc_html_e( 'Add gift card to order', 'ember-oak' ); ?></button>
				<p class="dish-form__status" role="status" aria-live="polite" data-form-status></p>
			</form>
		<?php else : ?>
			<p><?php esc_html_e( 'Gift cards need WooCommerce and the Ember & Oak Core plugin.', 'ember-oak' ); ?></p>
		<?php endif; ?>
	</div>
</div>
<?php
get_footer();
