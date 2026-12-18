<?php
/**
 * Dish card. Lifts and reveals ingredients on hover or keyboard focus.
 *
 * @package EmberOak
 *
 * @var array $args { dish: array, heading?: string, sizes?: string }
 */

$eo_d     = $args['dish'];
$eo_tag   = $args['heading'] ?? 'h3';
$eo_has_m = $eo_d['modifiers']['spice'] || $eo_d['modifiers']['addons'];
?>
<article class="dish-card" data-dish data-dish-id="<?php echo (int) $eo_d['id']; ?>" data-course="<?php echo esc_attr( $eo_d['course'] ); ?>" data-diet="<?php echo esc_attr( implode( ' ', array_keys( $eo_d['dietary'] ) ) ); ?>">
	<div class="dish-card__media">
		<?php echo eo_img( $eo_d['image'], array( 'sizes' => $args['sizes'] ?? '(min-width: 1100px) 360px, (min-width: 640px) 45vw, 92vw', 'alt' => '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<?php if ( $eo_d['spice'] ) : ?>
			<span class="dish-card__badge"><?php echo eo_spice_badge( $eo_d['spice'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
		<?php endif; ?>
	</div>
	<div class="dish-card__body">
		<div class="dish-card__head">
			<<?php echo esc_html( $eo_tag ); ?> class="dish-card__title">
				<a href="<?php echo esc_url( $eo_d['url'] ); ?>" data-dish-open aria-haspopup="dialog"><?php echo esc_html( $eo_d['name'] ); ?></a>
			</<?php echo esc_html( $eo_tag ); ?>>
			<p class="dish-card__price"><?php echo esc_html( eo_price( $eo_d['price'] ) ); ?></p>
		</div>
		<?php if ( $eo_d['dietary'] ) : ?>
			<ul class="tags tags--small" aria-label="<?php esc_attr_e( 'Dietary', 'ember-oak' ); ?>">
				<?php foreach ( $eo_d['dietary'] as $eo_slug => $eo_name ) : ?>
					<li class="tag tag--<?php echo esc_attr( $eo_slug ); ?>"><?php echo esc_html( $eo_name ); ?></li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
		<p class="dish-card__story"><?php echo esc_html( $eo_d['story'] ); ?></p>
		<div class="dish-card__reveal">
			<p><span class="dish-card__reveal-label"><?php esc_html_e( 'Ingredients:', 'ember-oak' ); ?></span> <?php echo esc_html( implode( ', ', $eo_d['ingredients'] ) ); ?></p>
		</div>
		<?php if ( ! empty( $eo_d['product_id'] ) ) : ?>
			<div class="dish-card__actions">
				<button class="btn btn--small btn--ember" type="button" data-add-to-order data-product="<?php echo (int) $eo_d['product_id']; ?>" data-has-modifiers="<?php echo $eo_has_m ? '1' : '0'; ?>">
					<?php esc_html_e( 'Add to order', 'ember-oak' ); ?><span class="screen-reader-text">: <?php echo esc_html( $eo_d['name'] ); ?></span>
				</button>
			</div>
		<?php endif; ?>
	</div>
	<template data-dish-detail><?php get_template_part( 'template-parts/dish-detail', null, array( 'dish' => $eo_d, 'heading' => 'h2' ) ); ?></template>
</article>
