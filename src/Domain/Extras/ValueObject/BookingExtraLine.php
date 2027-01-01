<?php

/**
 * Priced extra snapshot.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Extras\ValueObject;

defined( 'ABSPATH' ) || exit;

/** Units are gross. Reported tax is already in the amount. */
final class BookingExtraLine
{
    /**
     * @var int|null
     * @readonly
     */
    public ?int $id;
    /**
     * @var ExtraTerms
     * @readonly
     */
    public \AmeliaStay\Domain\Extras\ValueObject\ExtraTerms $terms;
    /**
     * @var int
     * @readonly
     */
    public int $quantity;
    /**
     * @var int
     * @readonly
     */
    public int $persons;
    /**
     * @var int
     * @readonly
     */
    public int $nights;
    /**
     * @var int
     * @readonly
     */
    public int $unit_price_cents;
    /**
     * @var int
     * @readonly
     */
    public int $unit_tax_cents;
    /**
     * @var int
     * @readonly
     */
    public int $sort_order;
    /** Maximum when no lower limit was set at purchase. */
    public const MAX_QUANTITY = 99;
    /** Frozen limit for staff quantity edits.
     *
     * @var int
     * @readonly
     */
    public int $max_quantity;
    /**
     * Freeze a priced line. The amounts are recorded, never worked out here.
     *
     * @param int|null                                                       $id Id.
     * @param ExtraTerms                                                     $terms Terms.
     * @param int                                                            $quantity Quantity.
     * @param int                                                            $persons Persons.
     * @param int                                                            $nights Nights.
     * @param int                                                            $unit_price_cents Unit price cents.
     * @param int                                                            $unit_tax_cents Unit tax cents.
     * @param int                                                            $sort_order Sort order.
     * @param array{max_quantity?:int,amount_cents:int,tax_amount_cents:int} $recorded Recorded amounts and frozen limit.
     */
    public function __construct(?int $id, \AmeliaStay\Domain\Extras\ValueObject\ExtraTerms $terms, int $quantity, int $persons, int $nights, int $unit_price_cents, int $unit_tax_cents, int $sort_order, array $recorded)
    {
        $this->id = $id;
        $this->terms = $terms;
        $this->quantity = $quantity;
        $this->persons = $persons;
        $this->nights = $nights;
        $this->unit_price_cents = $unit_price_cents;
        $this->unit_tax_cents = $unit_tax_cents;
        $this->sort_order = $sort_order;
        $this->max_quantity = $recorded['max_quantity'] ?? self::MAX_QUANTITY;
        $this->amount_cents = $recorded['amount_cents'];
        $this->tax_amount_cents = $recorded['tax_amount_cents'];
    }
    /**
     * A damaged snapshot may be shown but must never become the basis of a write.
     *
     * @throws \AmeliaStay\Domain\Exception\BookingException When the totals disagree.
     */
    public function assert_consistent(): void
    {
        $type = $this->terms->charge_type;
        $count = $this->quantity * ($type->counts_persons() ? $this->persons : 1) * ($type->counts_nights() ? $this->nights : 1);
        if ($this->amount_cents !== $this->unit_price_cents * $count || $this->tax_amount_cents !== $this->unit_tax_cents * $count) {
            throw new \AmeliaStay\Domain\Exception\BookingException('Inconsistent extra amounts.', 'ameliastay_booking_edit_stored_price_unrecoverable', 422, array('reason' => 'extras'));
        }
    }
    /** Gross line amount.
     *
     * @var int
     * @readonly
     */
    public int $amount_cents;
    /** Included tax.
     *
     * @var int
     * @readonly
     */
    public int $tax_amount_cents;
    /**
     * Storage and staff detail fields.
     *
     * @return array<string,mixed>
     */
    public function to_array(): array
    {
        return array('id' => $this->id, 'extra_id' => $this->terms->extra_id, 'name' => $this->terms->name, 'charge_type' => $this->terms->charge_type->value, 'tax_rate' => $this->terms->tax_rate(), 'tax_inclusive' => $this->terms->tax_inclusive, 'charge_children' => $this->terms->charge_children, 'max_quantity' => $this->terms->charge_type->takes_quantity() ? $this->max_quantity : 1, 'quantity' => $this->quantity, 'persons' => $this->persons, 'nights' => $this->nights, 'unit_price_cents' => $this->unit_price_cents, 'unit_tax_cents' => $this->unit_tax_cents, 'amount_cents' => $this->amount_cents, 'tax_amount_cents' => $this->tax_amount_cents, 'sort_order' => $this->sort_order);
    }
}
