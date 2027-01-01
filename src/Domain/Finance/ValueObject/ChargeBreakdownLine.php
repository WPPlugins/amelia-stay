<?php

/**
 * One applied tax or fee line in a calculation result.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Finance\ValueObject;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Shared\ValueObject\Money;
/**
 * Immutable line item for charge breakdown tables and snapshots.
 */
final class ChargeBreakdownLine
{
    /**
     * @var int
     */
    private int $rule_id;
    /**
     * @var string
     */
    private string $rule_name;
    /**
     * @var ChargeKind
     */
    private \AmeliaStay\Domain\Finance\ValueObject\ChargeKind $kind;
    /**
     * @var string
     */
    private string $charge_type;
    /**
     * @var bool
     */
    private bool $is_inclusive;
    /**
     * @var Money
     */
    private Money $base_amount;
    /**
     * @var Money
     */
    private Money $amount;
    /**
     * @var array<string, mixed>
     */
    private array $calculation = array();
    /**
     * Constructor.
     *
     * @param int                  $rule_id      Rule id (0 when not persisted).
     * @param string               $rule_name    Display title at calculation time.
     * @param ChargeKind           $kind         Tax or fee.
     * @param string               $charge_type  {@see ChargeType} value string.
     * @param bool                 $is_inclusive Whether this line is display-only for inclusive taxes.
     * @param Money                $base_amount  Base the rule was applied to.
     * @param Money                $amount      Computed amount for this rule.
     * @param array<string, mixed> $calculation Transparent calculation metadata.
     */
    public function __construct(int $rule_id, string $rule_name, \AmeliaStay\Domain\Finance\ValueObject\ChargeKind $kind, string $charge_type, bool $is_inclusive, Money $base_amount, Money $amount, array $calculation = array())
    {
        $this->rule_id = $rule_id;
        $this->rule_name = $rule_name;
        $this->kind = $kind;
        $this->charge_type = $charge_type;
        $this->is_inclusive = $is_inclusive;
        $this->base_amount = $base_amount;
        $this->amount = $amount;
        $this->calculation = $calculation;
    }
    /**
     * Get source rule id.
     */
    public function rule_id(): int
    {
        return $this->rule_id;
    }
    /**
     * Get rule display name.
     */
    public function rule_name(): string
    {
        return $this->rule_name;
    }
    /**
     * Get line kind.
     */
    public function kind(): \AmeliaStay\Domain\Finance\ValueObject\ChargeKind
    {
        return $this->kind;
    }
    /**
     * Get calculation type.
     */
    public function charge_type(): string
    {
        return $this->charge_type;
    }
    /**
     * Whether this line is included in accommodation subtotal.
     */
    public function is_inclusive(): bool
    {
        return $this->is_inclusive;
    }
    /**
     * Get calculation base amount.
     */
    public function base_amount(): Money
    {
        return $this->base_amount;
    }
    /**
     * Get calculated charge amount.
     */
    public function amount(): Money
    {
        return $this->amount;
    }
    /**
     * Backwards-compatible alias while booking/preview code is migrated.
     */
    public function tax_amount(): Money
    {
        return $this->amount;
    }
    /**
     * Get transparent calculation metadata.
     *
     * @return array<string, mixed>
     */
    public function calculation(): array
    {
        return $this->calculation;
    }
}
