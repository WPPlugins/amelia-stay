<?php

/**
 * Accessible native accommodation photo dialog.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);

\defined('ABSPATH') || exit;
/**
 * Template data.
 *
 * @var array<string, mixed> $ameliastay_view
 */
?>
<dialog class="amst-dialog amst-dialog--gallery" aria-labelledby="amst-gallery-title" data-wp-on--cancel="actions.cancelGallery" data-wp-on--keydown="actions.galleryKeydown">
	<div class="amst-room-dialog__header"><h2 id="amst-gallery-title" class="amst-room-dialog__title" data-amst-gallery-title tabindex="-1" data-wp-text="state.roomTitle"></h2><button type="button" class="amst-room-dialog__close has-background has-text-color" data-wp-on--click="actions.closeGallery" aria-label="<?php 
echo \esc_attr($ameliastay_view['form']['labels']['close']);
?>"><svg class="amst-icon amst-icon--20" aria-hidden="true"><use href="#amst-i-x"></use></svg></button></div>
	<img class="amst-room-gallery__image" data-wp-bind--src="state.roomMainPhoto.url" data-wp-bind--srcset="state.roomMainPhoto.srcset" data-wp-bind--alt="state.roomMainPhoto.alt" data-wp-bind--width="state.roomMainPhoto.width" data-wp-bind--height="state.roomMainPhoto.height" sizes="(max-width: 639px) 100vw, 1040px" decoding="async">
	<div class="amst-room-dialog__header"><button type="button" class="amst-button amst-button--secondary amst-button--sm has-background has-text-color" data-wp-on--click="actions.previousRoomPhoto" data-wp-bind--disabled="!state.roomHasMultiplePhotos" aria-label="<?php 
echo \esc_attr($ameliastay_view['form']['labels']['previousPhoto']);
?>"><svg class="amst-icon amst-icon--18" aria-hidden="true"><use href="#amst-i-chevron-left"></use></svg></button><span class="amst-gallery-dialog__counter" data-wp-text="state.roomPhotoCounter"></span><button type="button" class="amst-button amst-button--secondary amst-button--sm has-background has-text-color" data-wp-on--click="actions.nextRoomPhoto" data-wp-bind--disabled="!state.roomHasMultiplePhotos" aria-label="<?php 
echo \esc_attr($ameliastay_view['form']['labels']['nextPhoto']);
?>"><svg class="amst-icon amst-icon--18" aria-hidden="true"><use href="#amst-i-chevron-right"></use></svg></button></div>
</dialog>
<?php 
