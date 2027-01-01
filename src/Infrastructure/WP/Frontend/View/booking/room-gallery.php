<?php

/**
 * Room photo gallery with desktop thumbnails and mobile half-photo controls.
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
<div class="amst-room-gallery">
	<div class="amst-room-gallery__main">
		<img class="amst-room-gallery__image" hidden data-wp-bind--hidden="!state.roomHasMainPhoto" data-wp-bind--src="state.roomMainPhoto.url" data-wp-bind--srcset="state.roomMainPhoto.srcset" data-wp-bind--alt="state.roomMainPhoto.alt" data-wp-bind--width="state.roomMainPhoto.width" data-wp-bind--height="state.roomMainPhoto.height" sizes="(max-width: 639px) 100vw, 620px" loading="eager" decoding="async">
		<div class="amst-room-gallery__placeholder" data-wp-bind--hidden="state.roomHasMainPhoto" aria-hidden="true"><svg class="amst-icon amst-icon--24"><use href="#amst-i-image"></use></svg></div>
		<button type="button" class="amst-room-gallery__previous has-background has-text-color" hidden data-wp-bind--hidden="!state.roomHasMultiplePhotos" data-wp-on--click="actions.previousRoomPhoto" aria-label="<?php 
echo \esc_html($ameliastay_view['form']['labels']['previousPhoto']);
?>"></button>
		<button type="button" class="amst-room-gallery__next has-background has-text-color" hidden data-wp-bind--hidden="!state.roomHasMultiplePhotos" data-wp-on--click="actions.nextRoomPhoto" aria-label="<?php 
echo \esc_html($ameliastay_view['form']['labels']['nextPhoto']);
?>"></button>
		<span class="amst-room-gallery__counter" hidden data-wp-bind--hidden="!state.roomHasMainPhoto" data-wp-text="state.roomPhotoCounter"></span>
	</div>
	<div class="amst-room-gallery__thumbnails" hidden data-wp-bind--hidden="!state.roomHasThumbnails">
		<template data-wp-each--photo="state.roomThumbnails" data-wp-each-key="context.photo.key"><button type="button" class="amst-room-gallery__thumbnail has-background has-text-color" data-wp-bind--aria-label="context.photo.alt" data-wp-on--click="actions.selectRoomPhoto"><img data-wp-bind--src="context.photo.url" data-wp-bind--srcset="context.photo.srcset" alt="" data-wp-bind--width="context.photo.width" data-wp-bind--height="context.photo.height" sizes="150px" loading="lazy" decoding="async"><span class="amst-room-gallery__more" hidden data-wp-bind--hidden="!context.photo.more" data-wp-text="context.photo.more"></span></button></template>
	</div>
</div>
<?php 
