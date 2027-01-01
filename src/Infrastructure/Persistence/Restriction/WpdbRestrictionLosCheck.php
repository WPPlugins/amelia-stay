<?php

/**
 * Length-of-stay check of `amst_restrictions` across the rate plan hierarchy.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Persistence\Restriction;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\RestrictionException;
use AmeliaStay\Domain\RatePlan\Service\PricingEditValidation;
use AmeliaStay\Domain\Restriction\Service\RestrictionLosValidator;
/**
 * One check for every write path: saving and deleting a plan's rules must not leave
 * any plan with an effective minimum stay above its effective maximum stay.
 */
final class WpdbRestrictionLosCheck
{
    /**
     * @var object
     * @readonly
     */
    private object $wpdb;
    /**
     * @var string
     * @readonly
     */
    private string $table;
    /**
     * Constructor.
     *
     * @param object $wpdb  WordPress database or test double.
     * @param string $table Prefixed restrictions table.
     */
    public function __construct(object $wpdb, string $table)
    {
        $this->wpdb = $wpdb;
        $this->table = $table;
    }
    /**
     * Removing an intermediate override may expose a conflicting limit to a descendant.
     *
     * Reads the rows of the range `FOR UPDATE`, so call it inside the write's transaction.
     *
     * @param int    $property_id Property id.
     * @param int    $type_id     Accommodation type.
     * @param int    $plan_id     Removed scope.
     * @param string $from        First date.
     * @param string $to          Last date.
     */
    public function validate_removal(int $property_id, int $type_id, int $plan_id, string $from, string $to): void
    {
        $wpdb = $this->wpdb;
        $rows = $wpdb->get_results($wpdb->prepare('SELECT stay_date, rate_plan_id, min_los, max_los FROM %i WHERE property_id = %d AND accommodation_type_id = %d AND stay_date BETWEEN %s AND %s FOR UPDATE', $this->table, $property_id, $type_id, $from, $to), \ARRAY_A);
        $this->throw_if_query_failed();
        $days = array();
        foreach ($rows as $row) {
            $days[$row['stay_date']][(int) $row['rate_plan_id']] = $row;
        }
        $plans = $this->property_plans($property_id);
        foreach ($days as $scopes) {
            if (isset($scopes[$plan_id])) {
                // A limit without a value inherits, exactly as if the row were gone.
                $scopes[$plan_id] = array_merge($scopes[$plan_id], array_fill_keys(array('min_los', 'max_los'), null));
                $this->validate_scopes($scopes, $plans);
            }
        }
    }
    /**
     * Load the hierarchy once per property while the write holds its locks.
     *
     * @param int $property_id Property id.
     * @return array<int, array<string, mixed>>
     */
    public function property_plans(int $property_id): array
    {
        $wpdb = $this->wpdb;
        $plans = $wpdb->get_results($wpdb->prepare('SELECT id, parent_rate_plan_id, cascade_stop_sell, status FROM %i WHERE property_id = %d', $wpdb->prefix . 'amst_rate_plans', $property_id), \ARRAY_A);
        $this->throw_if_query_failed();
        return $plans ?? array();
    }
    /**
     * Reject conflicting effective limits for one type and date.
     *
     * @param array<int, array<string, mixed>> $rows Stored limits after the proposed edit.
     * @param array<int, array<string, mixed>> $plans Property plan hierarchy.
     */
    public function validate_scopes(array $rows, array $plans): void
    {
        if (!RestrictionLosValidator::valid($rows, $plans)) {
            PricingEditValidation::fail('effective_los_conflict');
        }
    }
    /**
     * Throw when the last read set last_error.
     *
     * @throws RestrictionException On database error.
     */
    private function throw_if_query_failed(): void
    {
        if ('' !== (string) $this->wpdb->last_error) {
            throw new RestrictionException('Restriction query failed.', 'ameliastay_restriction_validation_failed', 500);
        }
    }
}
