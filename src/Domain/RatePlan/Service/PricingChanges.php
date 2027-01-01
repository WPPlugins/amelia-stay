<?php

/**
 * Actual persisted pricing differences.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\RatePlan\Service;

defined( 'ABSPATH' ) || exit;

/**
 * Ignores generated IDs/timestamps so unchanged upserts are not history events.
 */
final class PricingChanges
{
    /**
     * Compare complete before/after source snapshots.
     *
     * @param array<string, mixed> $before Original snapshot.
     * @param array<string, mixed> $after Persisted snapshot.
     * @return array<int, array<string, mixed>>
     */
    public static function between(array $before, array $after): array
    {
        $changes = array();
        foreach (array('plans', 'rates', 'restrictions') as $kind) {
            $old = self::index($before[$kind], $kind);
            $new = self::index($after[$kind], $kind);
            foreach (array_unique(array_merge(array_keys($old), array_keys($new))) as $key) {
                $first = $old[$key] ?? null;
                $last = $new[$key] ?? null;
                if ($first === $last) {
                    continue;
                }
                $row = $last ?? $first;
                $changes[] = array('kind' => $kind, 'rate_plan_id' => 'plans' === $kind ? (int) $row['id'] : $row['rate_plan_id'], 'accommodation_type_id' => $row['accommodation_type_id'] ?? null, 'stay_date' => $row['date'] ?? $row['stay_date'] ?? null, 'currency' => $row['currency'] ?? $after['property']['base_currency'], 'before' => $first, 'after' => $last);
            }
        }
        return $changes;
    }
    /**
     * Normalize driver scalar types and stable natural keys.
     *
     * @param array<int, array<string, mixed>> $rows Rows.
     * @param string                           $kind Table kind.
     * @return array<string, array<string, mixed>>
     */
    private static function index(array $rows, string $kind): array
    {
        $result = array();
        foreach ($rows as $row) {
            unset($row['created_at'], $row['updated_at'], $row['rate_plan_uid']);
            $key = (string) ($row['id'] ?? '');
            if ('plans' !== $kind) {
                $key = ($row['rate_plan_id'] ?? 'all') . ':' . $row['accommodation_type_id'] . ':' . ($row['date'] ?? $row['stay_date']);
                unset($row['id']);
            }
            foreach (array('property_id', 'id', 'rate_plan_id', 'accommodation_type_id', 'amount_cents', 'amount_adjusted_cents', 'min_los', 'max_los', 'is_override', 'cta', 'ctd', 'stop_sell') as $field) {
                if (isset($row[$field])) {
                    $row[$field] = (int) $row[$field];
                }
            }
            ksort($row);
            $result[$key] = $row;
        }
        ksort($result);
        return $result;
    }
}
