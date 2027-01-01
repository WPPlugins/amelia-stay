<?php

/**
 * What a property may store as its bank account number.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Payment\Service;

defined( 'ABSPATH' ) || exit;

/**
 * Accepts IBANs and local account numbers; an IBAN must have a valid checksum.
 */
final class BankAccountNumberRule
{
    /**
     * Letters, digits, spaces, hyphens and slashes cover IBANs and local formats.
     *
     * @param string $value Trimmed account number.
     */
    public static function has_allowed_characters(string $value): bool
    {
        return 1 === \preg_match('#^[A-Za-z0-9 /-]*$#', $value);
    }
    /**
     * Reject only a value that looks like an IBAN and fails the mod-97 check.
     *
     * @param string $value Trimmed account number.
     */
    public static function has_valid_checksum(string $value): bool
    {
        $compact = \strtoupper(\str_replace(' ', '', $value));
        if (1 !== \preg_match('/^[A-Z]{2}[0-9]{2}[A-Z0-9]{11,30}$/', $compact)) {
            return \true;
        }
        $remainder = 0;
        foreach (\str_split(\substr($compact, 4) . \substr($compact, 0, 4)) as $character) {
            $digits = \ctype_digit($character) ? $character : (string) (\ord($character) - 55);
            foreach (\str_split($digits) as $digit) {
                $remainder = ($remainder * 10 + (int) $digit) % 97;
            }
        }
        return 1 === $remainder;
    }
}
