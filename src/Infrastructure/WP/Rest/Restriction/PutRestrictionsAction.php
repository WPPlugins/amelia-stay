<?php

/**
 * Parses PUT /restrictions body and persists expanded rows.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest\Restriction;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\RatePlan\Service\PricingMutationService;
use AmeliaStay\Application\Restriction\Service\RestrictionBulkService;
use AmeliaStay\Domain\AccommodationType\Repository\AccommodationTypeRepositoryInterface;
use AmeliaStay\Domain\Exception\RestrictionException;
use AmeliaStay\Domain\RatePlan\Repository\RatePlanRepositoryInterface;
use AmeliaStay\Domain\Restriction\Repository\RestrictionRepositoryInterface;
/**
 * Bulk upsert flow for restriction PUT (delegates to shared {@see RestrictionBulkService}).
 */
final class PutRestrictionsAction
{
    /**
     * Shared bulk restriction application service.
     *
     * @var RestrictionBulkService
     * @readonly
     */
    private RestrictionBulkService $service;
    /**
     * Wires repositories for validation and bulk writes.
     *
     * @param RestrictionRepositoryInterface       $restrictions        Restriction persistence.
     * @param AccommodationTypeRepositoryInterface $accommodation_types Accommodation type lookup.
     * @param RatePlanRepositoryInterface          $rate_plans          Rate plan lookup.
     * @param PricingMutationService|null          $mutations           Pricing boundary.
     */
    public function __construct(RestrictionRepositoryInterface $restrictions, AccommodationTypeRepositoryInterface $accommodation_types, RatePlanRepositoryInterface $rate_plans, ?PricingMutationService $mutations = null)
    {
        $this->service = new RestrictionBulkService($restrictions, $accommodation_types, $rate_plans, $mutations);
    }
    /**
     * Validate body, expand dates, save in bulk.
     *
     * @param int                  $property_id Property scope.
     * @param array<string, mixed> $body        JSON body.
     *
     * @return int Rows written.
     *
     * @throws RestrictionException On validation or scope errors.
     */
    public function persist_bulk_from_body(int $property_id, array $body): int
    {
        return $this->service->persist_bulk_from_body($property_id, $body);
    }
    /**
     * A user's edit through REST.
     *
     * @param int                  $property_id Property scope.
     * @param array<string, mixed> $body        JSON body.
     *
     * @return int Rows written.
     *
     * @throws RestrictionException On validation or scope errors.
     */
    public function persist_edit_from_body(int $property_id, array $body): int
    {
        return $this->service->persist_edit_from_body($property_id, $body);
    }
}
