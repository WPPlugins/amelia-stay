<?php

/**
 * Manual setup plan builder.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\AiSetup\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\DomainException;
use AmeliaStay\Domain\Finance\Service\CancellationPolicyPresets;
use AmeliaStay\Domain\Property\Service\PropertyValidation;
use AmeliaStay\Domain\Property\ValueObject\PropertyType;
use AmeliaStay\Domain\Shared\ValueObject\CurrencyCode;
use AmeliaStay\Domain\Shared\ValueObject\Money;
use AmeliaStay\Domain\Shared\ValueObject\Timezone;
/**
 * Turns the "Set up manually" form into the same apply operations the AI plan carries
 * (melograno-ai `adapter-ameliastay/src/apply-plan.ts`, the subset the form has), so both paths run
 * through one runner and one executor.
 *
 * The form is one property, its room types (each with a unit count and a nightly price), a
 * cancellation preset and an optional tax added on top of the accommodation (the tax shape of the
 * AI setup). Everything else is a default: beds sleeping the room's maximum guests (a double for
 * each two, a single for one left over), units numbered from 101
 * with each further type on the next hundred, a "Standard rate" plan pricing every type. The
 * `flexible` preset is the property's default free-cancellation policy; `moderate` and `strict`
 * create a policy and make it the default. A vacation rental is one unit per type, whatever the
 * form says. The price symbol comes from the currency.
 *
 * Every field is checked before anything is built, with the validators the executor's services
 * use, so an operation after `create property` cannot fail on a value the form let through.
 */
