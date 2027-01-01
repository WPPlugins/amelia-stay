<?php

/**
 * Coupon application result value object.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Booking\ValueObject;

defined( 'ABSPATH' ) || exit;

/**
 * Immutable output produced when a coupon is applied.
 */
final class CouponApplication
{
    /**
     * @var int
     * @readonly
     */
    public int $coupon_id;
    /**
     * @var string
     * @readonly
     */
    public string $code;
    /**
     * @var string
     * @readonly
     */
    public string $discount_type;
    /**
     * @var float
     * @readonly
     */
    public float $discount_value;
    /**
     * @var int
     * @readonly
     */
    public int $discount_amount_cents;
    /**
     * @var int
     * @readonly
     */
    public int $subtotal_before_cents;
    /**
     * @var int
     * @readonly
     */
    public int $subtotal_after_cents;
    /**
     * Constructor.
     *
     * @param int    $coupon_id             Coupon id.
     * @param string $code                  Coupon code.
     * @param string $discount_type         Discount type.
     * @param float  $discount_value        Raw coupon discount value.
     * @param int    $discount_amount_cents Final applied discount in cents.
     * @param int    $subtotal_before_cents Price before discount in cents.
     * @param int    $subtotal_after_cents  Price after discount in cents.
     */
    public function __construct(int $coupon_id, string $code, string $discount_type, float $discount_value, int $discount_amount_cents, int $subtotal_before_cents, int $subtotal_after_cents)
    {
        $this->coupon_id = $coupon_id;
        $this->code = $code;
        $this->discount_type = $discount_type;
        $this->discount_value = $discount_value;
        $this->discount_amount_cents = $discount_amount_cents;
        $this->subtotal_before_cents = $subtotal_before_cents;
        $this->subtotal_after_cents = $subtotal_after_cents;
    }
    /**
     * Read a stored `coupon_snapshot` without consulting the coupons table.
     *
     * Returns null for a missing snapshot and for one that does not have the shape
     * {@see self::to_array()} writes, so a broken snapshot is never repriced (AMST-432 D7).
     *
     * @param string|null $json Stored snapshot.
     */
    public static function from_json(?string $json): ?self
    {
        if (null === $json || '' === $json) {
            return null;
        }
        try {
            $data = \json_decode($json, \true, 512, \JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            return null;
        }
        return \is_array($data) && self::is_stored_shape($data) ? new self($data['coupon_id'], $data['code'], $data['discount_type'], (float) $data['discount_value'], $data['discount_amount_cents'], $data['subtotal_before_cents'], $data['subtotal_after_cents']) : null;
    }
    /**
     * Snapshot JSON, the same text the repository stores.
     *
     * @throws \JsonException When the payload cannot be encoded.
     */
    public function to_json(): string
    {
        return \json_encode($this->to_array(), \JSON_THROW_ON_ERROR);
    }
    /**
     * Whether decoded data has every field {@see self::to_array()} writes, with usable types.
     *
     * @param array<mixed> $data Decoded snapshot.
     */
    private static function is_stored_shape(array $data): bool
    {
        foreach (array('coupon_id', 'discount_amount_cents', 'subtotal_before_cents', 'subtotal_after_cents') as $key) {
            if (!\is_int($data[$key] ?? null)) {
                return \false;
            }
        }
        $code = $data['code'] ?? null;
        return \is_string($code) && '' !== $code && \in_array($data['discount_type'] ?? null, array('percentage', 'fixed_amount'), \true) && \is_numeric($data['discount_value'] ?? null);
    }
    /**
     * Human-readable description of the applied discount.
     */
    public function description(): string
    {
        if ('percentage' === $this->discount_type) {
            $value = rtrim(rtrim(number_format($this->discount_value, 2, '.', ''), '0'), '.');
            return sprintf('%s%% off', $value);
        }
        $major = $this->discount_amount_cents / 100;
        $fmt = number_format($major, 2, '.', '');
        if (substr_compare($fmt, '.00', -strlen('.00')) === 0) {
            $fmt = (string) substr($fmt, 0, -3);
        }
        return sprintf('€%s off', $fmt);
    }
    /**
     * Serialize as a stable API payload.
     *
     * @return array<string, mixed>
     */
    public function to_array(): array
    {
        return array('coupon_id' => $this->coupon_id, 'code' => $this->code, 'discount_type' => $this->discount_type, 'discount_value' => $this->discount_value, 'discount_amount_cents' => $this->discount_amount_cents, 'subtotal_before_cents' => $this->subtotal_before_cents, 'subtotal_after_cents' => $this->subtotal_after_cents, 'description' => $this->description());
    }
}
