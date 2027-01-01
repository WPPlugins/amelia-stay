<?php

/**
 * Booking controls and selected-rate presentation for an accommodation page.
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
<div class="amst-booking-box amst-booking-form__section" data-wp-bind--aria-busy="state.pageLoading">
	<div class="amst-booking-box__pickers">
		<div class="amst-page__desktop amst-booking-box__intro" hidden data-wp-bind--hidden="!state.pageAvailable"><div class="amst-summary-bar__price amst-booking-box__price"><strong data-wp-text="state.roomTotal"></strong> <span><?php 
echo \esc_html($ameliastay_view['form']['labels']['totalUnit']);
?></span></div><p class="amst-room-dialog__units" data-wp-text="state.pagePriceLine"></p></div>
		<div class="amst-page__date-anchor"><div class="amst-page__desktop amst-search__dates">
			<?php 
foreach (array('checkIn', 'checkOut') as $ameliastay_phase) {
    ?>
				<button type="button" class="amst-picker has-background has-text-color"
				<?php 
    if ('checkOut' === $ameliastay_phase) {
        ?>
					data-amst-checkout-trigger<?php 
    }
    ?> data-wp-context="<?php 
    echo \esc_attr((string) \wp_json_encode(array('phase' => $ameliastay_phase)));
    ?>" data-wp-on--click="actions.openDates" aria-haspopup="dialog" data-wp-bind--aria-expanded="state.datesOpen">
					<svg class="amst-icon amst-icon--18" aria-hidden="true"><use href="#amst-i-calendar"></use></svg><span class="amst-picker__text"><span class="amst-picker__label"><?php 
    echo \esc_html($ameliastay_view['form']['labels'][$ameliastay_phase]);
    ?><span class="amst-picker__separator">,</span></span><span class="amst-picker__value" data-wp-class--is-placeholder="<?php 
    echo \esc_attr('state.' . $ameliastay_phase . 'Empty');
    ?>"><span data-wp-bind--hidden="state.hydrated"><?php 
    echo \esc_html($ameliastay_view['form']['labels']['selectDate']);
    ?></span><span hidden data-wp-bind--hidden="!state.hydrated" data-wp-text="<?php 
    echo \esc_attr('state.' . $ameliastay_phase . 'Label');
    ?>"></span></span></span>
				</button>
			<?php 
}
?>
		</div>
		<?php 
require __DIR__ . '/date-picker.php';
?>
		</div><div class="amst-page__desktop">
		<?php 
$ameliastay_view['guestId'] = 'page';
require __DIR__ . '/guests.php';
unset($ameliastay_view['guestId']);
?>
		</div>
		<div class="amst-page__desktop amst-price-box__row amst-page__nights" hidden data-wp-bind--hidden="!state.pageHasDates"><span><?php 
echo \esc_html($ameliastay_view['form']['labels']['nightsTitle']);
?></span><span><svg class="amst-icon amst-icon--16" aria-hidden="true"><use href="#amst-i-moon"></use></svg><span data-wp-text="state.nightsLabel"></span></span></div>
		<button type="button" class="amst-page__desktop amst-button amst-button--primary amst-button--md has-background has-text-color" data-wp-bind--hidden="state.pageHasDates" data-wp-on--click="actions.checkPageAvailability" data-wp-bind--aria-busy="state.busy.search" data-wp-bind--aria-disabled="state.busy.search"><?php 
echo \esc_html($ameliastay_view['form']['labels']['checkAvailability']);
?></button>
	</div>
	<div class="amst-page__status amst-room-dialog__availability" hidden data-wp-bind--hidden="!state.pageUnavailable">
		<div class="amst-notice amst-notice--warning"><template data-wp-each--icon="state.pageStatusIcons"><svg class="amst-icon amst-icon--20" aria-hidden="true"><use data-wp-bind--href="state.pageStatusIcon"></use></svg></template><span><strong data-wp-text="state.pageStatusTitle"></strong><span class="amst-page__status-text" data-wp-text="state.pageStatusText"></span></span></div>
		<button type="button" class="amst-page__desktop amst-button amst-button--secondary amst-button--md has-background has-text-color" data-wp-context='{"phase":"checkIn"}' data-wp-on--click="actions.openDates"><svg class="amst-icon amst-icon--18" aria-hidden="true"><use href="#amst-i-calendar"></use></svg><?php 
echo \esc_html($ameliastay_view['form']['labels']['changeDates']);
?></button>
	</div>
	<section class="amst-room-dialog__rates amst-page__rates" data-amst-page-rates tabindex="-1" hidden data-wp-bind--hidden="!state.pageAvailable">
		<div class="amst-divider amst-page__desktop"></div>
		<h3 class="amst-room-dialog__heading" id="amst-page-rates-title"><?php 
echo \esc_html($ameliastay_view['form']['labels']['chooseYourRate']);
?></h3>
		<div class="amst-room-dialog__rate-list" role="radiogroup" aria-labelledby="amst-page-rates-title"><template data-wp-each--rate="state.roomRates" data-wp-each-key="context.rate.id"><?php 
require __DIR__ . '/rate-card.php';
?></template></div>
		<div class="amst-divider amst-page__desktop"></div>
	</section>
	<?php 
require __DIR__ . '/page-price.php';
?>
</div>
<?php 
