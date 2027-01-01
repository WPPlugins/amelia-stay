<?php

/**
 * A bookable rate option, bound to the current rate in the room's list.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);

\defined('ABSPATH') || exit;
?>
<label class="amst-rate-card" data-wp-class--is-selected="context.rate.selected" data-wp-class--is-busy="state.busy.book">
	<input class="amst-rate-card__input" type="radio" name="amst-rate" data-wp-bind--value="context.rate.id" data-wp-bind--checked="context.rate.selected" data-wp-on--change="actions.selectRate" data-wp-bind--disabled="state.busy.book">
	<span class="amst-radio" aria-hidden="true"></span>
	<span class="amst-rate-card__content"><span class="amst-rate-card__title" data-wp-text="context.rate.name"></span><span class="amst-rate-card__meal" hidden data-wp-bind--hidden="!context.rate.meal"><svg class="amst-icon amst-icon--16" aria-hidden="true"><use data-wp-bind--href="context.rate.mealIcon"></use></svg><span data-wp-text="context.rate.meal"></span></span><span class="amst-rate-card__cancellation" data-wp-class--is-free="context.rate.cancellationFree"><svg class="amst-icon amst-icon--16" aria-hidden="true"><use data-wp-bind--href="context.rate.cancellationIcon"></use></svg><span data-wp-text="context.rate.cancellation"></span></span><?php 
\AmeliaStay\Infrastructure\WP\Frontend\ModuleFragments::render('rate_card_discount', array());
?></span>
	<span class="amst-rate-card__price"><span class="amst-rate-card__totals"><?php 
\AmeliaStay\Infrastructure\WP\Frontend\ModuleFragments::render('rate_card_old_total', array());
?><strong class="amst-rate-card__total" data-wp-text="context.rate.total"></strong></span><span class="amst-rate-card__night" data-wp-text="context.rate.perNight"></span></span>
</label>
<?php 
