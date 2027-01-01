<?php

/**
 * Compact quoted total and summary-sheet trigger.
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
<div class="amst-summary-bar">
	<div class="amst-summary-bar__content">
		<div class="amst-summary-bar__price"><strong data-wp-text="state.summary.total"></strong><span><?php 
echo \esc_html($ameliastay_view['form']['labels']['totalUnit']);
?></span></div>
		<p class="amst-summary-bar__subline" data-wp-text="state.summary.stickySubline"></p>
	</div>
	<button type="button" class="amst-summary-bar__details has-background has-text-color" aria-haspopup="dialog" aria-controls="amst-summary-sheet" data-wp-bind--aria-expanded="state.summaryOpen" data-wp-on--click="actions.openSummary"><?php 
echo \esc_html($ameliastay_view['form']['labels']['showSummary']);
?><svg class="amst-icon amst-icon--18" aria-hidden="true"><use href="#amst-i-chevron-up"></use></svg></button>
</div>
<?php 
