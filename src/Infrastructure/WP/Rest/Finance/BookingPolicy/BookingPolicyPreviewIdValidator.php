<?php

/**
 * Validates persisted policy id for booking policy preview (mode id).
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Rest\Finance\BookingPolicy;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\FinanceException;
/**
 * Keeps {@see BookingPolicyController} complexity under PHPMD thresholds.
 */
final class BookingPolicyPreviewIdValidator
{
    /**
     * Require a positive integer policy id from JSON.
     *
     * @param mixed $raw Raw policy_id from request body.
     *
     * @throws FinanceException When not a positive integer scalar.
     */
    public static function assert_positive_policy_id($raw): int
    {
        if (\is_bool($raw) || !\is_scalar($raw)) {
            throw self::invalid_policy_id_exception();
        }
        if (\is_int($raw)) {
            if ($raw < 1) {
                throw self::invalid_policy_id_exception();
            }
            return $raw;
        }
        $trim = \trim((string) $raw);
        if ('' === $trim || !\ctype_digit($trim)) {
            throw self::invalid_policy_id_exception();
        }
        $id = (int) $trim;
        if ($id < 1) {
            throw self::invalid_policy_id_exception();
        }
        return $id;
    }
    /**
     * Invalid preview policy_id payload.
     */
    private static function invalid_policy_id_exception(): FinanceException
    {
        return new FinanceException(\esc_html__('policy_id must be a positive integer.', 'amelia-stay'), 'ameliastay_finance_invalid_field', 422, array('field' => 'policy_id'));
    }
}
