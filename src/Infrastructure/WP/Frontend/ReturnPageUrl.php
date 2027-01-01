<?php

/**
 * Validate the guest's return page at every public input boundary.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Frontend;

defined( 'ABSPATH' ) || exit;

/** Only explicit, trusted absolute URLs may override the booking page. */
final class ReturnPageUrl
{
    /** Maximum input length before sanitization. */
    public const MAX_LENGTH = 2048;
    /** Gateway and confirmation parameters never belong to a return page. */
    public const RESERVED_PARAMETERS = array('amst_confirmation', 'amst_return', 'amst_booking_id', 'payment_intent', 'payment_intent_client_secret', 'redirect_status', 'token', 'PayerID');
    /**
     * Invalid input silently uses the normal booking-page fallback.
     *
     * @param string|null $input Candidate page URL.
     */
    public static function from_input(?string $input): ?string
    {
        if (null === $input || '' === $input || strlen($input) > self::MAX_LENGTH) {
            return null;
        }
        $parts = \wp_parse_url($input);
        if (!is_array($parts) || empty($parts['host']) || !in_array(strtolower($parts['scheme'] ?? ''), array('http', 'https'), \true)) {
            return null;
        }
        $url = \wp_validate_redirect($input, '');
        if ('' === $url) {
            return null;
        }
        $url = \esc_url_raw(\remove_query_arg(self::RESERVED_PARAMETERS, explode('#', $url, 2)[0]));
        return '' === $url ? null : $url;
    }
}
