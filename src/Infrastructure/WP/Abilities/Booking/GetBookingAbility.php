<?php

/**
 * Ability: `ameliastay/get-booking`.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Abilities\Booking;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\Service\CalendarBookingDetailsService;
use AmeliaStay\Domain\Booking\Repository\BookingRepositoryInterface;
use AmeliaStay\Infrastructure\WP\Abilities\AbilityCategoryRegistrar;
use AmeliaStay\Infrastructure\WP\Abilities\Booking\Support\BookingAbilitySerializer;
use AmeliaStay\Infrastructure\WP\Abilities\Support\AbilityErrorMapper;
use AmeliaStay\Infrastructure\WP\Abilities\Support\AbilityInputReader;
use AmeliaStay\Infrastructure\WP\Abilities\Support\AbstractAbility;
use AmeliaStay\Infrastructure\WP\Access\Capabilities;
use AmeliaStayVendor\Psr\Log\LoggerInterface;
use WP_Error;
/**
 * Loads full booking details, guest info, room assignment, payment summary, and allowed actions.
 */
final class GetBookingAbility extends AbstractAbility
{
    /**
     * @var BookingRepositoryInterface
     * @readonly
     */
    private BookingRepositoryInterface $bookings;
    /**
     * @var CalendarBookingDetailsService
     * @readonly
     */
    private CalendarBookingDetailsService $details;
    /**
     * Constructor.
     *
     * @param BookingRepositoryInterface    $bookings Booking repository.
     * @param CalendarBookingDetailsService $details  Shared booking details service.
     * @param LoggerInterface|null          $logger   Optional logger.
     */
    public function __construct(BookingRepositoryInterface $bookings, CalendarBookingDetailsService $details, ?LoggerInterface $logger = null)
    {
        $this->bookings = $bookings;
        $this->details = $details;
        parent::__construct($logger);
    }
    /**
     * {@inheritDoc}
     */
    public function id(): string
    {
        return 'ameliastay/get-booking';
    }
    /**
     * {@inheritDoc}
     */
    protected function label(): string
    {
        return \__('Get Booking Details', 'amelia-stay');
    }
    /**
     * {@inheritDoc}
     */
    protected function description(): string
    {
        return \__('Returns full reservation details by booking_id or booking_number (e.g. AS-20261210-001), including guest profile, room assignment, payment/deposit balance, and allowed lifecycle actions.', 'amelia-stay');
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
        return self::object_input_schema(array('booking_id' => array('type' => 'integer', 'minimum' => 1, 'description' => \__('Booking primary key ID (provide booking_id or booking_number).', 'amelia-stay')), 'booking_number' => array('type' => 'string', 'description' => \__('Booking reference number, e.g. AS-20261210-001 (provide booking_id or booking_number).', 'amelia-stay')), 'property_id' => array('type' => 'integer', 'minimum' => 1, 'description' => \__('Optional property ID scope check.', 'amelia-stay'))));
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
        $booking_id = AbilityInputReader::optional_positive_int($input, 'booking_id');
        if ($booking_id instanceof WP_Error) {
            return $booking_id;
        }
        $property_id = AbilityInputReader::optional_positive_int($input, 'property_id');
        if ($property_id instanceof WP_Error) {
            return $property_id;
        }
        $booking_number = AbilityInputReader::optional_string($input, 'booking_number');
        if (null === $booking_id && null === $booking_number) {
            return AbilityErrorMapper::missing_field('booking_id', \__('Provide either "booking_id" or "booking_number".', 'amelia-stay'));
        }
        $booking = BookingAbilitySerializer::load_scoped_booking($this->bookings, $booking_id, $booking_number, $property_id);
        return array('booking' => BookingAbilitySerializer::booking_detail($booking, $this->details));
    }
}
