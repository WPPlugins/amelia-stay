<?php

/**
 * New price of a calendar change as staff review it before they save.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\DTO;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Availability\ValueObject\NightlyRateAmount;
use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Domain\Booking\Service\BookingNightlyRateComparison;
use AmeliaStay\Domain\Booking\ValueObject\RequestFingerprint;
use AmeliaStay\Domain\Exception\BookingException;
/**
 * The preview and the save calculate the review the same way, under the same locks and before the
 * booking is changed. The version the preview hands out names both the booking version and the
 * reviewed price, so a save at any other price is refused and staff see a new preview.
 */
final class CalendarPriceReview
{
    /**
     * @var array<string, mixed>
     * @readonly
     */
    public array $price_change;
    /**
     * @var array<string, mixed>
     * @readonly
     */
    private array $breakdown;
    /** Between the booking version and the price fingerprint; no timestamp contains it. */
    private const SEPARATOR = '|';
    /**
     * Constructor.
     *
     * @param array<string,mixed> $price_change Price change shown to staff.
     * @param array<string,mixed> $breakdown    Amounts behind the new total.
     */
    private function __construct(array $price_change, array $breakdown)
    {
        $this->price_change = $price_change;
        $this->breakdown = $breakdown;
    }
    /**
     * Review of a calculated price; read before it is applied to the booking.
     *
     * @param Booking             $booking       Booking as stored.
     * @param array<string,mixed> $pricing       Calculated price of the changed stay.
     * @param NightlyRateAmount[] $nightly_rates Nightly rates of the changed stay.
     */
    public static function of(Booking $booking, array $pricing, array $nightly_rates): self
    {
        $price = $pricing['accommodation_price'];
        $old = $booking->financials->get_total_amount_cents();
        $nights = array();
        foreach ($nightly_rates as $night) {
            $nights[$night->date()] = $night->amount_cents();
        }
        return new self(array('currency' => $booking->financials->get_currency(), 'old_total_cents' => $old, 'new_total_cents' => $pricing['new_total_cents'], 'difference_cents' => $pricing['new_total_cents'] - $old, 'nightly_rates_changed' => BookingNightlyRateComparison::changed($booking->items, $nightly_rates), 'coupon' => $price->coupon_fields()['coupon'], 'removed_discounts' => \AmeliaStay\Application\Booking\DTO\BookingRemovedDiscounts::from($booking, $price)), array('tax_cents' => $pricing['new_tax_cents'], 'fee_cents' => $pricing['new_fee_cents'], 'extras_cents' => $pricing['extras']->total_cents(), 'discount_cents' => $price->los['discount_cents'], 'coupon_cleared' => $price->coupon->clears_booked, 'nights' => $nights));
    }
    /**
     * Version of a preview: the booking version, with the reviewed price when the change has one.
     *
     * @param string    $booking_version Version of the previewed booking.
     * @param self|null $review          Reviewed price; null when the change keeps the price.
     */
    public static function version(string $booking_version, ?self $review): string
    {
        return null === $review ? $booking_version : $booking_version . self::SEPARATOR . $review->fingerprint();
    }
    /**
     * Booking version inside a preview version.
     *
     * @param string|null $version Version handed out by the preview; null without a preview.
     */
    public static function booking_version(?string $version): ?string
    {
        return null === $version ? null : \explode(self::SEPARATOR, $version, 2)[0];
    }
    /**
     * Refuse a price other than the one reviewed.
     *
     * @param string|null $version Version handed out by the preview; null without a preview.
     * @throws BookingException When the price was not reviewed or has changed since.
     */
    public function assert_reviewed(?string $version): void
    {
        if (null === $version || \hash_equals($this->fingerprint(), \explode(self::SEPARATOR, $version, 2)[1] ?? '')) {
            return;
        }
        throw new BookingException(\esc_html__('Calendar preview expired or changed.', 'amelia-stay'), 'ameliastay_calendar_preview_expired', 409);
    }
    /** Digest of everything the reviewed price is made of. */
    private function fingerprint(): string
    {
        return RequestFingerprint::of(array($this->price_change, $this->breakdown))->value();
    }
}
