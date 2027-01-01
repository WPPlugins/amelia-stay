<?php

/**
 * Public search results: every accommodation type of a property for one stay, with prices.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Availability\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Availability\ValueObject\AvailabilityReasons;
use AmeliaStay\Application\Availability\DTO\StaySearchQuery;
use AmeliaStay\Application\Booking\DTO\BookingInitiationRequest;
use AmeliaStay\Application\Booking\DTO\StayQuote;
use AmeliaStay\Application\Booking\DTO\StayQuoteContext;
use AmeliaStay\Application\Booking\Service\StayQuoteService;
use AmeliaStay\Domain\Availability\Service\AccommodationTypeBookability;
use AmeliaStay\Domain\Availability\Service\AvailabilityEngineInterface;
use AmeliaStay\Domain\Availability\Service\PublicStayScope;
use AmeliaStay\Domain\Availability\ValueObject\AvailabilityQuery;
use AmeliaStay\Domain\Availability\ValueObject\AvailabilityResult;
use AmeliaStay\Domain\Availability\ValueObject\TypeBookability;
use AmeliaStay\Domain\Exception\BookingException;
use AmeliaStay\Domain\Exception\PricingException;
use AmeliaStay\Domain\Restriction\ValueObject\RestrictionViolation;
use DateTimeImmutable;
use AmeliaStayVendor\Psr\Log\LoggerInterface;
/**
 * Answers "what can I book for these dates and guests, and what does it cost" without
 * reserving anything: availability comes from the availability engine, prices from the
 * quote booking initiation uses. It writes nothing.
 */