final class ManualSetupPlanBuilder
{
    /** Error code of the validation exception. */
    public const ERROR_INVALID_FIELD = 'ameliastay_setup_invalid_field';
    /** Most room types one setup takes (the platform's `MAX_ROOM_TYPES`). */
    public const MAX_ROOM_TYPES = 20;
    /** Room type and charge refs, as the adapter numbers them: `type:rt_1`, `units:rt_1`, `charge:ch_1`. */
    private const TYPE_REF = 'type:rt_';
    private const UNITS_REF = 'units:rt_';
    private const TAX_REF = 'charge:ch_1';
    private const POLICY_REF = 'policy:preset';
    private const DEFAULT_CHECK_IN = '15:00';
    private const DEFAULT_CHECK_OUT = '11:00';
    private const UNITS_START = 101;
    private const MAX_GUESTS = 20;
    private const MAX_UNITS = 500;
    /**
     * Build the apply operations for a sanitized form.
     *
     * @param array<string,mixed> $form `{property, room_types, tax?}` as the REST contract sends it.
     *
     * @return list<array{op:string,entity:string,client_ref:string,depends_on:list<string>,payload:array<string,mixed>}>
     *
     * @throws DomainException When a field is missing or invalid; `data.fields` maps each form path
     *                         (`property.check_in`, `room_types.0.price`) to its message and
     *                         `data.field` names the first.
     */
    public function build(array $form): array
    {
        // A missing section reads as empty: each of its fields then reports itself as required.
        $form += array('property' => array(), 'room_types' => array(), 'tax' => null, 'policy' => null);
        $errors = array();
        $property = $this->property((array) $form['property'], $errors);
        $rooms = $this->room_types($form['room_types'], PropertyType::VacationRental()->value === $property['type'], $errors);
        $tax = $this->tax($form['tax'], $errors);
        $policy = self::policy($form['policy'], $errors);
        if (array() !== $errors) {
            $exception = new DomainException(\__('Please correct the highlighted fields.', 'amelia-stay'), self::ERROR_INVALID_FIELD, 422, array('field' => (string) array_key_first($errors), 'fields' => $errors));
            throw $exception;
        }
        return $this->operations($property, $rooms, $tax, $policy);
    }
    /**
     * The cancellation preset: absent or blank is `flexible`.
     *
     * @param mixed                $input  Preset.
     * @param array<string,string> $errors Field errors, by path.
     */
    private static function policy($input, array &$errors): string
    {
        if (null === $input || '' === $input) {
            return CancellationPolicyPresets::FLEXIBLE;
        }
        if (!CancellationPolicyPresets::is_preset($input)) {
            $errors['policy'] = \__('Choose a cancellation policy.', 'amelia-stay');
            return CancellationPolicyPresets::FLEXIBLE;
        }
        return (string) $input;
    }
    /**
     * Property fields, validated and keyed as the `create property` payload.
     *
     * @param array<string,mixed>  $input  Property section.
     * @param array<string,string> $errors Field errors, by path.
     *
     * @return array<string,string>
     */
    private function property(array $input, array &$errors): array
    {
        // Not asked by the wizard: absent or left blank, they are the plugin's default hours.
        $input = \AmeliaStay\Application\AiSetup\Service\ManualSetupFieldReader::with_defaults($input, array('check_in' => self::DEFAULT_CHECK_IN, 'check_out' => self::DEFAULT_CHECK_OUT));
        return array('name' => \AmeliaStay\Application\AiSetup\Service\ManualSetupFieldReader::text($input, 'property.name', $errors), 'type' => \AmeliaStay\Application\AiSetup\Service\ManualSetupFieldReader::parsed($input, 'property.type', $errors, static fn(string $value): string => PropertyType::from_string($value)->value, \__('Choose a property type.', 'amelia-stay')), 'country_code' => \AmeliaStay\Application\AiSetup\Service\ManualSetupFieldReader::parsed($input, 'property.country_code', $errors, array(PropertyValidation::class, 'assert_country_code'), \__('Enter a two-letter country code.', 'amelia-stay')), 'city' => \AmeliaStay\Application\AiSetup\Service\ManualSetupFieldReader::optional_text($input, 'property.city', $errors), 'address_line_1' => \AmeliaStay\Application\AiSetup\Service\ManualSetupFieldReader::optional_text($input, 'property.address', $errors), 'timezone' => \AmeliaStay\Application\AiSetup\Service\ManualSetupFieldReader::parsed($input, 'property.timezone', $errors, static fn(string $value): string => (new Timezone($value))->value(), \__('Choose a valid time zone.', 'amelia-stay')), 'base_currency' => \AmeliaStay\Application\AiSetup\Service\ManualSetupFieldReader::parsed($input, 'property.currency', $errors, static fn(string $value): string => (new CurrencyCode($value))->value(), \__('Choose a supported currency.', 'amelia-stay')), 'check_in_time' => \AmeliaStay\Application\AiSetup\Service\ManualSetupFieldReader::parsed($input, 'property.check_in', $errors, array(PropertyValidation::class, 'assert_check_in_time'), \__('Use the HH:MM format.', 'amelia-stay')), 'check_out_time' => \AmeliaStay\Application\AiSetup\Service\ManualSetupFieldReader::parsed($input, 'property.check_out', $errors, array(PropertyValidation::class, 'assert_check_out_time'), \__('Use the HH:MM format.', 'amelia-stay')), 'notification_email' => \AmeliaStay\Application\AiSetup\Service\ManualSetupFieldReader::email($input, 'property.notification_email', $errors));
    }
    /**
     * The room types, in the form's order. No room type at all reads as one empty row, so each of
     * its fields reports itself as required.
     *
     * @param mixed                $input       Room types section.
     * @param bool                 $single_unit Whether every type is one unit (a vacation rental).
     * @param array<string,string> $errors      Field errors, by path.
     *
     * @return list<array{name:string,max_occupancy:int,base_occupancy:int,units:int,amount_cents:int}>
     */
    private function room_types($input, bool $single_unit, array &$errors): array
    {
        $rows = is_array($input) && array() !== $input ? array_values($input) : array(array());
        if (count($rows) > self::MAX_ROOM_TYPES) {
            /* translators: %d: maximum number of accommodation types */
            $errors['room_types'] = sprintf(\__('You can add up to %d accommodation types here. Add the others later in Property.', 'amelia-stay'), self::MAX_ROOM_TYPES);
            return array();
        }
        $rooms = array();
        $names = array();
        foreach ($rows as $index => $row) {
            $path = 'room_types.' . $index . '.';
            $room = $this->room_type(is_array($row) ? $row : array(), $path, $single_unit, $errors);
            $name = mb_strtolower($room['name'], 'UTF-8');
            // A second type with a name already used is the one reported, like the AI setup does.
            if ('' !== $name && isset($names[$name]) && !isset($errors[$path . 'name'])) {
                $errors[$path . 'name'] = \__('Another room type has this name.', 'amelia-stay');
            }
            $names[$name] = \true;
            $rooms[] = $room;
        }
        return $rooms;
    }
    /**
     * How many accommodations of a type to create; the setup creates at most {@see self::MAX_UNITS}.
     *
     * @param array<string,mixed>  $input  Room type.
     * @param string               $field  Its form path.
     * @param array<string,string> $errors Field errors, by path.
     */
    private static function units(array $input, string $field, array &$errors): int
    {
        $units = \AmeliaStay\Application\AiSetup\Service\ManualSetupFieldReader::integer($input, $field, self::MAX_UNITS, $errors);
        if (0 === $units) {
            /* translators: 1: minimum, 2: maximum number of accommodations */
            $errors[$field] = sprintf(\__('Enter a whole number from %1$d to %2$d. You can add more accommodations later in Property.', 'amelia-stay'), 1, self::MAX_UNITS);
        }
        return $units;
    }
    /**
     * One room type's fields.
     *
     * @param array<string,mixed>  $input       Room type.
     * @param string               $path        Its form path with the trailing dot (`room_types.0.`).
     * @param bool                 $single_unit Whether the type is one unit whatever the form says.
     * @param array<string,string> $errors      Field errors, by path.
     *
     * @return array{name:string,max_occupancy:int,base_occupancy:int,units:int,amount_cents:int}
     */
    private function room_type(array $input, string $path, bool $single_unit, array &$errors): array
    {
        $name = \AmeliaStay\Application\AiSetup\Service\ManualSetupFieldReader::text($input, $path . 'name', $errors);
        $max = \AmeliaStay\Application\AiSetup\Service\ManualSetupFieldReader::integer($input, $path . 'max_occupancy', self::MAX_GUESTS, $errors);
        $room = array('name' => $name, 'max_occupancy' => $max, 'base_occupancy' => self::base_occupancy($input, $path, $max, $errors), 'units' => $single_unit ? 1 : self::units($input, $path . 'units', $errors), 'amount_cents' => 0);
        // Major units, × 100 for every currency like the plugin's Money; checked after rounding.
        $amount = \AmeliaStay\Application\AiSetup\Service\ManualSetupFieldReader::raw($input, $path . 'price');
        $cents = is_numeric($amount) ? round((float) $amount * 100) : 0.0;
        if ($cents < 1 || $cents > Money::MAX_CENTS) {
            $errors[$path . 'price'] = \__('Enter a price greater than 0.', 'amelia-stay');
            return $room;
        }
        $room['amount_cents'] = (int) $cents;
        return $room;
    }
    /**
     * The guests the base price is for: two (or fewer when the room holds fewer) unless the form
     * says, never more than the room holds.
     *
     * @param array<string,mixed>  $input  Room type.
     * @param string               $path   Its form path with the trailing dot.
     * @param int                  $max    Maximum occupancy (0 when invalid).
     * @param array<string,string> $errors Field errors, by path.
     */
    private static function base_occupancy(array $input, string $path, int $max, array &$errors): int
    {
        $value = \AmeliaStay\Application\AiSetup\Service\ManualSetupFieldReader::raw($input, $path . 'base_occupancy');
        if (null === $value || '' === $value) {
            return min(2, max(1, $max));
        }
        $base = \AmeliaStay\Application\AiSetup\Service\ManualSetupFieldReader::integer($input, $path . 'base_occupancy', self::MAX_GUESTS, $errors);
        if ($base > $max && $max > 0) {
            $errors[$path . 'base_occupancy'] = \__('The base occupancy cannot exceed the maximum.', 'amelia-stay');
        }
        return $base;
    }
    /**
     * The optional tax: absent, null or left empty (every field blank) means none.
     *
     * @param mixed                $input  Tax section.
     * @param array<string,string> $errors Field errors, by path.
     *
     * @return array{name:string,rate_percent:float}|null
     */
    private function tax($input, array &$errors): ?array
    {
        if (!is_array($input) || \AmeliaStay\Application\AiSetup\Service\ManualSetupFieldReader::is_blank($input)) {
            return null;
        }
        $name = \AmeliaStay\Application\AiSetup\Service\ManualSetupFieldReader::text($input, 'tax.name', $errors);
        $value = \AmeliaStay\Application\AiSetup\Service\ManualSetupFieldReader::raw($input, 'tax.rate_percent');
        $rate = is_numeric($value) ? round((float) $value, 4) : 0.0;
        // The plugin's percentage charges need 0 < rate <= 100 (`ChargeRuleRateValidator`).
        if ($rate <= 0 || $rate > 100) {
            $errors['tax.rate_percent'] = \__('Enter a rate greater than 0 and at most 100.', 'amelia-stay');
        }
        return array('name' => $name, 'rate_percent' => $rate);
    }
    /**
     * The operations, in the adapter's order: property, the cancellation policy (`moderate` and
     * `strict` only; `flexible` is the property's default), every room type, their units, the base
     * rate plan, tax, settings.
     *
     * Units are numbered like the adapter's (`nextUnitStart` in draft.ts): the first type from 101,
     * each further one from the hundred after the last number used (101–108, then 201…).
     *
     * @param array<string,string>                                                                     $property Property payload.
     * @param list<array{name:string,max_occupancy:int,base_occupancy:int,units:int,amount_cents:int}> $rooms    Room types.
     * @param array{name:string,rate_percent:float}|null                                               $tax      Tax.
     * @param string                                                                                   $policy   Cancellation preset.
     *
     * @return list<array{op:string,entity:string,client_ref:string,depends_on:list<string>,payload:array<string,mixed>}>
     */
    private function operations(array $property, array $rooms, ?array $tax, string $policy): array
    {
        $types = array();
        $units = array();
        $prices = array();
        $start = self::UNITS_START;
        $email = $property['notification_email'];
        unset($property['notification_email']);
        foreach ($rooms as $index => $room) {
            $type_ref = self::TYPE_REF . ($index + 1);
            $end = $start + $room['units'] - 1;
            $types[] = self::operation('create', 'accommodation_type', $type_ref, array('property'), self::accommodation_type($room));
            $units[] = self::operation('create', 'accommodations', self::UNITS_REF . ($index + 1), array($type_ref), array('property_id' => self::ref('property'), 'accommodation_type_id' => self::ref($type_ref), 'range' => array('prefix' => '', 'start' => $start, 'end' => $end)));
            $prices[] = array('accommodation_type_id' => self::ref($type_ref), 'amount_cents' => $room['amount_cents']);
            $start = (intdiv($end, 100) + 1) * 100 + 1;
        }
        $is_default = CancellationPolicyPresets::FLEXIBLE === $policy;
        $policy_ref = $is_default ? 'policy:default' : self::POLICY_REF;
        $policies = $is_default ? array() : array(self::operation('create', 'cancellation_policy', self::POLICY_REF, array('property'), self::cancellation_policy($policy)));
        $plan_deps = array_merge(array_column($types, 'client_ref'), $is_default ? array() : array(self::POLICY_REF));
        $operations = array_merge(array(self::operation('create', 'property', 'property', array(), $property)), $policies, $types, $units, array(self::operation('create', 'rate_plan', 'rate_plan:base', $plan_deps, self::rate_plan($prices, $policy_ref))));
        if (null !== $tax) {
            $operations[] = self::operation('create', 'charge_rule', self::TAX_REF, array('property'), self::charge_rule($tax));
        }
        $settings = array('sender_name' => $property['name']);
        if ('' !== $email) {
            $settings['admin_notify_email'] = $email;
        }
        $operations[] = self::operation('update', 'settings', 'settings', array(), $settings);
        return $operations;
    }
    /**
     * The `create accommodation_type` payload with the adapter's defaults.
     *
     * @param array{name:string,max_occupancy:int,base_occupancy:int,units:int,amount_cents:int} $room Room type.
     *
     * @return array<string,mixed>
     */
    private static function accommodation_type(array $room): array
    {
        $beds = \AmeliaStay\Application\AiSetup\Service\DefaultBeds::for_guests($room['max_occupancy']);
        return array('property_id' => self::ref('property'), 'name' => $room['name'], 'base_occupancy' => $room['base_occupancy'], 'max_occupancy' => $room['max_occupancy'], 'max_adults' => $room['max_occupancy'], 'max_children' => 0, 'bed_configurations' => array(array('name' => \AmeliaStay\Application\AiSetup\Service\DefaultBeds::configuration_name($beds), 'beds' => $beds)), 'amenities' => array());
    }
    /**
     * The `create cancellation_policy` payload of a preset, made the property's default.
     *
     * @param string $preset Preset (`moderate` or `strict`).
     *
     * @return array<string,mixed>
     */
    private static function cancellation_policy(string $preset): array
    {
        return array('property_id' => self::ref('property'), 'name' => self::policy_name($preset), 'rules' => CancellationPolicyPresets::rules($preset), 'make_default' => \true);
    }
    /**
     * A preset's name in the site's language.
     *
     * @param string $preset Preset.
     */
    public static function policy_name(string $preset): string
    {
        switch ($preset) {
            case CancellationPolicyPresets::MODERATE:
                return \__('Moderate', 'amelia-stay');
            case CancellationPolicyPresets::STRICT:
                return \__('Strict', 'amelia-stay');
            default:
                return \__('Flexible', 'amelia-stay');
        }
    }
    /**
     * The base rate plan: each room type's price, the same every night, with the given policy.
     *
     * @param list<array<string,mixed>> $prices     Nightly price per room type: its `$ref` and `amount_cents`.
     * @param string                    $policy_ref Client ref of the policy the plan uses.
     *
     * @return array<string,mixed>
     */
    private static function rate_plan(array $prices, string $policy_ref): array
    {
        return array('property_id' => self::ref('property'), 'plan' => array('name' => \__('Standard rate', 'amelia-stay'), 'is_public' => \true, 'dow_adjustment' => null, 'cancellation_policy_id' => self::ref($policy_ref)), 'coverage' => array('prices' => $prices));
    }
    /**
     * A tax on top of the accommodation price (the tax shape of the AI setup).
     *
     * @param array{name:string,rate_percent:float} $tax Tax.
     *
     * @return array<string,mixed>
     */
    private static function charge_rule(array $tax): array
    {
        return array(
            'property_id' => self::ref('property'),
            'name' => $tax['name'],
            'kind' => 'tax',
            'charge_type' => 'percentage_of_accommodation',
            // A decimal string, the way the plugin stores it: "20", "7.5".
            'rate_percent' => rtrim(rtrim(number_format($tax['rate_percent'], 4, '.', ''), '0'), '.'),
            'is_inclusive' => \false,
            'applies_to_all_accommodation_types' => \true,
        );
    }
    /**
     * One operation in the platform's shape.
     *
     * @param string              $op         `create` or `update`.
     * @param string              $entity     Entity.
     * @param string              $client_ref Client ref.
     * @param string[]            $depends_on Refs that must be applied first.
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
