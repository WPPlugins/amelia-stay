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
<div class="amst-calendar" data-wp-bind--aria-busy="state.isLoading">
<div class="amst-calendar__months">
<template data-wp-each--month="state.months" data-wp-each-key="context.month.key">
	<div class="amst-calendar__month">
	<div class="amst-calendar__header">
	<button type="button" class="amst-calendar__nav has-background has-text-color" data-wp-bind--hidden="!context.month.first" data-wp-bind--aria-disabled="!state.canGoPrev" data-wp-on--click="actions.previousMonth" aria-label="<?php 
echo \esc_html($ameliastay_view['form']['labels']['previousMonth']);
?>"><svg class="amst-icon amst-icon--18" aria-hidden="true"><use href="#amst-i-chevron-left"></use></svg></button>
	<span class="amst-calendar__spacer" data-wp-bind--hidden="context.month.first"></span>
	<span class="amst-calendar__title" data-wp-bind--id="context.month.titleId" data-wp-text="context.month.title"></span>
	<button type="button" class="amst-calendar__nav has-background has-text-color" data-wp-bind--hidden="!context.month.last" data-wp-bind--aria-disabled="!state.canGoNext" data-wp-on--click="actions.nextMonth" aria-label="<?php 
echo \esc_html($ameliastay_view['form']['labels']['nextMonth']);
?>"><svg class="amst-icon amst-icon--18" aria-hidden="true"><use href="#amst-i-chevron-right"></use></svg></button>
	<span class="amst-calendar__spacer" data-wp-bind--hidden="context.month.last"></span>
	</div>
	<div role="grid" data-wp-bind--aria-labelledby="context.month.titleId">
	<div class="amst-calendar__week amst-calendar__weekdays" role="row"><template data-wp-each--weekday="state.weekdayHeaders" data-wp-each-key="context.weekday"><span role="columnheader" data-wp-text="context.weekday"></span></template></div>
	<template data-wp-each--week="context.month.weeks" data-wp-each-key="context.week.key"><div class="amst-calendar__week" role="row">
	<template data-wp-each--day="context.week.days" data-wp-each-key="context.day.date"><div role="gridcell" data-wp-bind--aria-hidden="context.day.blank">
		<button type="button" class="amst-calendar__day has-background has-text-color" data-wp-bind--hidden="context.day.blank" data-wp-bind--data-state="context.day.state" data-wp-bind--data-date="context.day.date" data-wp-bind--aria-current="context.day.current" data-wp-bind--aria-pressed="context.day.selected" data-wp-bind--aria-disabled="context.day.disabled" data-wp-bind--tabindex="context.day.tabIndex" data-wp-bind--aria-label="context.day.ariaLabel" data-wp-on--click="actions.pickDay" data-wp-on--keydown="actions.calendarKey" data-wp-watch="callbacks.focusDay" data-wp-text="context.day.label"></button>
	</div></template>
	</div></template>
	</div>
	</div>
</template>
</div>
<?php 
require __DIR__ . '/notice.php';
?>
<div class="amst-calendar__legend"><span><span class="amst-calendar__swatch" aria-hidden="true">12</span><span data-wp-text="state.calendarLegend"><?php 
echo \esc_html($ameliastay_view['form']['labels']['legendYourDates']);
?></span></span><span><span class="amst-calendar__unavailable" aria-hidden="true">18</span><?php 
echo \esc_html($ameliastay_view['form']['labels']['legendUnavailable']);
?></span><span hidden data-wp-bind--hidden="!state.showRoomMinimumLegend"><svg class="amst-icon amst-icon--16" aria-hidden="true"><use href="#amst-i-info"></use></svg><span data-wp-text="state.roomMinimumLegend"></span></span></div>
<p class="amst-calendar__checking" hidden data-wp-bind--hidden="!state.checkingMinimum"><?php 
echo \esc_html($ameliastay_view['form']['labels']['checkingMinStay']);
?></p>
<div class="amst-notice amst-notice--warning" role="alert" hidden data-wp-bind--hidden="!state.hintVisible"><svg class="amst-icon amst-icon--18" aria-hidden="true"><use href="#amst-i-info"></use></svg><span><strong data-wp-text="state.hintTitle"></strong> <span data-wp-text="state.hint"></span></span></div>
</div>
<?php 
