<?php

/**
 * Encodes and decodes booking policy snapshots for persistence.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Finance\Port;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\FinanceException;
use AmeliaStay\Domain\Finance\ValueObject\BookingPolicySnapshot;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
/**
 * Snapshot (de)serialization port; the JSON implementation lives in Infrastructure.
 */
interface CancellationPolicySnapshotSerializerInterface
{
    /**
     * Encode a snapshot for the booking row.
     *
     * @param BookingPolicySnapshot $snapshot Snapshot.
     *
     * @throws FinanceException When encoding fails.
     */
    public function serialize(BookingPolicySnapshot $snapshot): string;
    /**
     * Decode a stored snapshot.
     *
     * @param string   $encoded     Stored snapshot.
     * @param EntityId $property_id Owning property (from the booking).
     *
     * @throws FinanceException When the payload is empty, malformed or an unsupported schema version.
     */
    public function deserialize(string $encoded, EntityId $property_id): BookingPolicySnapshot;
}
