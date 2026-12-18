<?php
/**
 * Home: hero video + embers, menu highlights, pinned story, gallery, sample reviews, gift cards, hours.
 *
 * @package EmberOak
 */

get_header();

$eo_info    = eo_restaurant();
$eo_today   = strtolower( wp_date( 'D' ) );
$eo_tonight = $eo_info['hours'][ substr( $eo_today, 0, 3 ) ] ?? null;
$eo_video   = EO_THEME_URI . '/assets/video/';
$eo_dishes  = function_exists( 'eo_get_dishes' ) ? eo_get_dishes( array( 'featured' => true ) ) : array();
$eo_story   = array(
	array( 'story-1', __( 'The oak', 'ember-oak' ), __( 'Split oak seasons for a year behind the kitchen. It burns hot, clean and slow, and it is the only fuel we use.', 'ember-oak' ) ),
	array( 'story-2', __( 'The embers', 'ember-oak' ), __( 'By five o’clock the fire has settled into a deep bed of embers: the oven runs at full heat and the grill has three zones.', 'ember-oak' ) ),
	array( 'story-3', __( 'The iron', 'ember-oak' ), __( 'Cast iron goes straight into the coals. Meat sears, vegetables blister, butter browns and picks up the smoke.', 'ember-oak' ) ),
	array( 'story-4', __( 'The plate', 'ember-oak' ), __( 'Everything is finished at the pass and sent out while it is still crackling: from fire to plate in minutes.', 'ember-oak' ) ),
);
?>
<section class="hero" data-hero aria-labelledby="hero-title">
	<div class="hero__media">
		<?php
		echo eo_img( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			'hero-poster',
			array(
				'sizes'         => '100vw',
				'loading'       => 'eager',
				'fetchpriority' => 'high',
				'class'         => 'hero__poster',
				'alt'           => '',
			)
		);
		?>
		<video class="hero__video" muted loop playsinline preload="none" aria-hidden="true" tabindex="-1" disableremoteplayback
			data-hero-video data-video-hd="<?php echo esc_url( $eo_video . 'hero-1080.mp4' ); ?>" data-video-sd="<?php echo esc_url( $eo_video . 'hero-720.mp4' ); ?>"></video>
		<div class="hero__shade"></div>
	</div>
	<canvas class="hero__embers" aria-hidden="true" data-embers></canvas>
	<div class="hero__content container">
		<p class="eyebrow"><?php esc_html_e( 'Wood-fired kitchen · Harrow Bay', 'ember-oak' ); ?></p>
		<h1 class="hero__title" id="hero-title"><?php esc_html_e( 'Everything here is cooked over oak.', 'ember-oak' ); ?></h1>
		<p class="hero__lead"><?php esc_html_e( 'A warm, dark room with a fire in it. Book a table in under a minute or order pickup for tonight.', 'ember-oak' ); ?></p>
		<div class="button-row">
			<a class="btn btn--ember btn--large btn--magnetic" href="<?php echo esc_url( home_url( '/reservations/' ) ); ?>" data-magnetic><?php esc_html_e( 'Book a table', 'ember-oak' ); ?></a>
			<a class="btn btn--ghost btn--large" href="<?php echo esc_url( home_url( '/order/' ) ); ?>"><?php esc_html_e( 'Order pickup', 'ember-oak' ); ?></a>
		</div>
		<p class="hero__meta">
			<?php
			if ( $eo_tonight ) {
				/* translators: 1: open, 2: close */
				printf( esc_html__( 'Open today %1$s – %2$s', 'ember-oak' ), esc_html( eo_format_time( $eo_tonight[0] ) ), esc_html( eo_format_time( $eo_tonight[1] ) ) );
			} else {
				esc_html_e( 'Closed today · pickup and bookings open for tomorrow', 'ember-oak' );
			}
			?>
			<span aria-hidden="true">·</span> <?php esc_html_e( 'Demo restaurant, fictional brand', 'ember-oak' ); ?>
		</p>
	</div>
	<button class="hero__toggle" type="button" aria-pressed="false" data-video-toggle hidden>
		<span data-video-toggle-label><?php esc_html_e( 'Pause background video', 'ember-oak' ); ?></span>
	</button>
</section>

