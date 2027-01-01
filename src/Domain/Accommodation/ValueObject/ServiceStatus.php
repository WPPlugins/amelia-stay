<?php

/**
 * Accommodation operational service status.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Accommodation\ValueObject;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Shared\ValueObject\ValueObject;
/**
 * Date-ranged operational conditions shown on the room timeline.
 */
final class ServiceStatus extends \AmeliaStay\Support\BackedEnum implements ValueObject
{
    public static function OutOfOrder()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('OutOfOrder', 'out_of_order');
        }
        return $instance;
    }
    public static function OutOfService()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('OutOfService', 'out_of_service');
        }
        return $instance;
    }
    public static function cases(): array
    {
        return [self::OutOfOrder(), self::OutOfService()];
    }
    /**
     * Whether this status removes the room from sellable inventory.
     */
    public function blocks_inventory(): bool
    {
        return self::OutOfOrder() === $this;
    }
    /**
     * Whether the structured reason is meaningful for this status.
     *
     * @param ServicePeriodReason $reason Structured service-period reason.
     */
    public function allows_reason(\AmeliaStay\Domain\Accommodation\ValueObject\ServicePeriodReason $reason): bool
    {
        return self::OutOfService() !== $this || \AmeliaStay\Domain\Accommodation\ValueObject\ServicePeriodReason::OwnerBlock() !== $reason;
    }
    /**
     * Structural equality.
     *
     * @param object $other Other value.
     */
    public function equals(object $other): bool
    {
        return $other instanceof self && $this === $other;
    }
}
