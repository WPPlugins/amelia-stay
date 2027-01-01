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
$ameliastay_guest_id = isset($ameliastay_view['guestId']) ? '-' . $ameliastay_view['guestId'] : '';
?>
<div class="amst-search__guests">
<button type="button" class="amst-picker has-background has-text-color" data-amst-guests-trigger data-wp-on--click="actions.toggleGuests" aria-haspopup="dialog" aria-controls="amst-guests<?php 
echo \esc_attr($ameliastay_guest_id);
?>" data-wp-bind--aria-expanded="state.guestsOpen" data-wp-class--is-active="state.guestsOpen">
<svg class="amst-icon amst-icon--18" aria-hidden="true"><use href="#amst-i-users"></use></svg><span class="amst-picker__text"><span class="amst-picker__label"><?php 
echo \esc_html($ameliastay_view['form']['labels']['guests']);
?><span class="amst-picker__separator">,</span></span><span class="amst-picker__value"><span data-wp-bind--hidden="state.hydrated"><?php 
echo \esc_html($ameliastay_view['form']['initialGuestsLabel']);
?></span><span hidden data-wp-bind--hidden="!state.hydrated" data-wp-text="state.guestsLabel"></span></span></span></button>
<div id="amst-guests<?php 
echo \esc_attr($ameliastay_guest_id);
?>" class="amst-guests" role="dialog" aria-label="<?php 
echo \esc_html($ameliastay_view['form']['labels']['guests']);
?>" hidden data-wp-bind--hidden="!state.guestsOpen">
<div class="amst-guests__row" role="group" aria-labelledby="amst-adults-label<?php 
echo \esc_attr($ameliastay_guest_id);
?>">
<div class="amst-guests__labels"><span id="amst-adults-label<?php 
echo \esc_attr($ameliastay_guest_id);
?>" class="amst-guests__title"><?php 
echo \esc_html($ameliastay_view['form']['labels']['adults']);
?></span><span class="amst-guests__help"><?php 
echo \esc_html($ameliastay_view['form']['labels']['adultsHelp']);
?></span></div>
<div class="amst-guests__stepper">
<button type="button" class="amst-button amst-button--secondary amst-guests__step has-background has-text-color" aria-label="<?php 
echo \esc_html($ameliastay_view['form']['labels']['removeAdult']);
?>" data-wp-bind--aria-disabled="!state.canDecAdults" data-wp-context='{"guest":"adults","delta":-1}' data-wp-on--click="actions.changeGuests"><svg class="amst-icon amst-icon--16" aria-hidden="true"><use href="#amst-i-minus"></use></svg></button>
<output aria-live="polite" data-wp-text="state.draft.adults"></output>
<button type="button" class="amst-button amst-button--secondary amst-guests__step has-background has-text-color" aria-label="<?php 
echo \esc_html($ameliastay_view['form']['labels']['addAdult']);
?>" aria-describedby="amst-guests-limit<?php 
echo \esc_attr($ameliastay_guest_id);
?>" data-wp-bind--aria-disabled="!state.canIncAdults" data-wp-context='{"guest":"adults","delta":1}' data-wp-on--click="actions.changeGuests"><svg class="amst-icon amst-icon--16" aria-hidden="true"><use href="#amst-i-plus"></use></svg></button>
</div></div><div class="amst-guests__row" role="group" aria-labelledby="amst-children-label<?php 
echo \esc_attr($ameliastay_guest_id);
?>" hidden data-wp-bind--hidden="!state.showChildren">
<div class="amst-guests__labels"><span id="amst-children-label<?php 
echo \esc_attr($ameliastay_guest_id);
?>" class="amst-guests__title"><?php 
echo \esc_html($ameliastay_view['form']['labels']['children']);
?></span><span class="amst-guests__help"><?php 
echo \esc_html($ameliastay_view['form']['labels']['childrenHelp']);
?></span></div>
<div class="amst-guests__stepper">
<button type="button" class="amst-button amst-button--secondary amst-guests__step has-background has-text-color" aria-label="<?php 
echo \esc_html($ameliastay_view['form']['labels']['removeChild']);
?>" data-wp-bind--aria-disabled="!state.canDecChildren" data-wp-context='{"guest":"children","delta":-1}' data-wp-on--click="actions.changeGuests"><svg class="amst-icon amst-icon--16" aria-hidden="true"><use href="#amst-i-minus"></use></svg></button>
<output aria-live="polite" data-wp-text="state.draft.children"></output>
<button type="button" class="amst-button amst-button--secondary amst-guests__step has-background has-text-color" aria-label="<?php 
echo \esc_html($ameliastay_view['form']['labels']['addChild']);
?>" aria-describedby="amst-guests-limit<?php 
echo \esc_attr($ameliastay_guest_id);
?>" data-wp-bind--aria-disabled="!state.canIncChildren" data-wp-context='{"guest":"children","delta":1}' data-wp-on--click="actions.changeGuests"><svg class="amst-icon amst-icon--16" aria-hidden="true"><use href="#amst-i-plus"></use></svg></button>
</div></div><p id="amst-guests-limit<?php 
echo \esc_attr($ameliastay_guest_id);
?>" class="amst-guests__limit" aria-live="polite" data-wp-text="state.guestsLimitNote"></p><button type="button" class="amst-button amst-button--primary amst-button--sm has-background has-text-color" data-wp-on--click="actions.closeGuests"><?php 
echo \esc_html($ameliastay_view['form']['labels']['done']);
?></button></div></div>
<?php 
