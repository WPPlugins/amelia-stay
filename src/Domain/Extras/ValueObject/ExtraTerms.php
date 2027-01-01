<?php

/**
 * Frozen terms of sale.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Extras\ValueObject;

defined( 'ABSPATH' ) || exit;

/** Rate in thousandths of one percent. */
final class ExtraTerms
{
    /**
     * @var int|null
     * @readonly
     */
    public ?int $extra_id;
    /**
     * @var string
     * @readonly
     */
    public string $name;
    /**
     * @var ExtraChargeType
     * @readonly
     */
    public \AmeliaStay\Domain\Extras\ValueObject\ExtraChargeType $charge_type;
    /**
     * @var int
     * @readonly
     */
    public int $price_cents;
    /**
     * @var int|null
     * @readonly
     */
    public ?int $rate;
    /**
     * @var bool
     * @readonly
     */
    public bool $tax_inclusive;
    /**
     * @var bool
     * @readonly
     */
    public bool $charge_children;
    /**
     * Freeze the guest-facing terms.
     *
     * @param int|null        $extra_id Extra id.
     * @param string          $name Name.
     * @param ExtraChargeType $charge_type Charge type.
     * @param int             $price_cents Price cents.
     * @param int|null        $rate Rate.
     * @param bool            $tax_inclusive Tax inclusive.
     * @param bool            $charge_children Charge children.
     * @throws \InvalidArgumentException On invalid input or failure.
     */
    public function __construct(?int $extra_id, string $name, \AmeliaStay\Domain\Extras\ValueObject\ExtraChargeType $charge_type, int $price_cents, ?int $rate, bool $tax_inclusive, bool $charge_children)
    {
        $this->extra_id = $extra_id;
        $this->name = $name;
        $this->charge_type = $charge_type;
        $this->price_cents = $price_cents;
        $this->rate = $rate;
        $this->tax_inclusive = $tax_inclusive;
        $this->charge_children = $charge_children;
        if ($price_cents < 0 || null !== $rate && ($rate < 1 || $rate > 100000)) {
            throw new \InvalidArgumentException('Invalid extras price or tax rate.');
        }
    }
    /** Exact DECIMAL representation for storage. */
    public function tax_rate(): ?string
    {
        return null === $this->rate ? null : sprintf('%d.%03d', intdiv($this->rate, 1000), $this->rate % 1000);
    }
}
