<?php

/**
 * Guest columns that hold encryptable PII.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Persistence\Guest;

defined( 'ABSPATH' ) || exit;

/**
 * Shared column list and ciphertext layout check for guest PII.
 */
final class GuestPiiColumns
{
    /**
     * Database column names that hold encryptable PII.
     *
     * @var list<string>
     */
    public const NAMES = array('first_name', 'last_name', 'email', 'phone', 'address_line1', 'address_line2', 'city', 'postal_code', 'language_code', 'date_of_birth', 'gender');
    /**
     * Shortest hex payload: 12-byte IV + 16-byte tag + 1 byte of ciphertext.
     */
    private const MIN_PAYLOAD_LENGTH = 58;
    /**
     * Whether a DB value matches the hex layout from {@see \AmeliaStay\Infrastructure\Encryption\OpenSslPiiEncryptor::encrypt()}.
     *
     * Legacy plaintext in a PII column (e.g. city before it was encrypted) does not match and is left intact.
     *
     * @param string $value Column value.
     */
    public static function looks_encrypted(string $value): bool
    {
        $len = \strlen($value);
        return self::MIN_PAYLOAD_LENGTH <= $len && 0 === $len % 2 && \ctype_xdigit($value);
    }
}
