<?php

/**
 * Ability: `ameliastay/check-in-booking`.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Abilities\Booking;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\Service\BookingStatusTransitionService;
use AmeliaStay\Domain\Booking\Repository\BookingRepositoryInterface;
use AmeliaStay\Infrastructure\WP\Abilities\AbilityCategoryRegistrar;
use AmeliaStay\Infrastructure\WP\Abilities\Booking\Support\BookingAbilitySerializer;
use AmeliaStay\Infrastructure\WP\Abilities\Support\AbilityInputReader;
use AmeliaStay\Infrastructure\WP\Abilities\Support\AbstractAbility;
use AmeliaStay\Infrastructure\WP\Access\Capabilities;
use AmeliaStayVendor\Psr\Log\LoggerInterface;
use WP_Error;
/**
 * Transitions a confirmed booking to `checked_in`.
 */
final class CheckInBookingAbility extends AbstractAbility
{
    /**
     * @var BookingRepositoryInterface
     * @readonly
     */
    private BookingRepositoryInterface $bookings;
    /**
     * @var BookingStatusTransitionService
     * @readonly
     */
    private BookingStatusTransitionService $transitions;
    /**
     * Constructor.
     *
     * @param BookingRepositoryInterface     $bookings    Bookings repository.
     * @param BookingStatusTransitionService $transitions Status transition service.
     * @param LoggerInterface|null           $logger      Optional logger.
     */
    public function __construct(BookingRepositoryInterface $bookings, BookingStatusTransitionService $transitions, ?LoggerInterface $logger = null)
    {
        $this->bookings = $bookings;
        $this->transitions = $transitions;
        parent::__construct($logger);
    }
    /**
     * {@inheritDoc}
     */
    public function id(): string
    {
        return 'ameliastay/check-in-booking';
    }
    /**
     * {@inheritDoc}
     */
    protected function label(): string
    {
        return \__('Check In Booking', 'amelia-stay');
    }
    /**
     * {@inheritDoc}
     */
    protected function description(): string
    {
        return \__('Records guest arrival and transitions a confirmed booking to checked_in.', 'amelia-stay');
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
        return self::object_input_schema(array('booking_id' => array('type' => 'integer', 'minimum' => 1, 'description' => \__('Booking primary key ID.', 'amelia-stay')), 'property_id' => array('type' => 'integer', 'minimum' => 1, 'description' => \__('Optional property ID scope guard.', 'amelia-stay')), 'warnings_confirmed' => array('type' => 'boolean', 'default' => \false, 'description' => \__('Set true only after staff acknowledges non-blocking check-in warnings.', 'amelia-stay'))), array('booking_id'));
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
        $input = AbilityInputReader::apply_defaults($input, array('warnings_confirmed' => \false));
        $booking_id = AbilityInputReader::require_positive_int($input, 'booking_id');
        if ($booking_id instanceof WP_Error) {
            return $booking_id;
        }
        $property_id = AbilityInputReader::optional_positive_int($input, 'property_id');
        if ($property_id instanceof WP_Error) {
            return $property_id;
        }
        $scoped = BookingAbilitySerializer::load_scoped_booking($this->bookings, $booking_id, null, $property_id);
        $updated = $this->transitions->check_in($booking_id, $scoped->property_id, \get_current_user_id(), (bool) $input['warnings_confirmed']);
        return array('booking' => BookingAbilitySerializer::booking_detail($updated));
    }
}
