<?php

/**
 * What a booking obligation is for.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Payment\ValueObject;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Shared\ValueObject\ValueObject;
/**
 * Kinds of amounts a guest owes besides the stay itself, and the adjustments that reduce them.
 */
final class BookingObligationKind extends \AmeliaStay\Support\BackedEnum implements ValueObject
{
    public static function CancellationFee()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('CancellationFee', 'cancellation_fee');
        }
        return $instance;
    }
    public static function NoShowFee()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('NoShowFee', 'no_show_fee');
        }
        return $instance;
    }
    public static function BalanceAdjustment()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('BalanceAdjustment', 'balance_adjustment');
        }
        return $instance;
    }
    public static function cases(): array
    {
        return [self::CancellationFee(), self::NoShowFee(), self::BalanceAdjustment()];
    }
    /**
     * Whether the amount is a fee the guest owes on a cancelled or no-show booking.
     */
    public function is_fee(): bool
    {
        return self::BalanceAdjustment() !== $this;
    }
    /**
     * {@inheritDoc}
     *
     * @param object $other Value object to compare.
     */
    public function equals(object $other): bool
    {
        return $other instanceof self && $this === $other;
    }
}
