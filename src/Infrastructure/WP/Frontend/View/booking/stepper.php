<?php

/**
 * Booking progress, with a compact presentation on narrow forms.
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
<ol class="amst-stepper" aria-label="<?php 
echo \esc_attr($ameliastay_view['form']['labels']['stepsLabel']);
?>">
	<li class="amst-stepper__step is-done">
		<span class="amst-stepper__dot" aria-hidden="true"><svg class="amst-icon amst-icon--14"><use href="#amst-i-check"></use></svg></span>
		<span class="amst-stepper__label"><?php 
echo \esc_html($ameliastay_view['form']['labels']['stepRoom']);
?></span>
		<span class="amst-sr-only"><?php 
echo \esc_html($ameliastay_view['form']['labels']['stepCompleted']);
?></span>
	</li>
	<li class="amst-stepper__line" role="presentation" aria-hidden="true"></li>
	<li class="amst-stepper__step is-current" aria-current="step">
		<span class="amst-stepper__dot" aria-hidden="true">2</span>
		<span class="amst-stepper__label"><?php 
echo \esc_html($ameliastay_view['form']['labels']['stepDetails']);
?></span>
	</li>
	<li class="amst-stepper__line" role="presentation" aria-hidden="true"></li>
	<li class="amst-stepper__step is-upcoming">
		<span class="amst-stepper__dot" aria-hidden="true">3</span>
		<span class="amst-stepper__label"><?php 
echo \esc_html($ameliastay_view['form']['labels']['stepConfirmation']);
?></span>
	</li>
</ol>
<?php 
