<?php

/**
 * Resolves checkout-options request payload for availability REST.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest\Availability;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Availability\Service\AvailabilityEngineInterface;
use AmeliaStay\Domain\Availability\ValueObject\AvailabilityReasons;
use AmeliaStay\Domain\Property\Entity\Property;
use AmeliaStay\Domain\RatePlan\Repository\RatePlanRepositoryInterface;
use DateTimeImmutable;
use DateTimeZone;
use WP_REST_Request;
use WP_REST_Response;
/**
 * Converts raw checkout-options requests into validated engine payloads.
 */
final class CheckoutOptionsRequestResolver
{
    /**
     * @var AvailabilityEngineInterface
     */
    private AvailabilityEngineInterface $engine;
    /**
     * @var RatePlanRepositoryInterface
     */
    private RatePlanRepositoryInterface $rate_plans;
    /**
     * Constructor.
     *
     * @param AvailabilityEngineInterface $engine     Availability engine.
     * @param RatePlanRepositoryInterface $rate_plans Rate plan repository.
     */
    public function __construct(AvailabilityEngineInterface $engine, RatePlanRepositoryInterface $rate_plans)
    {
        $this->engine = $engine;
        $this->rate_plans = $rate_plans;
    }
    /**
     * Resolve request and return response error or success payload data.
     *
     * @param WP_REST_Request $request                      Request object.
     * @param int             $property_id                  Property id.
     * @param Property        $property                     Loaded property.
     * @param callable        $parse_ymd                    Signature: fn(string): DateTimeImmutable.
     * @param callable        $availability_validation_error Signature: fn(string,string,array=): WP_REST_Response.
     * @param callable        $assert_active_accommodation_type      Signature: fn(int,int): void.
     *
     * @return WP_REST_Response|array<string, mixed>
     */
    public function resolve(WP_REST_Request $request, int $property_id, Property $property, callable $parse_ymd, callable $availability_validation_error, callable $assert_active_accommodation_type)
    {
        $type_ids = \AmeliaStay\Infrastructure\WP\Rest\Availability\AccommodationTypeListFilter::from_request($request);
        $accommodation_type_id = $this->optional_positive_int_param($request, 'accommodation_type_id', AvailabilityReasons::INVALID_ROOM_TYPE, $availability_validation_error);
        if ($accommodation_type_id instanceof WP_REST_Response) {
            return $accommodation_type_id;
        }
        $rate_plan_id = $this->optional_positive_int_param($request, 'rate_plan_id', AvailabilityReasons::INVALID_RATE_PLAN, $availability_validation_error);
        if ($rate_plan_id instanceof WP_REST_Response) {
            return $rate_plan_id;
        }
        $check_in = $parse_ymd((string) $request->get_param('check_in'));
        $past_date = $this->past_check_in_error($check_in, $property);
        if ($past_date) {
            return $availability_validation_error(AvailabilityReasons::INVALID_DATES, \__('Check-in date cannot be in the past.', 'amelia-stay'));
        }
        $max_nights_error = $this->validate_max_nights((int) $request->get_param('max_nights'));
        if ($max_nights_error) {
            return $availability_validation_error(AvailabilityReasons::MAX_NIGHTS_TOO_LARGE, \__('Max nights must not exceed 90.', 'amelia-stay'));
        }
        $max_nights = $this->normalize_max_nights((int) $request->get_param('max_nights'));
        $this->assert_types($property_id, $accommodation_type_id, $type_ids, $assert_active_accommodation_type);
        if (null !== $rate_plan_id) {
            \AmeliaStay\Infrastructure\WP\Rest\Availability\PublicRatePlanAssertion::assert_for_property($this->rate_plans, $property_id, $rate_plan_id);
        }
        $engine_result = $this->engine->checkout_options($property_id, $accommodation_type_id, $rate_plan_id, $check_in, $max_nights, $type_ids);
        if (null !== $type_ids) {
            $engine_result['accommodation_type_ids'] = $type_ids;
        }
        return array_merge(array('check_in' => $check_in->format('Y-m-d'), 'accommodation_type_id' => $accommodation_type_id, 'rate_plan_id' => $rate_plan_id), $engine_result);
    }
    /**
     * Check every requested type through the existing property-scoped assertion.
     *
     * @param int        $property_id Property id.
     * @param int|null   $type_id     Single type filter.
     * @param int[]|null $type_ids    Explicit type list.
     * @param callable   $assertion   Signature: fn(int,int): void.
     */
    private function assert_types(int $property_id, ?int $type_id, ?array $type_ids, callable $assertion): void
    {
        $ids = $type_ids ?? array();
        if (null !== $type_id) {
            $ids[] = $type_id;
        }
        foreach ($ids as $id) {
            $assertion($property_id, $id);
        }
    }
    /**
     * Normalize optional positive integer request value.
     *
     * @param WP_REST_Request $request Request object.
     * @param string          $field   Request field name.
     * @param string          $reason  Availability unavailable reason.
     * @param callable        $availability_validation_error Signature: fn(string,string,array=): WP_REST_Response.
     *
     * @return int|null|WP_REST_Response
     */
    private function optional_positive_int_param(WP_REST_Request $request, string $field, string $reason, callable $availability_validation_error)
    {
        if (!$request->has_param($field)) {
            return null;
        }
        $raw = $request->get_param($field);
        if (null === $raw || '' === (string) $raw) {
            return null;
        }
        $value = \filter_var($raw, \FILTER_VALIDATE_INT);
        if (\false === $value || $value < 1) {
            return $availability_validation_error($reason, \__('Invalid availability filter.', 'amelia-stay'), array('field' => \sanitize_key($field)));
        }
        return $value;
    }
    /**
     * Validate check-in date against property local date.
     *
     * @param DateTimeImmutable $check_in Check-in date.
     * @param Property          $property Property entity.
     *
     * @return bool True when invalid.
     */
    private function past_check_in_error(DateTimeImmutable $check_in, Property $property): bool
    {
        $prop_row = $property->to_array();
        $tz_id = (string) ($prop_row['timezone'] ?? 'UTC');
        try {
            $prop_tz = new DateTimeZone($tz_id);
        } catch (\Exception $e) {
            $prop_tz = new DateTimeZone('UTC');
        }
        $today_local = (new DateTimeImmutable('now', $prop_tz))->setTime(0, 0, 0);
        return $check_in->format('Y-m-d') < $today_local->format('Y-m-d');
    }
    /**
     * Validate max nights upper bound.
     *
     * @param int $max_nights Raw max nights.
     *
     * @return bool True when invalid.
     */
    private function validate_max_nights(int $max_nights): bool
    {
        return $max_nights > 90;
    }
    /**
     * Normalize max nights (defaults to 30 when < 1).
     *
     * @param int $max_nights Raw max nights.
     *
     * @return int
     */
    private function normalize_max_nights(int $max_nights): int
    {
        if ($max_nights < 1) {
            return 30;
        }
        return $max_nights;
    }
}
