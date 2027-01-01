<?php

/**
 * JSON implementation of the booking policy snapshot serializer port.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Finance;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Finance\Port\CancellationPolicySnapshotSerializerInterface;
use AmeliaStay\Domain\Finance\ValueObject\BookingPolicySnapshot;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
/**
 * Delegates to {@see CancellationPolicySnapshotJson}.
 */
final class CancellationPolicySnapshotJsonSerializer implements CancellationPolicySnapshotSerializerInterface
{
    /**
     * Encode a snapshot.
     *
     * @param BookingPolicySnapshot $snapshot Snapshot.
     */
    public function serialize(BookingPolicySnapshot $snapshot): string
    {
        return \AmeliaStay\Infrastructure\Persistence\Finance\CancellationPolicySnapshotJson::encode($snapshot);
    }
    /**
     * Decode a stored snapshot.
     *
     * @param string   $encoded     Stored JSON.
     * @param EntityId $property_id Owning property.
     */
    public function deserialize(string $encoded, EntityId $property_id): BookingPolicySnapshot
    {
        return \AmeliaStay\Infrastructure\Persistence\Finance\CancellationPolicySnapshotJson::decode($encoded, $property_id);
    }
}
