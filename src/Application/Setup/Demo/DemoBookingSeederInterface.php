<?php

/**
 * Creates the demo bookings.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Setup\Demo;

defined( 'ABSPATH' ) || exit;

/**
 * What the demo install calls once the catalog is in: bookings for the demo property, from the
 * built-in plan or from a plan a demo site brings.
 */
interface DemoBookingSeederInterface
{
    /**
     * Create the bookings; returns the ids of the bookings and of their guests.
     *
     * @param int    $property_id   Demo property.
     * @param string $currency      Its currency.
     * @param string $timezone      Its time zone (today is the property's today).
     * @param int    $actor_user_id Who installs the demo.
     *
     * @return array{booking_ids:list<int>,guest_ids:list<int>}
     */
    public function seed(int $property_id, string $currency, string $timezone, int $actor_user_id): array;
    /**
     * Create the bookings of a plan; returns the ids of the bookings and of their guests.
     *
     * @param int                     $property_id   Property.
     * @param string                  $currency      Its currency.
     * @param string                  $timezone      Its time zone (today is the property's today).
     * @param int                     $actor_user_id Who seeds the bookings.
     * @param array<int|string,mixed> $rows          Plan rows, see {@see DemoBookingPlanner::validate()}.
     *
     * @return array{booking_ids:list<int>,guest_ids:list<int>}
     *
     * @throws \InvalidArgumentException When a row is malformed (nothing is created).
     */
    public function seed_plan(int $property_id, string $currency, string $timezone, int $actor_user_id, array $rows): array;
}
