<?php

/**
 * Session token of a public checkout, carrying the total its quote showed.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Booking\ValueObject;

defined( 'ABSPATH' ) || exit;

/**
 * `initiate` hands out the token in the same answer as the quoted price, so whoever holds the token
 * has seen that price. A confirm only passes with the token of a stored hold, which makes the total
 * in it as trustworthy as the hold itself. Holds of releases before 1.3.1 carry no total.
 */
final class CheckoutSessionToken
{
    /**
     * Token for a new hold.
     *
     * @param string $secret             Random letters and digits, at most 48.
     * @param int    $quoted_total_cents Total of the quote answered with the token.
     */
    public static function issue(string $secret, int $quoted_total_cents): string
    {
        return $secret . '-' . $quoted_total_cents;
    }
    /**
     * Total quoted with the token, or null when its hold was opened by an earlier release.
     *
     * @param string $token Token of the checkout.
     */
    public static function quoted_total_cents(string $token): ?int
    {
        return 1 === \preg_match('/^[A-Za-z0-9]+-(\d{1,15})$/', $token, $matches) ? (int) $matches[1] : null;
    }
}
