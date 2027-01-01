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
<div class="amst-notice amst-notice--danger" role="alert" hidden data-wp-bind--hidden="!state.errorFor.visible"><svg class="amst-icon amst-icon--18" aria-hidden="true"><use href="#amst-i-circle-alert"></use></svg><span data-wp-text="state.errorFor.message"></span><button type="button" class="amst-link has-background has-text-color" data-wp-bind--aria-disabled="state.errorFor.retryDisabled" data-wp-on--click="actions.retry"><?php 
echo \esc_html($ameliastay_view['form']['labels']['tryAgain']);
?></button></div>
<?php 
