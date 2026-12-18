<?php
/**
 * Dish content model: post type, taxonomies, meta, admin box, product mirror.
 *
 * @package EOCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register the Dish post type and its taxonomies and meta.
 */
function eo_register_content_types() {
	register_post_type(
		'eo_dish',
		array(
			'labels'        => array(
				'name'          => __( 'Dishes', 'eo-core' ),
				'singular_name' => __( 'Dish', 'eo-core' ),
				'add_new_item'  => __( 'Add dish', 'eo-core' ),
				'edit_item'     => __( 'Edit dish', 'eo-core' ),
				'all_items'     => __( 'All dishes', 'eo-core' ),
			),
			'public'        => true,
			'show_in_rest'  => true,
			'menu_icon'     => 'dashicons-carrot',
			'menu_position' => 21,
			'supports'      => array( 'title', 'editor', 'excerpt', 'page-attributes' ),
			'rewrite'       => array( 'slug' => 'dish' ),
			'has_archive'   => false,
		)
	);
	register_taxonomy(
		'eo_course',
		'eo_dish',
		array(
			'labels'            => array(
				'name'          => __( 'Courses', 'eo-core' ),
				'singular_name' => __( 'Course', 'eo-core' ),
			),
			'hierarchical'      => true,
			'show_in_rest'      => true,
			'show_admin_column' => true,
			'rewrite'           => array( 'slug' => 'course' ),
		)
	);
	register_taxonomy(
		'eo_dietary',
		'eo_dish',
		array(
			'labels'            => array(
				'name'          => __( 'Dietary tags', 'eo-core' ),
				'singular_name' => __( 'Dietary tag', 'eo-core' ),
			),
			'hierarchical'      => false,
			'show_in_rest'      => true,
			'show_admin_column' => true,
			'rewrite'           => array( 'slug' => 'diet' ),
		)
	);

	$auth = fn() => current_user_can( 'edit_posts' );
	$meta = array(
		'_eo_price'            => array( 'type' => 'number' ),
		'_eo_spice'            => array( 'type' => 'integer' ),
		'_eo_spice_adjustable' => array( 'type' => 'boolean' ),
		'_eo_story'            => array( 'type' => 'string' ),
		'_eo_ingredients'      => array( 'type' => 'string' ),
		'_eo_image'            => array( 'type' => 'string' ),
		'_eo_addons'           => array( 'type' => 'string' ),
		'_eo_featured'         => array( 'type' => 'boolean' ),
		'_eo_product_id'       => array( 'type' => 'integer' ),
	);
	foreach ( $meta as $key => $schema ) {
		register_post_meta(
			'eo_dish',
			$key,
			array(
				'type'          => $schema['type'],
				'single'        => true,
				'show_in_rest'  => true,
				'auth_callback' => $auth,
			)
		);
	}
}
add_action( 'init', 'eo_register_content_types' );

/**
 * Spice choices offered as a modifier.
 *
 * @return array<string,string>
 */
function eo_spice_options() {
	return array(
		'mild'   => __( 'Mild', 'eo-core' ),
		'medium' => __( 'Medium', 'eo-core' ),
		'hot'    => __( 'Hot', 'eo-core' ),
	);
}

/**
 * Dish as an array for templates, schema and the cart.
 *
 * @param int|WP_Post $post Dish.
 * @return array<string, mixed>|null
 */
function eo_get_dish( $post ) {
	$post = get_post( $post );
	if ( ! $post || 'eo_dish' !== $post->post_type ) {
		return null;
	}
	$id      = $post->ID;
	$courses = get_the_terms( $id, 'eo_course' );
	$diets   = get_the_terms( $id, 'eo_dietary' );
	$course  = ( $courses && ! is_wp_error( $courses ) ) ? $courses[0] : null;
	$dietary = array();
	if ( $diets && ! is_wp_error( $diets ) ) {
		$order = array( 'vegetarian', 'vegan', 'gluten-free', 'spicy' );
		usort( $diets, fn( $a, $b ) => array_search( $a->slug, $order, true ) <=> array_search( $b->slug, $order, true ) );
		foreach ( $diets as $t ) {
			$dietary[ $t->slug ] = $t->name;
		}
	}
	$spice  = (int) get_post_meta( $id, '_eo_spice', true );
	$addons = json_decode( (string) get_post_meta( $id, '_eo_addons', true ), true );
	$adjust = (bool) get_post_meta( $id, '_eo_spice_adjustable', true );
	return array(
		'id'            => $id,
		'slug'          => $post->post_name,
		'name'          => get_the_title( $id ),
		'url'           => get_permalink( $id ),
		'course'        => $course ? $course->slug : '',
		'course_name'   => $course ? $course->name : '',
		'dietary'       => $dietary,
		'price'         => (float) get_post_meta( $id, '_eo_price', true ),
		'spice'         => $spice,
		'default_spice' => array( 0 => 'mild', 1 => 'mild', 2 => 'medium', 3 => 'hot' )[ min( 3, $spice ) ],
		'story'         => (string) get_post_meta( $id, '_eo_story', true ),
		'ingredients'   => array_values( array_filter( array_map( 'trim', explode( ',', (string) get_post_meta( $id, '_eo_ingredients', true ) ) ) ) ),
		'image'         => (string) get_post_meta( $id, '_eo_image', true ),
		'featured'      => (bool) get_post_meta( $id, '_eo_featured', true ),
		'product_id'    => (int) get_post_meta( $id, '_eo_product_id', true ),
		'modifiers'     => array(
			'spice'  => $adjust,
			'addons' => is_array( $addons ) ? $addons : array(),
		),
	);
}

