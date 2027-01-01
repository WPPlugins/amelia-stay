<?php

/**
 * Maps guest rows to domain and applies PII encryption.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Guest;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\GuestException;
use AmeliaStay\Domain\Guest\Entity\Guest;
use AmeliaStay\Infrastructure\Encryption\PiiEncryptorInterface;
/**
 * DB row ↔ {@see Guest} with optional AES-GCM fields.
 */
final class GuestMapper
{
    /**
     * @var bool
     */
    private bool $encrypt_enabled;
    /**
     * @var PiiEncryptorInterface|null
     */
    private ?PiiEncryptorInterface $encryptor;
    /**
     * @var string
     */
    private string $fp_secret;
    /**
     * @var bool
     */
    private bool $writes_blocked = \false;
    /**
     * Constructor.
     *
     * @param bool                       $encrypt_enabled Whether PII encryption is on.
     * @param PiiEncryptorInterface|null $encryptor     Required when encryption enabled.
     * @param string                     $fp_secret       Secret for email fingerprint (binary).
     * @param bool                       $writes_blocked  True when the stored key cannot read existing guest PII.
     */
    public function __construct(bool $encrypt_enabled, ?PiiEncryptorInterface $encryptor, string $fp_secret, bool $writes_blocked = \false)
    {
        $this->encrypt_enabled = $encrypt_enabled;
        $this->encryptor = $encryptor;
        $this->fp_secret = $fp_secret;
        $this->writes_blocked = $writes_blocked;
    }
    /**
     * Whether writes should encrypt PII columns.
     */
    public function encryption_enabled_for_write(): bool
    {
        return $this->encrypt_enabled && null !== $this->encryptor;
    }
    /**
     * Fingerprint for deduplication.
     *
     * @param string $email Email.
     *
     * @return string
     */
    public function fingerprint_for_email(string $email): string
    {
        return \AmeliaStay\Infrastructure\Persistence\Guest\EmailFingerprint::compute($email, $this->fp_secret);
    }
    /**
     * Build {@see Guest} from a DB row.
     *
     * @param array<string, mixed> $row Row from wpdb.
     */
    public function row_to_guest(array $row): Guest
    {
        $copy = $this->decrypt_row_pii($row);
        $unreadable = $this->unreadable_columns($row, $copy);
        if (array() !== $unreadable) {
            $copy = \AmeliaStay\Infrastructure\Persistence\Guest\GuestPiiPlaceholders::apply($copy, $unreadable);
        }
        return Guest::from_persistence($copy);
    }
    /**
     * Build a display name from a possibly encrypted partial guest row.
     *
     * @param array<string, mixed> $row Guest columns including the encryption flag.
     */
    public function guest_name_from_row(array $row): ?string
    {
        if (!empty($row['pii_encrypted']) && !$this->encryptor instanceof PiiEncryptorInterface) {
            return null;
        }
        $copy = $this->decrypt_row_pii($row);
        foreach (array('first_name', 'last_name') as $column) {
            if (!empty($row[$column]) && empty($copy[$column])) {
                return null;
            }
        }
        $name = \trim((string) ($copy['first_name'] ?? '') . ' ' . (string) ($copy['last_name'] ?? ''));
        return '' !== $name ? $name : null;
    }
    /**
     * Safe display fields for booking lists, including encrypted guest records.
     *
     * @param array<string, mixed> $row Partial guest row.
     * @return array{name:?string,email:?string}
     */
    public function booking_contact_from_row(array $row): array
    {
        if (!empty($row['pii_encrypted']) && !$this->encryptor instanceof PiiEncryptorInterface) {
            return array('name' => null, 'email' => null);
        }
        $plain = $this->decrypt_row_pii($row);
        return array('name' => $this->guest_name_from_row($row), 'email' => empty($plain['email']) ? null : (string) $plain['email']);
    }
    /**
     * Flat array for wpdb->insert (no id).
     *
     * @param Guest       $guest             Guest entity.
     * @param string|null $email_fingerprint Dedup fingerprint when email exists.
     *
     * @return array<string, mixed>
     *
     * @throws GuestException When the stored key cannot read existing guest PII.
     */
    public function guest_to_insert_row(Guest $guest, ?string $email_fingerprint): array
    {
        if ($this->writes_blocked) {
            throw GuestException::pii_key_unavailable();
        }
        $plain = $this->guest_to_plain_row($guest);
        $row = array('wp_user_id' => $plain['wp_user_id'], 'first_name' => $plain['first_name'], 'last_name' => $plain['last_name'], 'email' => $plain['email'], 'email_fingerprint' => $email_fingerprint, 'phone' => $plain['phone'], 'address_line1' => $plain['address_line1'], 'address_line2' => $plain['address_line2'], 'city' => $plain['city'], 'residence_country_code' => $plain['residence_country_code'], 'nationality_code' => $plain['nationality_code'], 'postal_code' => $plain['postal_code'], 'language_code' => $plain['language_code'], 'date_of_birth' => $plain['date_of_birth'], 'gender' => $plain['gender'], 'notes' => $plain['notes'], 'pii_encrypted' => 0, 'deleted_at' => $plain['deleted_at'], 'created_at' => $plain['created_at'], 'updated_at' => $plain['updated_at']);
        if ($this->encryption_enabled_for_write()) {
            $row = $this->encrypt_pii_columns($row);
            $row['pii_encrypted'] = 1;
        }
        return $row;
    }
    /**
     * Columns for wpdb->update (excluding primary key).
     *
     * Stored ciphertext that the current key cannot read is kept while the guest still carries its placeholder,
     * so a save never replaces recoverable PII with placeholder text.
     *
     * @param Guest                $guest             Guest entity.
     * @param string|null          $email_fingerprint Dedup fingerprint when email exists.
     * @param array<string, mixed> $stored            Current DB row of the guest.
     *
     * @return array<string, mixed>
     *
     * @throws GuestException When the stored key cannot read existing guest PII.
     */
    public function guest_to_update_row(Guest $guest, ?string $email_fingerprint, array $stored = array()): array
    {
        $row = $this->guest_to_insert_row($guest, $email_fingerprint);
        unset($row['created_at']);
        $unreadable = $this->unreadable_columns($stored, $this->decrypt_row_pii($stored));
        if (array() === $unreadable) {
            return $row;
        }
        return \AmeliaStay\Infrastructure\Persistence\Guest\GuestPiiPlaceholders::keep_stored($row, $this->guest_to_plain_row($guest), $stored, $unreadable);
    }
    /**
     * Decrypt ciphertext PII columns when row flag is set.
     *
     * @param array<string, mixed> $row Row.
     *
     * @return array<string, mixed>
     */
    private function decrypt_row_pii(array $row): array
    {
        if (empty($row['pii_encrypted']) || !$this->encryptor instanceof PiiEncryptorInterface) {
            return $row;
        }
        $out = $row;
        foreach (\AmeliaStay\Infrastructure\Persistence\Guest\GuestPiiColumns::NAMES as $col) {
            if (!isset($out[$col]) || '' === (string) $out[$col]) {
                continue;
            }
            $stored = (string) $out[$col];
            if (!\AmeliaStay\Infrastructure\Persistence\Guest\GuestPiiColumns::looks_encrypted($stored)) {
                continue;
            }
            try {
                $out[$col] = $this->encryptor->decrypt($stored);
            } catch (\Throwable $e) {
                if (\function_exists('do_action')) {
                    \do_action('ameliastay_pii_decryption_failed', $col, $e);
                }
                $out[$col] = '';
            }
        }
        return $out;
    }
    /**
     * PII columns whose stored ciphertext the current encryptor could not read.
     *
     * @param array<string, mixed> $stored    Row as stored.
     * @param array<string, mixed> $decrypted Same row after {@see decrypt_row_pii()}.
     *
     * @return list<string>
     */
    private function unreadable_columns(array $stored, array $decrypted): array
    {
        if (empty($stored['pii_encrypted'])) {
            return array();
        }
        $columns = array();
        foreach (\AmeliaStay\Infrastructure\Persistence\Guest\GuestPiiColumns::NAMES as $col) {
            if (!\AmeliaStay\Infrastructure\Persistence\Guest\GuestPiiColumns::looks_encrypted((string) ($stored[$col] ?? ''))) {
                continue;
            }
            if (!$this->encryptor instanceof PiiEncryptorInterface || '' === (string) ($decrypted[$col] ?? '')) {
                $columns[] = $col;
            }
        }
        return $columns;
    }
    /**
     * Encrypt configured PII columns before persistence.
     *
     * @param array<string, mixed> $row Row with plain PII.
     *
     * @return array<string, mixed>
     */
    private function encrypt_pii_columns(array $row): array
    {
        if (!$this->encryptor instanceof PiiEncryptorInterface) {
            return $row;
        }
        foreach (\AmeliaStay\Infrastructure\Persistence\Guest\GuestPiiColumns::NAMES as $col) {
            if (!isset($row[$col]) || '' === (string) $row[$col]) {
                continue;
            }
            $row[$col] = $this->encryptor->encrypt((string) $row[$col]);
        }
        return $row;
    }
    /**
     * Scalar row before encryption or insert formatting.
     *
     * @param Guest $guest Guest.
     *
     * @return array<string, mixed>
     */
    private function guest_to_plain_row(Guest $guest): array
    {
        $addr = $guest->get_address();
        $compliance = $guest->get_compliance_details();
        return array('wp_user_id' => $guest->get_wp_user_id(), 'first_name' => $guest->get_name()->get_first_name(), 'last_name' => $guest->get_name()->get_last_name(), 'email' => $guest->get_email()->get_value(), 'phone' => $guest->get_phone(), 'address_line1' => null !== $addr ? $addr->get_line1() : null, 'address_line2' => null !== $addr ? $addr->get_line2() : null, 'city' => $guest->get_city(), 'residence_country_code' => $compliance->residence_country_code, 'nationality_code' => $compliance->nationality_code, 'postal_code' => $guest->get_postal_code(), 'language_code' => $guest->get_language_code(), 'date_of_birth' => $compliance->date_of_birth, 'gender' => null !== $compliance->gender ? $compliance->gender->value : null, 'notes' => $guest->get_notes(), 'deleted_at' => $guest->get_deleted_at(), 'created_at' => $guest->get_created_at(), 'updated_at' => $guest->get_updated_at());
    }
    /** Share the mapper's protection policy with related guest records. */
    public function value_cipher(): \AmeliaStay\Infrastructure\Persistence\Guest\GuestPiiValueCipher
    {
        return new \AmeliaStay\Infrastructure\Persistence\Guest\GuestPiiValueCipher($this->encrypt_enabled, $this->encryptor, $this->writes_blocked);
    }
}
