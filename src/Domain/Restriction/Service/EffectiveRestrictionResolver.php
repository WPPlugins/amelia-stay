<?php

/**
 * Shared restriction scope and stop-sell inheritance resolution.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Restriction\Service;

defined( 'ABSPATH' ) || exit;

/**
 * Resolves existing restriction rules without manufacturing inherited writes.
 */
final class EffectiveRestrictionResolver
{
    /**
     * Resolve rows for one accommodation type and selected plan, grouped by date.
     *
     * @param array<int, array<string, mixed>> $rows Stored restriction rows.
     * @param array<int, array<string, mixed>> $plans Stored plan rows.
     * @param int                              $type_id Accommodation type.
     * @param int                              $plan_id Selected plan.
     * @return array<string, array<string, mixed>>
     */
    public function resolve(array $rows, array $plans, int $type_id, int $plan_id): array
    {
        $chain = new \AmeliaStay\Domain\Restriction\Service\RestrictionChain(array_column($plans, null, 'id'), $plan_id);
        $dates = array();
        foreach ($rows as $row) {
            $scope = (int) $row['rate_plan_id'];
            if ((int) $row['accommodation_type_id'] === $type_id && $chain->includes($scope)) {
                $dates[$row['stay_date']][$scope] = $row;
            }
        }
        return array_map(fn(array $day): array => $this->resolve_day($day, $chain), $dates);
    }
    /**
     * Default unrestricted fields.
     *
     * @return array<string, mixed>
     */
    public static function empty_rules(): array
    {
        return array('min_los' => null, 'max_los' => null, 'cta' => \false, 'ctd' => \false, 'stop_sell' => \false, 'sources' => array(), 'direct_rules' => array());
    }
    /**
     * Resolve one type/date. Scope zero represents the shared rule.
     *
     * @param array<int, array<string, mixed>> $rows Rows keyed by scope.
     * @param RestrictionChain                 $chain Selected plan and ancestors.
     * @return array<string, mixed>
     */
    public function resolve_day(array $rows, \AmeliaStay\Domain\Restriction\Service\RestrictionChain $chain): array
    {
        $rules = self::empty_rules();
        $los = array('min_los', 'max_los');
        foreach ($chain->plan_ids() as $depth => $scope) {
            if (!isset($rows[$scope])) {
                continue;
            }
            $row = $rows[$scope];
            $fields = array_merge($los, array('cta', 'ctd'));
            if ($chain->applies_stop_sell($scope)) {
                $fields[] = 'stop_sell';
            }
            $rules = $this->merge($rules, $row, 0 === $depth, $fields);
            $los = array_filter($los, static fn(string $field): bool => empty($row[$field]));
        }
        if (isset($rows[0])) {
            $rules = $this->merge($rules, $rows[0], \true, array('min_los', 'max_los', 'cta', 'ctd', 'stop_sell'));
        }
        return $rules;
    }
    /**
     * Combine applicable values, retaining explicit origins for each field.
     *
     * @param array<string, mixed> $rules Accumulated fields.
     * @param array<string, mixed> $row Source row.
     * @param bool                 $direct Whether the row is stored locally or shared.
     * @param string[]             $fields Applicable fields.
     * @return array<string, mixed>
     */
    private function merge(array $rules, array $row, bool $direct, array $fields): array
    {
        if ($direct) {
            $rules['direct_rules'][] = $this->direct_rule($row);
        }
        foreach ($fields as $field) {
            $value = $row[$field] ?? null;
            if (empty($value)) {
                continue;
            }
            $rules[$field] = $this->combine($field, $rules[$field], $value);
            $rules['sources'][$field][] = array('rate_plan_id' => null === $row['rate_plan_id'] ? null : (int) $row['rate_plan_id'], 'scope' => $direct ? null === $row['rate_plan_id'] ? 'type' : 'plan' : 'ancestor', 'value' => $this->combine($field, null, $value));
        }
        return $rules;
    }
    /**
     * Stored direct values remain available even when every rule is clear.
     *
     * @param array<string, mixed> $row Persisted row.
     * @return array<string, mixed>
     */
    private function direct_rule(array $row): array
    {
        $values = array_intersect_key($row, array_flip(array('min_los', 'max_los', 'cta', 'ctd', 'stop_sell')));
        foreach ($values as $field => $value) {
            $values[$field] = null === $value ? null : $this->combine($field, null, $value);
        }
        return array_merge($values, array('rate_plan_id' => null === $row['rate_plan_id'] ? null : (int) $row['rate_plan_id'], 'scope' => null === $row['rate_plan_id'] ? 'type' : 'plan'));
    }
    /**
     * Restrictive combination also handles historical conflicting rows safely.
     *
     * @param string $field Rule name.
     * @param mixed  $current Current value.
     * @param mixed  $value Source value.
     * @return int|bool
     */
    private function combine(string $field, $current, $value)
    {
        if ('min_los' === $field) {
            return max((int) $current, (int) $value);
        }
        if ('max_los' === $field) {
            return null === $current ? (int) $value : min((int) $current, (int) $value);
        }
        return (bool) $value;
    }
}
