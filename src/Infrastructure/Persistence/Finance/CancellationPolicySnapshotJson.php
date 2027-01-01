<?php

/**
 * JSON encoding for booking policy snapshots stored on `amst_bookings`.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Finance;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\FinanceException;
use AmeliaStay\Domain\Finance\ValueObject\BookingPolicySnapshot;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
/**
 * Encode/decode helpers for `cancellation_policy_snapshot`.
 */
final class CancellationPolicySnapshotJson
{
    /**
     * Encode a snapshot as JSON.
     *
     * @param BookingPolicySnapshot $snapshot Snapshot.
     *
     * @throws FinanceException When encoding fails.
     */
    public static function encode(BookingPolicySnapshot $snapshot): string
    {
        $json = \wp_json_encode($snapshot->to_array(), \JSON_UNESCAPED_UNICODE);
        if (\false === $json) {
            throw new FinanceException('Failed to encode cancellation policy snapshot.', 'ameliastay_finance_error', 500);
        }
        return $json;
    }
    /**
     * Decode JSON into a snapshot.
     *
     * @param string   $json        Stored JSON.
     * @param EntityId $property_id Owning property.
     *
     * @throws FinanceException When the JSON is empty, malformed or not schema 2.
     */
    public static function decode(string $json, EntityId $property_id): BookingPolicySnapshot
    {
        $json = \trim($json);
        if ('' === $json) {
            throw new FinanceException('Empty cancellation policy snapshot.', 'ameliastay_finance_invalid_field', 422);
        }
        $data = \json_decode($json, \true);
        if (!\is_array($data)) {
            throw new FinanceException('Invalid cancellation policy snapshot JSON.', 'ameliastay_finance_invalid_field', 422);
        }
        return BookingPolicySnapshot::from_array($data, $property_id);
    }
}
