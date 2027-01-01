<?php

/**
 * Deposit and full-payment bank transfer descriptions.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);

\defined('ABSPATH') || exit;
/**
 * Payment methods passed to the parent payment section.
 *
 * @var array<string, mixed> $ameliastay_view
 */
$ameliastay_bank = array();
foreach ($ameliastay_view['methods'] ?? array() as $ameliastay_config) {
    if ('bank_transfer' === ($ameliastay_config['method'] ?? '')) {
        $ameliastay_bank = $ameliastay_config;
    }
}
$ameliastay_days = (int) ($ameliastay_bank['deadline_days'] ?? 0);
$ameliastay_before = 'before_arrival' === ($ameliastay_bank['deadline_basis'] ?? '');
if ($ameliastay_before) {
    /* translators: %d: days before arrival to pay the deposit. */
    $ameliastay_deposit = \sprintf(\_n('Pay the deposit by bank transfer at least %d day before arrival.', 'Pay the deposit by bank transfer at least %d days before arrival.', $ameliastay_days, 'amelia-stay'), $ameliastay_days);
    /* translators: %d: days before arrival to pay. */
    $ameliastay_full = \sprintf(\_n('Pay by bank transfer at least %d day before arrival.', 'Pay by bank transfer at least %d days before arrival.', $ameliastay_days, 'amelia-stay'), $ameliastay_days);
} else {
    /* translators: %d: days after booking to pay the deposit. */
    $ameliastay_deposit = \sprintf(\_n('Pay the deposit by bank transfer within %d day.', 'Pay the deposit by bank transfer within %d days.', $ameliastay_days, 'amelia-stay'), $ameliastay_days);
    /* translators: %d: days after booking to pay. */
    $ameliastay_full = \sprintf(\_n('Pay by bank transfer within %d day.', 'Pay by bank transfer within %d days.', $ameliastay_days, 'amelia-stay'), $ameliastay_days);
}
?>
<span data-wp-bind--hidden="state.isFullPayment"><?php 
echo \esc_html($ameliastay_deposit);
?></span>
<span hidden data-wp-bind--hidden="!state.isFullPayment"><?php 
echo \esc_html($ameliastay_full);
?></span>
<?php 
