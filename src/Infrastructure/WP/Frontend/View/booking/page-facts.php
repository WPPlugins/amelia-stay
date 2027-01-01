<?php

/**
 * Immutable catalog facts, present without JavaScript.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);

\defined('ABSPATH') || exit;
/**
 * Accommodation content.
 *
 * @var array<string, mixed> $ameliastay_accommodation_page
 */
?>
<div class="amst-room-dialog__facts">
	<?php 
foreach ($ameliastay_accommodation_page['facts'] as $ameliastay_fact_icon => $ameliastay_fact_label) {
    ?>
		<span class="amst-room-dialog__fact"><svg class="amst-icon amst-icon--16" aria-hidden="true"><use href="<?php 
    echo \esc_attr('#amst-i-' . $ameliastay_fact_icon);
    ?>"></use></svg><span><?php 
    echo \esc_html($ameliastay_fact_label);
    ?></span></span>
	<?php 
}
?>
</div>
<?php 
