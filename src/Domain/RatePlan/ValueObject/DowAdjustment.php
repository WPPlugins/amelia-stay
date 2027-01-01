<?php

/**
 * Day-of-week pricing adjustment value object.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\RatePlan\ValueObject;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\PricingException;
use AmeliaStay\Domain\Shared\ValueObject\ValueObject;
/**
 * Per-day-of-week multiplier map stored as JSON on `amst_rate_plans`.
 *
 * NULL means no DOW adjustment (all multipliers treated as 1.0).
 * When non-null, all seven day keys must be present with positive decimal values.
 */
final class DowAdjustment implements ValueObject
{
    /**
     * Valid day-of-week keys matching the DB schema.
     *
     * @var string[]
     */
    private const DAYS = array('monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday');
    /**
     * Nullable associative map of day => multiplier.
     *
     * @var array<string, float>|null
     */
    private ?array $data;
    /**
     * Constructor.
     *
     * @param array<string, float|int|string>|null $data DOW multiplier map or null.
     *
     * @throws PricingException When structure is invalid.
     */
    public function __construct(?array $data)
    {
        if (null === $data) {
            $this->data = null;
            return;
        }
        if (\count($data) !== 7) {
            throw new PricingException('DOW adjustment must contain exactly 7 day keys.', 'ameliastay_rate_plan_invalid_field', 422, array('field' => 'dow_adjustment'));
        }
        $validated = array();
        foreach (self::DAYS as $day) {
            if (!\array_key_exists($day, $data)) {
                throw new PricingException(\sprintf('DOW adjustment missing key: %s.', \esc_html($day)), 'ameliastay_rate_plan_invalid_field', 422, array('field' => 'dow_adjustment'));
            }
            $multiplier = $data[$day];
            if (!\is_numeric($multiplier)) {
                throw new PricingException(\sprintf('DOW multiplier for %s must be numeric.', \esc_html($day)), 'ameliastay_rate_plan_invalid_field', 422, array('field' => 'dow_adjustment'));
            }
            $float = (float) $multiplier;
            if ($float <= 0.0) {
                throw new PricingException(\sprintf('DOW multiplier for %s must be positive.', \esc_html($day)), 'ameliastay_rate_plan_invalid_field', 422, array('field' => 'dow_adjustment'));
            }
            $validated[$day] = $float;
        }
        $this->data = $validated;
    }
    /**
     * Create from a JSON string (DB column).
     *
     * @param string|null $json JSON string or null.
     *
     * @return self
     *
     * @throws PricingException When JSON is invalid.
     */
    public static function from_json(?string $json): self
    {
        if (null === $json || '' === $json) {
            return new self(null);
        }
        $decoded = \json_decode($json, \true);
        if (!\is_array($decoded)) {
            throw new PricingException('Invalid DOW adjustment JSON.', 'ameliastay_rate_plan_invalid_field', 422, array('field' => 'dow_adjustment'));
        }
        return new self($decoded);
    }
    /**
     * Return the multiplier for a specific day of the week.
     *
     * @param string $day_of_week Lowercase full day name (e.g. "monday").
     *
     * @return float Multiplier (1.0 when no adjustment set).
     */
    public function multiplier_for(string $day_of_week): float
    {
        if (null === $this->data) {
            return 1.0;
        }
        $day = \strtolower($day_of_week);
        return $this->data[$day] ?? 1.0;
    }
    /**
     * Return the raw array or null.
     *
     * @return array<string, float>|null
     */
    public function to_array(): ?array
    {
        return $this->data;
    }
    /**
     * Encode to JSON string for DB storage.
     *
     * @return string|null
     */
    public function to_json(): ?string
    {
        if (null === $this->data) {
            return null;
        }
        $encoded = \json_encode($this->data);
        return \false === $encoded ? null : $encoded;
    }
    /**
     * Whether this adjustment is empty (null).
     */
    public function is_null(): bool
    {
        return null === $this->data;
    }
    /**
     * Structural equality comparison.
     *
     * @param object $other Other object.
     *
     * @return bool
     */
    public function equals(object $other): bool
    {
        return $other instanceof self && $this->data === $other->data;
    }
}
