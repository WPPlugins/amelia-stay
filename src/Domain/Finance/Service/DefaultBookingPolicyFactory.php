<?php

/**
 * Builds the starter booking policy every property receives.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Finance\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Finance\Entity\CancellationPolicy;
use AmeliaStay\Domain\Finance\ValueObject\CancellationRule;
use AmeliaStay\Domain\Finance\ValueObject\DepositType;
use AmeliaStay\Domain\Finance\ValueObject\PenaltyType;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
/**
 * Pure factory: no deposit, pay at property, one rule at 0 days with no fee.
 */
final class DefaultBookingPolicyFactory
{
    /**
     * Unsaved "Free cancellation" policy for a property.
     *
     * @param EntityId $property_id Owning property.
     * @param string   $name        Display name (translated by the caller).
     */
    public static function free_cancellation(EntityId $property_id, string $name): CancellationPolicy
    {
        return new CancellationPolicy(null, $property_id, $name, DepositType::None(), '0', null, array(new CancellationRule(0, PenaltyType::None(), '0')));
    }
}
