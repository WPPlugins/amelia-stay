<?php

/**
 * Quoted booking summary shared by the sidebar, medium-width block and compact sheet.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);

\defined('ABSPATH') || exit;
/**
 * Template data; summary_sheet omits the repeated title inside the sheet.
 *
 * @var array<string, mixed> $ameliastay_view
 */
?>
<section class="amst-summary">
	<header class="amst-summary__header">
		<?php 
if (empty($ameliastay_view['summary_sheet'])) {
    ?>
			<h3 class="amst-summary__title"><?php 
    echo \esc_html($ameliastay_view['form']['labels']['yourBooking']);
    ?></h3>
		<?php 
}
?>
		<button type="button" class="amst-link has-background has-text-color" data-wp-bind--aria-disabled="state.editStayDisabled" data-wp-on--click="actions.editStay"><svg class="amst-icon amst-icon--16" aria-hidden="true"><use href="#amst-i-pencil"></use></svg><?php 
echo \esc_html($ameliastay_view['form']['labels']['edit']);
?></button>
	</header>
	<div class="amst-summary__room">
		<img class="amst-summary__photo" hidden data-wp-bind--hidden="!state.summary.photo" data-wp-bind--src="state.summaryPhoto.url" data-wp-bind--srcset="state.summaryPhoto.srcset" data-wp-bind--alt="state.summaryPhoto.alt" data-wp-bind--width="state.summaryPhoto.width" data-wp-bind--height="state.summaryPhoto.height" sizes="56px" loading="lazy" decoding="async">
		<span class="amst-summary__placeholder" data-wp-bind--hidden="state.summary.photo" aria-hidden="true"><svg class="amst-icon amst-icon--24"><use href="#amst-i-image"></use></svg></span>
		<div class="amst-summary__room-text"><strong class="amst-summary__room-name" data-wp-text="state.summary.roomName"></strong><span class="amst-summary__room-meta" data-wp-text="state.summary.roomMeta"></span></div>
	</div>
	<div class="amst-summary__rate">
		<div><strong class="amst-summary__rate-name" data-wp-text="state.summary.rateName"></strong><p class="amst-summary__cancellation" data-wp-class--is-free="state.summary.cancellationFree" data-wp-text="state.summary.cancellation"></p></div>
		<button type="button" class="amst-link has-background has-text-color" data-wp-bind--aria-disabled="state.changeRateDisabled" data-wp-on--click="actions.changeRate"><?php 
echo \esc_html($ameliastay_view['form']['labels']['changeRate']);
?></button>
	</div>
	<dl class="amst-summary__stay">
		<div class="amst-summary__row"><dt><?php 
echo \esc_html($ameliastay_view['form']['labels']['checkIn']);
?></dt><dd><span data-wp-text="state.summary.checkIn"></span><span class="amst-summary__time" hidden data-wp-bind--hidden="!state.summary.checkInTime" data-wp-text="state.summary.checkInTime"></span></dd></div>
		<div class="amst-summary__row"><dt><?php 
echo \esc_html($ameliastay_view['form']['labels']['checkOut']);
?></dt><dd><span data-wp-text="state.summary.checkOut"></span><span class="amst-summary__time" hidden data-wp-bind--hidden="!state.summary.checkOutTime" data-wp-text="state.summary.checkOutTime"></span></dd></div>
		<div class="amst-summary__row"><dt><?php 
echo \esc_html($ameliastay_view['form']['labels']['rowNights']);
?></dt><dd data-wp-text="state.summary.nights"></dd></div>
		<div class="amst-summary__row"><dt><?php 
echo \esc_html($ameliastay_view['form']['labels']['rowGuests']);
?></dt><dd data-wp-text="state.summary.guests"></dd></div>
	</dl>
	<dl class="amst-summary__prices"><template data-wp-each--line="state.summary.prices" data-wp-each-key="context.line.key"><div class="amst-summary__row" data-wp-class--is-discount="context.line.discount"><dt data-wp-text="context.line.label"></dt><dd data-wp-text="context.line.value"></dd></div></template></dl>
	<div class="amst-summary__total"><span><?php 
echo \esc_html($ameliastay_view['form']['labels']['rowTotal']);
?></span><strong data-wp-text="state.summary.total"></strong></div>
	<dl class="amst-summary__pay-split"><template data-wp-each--line="state.summary.paySplit" data-wp-each-key="context.line.key"><div class="amst-summary__row"><dt data-wp-text="context.line.label"></dt><dd data-wp-text="context.line.value"></dd></div></template></dl>
</section>
<?php 
