<?php
/**
 * Site header.
 *
 * @package EmberOak
 */

$eo_cart_count = ( function_exists( 'WC' ) && WC()->cart ) ? WC()->cart->get_cart_contents_count() : 0;
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#14110F">
<link rel="icon" href="<?php echo esc_url( EO_THEME_URI . '/assets/img/favicon.svg' ); ?>" type="image/svg+xml">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#main"><?php esc_html_e( 'Skip to content', 'ember-oak' ); ?></a>
<div class="demo-bar" role="note">
	<strong><?php esc_html_e( 'Demo restaurant, fictional brand.', 'ember-oak' ); ?></strong>
	<span><?php esc_html_e( 'No payments, no real bookings, no emails sent.', 'ember-oak' ); ?></span>
</div>
<header class="site-header" data-header>
	<div class="site-header__inner container">
		<a class="brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
			<span class="brand__word">Ember</span> <span class="brand__amp" aria-hidden="true">&amp;</span><span class="screen-reader-text">and</span> <span class="brand__word">Oak</span>
		</a>
		<nav class="nav-primary" aria-label="<?php esc_attr_e( 'Primary', 'ember-oak' ); ?>">
			<?php eo_nav( 'primary', 'nav-list' ); ?>
		</nav>
		<div class="header-actions">
			<button class="cart-toggle" type="button" aria-controls="cart-drawer" aria-expanded="false" data-cart-toggle>
				<svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M6 7h12l-1 13H7L6 7Z"/><path d="M9 7a3 3 0 0 1 6 0"/></svg>
				<span class="screen-reader-text"><?php esc_html_e( 'Your order, items:', 'ember-oak' ); ?></span>
				<span class="cart-count" data-cart-count><?php echo (int) $eo_cart_count; ?></span>
			</button>
			<a class="btn btn--ember btn--magnetic header-book" href="<?php echo esc_url( home_url( '/reservations/' ) ); ?>" data-magnetic><?php esc_html_e( 'Book a table', 'ember-oak' ); ?></a>
			<button class="nav-toggle" type="button" aria-controls="nav-drawer" aria-expanded="false" aria-label="<?php esc_attr_e( 'Menu', 'ember-oak' ); ?>" data-nav-toggle>
				<span class="nav-toggle__bars" aria-hidden="true"></span>
				<span class="nav-toggle__label"><?php esc_html_e( 'Menu', 'ember-oak' ); ?></span>
			</button>
		</div>
	</div>
</header>

<dialog class="drawer drawer--nav" id="nav-drawer" aria-label="<?php esc_attr_e( 'Site navigation', 'ember-oak' ); ?>" data-drawer>
	<div class="drawer__head">
		<span class="drawer__title"><?php esc_html_e( 'Navigate', 'ember-oak' ); ?></span>
		<button class="drawer__close" type="button" data-drawer-close><span aria-hidden="true">×</span><span class="screen-reader-text"><?php esc_html_e( 'Close navigation', 'ember-oak' ); ?></span></button>
	</div>
	<nav aria-label="<?php esc_attr_e( 'Mobile', 'ember-oak' ); ?>">
		<?php eo_nav( 'primary', 'drawer-nav' ); ?>
	</nav>
	<div class="drawer__actions">
		<a class="btn btn--ember" href="<?php echo esc_url( home_url( '/reservations/' ) ); ?>"><?php esc_html_e( 'Book a table', 'ember-oak' ); ?></a>
		<a class="btn btn--ghost" href="<?php echo esc_url( home_url( '/order/' ) ); ?>"><?php esc_html_e( 'Order pickup', 'ember-oak' ); ?></a>
	</div>
	<?php eo_hours_list( 'hours--compact' ); ?>
</dialog>

<main id="main" class="site-main" tabindex="-1">
