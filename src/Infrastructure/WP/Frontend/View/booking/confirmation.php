<?php

/**
 * Token-based booking confirmation, payment outcomes and recovery actions.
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
<section class="amst-step amst-step--confirmation amst-confirmation" hidden data-wp-bind--hidden="!state.showConfirmation" data-kind="loading" data-wp-bind--data-kind="state.confirmationView.kind" data-wp-bind--aria-busy="state.confirmationLoading" aria-labelledby="amst-confirmation-title">
	<!-- Read failure -->
	<div class="amst-notice amst-notice--danger amst-confirmation__error" hidden data-wp-bind--hidden="!state.confirmationError">
		<svg class="amst-icon amst-icon--18" aria-hidden="true"><use href="#amst-i-circle-alert"></use></svg>
		<span data-wp-text="state.confirmationErrorMessage"></span>
		<button type="button" class="amst-link has-background has-text-color" data-wp-bind--aria-disabled="state.confirmationRetryDisabled" data-wp-bind--aria-busy="state.confirmationBusy" data-wp-on--click="actions.retryConfirmation"><?php 
echo \esc_html($ameliastay_view['form']['labels']['tryAgain']);
?></button>
	</div>
	<!-- /Read failure -->

	<!-- Header -->
	<header class="amst-confirmation__header">
		<span class="amst-confirmation__spinner" aria-hidden="true" hidden data-wp-bind--hidden="!state.confirmationLoading"></span>
		<span class="amst-confirmation__status" aria-hidden="true" hidden data-wp-bind--hidden="!state.confirmationView.icon" data-wp-bind--data-tone="state.confirmationView.tone"><template data-wp-each--icon="state.confirmationStatusIcons"><svg class="amst-icon amst-icon--28"><use data-wp-bind--href="state.confirmationView.icon"></use></svg></template></span>
		<h2 id="amst-confirmation-title" class="amst-confirmation__title" data-amst-confirmation-title tabindex="-1" data-wp-text="state.confirmationView.title"><?php 
echo \esc_html($ameliastay_view['form']['labels']['loadingBooking']);
?></h2>
		<p class="amst-confirmation__subtitle" hidden data-wp-bind--hidden="!state.confirmationView.subtitle" data-wp-text="state.confirmationView.subtitle"></p>
		<button type="button" class="amst-link has-background has-text-color" hidden data-wp-bind--hidden="!state.confirmationView.showCheckAgain" data-wp-bind--aria-disabled="state.confirmationBusy" data-wp-bind--aria-busy="state.confirmationBusy" data-wp-on--click="actions.checkConfirmation"><svg class="amst-icon amst-icon--16" aria-hidden="true"><use href="#amst-i-refresh-cw"></use></svg><span><?php 
echo \esc_html($ameliastay_view['form']['labels']['checkAgain']);
?></span></button>
		<div class="amst-confirmation__reference" hidden data-wp-bind--hidden="!state.confirmationView.showReference">
			<span class="amst-confirmation__reference-label"><?php 
echo \esc_html($ameliastay_view['form']['labels']['bookingReference']);
?></span>
			<span class="amst-confirmation__reference-value">
				<strong class="amst-confirmation__reference-number" data-amst-reference data-wp-text="state.confirmationView.reference"></strong>
				<button type="button" class="amst-confirmation__copy has-background has-text-color" aria-label="<?php 
echo \esc_attr($ameliastay_view['form']['labels']['copyReference']);
?>" data-wp-on--click="actions.copyReference"><svg class="amst-icon amst-icon--16" aria-hidden="true"><use href="#amst-i-copy"></use></svg></button>
			</span>
		</div>
	</header>
	<!-- /Header -->

	<!-- Payment hold -->
	<div class="amst-notice amst-notice--warning" hidden data-wp-bind--hidden="!state.confirmationView.holdNotice"><svg class="amst-icon amst-icon--18" aria-hidden="true"><use href="#amst-i-clock"></use></svg><span data-wp-text="state.confirmationView.holdNotice"></span></div>
	<!-- /Payment hold -->

	<!-- Payment recovery -->
	<div class="amst-confirmation__actions amst-confirmation__recovery">
		<button type="button" class="amst-button amst-button--primary amst-button--md has-background has-text-color" hidden data-wp-bind--hidden="!state.confirmationView.showPayAgain" data-wp-bind--aria-disabled="state.confirmationBusy" data-wp-on--click="actions.payAgain"><svg class="amst-icon amst-icon--18" aria-hidden="true"><use href="#amst-i-credit-card"></use></svg><span><?php 
echo \esc_html($ameliastay_view['form']['labels']['payAgain']);
?></span></button>
		<button type="button" class="amst-button amst-button--secondary amst-button--md has-background has-text-color" hidden data-wp-bind--hidden="!state.confirmationView.showChooseMethod" data-wp-bind--aria-disabled="state.confirmationBusy" data-wp-bind--aria-busy="state.busy.recheck" data-wp-on--click="actions.chooseAnotherMethod"><?php 
echo \esc_html($ameliastay_view['form']['labels']['chooseAnotherMethod']);
?></button>
		<button type="button" class="amst-button amst-button--primary amst-button--md has-background has-text-color" hidden data-wp-bind--hidden="!state.confirmationView.showRecheck" data-wp-bind--aria-disabled="state.confirmationBusy" data-wp-bind--aria-busy="state.busy.recheck" data-wp-on--click="actions.chooseAnotherMethod"><?php 
echo \esc_html($ameliastay_view['form']['labels']['checkAvailabilityAndPrice']);
?></button>
	</div>
	<!-- /Payment recovery -->

	<!-- Bank transfer -->
	<section class="amst-confirmation__bank" hidden data-wp-bind--hidden="!state.confirmationView.showBankDetails" aria-labelledby="amst-confirmation-bank-title">
		<h3 id="amst-confirmation-bank-title" class="amst-confirmation__section-title"><?php 
echo \esc_html($ameliastay_view['form']['labels']['bankDetails']);
?></h3>
		<div class="amst-confirmation__bank-box">
			<dl class="amst-confirmation__bank-rows">
				<template data-wp-each--bank="state.confirmationView.bankRows" data-wp-each-key="context.bank.key">
					<div class="amst-confirmation__bank-row" data-wp-class--is-strong="context.bank.strong"><dt data-wp-text="context.bank.label"></dt><dd data-wp-text="context.bank.value"></dd></div>
				</template>
			</dl>
			<p class="amst-confirmation__bank-instructions" hidden data-wp-bind--hidden="!state.confirmationView.bankInstructions" data-wp-text="state.confirmationView.bankInstructions"></p>
		</div>
	</section>
	<div class="amst-notice amst-notice--subtle amst-confirmation__bank-missing" hidden data-wp-bind--hidden="!state.confirmationView.showBankMissing"><svg class="amst-icon amst-icon--18" aria-hidden="true"><use href="#amst-i-mail"></use></svg><span><?php 
echo \esc_html($ameliastay_view['form']['labels']['bankDetailsByEmail']);
?></span></div>
	<!-- /Bank transfer -->

	<!-- Booking summary -->
	<section class="amst-confirmation__summary" hidden data-wp-bind--hidden="!state.confirmationView.showSummary" aria-labelledby="amst-confirmation-summary-title">
		<h3 id="amst-confirmation-summary-title" class="amst-confirmation__section-title"><?php 
echo \esc_html($ameliastay_view['form']['labels']['bookingSummary']);
?></h3>
		<dl class="amst-confirmation__rows">
			<template data-wp-each--row="state.confirmationView.rows" data-wp-each-key="context.row.key">
				<div class="amst-confirmation__row" data-wp-class--is-strong="context.row.strong"><dt data-wp-text="context.row.label"></dt><dd data-wp-text="context.row.value"></dd></div>
			</template>
			<div class="amst-confirmation__row" hidden data-wp-bind--hidden="!state.confirmationView.badge">
				<dt><?php 
echo \esc_html($ameliastay_view['form']['labels']['rowPayment']);
?></dt>
				<dd><span class="amst-badge amst-confirmation__badge" data-wp-bind--data-tone="state.confirmationBadge.tone"><template data-wp-each--icon="state.confirmationBadgeIcons"><svg class="amst-icon amst-icon--14" aria-hidden="true"><use data-wp-bind--href="state.confirmationBadge.icon"></use></svg></template><span data-wp-text="state.confirmationBadge.label"></span></span></dd>
			</div>
		</dl>
	</section>
	<!-- /Booking summary -->

	<!-- Refund and policy -->
	<section class="amst-confirmation__policy" hidden data-wp-bind--hidden="!state.confirmationView.showPolicy" aria-labelledby="amst-confirmation-policy-title">
		<h3 id="amst-confirmation-policy-title" class="amst-confirmation__section-title"><?php 
echo \esc_html($ameliastay_view['form']['labels']['bookingPolicy']);
?></h3>
		<div class="amst-confirmation__policy-group" hidden data-wp-bind--hidden="!state.confirmationView.policy.payment"><h4 class="amst-confirmation__policy-label"><?php 
echo \esc_html($ameliastay_view['form']['labels']['policyPayment']);
?></h4><p data-wp-text="state.confirmationView.policy.payment"></p></div>
		<div class="amst-confirmation__policy-group" hidden data-wp-bind--hidden="!state.confirmationView.policy.cancellation"><h4 class="amst-confirmation__policy-label"><?php 
echo \esc_html($ameliastay_view['form']['labels']['policyCancellation']);
?></h4><p data-wp-text="state.confirmationView.policy.cancellation"></p></div>
		<p class="amst-confirmation__policy-text" hidden data-wp-bind--hidden="!state.confirmationView.policy.text" data-wp-text="state.confirmationView.policy.text"></p>
	</section>
	<div class="amst-notice amst-notice--subtle" hidden data-wp-bind--hidden="!state.confirmationView.showRefund"><svg class="amst-icon amst-icon--18" aria-hidden="true"><use href="#amst-i-info"></use></svg><span><?php 
echo \esc_html($ameliastay_view['form']['labels']['refundNotice']);
?></span></div>
	<!-- /Refund and policy -->

	<!-- Email and next actions -->
	<div class="amst-notice amst-notice--subtle amst-confirmation__email" hidden data-wp-bind--hidden="!state.confirmationView.emailNotice"><svg class="amst-icon amst-icon--18" aria-hidden="true"><use href="#amst-i-mail"></use></svg><span data-wp-text="state.confirmationView.emailNotice"></span></div>
	<div class="amst-confirmation__actions amst-confirmation__next">
		<button type="button" class="amst-button amst-button--secondary amst-button--sm has-background has-text-color" hidden data-wp-bind--hidden="!state.confirmationView.showCalendar" data-wp-on--click="actions.addToCalendar"><svg class="amst-icon amst-icon--18" aria-hidden="true"><use href="#amst-i-calendar"></use></svg><span><?php 
echo \esc_html($ameliastay_view['form']['labels']['addToCalendar']);
?></span></button>
		<button type="button" class="amst-button amst-button--primary amst-button--md has-background has-text-color" hidden data-wp-bind--hidden="!state.confirmationView.showStartNewSearch" data-wp-bind--aria-disabled="state.busy.recheck" data-wp-on--click="actions.startNewSearch"><?php 
echo \esc_html($ameliastay_view['form']['labels']['startNewSearch']);
?></button>
	</div>
	<!-- /Email and next actions -->
</section>
<?php 
