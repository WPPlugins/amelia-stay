<?php

/**
 * Property pricing lock and durable operation receipts.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Persistence\RatePlan;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\PricingException;
use AmeliaStay\Domain\RatePlan\Repository\PricingOperationRepositoryInterface;
/**
 * Uses the same database connection as pricing repositories.
 */
final class WpdbPricingOperationRepository implements PricingOperationRepositoryInterface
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
     * Lock the owning property before loading pricing dependencies.
     *
     * @param int $property_id Property scope.
     * @throws PricingException On failed query or missing property.
     */
    public function lock(int $property_id): void
    {
        $wpdb = $this->wpdb;
        $id = $wpdb->get_var($wpdb->prepare('SELECT id FROM %i WHERE id = %d AND status != %s FOR UPDATE', $wpdb->prefix . 'amst_properties', $property_id, 'deleted'));
        $this->assert_query();
        if (null === $id) {
            throw new PricingException(esc_html__('Property not found.', 'amelia-stay'), 'ameliastay_property_not_found', 404);
        }
    }
    /**
     * Load a receipt only in its authorized property scope.
     *
     * @param int    $property_id Property scope.
     * @param string $operation_id Operation identity.
     * @return array<string, mixed>|null
     */
    public function receipt(int $property_id, string $operation_id): ?array
    {
        $wpdb = $this->wpdb;
        $row = $wpdb->get_row($wpdb->prepare('SELECT request_hash, response FROM %i WHERE property_id = %d AND operation_id = %s', $wpdb->prefix . 'amst_pricing_operations', $property_id, $operation_id), \ARRAY_A);
        $this->assert_query();
        if (!is_array($row)) {
            return null;
        }
        $row['response'] = json_decode((string) $row['response'], \true, 512, \JSON_THROW_ON_ERROR);
        return $row;
    }
    /**
     * Append one operation with its retry result. Without recorded changes the row only answers a
     * repeated request, so it does not say who sent it.
     *
     * @param array<string, mixed> $operation    Metadata.
     * @param int                  $change_count Number of recorded changes.
     * @return int Row id of the operation.
     */
    public function append(array $operation, int $change_count): int
    {
        $wpdb = $this->wpdb;
        $this->assert_write($wpdb->insert($wpdb->prefix . 'amst_pricing_operations', array('property_id' => $operation['property_id'], 'operation_id' => $operation['operation_id'] ?? wp_generate_uuid4(), 'request_hash' => $operation['request_hash'] ?? '', 'actor_id' => $change_count > 0 ? get_current_user_id() : 0, 'source' => $operation['source'], 'created_at' => gmdate('Y-m-d H:i:s'), 'response' => wp_json_encode($operation['response'], \JSON_THROW_ON_ERROR), 'change_count' => $change_count)));
        return (int) $wpdb->insert_id;
    }
    /**
     * Fail closed on read errors.
     *
     * @throws PricingException On error.
     */
    private function assert_query(): void
    {
        if ('' !== $this->wpdb->last_error) {
            $this->assert_write(\false);
        }
    }
    /**
     * A receipt failure must roll back the associated pricing change.
     *
     * @param int|bool $result Write result.
     * @throws PricingException On error.
     */
    private function assert_write($result): void
    {
        if (\false === $result) {
            throw new PricingException(esc_html__('The pricing operation could not be saved or loaded.', 'amelia-stay'), 'ameliastay_pricing_audit_failed', 500);
        }
    }
}
