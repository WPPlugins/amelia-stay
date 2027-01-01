<?php

/**
 * Accommodation page with real catalog content before hydration.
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
$ameliastay_accommodation_page = \AmeliaStay\Infrastructure\WP\Frontend\AccommodationPageView::build($ameliastay_view['form']);
?>
<section class="amst-step amst-step--room amst-page" data-wp-bind--hidden="state.hideRoomPage">
	<header class="amst-page__header"><div><h2 class="amst-room-dialog__title" data-amst-page-title tabindex="-1"><?php 
echo \esc_html($ameliastay_accommodation_page['name']);
?></h2><?php 
require __DIR__ . '/page-facts.php';
?></div><button type="button" class="amst-page__desktop amst-link has-background has-text-color" data-amst-page-dates data-wp-context='{"phase":"checkIn"}' data-wp-on--click="actions.openDates"><svg class="amst-icon amst-icon--16" aria-hidden="true"><use href="#amst-i-pencil"></use></svg><?php 
echo \esc_html($ameliastay_view['form']['labels']['changeDatesOrGuests']);
?></button></header>
	<?php 
require __DIR__ . '/page-gallery.php';
?>
	<div class="amst-page__compact amst-search-summary"><svg class="amst-icon amst-icon--18" aria-hidden="true"><use href="#amst-i-calendar"></use></svg><div class="amst-search-summary__text"><span class="amst-search-summary__dates" data-wp-text="state.pageDateLabel"><?php 
echo \esc_html($ameliastay_view['form']['labels']['selectDates']);
?></span><span class="amst-search-summary__meta" data-wp-text="state.pageDateSubline"><?php 
echo \esc_html($ameliastay_view['form']['initialGuestsLabel']);
?></span></div><button type="button" class="amst-button amst-button--secondary amst-button--sm has-background has-text-color" data-amst-page-dates data-wp-context='{"phase":"checkIn"}' data-wp-on--click="actions.openDates"><svg class="amst-icon amst-icon--18" aria-hidden="true"><use href="#amst-i-pencil"></use></svg><?php 
echo \esc_html($ameliastay_view['form']['labels']['edit']);
?></button></div>
	<div class="amst-page__book-notice" data-wp-context='{"bookArea":"room"}'><?php 
require __DIR__ . '/book-notice.php';
?></div>
	<div class="amst-page__notice amst-notice amst-notice--danger" hidden data-wp-bind--hidden="!state.hasSearchNotice"><svg class="amst-icon amst-icon--18" aria-hidden="true"><use href="#amst-i-circle-alert"></use></svg><span data-wp-text="state.searchNotice"></span><button type="button" class="amst-link has-background has-text-color" data-wp-on--click="actions.checkPageAvailability" data-wp-bind--aria-disabled="state.busy.search"><?php 
echo \esc_html($ameliastay_view['form']['labels']['tryAgain']);
?></button></div>
	<div class="amst-page__notice amst-notice amst-notice--danger" hidden data-wp-bind--hidden="!state.searchErrorVisible"><svg class="amst-icon amst-icon--18" aria-hidden="true"><use href="#amst-i-circle-alert"></use></svg><span data-wp-text="state.searchErrorText"></span><button type="button" class="amst-link has-background has-text-color" data-wp-on--click="actions.retrySearch" data-wp-bind--aria-disabled="state.busy.search"><?php 
echo \esc_html($ameliastay_view['form']['labels']['tryAgain']);
?></button></div>
	<div class="amst-page__body">
		<?php 
require __DIR__ . '/booking-box.php';
?>
		<div class="amst-page__content">
			<?php 
if ('' !== $ameliastay_accommodation_page['description']) {
    ?>
				<section class="amst-room-dialog__about"><h3 class="amst-room-dialog__heading"><?php 
    echo \esc_html($ameliastay_view['form']['labels']['aboutRoom']);
    ?></h3><p class="amst-room-dialog__text"><?php 
    echo \esc_html($ameliastay_accommodation_page['description']);
    ?></p></section>
			<?php 
}
?>
			<div class="amst-page__facts">
			<?php 
$ameliastay_accommodation_page['facts'] = \array_reverse($ameliastay_accommodation_page['facts'], \true);
require __DIR__ . '/page-facts.php';
?>
			</div>
			<?php 
if (array() !== $ameliastay_accommodation_page['amenities']) {
    ?>
				<section class="amst-room-dialog__amenities"><h3 class="amst-room-dialog__heading"><?php 
    echo \esc_html($ameliastay_view['form']['labels']['amenities']);
    ?></h3><div class="amst-room-dialog__amenities-list">
				<?php 
    foreach ($ameliastay_accommodation_page['amenities'] as $ameliastay_amenity) {
        ?>
					<span class="amst-room-dialog__amenity"><svg class="amst-icon amst-icon--18" aria-hidden="true"><use href="<?php 
        echo \esc_attr('#amst-i-' . $ameliastay_amenity['icon_symbol']);
        ?>"></use></svg><span><?php 
        echo \esc_html($ameliastay_amenity['name']);
        ?></span></span><?php 
    }
    ?></div></section>
			<?php 
}
?>
			<section class="amst-room-dialog__availability amst-page__availability" data-wp-context='{"calendar":"page"}' data-amst-page-calendar data-wp-init="callbacks.initPageCalendar"><h3 class="amst-room-dialog__heading"><?php 
echo \esc_html($ameliastay_view['form']['labels']['availability']);
?></h3><p class="amst-room-dialog__text"><?php 
echo \esc_html($ameliastay_view['form']['labels']['calendarHintPage']);
?></p><?php 
require __DIR__ . '/calendar.php';
?></section>
			<?php 
if ('' !== $ameliastay_accommodation_page['checkIn']) {
    ?>
				<section class="amst-room-dialog__check-in"><h3 class="amst-room-dialog__heading"><?php 
    echo \esc_html($ameliastay_view['form']['labels']['checkInOutTitle']);
    ?></h3><p class="amst-room-dialog__check-in-line"><svg class="amst-icon amst-icon--18" aria-hidden="true"><use href="#amst-i-clock"></use></svg><span data-wp-text="state.roomCheckInLine"><?php 
    echo \esc_html($ameliastay_accommodation_page['checkIn']);
    ?></span></p></section>
			<?php 
}
?>
			<section class="amst-room-dialog__cancellation" hidden data-wp-bind--hidden="!state.pageAvailable"><h3 class="amst-room-dialog__heading"><?php 
echo \esc_html($ameliastay_view['form']['labels']['cancellation']);
?></h3><p class="amst-room-dialog__text" data-wp-text="state.roomCancellation"></p></section>
		</div>
	</div>
	<div class="amst-summary-bar amst-page__sticky"><div class="amst-summary-bar__content"><div class="amst-summary-bar__price amst-summary-bar__price--room-name" data-wp-class--amst-summary-bar__price--room-name="!state.pageHasDates"><strong data-wp-text="state.pageStickyTitle"><?php 
echo \esc_html($ameliastay_accommodation_page['name']);
?></strong> <span hidden data-wp-bind--hidden="!state.pageAvailable"><?php 
echo \esc_html($ameliastay_view['form']['labels']['totalUnit']);
?></span></div><p class="amst-summary-bar__subline" data-wp-text="state.pageStickySubline"><?php 
echo \esc_html($ameliastay_view['form']['labels']['pickDatesForPrices']);
?></p></div><button type="button" class="amst-button amst-button--primary amst-button--md has-background has-text-color" data-wp-on--click="actions.pagePrimary" data-wp-bind--aria-busy="state.busy.book" data-wp-bind--aria-disabled="state.busy.book" data-wp-text="state.pageStickyAction"><?php 
echo \esc_html($ameliastay_view['form']['labels']['chooseDates']);
?></button></div>
	<?php 
require __DIR__ . '/gallery-dialog.php';
?>
</section>
<?php 
