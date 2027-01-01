<?php

/**
 * Shared pricing editor validation.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\RatePlan\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\PricingException;
use AmeliaStay\Domain\RatePlan\Entity\RatePlan;
use AmeliaStay\Domain\Shared\ValueObject\DateRange;
/**
 * Validates exact scope and property-local edit dates before planning any writes.
 */
final class PricingEditValidation
{
    /**
     * Validate scope against current property-owned resources.
     *
     * @param array<string, mixed> $snapshot Source data.
     * @param array<string, mixed> $command Normalized editor command.
     * @param string               $today Property-local today.
     * @return RatePlan
     * @throws PricingException On an invalid scope or past date.
     */
    public static function scope(array $snapshot, array $command, string $today): RatePlan
    {
        if ($command['start_date'] < $today) {
            self::fail('past_date');
        }
        $plans = array_column($snapshot['plans'], null, 'id');
        $types = array_column($snapshot['types'], null, 'id');
        $plan = self::resource($plans, $command['rate_plan_id']);
        foreach ($command['accommodation_type_ids'] as $type_id) {
            self::resource($types, $type_id);
        }
        return RatePlan::reconstitute($plan);
    }
    /**
     * A resource must exist and remain live in the property snapshot.
     *
     * @param array<int, array<string, mixed>> $map Scoped rows.
     * @param int                              $identifier Identifier.
     * @return array<string, mixed>
     * @throws PricingException On invalid resource.
     */
    public static function resource(array $map, int $identifier): array
    {
        $row = $map[$identifier] ?? null;
        if (null === $row || 'deleted' === $row['status'] || !empty($row['deleted_at'])) {
            self::fail('invalid_scope');
        }
        return $row;
    }
    /**
     * Parse an inclusive range and reject invalid date syntax.
     *
     * @param mixed $from Start date.
     * @param mixed $to End date.
     * @return DateRange
     * @throws PricingException On malformed input.
     */
    public static function range($from, $to): DateRange
    {
        if (!is_string($from) || !is_string($to)) {
            self::fail('invalid_date_range');
        }
        return DateRange::from_strings($from, $to, 365);
    }
    /**
     * Parse an actual JSON integer, never silently truncate fractions or strings.
     *
     * @param mixed $value Input.
     * @param int   $minimum Minimum accepted value.
     * @return int
     * @throws PricingException On invalid input.
     */
    public static function integer($value, int $minimum = 1): int
    {
        if (!is_int($value) || $value < $minimum) {
            self::fail('invalid_integer');
        }
        return $value;
    }
    /**
     * Consistent domain validation failure.
     *
     * @param string               $reason Machine-readable reason.
     * @param int                  $status HTTP outcome.
     * @param array<string, mixed> $context Error details.
     * @throws PricingException Always.
     * @return never
     */
    public static function fail(string $reason, int $status = 422, array $context = array())
    {
        $invalid = new PricingException('Pricing operation is invalid.', 'ameliastay_pricing_' . $reason, $status, array_merge($context, array('reason' => $reason)));
        throw $invalid;
    }
}
