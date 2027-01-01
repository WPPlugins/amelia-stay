<?php

/**
 * Room details and the alternative-date calendar, displayed as a native modal.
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
<dialog class="amst-dialog amst-dialog--room" aria-labelledby="amst-room-title" data-wp-context='{"calendar":"room"}' data-wp-bind--data-mode="state.room.mode" data-wp-on--cancel="actions.cancelRoom">
	<div class="amst-room-dialog__header">
		<h2 id="amst-room-title" class="amst-room-dialog__title" data-amst-room-title tabindex="-1"><span class="amst-room-dialog__desktop-title" data-wp-text="state.roomTitle"></span><span class="amst-room-dialog__mobile-title"><?php 
echo \esc_html($ameliastay_view['form']['labels']['roomDetails']);
?></span></h2>
		<span class="amst-room-dialog__unavailable amst-badge amst-badge--warning" hidden data-wp-bind--hidden="!state.roomDatesMode" data-wp-text="state.roomUnavailableBadge"></span>
		<button type="button" class="amst-room-dialog__close has-background has-text-color" data-wp-on--click="actions.closeRoom" aria-label="<?php 
echo \esc_html($ameliastay_view['form']['labels']['close']);
?>"><svg class="amst-icon amst-icon--20" aria-hidden="true"><use href="#amst-i-x"></use></svg></button>
	</div>
	<div class="amst-room-dialog__body">
		<div class="amst-room-dialog__info">
			<?php 
require __DIR__ . '/room-gallery.php';
?>
			<h3 class="amst-room-dialog__name" data-wp-text="state.roomTitle"></h3>
			<section class="amst-room-dialog__about" hidden data-wp-bind--hidden="!state.roomDescription">
				<h3 class="amst-room-dialog__heading"><?php 
echo \esc_html($ameliastay_view['form']['labels']['aboutRoom']);
?></h3>
				<p class="amst-room-dialog__text" data-wp-text="state.roomDescription"></p>
			</section>
			<div class="amst-room-dialog__facts">
				<template data-wp-each--fact="state.roomFacts" data-wp-each-key="context.fact.key"><span class="amst-room-dialog__fact" data-wp-bind--data-fact="context.fact.key"><svg class="amst-icon amst-icon--14" aria-hidden="true"><use data-wp-bind--href="context.fact.iconHref"></use></svg><span data-wp-text="context.fact.label"></span></span></template>
			</div>
			<section class="amst-room-dialog__amenities" hidden data-wp-bind--hidden="!state.roomAmenities.length">
				<h3 class="amst-room-dialog__heading"><?php 
echo \esc_html($ameliastay_view['form']['labels']['amenities']);
?></h3>
				<div class="amst-room-dialog__amenities-list"><template data-wp-each--amenity="state.roomAmenities" data-wp-each-key="context.amenity.id"><span class="amst-room-dialog__amenity"><svg class="amst-icon amst-icon--18" aria-hidden="true"><use data-wp-bind--href="context.amenity.iconHref"></use></svg><span data-wp-text="context.amenity.name"></span></span></template></div>
			</section>
			<section class="amst-room-dialog__check-in" hidden data-wp-bind--hidden="!state.roomCheckInLine">
				<h3 class="amst-room-dialog__heading"><?php 
echo \esc_html($ameliastay_view['form']['labels']['checkInOutTitle']);
?></h3>
				<p class="amst-room-dialog__check-in-line"><svg class="amst-icon amst-icon--18" aria-hidden="true"><use href="#amst-i-clock"></use></svg><span data-wp-text="state.roomCheckInLine"></span></p>
			</section>
			<section class="amst-room-dialog__cancellation" hidden data-wp-bind--hidden="!state.roomCancellation">
				<h3 class="amst-room-dialog__heading"><?php 
echo \esc_html($ameliastay_view['form']['labels']['cancellation']);
?></h3>
				<p class="amst-room-dialog__text" data-wp-text="state.roomCancellation"></p>
			</section>
		</div>
		<div class="amst-room-dialog__booking">
	<div class="amst-book-notices" data-wp-context='{"bookArea":"room"}'><?php 
require __DIR__ . '/book-notice.php';
?></div>
			<div class="amst-room-dialog__error amst-notice amst-notice--danger" role="alert" hidden data-wp-bind--hidden="!state.roomErrorVisible"><svg class="amst-icon amst-icon--18" aria-hidden="true"><use href="#amst-i-circle-alert"></use></svg><span data-wp-text="state.roomErrorMessage"></span><button type="button" class="amst-link has-background has-text-color" data-wp-bind--aria-disabled="state.roomRetryDisabled" data-wp-on--click="actions.retryRoom"><?php 
echo \esc_html($ameliastay_view['form']['labels']['tryAgain']);
?></button></div>
			<section class="amst-room-dialog__rates" data-amst-room-rates tabindex="-1" hidden data-wp-bind--hidden="!state.roomRatesMode">
				<h3 class="amst-room-dialog__heading" id="amst-room-rates-title"><?php 
echo \esc_html($ameliastay_view['form']['labels']['chooseYourRate']);
?></h3>
				<div class="amst-room-dialog__rate-options">
					<p class="amst-room-dialog__units"><svg class="amst-icon amst-icon--16" aria-hidden="true"><use href="#amst-i-bed-double"></use></svg><span data-wp-text="state.roomUnitsLine"></span></p>
					<div class="amst-room-dialog__rate-list" role="radiogroup" aria-labelledby="amst-room-rates-title"><template data-wp-each--rate="state.roomRates" data-wp-each-key="context.rate.id"><?php 
require __DIR__ . '/rate-card.php';
?></template></div>
				</div>
			</section>
			<section class="amst-room-dialog__availability" hidden data-wp-bind--hidden="!state.roomDatesMode">
				<h3 class="amst-room-dialog__heading"><?php 
echo \esc_html($ameliastay_view['form']['labels']['availability']);
?></h3>
				<div class="amst-notice amst-notice--warning"><svg class="amst-icon amst-icon--18" aria-hidden="true"><use href="#amst-i-calendar"></use></svg><span><strong data-wp-text="state.roomUnavailableLead"></strong> <span data-wp-text="state.roomUnavailableReason"></span> <?php 
echo \esc_html($ameliastay_view['form']['labels']['pickNewDates']);
?></span></div>
				<?php 
require __DIR__ . '/calendar.php';
?>
				<div class="amst-room-dialog__selection" hidden data-wp-bind--hidden="!state.roomPick.visible" data-wp-bind--aria-busy="state.roomPick.loading">
					<div class="amst-room-dialog__selection-row"><span data-wp-text="state.roomPick.summary"></span><strong class="amst-room-dialog__selection-price" data-wp-text="state.roomPick.price"></strong></div>
					<p class="amst-room-dialog__selection-reason" hidden data-wp-bind--hidden="!state.roomPick.reason" data-wp-text="state.roomPick.reason"></p>
					<button type="button" class="amst-button amst-button--primary amst-button--md has-background has-text-color" data-wp-bind--disabled="!state.roomPick.canUse" data-wp-on--click="actions.usePickedDates"><?php 
echo \esc_html($ameliastay_view['form']['labels']['useDatesAndChooseRate']);
?></button>
					<p class="amst-room-dialog__selection-caption" data-wp-text="state.roomPick.caption"></p>
				</div>
			</section>
			<?php 
require __DIR__ . '/price-box.php';
?>
		</div>
	</div>
	<div class="amst-room-dialog__sticky">
		<div class="amst-room-dialog__sticky-rates" hidden data-wp-bind--hidden="!state.roomRatesMode"><div class="amst-room-dialog__sticky-summary"><div class="amst-room-dialog__sticky-price"><strong data-wp-text="state.roomTotal"></strong><span><?php 
echo \esc_html($ameliastay_view['form']['labels']['totalUnit']);
?></span></div><p class="amst-room-dialog__sticky-subline" data-wp-text="state.roomStickySubline"></p></div><button type="button" class="amst-room-dialog__book amst-button amst-button--primary amst-button--md has-background has-text-color" data-wp-on--click="actions.book" data-wp-bind--aria-busy="state.busy.book" data-wp-bind--aria-disabled="state.busy.book"><?php 
echo \esc_html($ameliastay_view['form']['labels']['bookThisRoom']);
?></button></div>
		<div class="amst-room-dialog__sticky-dates" hidden data-wp-bind--hidden="!state.roomDatesMode"><div class="amst-room-dialog__sticky-summary"><div class="amst-room-dialog__sticky-price"><strong data-wp-text="state.roomPick.price"></strong><span hidden data-wp-bind--hidden="!state.roomPick.canUse"><?php 
echo \esc_html($ameliastay_view['form']['labels']['totalUnit']);
?></span></div><p class="amst-room-dialog__sticky-subline" data-wp-text="state.roomPick.subline"></p></div><button type="button" class="amst-button amst-button--primary amst-button--md has-background has-text-color" data-wp-bind--disabled="!state.roomPick.canUse" data-wp-on--click="actions.usePickedDates"><?php 
echo \esc_html($ameliastay_view['form']['labels']['useDates']);
?></button></div>
	</div>
</dialog>
<?php 
