<?php

/**
 * Result of the stay discount step.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Pricing\DTO;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Availability\ValueObject\NightlyRateAmount;
use AmeliaStay\Domain\Booking\ValueObject\LosDiscountSnapshot;
/** Discounted nightly lines, the totals, the snapshot a booking keeps and an optional hint. */
final class StayDiscountResult
{
    /**
     * @var NightlyRateAmount[]
     * @readonly
     */
    public array $nightly_rates;
    /**
     * @var int
     * @readonly
     */
    public int $discount_cents;
    /**
     * @var int
     * @readonly
     */
    public int $subtotal_before_cents;
    /**
     * @var LosDiscountSnapshot|null
     * @readonly
     */
    public ?LosDiscountSnapshot $snapshot = null;
    /**
     * @var array{type: string, min_nights: int, value: int}|null
     * @readonly
     */
    public ?array $hint = null;
    /**
     * Constructor.
     *
     * @param NightlyRateAmount[]                              $nightly_rates         Nightly lines after the discount.
     * @param int                                              $discount_cents        Total discount.
     * @param int                                              $subtotal_before_cents Gross subtotal.
     * @param LosDiscountSnapshot|null                         $snapshot              What the booking keeps, null without a discount setting.
     * @param array{type:string,min_nights:int,value:int}|null $hint                  Advertised tier a longer stay would reach.
     */
    public function __construct(array $nightly_rates, int $discount_cents, int $subtotal_before_cents, ?LosDiscountSnapshot $snapshot = null, ?array $hint = null)
    {
        $this->nightly_rates = $nightly_rates;
        $this->discount_cents = $discount_cents;
        $this->subtotal_before_cents = $subtotal_before_cents;
        $this->snapshot = $snapshot;
        $this->hint = $hint;
    }
    /**
     * The undiscounted stay.
     *
     * @param NightlyRateAmount[] $nights Gross nightly lines.
     */
    public static function none(array $nights): self
    {
        $subtotal = 0;
        foreach ($nights as $night) {
            $subtotal += $night->amount_cents();
        }
        return new self($nights, 0, $subtotal);
    }
    /**
     * Calculator-shaped totals kept by {@see \AmeliaStay\Application\Booking\DTO\AccommodationPrice::$los}.
     *
     * @return array{applied: array{min_nights:int,value:int}|null,discount_cents:int,subtotal_before_cents:int,subtotal_after_cents:int,nightly_rates:NightlyRateAmount[]}
     */
    public function to_array(): array
    {
        return array('applied' => ($nullsafeVariable1 = $this->snapshot) ? $nullsafeVariable1->applied : null, 'discount_cents' => $this->discount_cents, 'subtotal_before_cents' => $this->subtotal_before_cents, 'subtotal_after_cents' => $this->subtotal_before_cents - $this->discount_cents, 'nightly_rates' => $this->nightly_rates);
    }
}
