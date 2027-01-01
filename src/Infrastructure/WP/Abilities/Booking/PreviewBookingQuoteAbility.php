<?php

/**
 * Ability: `ameliastay/preview-booking-quote`.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Abilities\Booking;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\Service\AdminBookingCreationService;
use AmeliaStay\Application\Booking\Service\AdminBookingStayValidator;
use AmeliaStay\Application\Mcp\Service\DefaultPropertyResolver;
use AmeliaStay\Domain\Availability\Service\AvailabilityEngineInterface;
use AmeliaStay\Domain\Availability\ValueObject\AvailabilityQuery;
use AmeliaStay\Domain\Availability\ValueObject\AvailabilityQueryContext;
use AmeliaStay\Infrastructure\WP\Abilities\AbilityCategoryRegistrar;
use AmeliaStay\Infrastructure\WP\Abilities\Support\AbilityErrorMapper;
use AmeliaStay\Infrastructure\WP\Abilities\Support\AbilityInputReader;
use AmeliaStay\Infrastructure\WP\Abilities\Support\AbstractAbility;
use AmeliaStay\Infrastructure\WP\Abilities\Support\MoneyOutputFormatter;
use AmeliaStay\Infrastructure\WP\Access\Capabilities;
use AmeliaStay\Infrastructure\WP\Rest\Booking\Preview\PricePreviewBuilder;
use DateTimeZone;
use AmeliaStayVendor\Psr\Log\LoggerInterface;
use WP_Error;
/**
 * Dry-run admin booking quote with availability verification and physical-room OOS warnings.
 */
