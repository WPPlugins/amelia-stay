<?php

/**
 * Build validated nightly rate grid parameters from REST requests.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Rest\RatePlan\Support;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\PricingException;
use AmeliaStay\Domain\Shared\ValueObject\DateRange;
/**
 * Maps request query parameters to nightly rate grid parameters.
 */
final class NightlyRatePayloadBuilder
{
    /**
     * Maximum date range in days for rate grid queries.
     *
     * @var int
     */
    private const MAX_GRID_DAYS = 90;
    /**
     * Build rate grid query params.
     *
     * @param array<string, mixed> $params Query parameters.
     *
     * @return array{start_date: string, end_date: string, accommodation_type_ids: int[]|null, rate_plan_ids: int[]|null}
     *
     * @throws PricingException When validation fails.
     */
    public function build_grid_params(array $params): array
    {
        $start_date = (string) ($params['start_date'] ?? '');
        $end_date = (string) ($params['end_date'] ?? '');
        $range = DateRange::from_strings($start_date, $end_date, self::MAX_GRID_DAYS);
        $accommodation_type_ids = $this->parse_comma_separated_ids($params['accommodation_type_ids'] ?? null, 'accommodation_type_ids');
        $rate_plan_ids = $this->parse_comma_separated_ids($params['rate_plan_ids'] ?? null, 'rate_plan_ids');
        return array('start_date' => $range->start()->format('Y-m-d'), 'end_date' => $range->end()->format('Y-m-d'), 'accommodation_type_ids' => $accommodation_type_ids, 'rate_plan_ids' => $rate_plan_ids);
    }
    /**
     * Parse comma-separated id string to int array or null.
     *
     * @param mixed  $value      Raw query param.
     * @param string $field_name REST field name for error context (e.g. accommodation_type_ids).
     *
     * @return int[]|null
     *
     * @throws PricingException When a token is not a positive integer.
     */
    private function parse_comma_separated_ids($value, string $field_name): ?array
    {
        if (null === $value || '' === $value) {
            return null;
        }
        $parts = \explode(',', (string) $value);
        $ids = array();
        foreach ($parts as $part) {
            $part = \trim($part);
            if ('' === $part) {
                continue;
            }
            $validated = \filter_var($part, \FILTER_VALIDATE_INT);
            if (\false === $validated || $validated < 1) {
                throw new PricingException(\esc_html__('Invalid id list format.', 'amelia-stay'), 'ameliastay_rate_plan_invalid_field', 422, array('field' => \sanitize_key($field_name)));
            }
            $ids[] = $validated;
        }
        return array() === $ids ? null : $ids;
    }
}
