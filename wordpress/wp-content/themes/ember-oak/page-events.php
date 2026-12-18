<?php
/**
 * Events and private dining: capacity, sample packages, enquiry form (Web3Forms or local demo endpoint).
 *
 * @package EmberOak
 */

get_header();
eo_page_header( __( 'Events & private dining', 'ember-oak' ), __( 'An 18-seat private room off the kitchen, or the whole restaurant for up to 40 seated.', 'ember-oak' ), 'events' );
$eo_cfg = function_exists( 'eo_enquiry_config' ) ? eo_enquiry_config() : array( 'mode' => 'demo', 'action' => '', 'access_key' => '' );
?>
<div class="container section">
	<ul class="facts">
		<li><span class="facts__num">18</span> <?php esc_html_e( 'seats in the private room', 'ember-oak' ); ?></li>
		<li><span class="facts__num">40</span> <?php esc_html_e( 'seated for a full buyout', 'ember-oak' ); ?></li>
		<li><span class="facts__num">60</span> <?php esc_html_e( 'standing for a reception', 'ember-oak' ); ?></li>
	</ul>

	<h2 class="section-title"><?php esc_html_e( 'Sample packages', 'ember-oak' ); ?></h2>
	<p class="sample-label"><?php esc_html_e( 'Sample content: packages and prices are fictional.', 'ember-oak' ); ?></p>
	<ul class="packages">
		<?php foreach ( ( function_exists( 'eo_event_packages' ) ? eo_event_packages() : array() ) as $eo_p ) : ?>
			<li class="package card">
				<h3 class="package__name"><?php echo esc_html( $eo_p['name'] ); ?></h3>
				<p class="package__meta"><?php echo esc_html( $eo_p['guests'] ); ?> · <?php echo esc_html( $eo_p['price'] ); ?></p>
				<ul class="check-list">
					<?php foreach ( $eo_p['items'] as $eo_item ) : ?>
						<li><?php echo esc_html( $eo_item ); ?></li>
					<?php endforeach; ?>
				</ul>
			</li>
		<?php endforeach; ?>
	</ul>

	<div class="enquiry">
		<div class="enquiry__intro">
			<h2 class="section-title" id="enquiry-title"><?php esc_html_e( 'Send an enquiry', 'ember-oak' ); ?></h2>
			<p><?php esc_html_e( 'Tell us the date, the size of the group and what you are celebrating.', 'ember-oak' ); ?></p>
			<?php
			eo_demo_notice(
				'web3forms' === $eo_cfg['mode']
					? __( 'This form posts to a free Web3Forms test inbox. Please do not send personal details.', 'ember-oak' )
					: __( 'No form service is configured, so the enquiry is checked and written to the Email log; nothing is sent.', 'ember-oak' )
			);
			?>
		</div>
		<form class="enquiry__form" method="post" action="<?php echo esc_url( $eo_cfg['action'] ); ?>" data-enquiry data-mode="<?php echo esc_attr( $eo_cfg['mode'] ); ?>" aria-labelledby="enquiry-title">
			<?php if ( 'web3forms' === $eo_cfg['mode'] ) : ?>
				<input type="hidden" name="access_key" value="<?php echo esc_attr( $eo_cfg['access_key'] ); ?>">
				<input type="hidden" name="subject" value="Ember & Oak event enquiry (demo)">
			<?php endif; ?>
			<div class="honeypot" aria-hidden="true">
				<label for="enq-botcheck">Leave this empty</label>
				<input type="checkbox" id="enq-botcheck" name="botcheck" tabindex="-1" autocomplete="off">
			</div>
			<div class="form-grid">
				<div class="field"><label class="field__label" for="enq-name"><?php esc_html_e( 'Name', 'ember-oak' ); ?></label><input class="input" id="enq-name" name="name" required autocomplete="name" maxlength="80"></div>
				<div class="field"><label class="field__label" for="enq-email"><?php esc_html_e( 'Email', 'ember-oak' ); ?></label><input class="input" id="enq-email" name="email" type="email" required autocomplete="email"></div>
				<div class="field"><label class="field__label" for="enq-date"><?php esc_html_e( 'Preferred date', 'ember-oak' ); ?></label><input class="input" id="enq-date" name="date" type="date"></div>
				<div class="field"><label class="field__label" for="enq-guests"><?php esc_html_e( 'Guests', 'ember-oak' ); ?></label><input class="input" id="enq-guests" name="guests" type="number" min="2" max="60" value="12" required></div>
				<div class="field field--full">
					<label class="field__label" for="enq-package"><?php esc_html_e( 'Package', 'ember-oak' ); ?></label>
					<select class="input" id="enq-package" name="package">
						<option><?php esc_html_e( 'Not sure yet', 'ember-oak' ); ?></option>
						<?php foreach ( ( function_exists( 'eo_event_packages' ) ? eo_event_packages() : array() ) as $eo_p ) : ?>
							<option><?php echo esc_html( $eo_p['name'] ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="field field--full"><label class="field__label" for="enq-message"><?php esc_html_e( 'Message', 'ember-oak' ); ?></label><textarea class="input" id="enq-message" name="message" rows="4" maxlength="1000"></textarea></div>
			</div>
			<button class="btn btn--ember" type="submit"><?php esc_html_e( 'Send enquiry', 'ember-oak' ); ?></button>
			<p class="form-status" role="status" aria-live="polite" data-enquiry-status></p>
		</form>
	</div>
</div>
<?php
get_footer();
