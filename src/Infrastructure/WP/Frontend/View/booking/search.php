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
<section class="amst-step amst-step--search" tabindex="-1" data-wp-bind--hidden="state.hideSearch" data-wp-class--is-results="state.showResults">
<div class="amst-notice amst-notice--warning" role="alert" hidden data-wp-bind--hidden="!state.hasSearchNotice"><svg class="amst-icon amst-icon--18" aria-hidden="true"><use href="#amst-i-circle-alert"></use></svg><span data-wp-text="state.searchNotice"></span></div>
<div class="amst-search-summary" hidden data-wp-bind--hidden="!state.searchCollapsed">
	<svg class="amst-icon amst-icon--18" aria-hidden="true"><use href="#amst-i-calendar"></use></svg>
	<div class="amst-search-summary__text"><span class="amst-search-summary__dates" data-wp-text="state.searchSummaryDates"></span><span class="amst-search-summary__meta" data-wp-text="state.searchSummaryMeta"></span></div>
	<button type="button" class="amst-button amst-button--secondary amst-button--sm has-background has-text-color" data-wp-on--click="actions.editSearch"><svg class="amst-icon amst-icon--18" aria-hidden="true"><use href="#amst-i-pencil"></use></svg><?php 
echo \esc_html($ameliastay_view['form']['labels']['edit']);
?></button>
</div>
<div class="amst-search" data-wp-class--is-collapsed="state.searchCollapsed">
	<div class="amst-search__date-row">
	<div class="amst-search__dates"><button type="button" class="amst-picker has-background has-text-color"   data-wp-context='{"phase":"checkIn"}' data-wp-on--click="actions.openDates" aria-haspopup="dialog" data-wp-bind--aria-expanded="state.datesOpen" data-wp-class--is-active="state.choosingCheckIn">
<svg class="amst-icon amst-icon--18" aria-hidden="true"><use href="#amst-i-calendar"></use></svg><span class="amst-picker__text"><span class="amst-picker__label"><?php 
echo \esc_html($ameliastay_view['form']['labels']['checkIn']);
?><span class="amst-picker__separator">,</span></span><span class="amst-picker__value" data-wp-class--is-placeholder="state.checkInEmpty"><span data-wp-bind--hidden="state.hydrated"><?php 
echo \esc_html($ameliastay_view['form']['labels']['selectDate']);
?></span><span hidden data-wp-bind--hidden="!state.hydrated" data-wp-text="state.checkInLabel"></span></span></span>
</button><button type="button" class="amst-picker has-background has-text-color" data-amst-checkout-trigger  data-wp-context='{"phase":"checkOut"}' data-wp-on--click="actions.openDates" aria-haspopup="dialog" data-wp-bind--aria-expanded="state.datesOpen" data-wp-class--is-active="state.choosingCheckOut">
<svg class="amst-icon amst-icon--18" aria-hidden="true"><use href="#amst-i-calendar"></use></svg><span class="amst-picker__text"><span class="amst-picker__label"><?php 
echo \esc_html($ameliastay_view['form']['labels']['checkOut']);
?><span class="amst-picker__separator">,</span></span><span class="amst-picker__value" data-wp-class--is-placeholder="state.checkOutEmpty"><span data-wp-bind--hidden="state.hydrated"><?php 
echo \esc_html($ameliastay_view['form']['labels']['selectDate']);
?></span><span hidden data-wp-bind--hidden="!state.hydrated" data-wp-text="state.checkOutLabel"></span></span></span>
</button></div>
	<span class="amst-pill amst-search__nights" data-wp-class--is-warning="state.minimumStayWarning" hidden data-wp-bind--hidden="!state.hasNights"><svg class="amst-icon amst-icon--16" aria-hidden="true"><use href="#amst-i-moon"></use></svg><span data-wp-text="state.nightsLabel"></span></span>
	</div>
	<span class="amst-search__divider" aria-hidden="true"></span>
	<?php 
require __DIR__ . '/guests.php';
?>
	<button type="button" class="amst-button amst-button--primary amst-button--md amst-search__submit has-background has-text-color" data-wp-on--click="actions.submitSearch" data-wp-class--amst-button--secondary="state.showResults" data-wp-class--amst-button--primary="!state.showResults" data-wp-bind--aria-disabled="state.busy.search" data-wp-bind--aria-busy="state.busy.search"><span data-wp-bind--hidden="state.hydrated"><?php 
echo \esc_html($ameliastay_view['form']['labels']['checkAvailability']);
?></span><span hidden data-wp-bind--hidden="!state.hydrated" data-wp-text="state.searchButtonLabel"></span></button>
	<?php 
require __DIR__ . '/date-picker.php';
?>
</div>
	<div data-wp-context='{"bookArea":"search"}'><?php 
require __DIR__ . '/book-notice.php';
?></div>
</section>
<?php 
