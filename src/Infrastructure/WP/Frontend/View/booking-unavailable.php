<?php

/**
 * Unavailable booking target: guest copy and optional editor guidance.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);

\defined('ABSPATH') || exit;
/**
 * Template data.
 *
 * @var array<string,mixed> $ameliastay_view
 */
if (empty($ameliastay_view['editor_notice']) && empty($ameliastay_view['guest_notice'])) {
    return;
}
?>
<div class="amst-booking amst-booking--unavailable" data-amst-booking>
	<?php 
if (!empty($ameliastay_view['editor_notice'])) {
    ?>
		<p class="amst-booking-notice"><?php 
    echo \esc_html($ameliastay_view['editor_notice']);
    ?></p>
	<?php 
}
?>
	<?php 
if (!empty($ameliastay_view['guest_notice'])) {
    ?>
	<p class="amst-booking-unavailable"><?php 
    echo \esc_html($ameliastay_view['guest_notice']);
    ?></p>
	<?php 
}
?>
</div>
<?php 
