<?php

/**
 * Parses the money and timing inputs of the preview-refund endpoint.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Rest\Finance\BookingPolicy;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\FinanceException;
use AmeliaStay\Domain\Finance\ValueObject\CancellationBasis;
use AmeliaStay\Domain\Shared\ValueObject\CurrencyCode;
use AmeliaStay\Domain\Shared\ValueObject\Money;
/**
 * Integer cents only: strings, floats and negatives are rejected (no implicit casting).
 */
final class CancellationPreviewRequestParser
{
    /**
     * Required integer fields.
     */
    private const FIELDS = array('booking_total_cents', 'first_night_cents', 'paid_amount_cents', 'days_before_checkin');
    /**
     * Parse the request body.
     *
     * @param array<string, mixed> $params   JSON body.
     * @param CurrencyCode         $currency Property currency.
     *
     * @return array{basis: CancellationBasis, paid: Money, days: int}
     *
     * @throws FinanceException When a field is missing, not a JSON integer, or negative.
     */
    public static function parse(array $params, CurrencyCode $currency): array
    {
        $values = array();
        foreach (self::FIELDS as $field) {
            $values[$field] = self::non_negative_int($params, $field);
        }
        return array('basis' => CancellationBasis::from_cents($values['booking_total_cents'], $values['first_night_cents'], 0, $currency, $values['booking_total_cents']), 'paid' => Money::from_minor_units($values['paid_amount_cents'], $currency), 'days' => $values['days_before_checkin']);
    }
    /**
     * Required non-negative JSON integer.
     *
     * @param array<string, mixed> $params JSON body.
     * @param string               $field  Field name.
     *
     * @throws FinanceException When missing, not an integer, or negative.
     */
    private static function non_negative_int(array $params, string $field): int
    {
        $value = $params[$field] ?? null;
        if (!\is_int($value) || $value < 0) {
            throw new FinanceException(\esc_html__('Must be a non-negative integer.', 'amelia-stay'), 'ameliastay_finance_invalid_field', 422, array('field' => \esc_html($field)));
        }
        return $value;
    }
}
