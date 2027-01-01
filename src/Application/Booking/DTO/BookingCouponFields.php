<?php

/**
 * Coupon read shape shared by the quote and every booking view.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\DTO;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Domain\Booking\ValueObject\CouponApplication;
/**
 * The `coupon` field next to `los_discount` (AMST-434 §4.1).
 *
 * `{code, discount_type, discount_value, amount_cents}` or null when no coupon applies. A stored
 * booking is read from its frozen coupon snapshot, never from the current coupon settings.
 */
final class BookingCouponFields
{
    /**
     * Discount types a snapshot may carry.
     *
     * @var list<string>
     */
    private const TYPES = array('percentage', 'fixed_amount');
    /**
     * Read a stored booking.
     *
     * @param Booking $booking Aggregate.
     * @return array{coupon: array{code:string,discount_type:string,discount_value:int|float,amount_cents:int}|null}
     */
    public static function from_booking(Booking $booking): array
    {
        return self::from_snapshot($booking->snapshots->coupon);
    }
    /**
     * Serialize the coupon a quote applied.
     *
     * @param CouponApplication|null $application Coupon applied after the length-of-stay discount.
     * @return array{coupon: array{code:string,discount_type:string,discount_value:int|float,amount_cents:int}|null}
     */
    public static function from_application(?CouponApplication $application): array
    {
        return array('coupon' => null === $application ? null : self::shape($application->to_array()));
    }
    /**
     * Serialize a stored snapshot; a missing or malformed one gives null.
     *
     * @param string|null $json JSON of {@see CouponApplication::to_array()}.
     * @return array{coupon: array{code:string,discount_type:string,discount_value:int|float,amount_cents:int}|null}
     */
    public static function from_snapshot(?string $json): array
    {
        $data = null === $json || '' === $json ? null : \json_decode($json, \true);
        return array('coupon' => \is_array($data) ? self::shape($data) : null);
    }
    /**
     * Public fields of one application, or null when they are not a usable coupon.
     *
     * @param array<mixed> $data Application fields.
     * @return array{code:string,discount_type:string,discount_value:int|float,amount_cents:int}|null
     */
    private static function shape(array $data): ?array
    {
        $code = $data['code'] ?? null;
        $type = $data['discount_type'] ?? null;
        $value = $data['discount_value'] ?? null;
        $amount = $data['discount_amount_cents'] ?? null;
        if (!\is_string($code) || '' === $code || !\in_array($type, self::TYPES, \true) || !\is_numeric($value) || !\is_int($amount) || $amount <= 0) {
            return null;
        }
        return array('code' => $code, 'discount_type' => $type, 'discount_value' => self::number((float) $value), 'amount_cents' => $amount);
    }
    /**
     * A whole value as an integer (10, not 10.0), a fraction as it is.
     *
     * @param float $value Stored discount value.
     * @return float|int
     */
    private static function number(float $value)
    {
        return \floor($value) === $value ? (int) $value : $value;
    }
}
