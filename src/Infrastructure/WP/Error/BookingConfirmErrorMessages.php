<?php

/**
 * Public confirmation conflict translations.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Error;

defined( 'ABSPATH' ) || exit;

/** Keeps the general exception converter within its method-size limit. */
final class BookingConfirmErrorMessages
{
    /**
     * Translate a confirm conflict; unknown messages remain with the general converter.
     *
     * @param string $message Domain message.
     */
    public static function translate(string $message): ?string
    {
        switch ($message) {
            case 'This booking is still being confirmed. Try again in a moment.':
                return \esc_html__('This booking is still being confirmed. Try again in a moment.', 'amelia-stay');
            case 'This booking was already sent with different details. Start the booking again.':
                return \esc_html__('This booking was already sent with different details. Start the booking again.', 'amelia-stay');
            case 'We could not finish confirming this booking. Start the booking again.':
                return \esc_html__('We could not finish confirming this booking. Start the booking again.', 'amelia-stay');
            case 'This booking session has expired. Start the booking again.':
                return \esc_html__('This booking session has expired. Start the booking again.', 'amelia-stay');
            default:
                return null;
        }
    }
}
