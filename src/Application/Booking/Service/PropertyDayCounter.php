<?php

/**
 * Whole days before check-in in the property's timezone.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\BookingException;
use AmeliaStay\Domain\Property\Repository\PropertyRepositoryInterface;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use DateTimeImmutable;
use DateTimeZone;
/**
 * Counts calendar days from "today" (property time) to the check-in date (0 on/after check-in day).
 */
class PropertyDayCounter
{
    /**
     * @var PropertyRepositoryInterface
     * @readonly
     */
    private PropertyRepositoryInterface $properties;
    /**
     * Constructor.
     *
     * @param PropertyRepositoryInterface $properties Property lookup (timezone).
     */
    public function __construct(PropertyRepositoryInterface $properties)
    {
        $this->properties = $properties;
    }
    /**
     * Whole days before check-in.
     *
     * @param int               $property_id  Property id.
     * @param DateTimeImmutable $check_in     Stored check-in calendar date (DATE column hydrated at UTC midnight).
     *
     * @throws BookingException When the property or its timezone is missing or invalid.
     */
    public function whole_days_before_checkin(int $property_id, DateTimeImmutable $check_in): int
    {
        $today_local = $this->today($property_id);
        $check_local = new DateTimeImmutable($check_in->format('Y-m-d'), $today_local->getTimezone());
        if ($today_local >= $check_local) {
            return 0;
        }
        return (int) $today_local->diff($check_local)->days;
    }
    /**
     * Today at midnight in the property timezone.
     *
     * @param int $property_id Property id.
     *
     * @throws BookingException When the property or its timezone is missing or invalid.
     */
    public function today(int $property_id): DateTimeImmutable
    {
        return (new DateTimeImmutable('now', $this->property_timezone($property_id)))->setTime(0, 0, 0);
    }
    /**
     * Resolve and validate the property timezone.
     *
     * @param int $property_id Property id.
     *
     * @throws BookingException When the property or its timezone is missing or invalid.
     */
    private function property_timezone(int $property_id): DateTimeZone
    {
        $property = $this->properties->find_by_id(new EntityId($property_id));
        if (null === $property) {
            throw new BookingException(\esc_html(\sprintf(
                /* translators: %d: property database id. */
                \__('Property #%d not found; cannot determine timezone for cancellation.', 'amelia-stay'),
                $property_id
            )), 'ameliastay_property_not_found', 422);
        }
        $row = $property->to_api_array();
        $tz_id = isset($row['timezone']) && \is_string($row['timezone']) ? $row['timezone'] : '';
        if ('' === $tz_id) {
            throw new BookingException(\esc_html(\sprintf(
                /* translators: %d: property database id. */
                \__('Property #%d has no timezone configured; cannot calculate refund window.', 'amelia-stay'),
                $property_id
            )), 'ameliastay_property_timezone_missing', 422);
        }
        try {
            return new DateTimeZone($tz_id);
        } catch (\Exception $e) {
            $exception = new BookingException(\esc_html(\sprintf(
                /* translators: 1: property id, 2: timezone string. */
                \__('Property #%1$d has invalid timezone \'%2$s\'; cannot calculate refund window.', 'amelia-stay'),
                $property_id,
                $tz_id
            )), 'ameliastay_property_timezone_invalid', 422, array(), $e);
            throw $exception;
        }
    }
}
