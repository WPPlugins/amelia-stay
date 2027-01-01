<?php

/**
 * Repeated room card with room-details and date actions.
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
<article class="amst-room-card" data-wp-class--is-unavailable="!context.room.available" data-wp-class--is-last-unit="context.room.lastUnit" data-wp-bind--data-room-id="context.room.id">
	<div class="amst-room-card__photo">
		<img hidden data-wp-bind--hidden="!state.roomHasPhoto" data-wp-bind--src="state.roomPhoto.url" data-wp-bind--srcset="state.roomPhoto.srcset" data-wp-bind--alt="state.roomPhoto.alt" data-wp-bind--width="state.roomPhoto.width" data-wp-bind--height="state.roomPhoto.height" data-wp-bind--loading="context.room.photoLoading" sizes="(max-width: 639px) 100vw, 280px" decoding="async">
		<div class="amst-room-card__placeholder" data-wp-bind--hidden="state.roomHasPhoto" data-wp-bind--data-tone="context.room.placeholder" aria-hidden="true"><svg class="amst-icon amst-icon--24"><use href="#amst-i-image"></use></svg></div>
	</div>
	<div class="amst-room-card__body">
		<div class="amst-room-card__heading">
			<h3 class="amst-room-card__title" data-wp-text="context.room.name"></h3>
			<span class="amst-room-card__units amst-badge" hidden data-wp-bind--hidden="!context.room.unitsLabel" data-wp-class--amst-badge--warning="context.room.lastUnit" data-wp-text="context.room.unitsLabel"></span>
			<span class="amst-room-card__unavailable amst-badge amst-badge--warning" hidden data-wp-bind--hidden="context.room.available"><svg class="amst-icon amst-icon--14" aria-hidden="true"><use href="#amst-i-calendar"></use></svg><span data-wp-text="context.room.unavailableLabel"></span></span>
		</div>
		<div class="amst-room-card__meta">
			<span><svg class="amst-icon amst-icon--18" aria-hidden="true"><use href="#amst-i-users"></use></svg><span data-wp-text="context.room.guests"></span></span>
			<span hidden data-wp-bind--hidden="!context.room.beds"><svg class="amst-icon amst-icon--16" aria-hidden="true"><use href="#amst-i-bed-double"></use></svg><span data-wp-text="context.room.beds"></span></span>
			<span hidden data-wp-bind--hidden="!context.room.size"><svg class="amst-icon amst-icon--16" aria-hidden="true"><use href="#amst-i-scaling"></use></svg><span data-wp-text="context.room.size"></span></span>
		</div>
		<div class="amst-room-card__amenities">
			<template data-wp-each--amenity="context.room.amenities" data-wp-each-key="context.amenity.id"><span class="amst-tag" data-wp-text="context.amenity.name"></span></template>
		</div>
		<div class="amst-room-card__benefits">
			<p class="amst-room-card__cancellation" hidden data-wp-bind--hidden="!context.room.freeCancellation"><svg class="amst-icon amst-icon--16" aria-hidden="true"><use href="#amst-i-shield-check"></use></svg><span><?php 
echo \esc_html($ameliastay_view['form']['labels']['freeCancellationAvailable']);
?></span></p>
			<?php 
\AmeliaStay\Infrastructure\WP\Frontend\ModuleFragments::render('room_card_discount', $ameliastay_view);
?>
		</div>
		<button type="button" class="amst-link amst-room-card__view has-background has-text-color" data-wp-on--click="actions.openRoom" data-wp-bind--aria-disabled="state.busy.book"><?php 
echo \esc_html($ameliastay_view['form']['labels']['viewDetails']);
?></button>
	</div>
	<div class="amst-room-card__price">
		<div class="amst-room-card__pricing" hidden data-wp-bind--hidden="!context.room.available">
			<div class="amst-room-card__original"><span class="amst-room-card__from" hidden data-wp-bind--hidden="!context.room.fromLabel" data-wp-text="context.room.fromLabel"></span><?php 
\AmeliaStay\Infrastructure\WP\Frontend\ModuleFragments::render('room_card_old_total', $ameliastay_view);
?></div>
			<div class="amst-room-card__total"><strong data-wp-text="context.room.total"></strong><span><?php 
echo \esc_html($ameliastay_view['form']['labels']['totalUnit']);
?></span></div>
			<p class="amst-room-card__subline" data-wp-text="context.room.nightsTaxes"></p>
			<p class="amst-room-card__subline" data-wp-text="context.room.perNight"></p>
		</div>
		<p class="amst-room-card__reason" hidden data-wp-bind--hidden="context.room.available" data-wp-text="context.room.reason"></p>
		<div class="amst-room-card__actions">
			<button type="button" class="amst-button amst-button--secondary amst-button--sm amst-room-card__details has-background has-text-color" data-wp-on--click="actions.openRoom" data-wp-bind--aria-disabled="state.busy.book" hidden data-wp-bind--hidden="!context.room.available"><?php 
echo \esc_html($ameliastay_view['form']['labels']['details']);
?></button>
			<button type="button" class="amst-button amst-button--primary amst-button--sm amst-room-card__choose has-background has-text-color" data-wp-on--click="actions.openRoom" data-wp-bind--aria-disabled="state.busy.book" hidden data-wp-bind--hidden="!context.room.available"><?php 
echo \esc_html($ameliastay_view['form']['labels']['chooseRate']);
?></button>
			<button type="button" class="amst-button amst-button--secondary amst-button--sm amst-room-card__dates has-background has-text-color" data-wp-on--click="actions.openRoom" data-wp-bind--aria-disabled="state.busy.book" hidden data-wp-bind--hidden="context.room.available"><?php 
echo \esc_html($ameliastay_view['form']['labels']['viewRoomAndDates']);
?></button>
		</div>
	</div>
</article>
<?php 
