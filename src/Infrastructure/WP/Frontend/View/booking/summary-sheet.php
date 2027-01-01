<?php

/**
 * Compact summary dialog; native modal state is controlled by the checkout store.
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
<dialog id="amst-summary-sheet" class="amst-dialog amst-dialog--summary" aria-labelledby="amst-summary-title" data-wp-on--cancel="actions.cancelSummary" data-wp-on--click="actions.summaryBackdrop">
	<header class="amst-summary-sheet__header">
		<h2 id="amst-summary-title" class="amst-summary-sheet__title" data-amst-summary-title tabindex="-1"><?php 
echo \esc_html($ameliastay_view['form']['labels']['yourBooking']);
?></h2>
		<button type="button" class="amst-summary-sheet__close has-background has-text-color" aria-label="<?php 
echo \esc_attr($ameliastay_view['form']['labels']['close']);
?>" data-wp-on--click="actions.closeSummary"><svg class="amst-icon amst-icon--20" aria-hidden="true"><use href="#amst-i-x"></use></svg></button>
	</header>
	<div class="amst-summary-sheet__body">
		<?php 
$ameliastay_view['summary_sheet'] = \true;
require __DIR__ . '/summary.php';
unset($ameliastay_view['summary_sheet']);
?>
	</div>
</dialog>
<?php 
