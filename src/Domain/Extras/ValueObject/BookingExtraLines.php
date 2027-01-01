<?php

/**
 * Ordered booking extras.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Extras\ValueObject;

defined( 'ABSPATH' ) || exit;

/** The extras recorded on a booking, in display order. */
final class BookingExtraLines
{
    /**
     * @var BookingExtraLine[]
     * @readonly
     */
    public array $lines;
    /**
     * Ordered snapshots.
     *
     * @param BookingExtraLine[] $lines Lines.
     */
    public function __construct(array $lines)
    {
        $this->lines = $lines;
    }
    /** No selection. */
    public static function none(): self
    {
        return new self(array());
    }
    /** Gross amount. */
    public function total_cents(): int
    {
        return array_sum(array_column($this->lines, 'amount_cents'));
    }
    /** Included tax. */
    public function tax_cents(): int
    {
        return array_sum(array_column($this->lines, 'tax_amount_cents'));
    }
    /**
     * Staff detail rows.
     *
     * @return array<int,array<string,mixed>>
     */
    public function to_array(): array
    {
        return array_map(static fn(\AmeliaStay\Domain\Extras\ValueObject\BookingExtraLine $line): array => $line->to_array(), $this->lines);
    }
}
