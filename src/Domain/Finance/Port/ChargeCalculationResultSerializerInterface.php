<?php

/**
 * Serializes {@see ChargeCalculationResult} for REST preview and `charge_snapshot` JSON.
 *
 * Monetary fields use decimal strings (e.g. "600.00"), unlike `amst_bookings.total_amount_cents`.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Finance\Port;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Finance\ValueObject\ChargeCalculationResult;
/**
 * JSON-safe array + encoded snapshot string.
 */
interface ChargeCalculationResultSerializerInterface
{
    /**
     * Nested array suitable for REST `data` or snapshot structure.
     *
     * @param ChargeCalculationResult $result Calculation output.
     *
     * @return array<string, mixed>
     */
    public function to_array(ChargeCalculationResult $result): array;
    /**
     * JSON string for `charge_snapshot` column.
     *
     * Adds the result's private replay section, which {@see self::to_array()} never returns.
     *
     * @param ChargeCalculationResult $result Calculation output.
     *
     * @throws \RuntimeException When JSON encoding fails.
     */
    public function serialize(ChargeCalculationResult $result): string;
    /**
     * Read a stored `charge_snapshot` back, with its replay section when one is present and valid.
     *
     * @param string|null $snapshot Stored JSON.
     * @param string      $currency Booking currency; a replay section in another currency makes the snapshot unreadable.
     * @return ChargeCalculationResult|null Null when the snapshot is empty, holds no calculated
     *                                      lines (legacy rule definitions) or is malformed.
     */
    public function deserialize(?string $snapshot, string $currency): ?ChargeCalculationResult;
}