/**
 * Dishes, ordered by course then menu order.
 *
 * @param array<string, mixed> $args course (slug), featured (bool).
 * @return array<int, array<string, mixed>>
 */
function eo_get_dishes( $args = array() ) {
	$query = array(
		'post_type'      => 'eo_dish',
		'post_status'    => 'publish',
		'posts_per_page' => 100,
		'orderby'        => array(
			'menu_order' => 'ASC',
			'title'      => 'ASC',
		),
		'no_found_rows'  => true,
	);
	if ( ! empty( $args['course'] ) ) {
		$query['tax_query'] = array( array( 'taxonomy' => 'eo_course', 'field' => 'slug', 'terms' => $args['course'] ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	}
	if ( ! empty( $args['featured'] ) ) {
		$query['meta_query'] = array( array( 'key' => '_eo_featured', 'value' => '1' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	}
	return array_values( array_filter( array_map( 'eo_get_dish', get_posts( $query ) ) ) );
}

/**
 * Courses in menu order.
 *
 * @return WP_Term[]
 */
function eo_get_courses() {
	$terms = get_terms(
		array(
			'taxonomy'   => 'eo_course',
			'hide_empty' => true,
			'meta_key'   => 'eo_order', // phpcs:ignore WordPress.DB.SlowDBQuery
			'orderby'    => 'meta_value_num',
			'order'      => 'ASC',
		)
	);
	return is_wp_error( $terms ) ? array() : $terms;
}

/**
 * Dish linked to a WooCommerce product.
 *
 * @param int $product_id Product ID.
 * @return array<string, mixed>|null
 */
function eo_dish_for_product( $product_id ) {
	$dish_id = (int) get_post_meta( (int) $product_id, '_eo_dish_id', true );
	return $dish_id ? eo_get_dish( $dish_id ) : null;
}

/**
 * Create or update the WooCommerce simple product that mirrors a dish.
 *
 * @param int $dish_id Dish post ID.
 * @return int Product ID (0 when WooCommerce is unavailable).
 */
function eo_sync_dish_product( $dish_id ) {
	static $syncing = false;
	if ( $syncing || ! class_exists( 'WC_Product_Simple' ) ) {
		return 0;
	}
	$dish = get_post( $dish_id );
	if ( ! $dish || 'eo_dish' !== $dish->post_type ) {
		return 0;
	}
	$syncing    = true;
	$product_id = (int) get_post_meta( $dish_id, '_eo_product_id', true );
	$product    = $product_id ? wc_get_product( $product_id ) : null;
	if ( ! $product ) {
		$product = new WC_Product_Simple();
	}
	$product->set_name( $dish->post_title );
	$product->set_slug( 'dish-' . $dish->post_name );
	$product->set_status( 'publish' === $dish->post_status ? 'publish' : 'draft' );
	$product->set_regular_price( (string) (float) get_post_meta( $dish_id, '_eo_price', true ) );
	$product->set_virtual( true ); // Pickup only: nothing ships.
	$product->set_sold_individually( false );
	$product->set_catalog_visibility( 'hidden' ); // The menu is the storefront.
	$product->set_short_description( (string) get_post_meta( $dish_id, '_eo_story', true ) );
	$product->set_sku( 'EO-' . strtoupper( substr( md5( $dish->post_name ), 0, 8 ) ) );
	$product->update_meta_data( '_eo_dish_id', $dish_id );
	$product_id = $product->save();
	update_post_meta( $dish_id, '_eo_product_id', $product_id );
	$syncing = false;
	return $product_id;
}

add_action(
	'save_post_eo_dish',
	function ( $post_id, $post ) {
		if ( wp_is_post_revision( $post_id ) || 'auto-draft' === $post->post_status ) {
			return;
		}
		eo_sync_dish_product( $post_id );
	},
	20,
	2
);

// Price or title edited on the product side: copy back so menu and shop never disagree.
add_action(
	'woocommerce_update_product',
	function ( $product_id ) {
		static $running = false;
		$dish_id = (int) get_post_meta( $product_id, '_eo_dish_id', true );
		if ( $running || ! $dish_id ) {
			return;
		}
		$running = true;
		$product = wc_get_product( $product_id );
		if ( $product && (float) $product->get_regular_price() !== (float) get_post_meta( $dish_id, '_eo_price', true ) ) {
			update_post_meta( $dish_id, '_eo_price', (float) $product->get_regular_price() );
		}
		$running = false;
	}
);

// Trashing a dish hides its product.
add_action(
	'wp_trash_post',
	function ( $post_id ) {
		if ( 'eo_dish' === get_post_type( $post_id ) && class_exists( 'WooCommerce' ) ) {
			$product = wc_get_product( (int) get_post_meta( $post_id, '_eo_product_id', true ) );
			if ( $product ) {
				$product->set_status( 'draft' );
				$product->save();
			}
		}
	}
);

// ---------------------------------------------------------------------------
// Admin meta box (works in the block editor as a legacy box).
// ---------------------------------------------------------------------------

add_action(
	'add_meta_boxes_eo_dish',
	function () {
		add_meta_box( 'eo-dish-details', __( 'Dish details', 'eo-core' ), 'eo_dish_meta_box', 'eo_dish', 'normal', 'high' );
	}
);

/**
 * Meta box markup.
 *
 * @param WP_Post $post Dish.
 */
function eo_dish_meta_box( $post ) {
	wp_nonce_field( 'eo_dish_meta', 'eo_dish_meta_nonce' );
	$v = fn( $k ) => get_post_meta( $post->ID, $k, true );
	?>
	<p><label>Price (USD)<br><input type="number" step="0.5" min="0" name="eo_price" value="<?php echo esc_attr( $v( '_eo_price' ) ); ?>"></label></p>
	<p><label>Spice level (0–3)<br><input type="number" min="0" max="3" name="eo_spice" value="<?php echo esc_attr( $v( '_eo_spice' ) ); ?>"></label></p>
	<p><label><input type="checkbox" name="eo_spice_adjustable" value="1" <?php checked( (bool) $v( '_eo_spice_adjustable' ) ); ?>> Guests can choose spice level</label></p>
	<p><label>Short story<br><textarea name="eo_story" rows="3" class="widefat"><?php echo esc_textarea( $v( '_eo_story' ) ); ?></textarea></label></p>
	<p><label>Ingredients (comma separated)<br><input class="widefat" name="eo_ingredients" value="<?php echo esc_attr( $v( '_eo_ingredients' ) ); ?>"></label></p>
	<p><label>Image key (theme assets)<br><input name="eo_image" value="<?php echo esc_attr( $v( '_eo_image' ) ); ?>"></label></p>
	<p><label><input type="checkbox" name="eo_featured" value="1" <?php checked( (bool) $v( '_eo_featured' ) ); ?>> Featured on the home page</label></p>
	<p>Linked product: <?php echo $v( '_eo_product_id' ) ? '<a href="' . esc_url( get_edit_post_link( (int) $v( '_eo_product_id' ) ) ) . '">#' . (int) $v( '_eo_product_id' ) . '</a>' : 'none yet (created on save)'; ?></p>
	<?php
}

add_action(
	'save_post_eo_dish',
	function ( $post_id ) {
		if ( ! isset( $_POST['eo_dish_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['eo_dish_meta_nonce'] ) ), 'eo_dish_meta' ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		update_post_meta( $post_id, '_eo_price', isset( $_POST['eo_price'] ) ? (float) $_POST['eo_price'] : 0 );
		update_post_meta( $post_id, '_eo_spice', isset( $_POST['eo_spice'] ) ? max( 0, min( 3, (int) $_POST['eo_spice'] ) ) : 0 );
		update_post_meta( $post_id, '_eo_spice_adjustable', ! empty( $_POST['eo_spice_adjustable'] ) );
		update_post_meta( $post_id, '_eo_story', isset( $_POST['eo_story'] ) ? sanitize_textarea_field( wp_unslash( $_POST['eo_story'] ) ) : '' );
		update_post_meta( $post_id, '_eo_ingredients', isset( $_POST['eo_ingredients'] ) ? sanitize_text_field( wp_unslash( $_POST['eo_ingredients'] ) ) : '' );
		update_post_meta( $post_id, '_eo_image', isset( $_POST['eo_image'] ) ? sanitize_key( wp_unslash( $_POST['eo_image'] ) ) : '' );
		update_post_meta( $post_id, '_eo_featured', ! empty( $_POST['eo_featured'] ) );
	},
	10
);
