<?php

/**
 * A failed hold request, in the view active when the response arrived.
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
<div class="amst-notice amst-notice--danger" role="alert" hidden data-wp-bind--hidden="!state.bookErrorFor.visible"><svg class="amst-icon amst-icon--18" aria-hidden="true"><use href="#amst-i-circle-alert"></use></svg><span data-wp-text="state.bookErrorFor.message"></span><button type="button" class="amst-link has-background has-text-color" data-wp-bind--aria-disabled="state.bookErrorFor.retryDisabled" data-wp-on--click="actions.retryBook"><?php 
echo \esc_html($ameliastay_view['form']['labels']['tryAgain']);
?></button></div>
<div class="amst-notice amst-notice--warning" role="alert" hidden data-wp-bind--hidden="!state.bookErrorFor.warning"><svg class="amst-icon amst-icon--18" aria-hidden="true"><use href="#amst-i-circle-alert"></use></svg><span data-wp-text="state.bookErrorFor.notice"></span></div>
<?php 
