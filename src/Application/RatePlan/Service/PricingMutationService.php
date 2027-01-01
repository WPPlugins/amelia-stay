<?php

/**
 * One atomic pricing operation and retry boundary.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\RatePlan\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\PricingException;
use AmeliaStay\Domain\RatePlan\Port\PricingChangeRecorderInterface;
use AmeliaStay\Domain\RatePlan\Repository\PricingOperationRepositoryInterface;
use AmeliaStay\Domain\RatePlan\Service\PricingEditValidation;
use AmeliaStay\Domain\Shared\Port\TransactionManagerInterface;
use AmeliaStay\Domain\Shared\ValueObject\DateRange;
/**
 * Entry services share this instance; cascades never start another logical operation.
 */
final class PricingMutationService
{
    /**
     * @var TransactionManagerInterface
     */
    private TransactionManagerInterface $transactions;
    /**
     * @var PricingOperationRepositoryInterface
     */
    private PricingOperationRepositoryInterface $operations;
    /**
     * @var PricingChangeRecorderInterface
     */
    private PricingChangeRecorderInterface $recorder;
    /**
     * Active property, null outside an operation.
     *
     * @var int|null
     */
    private ?int $property = null;
    /**
     * Constructor.
     *
     * @param TransactionManagerInterface         $transactions Transaction manager.
     * @param PricingOperationRepositoryInterface $operations Lock and receipts.
     * @param PricingChangeRecorderInterface      $recorder Records what an operation changed; core records nothing.
     */
    public function __construct(TransactionManagerInterface $transactions, PricingOperationRepositoryInterface $operations, PricingChangeRecorderInterface $recorder)
    {
        $this->transactions = $transactions;
        $this->operations = $operations;
        $this->recorder = $recorder;
    }
    /**
     * Whether a parent operation owns the transaction.
     */
    public function active(): bool
    {
        return null !== $this->property;
    }
    /**
     * Execute a property operation; retries return the original committed response.
     *
     * @param int                  $property_id Property scope.
     * @param string               $source Operation source.
     * @param callable             $write Validated command; runs after lock.
     * @param array<string, mixed> $identity Optional operation_id and request_hash.
     * @param DateRange|null       $scope Inclusive write/cascade dates; plans and types remain property-wide.
     * @return mixed
     * @throws \Throwable On any failure, including a failed receipt or change record.
     */
    public function run(int $property_id, string $source, callable $write, array $identity = array(), ?DateRange $scope = null)
    {
        if ($this->active()) {
            $this->assert_property($property_id);
            return $write();
        }
        $this->transactions->begin();
        try {
            $this->operations->lock($property_id);
            $receipt = $this->replay($property_id, $identity);
            if (null !== $receipt) {
                $this->transactions->commit();
                return $receipt['response'];
            }
            $this->property = $property_id;
            $before = $this->recorder->capture($property_id, $scope);
            $result = $write();
            $changes = $this->recorder->changes($property_id, $scope, $before);
            if ($changes || $identity) {
                $operation_pk = $this->operations->append(array_merge($identity, array('property_id' => $property_id, 'source' => $source, 'response' => is_array($result) ? $result : null)), count($changes));
                if ($changes) {
                    $this->recorder->record($property_id, $operation_pk, $changes);
                }
            }
            $this->transactions->commit();
            return $result;
        } catch (\Throwable $error) {
            $this->transactions->rollback();
            throw $error;
        } finally {
            $this->property = null;
        }
    }
    /**
     * Reject accidentally nested cross-property commands.
     *
     * @param int $property_id Requested property.
     * @throws PricingException On mismatched scope.
     */
    private function assert_property(int $property_id): void
    {
        if ($property_id !== $this->property) {
            PricingEditValidation::fail('invalid_scope');
        }
    }
    /**
     * Check idempotency before checking a now-outdated source revision.
     *
     * @param int                  $property_id Property scope.
     * @param array<string, mixed> $identity Request identity.
     * @return array<string, mixed>|null
     * @throws PricingException On operation ID reuse with different input.
     */
    private function replay(int $property_id, array $identity): ?array
    {
        if (!isset($identity['operation_id'])) {
            return null;
        }
        $receipt = $this->operations->receipt($property_id, $identity['operation_id']);
        if (null !== $receipt && !hash_equals($receipt['request_hash'], $identity['request_hash'])) {
            PricingEditValidation::fail('operation_conflict', 409);
        }
        return $receipt;
    }
}
