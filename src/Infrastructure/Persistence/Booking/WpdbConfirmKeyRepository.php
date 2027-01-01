<?php

/**
 * Transactional public confirm keys in WordPress storage.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Persistence\Booking;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Booking\Repository\ConfirmKeyRepositoryInterface;
use AmeliaStay\Domain\Booking\ValueObject\ConfirmClaim;
use AmeliaStay\Domain\Booking\ValueObject\ConfirmKeyRecord;
use AmeliaStay\Domain\Booking\ValueObject\IdempotencyKey;
use AmeliaStay\Domain\Booking\ValueObject\RequestFingerprint;
use DateTimeImmutable;
use DateTimeZone;
use RuntimeException;
/** Uses prepared statements so no metadata read precedes the claim's unique-index wait. */
final class WpdbConfirmKeyRepository implements ConfirmKeyRepositoryInterface
{
    /**
     * Database connection.
     *
     * @var object
     */
    private object $wpdb;
    /**
     * Fully qualified table name.
     *
     * @var string
     */
    private string $table;
    /**
     * Constructor.
     *
     * @param object|null $database Connection or test double; defaults to global wpdb.
     */
    public function __construct(?object $database = null)
    {
        global $wpdb;
        $this->wpdb = $database ?? $wpdb;
        $this->table = $this->wpdb->prefix . 'amst_booking_confirm_keys';
    }
    /**
     * Plain autocommit lookup.
     *
     * @param IdempotencyKey $key Attempt identity.
     */
    public function find(IdempotencyKey $key): ?ConfirmKeyRecord
    {
        $wpdb = $this->wpdb;
        $row = $wpdb->get_row($wpdb->prepare('SELECT * FROM %i WHERE idempotency_key = %s LIMIT 1', $this->table, $key->value()), \ARRAY_A);
        if (!is_array($row)) {
            return null;
        }
        $utc = new DateTimeZone('UTC');
        $claim = new ConfirmClaim($key, RequestFingerprint::from_hash($row['request_hash']), (int) $row['property_id'], $row['claim_token'], new DateTimeImmutable($row['created_at'], $utc), new DateTimeImmutable($row['expires_at'], $utc));
        return new ConfirmKeyRecord($claim, null === $row['booking_id'] ? null : (int) $row['booking_id'], $row['status'], null === $row['response_status'] ? null : (int) $row['response_status'], null === $row['response'] ? null : json_decode($row['response'], \true, 512, \JSON_THROW_ON_ERROR), null === $row['completed_at'] ? null : new DateTimeImmutable($row['completed_at'], $utc));
    }
    /**
     * Claim the unique key inside the creation transaction, after its type lock.
     *
     * @param ConfirmClaim $claim Proposed owner.
     * @throws RuntimeException On any error other than the expected unique-key conflict.
     */
    public function claim(ConfirmClaim $claim): bool
    {
        $wpdb = $this->wpdb;
        $previous = $wpdb->suppress_errors(\true);
        try {
            $result = $wpdb->query($wpdb->prepare('INSERT INTO %i (property_id, idempotency_key, request_hash, claim_token, status, created_at, expires_at) VALUES (%d, %s, %s, %s, %s, %s, %s)', $this->table, $claim->property_id, $claim->key->value(), $claim->fingerprint->value(), $claim->claim_token, 'in_progress', self::utc($claim->created_at), self::utc($claim->expires_at)));
            if (\false === $result) {
                $error = (string) $wpdb->last_error;
                if (strpos($error, 'Duplicate entry') !== \false && 1 === preg_match("/for key '(?:[^']+\\.)?uq_confirm_idempotency_key'/", $error)) {
                    return \false;
                }
                throw new RuntimeException('The booking confirmation key could not be claimed.');
            }
            return \true;
        } finally {
            $wpdb->suppress_errors($previous);
        }
    }
    /**
     * Bind the booking before commit.
     *
     * @param ConfirmClaim $claim      Owner.
     * @param int          $booking_id Booking created in the same transaction.
     * @throws RuntimeException When exactly one unbound owned row was not updated.
     */
    public function bind(ConfirmClaim $claim, int $booking_id): void
    {
        $wpdb = $this->wpdb;
        $result = $wpdb->query($wpdb->prepare('UPDATE %i SET booking_id = %d WHERE idempotency_key = %s AND claim_token = %s AND booking_id IS NULL', $this->table, $booking_id, $claim->key->value(), $claim->claim_token));
        if (1 !== $result) {
            throw new RuntimeException('The booking confirmation key could not be bound.');
        }
    }
    /**
     * Store the first answer only for its owner.
     *
     * @param ConfirmClaim        $claim  Owner.
     * @param int                 $status HTTP status.
     * @param array<string,mixed> $body   Whole JSON envelope.
     * @param DateTimeImmutable   $now    Completion time.
     * @throws RuntimeException On a failed write.
     */
    public function complete(ConfirmClaim $claim, int $status, array $body, DateTimeImmutable $now): bool
    {
        $wpdb = $this->wpdb;
        $result = $wpdb->query($wpdb->prepare("UPDATE %i SET status = 'completed', response_status = %d, response = %s, completed_at = %s WHERE idempotency_key = %s AND claim_token = %s AND status = 'in_progress'", $this->table, $status, wp_json_encode($body, \JSON_THROW_ON_ERROR), self::utc($now), $claim->key->value(), $claim->claim_token));
        if (\false === $result) {
            throw new RuntimeException('The booking confirmation answer could not be stored.');
        }
        return 1 === $result;
    }
    /**
     * Delete expired attempts independently of holds.
     *
     * @param DateTimeImmutable $now Current instant.
     * @throws RuntimeException On a failed purge.
     */
    public function delete_expired(DateTimeImmutable $now): int
    {
        $wpdb = $this->wpdb;
        $result = $wpdb->query($wpdb->prepare('DELETE FROM %i WHERE expires_at < %s', $this->table, self::utc($now)));
        if (\false === $result) {
            throw new RuntimeException('Expired booking confirmation keys could not be deleted.');
        }
        return (int) $result;
    }
    /**
     * Format a supplied instant for database storage.
     *
     * @param DateTimeImmutable $instant Supplied clock value.
     */
    private static function utc(DateTimeImmutable $instant): string
    {
        return $instant->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }
}
