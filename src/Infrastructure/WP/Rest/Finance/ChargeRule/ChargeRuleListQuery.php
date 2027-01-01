<?php

/**
 * List filtering and sorting for admin tax rules.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest\Finance\ChargeRule;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Finance\Entity\ChargeRule;
use WP_REST_Request;
/**
 * Applies REST list query params to tax rules.
 */
final class ChargeRuleListQuery
{
    /**
     * Utility class.
     */
    private function __construct()
    {
    }
    /**
     * Apply filters and sorting.
     *
     * @param array           $rules   Tax rules.
     * @param WP_REST_Request $request Request.
     *
     * @return list<ChargeRule>
     */
    public static function apply(array $rules, WP_REST_Request $request): array
    {
        return self::sort(self::filter($rules, $request), $request);
    }
    /**
     * Filter rules from list endpoint query params.
     *
     * @param array           $rules   Tax rules.
     * @param WP_REST_Request $request Request.
     *
     * @return list<ChargeRule>
     */
    private static function filter(array $rules, WP_REST_Request $request): array
    {
        $filters = array('search' => \trim((string) $request->get_param('search')), 'status' => (string) $request->get_param('status'), 'kind' => (string) $request->get_param('kind'), 'charge_type' => (string) $request->get_param('charge_type'), 'behavior' => (string) $request->get_param('behavior'));
        return \array_values(\array_filter($rules, static fn(ChargeRule $rule): bool => self::matches_filters($rule->to_api_array(), $filters)));
    }
    /**
     * Whether a row matches all filters.
     *
     * @param array<string, mixed>  $data    Tax API row.
     * @param array<string, string> $filters Filters.
     */
    private static function matches_filters(array $data, array $filters): bool
    {
        return self::matches_search_filter($data, $filters['search']) && self::matches_status($data, $filters['status']) && self::matches_string_filter((string) $data['kind'], $filters['kind']) && self::matches_string_filter((string) $data['charge_type'], $filters['charge_type']) && self::matches_behavior($data, $filters['behavior']);
    }
    /**
     * Whether optional search filter matches.
     *
     * @param array<string, mixed> $data   Tax API row.
     * @param string               $search Search text.
     */
    private static function matches_search_filter(array $data, string $search): bool
    {
        return '' === $search || self::matches_search($data, $search);
    }
    /**
     * Whether optional string filter matches.
     *
     * @param string $value  Row value.
     * @param string $filter Filter value.
     */
    private static function matches_string_filter(string $value, string $filter): bool
    {
        return '' === $filter || $filter === $value;
    }
    /**
     * Whether active status filter matches.
     *
     * @param array<string, mixed> $data   Tax API row.
     * @param string               $status Status filter.
     */
    private static function matches_status(array $data, string $status): bool
    {
        switch ($status) {
            case 'active':
                return (bool) $data['is_active'];
            case 'inactive':
                return !(bool) $data['is_active'];
            default:
                return \true;
        }
    }
    /**
     * Whether a tax row matches search text.
     *
     * @param array<string, mixed> $data   Tax API row.
     * @param string               $search Search text.
     */
    private static function matches_search(array $data, string $search): bool
    {
        $needle = \strtolower($search);
        foreach (array('internal_name', 'public_title', 'code', 'kind', 'charge_type') as $field) {
            if (\false !== \strpos(\strtolower((string) $data[$field]), $needle)) {
                return \true;
            }
        }
        return \false;
    }
    /**
     * Whether a tax row matches the requested behavior filter.
     *
     * @param array<string, mixed> $data     Tax API row.
     * @param string               $behavior Behavior filter.
     */
    private static function matches_behavior(array $data, string $behavior): bool
    {
        if ('' === $behavior) {
            return \true;
        }
        switch ($behavior) {
            case 'inclusive':
                return (bool) $data['is_inclusive'];
            case 'exclusive':
                return !(bool) $data['is_inclusive'] && !(bool) $data['is_compound'];
            case 'compound':
                return (bool) $data['is_compound'];
            default:
                return \true;
        }
    }
    /**
     * Sort rules from list endpoint query params.
     *
     * @param array           $rules   Tax rules.
     * @param WP_REST_Request $request Request.
     *
     * @return list<ChargeRule>
     */
    private static function sort(array $rules, WP_REST_Request $request): array
    {
        $order_by = (string) $request->get_param('order_by');
        $order = 'desc' === (string) $request->get_param('order') ? 'desc' : 'asc';
        if (!\in_array($order_by, array('sort_order', 'name', 'public_title', 'internal_name', 'kind', 'charge_type', 'amount', 'status', 'starts_at'), \true)) {
            return $rules;
        }
        \usort($rules, static function (ChargeRule $first, ChargeRule $second) use ($order_by, $order): int {
            $comparison = self::compare($first, $second, $order_by);
            return 'desc' === $order ? -$comparison : $comparison;
        });
        return $rules;
    }
    /**
     * Compare two tax rules by a supported sort field.
     *
     * @param ChargeRule $first    First rule.
     * @param ChargeRule $second   Second rule.
     * @param string     $order_by Sort field.
     */
    private static function compare(ChargeRule $first, ChargeRule $second, string $order_by): int
    {
        $first_data = $first->to_api_array();
        $second_data = $second->to_api_array();
        switch ($order_by) {
            case 'name':
                $comparison = \strcasecmp((string) $first_data['name'], (string) $second_data['name']);
                break;
            case 'public_title':
                $comparison = \strcasecmp((string) $first_data['public_title'], (string) $second_data['public_title']);
                break;
            case 'internal_name':
                $comparison = \strcasecmp((string) $first_data['internal_name'], (string) $second_data['internal_name']);
                break;
            case 'kind':
                $comparison = \strcasecmp((string) $first_data['kind'], (string) $second_data['kind']);
                break;
            case 'charge_type':
                $comparison = \strcasecmp((string) $first_data['charge_type'], (string) $second_data['charge_type']);
                break;
            case 'amount':
                $comparison = self::amount_for_sort($first_data) <=> self::amount_for_sort($second_data);
                break;
            case 'status':
                $comparison = (int) $first_data['is_active'] <=> (int) $second_data['is_active'];
                break;
            case 'starts_at':
                $comparison = \strcmp((string) ($first_data['starts_at'] ?? ''), (string) ($second_data['starts_at'] ?? ''));
                break;
            default:
                $comparison = (int) $first_data['sort_order'] <=> (int) $second_data['sort_order'];
                break;
        }
        if (0 !== $comparison) {
            return $comparison;
        }
        return (int) $first_data['id'] <=> (int) $second_data['id'];
    }
    /**
     * Numeric amount for table sorting.
     *
     * @param array<string, mixed> $data Tax API row.
     */
    private static function amount_for_sort(array $data): float
    {
        if ('percentage_of_accommodation' === $data['charge_type']) {
            return (float) $data['rate_percent'];
        }
        if (\in_array($data['charge_type'], array('flat_per_person', 'flat_per_person_per_night'), \true)) {
            $adult = (bool) ($data['applies_to_adults'] ?? \false) ? (int) ($data['adult_amount_cents'] ?? 0) : 0;
            $child = (bool) ($data['applies_to_children'] ?? \false) ? (int) ($data['child_amount_cents'] ?? 0) : 0;
            return (float) ($adult + $child);
        }
        return (float) $data['amount_cents'];
    }
}
