<?php

/**
 * Finance page translation labels.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Translations\Pages\Finance;

defined( 'ABSPATH' ) || exit;

/**
 * Finance page translation labels.
 */
final class FinanceLabels
{
    /**
     * Get finance labels.
     *
     * @return array<string, mixed>
     */
    public static function all(): array
    {
        return array('title' => \__('Finance', 'amelia-stay'), 'tabs' => array('transactions' => \__('Transactions', 'amelia-stay')), 'transactions' => \AmeliaStay\Infrastructure\WP\Translations\Pages\Finance\FinanceTransactionLabels::all());
    }
}
