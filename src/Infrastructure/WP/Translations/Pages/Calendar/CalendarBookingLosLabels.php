<?php

/**
 * Calendar booking length-of-stay discount translations.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Translations\Pages\Calendar;

defined( 'ABSPATH' ) || exit;

/** Labels for the length-of-stay discount stored on an existing booking, shown in its price summaries and payment card. */
final class CalendarBookingLosLabels
{
    /**
     * Return translated discount labels.
     *
     * @return array<string,mixed>
     */
    public static function all(): array
    {
        return array('priceComposition' => \__('{room} accommodation ({discount}) + {added} added taxes & fees', 'amelia-stay'), 'priceCompositionWithIncluded' => \__('{room} accommodation ({discount}) + {added} added taxes & fees · {included} included taxes', 'amelia-stay'), 'negativeAmount' => \__('−{amount}', 'amelia-stay'), 'caption' => array('percentage' => \__('−{percent}% long stay', 'amelia-stay'), 'fixed' => \__('−{amount}/night long stay', 'amelia-stay')), 'breakdown' => array('percentage' => \__('Length-of-stay discount · {percent}% for {count}+ nights', 'amelia-stay'), 'fixed' => \__('Length-of-stay discount · {amount}/night for {count}+ nights', 'amelia-stay')));
    }
}
