<?php

/**
 * Parses optional cancellation policy id values from API payloads.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\RatePlan\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Shared\ValueObject\EntityId;
/**
 * Normalizes nullable / invalid cancellation policy ids for rate plan patches.
 */
final class RatePlanCancellationPolicyIdParser
{
    /**
     * Parse optional positive id or null.
     *
     * @param mixed $raw Raw value from JSON or DB.
     */
    public static function parse_optional($raw): ?EntityId
    {
        if (null !== $raw && !\is_scalar($raw)) {
            return null;
        }
        if (null === $raw || '' === $raw) {
            return null;
        }
        $int = (int) $raw;
        if ($int < 1) {
            return null;
        }
        return new EntityId($int);
    }
}
