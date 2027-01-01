<?php

/**
 * Priced selection and optional catalogue.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Extras\DTO;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Extras\ValueObject\BookingExtraLines;
/** Public ids identify catalogue entries, never booking rows. */
final class StayExtrasQuote
{
    /**
     * @var BookingExtraLines
     * @readonly
     */
    public BookingExtraLines $lines;
    /**
     * @var array<int, array<string, mixed>>
     * @readonly
     */
    public array $available = array();
    /**
     * Quoted extras.
     *
     * @param BookingExtraLines              $lines Selection.
     * @param array<int,array<string,mixed>> $available Available items.
     */
    public function __construct(BookingExtraLines $lines, array $available = array())
    {
        $this->lines = $lines;
        $this->available = $available;
    }
    /** Empty quote. */
    public static function none(): self
    {
        return new self(BookingExtraLines::none());
    }
    /**
     * Public quote fields.
     *
     * @return array<string,mixed>
     */
    public function to_response(): array
    {
        $items = array();
        foreach ($this->lines->to_array() as $row) {
            $row['id'] = $row['extra_id'];
            unset($row['extra_id'], $row['sort_order'], $row['tax_rate'], $row['tax_inclusive'], $row['unit_tax_cents'], $row['charge_children']);
            $items[] = $row;
        }
        return array('extras' => $items, 'extras_amount_cents' => $this->lines->total_cents(), 'available_extras' => $this->available);
    }
}
