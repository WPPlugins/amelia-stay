<?php

/**
 * Parses settlement preview and cancel / no-show commit inputs.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest\Booking;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\DTO\SettlementAction;
use AmeliaStay\Application\Booking\DTO\SettlementExpectation;
use AmeliaStay\Domain\Exception\BookingException;
/**
 * Strict JSON types: no casting of strings to booleans or integers.
 */
final class BookingSettlementRequestParser
{
    /**
     * Amount fields of `expected_settlement`.
     */
    private const EXPECTED_FIELDS = array('penalty_cents', 'refund_cents', 'amount_due_cents');
    /**
     * Required `action`: "cancel" or "no_show".
     *
     * @param mixed $params Decoded JSON body.
     *
     * @throws BookingException 422 when missing or unknown.
     */
    public static function action($params): SettlementAction
    {
        $value = \is_array($params) ? $params['action'] ?? null : null;
        $action = \is_string($value) ? SettlementAction::tryFrom($value) : null;
        if (null === $action) {
            throw self::invalid('action', \esc_html__('action must be "cancel" or "no_show".', 'amelia-stay'));
        }
        return $action;
    }
    /**
     * Optional `waive_fee` JSON boolean (false when absent).
     *
     * @param mixed $params Decoded JSON body.
     *
     * @throws BookingException 422 when present but not a JSON boolean.
     */
    public static function strict_waive_fee($params): bool
    {
        if (!\is_array($params) || !\array_key_exists('waive_fee', $params)) {
            return \false;
        }
        if (!\is_bool($params['waive_fee'])) {
            throw self::invalid('waive_fee', \esc_html__('waive_fee must be a JSON boolean.', 'amelia-stay'));
        }
        return $params['waive_fee'];
    }
    /**
     * Required `expected_settlement` with the amounts the admin last previewed.
     *
     * @param mixed $params Decoded JSON body.
     *
     * @throws BookingException 422 when missing or not three non-negative JSON integers.
     */
    public static function expectation($params): SettlementExpectation
    {
        $expected = \is_array($params) ? $params['expected_settlement'] ?? null : null;
        if (!\is_array($expected)) {
            throw self::invalid('expected_settlement', \esc_html__('expected_settlement is required. Preview the settlement and send the previewed amounts.', 'amelia-stay'));
        }
        $values = array();
        foreach (self::EXPECTED_FIELDS as $field) {
            $value = $expected[$field] ?? null;
            if (!\is_int($value) || $value < 0) {
                throw self::invalid(\esc_html('expected_settlement.' . $field), \esc_html__('Must be a non-negative integer.', 'amelia-stay'));
            }
            $values[] = $value;
        }
        return new SettlementExpectation($values[0], $values[1], $values[2]);
    }
    /**
     * Validation error for one field.
     *
     * @param string $field   Field name.
     * @param string $message Escaped message.
     */
    private static function invalid(string $field, string $message): BookingException
    {
        return new BookingException($message, 'ameliastay_booking_invalid_field', 422, array('field' => $field));
    }
}