<?php if ( $eo_dishes ) : ?>
<section class="highlights section" aria-labelledby="highlights-title">
	<div class="container section-head">
		<div>
			<p class="eyebrow"><?php esc_html_e( 'Menu highlights', 'ember-oak' ); ?></p>
			<h2 id="highlights-title" class="section-title"><?php esc_html_e( 'Tonight, from the fire', 'ember-oak' ); ?></h2>
		</div>
		<div class="section-head__actions">
			<div class="carousel-controls">
				<button class="icon-btn" type="button" data-carousel-prev aria-controls="highlights-track"><span aria-hidden="true">←</span><span class="screen-reader-text"><?php esc_html_e( 'Previous dishes', 'ember-oak' ); ?></span></button>
				<button class="icon-btn" type="button" data-carousel-next aria-controls="highlights-track"><span aria-hidden="true">→</span><span class="screen-reader-text"><?php esc_html_e( 'Next dishes', 'ember-oak' ); ?></span></button>
			</div>
			<a class="link-arrow" href="<?php echo esc_url( home_url( '/menu/' ) ); ?>"><?php esc_html_e( 'Full menu', 'ember-oak' ); ?></a>
		</div>
	</div>
	<div class="carousel" data-carousel role="region" aria-roledescription="carousel" aria-label="<?php esc_attr_e( 'Menu highlights. Use the left and right arrow keys to scroll.', 'ember-oak' ); ?>" tabindex="0">
		<ul class="carousel__track" id="highlights-track" data-carousel-track>
			<?php foreach ( $eo_dishes as $eo_d ) : ?>
				<li class="carousel__item">
					<?php get_template_part( 'template-parts/dish-card', null, array( 'dish' => $eo_d, 'sizes' => '(min-width: 1100px) 340px, 80vw' ) ); ?>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>
<?php endif; ?>

