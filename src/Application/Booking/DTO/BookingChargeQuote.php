<?php

/**
 * Booking charge quote DTO.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\DTO;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Finance\ValueObject\ChargeCalculationResult;
/**
 * Normalized booking totals and charge breakdown.
 */
final class BookingChargeQuote
{
    /**
     * @var ChargeCalculationResult
     */
    public ChargeCalculationResult $result;
    /**
     * @var string
     */
    public string $charge_snapshot;
    /**
     * @var array<int, array<string, mixed>>
     */
    public array $charge_lines;
    /**
     * Constructor.
     *
     * @param ChargeCalculationResult          $result          Domain calculation result.
     * @param string                           $charge_snapshot Serialized snapshot JSON.
     * @param array<int, array<string, mixed>> $charge_lines Public-safe charge lines.
     */
    public function __construct(ChargeCalculationResult $result, string $charge_snapshot, array $charge_lines)
    {
        $this->result = $result;
        $this->charge_snapshot = $charge_snapshot;
        $this->charge_lines = $charge_lines;
    }
    /**
     * Accommodation subtotal in minor units.
     */
    public function accommodation_subtotal_cents(): int
    {
        return $this->result->accommodation_subtotal()->amount_cents();
    }
    /**
     * Exclusive taxes in minor units.
     */
    public function tax_amount_cents(): int
    {
        return $this->result->exclusive_taxes_total()->amount_cents();
    }
    /**
     * Inclusive taxes extracted from accommodation prices.
     */
    public function inclusive_tax_amount_cents(): int
    {
        return $this->result->inclusive_taxes_total()->amount_cents();
    }
    /**
     * Fees in minor units.
     */
    public function fee_amount_cents(): int
    {
        return $this->result->fees_total()->amount_cents();
    }
    /**
     * Grand total in minor units.
     */
    public function total_amount_cents(): int
    {
        return $this->result->grand_total()->amount_cents();
    }
    /**
     * Totals suitable for REST responses.
     *
     * @return array<string, mixed>
     */
    public function to_response_totals(): array
    {
        return array('accommodation_subtotal_cents' => $this->accommodation_subtotal_cents(), 'tax_amount_cents' => $this->tax_amount_cents(), 'exclusive_tax_amount_cents' => $this->tax_amount_cents(), 'inclusive_tax_amount_cents' => $this->inclusive_tax_amount_cents(), 'fee_amount_cents' => $this->fee_amount_cents(), 'total_amount_cents' => $this->total_amount_cents(), 'charge_lines' => $this->charge_lines);
    }
}
