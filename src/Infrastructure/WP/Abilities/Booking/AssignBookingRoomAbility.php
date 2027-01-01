<?php

/**
 * Ability: `ameliastay/assign-booking-room`.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Abilities\Booking;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\Service\BookingAssignmentService;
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
 * Assigns or unassigns a physical accommodation room on a booking.
 */
final class AssignBookingRoomAbility extends AbstractAbility
{
    /**
     * @var BookingRepositoryInterface
     * @readonly
     */
    private BookingRepositoryInterface $bookings;
    /**
     * @var BookingAssignmentService
     * @readonly
     */
    private BookingAssignmentService $assignment;
    /**
     * Constructor.
     *
     * @param BookingRepositoryInterface $bookings   Bookings repository.
     * @param BookingAssignmentService   $assignment Room assignment service.
     * @param LoggerInterface|null       $logger     Optional logger.
     */
    public function __construct(BookingRepositoryInterface $bookings, BookingAssignmentService $assignment, ?LoggerInterface $logger = null)
    {
        $this->bookings = $bookings;
        $this->assignment = $assignment;
        parent::__construct($logger);
    }
    /**
     * {@inheritDoc}
     */
    public function id(): string
    {
        return 'ameliastay/assign-booking-room';
    }
    /**
     * {@inheritDoc}
     */
    protected function label(): string
    {
        return \__('Assign Booking Room', 'amelia-stay');
    }
    /**
     * {@inheritDoc}
     */
    protected function description(): string
    {
        return \__('Assigns a physical accommodation_id to a booking, or passes unassign=true to move the booking back to the unassigned lane.', 'amelia-stay');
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
        return array('readonly' => \false, 'destructive' => \false, 'idempotent' => \true);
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
        return self::object_input_schema(array('booking_id' => array('type' => 'integer', 'minimum' => 1, 'description' => \__('Booking primary key ID.', 'amelia-stay')), 'property_id' => array('type' => 'integer', 'minimum' => 1, 'description' => \__('Optional property ID scope guard.', 'amelia-stay')), 'accommodation_id' => array('type' => 'integer', 'minimum' => 1, 'description' => \__('Physical room ID to assign (omit when unassign=true).', 'amelia-stay')), 'unassign' => array('type' => 'boolean', 'default' => \false, 'description' => \__('Set true to remove the current room assignment.', 'amelia-stay'))), array('booking_id'));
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
        $input = AbilityInputReader::apply_defaults($input, array('unassign' => \false));
        $booking_id = AbilityInputReader::require_positive_int($input, 'booking_id');
        if ($booking_id instanceof WP_Error) {
            return $booking_id;
        }
        $property_id = AbilityInputReader::optional_positive_int($input, 'property_id');
        if ($property_id instanceof WP_Error) {
            return $property_id;
        }
        $unassign = (bool) $input['unassign'];
        $room_id = null;
        if (!$unassign) {
            $room_id = AbilityInputReader::require_positive_int($input, 'accommodation_id');
            if ($room_id instanceof WP_Error) {
                return AbilityErrorMapper::missing_field('accommodation_id', \__('Provide accommodation_id to assign a room, or set unassign=true.', 'amelia-stay'));
            }
        }
        $scoped = BookingAbilitySerializer::load_scoped_booking($this->bookings, $booking_id, null, $property_id);
        $result = $this->assignment->assign($scoped->property_id, $booking_id, $room_id, \get_current_user_id());
        return array('booking' => BookingAbilitySerializer::booking_detail($result->booking), 'warnings' => $result->warnings, 'changed' => $result->changed);
    }
}
