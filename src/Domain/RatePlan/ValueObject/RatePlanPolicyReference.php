<?php

/**
 * Booking policy reference of a rate plan.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\RatePlan\ValueObject;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use AmeliaStay\Domain\Shared\ValueObject\ValueObject;
/**
 * Explicit policy id (null = property default) and whether a policy resolves for new bookings.
 *
 * Resolvability is read from persistence (plan policy set, or the property has a default).
 * When not hydrated it defaults to true; booking creation remains the hard guard.
 */
final class RatePlanPolicyReference implements ValueObject
{
    /**
     * @var EntityId|null
     * @readonly
     */
    private ?EntityId $policy_id;
    /**
     * @var bool
     * @readonly
     */
    private bool $resolvable = \true;
    /**
     * Constructor.
     *
     * @param EntityId|null $policy_id  Explicit policy, or null for the property default.
     * @param bool          $resolvable Whether a booking policy resolves for this plan.
     */
    public function __construct(?EntityId $policy_id, bool $resolvable = \true)
    {
        $this->policy_id = $policy_id;
        $this->resolvable = $resolvable;
    }
    /**
     * Explicit policy id, or null for the property default.
     */
    public function policy_id(): ?EntityId
    {
        return $this->policy_id;
    }
    /**
     * Explicit policy id as int, or null.
     */
    public function policy_id_int(): ?int
    {
        return null !== $this->policy_id ? $this->policy_id->to_int() : null;
    }
    /**
     * Whether a booking policy resolves (explicit policy or property default exists).
     */
    public function is_resolvable(): bool
    {
        return $this->resolvable;
    }
    /**
     * Copy with a new explicit policy id; an explicit id always resolves.
     *
     * @param EntityId|null $policy_id New policy id or null for the property default.
     */
    public function with_policy_id(?EntityId $policy_id): self
    {
        return new self($policy_id, null !== $policy_id || $this->resolvable);
    }
    /**
     * Structural equality comparison.
     *
     * @param object $other Other value.
     */
    public function equals(object $other): bool
    {
        return $other instanceof self && $this->policy_id_int() === $other->policy_id_int() && $this->resolvable === $other->resolvable;
    }
}
