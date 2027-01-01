<?php

/**
 * Property-scoped batch reads for cancellation policy rules.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Finance;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Finance\ValueObject\CancellationRule;
use AmeliaStay\Domain\Finance\ValueObject\PenaltyType;
/** Reads policy rules in one prepared query and groups the hydrated values. */
final class CancellationPolicyRulesQuery
{
    /**
     * @var object
     */
    private object $wpdb;
    /**
     * Constructor.
     *
     * @param object $wpdb WordPress database access.
     */
    public function __construct(object $wpdb)
    {
        $this->wpdb = $wpdb;
    }
    /**
     * Property-scoped rules grouped by policy, sorted DESC by days_before_checkin.
     *
     * @param int      $property_id Property scope.
     * @param int|null $policy_id   Optional policy id for an individual lookup.
     * @param bool     $for_update Use a current locking read for one policy.
     *
     * @return array<int, array<int, CancellationRule>>
     */
    public function read(int $property_id, ?int $policy_id = null, bool $for_update = \false): array
    {
        $wpdb = $this->wpdb;
        $rt = $wpdb->prefix . 'amst_cancellation_rules';
        if (null === $policy_id) {
            $rows = $wpdb->get_results($wpdb->prepare('SELECT * FROM %i WHERE property_id = %d ORDER BY policy_id ASC, days_before_checkin DESC', $rt, $property_id), \ARRAY_A);
        } elseif ($for_update) {
            $rows = $wpdb->get_results($wpdb->prepare('SELECT * FROM %i WHERE property_id = %d AND policy_id = %d ORDER BY days_before_checkin DESC FOR UPDATE', $rt, $property_id, $policy_id), \ARRAY_A);
        } else {
            $rows = $wpdb->get_results($wpdb->prepare('SELECT * FROM %i WHERE property_id = %d AND policy_id = %d ORDER BY days_before_checkin DESC', $rt, $property_id, $policy_id), \ARRAY_A);
        }
        if (!\is_array($rows)) {
            return array();
        }
        $rules = array();
        foreach ($rows as $row) {
            if (!\is_array($row)) {
                continue;
            }
            $rules[(int) $row['policy_id']][] = new CancellationRule((int) ($row['days_before_checkin'] ?? 0), PenaltyType::from_string((string) ($row['penalty_type'] ?? 'none')), (string) ($row['penalty_value'] ?? '0'));
        }
        return $rules;
    }
}
