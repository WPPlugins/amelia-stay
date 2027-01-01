<?php

/**
 * Selects a public rate plan for an unchosen stay.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Availability\Service\AvailabilityEngineInterface;
use AmeliaStay\Domain\Availability\Service\PublicStayScope;
use AmeliaStay\Domain\Availability\ValueObject\AvailabilityQuery;
use AmeliaStay\Domain\Availability\ValueObject\AvailabilityReasons;
use AmeliaStay\Domain\Exception\BookingException;
/** Public display order is the tie breaker, not price. */
final class PublicRatePlanPicker
{
    /**
     * @var PublicStayScope
     */
    private PublicStayScope $scope;
    /**
     * @var AvailabilityEngineInterface
     */
    private AvailabilityEngineInterface $availability;
    /**
     * Constructor.
     *
     * @param PublicStayScope             $scope Publicly bookable plans.
     * @param AvailabilityEngineInterface $availability Stay availability.
     */
    public function __construct(PublicStayScope $scope, AvailabilityEngineInterface $availability)
    {
        $this->scope = $scope;
        $this->availability = $availability;
    }
    /**
     * Resolve an omitted plan or reject a property without public plans.
     *
     * @param AvailabilityQuery $stay Stay and caller's query context.
     * @throws BookingException When the property has no public plan.
     */
    public function pick_or_fail(AvailabilityQuery $stay): int
    {
        $picked = $this->pick($stay);
        if (null === $picked) {
            $unavailable = new BookingException('The requested stay is not available.', 'ameliastay_booking_unavailable', 409, array('reason' => AvailabilityReasons::INVALID_RATE_PLAN));
            throw $unavailable;
        }
        return $picked;
    }
    /**
     * Pick the first available plan, retaining the first plan's failure when none are available.
     *
     * @param AvailabilityQuery $stay Stay and caller's query context.
     * @return int|null Null only when the property has no public plan.
     */
    public function pick(AvailabilityQuery $stay): ?int
    {
        $ids = $this->scope->rate_plan_ids($stay->property_id);
        if (array() === $ids) {
            return null;
        }
        $results = $this->availability->check_stays($stay, array($stay->accommodation_type_id), $ids)[$stay->accommodation_type_id] ?? array();
        foreach ($ids as $id) {
            if (isset($results[$id]) && $results[$id]->is_available()) {
                return $id;
            }
        }
        return $ids[0];
    }
}
