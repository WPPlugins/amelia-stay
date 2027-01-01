<?php

/**
 * Accommodation page totals, shared between the box and compact content.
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
<section class="amst-price-box amst-page__price" hidden data-wp-bind--hidden="!state.pageAvailable">
	<h3 class="amst-room-dialog__heading amst-page__compact"><?php 
echo \esc_html($ameliastay_view['form']['labels']['priceForStay']);
?></h3>
	<dl class="amst-price-box__lines"><template data-wp-each--line="state.roomBreakdown" data-wp-each-key="context.line.key"><div class="amst-price-box__row" data-wp-class--is-discount="context.line.discount"><dt data-wp-text="context.line.label"></dt><dd data-wp-text="context.line.value"></dd></div></template></dl>
	<div class="amst-divider"></div>
	<div class="amst-price-box__total"><span data-wp-text="state.roomTotalLabel"></span><strong data-wp-text="state.roomTotal"></strong></div>
	<dl class="amst-price-box__pay-split"><template data-wp-each--line="state.roomPaySplit" data-wp-each-key="context.line.key"><div class="amst-price-box__row"><dt data-wp-text="context.line.label"></dt><dd data-wp-text="context.line.value"></dd></div></template></dl>
	<button type="button" class="amst-page__desktop amst-button amst-button--primary amst-button--md has-background has-text-color" data-wp-text="state.pageBookLabel" data-wp-on--click="actions.book" data-wp-bind--aria-busy="state.busy.book" data-wp-bind--aria-disabled="state.busy.book"><?php 
echo \esc_html($ameliastay_view['form']['labels']['bookNow']);
?></button>
	<p class="amst-page__desktop amst-price-box__caption"><?php 
echo \esc_html($ameliastay_view['form']['labels']['notChargedYet']);
?></p>
</section>
<?php 
