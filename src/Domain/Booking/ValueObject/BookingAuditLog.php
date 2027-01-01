<?php

/**
 * One row to append to the booking audit log.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Booking\ValueObject;

defined( 'ABSPATH' ) || exit;

/**
 * Append-only audit entry (not used for hydrated reads; see repository).
 */
final class BookingAuditLog
{
    /**
     * @var int
     */
    public int $booking_id;
    /**
     * @var int
     */
    public int $property_id;
    /**
     * @var string
     */
    public string $event;
    /**
     * @var ActorType
     */
    public \AmeliaStay\Domain\Booking\ValueObject\ActorType $actor_type;
    /**
     * @var int|null
     */
    public ?int $actor_id;
    /**
     * @var array<string, mixed>|null
     */
    public ?array $payload;
    /**
     * Create a single append-only audit row.
     *
     * @param int                      $booking_id  Booking PK.
     * @param int                      $property_id Property scope.
     * @param string                   $event       {@see AuditEvent} constant value.
     * @param ActorType                $actor_type  Actor category.
     * @param int|null                 $actor_id    WP user id for admin; null for guest/system.
     * @param array<string,mixed>|null $payload       Optional JSON-serializable payload.
     */
    public function __construct(int $booking_id, int $property_id, string $event, \AmeliaStay\Domain\Booking\ValueObject\ActorType $actor_type, ?int $actor_id, ?array $payload)
    {
        $this->booking_id = $booking_id;
        $this->property_id = $property_id;
        $this->event = $event;
        $this->actor_type = $actor_type;
        $this->actor_id = $actor_id;
        $this->payload = $payload;
    }
}
