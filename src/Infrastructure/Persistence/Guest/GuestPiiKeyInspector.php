<?php

/**
 * Checks the stored PII key against the encrypted guest rows.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Persistence\Guest;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Encryption\OpenSslPiiEncryptor;
use AmeliaStay\Infrastructure\Encryption\PiiKeyState;
use RuntimeException;
/**
 * Single rule for whether the stored key can read existing guest PII.
 *
 * A well-formed key is valid when it decrypts any encrypted guest value. Write order is not tracked, so no row or
 * id range is authoritative: ciphertext left behind by an earlier key cannot condemn a key that reads other rows.
 * The verdict is stored per key, so a verified key costs no scan on later requests, and a mismatch is reused only
 * while the fingerprint of the encrypted rows is unchanged. A site without encrypted guests is valid after one query.
 */
final class GuestPiiKeyInspector
{
    /**
     * Option holding the last verdict: hashed key id, state and, for a mismatch, the encrypted-rows fingerprint.
     */
    public const CHECK_OPTION = 'ameliastay_pii_key_check';
    /**
     * Rows read per keyset page while looking for a payload the key decrypts.
     */
    private const BATCH_SIZE = 200;
    /**
     * Encrypted guest rows.
     *
     * @var GuestCiphertextRows
     */
    private \AmeliaStay\Infrastructure\Persistence\Guest\GuestCiphertextRows $rows;
    /**
     * Whether the newest page was already queried.
     *
     * @var bool
     */
    private bool $first_batch_loaded = \false;
    /**
     * Newest page of encrypted rows, or null when the query failed.
     *
     * @var list<array<string, mixed>>|null
     */
    private ?array $first_batch = null;
    /**
     * Constructor.
     *
     * @param object $wpdb wpdb or test double.
     */
    public function __construct(object $wpdb)
    {
        $this->rows = new \AmeliaStay\Infrastructure\Persistence\Guest\GuestCiphertextRows($wpdb);
    }
    /**
     * Whether a hex key has the stored shape (64 hex chars = 32 bytes).
     *
     * @param string $key_hex Stored key option value.
     */
    public static function is_well_formed(string $key_hex): bool
    {
        return 64 === \strlen($key_hex) && \ctype_xdigit($key_hex);
    }
    /**
     * Whether any guest row holds encrypted PII. A failed query counts as yes, so no key is generated over unknown data.
     */
    public function has_encrypted_guests(): bool
    {
        $batch = $this->first_batch();
        return null === $batch || array() !== $batch;
    }
    /**
     * Classify the stored key.
     *
     * @param string $key_hex Stored key option value.
     */
    public function state(string $key_hex): PiiKeyState
    {
        if ('' === $key_hex) {
            return PiiKeyState::Missing();
        }
        if (!self::is_well_formed($key_hex)) {
            return PiiKeyState::Malformed();
        }
        $key_id = \hash('sha256', 'ameliastay-pii-key-check|' . \strtolower($key_hex));
        $check = \get_option(self::CHECK_OPTION, array());
        $check = \is_array($check) ? $check : array();
        if (($check['key'] ?? '') === $key_id && PiiKeyState::Valid()->value === ($check['state'] ?? '')) {
            return PiiKeyState::Valid();
        }
        return $this->verify($key_hex, $key_id, $check);
    }
    /**
     * Probe the encrypted rows with the key and store the verdict.
     *
     * @param string               $key_hex Well-formed stored key.
     * @param string               $key_id  Hashed key identifier.
     * @param array<string, mixed> $check   Stored verdict.
     */
    private function verify(string $key_hex, string $key_id, array $check): PiiKeyState
    {
        $first = $this->first_batch();
        if (null === $first) {
            return PiiKeyState::Unverified();
        }
        if (array() === $first) {
            return PiiKeyState::Valid();
        }
        $fingerprint = $this->rows->fingerprint($first);
        if (null === $fingerprint) {
            return PiiKeyState::Unverified();
        }
        $mismatch = array('key' => $key_id, 'state' => PiiKeyState::Mismatch()->value, 'rows' => $fingerprint);
        if ($mismatch === $check) {
            return PiiKeyState::Mismatch();
        }
        $reads = $this->reads_any_row(new OpenSslPiiEncryptor((string) \hex2bin($key_hex)));
        if (null === $reads) {
            return PiiKeyState::Unverified();
        }
        $state = $reads ? PiiKeyState::Valid() : PiiKeyState::Mismatch();
        $mismatch['state'] = $state->value;
        \update_option(self::CHECK_OPTION, $mismatch, \false);
        return $state;
    }
    /**
     * Walk the encrypted rows, newest first, until the key decrypts a payload.
     *
     * Rows without any payload give nothing to verify, so a key that met no payload at all is not a mismatch.
     *
     * @param OpenSslPiiEncryptor $encryptor Encryptor built from the stored key.
     *
     * @return bool|null Null when a query failed.
     */
    private function reads_any_row(OpenSslPiiEncryptor $encryptor): ?bool
    {
        $seen = \false;
        $batch = $this->first_batch();
        while (null !== $batch && array() !== $batch) {
            $payloads = self::payloads($batch);
            $seen = $seen || array() !== $payloads;
            if (self::decrypts_any($payloads, $encryptor)) {
                return \true;
            }
            if (\count($batch) < self::BATCH_SIZE) {
                break;
            }
            $last = $batch[\count($batch) - 1];
            $batch = $this->rows->batch((int) ($last['id'] ?? 0), self::BATCH_SIZE);
        }
        return null === $batch ? null : !$seen;
    }
    /**
     * Encrypted values of the rows.
     *
     * @param list<array<string, mixed>> $rows Encrypted rows.
     *
     * @return list<string>
     */
    private static function payloads(array $rows): array
    {
        $payloads = array();
        foreach ($rows as $row) {
            foreach (\AmeliaStay\Infrastructure\Persistence\Guest\GuestPiiColumns::NAMES as $column) {
                $value = $row[$column] ?? null;
                if (\is_string($value) && \AmeliaStay\Infrastructure\Persistence\Guest\GuestPiiColumns::looks_encrypted($value)) {
                    $payloads[] = $value;
                }
            }
        }
        return $payloads;
    }
    /**
     * Whether the key decrypts any of the payloads.
     *
     * @param string[]            $payloads  Encrypted values.
     * @param OpenSslPiiEncryptor $encryptor Encryptor built from the stored key.
     */
    private static function decrypts_any(array $payloads, OpenSslPiiEncryptor $encryptor): bool
    {
        foreach ($payloads as $payload) {
            try {
                $encryptor->decrypt($payload);
                return \true;
            } catch (RuntimeException $exception) {
                continue;
            }
        }
        return \false;
    }
    /**
     * Newest page of encrypted rows, read once per instance.
     *
     * @return list<array<string, mixed>>|null Null when the query failed.
     */
    private function first_batch(): ?array
    {
        if (!$this->first_batch_loaded) {
            $this->first_batch = $this->rows->batch(\PHP_INT_MAX, self::BATCH_SIZE);
            $this->first_batch_loaded = \true;
        }
        return $this->first_batch;
    }
}
