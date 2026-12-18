<?php
/**
 * Menu page: course tabs, dietary filters, dish cards, detail modal, Add to order.
 *
 * @package EmberOak
 */

get_header();
eo_page_header( __( 'Menu', 'ember-oak' ), __( 'Everything passes through the fire. Filter by course or diet, open a dish for the full story, and add it to a pickup order.', 'ember-oak' ), 'kitchen-2' );
$eo_courses = function_exists( 'eo_get_courses' ) ? eo_get_courses() : array();
$eo_total   = function_exists( 'eo_get_dishes' ) ? count( eo_get_dishes() ) : 0;
?>
<div class="container section menu-page" data-menu>
	<?php do_action( 'eo_notices' ); ?>
	<?php get_template_part( 'template-parts/menu-filters', null, array( 'courses' => $eo_courses, 'total' => $eo_total ) ); ?>
	<?php get_template_part( 'template-parts/menu-sections', null, array( 'courses' => $eo_courses ) ); ?>
	<?php eo_demo_notice( __( 'Prices and dishes are fictional.', 'ember-oak' ) ); ?>
</div>
<?php
get_template_part( 'template-parts/dish-modal' );
get_footer();
