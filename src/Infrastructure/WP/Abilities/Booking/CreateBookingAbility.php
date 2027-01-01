<?php

/**
 * Ability: `ameliastay/create-booking`.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Abilities\Booking;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\Command\AdminBookingCommand;
use AmeliaStay\Application\Booking\Command\AdminBookingMetaSection;
use AmeliaStay\Application\Booking\Command\AdminBookingStaySection;
use AmeliaStay\Application\Booking\Service\AdminBookingCreationService;
use AmeliaStay\Application\Booking\Service\CalendarBookingDetailsService;
use AmeliaStay\Application\Mcp\Service\DefaultPropertyResolver;
use AmeliaStay\Domain\Booking\ValueObject\BookingSource;
use AmeliaStay\Domain\Guest\Entity\GuestData;
use AmeliaStay\Domain\Guest\Entity\GuestExtras;
use AmeliaStay\Domain\Guest\Repository\GuestRepositoryInterface;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use AmeliaStay\Infrastructure\WP\Abilities\AbilityCategoryRegistrar;
use AmeliaStay\Infrastructure\WP\Abilities\Booking\Support\BookingAbilitySerializer;
use AmeliaStay\Infrastructure\WP\Abilities\Support\AbilityErrorMapper;
use AmeliaStay\Infrastructure\WP\Abilities\Support\AbilityInputReader;
use AmeliaStay\Infrastructure\WP\Abilities\Support\AbstractAbility;
use AmeliaStay\Infrastructure\WP\Access\Capabilities;
use DateTimeZone;
use AmeliaStayVendor\Psr\Log\LoggerInterface;
use WP_Error;
/**
 * Creates a confirmed or tentative manual admin reservation atomically.
 */
