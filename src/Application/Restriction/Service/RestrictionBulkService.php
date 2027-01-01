<?php

/**
 * Shared application service for bulk restriction upserts.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Restriction\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\RatePlan\Service\PricingMutationService;
use AmeliaStay\Domain\AccommodationType\Repository\AccommodationTypeRepositoryInterface;
use AmeliaStay\Domain\Exception\RestrictionException;
use AmeliaStay\Domain\RatePlan\Repository\RatePlanRepositoryInterface;
use AmeliaStay\Domain\Restriction\Entity\Restriction;
use AmeliaStay\Domain\Restriction\Repository\RestrictionRepositoryInterface;
use AmeliaStay\Domain\Restriction\Service\RestrictionFieldMerge;
use AmeliaStay\Domain\Shared\ValueObject\DateRange;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use DateInterval;
use DateTimeImmutable;
use DateTimeZone;
/**
 * Validates restriction payloads, expands daily rows, merges unspecified fields with stored rows, and saves in bulk.
 *
 * Shared by REST (`PutRestrictionsAction`) and WordPress Abilities (`UpdateRestrictionsAbility`). A user's edit
 * goes through {@see persist_edit_from_body()}; AI setup and demo data write their setup window directly.
 */
final class RestrictionBulkService
{
    /**
     * @var RestrictionRepositoryInterface
     * @readonly
     */
    private RestrictionRepositoryInterface $restrictions;
    /**
     * @var AccommodationTypeRepositoryInterface
     * @readonly
     */
    private AccommodationTypeRepositoryInterface $accommodation_types;
    /**
     * @var RatePlanRepositoryInterface
     * @readonly
     */
    private RatePlanRepositoryInterface $rate_plans;
    /**
     * @var PricingMutationService|null
     * @readonly
     */
    private ?PricingMutationService $mutations = null;
    /** Payload keys; the property is the scope of the call. */
    private const BODY_FIELDS = array('property_id', 'accommodation_type_id', 'rate_plan_id', 'from', 'to', 'restrictions');
    /**
     * Constructor.
     *
     * @param RestrictionRepositoryInterface       $restrictions        Restriction persistence.
     * @param AccommodationTypeRepositoryInterface $accommodation_types Accommodation type lookup.
     * @param RatePlanRepositoryInterface          $rate_plans          Rate plan lookup.
     * @param PricingMutationService|null          $mutations           Optional pricing operation boundary.
     */
    public function __construct(RestrictionRepositoryInterface $restrictions, AccommodationTypeRepositoryInterface $accommodation_types, RatePlanRepositoryInterface $rate_plans, ?PricingMutationService $mutations = null)
    {
        $this->restrictions = $restrictions;
        $this->accommodation_types = $accommodation_types;
        $this->rate_plans = $rate_plans;
        $this->mutations = $mutations;
    }
    /**
     * A user's edit.
     *
     * A missing or null `rate_plan_id` applies the rules to every rate plan of the type.
     *
     * @param int                  $property_id Property scope.
     * @param array<string, mixed> $body        Restriction payload, as for {@see persist_bulk_from_body()}.
     *
     * @return int Rows written.
     *
     * @throws RestrictionException On validation or scope errors.
     */
    public function persist_edit_from_body(int $property_id, array $body): int
    {
        return $this->persist_bulk_from_body($property_id, $body);
    }
    /**
     * Validate body, expand dates, merge partial fields, and save in bulk.
     *
     * @param int                  $property_id Property scope.
     * @param array<string, mixed> $body        Restriction payload (`accommodation_type_id`, optional `rate_plan_id`, `from`, `to`, `restrictions`).
     *
     * @return int Rows written.
     *
     * @throws RestrictionException On validation or scope errors.
     */
    public function persist_bulk_from_body(int $property_id, array $body): int
    {
        \AmeliaStay\Application\Restriction\Service\RestrictionRuleInput::refuse_unknown($body, self::BODY_FIELDS);
        list($from, $to) = $this->parse_inclusive_dates($body);
        $this->assert_inclusive_range_allowed($from, $to);
        if (null !== $this->mutations && !$this->mutations->active()) {
            return $this->mutations->run($property_id, 'restriction.set', fn() => $this->persist_bulk_from_body($property_id, $body), array(), new DateRange($from, $to, 366));
        }
        $accommodation_type_id = $this->parse_required_accommodation_type_id($body);
        $this->assert_accommodation_type_for_property($property_id, $accommodation_type_id);
        $rate_plan_id = $this->parse_optional_rate_plan_id($body, $property_id);
        list($flags, $min_los, $max_los) = \AmeliaStay\Application\Restriction\Service\RestrictionRuleInput::read($body['restrictions'] ?? null);
        $batch = $this->expand_restrictions_batch($property_id, $accommodation_type_id, $rate_plan_id, $from, $to, $min_los, $max_los, $flags);
        $stored = $this->restrictions->find_by_property_accommodation_type_and_date_range($property_id, $accommodation_type_id, $from, $to, $rate_plan_id);
        $batch = RestrictionFieldMerge::apply($batch, $stored, \array_keys($body['restrictions']));
        $this->restrictions->save_bulk($batch);
        return \count($batch);
    }
    /**
     * Require a positive accommodation_type_id in the body.
     *
     * @param array<string, mixed> $body Payload.
     *
     * @throws RestrictionException When missing or invalid.
     */
    private function parse_required_accommodation_type_id(array $body): int
    {
        $accommodation_type_id = isset($body['accommodation_type_id']) ? (int) $body['accommodation_type_id'] : 0;
        if (1 > $accommodation_type_id) {
            throw new RestrictionException('accommodation_type_id is required.', 'ameliastay_restriction_validation_failed', 422);
        }
        return $accommodation_type_id;
    }
    /**
     * Optional rate_plan_id with property scope check.
     *
     * @param array<string, mixed> $body        Payload.
     * @param int                  $property_id Property id.
     *
     * @throws RestrictionException When invalid or out of scope.
     */
    private function parse_optional_rate_plan_id(array $body, int $property_id): ?int
    {
        if (!\array_key_exists('rate_plan_id', $body)) {
            return null;
        }
        $rp = $body['rate_plan_id'];
        if (null !== $rp && (!\is_numeric($rp) || 1 > (int) $rp)) {
            throw new RestrictionException('rate_plan_id must be null or a positive integer.', 'ameliastay_restriction_validation_failed', 422);
        }
        if (null === $rp || 0 >= (int) $rp) {
            return null;
        }
        $rate_plan_id = (int) $rp;
        $this->assert_rate_plan_for_property($property_id, $rate_plan_id);
        return $rate_plan_id;
    }
    /**
     * Parse inclusive from/to dates from the payload.
     *
     * @param array<string, mixed> $body Payload.
     *
     * @return array{0: DateTimeImmutable, 1: DateTimeImmutable}
     *
     * @throws RestrictionException When dates are missing or invalid.
     */
    private function parse_inclusive_dates(array $body): array
    {
        $from = isset($body['from']) ? $this->parse_date_param((string) $body['from']) : null;
        $to = isset($body['to']) ? $this->parse_date_param((string) $body['to']) : null;
        if (null === $from || null === $to) {
            throw new RestrictionException('from and to dates are required.', 'ameliastay_restriction_validation_failed', 422);
        }
        return array($from, $to);
    }
    /**
     * Parse Y-m-d in UTC.
     *
     * @param string $value Raw date string.
     *
     * @throws RestrictionException When invalid.
     */
    private function parse_date_param(string $value): DateTimeImmutable
    {
        $value = \trim($value);
        if ('' === $value) {
            throw new RestrictionException('Invalid date; value is empty.', 'ameliastay_restriction_validation_failed', 422);
        }
        $parsed = DateTimeImmutable::createFromFormat('Y-m-d', $value, new DateTimeZone('UTC'));
        if (!$parsed instanceof DateTimeImmutable || $parsed->format('Y-m-d') !== $value) {
            throw new RestrictionException('Invalid date; use Y-m-d format.', 'ameliastay_restriction_validation_failed', 422);
        }
        return $parsed->setTime(0, 0, 0);
    }
    /**
     * Ensure ordered range and max 366 days.
     *
     * @param DateTimeImmutable $from Inclusive start.
     * @param DateTimeImmutable $to   Inclusive end.
     *
     * @throws RestrictionException When invalid.
     */
    private function assert_inclusive_range_allowed(DateTimeImmutable $from, DateTimeImmutable $to): void
    {
        if ($from > $to) {
            throw new RestrictionException('from must be on or before to.', 'ameliastay_restriction_validation_failed', 422);
        }
        $days = (int) $from->diff($to)->format('%a') + 1;
        if (366 < $days) {
            throw new RestrictionException('Date range cannot exceed 366 days.', 'ameliastay_restriction_date_range_too_large', 422);
        }
    }
    /**
     * Build one {@see Restriction} entity per calendar day in range.
     *
     * @param int                                          $property_id           Property id.
     * @param int                                          $accommodation_type_id Accommodation type id.
     * @param int|null                                     $rate_plan_id          Optional plan id.
     * @param DateTimeImmutable                            $from                  Inclusive start.
     * @param DateTimeImmutable                            $to                    Inclusive end.
     * @param int|null                                     $min_los               Optional min LOS.
     * @param int|null                                     $max_los               Optional max LOS.
     * @param array{cta: bool, ctd: bool, stop_sell: bool} $flags                 Normalized flags.
     *
     * @return array<int, Restriction>
     */
    private function expand_restrictions_batch(int $property_id, int $accommodation_type_id, ?int $rate_plan_id, DateTimeImmutable $from, DateTimeImmutable $to, ?int $min_los, ?int $max_los, array $flags): array
    {
        $batch = array();
        $day = $from;
        while ($day <= $to) {
            $batch[] = Restriction::create($property_id, $accommodation_type_id, $rate_plan_id, $day, $min_los, $max_los, $flags['cta'], $flags['ctd'], $flags['stop_sell']);
            $day = $day->add(new DateInterval('P1D'));
        }
        return $batch;
    }
    /**
     * Ensure the accommodation type exists and belongs to the property.
     *
     * @param int $property_id           Property id.
     * @param int $accommodation_type_id Accommodation type id.
     *
     * @throws RestrictionException When not found or wrong property.
     */
    private function assert_accommodation_type_for_property(int $property_id, int $accommodation_type_id): void
    {
        $room_type = $this->accommodation_types->find_by_id(new EntityId($property_id), new EntityId($accommodation_type_id));
        if (null === $room_type) {
            throw new RestrictionException('Accommodation type not found.', 'ameliastay_restriction_not_found', 404);
        }
    }
    /**
     * Ensure the rate plan exists and belongs to the property.
     *
     * @param int $property_id  Property id.
     * @param int $rate_plan_id Rate plan id.
     *
     * @throws RestrictionException When not found or wrong property.
     */
    private function assert_rate_plan_for_property(int $property_id, int $rate_plan_id): void
    {
        $plan = $this->rate_plans->find_by_id(new EntityId($rate_plan_id));
        if (null === $plan) {
            throw new RestrictionException('Rate plan not found.', 'ameliastay_restriction_not_found', 404);
        }
        if ($plan->get_property_id() !== $property_id) {
            throw new RestrictionException('Rate plan does not belong to this property.', 'ameliastay_restriction_not_found', 404);
        }
    }
}
