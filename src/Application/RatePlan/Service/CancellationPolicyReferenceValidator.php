<?php

/**
 * Validates cancellation_policy_id on rate plan payloads.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\RatePlan\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\FinanceException;
use AmeliaStay\Domain\Finance\Repository\CancellationPolicyRepositoryInterface;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
/**
 * Pre-condition check: ensures a referenced cancellation policy exists for a property.
 */
final class CancellationPolicyReferenceValidator
{
    /**
     * Assert the referenced cancellation policy exists for the property when one is supplied.
     *
     * @param CancellationPolicyRepositoryInterface $policies    Policy repository.
     * @param int                                   $property_id Property id.
     * @param array<string, mixed>                  $payload     Payload that may include cancellation_policy_id.
     *
     * @throws FinanceException When policy id is invalid or not found.
     */
    public static function assert_exists_for_payload(CancellationPolicyRepositoryInterface $policies, int $property_id, array $payload): void
    {
        if (!\array_key_exists('cancellation_policy_id', $payload)) {
            return;
        }
        $id = self::normalized_positive_policy_id_or_null($payload['cancellation_policy_id']);
        if (null === $id) {
            return;
        }
        $found = $policies->find_by_id(new EntityId($property_id), new EntityId($id));
        if (null === $found) {
            throw new FinanceException(\esc_html__('Cancellation policy not found for this property.', 'amelia-stay'), 'ameliastay_finance_policy_not_found', 404, array('field' => 'cancellation_policy_id'));
        }
    }
    /**
     * Parse a positive integer policy id or null when the field clears the reference.
     *
     * @param mixed $raw Raw cancellation_policy_id.
     *
     * @return int|null Positive id, or null when no existence check is required.
     *
     * @throws FinanceException When the value is not a positive integer scalar.
     */
    private static function normalized_positive_policy_id_or_null($raw): ?int
    {
        if (null === $raw || '' === $raw) {
            return null;
        }
        if (\is_bool($raw) || !\is_scalar($raw)) {
            throw self::new_invalid_policy_id_exception();
        }
        if (\is_string($raw)) {
            return self::positive_int_from_digit_string_or_null(\trim($raw));
        }
        if (\is_int($raw)) {
            return $raw < 1 ? null : $raw;
        }
        throw self::new_invalid_policy_id_exception();
    }
    /**
     * Parse a non-empty digit-only string into a positive id, or null when it clears the FK.
     *
     * @param string $trim Trimmed numeric string.
     *
     * @return int|null Positive id, or null when treated as absent.
     *
     * @throws FinanceException When not digit-only.
     */
    private static function positive_int_from_digit_string_or_null(string $trim): ?int
    {
        if ('' === $trim || !\ctype_digit($trim)) {
            throw self::new_invalid_policy_id_exception();
        }
        $id = (int) $trim;
        return $id < 1 ? null : $id;
    }
    /**
     * Invalid cancellation_policy_id payload exception.
     */
    private static function new_invalid_policy_id_exception(): FinanceException
    {
        return new FinanceException(\esc_html__('cancellation_policy_id must be a positive integer.', 'amelia-stay'), 'ameliastay_finance_invalid_field', 422, array('field' => 'cancellation_policy_id'));
    }
}
