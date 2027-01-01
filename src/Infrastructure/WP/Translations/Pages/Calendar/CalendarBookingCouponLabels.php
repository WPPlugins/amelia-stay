<?php

/**
 * Calendar booking coupon translations.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Translations\Pages\Calendar;

defined( 'ABSPATH' ) || exit;

/** Labels for the coupon stored on an existing booking, shown in its pricing breakdown and price composition line. */
final class CalendarBookingCouponLabels
{
    /**
     * Return translated coupon labels.
     *
     * @return array<string,string>
     */
    public static function all(): array
    {
        return array(
            /* translators: {code}: coupon code. */
            'breakdown' => \__('Coupon · {code}', 'amelia-stay'),
            /* translators: {amount}: formatted coupon discount. */
            'negativeAmount' => \__('−{amount}', 'amelia-stay'),
            /* translators: {code}: coupon code. Shown in parentheses after the accommodation amount. */
            'caption' => \__('coupon {code}', 'amelia-stay'),
            /* translators: {discount}: length-of-stay discount caption, {code}: coupon code. Shown in parentheses after the accommodation amount. */
            'captionWithLos' => \__('{discount}, coupon {code}', 'amelia-stay'),
        );
    }
}
