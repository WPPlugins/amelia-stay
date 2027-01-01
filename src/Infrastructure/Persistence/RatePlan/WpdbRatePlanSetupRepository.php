<?php

/**
 * WordPress persistence for resumable rate-plan setup.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Persistence\RatePlan;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\RatePlan\Repository\RatePlanSetupRepositoryInterface;
use RuntimeException;
use wpdb;
/** Uses the pricing transaction's property lock for all writes. */
final class WpdbRatePlanSetupRepository implements RatePlanSetupRepositoryInterface
{
    /**
     * @var wpdb
     */
    private wpdb $wpdb;
    /**
     * Constructor.
     *
     * @param wpdb $wpdb WordPress connection.
     */
    public function __construct(wpdb $wpdb)
    {
        $this->wpdb = $wpdb;
    }
    /**
     * Read durable setup.
     *
     * @param int $property_id Property scope.
     * @param int $plan_id Plan identifier.
     * @return array<string, mixed>|null
     */
    public function find(int $property_id, int $plan_id): ?array
    {
        $wpdb = $this->wpdb;
        $row = $wpdb->get_row($wpdb->prepare('SELECT version, status, coverage FROM %i WHERE property_id = %d AND rate_plan_id = %d', $wpdb->prefix . 'amst_rate_plan_setups', $property_id, $plan_id), \ARRAY_A);
        $this->assert_success();
        if (null === $row) {
            return null;
        }
        return array('version' => (int) $row['version'], 'status' => $row['status'], 'coverage' => null === $row['coverage'] ? null : json_decode($row['coverage'], \true, 512, \JSON_THROW_ON_ERROR));
    }
    /**
     * Save durable setup.
     *
     * @param int                  $property_id Property scope.
     * @param int                  $plan_id Plan identifier.
     * @param array<string, mixed> $setup Setup state.
     * @throws RuntimeException On database failure.
     */
    public function save(int $property_id, int $plan_id, array $setup): void
    {
        $result = $this->wpdb->replace($this->wpdb->prefix . 'amst_rate_plan_setups', array('property_id' => $property_id, 'rate_plan_id' => $plan_id, 'version' => $setup['version'], 'status' => $setup['status'], 'coverage' => null === $setup['coverage'] ? null : wp_json_encode($setup['coverage']), 'updated_at' => gmdate('Y-m-d H:i:s')), array('%d', '%d', '%d', '%s', '%s', '%s'));
        if (\false === $result) {
            throw new RuntimeException('Could not save rate plan setup.');
        }
    }
    /**
     * Read setup summaries.
     *
     * @param int $property_id Property scope.
     * @return list<array{rate_plan_id: int, status: string, version: int}>
     */
    public function summaries(int $property_id): array
    {
        $wpdb = $this->wpdb;
        $rows = $wpdb->get_results($wpdb->prepare('SELECT rate_plan_id, status, version FROM %i WHERE property_id = %d', $wpdb->prefix . 'amst_rate_plan_setups', $property_id), \ARRAY_A);
        $this->assert_success();
        return array_map(static fn(array $row): array => array('rate_plan_id' => (int) $row['rate_plan_id'], 'status' => $row['status'], 'version' => (int) $row['version']), $rows);
    }
    /**
     * Do not disguise a database failure as missing setup.
     *
     * @throws RuntimeException On database failure.
     */
    private function assert_success(): void
    {
        if ('' !== $this->wpdb->last_error) {
            throw new RuntimeException('Could not read rate plan setup.');
        }
    }
}
