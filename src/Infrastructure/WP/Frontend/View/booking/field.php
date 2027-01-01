<?php

/**
 * Guest field, including the country-select phone input and optional message.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);

\defined('ABSPATH') || exit;
/**
 * Template data: form labels and the current field descriptor.
 *
 * @var array<string, mixed> $ameliastay_view
 */
$ameliastay_field = $ameliastay_view['field'];
$ameliastay_field_name = $ameliastay_field['name'];
$ameliastay_field_id = 'amst-' . $ameliastay_field_name;
$ameliastay_field_help = $ameliastay_field['help'] ?? '';
$ameliastay_field_error = $ameliastay_field_id . '-error';
$ameliastay_field_desc = $ameliastay_field_error . ('' !== $ameliastay_field_help ? ' ' . $ameliastay_field_id . '-help' : '');
?>
<div class="amst-field<?php 
echo 'phone' === $ameliastay_field_name ? ' amst-phone' : '';
?>" data-wp-context="<?php 
echo \esc_attr((string) \wp_json_encode(array('field' => $ameliastay_field_name)));
?>">
	<label class="amst-field__label" for="<?php 
echo \esc_attr($ameliastay_field_id);
?>">
		<?php 
echo \esc_html($ameliastay_view['form']['labels'][$ameliastay_field['label']]);
?>
		<?php 
if (isset($ameliastay_field['document']) && 'optional' === $ameliastay_view['form']['idDocumentMode']) {
    ?>
			<?php 
    echo \esc_html($ameliastay_view['form']['labels']['idDocumentOptional']);
    ?>
		<?php 
} elseif ('specialRequests' !== $ameliastay_field_name) {
    ?>
			<span class="amst-field__required" aria-hidden="true">*</span>
		<?php 
}
?>
	</label>
	<?php 
if ('phone' === $ameliastay_field_name) {
    ?>
		<div class="amst-phone__row">
			<div class="amst-phone__country">
				<label class="amst-sr-only" for="amst-phone-region"><?php 
    echo \esc_html($ameliastay_view['form']['labels']['countryCode']);
    ?></label>
				<span class="amst-phone__region" aria-hidden="true" data-wp-text="state.phone.region"></span>
				<span class="amst-phone__code" aria-hidden="true" data-wp-text="state.phoneCallingCode"></span>
				<svg class="amst-phone__chevron amst-icon amst-icon--16" aria-hidden="true"><use href="#amst-i-chevron-down"></use></svg>
				<select id="amst-phone-region" class="amst-phone__select" data-wp-bind--value="state.phone.region" data-wp-on--change="actions.updatePhoneRegion">
					<template data-wp-each--country="state.phoneCountries" data-wp-each-key="context.country.region"><option data-wp-bind--value="context.country.region" data-wp-bind--selected="state.phoneCountrySelected" data-wp-text="context.country.label"></option></template>
				</select>
			</div>
			<input id="amst-phone" class="amst-field__input amst-phone__number" name="phone" type="tel" inputmode="tel" autocomplete="tel-national" required data-wp-bind--value="state.phone.national" data-wp-bind--aria-invalid="state.fieldInvalid" aria-describedby="<?php 
    echo \esc_attr($ameliastay_field_desc);
    ?>" data-wp-on--input="actions.updateGuestField">
		</div>
	<?php 
} elseif (isset($ameliastay_field['document'])) {
    ?>
		<?php 
    require __DIR__ . '/id-document-field.php';
    ?>
	<?php 
} elseif ('specialRequests' === $ameliastay_field_name) {
    ?>
		<textarea id="amst-specialRequests" class="amst-field__input amst-field__input--textarea" name="special_requests" rows="3" maxlength="2000" placeholder="<?php 
    echo \esc_attr($ameliastay_view['form']['labels']['messagePlaceholder']);
    ?>" data-wp-bind--value="state.fieldValue" data-wp-bind--aria-invalid="state.fieldInvalid" aria-describedby="<?php 
    echo \esc_attr($ameliastay_field_desc);
    ?>" data-wp-on--input="actions.updateGuestField"></textarea>
	<?php 
} else {
    ?>
		<input id="<?php 
    echo \esc_attr($ameliastay_field_id);
    ?>" class="amst-field__input" name="<?php 
    echo \esc_attr($ameliastay_field['input_name']);
    ?>" type="<?php 
    echo \esc_attr($ameliastay_field['type']);
    ?>" autocomplete="<?php 
    echo \esc_attr($ameliastay_field['autocomplete']);
    ?>" required
			<?php 
    if ('email' === $ameliastay_field_name) {
        ?>
				inputmode="email"
			<?php 
    }
    ?>
			data-wp-bind--value="state.fieldValue" data-wp-bind--aria-invalid="state.fieldInvalid" aria-describedby="<?php 
    echo \esc_attr($ameliastay_field_desc);
    ?>" data-wp-on--input="actions.updateGuestField">
	<?php 
}
?>
	<?php 
if ('' !== $ameliastay_field_help) {
    ?>
		<p id="<?php 
    echo \esc_attr($ameliastay_field_id . '-help');
    ?>" class="amst-field__helper" data-wp-bind--hidden="state.fieldInvalid"><?php 
    echo \esc_html($ameliastay_view['form']['labels'][$ameliastay_field_help]);
    ?></p>
	<?php 
}
?>
	<p id="<?php 
echo \esc_attr($ameliastay_field_error);
?>" class="amst-field__error" hidden data-wp-bind--hidden="!state.fieldInvalid" data-wp-text="state.fieldError"></p>
</div>
<?php 