<section class="story" data-story aria-labelledby="story-title">
	<div class="story__inner container">
		<div class="story__stage" aria-hidden="true">
			<?php foreach ( $eo_story as $eo_i => $eo_s ) : ?>
				<div class="story__frame<?php echo 0 === $eo_i ? ' is-active' : ''; ?>" data-story-frame>
					<?php echo eo_img( $eo_s[0], array( 'sizes' => '(min-width: 900px) 55vw, 100vw', 'alt' => '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</div>
			<?php endforeach; ?>
		</div>
		<div class="story__text">
			<p class="eyebrow"><?php esc_html_e( 'Our process', 'ember-oak' ); ?></p>
			<h2 class="section-title" id="story-title"><?php esc_html_e( 'From fire to plate', 'ember-oak' ); ?></h2>
			<ol class="story__steps">
				<?php foreach ( $eo_story as $eo_i => $eo_s ) : ?>
					<li class="story__step<?php echo 0 === $eo_i ? ' is-active' : ''; ?>" data-story-step>
						<figure class="story__step-media"><?php echo eo_img( $eo_s[0], array( 'sizes' => '(min-width: 900px) 40vw, 100vw' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></figure>
						<div>
							<h3 class="story__step-title"><span class="story__num" aria-hidden="true">0<?php echo (int) $eo_i + 1; ?></span> <?php echo esc_html( $eo_s[1] ); ?></h3>
							<p><?php echo esc_html( $eo_s[2] ); ?></p>
						</div>
					</li>
				<?php endforeach; ?>
			</ol>
			<div class="story__progress" aria-hidden="true"><span data-story-progress></span></div>
		</div>
	</div>
</section>

<section class="gallery section" aria-labelledby="gallery-title">
	<div class="container">
		<div class="section-head">
			<div>
				<p class="eyebrow"><?php esc_html_e( 'The room', 'ember-oak' ); ?></p>
				<h2 class="section-title" id="gallery-title"><?php esc_html_e( 'Low light, open fire', 'ember-oak' ); ?></h2>
			</div>
		</div>
		<ul class="gallery__grid">
			<?php foreach ( array( 'dining-1', 'kitchen-1', 'dining-2', 'kitchen-2', 'dining-3', 'kitchen-3' ) as $eo_i => $eo_key ) : ?>
				<?php $eo_alt = eo_image_manifest()[ $eo_key ]['alt'] ?? ''; ?>
				<li class="gallery__cell gallery__cell--<?php echo (int) $eo_i + 1; ?>">
					<button class="gallery__item" type="button" data-lightbox-item data-full="<?php echo esc_url( eo_image_url( $eo_key, 1280 ) ); ?>" data-caption="<?php echo esc_attr( $eo_alt ); ?>">
						<?php echo eo_img( $eo_key, array( 'sizes' => '(min-width: 900px) 33vw, 50vw', 'alt' => '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<span class="screen-reader-text"><?php echo esc_html( sprintf( /* translators: %s caption */ __( 'Open photo: %s', 'ember-oak' ), $eo_alt ) ); ?></span>
					</button>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
	<dialog class="lightbox" data-lightbox aria-label="<?php esc_attr_e( 'Photo viewer', 'ember-oak' ); ?>">
		<figure class="lightbox__figure">
			<img class="lightbox__img" src="data:image/gif;base64,R0lGODlhAQABAAAAACH5BAEKAAEALAAAAAABAAEAAAICTAEAOw==" alt="" width="1280" height="853" data-lightbox-img>
			<figcaption class="lightbox__caption" data-lightbox-caption></figcaption>
		</figure>
		<div class="lightbox__controls">
			<button class="icon-btn" type="button" data-lightbox-prev><span aria-hidden="true">←</span><span class="screen-reader-text"><?php esc_html_e( 'Previous photo', 'ember-oak' ); ?></span></button>
			<button class="icon-btn" type="button" data-lightbox-next><span aria-hidden="true">→</span><span class="screen-reader-text"><?php esc_html_e( 'Next photo', 'ember-oak' ); ?></span></button>
			<button class="icon-btn" type="button" data-lightbox-close><span aria-hidden="true">×</span><span class="screen-reader-text"><?php esc_html_e( 'Close photo viewer', 'ember-oak' ); ?></span></button>
		</div>
	</dialog>
</section>

<section class="reviews section" aria-labelledby="reviews-title">
	<div class="container">
		<div class="section-head">
			<div>
				<p class="eyebrow"><?php esc_html_e( 'What guests say', 'ember-oak' ); ?></p>
				<h2 class="section-title" id="reviews-title"><?php esc_html_e( 'Sample reviews', 'ember-oak' ); ?></h2>
			</div>
			<p class="sample-label"><?php esc_html_e( 'Sample content: these reviews are written for the demo, not by real guests.', 'ember-oak' ); ?></p>
		</div>
		<ul class="reviews__list">
			<?php foreach ( eo_sample_reviews() as $eo_r ) : ?>
				<li class="review">
					<blockquote><p><?php echo esc_html( $eo_r['quote'] ); ?></p></blockquote>
					<p class="review__by">— <?php echo esc_html( $eo_r['name'] ); ?> <span class="tag tag--sample"><?php esc_html_e( 'Sample', 'ember-oak' ); ?></span></p>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>

<section class="giftbanner" aria-labelledby="gift-title">
	<div class="giftbanner__media" aria-hidden="true"><?php echo eo_img( 'giftcard', array( 'sizes' => '100vw', 'alt' => '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
	<div class="container giftbanner__inner">
		<p class="eyebrow"><?php esc_html_e( 'Gift cards', 'ember-oak' ); ?></p>
		<h2 class="section-title" id="gift-title"><?php esc_html_e( 'Give someone a night by the fire', 'ember-oak' ); ?></h2>
		<p><?php esc_html_e( 'Choose an amount, add a message and print it at home. Demo only: the code has no value.', 'ember-oak' ); ?></p>
		<a class="btn btn--ember" href="<?php echo esc_url( home_url( '/gift-cards/' ) ); ?>"><?php esc_html_e( 'Buy a gift card', 'ember-oak' ); ?></a>
	</div>
</section>

<section class="visit section" aria-labelledby="visit-title">
	<div class="container visit__grid">
		<div>
			<p class="eyebrow"><?php esc_html_e( 'Visit', 'ember-oak' ); ?></p>
			<h2 class="section-title" id="visit-title"><?php esc_html_e( 'Hours and location', 'ember-oak' ); ?></h2>
			<?php eo_hours_list(); ?>
		</div>
		<div>
			<?php eo_address(); ?>
			<p><a class="link-arrow" href="<?php echo esc_url( $eo_info['map_url'] ); ?>" rel="noopener"><?php esc_html_e( 'Open in map', 'ember-oak' ); ?></a> <span class="muted"><?php esc_html_e( '(fictional address: the map will not find it)', 'ember-oak' ); ?></span></p>
			<p class="muted"><?php esc_html_e( 'Step-free entrance. Free parking after 6 pm on Cinder Row.', 'ember-oak' ); ?></p>
			<div class="button-row">
				<a class="btn btn--ember" href="<?php echo esc_url( home_url( '/reservations/' ) ); ?>"><?php esc_html_e( 'Book a table', 'ember-oak' ); ?></a>
				<a class="btn btn--ghost" href="<?php echo esc_url( home_url( '/contact/' ) ); ?>"><?php esc_html_e( 'Contact and FAQ', 'ember-oak' ); ?></a>
			</div>
		</div>
	</div>
</section>
<?php
get_template_part( 'template-parts/dish-modal' );
get_footer();
