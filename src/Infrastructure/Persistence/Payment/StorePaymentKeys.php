<?php

/**
 * Names Amelia Stay uses on WooCommerce orders.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Persistence\Payment;

defined( 'ABSPATH' ) || exit;

/** Persisted identifiers used by orders, historical rows and uninstall. */
final class StorePaymentKeys
{
    public const REMOVED_REFUND_PREFIX = 'ameliastay_wc_removed_refund_';
    public const REFUND_LOCK_PREFIX = 'ameliastay_wc_refund_lock_';
    public const RESERVATION_PRODUCT = 'ameliastay_woocommerce_product_id';
    public const CREATED_VIA = 'ameliastay';
    public const GATEWAY = 'woocommerce';
    public const TRANSACTION_PREFIX = 'wc_order_';
    public const LOG_CHANNEL = 'woocommerce';
    public const META_BOOKING_ID = '_amst_booking_id';
    public const META_PROPERTY_ID = '_amst_property_id';
    public const META_BOOKING_NUMBER = '_amst_booking_number';
    public const META_RETURN_URL = '_amst_return_url';
    public const META_SESSION_TOKEN = '_amst_session_token';
    public const META_RETURNED_AT = '_amst_returned_at';
    public const META_PAY_POSTED_AT = '_amst_pay_posted_at';
    public const PRODUCT_MARKER = '_amst_reservation_product';
    public const LINE_MARKER = '_amst_reservation_line';
    public const SESSION_AWAITING_ORDER = 'amst_order_awaiting_payment';
    public const SESSION_PAY_POSTED_AT = 'amst_order_pay_posted_at';
    public const REFUND_PREFIX = 'wc_refund_';
    public const META_REMOVED_REFUNDS = '_amst_removed_refunds';
    public const META_REFUND_KEY = '_amst_refund_key';
}
