<?php
/**
 * Shared dish detail modal. Filled from the card's <template>; focus is trapped and Escape closes it.
 *
 * @package EmberOak
 */

?>
<dialog class="modal" id="dish-modal" aria-labelledby="dish-modal-title" data-dish-modal>
	<div class="modal__inner">
		<button class="modal__close icon-btn" type="button" data-modal-close><span aria-hidden="true">×</span><span class="screen-reader-text"><?php esc_html_e( 'Close dish details', 'ember-oak' ); ?></span></button>
		<div class="modal__media" data-modal-media></div>
		<div class="modal__body" data-modal-body></div>
	</div>
</dialog>
