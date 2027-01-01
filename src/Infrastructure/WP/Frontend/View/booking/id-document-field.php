<?php

/**
 * Guest registration fields in the public details step.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);

\defined('ABSPATH') || exit;
/**
 * Field context from field.php.
 *
 * @var array<string,mixed> $ameliastay_view
 * @var array<string,string> $ameliastay_field
 * @var string $ameliastay_field_name
 * @var string $ameliastay_field_id
 * @var string $ameliastay_field_desc
 */
$ameliastay_required = 'required' === $ameliastay_view['form']['idDocumentMode'];
if ('number' === $ameliastay_field['document']) {
    ?>
	<input id="amst-id_document_number" name="id_document_number" class="amst-field__input" type="text" maxlength="40" autocomplete="off" <?php 
    echo $ameliastay_required ? 'required aria-required="true"' : '';
    ?> data-wp-bind--value="state.idDocument.number" data-wp-on--input="actions.updateIdDocumentField" data-wp-bind--aria-invalid="state.fieldInvalid" aria-describedby="<?php 
    echo \esc_attr($ameliastay_field_desc);
    ?>">
<?php 
} else {
    ?>
	<div class="amst-field__select">
		<select id="<?php 
    echo \esc_attr($ameliastay_field_id);
    ?>" name="<?php 
    echo \esc_attr($ameliastay_field_name);
    ?>" class="amst-field__input" <?php 
    echo $ameliastay_required ? 'required aria-required="true"' : '';
    ?> data-wp-bind--value="state.idDocument.<?php 
    echo \esc_attr($ameliastay_field['document']);
    ?>" data-wp-on--change="actions.updateIdDocumentField" data-wp-bind--aria-invalid="state.fieldInvalid" aria-describedby="<?php 
    echo \esc_attr($ameliastay_field_desc);
    ?>">
			<option value=""></option>
			<?php 
    if ('type' === $ameliastay_field['document']) {
        ?>
				<?php 
        foreach (array('national_id' => 'nationalId', 'passport' => 'passport', 'other' => 'other') as $ameliastay_key => $ameliastay_label) {
            ?>
					<option value="<?php 
            echo \esc_attr($ameliastay_key);
            ?>"><?php 
            echo \esc_html($ameliastay_view['form']['labels'][$ameliastay_label]);
            ?></option>
				<?php 
        }
        ?>
			<?php 
    } else {
        ?>
				<template data-wp-each--country="state.idDocumentCountries" data-wp-each-key="context.country.region"><option data-wp-bind--value="context.country.region" data-wp-bind--selected="state.idDocumentCountrySelected" data-wp-text="context.country.label"></option></template>
			<?php 
    }
    ?>
		</select>
		<svg class="amst-icon amst-icon--18" aria-hidden="true"><use href="#amst-i-chevron-down"></use></svg>
	</div>
<?php 
}