class StaySearchService
{
    /**
     * @var AvailabilityEngineInterface
     */
    private AvailabilityEngineInterface $availability;
    /**
     * @var PublicStayScope
     */
    private PublicStayScope $scope;
    /**
     * @var AccommodationTypeBookability
     */
    private AccommodationTypeBookability $bookability;
    /**
     * @var StayQuoteService
     */
    private StayQuoteService $quotes;
    /**
     * @var LoggerInterface
     */
    private LoggerInterface $logger;
    /**
     * Longest stay the search prices; the date picker offers no more.
     */
    public const MAX_NIGHTS = 90;
    /**
     * Error a quote raises when no booking policy applies to a rate plan.
     */
    private const POLICY_UNRESOLVED = 'ameliastay_booking_policy_unresolved';
    /**
     * Constructor.
     *
     * @param AvailabilityEngineInterface  $availability Availability engine.
     * @param PublicStayScope              $scope        Types and rate plans sold to the public.
     * @param AccommodationTypeBookability $bookability  Type outcome from its rate plans.
     * @param StayQuoteService             $quotes       Pricing shared with booking initiation.
     * @param LoggerInterface              $logger       Logger.
     */
    public function __construct(AvailabilityEngineInterface $availability, PublicStayScope $scope, AccommodationTypeBookability $bookability, StayQuoteService $quotes, LoggerInterface $logger)
    {
        $this->availability = $availability;
        $this->scope = $scope;
        $this->bookability = $bookability;
        $this->quotes = $quotes;
        $this->logger = $logger;
    }
    /**
     * Every active accommodation type of the property for the stay.
     *
     * @param StaySearchQuery $query Property, dates and party.
     *
     * @return array<string, mixed>
     *
     * @throws BookingException When the property is missing or misconfigured.
     * @throws PricingException When the dates cannot be searched.
     */
    public function search(StaySearchQuery $query): array
    {
        $context = $this->quotes->context($query->property_id);
        $nights = $this->assert_searchable_stay($query, $context->today);
        $type_ids = $this->scope->priced_accommodation_type_ids($query->property_id, $context->today);
        $results = $this->availability->check_stays(new AvailabilityQuery($query->property_id, 0, 0, $query->check_in, $query->check_out, $query->adults, $query->children), $type_ids, $this->scope->rate_plan_ids($query->property_id));
        $types = array();
        foreach ($type_ids as $accommodation_type_id) {
            $types[] = $this->accommodation_type($query, $accommodation_type_id, $results[$accommodation_type_id] ?? array(), $context);
        }
        return array('property_id' => $query->property_id, 'check_in' => $query->check_in->format('Y-m-d'), 'check_out' => $query->check_out->format('Y-m-d'), 'nights' => $nights, 'adults' => $query->adults, 'children' => $query->children, 'currency' => $context->currency, 'accommodation_types' => $types);
    }
    /**
     * Night count of a stay that may be searched.
     *
     * @param StaySearchQuery   $query Property, dates and party.
     * @param DateTimeImmutable $today Today at midnight in the property timezone.
     *
     * @throws PricingException When the departure is not after the arrival, the arrival is in the past or the stay is too long.
     */
    private function assert_searchable_stay(StaySearchQuery $query, DateTimeImmutable $today): int
    {
        $check_in = $query->check_in->format('Y-m-d');
        $check_out = $query->check_out->format('Y-m-d');
        if ($check_out <= $check_in) {
            throw new PricingException(\esc_html__('Check-out must be after check-in.', 'amelia-stay'), 'ameliastay_availability_invalid_dates', 422, array('field' => 'check_out'));
        }
        if ($check_in < $today->format('Y-m-d')) {
            throw new PricingException(\esc_html__('Check-in date cannot be in the past.', 'amelia-stay'), 'ameliastay_availability_invalid_dates', 422, array('field' => 'check_in'));
        }
        $nights = (int) (new DateTimeImmutable($check_in))->diff(new DateTimeImmutable($check_out))->days;
        if ($nights > self::MAX_NIGHTS) {
            throw new PricingException(\esc_html(\sprintf(
                /* translators: %d: number of nights. */
                \__('A stay cannot be longer than %d nights.', 'amelia-stay'),
                self::MAX_NIGHTS
            )), 'ameliastay_availability_range_too_large', 422, array('field' => 'check_out'));
        }
        return $nights;
    }
    /**
     * One accommodation type: bookable or why not, units when low, and its rate plans.
     *
     * @param StaySearchQuery                $query                 Property, dates and party.
     * @param int                            $accommodation_type_id Accommodation type id.
     * @param array<int, AvailabilityResult> $results               Availability of the type by rate plan id.
     * @param StayQuoteContext               $context               Currency and charge rules of the property.
     *
     * @return array<string, mixed>
     */
    private function accommodation_type(StaySearchQuery $query, int $accommodation_type_id, array $results, StayQuoteContext $context): array
    {
        $quotes = array();
        foreach ($results as $rate_plan_id => $result) {
            if (!$result->is_available()) {
                continue;
            }
            $quote = $this->quote($query, $accommodation_type_id, $rate_plan_id, $result, $context);
            if (null === $quote) {
                unset($results[$rate_plan_id]);
                continue;
            }
            $quotes[$rate_plan_id] = $quote;
        }
        return $this->accommodation_type_row($accommodation_type_id, $this->bookability->summarize($results), $quotes, $query->low_units_threshold);
    }
    /**
     * Price an available stay; null when the plan cannot be sold because no booking policy applies.
     *
     * @param StaySearchQuery    $query                 Property, dates and party.
     * @param int                $accommodation_type_id Accommodation type id.
     * @param int                $rate_plan_id          Rate plan id.
     * @param AvailabilityResult $result                Available result of the stay on the plan.
     * @param StayQuoteContext   $context               Currency and charge rules of the property.
     *
     * @throws BookingException When pricing fails for another reason.
     */
    private function quote(StaySearchQuery $query, int $accommodation_type_id, int $rate_plan_id, AvailabilityResult $result, StayQuoteContext $context): ?StayQuote
    {
        try {
            return $this->quotes->quote(new BookingInitiationRequest($query->property_id, $accommodation_type_id, $rate_plan_id, $query->check_in, $query->check_out, $query->adults, $query->children), $result, $context);
        } catch (BookingException $exception) {
            if (self::POLICY_UNRESOLVED !== $exception->get_error_code()) {
                throw $exception;
            }
            $this->logger->warning('Search results left out a rate plan without a booking policy.', array('property_id' => $query->property_id, 'rate_plan_id' => $rate_plan_id));
            return null;
        }
    }
    /**
     * Response row of one accommodation type.
     *
     * @param int                   $accommodation_type_id Accommodation type id.
     * @param TypeBookability       $outcome               Type outcome and the plans sold for it.
     * @param array<int, StayQuote> $quotes                Quotes of the bookable plans, keyed by rate plan id.
     * @param int                   $low_units_threshold   Units left are shown only at or below this number.
     *
     * @return array<string, mixed>
     */
    private function accommodation_type_row(int $accommodation_type_id, TypeBookability $outcome, array $quotes, int $low_units_threshold): array
    {
        $plans = array();
        $from = null;
        foreach ($outcome->plans as $rate_plan_id => $result) {
            $plan = array('rate_plan_id' => $rate_plan_id, 'bookable' => isset($quotes[$rate_plan_id]), 'reason' => $result->unavailable_reason(), 'violations' => self::violations($result->violations()));
            if (isset($quotes[$rate_plan_id])) {
                $plan += $quotes[$rate_plan_id]->to_priced_fields();
                $from = null === $from ? $plan['total_amount_cents'] : \min($from, $plan['total_amount_cents']);
            }
            $plans[] = $plan;
        }
        return array_merge($this->quotes->search_discount_fields($quotes), array('accommodation_type_id' => $accommodation_type_id, 'bookable' => $outcome->bookable, 'reason' => $outcome->reason, 'violations' => self::violations($outcome->violations), 'units_left' => $outcome->bookable && $outcome->units <= $low_units_threshold ? $outcome->units : null, 'from_total_cents' => $from, 'rate_plan_count' => \count($quotes), 'rate_plans' => $plans));
    }
    /**
     * Violations in the shape the availability check returns.
     *
     * @param array<int, mixed> $violations Domain violations.
     *
     * @return array<int, array{code: string, stay_date: string|null, detail: array<string, mixed>}>
     */
    private static function violations(array $violations): array
    {
        $rows = array();
        foreach ($violations as $violation) {
            if (!$violation instanceof RestrictionViolation) {
                continue;
            }
            $stay_date = $violation->get_stay_date();
            $detail = $violation->get_detail();
            $code = $violation->get_code();
            if (AvailabilityReasons::NO_ACCOMMODATIONS === $code || AvailabilityReasons::BUFFER_NIGHT_CONFLICT === $code) {
                $buffers = AvailabilityReasons::BUFFER_NIGHT_CONFLICT === $code ? array_intersect_key($detail, array_flip(array('buffer_nights_before', 'buffer_nights_after'))) : array();
                $detail = array('held' => \true === ($detail['held'] ?? \false)) + $buffers;
            }
            $rows[] = array('code' => $code, 'stay_date' => null !== $stay_date ? $stay_date->format('Y-m-d') : null, 'detail' => $detail);
        }
        return $rows;
    }
}
