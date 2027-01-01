<?php

/**
 * Records what one pricing operation changed.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\RatePlan\Port;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Shared\ValueObject\DateRange;
/**
 * Called inside the transaction and the property lock of the operation: an exception rolls the operation back.
 * Core records nothing; a module that shows pricing changes captures and stores them.
 */
interface PricingChangeRecorderInterface
{
    /**
     * Capture the prices before the command runs.
     *
     * @param int            $property_id Property scope.
     * @param DateRange|null $scope       Inclusive dates the command writes, or null for every date.
     * @return array<string, mixed>|null Capture handed to {@see changes()}, null when nothing is recorded.
     */
    public function capture(int $property_id, ?DateRange $scope): ?array;
    /**
     * What changed since the capture.
     *
     * @param int                       $property_id Property scope.
     * @param DateRange|null            $scope       Dates given to {@see capture()}.
     * @param array<string, mixed>|null $before      Result of {@see capture()}.
     * @return array<int, array<string, mixed>> One entry per changed row.
     */
    public function changes(int $property_id, ?DateRange $scope, ?array $before): array;
    /**
     * Store the changes of a saved operation.
     *
     * @param int                              $property_id  Property scope.
     * @param int                              $operation_pk Row id of the operation.
     * @param array<int, array<string, mixed>> $changes      Result of {@see changes()}, never empty.
     */
    public function record(int $property_id, int $operation_pk, array $changes): void;
}
