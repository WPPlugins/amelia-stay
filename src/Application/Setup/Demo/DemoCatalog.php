<?php

/**
 * The demo property's catalog.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Setup\Demo;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\AiSetup\Service\DefaultBeds;
/**
 * The apply operations "Explore with demo data" runs: a small city hotel with three room types,
 * their units, a base rate with a weekend uplift, a non-refundable derived rate, two cancellation
 * policies, a two-night minimum and two taxes. The shape is the platform's apply plan
 * (`tests/Fixtures/AiSetup/hotel-starter.apply-plan.json`) without its `settings` operation: the
 * demo must not change the site's own settings.
 *
 * The site's time zone, currency and country go in, so the demo looks local.
 */
final class DemoCatalog
{
    /** The demo property's name; the record is also flagged `demo` in its settings. */
    public const PROPERTY_NAME = 'Demo Hotel';
    /** Client refs of the room types, in catalog order. */
    public const TYPE_REFS = array('type:rt_1', 'type:rt_2', 'type:rt_3');
    /**
     * The operations.
     *
     * @param string $timezone     Site time zone (`Europe/Belgrade`).
     * @param string $currency     Base currency (`EUR`).
     * @param string $country_code Two-letter country code.
     *
     * @return list<array{op:string,entity:string,client_ref:string,depends_on:list<string>,payload:array<string,mixed>}>
     */
    public static function operations(string $timezone, string $currency, string $country_code): array
    {
        return array_merge(array(self::property($timezone, $currency, $country_code)), self::policies(), self::room_types(), self::units(), self::rate_plans(), self::restrictions(), self::charges());
    }
    /**
     * The property.
     *
     * @param string $timezone     Time zone.
     * @param string $currency     Currency.
     * @param string $country_code Country.
     *
     * @return array{op:string,entity:string,client_ref:string,depends_on:list<string>,payload:array<string,mixed>}
     */
    private static function property(string $timezone, string $currency, string $country_code): array
    {
        return self::operation('create', 'property', 'property', array(), array('name' => \__('Demo Hotel', 'amelia-stay'), 'type' => 'hotel', 'country_code' => $country_code, 'city' => \__('Demo City', 'amelia-stay'), 'address_line_1' => \__('1 Example Street', 'amelia-stay'), 'timezone' => $timezone, 'base_currency' => $currency, 'check_in_time' => '14:00', 'check_out_time' => '11:00'));
    }
    /**
     * The default policy made "free until 2 days, then the first night", and a non-refundable one.
     *
     * @return list<array{op:string,entity:string,client_ref:string,depends_on:list<string>,payload:array<string,mixed>}>
     */
    private static function policies(): array
    {
        return array(self::operation('update', 'cancellation_policy', 'policy:free_until', array('property'), array('id' => self::ref('policy:default'), 'property_id' => self::ref('property'), 'name' => \__('Free cancellation', 'amelia-stay'), 'deposit_type' => 'none', 'rules' => array(self::rule(2, 'none', '0'), self::rule(0, 'nights', '1')))), self::operation('create', 'cancellation_policy', 'policy:non_refundable', array('property'), array('property_id' => self::ref('property'), 'name' => \__('Non-refundable', 'amelia-stay'), 'deposit_type' => 'none', 'rules' => array(self::rule(0, 'full', '0')), 'make_default' => \false)));
    }
    /**
     * Three room types.
     *
     * @return list<array{op:string,entity:string,client_ref:string,depends_on:list<string>,payload:array<string,mixed>}>
     */
    private static function room_types(): array
    {
        $common = array('wifi', 'air_conditioning', 'private_bathroom', 'towels', 'linens', 'tv', 'hair_dryer');
        return array(self::room_type('type:rt_1', \__('Standard King', 'amelia-stay'), array(2, 2, 2, 0), 24, array(array('king', 1)), $common), self::room_type('type:rt_2', \__('Deluxe Double', 'amelia-stay'), array(2, 3, 2, 1), 30, array(array('double', 2)), array_merge($common, array('minibar', 'desk'))), self::room_type('type:rt_3', \__('Family Suite', 'amelia-stay'), array(4, 6, 4, 2), 46, array(array('queen', 1), array('sofa_bed', 1)), array('wifi', 'air_conditioning', 'private_bathroom', 'towels', 'linens', 'tv', 'kitchenette', 'washer', 'balcony', 'crib')));
    }
    /**
     * One room type.
     *
     * @param string                  $client_ref Ref.
     * @param string                  $name       Name.
     * @param array{int,int,int,int}  $occupancy  Base, max, adults, children.
     * @param int                     $size_sqm   Size.
     * @param list<array{string,int}> $beds      Bed type and count.
     * @param string[]                $amenities Amenity keys.
     *
     * @return array{op:string,entity:string,client_ref:string,depends_on:list<string>,payload:array<string,mixed>}
     */
    private static function room_type(string $client_ref, string $name, array $occupancy, int $size_sqm, array $beds, array $amenities): array
    {
        return self::operation('create', 'accommodation_type', $client_ref, array('property'), array('property_id' => self::ref('property'), 'name' => $name, 'base_occupancy' => $occupancy[0], 'max_occupancy' => $occupancy[1], 'max_adults' => $occupancy[2], 'max_children' => $occupancy[3], 'bed_configurations' => array(self::bed_configuration($beds)), 'size_sqm' => $size_sqm, 'amenities' => $amenities));
    }
    /**
     * Eight, six and two units: 101–108, 201–206, 301–302.
     *
     * @return list<array{op:string,entity:string,client_ref:string,depends_on:list<string>,payload:array<string,mixed>}>
     */
    private static function units(): array
    {
        $ranges = array(array(101, 108), array(201, 206), array(301, 302));
        $units = array();
        foreach (self::TYPE_REFS as $index => $type_ref) {
            $units[] = self::operation('create', 'accommodations', 'units:rt_' . ($index + 1), array($type_ref), array('property_id' => self::ref('property'), 'accommodation_type_id' => self::ref($type_ref), 'range' => array('prefix' => '', 'start' => $ranges[$index][0], 'end' => $ranges[$index][1])));
        }
        return $units;
    }
    /**
     * The base rate (weekends +20%) and a non-refundable rate 10% below it.
     *
     * @return list<array{op:string,entity:string,client_ref:string,depends_on:list<string>,payload:array<string,mixed>}>
     */
    private static function rate_plans(): array
    {
        $prices = array(9000, 12000, 18000);
        return array(self::operation('create', 'rate_plan', 'rate_plan:base', self::TYPE_REFS, array('property_id' => self::ref('property'), 'plan' => array('name' => \__('Standard rate', 'amelia-stay'), 'is_public' => \true, 'dow_adjustment' => array('monday' => 1, 'tuesday' => 1, 'wednesday' => 1, 'thursday' => 1, 'friday' => 1.2, 'saturday' => 1.2, 'sunday' => 1), 'cancellation_policy_id' => self::ref('policy:default')), 'coverage' => array('prices' => array_map(static fn(string $type_ref, int $amount): array => array('accommodation_type_id' => self::ref($type_ref), 'amount_cents' => $amount), self::TYPE_REFS, $prices)))), self::operation('create', 'rate_plan', 'rate_plan:non_refundable', array('rate_plan:base', 'policy:non_refundable'), array('property_id' => self::ref('property'), 'name' => \__('Non-refundable', 'amelia-stay'), 'parent_rate_plan_id' => self::ref('rate_plan:base'), 'derivation_type' => 'percentage', 'derivation_value' => '0.9', 'cancellation_policy_id' => self::ref('policy:non_refundable'), 'is_public' => \true)));
    }
    /**
     * A two-night minimum on every room type.
     *
     * @return list<array{op:string,entity:string,client_ref:string,depends_on:list<string>,payload:array<string,mixed>}>
     */
    private static function restrictions(): array
    {
        $restrictions = array();
        foreach (self::TYPE_REFS as $index => $type_ref) {
            $restrictions[] = self::operation('update', 'restrictions', 'restrictions:rt_' . ($index + 1), array($type_ref, 'rate_plan:base'), array('property_id' => self::ref('property'), 'accommodation_type_id' => self::ref($type_ref), 'rate_plan_id' => null, 'restrictions' => array('min_los' => 2)));
        }
        return $restrictions;
    }
    /**
     * VAT included in the price and a city tax per guest per night.
     *
     * @return list<array{op:string,entity:string,client_ref:string,depends_on:list<string>,payload:array<string,mixed>}>
     */
    private static function charges(): array
    {
        return array(self::operation('create', 'charge_rule', 'charge:ch_1', array('property'), array('property_id' => self::ref('property'), 'name' => \__('VAT', 'amelia-stay'), 'kind' => 'tax', 'charge_type' => 'percentage_of_accommodation', 'rate_percent' => '20', 'is_inclusive' => \true, 'applies_to_all_accommodation_types' => \true)), self::operation('create', 'charge_rule', 'charge:ch_2', array('property'), array('property_id' => self::ref('property'), 'name' => \__('City tax', 'amelia-stay'), 'kind' => 'tax', 'charge_type' => 'flat_per_person_per_night', 'adult_amount_cents' => 200, 'child_amount_cents' => 0, 'is_inclusive' => \false, 'applies_to_all_accommodation_types' => \true)));
    }
    /**
     * One cancellation rule row.
     *
     * @param int    $days  Days before check-in.
     * @param string $type  Penalty type.
     * @param string $value Penalty value.
     *
     * @return array{days_before_checkin:int,penalty_type:string,penalty_value:string}
     */
    private static function rule(int $days, string $type, string $value): array
    {
        return array('days_before_checkin' => $days, 'penalty_type' => $type, 'penalty_value' => $value);
    }
    /**
     * One bed configuration, named in the site's language like the manual setup names its own.
     *
     * @param list<array{string,int}> $beds Bed type and count.
     *
     * @return array{name:string,beds:list<array{type:string,count:int}>}
     */
    private static function bed_configuration(array $beds): array
    {
        $typed = array_map(static fn(array $bed): array => array('type' => $bed[0], 'count' => $bed[1]), $beds);
        return array('name' => DefaultBeds::configuration_name($typed), 'beds' => $typed);
    }
    /**
     * One operation in the platform's shape.
     *
     * @param string              $op         `create` or `update`.
     * @param string              $entity     Entity.
     * @param string              $client_ref Client ref.
     * @param string[]            $depends_on Refs applied first.
     * @param array<string,mixed> $payload    Payload.
     *
     * @return array{op:string,entity:string,client_ref:string,depends_on:list<string>,payload:array<string,mixed>}
     */
    private static function operation(string $op, string $entity, string $client_ref, array $depends_on, array $payload): array
    {
        return array('op' => $op, 'entity' => $entity, 'client_ref' => $client_ref, 'depends_on' => $depends_on, 'payload' => $payload);
    }
    /**
     * A `{ "$ref": "<client_ref>" }` placeholder the runner replaces with the created id.
     *
     * @param string $client_ref Client ref.
     *
     * @return array{'$ref':string}
     */
    private static function ref(string $client_ref): array
    {
        return array('$ref' => $client_ref);
    }
}
