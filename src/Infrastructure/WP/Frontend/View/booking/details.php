<?php

/**
 * Guest details, cancellation policy, existing payment flow and quoted summary.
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
<section class="amst-step amst-step--details amst-details" hidden data-wp-bind--hidden="!state.showDetails" aria-labelledby="amst-details-title">
	<?php 
if ('single' === ($ameliastay_view['form']['mode'] ?? 'flow')) {
    ?>
		<nav class="amst-page__breadcrumb" aria-label="<?php 
    echo \esc_attr($ameliastay_view['form']['labels']['stepsLabel']);
    ?>"><button type="button" class="amst-link has-background has-text-color" data-wp-on--click="actions.editStay" data-wp-bind--aria-disabled="state.editStayDisabled" data-wp-text="state.roomTitle"></button><span aria-hidden="true">›</span><span aria-current="step"><?php 
    echo \esc_html($ameliastay_view['form']['labels']['breadcrumbDetails']);
    ?></span></nav>
	<?php 
} else {
    ?>
		<?php 
    require __DIR__ . '/stepper.php';
    ?>
	<?php 
}
?>
	<h2 id="amst-details-title" class="amst-details__title" data-amst-details-title tabindex="-1"><?php 
echo \esc_html($ameliastay_view['form']['labels']['completeBooking']);
?></h2>
	<?php 
require __DIR__ . '/details-notices.php';
?>
	<div class="amst-details__book-notice" data-wp-context='{"bookArea":"details"}'><?php 
require __DIR__ . '/book-notice.php';
?></div>
	<div class="amst-details__layout">
		<div class="amst-details__summary"><?php 
require __DIR__ . '/summary.php';
?></div>
		<div class="amst-details__main">
			<?php 
\AmeliaStay\Infrastructure\WP\Frontend\ModuleFragments::render('details_extras', $ameliastay_view);
?>
			<section class="amst-details-card" aria-labelledby="amst-your-details-title">
				<div><h3 id="amst-your-details-title" class="amst-details-card__title"><?php 
echo \esc_html($ameliastay_view['form']['labels']['yourDetails']);
?></h3><p class="amst-details-card__intro"><?php 
echo \esc_html($ameliastay_view['form']['labels']['noAccountIntro']);
?></p></div>
				<div class="amst-details__fields">
					<?php 
$ameliastay_view['field'] = array('name' => 'firstName', 'label' => 'firstName', 'input_name' => 'first_name', 'type' => 'text', 'autocomplete' => 'given-name');
require __DIR__ . '/field.php';
$ameliastay_view['field'] = array('name' => 'lastName', 'label' => 'lastName', 'input_name' => 'last_name', 'type' => 'text', 'autocomplete' => 'family-name');
require __DIR__ . '/field.php';
?>
				</div>
				<div class="amst-details__fields">
					<?php 
$ameliastay_view['field'] = array('name' => 'email', 'label' => 'email', 'input_name' => 'email', 'type' => 'email', 'autocomplete' => 'email', 'help' => 'emailHelp');
require __DIR__ . '/field.php';
$ameliastay_view['field'] = array('name' => 'phone', 'label' => 'phone', 'help' => 'phoneHelp');
require __DIR__ . '/field.php';
?>
				</div>
				<?php 
if ('off' !== ($ameliastay_view['form']['idDocumentMode'] ?? 'off')) {
    ?>
					<div class="amst-details__fields">
						<?php 
    foreach (array('type', 'number', 'country') as $ameliastay_part) {
        $ameliastay_view['field'] = array('name' => 'id_document_' . $ameliastay_part, 'label' => 'idDocument' . \ucfirst($ameliastay_part), 'document' => $ameliastay_part, 'help' => 'type' === $ameliastay_part ? 'idDocumentHelp' : '');
        require __DIR__ . '/field.php';
    }
    ?>
					</div>
				<?php 
}
?>
				<?php 
$ameliastay_view['field'] = array('name' => 'specialRequests', 'label' => 'message');
require __DIR__ . '/field.php';
unset($ameliastay_view['field']);
?>
			</section>
			<section class="amst-details-card" aria-labelledby="amst-check-in-title">
				<h3 id="amst-check-in-title" class="amst-details-card__title"><?php 
echo \esc_html($ameliastay_view['form']['labels']['checkInAndCancellation']);
?></h3>
				<p class="amst-details__check-in" hidden data-wp-bind--hidden="!state.checkInLine"><svg class="amst-icon amst-icon--18" aria-hidden="true"><use href="#amst-i-clock"></use></svg><span data-wp-text="state.checkInLine"></span></p>
				<div class="amst-notice amst-notice--subtle" hidden data-wp-bind--hidden="!state.cancellationNotice"><svg class="amst-icon amst-icon--18 amst-details__cancellation-icon" aria-hidden="true"><use href="#amst-i-shield-check"></use></svg><span><strong class="amst-details__cancellation-lead"><?php 
echo \esc_html($ameliastay_view['form']['labels']['cancellationPolicyLead']);
?></strong> <span data-wp-text="state.cancellationNotice"></span></span></div>
			</section>
			<?php 
\AmeliaStay\Infrastructure\WP\Frontend\ModuleFragments::render('details_promo', $ameliastay_view);
?>
			<?php 
require \dirname(__DIR__) . '/payment-section.php';
?>
			<div class="amst-details__actions">
				<?php 
if (isset($ameliastay_render)) {
    $ameliastay_render('checkout_button');
}
?>
				<button type="button" class="amst-booking-form__submit amst-button amst-button--primary amst-button--lg has-background has-text-color" data-wp-on--click="ameliastay/payment::actions.submit" hidden data-wp-bind--hidden="ameliastay/payment::!state.showConfirmButton" data-wp-bind--aria-disabled="ameliastay/payment::state.isSubmitDisabled" data-wp-bind--aria-busy="ameliastay/payment::state.isProcessing" data-wp-text="ameliastay/payment::state.submitLabel"><?php 
echo \esc_html($ameliastay_view['labels']['confirmBooking']);
?></button>
				<button type="button" class="amst-details__recheck amst-button amst-button--primary amst-button--lg has-background has-text-color" hidden data-wp-bind--hidden="!state.showHoldExpired" data-wp-bind--aria-disabled="state.busy.recheck" data-wp-bind--aria-busy="state.busy.recheck" data-wp-on--click="actions.recheck"><?php 
echo \esc_html($ameliastay_view['form']['labels']['checkAvailabilityAndPrice']);
?></button>
				<button type="button" class="amst-details__available-rooms amst-button amst-button--primary amst-button--lg has-background has-text-color" hidden data-wp-bind--hidden="!state.showRoomSold" data-wp-bind--aria-disabled="state.busy.search" data-wp-bind--aria-busy="state.busy.search" data-wp-on--click="actions.seeAvailableRooms"><?php 
echo \esc_html($ameliastay_view['form']['labels']['seeAvailableRooms']);
?></button>
				<p class="amst-details__note" data-wp-text="state.noAccountNote"><?php 
echo \esc_html($ameliastay_view['form']['labels']['noAccountNote']);
?></p>
			</div>
		</div>
	</div>
	<?php 
require __DIR__ . '/summary-bar.php';
?>
</section>
<?php 
