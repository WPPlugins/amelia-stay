<?php

/**
 * Protect individual guest PII values.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Guest;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\GuestException;
use AmeliaStay\Infrastructure\Encryption\PiiEncryptorInterface;
/** Per-value counterpart to the guest mapper. */
final class GuestPiiValueCipher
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
     * @var bool
     */
    private bool $writes_blocked;
    /**
     * Use the current guest key and write policy.
     *
     * @param bool                       $encrypt_enabled Encrypt enabled.
     * @param PiiEncryptorInterface|null $encryptor Encryptor.
     * @param bool                       $writes_blocked Writes blocked.
     */
    public function __construct(bool $encrypt_enabled, ?PiiEncryptorInterface $encryptor, bool $writes_blocked)
    {
        $this->encrypt_enabled = $encrypt_enabled;
        $this->encryptor = $encryptor;
        $this->writes_blocked = $writes_blocked;
    }
    /**
     * Encode a value and its storage flag.
     *
     * @param string $plain Guest value.
     * @return array{string,bool}
     * @throws GuestException If writes are blocked.
     */
    public function for_storage(string $plain): array
    {
        if ($this->writes_blocked) {
            throw GuestException::pii_key_unavailable();
        }
        return $this->encrypt_enabled && null !== $this->encryptor ? array($this->encryptor->encrypt($plain), \true) : array($plain, \false);
    }
    /**
     * Do not expose unreadable ciphertext.
     *
     * @param string $stored Stored.
     * @param bool   $flagged Flagged.
     * @param string $column Column.
     * @throws \RuntimeException On storage failure.
     */
    public function from_storage(string $stored, bool $flagged, string $column): ?string
    {
        if (!$flagged) {
            return $stored;
        }
        try {
            if (null === $this->encryptor || !\AmeliaStay\Infrastructure\Persistence\Guest\GuestPiiColumns::looks_encrypted($stored)) {
                throw new \RuntimeException('Unreadable guest value.');
            }
            return $this->encryptor->decrypt($stored);
        } catch (\Throwable $error) {
            if (function_exists('do_action')) {
                \do_action('ameliastay_pii_decryption_failed', $column, $error);
            }
            return null;
        }
    }
}
