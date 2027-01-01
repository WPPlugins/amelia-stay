<?php

/**
 * Machine codes for availability outcomes.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Availability\ValueObject;

defined( 'ABSPATH' ) || exit;

/**
 * Constants for unavailable_reason and validation.
 */
final class AvailabilityReasons
{
    public const NO_ACCOMMODATIONS = 'ameliastay_availability_no_accommodations';
    public const INVALID_DATES = 'ameliastay_availability_invalid_dates';
    public const RANGE_TOO_LARGE = 'ameliastay_availability_range_too_large';
    public const INVALID_ROOM_TYPE = 'ameliastay_availability_invalid_accommodation_type';
    public const INVALID_RATE_PLAN = 'ameliastay_availability_invalid_rate_plan';
    public const MAX_NIGHTS_TOO_LARGE = 'ameliastay_availability_max_nights_too_large';
    public const INVALID_OCCUPANCY = 'ameliastay_availability_invalid_occupancy';
    public const MISSING_NIGHTLY_RATES = 'ameliastay_availability_missing_rates';
    public const BUFFER_NIGHT_CONFLICT = 'ameliastay_availability_buffer_night_conflict';
}
