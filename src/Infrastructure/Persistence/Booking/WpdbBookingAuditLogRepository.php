<?php

/**
 * $wpdb implementation of booking audit log.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Booking;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Booking\Repository\BookingAuditLogRepositoryInterface;
use AmeliaStay\Domain\Booking\ValueObject\BookingAuditLog;
use RuntimeException;
/**
 * Append-only writes to {@see amst_booking_audit_log}.
 */
final class WpdbBookingAuditLogRepository implements BookingAuditLogRepositoryInterface
{
    /**
     * WordPress database handle.
     *
     * @var object|\wpdb
     */
    private object $wpdb;
    /**
     * Prefixed audit log table name.
     *
     * @var string
     */
    private string $table;
    /**
     * Constructor.
     *
     * @param object|null $database Optional wpdb-compatible database handle.
     */
    public function __construct(?object $database = null)
    {
        global $wpdb;
        $this->wpdb = $database ?? $wpdb;
        $this->table = $this->wpdb->prefix . 'amst_booking_audit_log';
    }
    /**
     * {@inheritDoc}
     *
     * @param BookingAuditLog $log Row to insert.
     *
     * @throws RuntimeException When JSON encoding or INSERT fails.
     */
    public function append(BookingAuditLog $log): void
    {
        $wpdb = $this->wpdb;
        $payload_json = null;
        if (null !== $log->payload && array() !== $log->payload) {
            $payload_json = \wp_json_encode($log->payload);
            if (!\is_string($payload_json)) {
                throw new RuntimeException('Failed to encode audit payload as JSON.');
            }
        }
        $table = $this->table;
        $result = \false;
        if (null === $log->actor_id) {
            if (null === $payload_json) {
                $result = $wpdb->query($wpdb->prepare('INSERT INTO %i (booking_id, property_id, event, actor_type, actor_id, payload, created_at) VALUES (%d,%d,%s,%s,NULL,NULL,UTC_TIMESTAMP())', $table, $log->booking_id, $log->property_id, $log->event, $log->actor_type->value()));
            } else {
                $result = $wpdb->query($wpdb->prepare('INSERT INTO %i (booking_id, property_id, event, actor_type, actor_id, payload, created_at) VALUES (%d,%d,%s,%s,NULL,%s,UTC_TIMESTAMP())', $table, $log->booking_id, $log->property_id, $log->event, $log->actor_type->value(), $payload_json));
            }
        } elseif (null === $payload_json) {
            $result = $wpdb->query($wpdb->prepare('INSERT INTO %i (booking_id, property_id, event, actor_type, actor_id, payload, created_at) VALUES (%d,%d,%s,%s,%d,NULL,UTC_TIMESTAMP())', $table, $log->booking_id, $log->property_id, $log->event, $log->actor_type->value(), $log->actor_id));
        } else {
            $result = $wpdb->query($wpdb->prepare('INSERT INTO %i (booking_id, property_id, event, actor_type, actor_id, payload, created_at) VALUES (%d,%d,%s,%s,%d,%s,UTC_TIMESTAMP())', $table, $log->booking_id, $log->property_id, $log->event, $log->actor_type->value(), $log->actor_id, $payload_json));
        }
        if (\false === $result) {
            throw new RuntimeException('Failed to insert booking audit log.');
        }
    }
    /**
     * {@inheritDoc}
     *
     * @param int $property_id Property scope.
     * @param int $booking_id  Booking primary key.
     */
    public function find_by_booking(int $property_id, int $booking_id): array
    {
        $wpdb = $this->wpdb;
        $rows = $wpdb->get_results($wpdb->prepare('SELECT audit.id, audit.booking_id, audit.property_id, audit.event, audit.actor_type,
					audit.actor_id, users.display_name AS actor_name, audit.payload, audit.created_at
				FROM %i AS audit
				LEFT JOIN %i AS users ON users.ID = audit.actor_id AND audit.actor_type = %s
				WHERE audit.property_id = %d AND audit.booking_id = %d
				ORDER BY audit.created_at ASC, audit.id ASC', $this->table, $wpdb->users, 'admin', $property_id, $booking_id), \ARRAY_A);
        if (!\is_array($rows)) {
            return array();
        }
        $out = array();
        foreach ($rows as $row) {
            $out[] = array('id' => (int) $row['id'], 'booking_id' => (int) $row['booking_id'], 'property_id' => (int) $row['property_id'], 'event' => (string) $row['event'], 'actor_type' => (string) $row['actor_type'], 'actor_id' => isset($row['actor_id']) ? (int) $row['actor_id'] : null, 'actor_name' => $this->normalize_actor_name($row['actor_name'] ?? null), 'payload' => $this->decode_payload($row['payload'] ?? null), 'created_at' => (string) $row['created_at']);
        }
        return $out;
    }
    /**
     * Normalize a WordPress display name for the REST read model.
     *
     * @param mixed $actor_name Raw users.display_name value.
     *
     * @return string|null
     */
    private function normalize_actor_name($actor_name): ?string
    {
        if (!\is_string($actor_name)) {
            return null;
        }
        $normalized = \trim($actor_name);
        return '' !== $normalized ? $normalized : null;
    }
    /**
     * Decode payload JSON to an associative array when possible.
     *
     * @param mixed $payload Raw payload column.
     *
     * @return array<string, mixed>|null
     */
    private function decode_payload($payload): ?array
    {
        if (!\is_string($payload) || '' === $payload) {
            return null;
        }
        $decoded = \json_decode($payload, \true);
        return \is_array($decoded) ? $decoded : null;
    }
}
