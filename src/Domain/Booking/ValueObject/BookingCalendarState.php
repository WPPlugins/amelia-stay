<?php

/**
 * Calendar-specific booking state.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Booking\ValueObject;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\BookingException;
use DateTimeImmutable;
use DateTimeZone;
/**
 * Optional room assignment, tentative expiry, and cancellation classification.
 */
final class BookingCalendarState
{
    /**
     * @var int|null
     */
    public ?int $accommodation_id = null;
    /**
     * @var DateTimeImmutable|null
     */
    public ?DateTimeImmutable $hold_expires_at = null;
    /**
     * @var string|null
     */
    public ?string $cancellation_reason = null;
    /**
     * Constructor.
     *
     * @param int|null               $accommodation_id   Physical room assignment.
     * @param DateTimeImmutable|null $hold_expires_at    Optional tentative expiry.
     * @param string|null            $cancellation_reason Machine-readable cancellation reason.
     */
    public function __construct(?int $accommodation_id = null, ?DateTimeImmutable $hold_expires_at = null, ?string $cancellation_reason = null)
    {
        $this->accommodation_id = $accommodation_id;
        $this->hold_expires_at = $hold_expires_at;
        $this->cancellation_reason = $cancellation_reason;
    }
    /**
     * Rehydrate calendar fields from a booking row.
     *
     * @param array<string, mixed> $row Booking row.
     */
    public static function from_persistence(array $row): self
    {
        $utc = new DateTimeZone('UTC');
        return new self(isset($row['accommodation_id']) ? (int) $row['accommodation_id'] : null, isset($row['hold_expires_at']) ? new DateTimeImmutable((string) $row['hold_expires_at'], $utc) : null, isset($row['cancellation_reason']) ? (string) $row['cancellation_reason'] : null);
    }
    /**
     * Assign or unassign a physical room.
     *
     * @param int|null $accommodation_id Physical room id or null.
     *
     * @throws BookingException When id is invalid.
     */
    public function assign(?int $accommodation_id): void
    {
        if (null !== $accommodation_id && $accommodation_id < 1) {
            throw new BookingException('Invalid accommodation.', 'ameliastay_booking_invalid_field', 422, array('field' => 'accommodation_id'));
        }
        $this->accommodation_id = $accommodation_id;
    }
}
