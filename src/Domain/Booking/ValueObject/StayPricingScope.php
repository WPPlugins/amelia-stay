<?php

/**
 * What an edit does to a booking's stored price.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Booking\ValueObject;

defined( 'ABSPATH' ) || exit;

/**
 * Outcome of {@see StayPricingTerms::scope_of()}.
 */
final class StayPricingScope extends \AmeliaStay\Support\BackedEnum
{
    public static function NoCommercialImpact()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('NoCommercialImpact', 'none');
        }
        return $instance;
    }
    public static function RetainedAccommodation()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('RetainedAccommodation', 'retained_accommodation');
        }
        return $instance;
    }
    public static function Repricing()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('Repricing', 'repricing');
        }
        return $instance;
    }
    public static function cases(): array
    {
        return [self::NoCommercialImpact(), self::RetainedAccommodation(), self::Repricing()];
    }
}
