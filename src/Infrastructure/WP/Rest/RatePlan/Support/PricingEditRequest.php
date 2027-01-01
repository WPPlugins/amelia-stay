<?php

/**
 * Strict editor request normalization.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest\RatePlan\Support;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\RatePlan\Service\PricingEditValidation;
use AmeliaStay\Domain\RatePlan\Service\PricingRestrictionPatch;
use AmeliaStay\Domain\RatePlan\Service\RatePlanCoverage;
/**
 * New editor APIs use integer minor units and explicit operation intent. A price and rule edit covers
 * the dates and accommodation types the request names; an override is the price of one night by nature.
 */
final class PricingEditRequest
{
    /** Most accommodation types in one edit, as in the rate plan editor. */
    private const MAX_TYPES = RatePlanCoverage::MAX_PRICES;
    /** Fields of both edits; a commit adds the reviewed revision and the retry identity. */
    private const COMMON_FIELDS = array('date', 'accommodation_type_id', 'rate_plan_id', 'revision', 'operation_id');
    /**
     * Normalize a single-date override/restore command.
     *
     * @param array<string, mixed> $body JSON input.
     * @return array<string, mixed>
     */
    public function override(array $body): array
    {
        $action = $body['action'] ?? null;
        if (!in_array($action, array('set_override', 'restore'), \true)) {
            PricingEditValidation::fail('invalid_action');
        }
        self::refuse_unknown($body, 'restore' === $action ? array('action') : array('action', 'amount_cents'));
        $range = PricingEditValidation::range($body['date'] ?? null, $body['date'] ?? null);
        $amount = 'set_override' === $action ? PricingEditValidation::integer($body['amount_cents'] ?? null, 0) : null;
        return array('action' => $action, 'start_date' => $range->start()->format('Y-m-d'), 'end_date' => $range->end()->format('Y-m-d'), 'rate_plan_id' => PricingEditValidation::integer($body['rate_plan_id'] ?? null), 'accommodation_type_ids' => array(PricingEditValidation::integer($body['accommodation_type_id'] ?? null)), 'amount_cents' => $amount);
    }
    /**
     * Normalize a price and availability rule edit: `date`, or `date` through `end_date`, of one
     * `accommodation_type_id` or several `accommodation_type_ids`.
     *
     * @param array<string, mixed> $body JSON input.
     * @return array<string, mixed>
     */
    public function date(array $body): array
    {
        self::refuse_unknown($body, array('end_date', 'accommodation_type_ids', 'amount_cents', 'restriction_scope', 'restrictions'));
        $range = PricingEditValidation::range($body['date'] ?? null, $body['end_date'] ?? $body['date'] ?? null);
        $scope = $body['restriction_scope'] ?? 'plan';
        if (!in_array($scope, array('plan', 'type'), \true)) {
            PricingEditValidation::fail('invalid_scope');
        }
        return array('action' => 'date', 'start_date' => $range->start()->format('Y-m-d'), 'end_date' => $range->end()->format('Y-m-d'), 'rate_plan_id' => PricingEditValidation::integer($body['rate_plan_id'] ?? null), 'accommodation_type_ids' => self::type_ids($body), 'amount_cents' => isset($body['amount_cents']) ? PricingEditValidation::integer($body['amount_cents'], 0) : null, 'restriction_scope' => $scope, 'restrictions' => PricingRestrictionPatch::normalize($body['restrictions'] ?? array()));
    }
    /**
     * The accommodation types of an edit, named as one identifier or as a list.
     *
     * @param array<string, mixed> $body JSON input.
     * @return int[]
     */
    private static function type_ids(array $body): array
    {
        $ids = $body['accommodation_type_ids'] ?? null;
        if (null === $ids) {
            return array(PricingEditValidation::integer($body['accommodation_type_id'] ?? null));
        }
        if (isset($body['accommodation_type_id']) || !is_array($ids) || array() === $ids || count($ids) > self::MAX_TYPES) {
            PricingEditValidation::fail('invalid_scope');
        }
        $ids = array_values(array_unique(array_map(static fn($id): int => PricingEditValidation::integer($id), $ids)));
        sort($ids);
        return $ids;
    }
    /**
     * Refuse a field the edit does not use, rather than save less than the request asked for.
     *
     * @param array<string, mixed> $body JSON input.
     * @param string[]             $fields Fields of this edit besides the common ones.
     */
    private static function refuse_unknown(array $body, array $fields): void
    {
        $unknown = array_diff(array_map('strval', array_keys($body)), self::COMMON_FIELDS, $fields);
        if (array() !== $unknown) {
            PricingEditValidation::fail('unsupported_field', 400, array('field' => reset($unknown)));
        }
    }
}
