<?php

/**
 * Booking action that settles the booking's money: cancellation or no-show.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\DTO;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Booking\ValueObject\BookingStatus;
/**
 * The two actions whose fee comes from the frozen booking policy.
 */
final class SettlementAction extends \AmeliaStay\Support\BackedEnum
{
    public static function Cancel()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('Cancel', 'cancel');
        }
        return $instance;
    }
    public static function NoShow()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('NoShow', 'no_show');
        }
        return $instance;
    }
    public static function cases(): array
    {
        return [self::Cancel(), self::NoShow()];
    }
    /**
     * Status the booking moves to.
     */
    public function target_status(): BookingStatus
    {
        return self::Cancel() === $this ? BookingStatus::cancelled() : BookingStatus::no_show();
    }
}
