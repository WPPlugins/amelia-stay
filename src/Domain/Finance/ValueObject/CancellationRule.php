<?php

/**
 * Single ordered cancellation rule (penalty by days-before threshold).
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Finance\ValueObject;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\FinanceException;
use AmeliaStay\Domain\Shared\ValueObject\ValueObject;
/**
 * Immutable rule row; `penalty_value` meaning depends on {@see PenaltyType}.
 */
final class CancellationRule implements ValueObject
{
    /**
     * Fixed-point scale of penalty values (DECIMAL(10,4)).
     */
    public const VALUE_SCALE = 10000;
    /**
     * Scaled value representing 100 percent.
     */
    private const MAX_PERCENTAGE_SCALED = 100 * self::VALUE_SCALE;
    /**
     * Days-before-check-in threshold (0 = day of arrival).
     *
     * @var int
     */
    private int $days_before_checkin;
    /**
     * Penalty kind.
     *
     * @var PenaltyType
     */
    private \AmeliaStay\Domain\Finance\ValueObject\PenaltyType $penalty_type;
    /**
     * Decimal payload: percent (0–100), nights count, or ignored for none/full.
     *
     * @var string
     */
    private string $penalty_value;
    /**
     * Constructor.
     *
     * @param int         $days_before_checkin Threshold.
     * @param PenaltyType $penalty_type        Penalty kind.
     * @param string      $penalty_value       Decimal string from persistence.
     *
     * @throws FinanceException When invalid.
     */
    public function __construct(int $days_before_checkin, \AmeliaStay\Domain\Finance\ValueObject\PenaltyType $penalty_type, string $penalty_value)
    {
        if ($days_before_checkin < 0) {
            throw new FinanceException('Rule days_before_checkin must be non-negative.', 'ameliastay_finance_invalid_field', 422, array('field' => 'days_before_checkin'));
        }
        $penalty_value = \trim($penalty_value);
        self::assert_penalty_value($penalty_type, $penalty_value);
        $this->days_before_checkin = $days_before_checkin;
        $this->penalty_type = $penalty_type;
        $this->penalty_value = $penalty_value;
    }
    /**
     * Days-before threshold.
     */
    public function days_before_checkin(): int
    {
        return $this->days_before_checkin;
    }
    /**
     * Penalty type.
     */
    public function penalty_type(): \AmeliaStay\Domain\Finance\ValueObject\PenaltyType
    {
        return $this->penalty_type;
    }
    /**
     * Raw penalty value string.
     */
    public function penalty_value(): string
    {
        return $this->penalty_value;
    }
    /**
     * Penalty value as an integer in ten-thousandths (e.g. "12.5" => 125000).
     */
    public function penalty_value_scaled(): int
    {
        return self::scaled($this->penalty_value);
    }
    /**
     * Validate the penalty value for the given type.
     *
     * Percentages must be within 0–100; nights must be a whole number of at least one.
     *
     * @param PenaltyType $penalty_type  Penalty kind.
     * @param string      $penalty_value Trimmed decimal string.
     *
     * @throws FinanceException When the value is malformed or out of range.
     */
    private static function assert_penalty_value(\AmeliaStay\Domain\Finance\ValueObject\PenaltyType $penalty_type, string $penalty_value): void
    {
        if (1 !== \preg_match('/^\d{1,6}(\.\d{1,4})?$/', $penalty_value)) {
            throw self::invalid_penalty_value('Rule penalty_value must be a non-negative decimal with up to 4 decimal places.');
        }
        $scaled = self::scaled($penalty_value);
        if (\AmeliaStay\Domain\Finance\ValueObject\PenaltyType::Percentage() === $penalty_type && $scaled > self::MAX_PERCENTAGE_SCALED) {
            throw self::invalid_penalty_value('Percentage penalty must be between 0 and 100.');
        }
        if (\AmeliaStay\Domain\Finance\ValueObject\PenaltyType::Nights() === $penalty_type && ($scaled < self::VALUE_SCALE || 0 !== $scaled % self::VALUE_SCALE)) {
            throw self::invalid_penalty_value('Nights penalty must be a whole number of at least 1.');
        }
    }
    /**
     * Convert a validated decimal string to ten-thousandths.
     *
     * @param string $decimal Validated decimal string.
     */
    private static function scaled(string $decimal): int
    {
        $parts = \explode('.', $decimal, 2);
        $fraction = \str_pad($parts[1] ?? '', 4, '0');
        return (int) $parts[0] * self::VALUE_SCALE + (int) \substr($fraction, 0, 4);
    }
    /**
     * Build the penalty value validation exception.
     *
     * @param string $message Error message.
     */
    private static function invalid_penalty_value(string $message): FinanceException
    {
        return new FinanceException($message, 'ameliastay_finance_invalid_field', 422, array('field' => 'penalty_value'));
    }
    /**
     * API / snapshot row shape.
     *
     * @return array<string, mixed>
     */
    public function to_array(): array
    {
        return array('days_before_checkin' => $this->days_before_checkin, 'penalty_type' => $this->penalty_type->value(), 'penalty_value' => $this->penalty_value);
    }
    /**
     * Structural equality comparison.
     *
     * @param object $other Other.
     */
    public function equals(object $other): bool
    {
        return $other instanceof self && $this->days_before_checkin === $other->days_before_checkin && $this->penalty_type->equals($other->penalty_type) && $this->penalty_value === $other->penalty_value;
    }
}
