<?php

/**
 * Which ledger rows show their readable reference.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Payment\ReadModel;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Payment\ValueObject\PaymentMethod;
/**
 * Staff type the reference of a manual entry; a WooCommerce row carries "#<order number> · <method title>".
 * Stripe, PayPal and Square rows show their gateway reference instead.
 */
final class TransactionReference
{
    /**
     * Persisted reference vocabulary survives removal of the gateway implementation.
     *
     * @param string $gateway Stored gateway identity.
     */
    public static function uses_transaction_id(string $gateway): bool
    {
        return \in_array($gateway, array('stripe', 'woocommerce'), \true);
    }
    /**
     * The reference shown for a ledger row: kept for manual methods and for 'woocommerce', null for every other method.
     *
     * @param string      $method    Stored method (or gateway key) of the row.
     * @param string|null $reference Stored reference.
     */
    public static function visible(string $method, ?string $reference): ?string
    {
        $kind = PaymentMethod::from_gateway($method);
        return $kind->is_manual() || PaymentMethod::WooCommerce() === $kind ? $reference : null;
    }
}
