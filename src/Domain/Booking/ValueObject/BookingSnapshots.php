<?php

/**
 * Booking persisted snapshot values.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Booking\ValueObject;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\RatePlan\ValueObject\MealPlan;
/**
 * Frozen booking-time snapshots used by finance workflows.
 */
final class BookingSnapshots
{
    /**
     * @var string|null
     */
    public ?string $cancellation_policy = null;
    /**
     * @var string|null
     */
    public ?string $charge = null;
    /**
     * @var int|null
     */
    public ?int $balance_due_days = null;
    /**
     * @var string|null
     */
    public ?string $coupon = null;
    /**
     * @var string|null
     */
    public ?string $los_discount = null;
    /**
     * Constructor.
     *
     * @param string|null $cancellation_policy Cancellation policy snapshot JSON.
     * @param string|null $charge              Charge calculation snapshot JSON.
     * @param int|null    $balance_due_days    Balance due offset.
     * @param string|null $coupon              Applied coupon snapshot JSON.
     * @param string|null $los_discount        Frozen LOS tier snapshot JSON.
     */
    public function __construct(?string $cancellation_policy = null, ?string $charge = null, ?int $balance_due_days = null, ?string $coupon = null, ?string $los_discount = null)
    {
        $this->cancellation_policy = $cancellation_policy;
        $this->charge = $charge;
        $this->balance_due_days = $balance_due_days;
        $this->coupon = $coupon;
        $this->los_discount = $los_discount;
    }
    /**
     * Rehydrate from a bookings row; empty strings mean no snapshot.
     *
     * @param array<string, mixed> $row Associative row from wpdb.
     */
    public static function from_persistence(array $row): self
    {
        $text = static fn($value): ?string => \is_string($value) && '' !== $value ? $value : null;
        return new self($text($row['cancellation_policy_snapshot'] ?? null), $text($row['charge_snapshot'] ?? null), isset($row['balance_due_days_before']) ? (int) $row['balance_due_days_before'] : null, $text($row['coupon_snapshot'] ?? null), $text($row['los_discount_snapshot'] ?? null));
    }
    /**
     * Name of the booking policy frozen at booking time.
     *
     * @return string Policy name, or an empty string without a readable snapshot.
     */
    public function policy_name(): string
    {
        $policy = $this->policy_snapshot()['policy'] ?? null;
        return \is_array($policy) && isset($policy['name']) && \is_string($policy['name']) ? $policy['name'] : '';
    }
    /**
     * Meal plan key of the booking's rate plan, frozen at booking time (AMST-299).
     *
     * @return string|null The key, or null when the plan had none, the snapshot predates meal plans or is unreadable.
     */
    public function meal_plan(): ?string
    {
        return ($nullsafeVariable1 = MealPlan::from_storage($this->policy_snapshot()['meal_plan'] ?? null)) ? $nullsafeVariable1->value : null;
    }
    /**
     * Decoded booking policy snapshot.
     *
     * @return array<mixed> Decoded JSON object, or an empty array without a readable snapshot.
     */
    private function policy_snapshot(): array
    {
        if (null === $this->cancellation_policy || '' === $this->cancellation_policy) {
            return array();
        }
        try {
            $data = \json_decode($this->cancellation_policy, \true, 10, \JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            return array();
        }
        return \is_array($data) ? $data : array();
    }
}
