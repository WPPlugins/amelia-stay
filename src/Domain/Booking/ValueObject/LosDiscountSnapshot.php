<?php

/**
 * Frozen length-of-stay configuration and calculation at booking time.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Booking\ValueObject;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use InvalidArgumentException;
use JsonException;
/**
 * The length-of-stay discount a booking was priced with: all tiers, even when the stay has not
 * reached a tier or has no discount, and the result. It gives the price lines of the booking and
 * keeps its price when an edit changes the guests alone.
 */
final class LosDiscountSnapshot
{
    /**
     * @var int
     * @readonly
     */
    public int $rate_plan_id;
    /**
     * @var int
     * @readonly
     */
    public int $source_rate_plan_id;
    /**
     * @var FrozenLosTiers
     * @readonly
     */
    public \AmeliaStay\Domain\Booking\ValueObject\FrozenLosTiers $configuration;
    /**
     * @var array{min_nights: int, value: int}|null
     * @readonly
     */
    public ?array $applied;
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
     * Validate a calculation before persisting its immutable snapshot.
     *
     * @param int                                     $rate_plan_id Booked rate plan.
     * @param int                                     $source_rate_plan_id Root supplying tiers.
     * @param FrozenLosTiers                          $configuration Frozen tier configuration.
     * @param array{min_nights: int, value: int}|null $applied Applied tier.
     * @param int                                     $discount_cents Actual discount.
     * @param int                                     $subtotal_before_cents Gross subtotal.
     * @throws InvalidArgumentException When the calculation is inconsistent.
     */
    public function __construct(int $rate_plan_id, int $source_rate_plan_id, \AmeliaStay\Domain\Booking\ValueObject\FrozenLosTiers $configuration, ?array $applied, int $discount_cents, int $subtotal_before_cents)
    {
        $this->rate_plan_id = $rate_plan_id;
        $this->source_rate_plan_id = $source_rate_plan_id;
        $this->configuration = $configuration;
        $this->applied = $applied;
        $this->discount_cents = $discount_cents;
        $this->subtotal_before_cents = $subtotal_before_cents;
        new EntityId($rate_plan_id);
        new EntityId($source_rate_plan_id);
        if ($discount_cents < 0 || $subtotal_before_cents < $discount_cents) {
            throw new InvalidArgumentException('Invalid length-of-stay discount totals.');
        }
        if ((0 === $discount_cents) !== (null === $applied)) {
            throw new InvalidArgumentException('An applied tier requires a positive discount.');
        }
        if (null !== $applied && !in_array($applied, $configuration->to_array()['tiers'], \true)) {
            throw new InvalidArgumentException('Applied tier must belong to the frozen configuration.');
        }
    }
    /**
     * Stable booking-time persistence shape.
     *
     * @return array<string, mixed>
     */
    public function to_array(): array
    {
        return array_merge(array('rate_plan_id' => $this->rate_plan_id, 'source_rate_plan_id' => $this->source_rate_plan_id), $this->configuration->to_array(), array('applied' => $this->applied, 'discount_cents' => $this->discount_cents, 'subtotal_before_cents' => $this->subtotal_before_cents));
    }
    /** Encode the validated snapshot. */
    public function to_json(): string
    {
        return json_encode($this->to_array(), \JSON_THROW_ON_ERROR);
    }
    /**
     * Parse the nullable booking column without consulting today's rate plan.
     *
     * @param string|null $json Stored snapshot.
     * @throws InvalidArgumentException When JSON or required snapshot fields are malformed.
     */
    public static function from_json(?string $json): ?self
    {
        if (null === $json || '' === $json) {
            return null;
        }
        try {
            $data = json_decode($json, \true, 512, \JSON_THROW_ON_ERROR);
        } catch (JsonException $error) {
            $invalid = new InvalidArgumentException('Invalid length-of-stay snapshot JSON.', 0, $error);
            throw $invalid;
        }
        if (!is_array($data)) {
            throw new InvalidArgumentException('Invalid length-of-stay snapshot.');
        }
        self::assert_integer_fields($data);
        if (!array_key_exists('applied', $data) || null !== $data['applied'] && !is_array($data['applied'])) {
            throw new InvalidArgumentException('Invalid applied length-of-stay tier.');
        }
        return new self($data['rate_plan_id'], $data['source_rate_plan_id'], \AmeliaStay\Domain\Booking\ValueObject\FrozenLosTiers::from_array($data), $data['applied'], $data['discount_cents'], $data['subtotal_before_cents']);
    }
    /**
     * Reject malformed integer fields before constructing the frozen calculation.
     *
     * @param array<string, mixed> $data Decoded snapshot.
     * @throws InvalidArgumentException When a required integer is missing or invalid.
     */
    private static function assert_integer_fields(array $data): void
    {
        foreach (array('rate_plan_id', 'source_rate_plan_id', 'discount_cents', 'subtotal_before_cents') as $key) {
            if (!isset($data[$key]) || !is_int($data[$key])) {
                throw new InvalidArgumentException('Invalid length-of-stay snapshot integer.');
            }
        }
    }
}
