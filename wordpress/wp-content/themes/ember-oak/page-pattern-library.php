<?php
/**
 * Pattern library (hidden from navigation, noindex): visual QA of buttons, cards, fields, headings.
 *
 * @package EmberOak
 */

/**
 * WCAG contrast ratio of two hex colours.
 *
 * @param string $a Hex.
 * @param string $b Hex.
 */
function eo_contrast( $a, $b ) {
	$lum = function ( $hex ) {
		$c = array_map( fn( $i ) => hexdec( substr( ltrim( $hex, '#' ), $i, 2 ) ) / 255, array( 0, 2, 4 ) );
		$c = array_map( fn( $v ) => $v <= 0.03928 ? $v / 12.92 : ( ( $v + 0.055 ) / 1.055 ) ** 2.4, $c );
		return 0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2];
	};
	$l = array( $lum( $a ), $lum( $b ) );
	return ( max( $l ) + 0.05 ) / ( min( $l ) + 0.05 );
}

get_header();
eo_page_header( __( 'Pattern library', 'ember-oak' ), __( 'Visual QA for the theme. Not linked from the navigation.', 'ember-oak' ) );
$eo_palette = array(
	'charcoal' => '#14110F',
	'oak'      => '#2A1D14',
	'ember'    => '#E4572E',
	'gold'     => '#D9A441',
	'cream'    => '#F3E9DC',
	'muted'    => '#C9B9A6',
);
$eo_pairs   = array(
	array( 'cream', 'charcoal', 'Body text' ),
	array( 'muted', 'charcoal', 'Muted text' ),
	array( 'cream', 'oak', 'Text on oak panels' ),
	array( 'gold', 'charcoal', 'Links, eyebrows' ),
	array( 'charcoal', 'ember', 'Button label on ember' ),
	array( 'ember', 'charcoal', 'Ember text on charcoal' ),
	array( 'charcoal', 'gold', 'Text on gold' ),
);
$eo_sample  = function_exists( 'eo_get_dishes' ) ? ( eo_get_dishes( array( 'featured' => true ) )[0] ?? null ) : null;
?>
<div class="container section pattern-library">
	<section class="pl-block" aria-labelledby="pl-colors">
		<h2 id="pl-colors"><?php esc_html_e( 'Colour and contrast', 'ember-oak' ); ?></h2>
		<ul class="swatches">
			<?php foreach ( $eo_palette as $eo_name => $eo_hex ) : ?>
				<li><span class="swatch" style="background:<?php echo esc_attr( $eo_hex ); ?>"></span><code><?php echo esc_html( $eo_name . ' ' . $eo_hex ); ?></code></li>
			<?php endforeach; ?>
		</ul>
		<table class="pl-table">
			<caption><?php esc_html_e( 'WCAG contrast, computed on this page', 'ember-oak' ); ?></caption>
			<thead><tr><th scope="col"><?php esc_html_e( 'Use', 'ember-oak' ); ?></th><th scope="col"><?php esc_html_e( 'Pair', 'ember-oak' ); ?></th><th scope="col"><?php esc_html_e( 'Ratio', 'ember-oak' ); ?></th><th scope="col">AA</th></tr></thead>
			<tbody>
			<?php foreach ( $eo_pairs as $eo_p ) : ?>
				<?php $eo_r = eo_contrast( $eo_palette[ $eo_p[0] ], $eo_palette[ $eo_p[1] ] ); ?>
				<tr>
					<td><?php echo esc_html( $eo_p[2] ); ?></td>
					<td><span class="pl-pair" style="color:<?php echo esc_attr( $eo_palette[ $eo_p[0] ] ); ?>;background:<?php echo esc_attr( $eo_palette[ $eo_p[1] ] ); ?>"><?php echo esc_html( $eo_p[0] . ' on ' . $eo_p[1] ); ?></span></td>
					<td><?php echo esc_html( number_format( $eo_r, 2 ) ); ?>:1</td>
					<td><?php echo $eo_r >= 4.5 ? esc_html__( 'Pass', 'ember-oak' ) : esc_html__( 'Fail', 'ember-oak' ); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</section>

	<section class="pl-block" aria-labelledby="pl-type">
		<h2 id="pl-type"><?php esc_html_e( 'Headings and text', 'ember-oak' ); ?></h2>
		<p class="h1"><?php esc_html_e( 'Heading 1 · DM Serif Display', 'ember-oak' ); ?></p>
		<p class="h2"><?php esc_html_e( 'Heading 2 · From fire to plate', 'ember-oak' ); ?></p>
		<p class="h3"><?php esc_html_e( 'Heading 3 · Charred octopus', 'ember-oak' ); ?></p>
		<p class="h4"><?php esc_html_e( 'Heading 4 · Good to know', 'ember-oak' ); ?></p>
		<p class="eyebrow"><?php esc_html_e( 'Eyebrow label', 'ember-oak' ); ?></p>
		<p><?php esc_html_e( 'Body copy in Manrope. Large headlines, generous spacing, cream on charcoal.', 'ember-oak' ); ?> <a href="#pl-type"><?php esc_html_e( 'A text link', 'ember-oak' ); ?></a>.</p>
		<p class="muted"><?php esc_html_e( 'Muted supporting text.', 'ember-oak' ); ?></p>
	</section>

	<section class="pl-block" aria-labelledby="pl-buttons">
		<h2 id="pl-buttons"><?php esc_html_e( 'Buttons', 'ember-oak' ); ?></h2>
		<div class="button-row">
			<button class="btn btn--ember" type="button"><?php esc_html_e( 'Primary', 'ember-oak' ); ?></button>
			<button class="btn btn--ember btn--magnetic" type="button" data-magnetic><?php esc_html_e( 'Magnetic', 'ember-oak' ); ?></button>
			<button class="btn btn--ghost" type="button"><?php esc_html_e( 'Ghost', 'ember-oak' ); ?></button>
			<button class="btn btn--danger" type="button"><?php esc_html_e( 'Danger', 'ember-oak' ); ?></button>
			<button class="btn btn--ember btn--small" type="button"><?php esc_html_e( 'Small', 'ember-oak' ); ?></button>
			<button class="btn btn--ember" type="button" disabled><?php esc_html_e( 'Disabled', 'ember-oak' ); ?></button>
			<button class="link-btn" type="button"><?php esc_html_e( 'Link button', 'ember-oak' ); ?></button>
		</div>
	</section>

	<section class="pl-block" aria-labelledby="pl-forms">
		<h2 id="pl-forms"><?php esc_html_e( 'Form fields', 'ember-oak' ); ?></h2>
		<div class="form-grid">
			<div class="field"><label class="field__label" for="pl-text"><?php esc_html_e( 'Text input', 'ember-oak' ); ?></label><input class="input" id="pl-text" placeholder="<?php esc_attr_e( 'Placeholder', 'ember-oak' ); ?>"></div>
			<div class="field"><label class="field__label" for="pl-select"><?php esc_html_e( 'Select', 'ember-oak' ); ?></label><select class="input" id="pl-select"><option>2 guests</option><option>4 guests</option></select></div>
			<div class="field field--error"><label class="field__label" for="pl-err"><?php esc_html_e( 'With error', 'ember-oak' ); ?></label><input class="input" id="pl-err" aria-invalid="true" aria-describedby="pl-err-msg" value="not-an-email"><p class="field__error" id="pl-err-msg"><?php esc_html_e( 'Please enter a valid email address.', 'ember-oak' ); ?></p></div>
			<div class="field"><label class="field__label" for="pl-area"><?php esc_html_e( 'Textarea', 'ember-oak' ); ?></label><textarea class="input" id="pl-area" rows="2"></textarea></div>
		</div>
		<fieldset class="diet-filters"><legend class="diet-filters__legend"><?php esc_html_e( 'Chips (checkboxes)', 'ember-oak' ); ?></legend>
			<label class="chip"><input type="checkbox" checked><span><?php esc_html_e( 'Vegan', 'ember-oak' ); ?></span></label>
			<label class="chip"><input type="checkbox"><span><?php esc_html_e( 'Spicy', 'ember-oak' ); ?></span></label>
		</fieldset>
		<fieldset class="res-times"><legend class="field__label"><?php esc_html_e( 'Time slots (radios)', 'ember-oak' ); ?></legend>
			<div class="slot-grid">
				<label class="slot"><input type="radio" name="pl-slot" checked><span>7:00 pm</span></label>
				<label class="slot"><input type="radio" name="pl-slot"><span>7:15 pm</span></label>
				<label class="slot slot--full"><input type="radio" name="pl-slot" disabled><span>7:30 pm</span><span class="screen-reader-text"> (unavailable)</span></label>
			</div>
		</fieldset>
	</section>

	<section class="pl-block" aria-labelledby="pl-cards">
		<h2 id="pl-cards"><?php esc_html_e( 'Cards, tags and notices', 'ember-oak' ); ?></h2>
		<div class="dish-grid">
			<?php if ( $eo_sample ) : ?>
				<?php get_template_part( 'template-parts/dish-card', null, array( 'dish' => $eo_sample ) ); ?>
			<?php endif; ?>
			<div class="card"><h3 class="h4"><?php esc_html_e( 'Plain card', 'ember-oak' ); ?></h3><p><?php esc_html_e( 'Oak panel with cream text.', 'ember-oak' ); ?></p></div>
		</div>
		<ul class="tags"><li class="tag tag--vegetarian">Vegetarian</li><li class="tag tag--vegan">Vegan</li><li class="tag tag--gluten-free">Gluten-free</li><li class="tag tag--spicy">Spicy</li><li class="tag tag--sample">Sample</li></ul>
		<p class="notice notice--success"><?php esc_html_e( 'Success notice', 'ember-oak' ); ?></p>
		<p class="notice notice--error"><?php esc_html_e( 'Error notice', 'ember-oak' ); ?></p>
		<?php eo_demo_notice( __( 'Demo notice component.', 'ember-oak' ) ); ?>
	</section>
</div>
<?php
get_template_part( 'template-parts/dish-modal' );
get_footer();
