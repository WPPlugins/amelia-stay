<?php

/**
 * Outcome of a single-stay availability check.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Availability\ValueObject;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Restriction\ValueObject\RestrictionViolation;
/**
 * Immutable result: inventory + restrictions + optional nightly breakdown.
 */
final class AvailabilityResult
{
    /**
     * @var bool
     */
    private bool $available;
    /**
     * @var int
     */
    private int $available_units;
    /**
     * @var array<int, NightlyRateAmount>
     */
    private array $nightly_rates;
    /**
     * @var int
     */
    private int $total_amount_cents;
    /**
     * @var array<int, RestrictionViolation>
     */
    private array $violations;
    /**
     * @var string|null
     */
    private ?string $unavailable_reason = null;
    /**
     * Internal constructor; prefer {@see self::create_available()} / {@see self::create_unavailable()}.
     *
     * @param bool                             $available          Whether the stay can be sold.
     * @param int                              $available_units    Tightest-night remaining units (0 when unavailable).
     * @param array<int, NightlyRateAmount>    $nightly_rates      Nightly lines when available.
     * @param int                              $total_amount_cents Sum of nightly adjusted amounts.
     * @param array<int, RestrictionViolation> $violations         Restriction violations when unavailable.
     * @param string|null                      $unavailable_reason Primary machine code when not available.
     */
    public function __construct(bool $available, int $available_units, array $nightly_rates, int $total_amount_cents, array $violations, ?string $unavailable_reason = null)
    {
        $this->available = $available;
        $this->available_units = $available_units;
        $this->nightly_rates = $nightly_rates;
        $this->total_amount_cents = $total_amount_cents;
        $this->violations = $violations;
        $this->unavailable_reason = $unavailable_reason;
    }
    /**
     * Successful availability with nightly rates.
     *
     * @param int   $available_units Tightest-night remaining units.
     * @param array $nightly_rates   NightlyRateAmount lines.
     * @param int   $total_cents     Total minor units.
     */
    public static function create_available(int $available_units, array $nightly_rates, int $total_cents): self
    {
        return new self(\true, $available_units, $nightly_rates, $total_cents, array(), null);
    }
    /**
     * Unavailable stay (inventory, restrictions, or missing rates).
     *
     * @param int    $available_units Units on tightest night (may be > 0 when only rates or restrictions fail).
     * @param array  $violations      RestrictionViolation rows when restricted.
     * @param string $reason          Primary reason code.
     */
    public static function create_unavailable(int $available_units, array $violations, string $reason): self
    {
        return new self(\false, $available_units, array(), 0, $violations, $reason);
    }
    /**
     * Whether the stay can be sold.
     */
    public function is_available(): bool
    {
        return $this->available;
    }
    /**
     * Tightest-night remaining units.
     */
    public function available_units(): int
    {
        return $this->available_units;
    }
    /**
     * Nightly rate lines when available.
     *
     * @return array
     */
    public function nightly_rates(): array
    {
        return $this->nightly_rates;
    }
    /**
     * Sum of nightly amounts in minor units.
     */
    public function total_amount_cents(): int
    {
        return $this->total_amount_cents;
    }
    /**
     * Restriction or occupancy violations.
     *
     * @return array
     */
    public function violations(): array
    {
        return $this->violations;
    }
    /**
     * Primary machine code when not available.
     */
    public function unavailable_reason(): ?string
    {
        return $this->unavailable_reason;
    }
    /** Whether the stay would have inventory if live holds ended. */
    public function held_only(): bool
    {
        return \AmeliaStay\Domain\Availability\ValueObject\AvailabilityReasons::NO_ACCOMMODATIONS === $this->unavailable_reason && \true === ((($nullsafeVariable1 = $this->violations[0] ?? null) ? $nullsafeVariable1->get_detail() : null)['held'] ?? \false);
    }
}
