<?php
/**
 * Dish sections by course.
 *
 * @package EmberOak
 *
 * @var array $args { courses: WP_Term[] }
 */

?>
<div id="menu-panel" class="menu-panel" role="tabpanel" aria-labelledby="tab-all" tabindex="-1" data-menu-panel>
	<?php foreach ( $args['courses'] as $eo_c ) : ?>
		<?php $eo_list = eo_get_dishes( array( 'course' => $eo_c->slug ) ); ?>
		<section class="menu-section" id="<?php echo esc_attr( $eo_c->slug ); ?>" data-course-section="<?php echo esc_attr( $eo_c->slug ); ?>" aria-labelledby="h-<?php echo esc_attr( $eo_c->slug ); ?>">
			<h2 class="menu-section__title" id="h-<?php echo esc_attr( $eo_c->slug ); ?>"><?php echo esc_html( $eo_c->name ); ?></h2>
			<div class="dish-grid">
				<?php foreach ( $eo_list as $eo_d ) : ?>
					<?php get_template_part( 'template-parts/dish-card', null, array( 'dish' => $eo_d ) ); ?>
				<?php endforeach; ?>
			</div>
		</section>
	<?php endforeach; ?>
	<div class="menu-empty" data-menu-empty hidden>
		<p><?php esc_html_e( 'No dishes match these filters.', 'ember-oak' ); ?></p>
		<button class="btn btn--ghost" type="button" data-filters-clear><?php esc_html_e( 'Clear filters', 'ember-oak' ); ?></button>
	</div>
</div>
