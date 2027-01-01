<?php

/**
 * Validated booking edit plan.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\DTO;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Booking\ValueObject\StayDetails;
use AmeliaStay\Domain\Booking\ValueObject\StayPricingScope;
use DateTimeImmutable;
use DateTimeZone;
/**
 * Carries normalized before/after values through preview and commit.
 */
final class BookingEditPlan
{
    /**
     * @var BookingEditTarget
     * @readonly
     */
    public \AmeliaStay\Application\Booking\DTO\BookingEditTarget $target;
    /**
     * @var StayDetails
     * @readonly
     */
    public StayDetails $stay;
    /**
     * @var DateTimeZone
     * @readonly
     */
    public DateTimeZone $property_timezone;
    /**
     * @var DateTimeImmutable|null
     * @readonly
     */
    public ?DateTimeImmutable $hold_expires_at;
    /**
     * @var array
     * @readonly
     */
    public array $changed_fields;
    /**
     * @var int|null
     * @readonly
     */
    public ?int $current_override;
    /**
     * @var StayPricingScope
     * @readonly
     */
    public StayPricingScope $pricing_scope;
    /**
     * Fields whose changes require a new price quote. Guest counts stay here so a guest-only edit
     * is still reviewed, fingerprinted and locked; {@see self::$pricing_scope} decides whether it
     * keeps the stored accommodation price.
     */
    public const PRICE_FIELDS = array('check_in', 'check_out', 'accommodation_type_id', 'adults', 'children', 'rate_plan_id', 'nightly_rate_override_cents');
    /**
     * Constructor.
     *
     * @param BookingEditTarget      $target            Requested complete target.
     * @param StayDetails            $stay              Parsed target stay.
     * @param DateTimeZone           $property_timezone Property timezone.
     * @param DateTimeImmutable|null $hold_expires_at Parsed UTC hold expiry.
     * @param array                  $changed_fields    Changed target fields.
     * @param int|null               $current_override  Uniform existing flat override.
     * @param StayPricingScope       $pricing_scope     What the edit does to the stored price.
     *
     * @phpstan-param list<string> $changed_fields
     */
    public function __construct(\AmeliaStay\Application\Booking\DTO\BookingEditTarget $target, StayDetails $stay, DateTimeZone $property_timezone, ?DateTimeImmutable $hold_expires_at, array $changed_fields, ?int $current_override, StayPricingScope $pricing_scope)
    {
        $this->target = $target;
        $this->stay = $stay;
        $this->property_timezone = $property_timezone;
        $this->hold_expires_at = $hold_expires_at;
        $this->changed_fields = $changed_fields;
        $this->current_override = $current_override;
        $this->pricing_scope = $pricing_scope;
    }
    /** Whether any price-bearing input changed. */
    public function changes_price(): bool
    {
        return array() !== \array_intersect($this->changed_fields, self::PRICE_FIELDS);
    }
    /** Whether the edit keeps the stored accommodation price and recalculates guest charges only. */
    public function retains_accommodation_price(): bool
    {
        return StayPricingScope::RetainedAccommodation() === $this->pricing_scope;
    }
}
