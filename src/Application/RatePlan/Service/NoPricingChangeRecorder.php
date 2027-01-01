<?php

/**
 * Pricing changes without a history.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\RatePlan\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\RatePlan\Port\PricingChangeRecorderInterface;
use AmeliaStay\Domain\Shared\ValueObject\DateRange;
/** Prices are saved without a history of who changed them, so there is nothing to read or store here. */
final class NoPricingChangeRecorder implements PricingChangeRecorderInterface
{
    /**
     * No capture.
     *
     * @param int            $property_id Property scope.
     * @param DateRange|null $scope       Dates of the command.
     */
    public function capture(int $property_id, ?DateRange $scope): ?array
    {
        unset($property_id, $scope);
        return null;
    }
    /**
     * No changes.
     *
     * @param int                       $property_id Property scope.
     * @param DateRange|null            $scope       Dates of the command.
     * @param array<string, mixed>|null $before      Capture.
     * @return array<int, array<string, mixed>>
     */
    public function changes(int $property_id, ?DateRange $scope, ?array $before): array
    {
        unset($property_id, $scope, $before);
        return array();
    }
    /**
     * Nothing to store.
     *
     * @param int                              $property_id  Property scope.
     * @param int                              $operation_pk Row id of the operation.
     * @param array<int, array<string, mixed>> $changes      Changes.
     */
    public function record(int $property_id, int $operation_pk, array $changes): void
    {
        unset($property_id, $operation_pk, $changes);
    }
}
