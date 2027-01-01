<?php

/**
 * Guest payment section: method cards, amounts, status and errors.
 *
 * Rendered inside `booking-form.php` as its own region (store `ameliastay/payment`). Gateways render into the
 * `data-amst-mount` elements. Directives use getters that the server does not know, so each
 * binding is written to give the right server markup when it evaluates to nothing. The selected
 * card is the exception: `state.selected` is plain state the server seeds, so the first card is
 * checked and has `is-selected` before the script runs.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);

\defined('ABSPATH') || exit;
/**
 * Template data: `methods` (payment-config `methods[]`) and `labels` (`PaymentLabels::all()`); the
 * amount notice reads the checkout store.
 *
 * @var array<string, mixed> $ameliastay_view
 */
$ameliastay_labels = \is_array($ameliastay_view['labels'] ?? null) ? $ameliastay_view['labels'] : array();
$ameliastay_methods = \is_array($ameliastay_view['methods'] ?? null) ? $ameliastay_view['methods'] : array();
$ameliastay_text = static function (string $key) use ($ameliastay_labels): string {
    $value = $ameliastay_labels[$key] ?? '';
    return \is_string($value) ? $value : '';
};
$ameliastay_names = array();
foreach (\AmeliaStay\Infrastructure\WP\Frontend\PaymentSection::ordered_methods(\array_filter($ameliastay_methods, 'is_array')) as $ameliastay_method) {
    if (\is_array($ameliastay_method) && \is_string($ameliastay_method['method'] ?? null)) {
        $ameliastay_names[] = $ameliastay_method['method'];
    }
}
$ameliastay_fragments = \AmeliaStay\Infrastructure\WP\Frontend\ModuleFragments::all();
$ameliastay_render = static function (string $slot) use ($ameliastay_fragments, $ameliastay_view): void {
    foreach ($ameliastay_fragments[$slot] ?? array() as $fragment) {
        $fragment($ameliastay_view);
    }
};
$ameliastay_cards = array('square' => array('squareTitle', 'squareSubtitle'), 'bank_transfer' => array('bankTransferTitle', 'bankTransferSubtitle'));
foreach ($ameliastay_names as $ameliastay_method_name) {
    if (isset($ameliastay_fragments['fields_' . $ameliastay_method_name])) {
        $ameliastay_cards[$ameliastay_method_name] = array($ameliastay_method_name . 'Title', $ameliastay_method_name . 'Subtitle');
    }
}
$ameliastay_names = \array_values(\array_intersect($ameliastay_names, \array_keys($ameliastay_cards)));
?>
<section
	class="amst-payment<?php 
echo 1 === \count($ameliastay_names) ? ' amst-payment--single' : '';
?>"
	hidden data-wp-bind--hidden="!state.showSection"
	aria-labelledby="amst-payment-title"
	data-wp-interactive="ameliastay/payment"
	data-wp-init="callbacks.init"
	data-wp-watch---amount="callbacks.syncAmount"
	data-wp-watch---selection="callbacks.syncSelection"
	data-wp-class--is-processing="state.isProcessing"
	data-wp-class--is-done="state.isDone"
>
	<h2 id="amst-payment-title" class="amst-payment__title"><?php 
echo \esc_html($ameliastay_text('title'));
?></h2>

	<div class="amst-notice amst-notice--subtle amst-payment__amount-notice"><svg class="amst-icon amst-icon--18" aria-hidden="true"><use href="#amst-i-info"></use></svg><span data-wp-text="ameliastay/checkout::state.dueNowNotice"></span></div>

	<?php 
$ameliastay_render('before_methods');
?>

	<?php 
