<?php
/**
 * Dish detail: used on the single dish page and (inside a <template>) in the menu modal.
 *
 * @package EmberOak
 *
 * @var array $args { dish: array, heading: string }
 */

$eo_d   = $args['dish'];
$eo_h   = in_array( $args['heading'] ?? 'h2', array( 'h1', 'h2' ), true ) ? $args['heading'] : 'h2';
$eo_uid = 'dish-' . (int) $eo_d['id'];
$eo_can_order = ! empty( $eo_d['product_id'] ) && function_exists( 'wc_get_product' );
?>
<div class="dish-detail">
	<p class="dish-detail__course"><?php echo esc_html( $eo_d['course_name'] ); ?></p>
	<<?php echo esc_html( $eo_h ); ?> class="dish-detail__title" id="<?php echo esc_attr( $eo_uid ); ?>-title"><?php echo esc_html( $eo_d['name'] ); ?></<?php echo esc_html( $eo_h ); ?>>
	<p class="dish-detail__price"><?php echo esc_html( eo_price( $eo_d['price'] ) ); ?> <?php echo eo_spice_badge( $eo_d['spice'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>
	<?php if ( $eo_d['dietary'] ) : ?>
		<ul class="tags" aria-label="<?php esc_attr_e( 'Dietary', 'ember-oak' ); ?>">
			<?php foreach ( $eo_d['dietary'] as $eo_slug => $eo_name ) : ?>
				<li class="tag tag--<?php echo esc_attr( $eo_slug ); ?>"><?php echo esc_html( $eo_name ); ?></li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
	<p class="dish-detail__story"><?php echo esc_html( $eo_d['story'] ); ?></p>
	<h3 class="dish-detail__sub"><?php esc_html_e( 'Ingredients', 'ember-oak' ); ?></h3>
	<p class="dish-detail__ingredients"><?php echo esc_html( implode( ', ', $eo_d['ingredients'] ) ); ?></p>

	<?php if ( $eo_can_order ) : ?>
		<form class="dish-form" method="post" action="<?php echo esc_url( get_permalink( $eo_d['id'] ) ); ?>" data-add-form data-base-price="<?php echo esc_attr( $eo_d['price'] ); ?>">
			<input type="hidden" name="add-to-cart" value="<?php echo (int) $eo_d['product_id']; ?>">
			<input type="hidden" name="product_id" value="<?php echo (int) $eo_d['product_id']; ?>">
			<?php if ( $eo_d['modifiers']['spice'] ) : ?>
				<fieldset class="choice-group">
					<legend><?php esc_html_e( 'Spice level', 'ember-oak' ); ?></legend>
					<?php foreach ( eo_spice_options() as $eo_val => $eo_label ) : ?>
						<label class="choice">
							<input type="radio" name="eo_spice" value="<?php echo esc_attr( $eo_val ); ?>" <?php checked( $eo_val, $eo_d['default_spice'] ); ?>>
							<span><?php echo esc_html( $eo_label ); ?></span>
						</label>
					<?php endforeach; ?>
				</fieldset>
			<?php endif; ?>
			<?php if ( $eo_d['modifiers']['addons'] ) : ?>
				<fieldset class="choice-group">
					<legend><?php esc_html_e( 'Add-ons', 'ember-oak' ); ?></legend>
					<?php foreach ( $eo_d['modifiers']['addons'] as $eo_addon ) : ?>
						<label class="choice">
							<input type="checkbox" name="eo_addons[]" value="<?php echo esc_attr( $eo_addon['id'] ); ?>" data-price="<?php echo esc_attr( $eo_addon['price'] ); ?>">
							<span><?php echo esc_html( $eo_addon['label'] ); ?> <span class="choice__price">+<?php echo esc_html( eo_price( $eo_addon['price'] ) ); ?></span></span>
						</label>
					<?php endforeach; ?>
				</fieldset>
			<?php endif; ?>
			<div class="dish-form__row">
				<label class="qty">
					<span class="qty__label"><?php esc_html_e( 'Quantity', 'ember-oak' ); ?></span>
					<input class="input input--qty" type="number" name="quantity" value="1" min="1" max="20" inputmode="numeric">
				</label>
				<button class="btn btn--ember" type="submit" data-add-submit>
					<?php esc_html_e( 'Add to order', 'ember-oak' ); ?> · <span data-form-total><?php echo esc_html( eo_price( $eo_d['price'] ) ); ?></span>
				</button>
			</div>
			<p class="dish-form__status" role="status" aria-live="polite" data-form-status></p>
		</form>
	<?php endif; ?>
</div>
