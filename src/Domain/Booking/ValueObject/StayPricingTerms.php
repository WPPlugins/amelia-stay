<?php

/**
 * The commercial terms a booking's price depends on.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Booking\ValueObject;

defined( 'ABSPATH' ) || exit;

use DateTimeImmutable;
/**
 * Check-in, check-out, accommodation type, rate plan, effective manual nightly rate and guests.
 *
 * Both edit paths (the booking edit and the calendar move) compare the stored terms with the target
 * through {@see self::scope_of()}, so they agree on when a booking keeps its stored price. The
 * physical unit is not a term: moving to another unit of the same type prices nothing.
 */
final class StayPricingTerms
{
    /**
     * @var string
     * @readonly
     */
    public string $check_in;
    /**
     * @var string
     * @readonly
     */
    public string $check_out;
    /**
     * @var int
     * @readonly
     */
    public int $accommodation_type_id;
    /**
     * @var int|null
     * @readonly
     */
    public ?int $rate_plan_id;
    /**
     * @var int|null
     * @readonly
     */
    public ?int $nightly_override;
    /**
     * @var int
     * @readonly
     */
    public int $adults;
    /**
     * @var int
     * @readonly
     */
    public int $children;
    /**
     * Constructor.
     *
     * @param string   $check_in              Arrival, `Y-m-d`.
     * @param string   $check_out             Departure, `Y-m-d`.
     * @param int      $accommodation_type_id Accommodation type.
     * @param int|null $rate_plan_id          Rate plan, null for a manual price.
     * @param int|null $nightly_override      Effective uniform manual nightly rate, null when none.
     * @param int      $adults                Adults.
     * @param int      $children              Children.
     */
    public function __construct(string $check_in, string $check_out, int $accommodation_type_id, ?int $rate_plan_id, ?int $nightly_override, int $adults, int $children)
    {
        $this->check_in = $check_in;
        $this->check_out = $check_out;
        $this->accommodation_type_id = $accommodation_type_id;
        $this->rate_plan_id = $rate_plan_id;
        $this->nightly_override = $nightly_override;
        $this->adults = $adults;
        $this->children = $children;
    }
    /**
     * Terms from stay dates.
     *
     * @param DateTimeImmutable $check_in              Arrival.
     * @param DateTimeImmutable $check_out             Departure.
     * @param int               $accommodation_type_id Accommodation type.
     * @param int|null          $rate_plan_id          Rate plan.
     * @param int|null          $nightly_override      Effective manual nightly rate.
     * @param int               $adults                Adults.
     * @param int               $children              Children.
     */
    public static function of(DateTimeImmutable $check_in, DateTimeImmutable $check_out, int $accommodation_type_id, ?int $rate_plan_id, ?int $nightly_override, int $adults, int $children): self
    {
        return new self($check_in->format('Y-m-d'), $check_out->format('Y-m-d'), $accommodation_type_id, $rate_plan_id, $nightly_override, $adults, $children);
    }
    /**
     * What moving from these terms to the target does to the stored price.
     *
     * @param self $target Requested terms.
     */
    public function scope_of(self $target): \AmeliaStay\Domain\Booking\ValueObject\StayPricingScope
    {
        if ($this->stay() !== $target->stay()) {
            return \AmeliaStay\Domain\Booking\ValueObject\StayPricingScope::Repricing();
        }
        return array($this->adults, $this->children) === array($target->adults, $target->children) ? \AmeliaStay\Domain\Booking\ValueObject\StayPricingScope::NoCommercialImpact() : \AmeliaStay\Domain\Booking\ValueObject\StayPricingScope::RetainedAccommodation();
    }
    /**
     * Terms that set the accommodation price.
     *
     * @return array{string,string,int,int|null,int|null}
     */
    private function stay(): array
    {
        return array($this->check_in, $this->check_out, $this->accommodation_type_id, $this->rate_plan_id, $this->nightly_override);
    }
}
