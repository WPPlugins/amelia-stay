<?php

/**
 * Merge omitted fields for existing restriction PUT callers.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Restriction\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Restriction\Entity\Restriction;
use AmeliaStay\Domain\RatePlan\Service\PricingRestrictionPatch;
/**
 * Applies the same keep/set/clear merge to legacy normalized rule entities.
 */
final class RestrictionFieldMerge
{
    /**
     * Merge against the matching direct row, never effective inherited values.
     *
     * @param Restriction[] $batch Incoming normalized rows.
     * @param Restriction[] $stored Persisted direct rows.
     * @param string[]      $fields Explicitly supplied field names.
     * @return Restriction[]
     */
    public static function apply(array $batch, array $stored, array $fields): array
    {
        $index = array();
        foreach ($stored as $row) {
            $index[self::key($row)] = $row;
        }
        return array_map(static function (Restriction $row) use ($index, $fields): Restriction {
            $old = $index[self::key($row)] ?? $row;
            $values = self::values($row);
            $patch = array();
            foreach (array_keys(PricingRestrictionPatch::DEFAULTS) as $field) {
                $patch[$field] = array('action' => 'keep');
                if (in_array($field, $fields, \true)) {
                    $patch[$field] = null === $values[$field] ? array('action' => 'clear') : array('action' => 'set', 'value' => $values[$field]);
                }
            }
            $next = PricingRestrictionPatch::apply(self::values($old), $patch);
            return Restriction::create($row->get_property_id(), $row->get_accommodation_type_id(), $row->get_rate_plan_id(), $row->get_stay_date(), $next['min_los'], $next['max_los'], $next['cta'], $next['ctd'], $next['stop_sell']);
        }, $batch);
    }
    /**
     * Extract direct field values.
     *
     * @param Restriction $row Rule.
     * @return array<string, mixed>
     */
    private static function values(Restriction $row): array
    {
        return array('min_los' => $row->get_min_los(), 'max_los' => $row->get_max_los(), 'cta' => $row->is_cta(), 'ctd' => $row->is_ctd(), 'stop_sell' => $row->is_stop_sell());
    }
    /**
     * Exact rule scope.
     *
     * @param Restriction $row Rule.
     * @return string
     */
    private static function key(Restriction $row): string
    {
        return ($row->get_rate_plan_id() ?? 'all') . ':' . $row->get_accommodation_type_id() . ':' . $row->get_stay_date()->format('Y-m-d');
    }
}
