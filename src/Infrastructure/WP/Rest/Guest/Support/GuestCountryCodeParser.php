<?php

/**
 * Parses and validates ISO 3166-1 alpha-2 guest country fields.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Rest\Guest\Support;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\GuestException;
use AmeliaStay\Domain\Shared\Service\IsoCountryCodes;
/**
 * Normalizes REST body country codes and rejects unknown ISO alpha-2 values.
 */
final class GuestCountryCodeParser
{
    /**
     * Optional ISO alpha-2 from a request body key.
     *
     * @param array<string, mixed> $body Body.
     * @param string               $key  Field key.
     *
     * @throws GuestException When invalid.
     */
    public static function optional_field(array $body, string $key): ?string
    {
        if (!\array_key_exists($key, $body) || null === $body[$key]) {
            return null;
        }
        $code = \strtoupper(\trim((string) $body[$key]));
        if ('' === $code) {
            return null;
        }
        if (2 !== \strlen($code) || !\ctype_alpha($code) || !IsoCountryCodes::exists($code)) {
            throw new GuestException(\esc_html__('Country code must be a valid ISO 3166-1 alpha-2 value.', 'amelia-stay'), 'ameliastay_guest_validation_failed', 422, array('field' => \esc_html($key)));
        }
        return $code;
    }
}