if (array() !== $ameliastay_names) {
    ?>
		<!-- Methods -->
		<div
			class="amst-payment__methods"
			<?php 
    if (\count($ameliastay_names) > 1) {
        ?>
				role="radiogroup"<?php 
    }
    ?>
			aria-label="<?php 
    echo \esc_attr($ameliastay_text('methodsLabel'));
    ?>"
			data-wp-bind--hidden="state.hideMethods"
		>
			<?php 
    foreach ($ameliastay_names as $ameliastay_index => $ameliastay_name) {
        ?>
				<?php 
        $ameliastay_id = 'amst-payment-method-' . $ameliastay_name;
        $ameliastay_icon = \AmeliaStay\Infrastructure\WP\Frontend\PaymentSection::card_icon($ameliastay_name);
        ?>
				<div
					class="amst-payment__method<?php 
        echo 0 === $ameliastay_index ? ' is-selected' : '';
        ?>"
					data-amst-method="<?php 
        echo \esc_attr($ameliastay_name);
        ?>"
					data-wp-context="<?php 
        echo \esc_attr((string) \wp_json_encode(array('method' => $ameliastay_name)));
        ?>"
					data-wp-class--is-selected="state.selected.<?php 
        echo \esc_attr($ameliastay_name);
        ?>"
					data-wp-class--is-disabled="state.isMethodDisabled"
					data-wp-class--is-unavailable="state.isMethodUnavailable"
				>
					<?php 
        if (\count($ameliastay_names) > 1) {
            ?>
					<label class="amst-payment__method-header" for="<?php 
            echo \esc_attr($ameliastay_id);
            ?>">
						<input
							type="radio"
							class="amst-payment__radio"
							id="<?php 
            echo \esc_attr($ameliastay_id);
            ?>"
							name="amst_payment_method"
							value="<?php 
            echo \esc_attr($ameliastay_name);
            ?>"
							<?php 
            \checked(0, $ameliastay_index);
            ?>
							data-wp-bind--checked="state.selected.<?php 
            echo \esc_attr($ameliastay_name);
            ?>"
							data-wp-bind--disabled="state.isMethodDisabled"
							data-wp-on--change="actions.selectMethod"
						/>
						<span class="amst-payment__radio-mark" aria-hidden="true"></span>
						<span class="amst-payment__method-text">
							<span class="amst-payment__method-title"><?php 
            echo \esc_html($ameliastay_text($ameliastay_cards[$ameliastay_name][0]));
            ?></span>
							<span class="amst-payment__method-subtitle">
							<?php 
            if ('bank_transfer' === $ameliastay_name) {
                require __DIR__ . '/booking/bank-description.php';
            } elseif (isset($ameliastay_fragments['subtitle_' . $ameliastay_name])) {
                $ameliastay_render('subtitle_' . $ameliastay_name);
            } else {
                echo \esc_html($ameliastay_text($ameliastay_cards[$ameliastay_name][1]));
            }
            ?>
								</span>
							<!-- Minimum amount -->
							<span class="amst-payment__method-note" data-wp-text="state.methodNote"></span>
							<!-- /Minimum amount -->
						</span>
						<?php 
            if (null !== $ameliastay_icon) {
                ?>
							<svg class="amst-icon amst-icon--20 amst-payment__method-mark" aria-hidden="true"><use href="<?php 
                echo \esc_attr($ameliastay_icon);
                ?>"></use></svg>
						<?php 
            }
            ?>
					</label>
					<?php 
        }
        ?>

						<div class="amst-payment__method-body">
							<?php 
        if (isset($ameliastay_fragments['fields_' . $ameliastay_name])) {
            ?>
								<?php 
            $ameliastay_render('fields_' . $ameliastay_name);
            ?>
							<?php 
        } elseif ('square' === $ameliastay_name) {
            ?>
								<div class="amst-payment__mount" data-amst-mount="square-wallets"></div>
								<div class="amst-payment__mount" data-amst-mount="square-card"></div>
							<?php 
        } else {
            ?>
								<?php 
            if (1 === \count($ameliastay_names)) {
                ?>
									<p class="amst-payment__help amst-payment__deadline"><?php 
                require __DIR__ . '/booking/bank-description.php';
                ?></p>
								<?php 
            }
            ?>
								<p class="amst-payment__help amst-payment__note"><svg class="amst-icon amst-icon--14" aria-hidden="true"><use href="#amst-i-info"></use></svg><?php 
            echo \esc_html($ameliastay_text('bankTransferHelp'));
            ?></p>
							<?php 
        }
        ?>
							<template data-wp-each--error="state.methodErrors">
								<div class="amst-payment__error amst-notice amst-notice--danger" role="alert" aria-live="assertive">
									<svg class="amst-icon amst-icon--18" aria-hidden="true"><use href="#amst-i-circle-alert"></use></svg>
									<span data-wp-text="state.visibleError"></span>
									<button type="button" class="amst-link has-background has-text-color" hidden data-wp-bind--hidden="!state.showRetry" data-wp-bind--aria-disabled="state.isSubmitDisabled" data-wp-on--click="actions.submit"><?php 
        echo \esc_html($ameliastay_text('tryAgain'));
        ?></button>
								</div>
							</template>
							<?php 
        $ameliastay_render('footer_' . $ameliastay_name);
        ?>
							<?php 
        if ('square' === $ameliastay_name) {
            ?>
								<p class="amst-payment__help amst-payment__secure"><svg class="amst-icon amst-icon--14" aria-hidden="true"><use href="#amst-i-lock"></use></svg><?php 
            echo \esc_html($ameliastay_text('secureSquare'));
            ?></p>
							<?php 
        }
        ?>
						</div>
				</div>
			<?php 
    }
    ?>
		</div>
		<!-- /Methods -->
	<?php 
}
?>

<?php 
$ameliastay_render('after_methods');
?>


	<!-- Status -->
	<p class="amst-payment__status" role="status" aria-live="polite" data-wp-text="state.statusMessage"></p>
	<!-- /Status -->

	<!-- Error -->
	<template data-wp-each--error="state.sectionErrors">
		<div class="amst-payment__error amst-notice amst-notice--danger" role="alert" aria-live="assertive">
			<svg class="amst-icon amst-icon--18" aria-hidden="true"><use href="#amst-i-circle-alert"></use></svg>
			<span data-wp-text="state.visibleError"></span>
			<button type="button" class="amst-link has-background has-text-color" hidden data-wp-bind--hidden="!state.showRetry" data-wp-bind--aria-disabled="state.isSubmitDisabled" data-wp-on--click="actions.submit"><?php 
echo \esc_html($ameliastay_text('tryAgain'));
?></button>
		</div>
	</template>
	<!-- /Error -->


</section>
<?php 
