<?php
/**
 * Course tabs and dietary filter chips (menu and order pages).
 *
 * @package EmberOak
 *
 * @var array $args { courses: WP_Term[], total: int }
 */

$eo_courses = $args['courses'];
?>
<div class="menu-toolbar" data-menu-toolbar>
	<div class="course-tabs" role="tablist" aria-label="<?php esc_attr_e( 'Courses', 'ember-oak' ); ?>" data-course-tabs>
		<button class="course-tab" type="button" role="tab" id="tab-all" aria-selected="true" aria-controls="menu-panel" data-course="all"><?php esc_html_e( 'All', 'ember-oak' ); ?></button>
		<?php foreach ( $eo_courses as $eo_c ) : ?>
			<button class="course-tab" type="button" role="tab" id="tab-<?php echo esc_attr( $eo_c->slug ); ?>" aria-selected="false" aria-controls="menu-panel" tabindex="-1" data-course="<?php echo esc_attr( $eo_c->slug ); ?>"><?php echo esc_html( $eo_c->name ); ?></button>
		<?php endforeach; ?>
	</div>
	<fieldset class="diet-filters">
		<legend class="diet-filters__legend"><?php esc_html_e( 'Dietary filters', 'ember-oak' ); ?></legend>
		<?php
		$eo_diets = array(
			'vegetarian'  => __( 'Vegetarian', 'ember-oak' ),
			'vegan'       => __( 'Vegan', 'ember-oak' ),
			'gluten-free' => __( 'Gluten-free', 'ember-oak' ),
			'spicy'       => __( 'Spicy', 'ember-oak' ),
		);
		foreach ( $eo_diets as $eo_slug => $eo_label ) :
			?>
			<label class="chip">
				<input type="checkbox" value="<?php echo esc_attr( $eo_slug ); ?>" data-diet-filter>
				<span><?php echo esc_html( $eo_label ); ?></span>
			</label>
		<?php endforeach; ?>
		<button class="link-btn" type="button" data-filters-clear hidden><?php esc_html_e( 'Clear filters', 'ember-oak' ); ?></button>
	</fieldset>
	<p class="menu-count" role="status" aria-live="polite" data-menu-count>
		<?php
		/* translators: %d dishes */
		printf( esc_html__( 'Showing all %d dishes', 'ember-oak' ), (int) $args['total'] );
		?>
	</p>
</div>
