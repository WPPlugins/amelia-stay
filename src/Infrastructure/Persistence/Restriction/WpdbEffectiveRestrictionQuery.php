<?php

/**
 * Applicable restriction reads shared with booking evaluation.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Persistence\Restriction;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\RestrictionException;
use AmeliaStay\Domain\Restriction\Entity\Restriction;
use AmeliaStay\Domain\Restriction\Service\EffectiveRestrictionResolver;
use DateTimeImmutable;
use DateTimeZone;
/**
 * Resolves inherited stop-sell without copying over explicit child restrictions.
 */
final class WpdbEffectiveRestrictionQuery
{
    /**
     * @var object
     */
    private object $wpdb;
    /**
     * Constructor.
     *
     * @param object $wpdb Database connection.
     */
    public function __construct(object $wpdb)
    {
        $this->wpdb = $wpdb;
    }
    /**
     * Include departure day so the existing evaluator can enforce CTD.
     *
     * @param int               $property_id Property id.
     * @param int               $type_id Accommodation type.
     * @param int               $plan_id Selected plan.
     * @param DateTimeImmutable $from Arrival.
     * @param DateTimeImmutable $to Departure.
     * @return Restriction[]
     */
    public function read(int $property_id, int $type_id, int $plan_id, DateTimeImmutable $from, DateTimeImmutable $to): array
    {
        return $this->read_plans($property_id, $type_id, array($plan_id), $from, $to)[$plan_id];
    }
    /**
     * The same read for several plans of one accommodation type: the stored rows are loaded
     * once and resolved for each plan.
     *
     * @param int               $property_id Property id.
     * @param int               $type_id Accommodation type.
     * @param array<int, int>   $plan_ids Selected plans.
     * @param DateTimeImmutable $from Arrival.
     * @param DateTimeImmutable $to Departure.
     * @return array<int, Restriction[]> Rows keyed by plan id.
     */
    public function read_plans(int $property_id, int $type_id, array $plan_ids, DateTimeImmutable $from, DateTimeImmutable $to): array
    {
        if (array() === $plan_ids) {
            return array();
        }
        $wpdb = $this->wpdb;
        $plans = $wpdb->get_results($wpdb->prepare('SELECT id, parent_rate_plan_id, cascade_stop_sell, status FROM %i WHERE property_id = %d', $wpdb->prefix . 'amst_rate_plans', $property_id), \ARRAY_A);
        $this->assert_query();
        $rows = $wpdb->get_results($wpdb->prepare('SELECT * FROM %i WHERE property_id = %d AND accommodation_type_id = %d AND stay_date >= %s AND stay_date <= %s ORDER BY stay_date, id', $wpdb->prefix . 'amst_restrictions', $property_id, $type_id, $from->format('Y-m-d'), $to->format('Y-m-d')), \ARRAY_A);
        $this->assert_query();
        $resolver = new EffectiveRestrictionResolver();
        $result = array();
        foreach ($plan_ids as $plan_id) {
            $plan_id = (int) $plan_id;
            $result[$plan_id] = array();
            foreach ($resolver->resolve($rows ?? array(), $plans ?? array(), $type_id, $plan_id) as $date => $rules) {
                $result[$plan_id][] = Restriction::create($property_id, $type_id, $plan_id, new DateTimeImmutable($date, new DateTimeZone('UTC')), $rules['min_los'], $rules['max_los'], $rules['cta'], $rules['ctd'], $rules['stop_sell']);
            }
        }
        return $result;
    }
    /**
     * Fail closed rather than treating query failures as unrestricted dates.
     *
     * @throws RestrictionException On a failed query.
     */
    private function assert_query(): void
    {
        if ('' !== $this->wpdb->last_error) {
            throw new RestrictionException(esc_html__('Restrictions could not be loaded.', 'amelia-stay'), 'ameliastay_restriction_read_failed', 500);
        }
    }
}
