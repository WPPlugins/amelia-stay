<?php

/**
 * Guest-facing payment outcome.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Booking\ValueObject;

defined( 'ABSPATH' ) || exit;

/** First-match presentation states of the payment due at booking. */
final class GuestPaymentStatus extends \AmeliaStay\Support\BackedEnum
{
    public static function Paid()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('Paid', 'paid');
        }
        return $instance;
    }
    public static function Processing()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('Processing', 'processing');
        }
        return $instance;
    }
    public static function Failed()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('Failed', 'failed');
        }
        return $instance;
    }
    public static function PendingBankTransfer()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('PendingBankTransfer', 'pending_bank_transfer');
        }
        return $instance;
    }
    public static function NoPaymentNeeded()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('NoPaymentNeeded', 'no_payment_needed');
        }
        return $instance;
    }
    public static function DueAtProperty()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('DueAtProperty', 'due_at_property');
        }
        return $instance;
    }
    public static function cases(): array
    {
        return [self::Paid(), self::Processing(), self::Failed(), self::PendingBankTransfer(), self::NoPaymentNeeded(), self::DueAtProperty()];
    }
}
