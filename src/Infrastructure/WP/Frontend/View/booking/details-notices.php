<?php

/**
 * Hold, availability and confirmation notices above the details content.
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
<section class="amst-details__notice amst-notice amst-notice--warning" data-amst-hold-notice tabindex="-1" hidden data-wp-bind--hidden="!state.showHoldExpired" data-wp-bind--role="state.holdNoticeRole">
	<svg class="amst-icon amst-icon--18" aria-hidden="true"><use href="#amst-i-clock"></use></svg>
	<span><?php 
echo \esc_html($ameliastay_view['form']['labels']['holdExpired']);
?></span>
</section>
<section class="amst-details__notice amst-notice amst-notice--danger" data-amst-room-sold-notice tabindex="-1" hidden data-wp-bind--hidden="!state.showRoomSold">
	<svg class="amst-icon amst-icon--18" aria-hidden="true"><use href="#amst-i-circle-alert"></use></svg>
	<span data-wp-text="state.roomSoldText"><?php 
echo \esc_html($ameliastay_view['form']['labels']['roomSold']);
?></span>
</section>
<section class="amst-details__notice amst-notice amst-notice--warning" data-amst-price-change-notice tabindex="-1" hidden data-wp-bind--hidden="!state.showPriceChange">
	<svg class="amst-icon amst-icon--18" aria-hidden="true"><use href="#amst-i-info"></use></svg>
	<span data-wp-text="state.priceChangeMessage"></span>
</section>
<section class="amst-details__notice amst-notice amst-notice--warning" data-amst-booking-progress-notice tabindex="-1" hidden data-wp-bind--hidden="!state.showBookingInProgress">
	<svg class="amst-icon amst-icon--18" aria-hidden="true"><use href="#amst-i-info"></use></svg>
	<span><?php 
echo \esc_html($ameliastay_view['form']['labels']['bookingInProgress']);
?></span>
</section>
<section class="amst-details__notice amst-notice amst-notice--danger" data-amst-details-error tabindex="-1" role="alert" hidden data-wp-bind--hidden="!state.detailsErrorVisible">
	<svg class="amst-icon amst-icon--18" aria-hidden="true"><use href="#amst-i-circle-alert"></use></svg>
	<span data-wp-text="state.detailsErrorMessage"></span>
	<button type="button" class="amst-link has-background has-text-color" data-wp-bind--aria-disabled="state.detailsRetryDisabled" data-wp-bind--aria-busy="state.busy.recheck" data-wp-on--click="actions.retryDetails"><?php 
echo \esc_html($ameliastay_view['form']['labels']['tryAgain']);
?></button>
</section>
<?php 
