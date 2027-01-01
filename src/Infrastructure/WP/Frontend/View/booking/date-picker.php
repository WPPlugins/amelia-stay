<?php

/**
 * Guest booking partial.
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
<dialog class="amst-dialog amst-dialog--dates" aria-labelledby="amst-dates-title" data-wp-context='{"calendar":"search"}' data-wp-on--cancel="actions.cancelDates">
<div class="amst-dates__header"><h2 id="amst-dates-title" class="amst-dates__title"><?php 
echo \esc_html($ameliastay_view['form']['labels']['chooseDates']);
?></h2><button type="button" class="amst-dates__close has-background has-text-color" data-wp-on--click="actions.closeDates" aria-label="<?php 
echo \esc_html($ameliastay_view['form']['labels']['close']);
?>"><svg class="amst-icon amst-icon--20" aria-hidden="true"><use href="#amst-i-x"></use></svg></button></div>
<div class="amst-dates__fields"><button type="button" class="amst-picker has-background has-text-color"   data-wp-context='{"phase":"checkIn"}' data-wp-on--click="actions.choosePhase" aria-haspopup="dialog" data-wp-bind--aria-expanded="state.datesOpen" data-wp-class--is-active="state.choosingCheckIn">
<svg class="amst-icon amst-icon--18" aria-hidden="true"><use href="#amst-i-calendar"></use></svg><span class="amst-picker__text"><span class="amst-picker__label"><?php 
echo \esc_html($ameliastay_view['form']['labels']['checkIn']);
?><span class="amst-picker__separator">,</span></span><span class="amst-picker__value" data-wp-class--is-placeholder="state.checkInEmpty"><span data-wp-bind--hidden="state.hydrated"><?php 
echo \esc_html($ameliastay_view['form']['labels']['selectDate']);
?></span><span hidden data-wp-bind--hidden="!state.hydrated" data-wp-text="state.checkInLabel"></span></span></span>
</button><button type="button" class="amst-picker has-background has-text-color"   data-wp-context='{"phase":"checkOut"}' data-wp-on--click="actions.choosePhase" aria-haspopup="dialog" data-wp-bind--aria-expanded="state.datesOpen" data-wp-class--is-active="state.choosingCheckOut">
<svg class="amst-icon amst-icon--18" aria-hidden="true"><use href="#amst-i-calendar"></use></svg><span class="amst-picker__text"><span class="amst-picker__label"><?php 
echo \esc_html($ameliastay_view['form']['labels']['checkOut']);
?><span class="amst-picker__separator">,</span></span><span class="amst-picker__value" data-wp-class--is-placeholder="state.checkOutEmpty"><span data-wp-bind--hidden="state.hydrated"><?php 
echo \esc_html($ameliastay_view['form']['labels']['selectDate']);
?></span><span hidden data-wp-bind--hidden="!state.hydrated" data-wp-text="state.checkOutLabel"></span></span></span>
</button></div>
<?php 
if ('single' === ($ameliastay_view['form']['mode'] ?? 'flow')) {
    ?>
	<div class="amst-page__compact">
	<?php 
    $ameliastay_view['guestId'] = 'dates';
    require __DIR__ . '/guests.php';
    unset($ameliastay_view['guestId']);
    ?>
	</div>
<?php 
}
require __DIR__ . '/calendar.php';
?>
<div class="amst-divider"></div>
<div class="amst-dates__footer"><span class="amst-dates__status" data-wp-text="state.footerText"></span><div class="amst-dates__buttons">
<button type="button" class="amst-button amst-button--tertiary amst-button--sm has-background has-text-color" data-wp-on--click="actions.clearDates"><?php 
echo \esc_html($ameliastay_view['form']['labels']['clear']);
?></button>
<button type="button" class="amst-button amst-button--primary amst-button--sm amst-dates__apply has-background has-text-color" data-wp-bind--aria-disabled="!state.canApply" data-wp-on--click="actions.applyDates"><?php 
echo \esc_html($ameliastay_view['form']['labels']['apply']);
?></button>
</div></div>
</dialog>
<?php 