final class CreateBookingAbility extends AbstractAbility
{
    /**
     * @var DefaultPropertyResolver
     * @readonly
     */
    private DefaultPropertyResolver $property_resolver;
    /**
     * @var AdminBookingCreationService
     * @readonly
     */
    private AdminBookingCreationService $creation;
    /**
     * @var GuestRepositoryInterface
     * @readonly
     */
    private GuestRepositoryInterface $guests;
    /**
     * @var CalendarBookingDetailsService
     * @readonly
     */
    private CalendarBookingDetailsService $details;
    /**
     * Constructor.
     *
     * @param DefaultPropertyResolver       $property_resolver Property resolver.
     * @param AdminBookingCreationService   $creation          Shared admin booking creator.
     * @param GuestRepositoryInterface      $guests            Guest repository.
     * @param CalendarBookingDetailsService $details           Booking details serializer.
     * @param LoggerInterface|null          $logger            Optional logger.
     */
    public function __construct(DefaultPropertyResolver $property_resolver, AdminBookingCreationService $creation, GuestRepositoryInterface $guests, CalendarBookingDetailsService $details, ?LoggerInterface $logger = null)
    {
        $this->property_resolver = $property_resolver;
        $this->creation = $creation;
        $this->guests = $guests;
        $this->details = $details;
        parent::__construct($logger);
    }
    /**
     * {@inheritDoc}
     */
    public function id(): string
    {
        return 'ameliastay/create-booking';
    }
    /**
     * {@inheritDoc}
     */
    protected function label(): string
    {
        return \__('Create Booking', 'amelia-stay');
    }
    /**
     * {@inheritDoc}
     */
    protected function description(): string
    {
        return \__('Creates a manual reservation for an existing guest_id or inline guest details. Always preview pricing with ameliastay/preview-booking-quote and confirm dates, guest, room type, and total with the user first.', 'amelia-stay');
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
        return array('readonly' => \false, 'destructive' => \false, 'idempotent' => \false);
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
        return self::object_input_schema(array('property_id' => array('type' => 'integer', 'minimum' => 1, 'description' => \__('Property ID. Optional when only one active property exists.', 'amelia-stay')), 'accommodation_type_id' => array('type' => 'integer', 'minimum' => 1, 'description' => \__('Accommodation type ID.', 'amelia-stay')), 'check_in' => array('type' => 'string', 'description' => \__('Inclusive arrival date (YYYY-MM-DD).', 'amelia-stay')), 'check_out' => array('type' => 'string', 'description' => \__('Exclusive departure date (YYYY-MM-DD).', 'amelia-stay')), 'adults' => array('type' => 'integer', 'minimum' => 1, 'default' => 2), 'children' => array('type' => 'integer', 'minimum' => 0, 'default' => 0), 'rate_plan_id' => array('type' => 'integer', 'minimum' => 1, 'description' => \__('Rate plan ID (provide rate_plan_id or nightly_rate_override_cents).', 'amelia-stay')), 'nightly_rate_override_cents' => array('type' => 'integer', 'minimum' => 1, 'description' => \__('Optional flat nightly override in cents instead of rate_plan_id.', 'amelia-stay')), 'accommodation_id' => array('type' => 'integer', 'minimum' => 1, 'description' => \__('Optional physical room ID to assign.', 'amelia-stay')), 'guest_id' => array('type' => 'integer', 'minimum' => 1, 'description' => \__('Existing portfolio guest ID (provide guest_id or first_name + last_name + email).', 'amelia-stay')), 'first_name' => array('type' => 'string'), 'last_name' => array('type' => 'string'), 'email' => array('type' => 'string'), 'phone' => array('type' => 'string'), 'source' => array('type' => 'string', 'enum' => array('manual', 'phone'), 'default' => 'manual'), 'special_requests' => array('type' => 'string'), 'admin_notes' => array('type' => 'string')), array('accommodation_type_id', 'check_in', 'check_out'));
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
        $command = $this->build_command($input);
        if ($command instanceof WP_Error) {
            return $command;
        }
        $booking = $this->creation->create($command, \get_current_user_id());
        try {
            $warnings = $this->creation->assignment_warnings($booking);
        } catch (\Throwable $exception) {
            $warnings = array(array('code' => 'ameliastay_booking_enrichment_degraded', 'message' => \__('Reservation was saved, but room assignment advisories could not be loaded.', 'amelia-stay')));
        }
        try {
            $detail = BookingAbilitySerializer::booking_detail($booking, $this->details);
        } catch (\Throwable $exception) {
            $detail = BookingAbilitySerializer::booking_detail($booking, null);
            $warnings[] = array('code' => 'ameliastay_booking_enrichment_degraded', 'message' => \__('Reservation was saved, but enriched booking details could not be loaded.', 'amelia-stay'));
        }
        return array('booking' => $detail, 'warnings' => $warnings);
    }
    /**
     * Validate input and construct an {@see AdminBookingCommand}.
     *
     * @param array<string, mixed> $input Normalized input.
     * @return \AmeliaStay\Application\Booking\Command\AdminBookingCommand|\WP_Error
     */
    private function build_command(array $input)
    {
        $input = AbilityInputReader::apply_defaults($input, array('adults' => 2, 'children' => 0, 'source' => 'manual'));
        $property_id = AbilityInputReader::optional_positive_int($input, 'property_id');
        if ($property_id instanceof WP_Error) {
            return $property_id;
        }
        $stay = $this->parse_stay_section($input, $property_id, $currency);
        if ($stay instanceof WP_Error) {
            return $stay;
        }
        $guest = $this->resolve_guest_section($input);
        if ($guest instanceof WP_Error) {
            return $guest;
        }
        $source_str = AbilityInputReader::optional_string($input, 'source') ?? 'manual';
        $source = 'phone' === $source_str ? BookingSource::Phone() : BookingSource::Manual();
        return new AdminBookingCommand($stay, $guest['guest_data'], new AdminBookingMetaSection($source, $currency, AbilityInputReader::optional_string($input, 'special_requests'), AbilityInputReader::optional_string($input, 'admin_notes'), 'unpaid'), 'confirmed', null, $guest['guest_id']);
    }
    /**
     * Build {@see AdminBookingStaySection} and populate `$currency`.
     *
     * @param array<string, mixed> $input       Normalized input.
     * @param int|null             $property_id Optional explicit property ID.
     * @param string|null          $currency    Output currency code.
     * @return \AmeliaStay\Application\Booking\Command\AdminBookingStaySection|\WP_Error
     */
    private function parse_stay_section(array $input, ?int $property_id, ?string &$currency)
    {
        $type_id = AbilityInputReader::require_positive_int($input, 'accommodation_type_id');
        if ($type_id instanceof WP_Error) {
            return $type_id;
        }
        $rate_plan_id = AbilityInputReader::optional_positive_int($input, 'rate_plan_id');
        if ($rate_plan_id instanceof WP_Error) {
            return $rate_plan_id;
        }
        $override = AbilityInputReader::optional_positive_int($input, 'nightly_rate_override_cents');
        if ($override instanceof WP_Error) {
            return $override;
        }
        $room_id = AbilityInputReader::optional_positive_int($input, 'accommodation_id');
        if ($room_id instanceof WP_Error) {
            return $room_id;
        }
        $utc = new DateTimeZone('UTC');
        $check_in = AbilityInputReader::require_ymd_date($input, 'check_in', $utc);
        $check_out = AbilityInputReader::require_ymd_date($input, 'check_out', $utc);
        if ($check_in instanceof WP_Error) {
            return $check_in;
        }
        if ($check_out instanceof WP_Error) {
            return $check_out;
        }
        $property_data = $this->property_resolver->resolve($property_id)->to_api_array();
        $currency = (string) ($property_data['base_currency'] ?? $property_data['currency'] ?? 'USD');
        return new AdminBookingStaySection((int) ($property_data['id'] ?? 0), $type_id, $check_in, $check_out, \max(1, (int) $input['adults']), \max(0, (int) $input['children']), $rate_plan_id, $override, $room_id);
    }
    /**
     * Resolve existing guest by `guest_id` or build inline `GuestData`.
     *
     * @param array<string, mixed> $input Normalized input.
     *
     * @return array{guest_id: ?int, guest_data: GuestData}|WP_Error
     */
    private function resolve_guest_section(array $input)
    {
        $guest_id = AbilityInputReader::optional_positive_int($input, 'guest_id');
        if ($guest_id instanceof WP_Error) {
            return $guest_id;
        }
        if (null !== $guest_id) {
            $existing = $this->guests->find_by_id(new EntityId($guest_id));
            if (null === $existing) {
                return AbilityErrorMapper::invalid_field('guest_id', \__('Guest not found.', 'amelia-stay'));
            }
            return array('guest_id' => $guest_id, 'guest_data' => new GuestData($existing->get_name()->get_first_name(), $existing->get_name()->get_last_name(), $existing->get_email()->get_value(), new GuestExtras($existing->get_phone())));
        }
        $first = AbilityInputReader::require_non_empty_string($input, 'first_name');
        if ($first instanceof WP_Error) {
            return $first;
        }
        $last = AbilityInputReader::require_non_empty_string($input, 'last_name');
        if ($last instanceof WP_Error) {
            return $last;
        }
        $email_raw = AbilityInputReader::require_non_empty_string($input, 'email');
        if ($email_raw instanceof WP_Error) {
            return $email_raw;
        }
        $email = \sanitize_email($email_raw);
        if ('' === $email) {
            return AbilityErrorMapper::invalid_field('email', \__('A valid email address is required.', 'amelia-stay'));
        }
        return array('guest_id' => null, 'guest_data' => new GuestData($first, $last, $email, new GuestExtras(AbilityInputReader::optional_string($input, 'phone'))));
    }
}
