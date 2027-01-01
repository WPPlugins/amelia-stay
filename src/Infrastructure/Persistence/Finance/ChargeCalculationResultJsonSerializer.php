<?php

/**
 * JSON serializer for tax calculation results (decimal-string money fields).
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Finance;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Finance\Port\ChargeCalculationResultSerializerInterface;
use AmeliaStay\Domain\Finance\ValueObject\ChargeBreakdownLine;
use AmeliaStay\Domain\Finance\ValueObject\ChargeCalculationResult;
use AmeliaStay\Domain\Finance\ValueObject\ChargeKind;
use AmeliaStay\Domain\Finance\ValueObject\ChargeReplayData;
/**
 * Produces ticket-aligned decimal strings for all monetary fields.
 *
 * The stored snapshot also carries a private `replay` section ({@see ChargeReplayData}); the
 * public array of {@see self::to_array()} never does.
 */
final class ChargeCalculationResultJsonSerializer implements ChargeCalculationResultSerializerInterface
{
    /**
     * {@inheritDoc}
     *
     * @param ChargeCalculationResult $result Calculation output.
     */
    public function to_array(ChargeCalculationResult $result): array
    {
        $lines = array();
        foreach ($result->lines() as $line) {
            $lines[] = $this->line_to_array($line);
        }
        return array('accommodation_subtotal' => $result->accommodation_subtotal()->to_decimal_string(), 'exclusive_taxes_total' => $result->exclusive_taxes_total()->to_decimal_string(), 'inclusive_taxes_total' => $result->inclusive_taxes_total()->to_decimal_string(), 'fees_total' => $result->fees_total()->to_decimal_string(), 'grand_total' => $result->grand_total()->to_decimal_string(), 'lines' => $lines);
    }
    /**
     * {@inheritDoc}
     *
     * @param ChargeCalculationResult $result Calculation output.
     *
     * @throws \RuntimeException When JSON encoding fails.
     */
    public function serialize(ChargeCalculationResult $result): string
    {
        $data = $this->to_array($result);
        $replay = $result->replay();
        if (null !== $replay) {
            $data['replay'] = $replay->to_array();
        }
        $json = \wp_json_encode($data, \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE);
        if (!\is_string($json)) {
            throw new \RuntimeException('Failed to serialize ChargeCalculationResult to JSON.');
        }
        return $json;
    }
    /**
     * {@inheritDoc}
     *
     * @param string|null $snapshot Stored JSON.
     * @param string      $currency Booking currency.
     */
    public function deserialize(?string $snapshot, string $currency): ?ChargeCalculationResult
    {
        return \AmeliaStay\Infrastructure\Persistence\Finance\ChargeSnapshotReader::read($snapshot, $currency);
    }
    /**
     * Serialize one breakdown line.
     *
     * @param ChargeBreakdownLine $line Line item.
     *
     * @return array<string, mixed>
     */
    private function line_to_array(ChargeBreakdownLine $line): array
    {
        return array_merge(array('rule_id' => $line->rule_id(), 'rule_name' => $line->rule_name(), 'kind' => $line->kind()->value(), 'charge_type' => $line->charge_type(), 'is_inclusive' => $line->is_inclusive(), 'base_amount' => $line->base_amount()->to_decimal_string(), 'charge_amount' => $line->amount()->to_decimal_string(), 'tax_amount' => ChargeKind::Tax() === $line->kind() ? $line->amount()->to_decimal_string() : null), $line->calculation());
    }
}
