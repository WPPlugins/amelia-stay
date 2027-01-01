<?php

/**
 * Placeholders for guest PII that the current key cannot read.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Persistence\Guest;

defined( 'ABSPATH' ) || exit;

/**
 * Renders unreadable PII as placeholders and keeps the stored ciphertext when a guest is saved with them.
 */
final class GuestPiiPlaceholders
{
    /**
     * Replace unreadable PII with placeholders so the guest still renders in lists and drawers.
     *
     * @param array<string, mixed> $row     Decrypted guest row.
     * @param string[]             $columns Unreadable PII columns.
     *
     * @return array<string, mixed>
     */
    public static function apply(array $row, array $columns): array
    {
        foreach ($columns as $col) {
            $row[$col] = self::for_column($col, $row);
        }
        return $row;
    }
    /**
     * Keep stored ciphertext for unreadable columns whose value is still the placeholder.
     *
     * A value the admin typed over a placeholder is saved; everything else keeps the recoverable ciphertext.
     *
     * @param array<string, mixed> $update  Row about to be written.
     * @param array<string, mixed> $plain   Plain values of the saved guest.
     * @param array<string, mixed> $stored  Current DB row.
     * @param string[]             $columns Unreadable PII columns of the stored row.
     *
     * @return array<string, mixed>
     */
    public static function keep_stored(array $update, array $plain, array $stored, array $columns): array
    {
        foreach ($columns as $col) {
            if ((string) ($plain[$col] ?? '') !== (string) self::for_column($col, $stored)) {
                continue;
            }
            $update[$col] = $stored[$col];
            $update['pii_encrypted'] = 1;
            if ('email' === $col) {
                $update['email_fingerprint'] = $stored['email_fingerprint'] ?? null;
            }
        }
        return $update;
    }
    /**
     * Placeholder shown for an unreadable PII column.
     *
     * @param string               $column PII column.
     * @param array<string, mixed> $row    Guest row (for the id).
     */
    private static function for_column(string $column, array $row): ?string
    {
        switch ($column) {
            case 'first_name':
                return \__('Encrypted guest', 'amelia-stay');
            case 'last_name':
                return '#' . (int) ($row['id'] ?? 0);
            case 'email':
                return '';
            default:
                return null;
        }
    }
}
