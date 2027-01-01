<?php

/**
 * Optional check-in document.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Rest\Booking\Support;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Guest\Service\GuestIdDocumentService;
use AmeliaStay\Domain\Booking\Repository\BookingRepositoryInterface;
use AmeliaStay\Domain\Exception\BookingException;
use AmeliaStay\Infrastructure\WP\Rest\Guest\Support\GuestIdDocumentResourceMapper;
/** Resolve the guest from the scoped booking, never from submitted data. */
final class CheckInGuestDocument
{
    /**
     * @var BookingRepositoryInterface
     */
    private BookingRepositoryInterface $bookings;
    /**
     * @var GuestIdDocumentService
     */
    private GuestIdDocumentService $documents;
    /**
     * Bind the current booking and guest repositories.
     *
     * @param BookingRepositoryInterface $bookings Bookings.
     * @param GuestIdDocumentService     $documents Documents.
     */
    public function __construct(BookingRepositoryInterface $bookings, GuestIdDocumentService $documents)
    {
        $this->bookings = $bookings;
        $this->documents = $documents;
    }
    /**
     * WordPress object argument.
     *
     * @return array<string,mixed>
     */
    public static function schema(): array
    {
        return array('type' => 'object', 'properties' => array('type' => array('type' => 'string'), 'number' => array('type' => 'string'), 'issuing_country_code' => array('type' => 'string')));
    }
    /**
     * Save guest data independently of the later transition.
     *
     * @param int   $id Booking id.
     * @param int   $property_id Property id.
     * @param mixed $input Document object.
     * @throws BookingException If the booking is outside this property.
     */
    public function save(int $id, int $property_id, $input): void
    {
        if (null === $input) {
            return;
        }
        $booking = $this->bookings->find_by_id($id);
        if (null === $booking || $property_id !== $booking->property_id) {
            throw new BookingException('Booking not found.', 'ameliastay_booking_not_found', 404);
        }
        $document = GuestIdDocumentResourceMapper::input($input);
        if (null !== $document) {
            $this->documents->replace_latest_for_guest_id($booking->guest_id, $document);
        }
    }
}