final class PreviewBookingQuoteAbility extends AbstractAbility
{
    /**
     * @var DefaultPropertyResolver
     * @readonly
     */
    private DefaultPropertyResolver $property_resolver;
    /**
     * @var AvailabilityEngineInterface
     * @readonly
     */
    private AvailabilityEngineInterface $availability;
    /**
     * @var PricePreviewBuilder
     * @readonly
     */
    private PricePreviewBuilder $price_preview;
    /**
     * @var AdminBookingCreationService
     * @readonly
     */
    private AdminBookingCreationService $admin_creation;
    /**
     * Constructor.
     *
     * @param DefaultPropertyResolver     $property_resolver Property resolver.
     * @param AvailabilityEngineInterface $availability      Availability engine.
     * @param PricePreviewBuilder         $price_preview    Tax/fee calculator.
     * @param AdminBookingCreationService $admin_creation    Room assignment preview validator.
     * @param LoggerInterface|null        $logger            Optional logger.
     */
    public function __construct(DefaultPropertyResolver $property_resolver, AvailabilityEngineInterface $availability, PricePreviewBuilder $price_preview, AdminBookingCreationService $admin_creation, ?LoggerInterface $logger = null)
    {
        $this->property_resolver = $property_resolver;
        $this->availability = $availability;
        $this->price_preview = $price_preview;
        $this->admin_creation = $admin_creation;
        parent::__construct($logger);
    }
    /**
     * {@inheritDoc}
     */
    public function id(): string
    {
        return 'ameliastay/preview-booking-quote';
    }
    /**
     * {@inheritDoc}
     */
    protected function label(): string
    {
        return \__('Preview Booking Quote', 'amelia-stay');
    }
    /**
     * {@inheritDoc}
     */
    protected function description(): string
    {
        return \__('Previews availability, nightly breakdown, taxes, fees, total cost, and room-assignment warnings before calling ameliastay/create-booking.', 'amelia-stay');
    }
    /**
     * {@inheritDoc}
     */
    protected function category(): string
    {
        return AbilityCategoryRegistrar::BOOKINGS;
    }
    /**
     * {@inheritDoc}
     */
    protected function annotations(): array
    {
        return array('readonly' => \true, 'destructive' => \false, 'idempotent' => \true);
    }
    /**
     * {@inheritDoc}
     */
    protected function required_capabilities(): array
    {
        return array(Capabilities::MANAGE_BOOKINGS);
    }
    /**
     * {@inheritDoc}
     */
    protected function input_schema(): array
    {
        return self::object_input_schema(array('property_id' => array('type' => 'integer', 'minimum' => 1, 'description' => \__('Property ID. Optional when only one active property exists.', 'amelia-stay')), 'accommodation_type_id' => array('type' => 'integer', 'minimum' => 1, 'description' => \__('Accommodation type ID.', 'amelia-stay')), 'check_in' => array('type' => 'string', 'description' => \__('Inclusive arrival date (YYYY-MM-DD).', 'amelia-stay')), 'check_out' => array('type' => 'string', 'description' => \__('Exclusive departure date (YYYY-MM-DD).', 'amelia-stay')), 'adults' => array('type' => 'integer', 'minimum' => 1, 'default' => 2), 'children' => array('type' => 'integer', 'minimum' => 0, 'default' => 0), 'rate_plan_id' => array('type' => 'integer', 'minimum' => 1, 'description' => \__('Rate plan ID (provide rate_plan_id or nightly_rate_override_cents).', 'amelia-stay')), 'nightly_rate_override_cents' => array('type' => 'integer', 'minimum' => 1, 'description' => \__('Optional flat nightly override in cents instead of rate_plan_id.', 'amelia-stay')), 'accommodation_id' => array('type' => 'integer', 'minimum' => 1, 'description' => \__('Optional physical room ID to validate assignment.', 'amelia-stay'))), array('accommodation_type_id', 'check_in', 'check_out'));
    }
    /**
     * Execute the ability with normalized input.
     *
     * @param array<string, mixed> $input Normalized input.
     *
     * @return mixed
     */
    protected function handle(array $input)
    {
        $parsed = $this->parse_preview_input($input);
        if ($parsed instanceof WP_Error) {
            return $parsed;
        }
        (new AdminBookingStayValidator())->validate($parsed['check_in'], $parsed['check_out'], $parsed['timezone_name']);
        $warnings = $this->admin_creation->validate_preview_assignment($parsed['property_id'], $parsed['accommodation_type_id'], $parsed['accommodation_id'], $parsed['check_in'], $parsed['check_out']);
        $use_override = null !== $parsed['override_cents'];
        $avail = $this->availability->check_single(new AvailabilityQuery($parsed['property_id'], $parsed['accommodation_type_id'], $use_override ? 0 : (int) $parsed['rate_plan_id'], $parsed['check_in'], $parsed['check_out'], $parsed['adults'], $parsed['children'], new AvailabilityQueryContext(\false, null, $use_override, \true)));
        if (!$avail->is_available()) {
            return AbilityErrorMapper::invalid_field('availability', \sprintf(
                /* translators: %s: unavailability reason code. */
                \__('Selected stay is not available (%s).', 'amelia-stay'),
                (string) $avail->unavailable_reason()
            ));
        }
        $builder = $this->price_preview;
        $preview = $builder->build($parsed['property_id'], $parsed['currency'], array('rate_plan_id' => $parsed['rate_plan_id'], 'accommodation_type_id' => $parsed['accommodation_type_id'], 'check_in' => $parsed['check_in'], 'check_out' => $parsed['check_out'], 'adults' => $parsed['adults'], 'children' => $parsed['children'], 'use_override' => $use_override, 'override' => (int) $parsed['override_cents']), $avail, $warnings);
        $preview['property_id'] = $parsed['property_id'];
        $preview['total'] = MoneyOutputFormatter::format((int) $preview['total_amount_cents'], $parsed['currency']);
        return $preview;
    }
    /**
     * Parse and validate preview inputs.
     *
     * @param array<string, mixed> $input Normalized input.
     *
     * @return array<string, mixed>|WP_Error
     */
    private function parse_preview_input(array $input)
    {
        $input = AbilityInputReader::apply_defaults($input, array('adults' => 2, 'children' => 0));
        $property_id = AbilityInputReader::optional_positive_int($input, 'property_id');
        if ($property_id instanceof WP_Error) {
            return $property_id;
        }
        $type_id = AbilityInputReader::require_positive_int($input, 'accommodation_type_id');
        if ($type_id instanceof WP_Error) {
            return $type_id;
        }
        $pricing_mode = $this->parse_pricing_mode($input);
        if ($pricing_mode instanceof WP_Error) {
            return $pricing_mode;
        }
        $room_id = AbilityInputReader::optional_positive_int($input, 'accommodation_id');
        if ($room_id instanceof WP_Error) {
            return $room_id;
        }
        $dates = $this->parse_stay_dates($input);
        if ($dates instanceof WP_Error) {
            return $dates;
        }
        $property_data = $this->property_resolver->resolve($property_id)->to_api_array();
        $timezone_name = (string) ($property_data['timezone'] ?? 'UTC');
        return array('property_id' => (int) ($property_data['id'] ?? 0), 'currency' => (string) ($property_data['base_currency'] ?? $property_data['currency'] ?? 'USD'), 'timezone_name' => $timezone_name, 'accommodation_type_id' => $type_id, 'rate_plan_id' => $pricing_mode['rate_plan_id'], 'override_cents' => $pricing_mode['override_cents'], 'accommodation_id' => $room_id, 'check_in' => $dates['check_in'], 'check_out' => $dates['check_out'], 'adults' => \max(1, (int) $input['adults']), 'children' => \max(0, (int) $input['children']));
    }
    /**
     * Validate mutually exclusive `rate_plan_id` vs `nightly_rate_override_cents`.
     *
     * @param array<string, mixed> $input Normalized input.
     *
     * @return array{rate_plan_id: ?int, override_cents: ?int}|WP_Error
     */
    private function parse_pricing_mode(array $input)
    {
        $rate_plan_id = AbilityInputReader::optional_positive_int($input, 'rate_plan_id');
        if ($rate_plan_id instanceof WP_Error) {
            return $rate_plan_id;
        }
        $override_cents = AbilityInputReader::optional_positive_int($input, 'nightly_rate_override_cents');
        if ($override_cents instanceof WP_Error) {
            return $override_cents;
        }
        if ((null === $rate_plan_id) === (null === $override_cents)) {
            return AbilityErrorMapper::invalid_field('rate_plan_id', \__('Provide either "rate_plan_id" or "nightly_rate_override_cents", not both.', 'amelia-stay'));
        }
        return array('rate_plan_id' => $rate_plan_id, 'override_cents' => $override_cents);
    }
    /**
     * Parse check-in and check-out dates.
     *
     * @param array<string, mixed> $input Normalized input.
     *
     * @return array{check_in: \DateTimeImmutable, check_out: \DateTimeImmutable}|WP_Error
     */
    private function parse_stay_dates(array $input)
    {
        $utc = new DateTimeZone('UTC');
        $check_in = AbilityInputReader::require_ymd_date($input, 'check_in', $utc);
        $check_out = AbilityInputReader::require_ymd_date($input, 'check_out', $utc);
        if ($check_in instanceof WP_Error) {
            return $check_in;
        }
        if ($check_out instanceof WP_Error) {
            return $check_out;
        }
        return array('check_in' => $check_in, 'check_out' => $check_out);
    }
}
