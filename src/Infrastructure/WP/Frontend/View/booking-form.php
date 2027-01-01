<?php

/**
 * Guest booking form shell with a nested payment region and confirm button.
 * The flow steps are supplied by AMST-38; editor notices live outside the interactive region.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);

\defined('ABSPATH') || exit;
/**
 * Template data: `methods`, `labels`, `style` (inline `--amst-*` declarations, may be empty).
 *
 * @var array<string, mixed> $ameliastay_view
 */
$ameliastay_form_labels = \is_array($ameliastay_view['labels'] ?? null) ? $ameliastay_view['labels'] : array();
$ameliastay_form_text = static function (string $key) use ($ameliastay_form_labels): string {
    $value = $ameliastay_form_labels[$key] ?? '';
    return \is_string($value) ? $value : '';
};
$ameliastay_form_style = \is_string($ameliastay_view['style'] ?? null) ? $ameliastay_view['style'] : '';
?>
<div class="amst-booking" data-amst-booking>
	<?php 
if (!empty($ameliastay_view['duplicate_notice'])) {
    ?>
		<p class="amst-booking-notice" data-amst-duplicate-notice hidden><?php 
    echo \esc_html(\str_replace(array('[', ']'), array('&#91;', '&#93;'), (string) $ameliastay_view['duplicate_notice']));
    ?></p>
	<?php 
}
?>
	<?php 
if (!empty($ameliastay_view['editor_notice'])) {
    ?>
		<p class="amst-booking-notice"><?php 
    echo \esc_html($ameliastay_view['editor_notice']);
    ?></p>
	<?php 
}
?>
<div
	class="amst-booking-form"
	data-wp-interactive="ameliastay/checkout"
	data-wp-init="callbacks.init"
	data-wp-watch---persist="callbacks.persist" data-wp-watch---hold="callbacks.watchHold"
	data-wp-watch---payment="callbacks.watchPayment" data-wp-watch---page="callbacks.watchPageSearch"
	<?php 
if ('' !== $ameliastay_form_style) {
    ?>
		style="<?php 
    echo \esc_attr($ameliastay_form_style);
    ?>"
	<?php 
}
?>
>
	<!-- Flow steps (AMST-38): search, results, room details, details and payment, confirmation -->
	<?php 
require __DIR__ . '/booking/icons.php';
?>
	<div class="amst-sr-only" role="status" aria-live="polite" data-wp-text="state.announcement" data-wp-watch="callbacks.expireAnnouncement"></div>
	<?php 
if ('single' === ($ameliastay_view['form']['mode'] ?? 'flow')) {
    ?>
		<?php 
    require __DIR__ . '/booking/room-page.php';
    ?>
	<?php 
} else {
    ?>
		<?php 
    require __DIR__ . '/booking/search.php';
    ?>
		<?php 
    require __DIR__ . '/booking/results.php';
    ?>
	<?php 
}
?>
	<?php 
require __DIR__ . '/booking/details.php';
?>
	<?php 
require __DIR__ . '/booking/confirmation.php';
?>
	<?php 
if ('single' !== ($ameliastay_view['form']['mode'] ?? 'flow')) {
    ?>
		<?php 
    require __DIR__ . '/booking/room-dialog.php';
    ?>
	<?php 
}
?>
	<?php 
require __DIR__ . '/booking/summary-sheet.php';
?>
</div>
</div>
<?php 
