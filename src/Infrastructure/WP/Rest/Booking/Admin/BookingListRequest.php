<?php

/**
 * Shared validation for the booking collection filters.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest\Booking\Admin;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Booking\ReadModel\BookingListCriteria;
use AmeliaStay\Infrastructure\WP\Rest\RequestValidation;
/** Defines the collection contract without registering a parallel list route. */
final class BookingListRequest
{
    /**
     * Collection filter arguments.
     *
     * @return array<string,mixed>
     */
    public static function args(): array
    {
        return array('view' => array('type' => 'string', 'enum' => BookingListCriteria::VIEWS), 'q' => array('type' => 'string', 'maxLength' => 200, 'sanitize_callback' => 'sanitize_text_field'), 'status' => array('oneOf' => array(array('type' => 'string', 'enum' => BookingListCriteria::STATUSES), self::choices(BookingListCriteria::STATUSES))), 'payment_state' => self::choices(array('unpaid', 'no_payment', 'payment_pending', 'deposit_due', 'deposit_held', 'partially_paid', 'paid_in_full', 'refund_due', 'refunded')), 'accommodation_type_id' => array('type' => 'array', 'maxItems' => 100, 'items' => array('type' => 'integer', 'minimum' => 1)), 'source' => self::choices(array('online', 'manual', 'phone', 'ical')), 'issue' => self::choices(array('unassigned', 'on_hold', 'calendar_conflict', 'transfer_overdue')), 'date_field' => array('type' => 'string', 'enum' => array('check_in', 'check_out', 'stay', 'created')), 'date_from' => self::date(), 'date_to' => self::date(), 'order_by' => array('type' => 'string', 'enum' => BookingListCriteria::SORTS), 'order_dir' => array('type' => 'string', 'enum' => array('asc', 'desc')));
    }
    /**
     * Bounded, validated multi-selection.
     *
     * @param string[] $values Allowed choices.
     * @return array<string,mixed>
     */
    private static function choices(array $values): array
    {
        return array('type' => 'array', 'maxItems' => count($values), 'uniqueItems' => \true, 'items' => array('type' => 'string', 'enum' => $values));
    }
    /**
     * Optional exact calendar date.
     *
     * @return array<string,mixed>
     */
    private static function date(): array
    {
        return array('type' => 'string', 'validate_callback' => static fn($value, $request, $param) => '' === $value ? \true : RequestValidation::date($value, $request, $param));
    }
}
