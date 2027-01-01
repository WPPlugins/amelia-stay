<?php

/**
 * AES-256-GCM encryptor for gateway credentials.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Payment\Connect;

defined( 'ABSPATH' ) || exit;

use RuntimeException;
/**
 * Encrypts and decrypts gateway credentials at rest.
 *
 * Key is derived from wp_salt('auth') so it is unique per WordPress install.
 * If WordPress salts are rotated, previously stored secrets must be re-saved.
 * Publishable keys are NOT encrypted — they are public-facing by design.
 */
class GatewaySecretEncryptor
{
    private const CIPHER = 'aes-256-gcm';
    private const IV_LEN = 12;
    private const TAG_LEN = 16;
    /**
     * Lazily-derived 32-byte key; null until first use.
     *
     * @var string|null
     */
    private ?string $key = null;
    /**
     * Derive the encryption key on first use.
     *
     * Called lazily so wp_salt() is not invoked during DI container registration,
     * which would fail in unit-test environments where WordPress is not bootstrapped.
     *
     * @return string 32-byte raw key.
     */
    private function get_key(): string
    {
        if (null === $this->key) {
            $this->key = \substr(\hash('sha256', \wp_salt('auth'), \true), 0, 32);
        }
        return $this->key;
    }
    /**
     * Encrypt a gateway secret to a hex-encoded string safe for DB storage.
     *
     * @param string $plaintext Secret key or webhook secret.
     *
     * @return string Hex-encoded IV + auth tag + ciphertext.
     *
     * @throws RuntimeException When encryption fails.
     */
    public function encrypt(string $plaintext): string
    {
        $iv = \random_bytes(self::IV_LEN);
        $tag = '';
        $raw = \openssl_encrypt($plaintext, self::CIPHER, $this->get_key(), \OPENSSL_RAW_DATA, $iv, $tag, '', self::TAG_LEN);
        if (\false === $raw || self::TAG_LEN !== \strlen($tag)) {
            throw new RuntimeException('Key encryption failed.');
        }
        return \bin2hex($iv . $tag . $raw);
    }
    /**
     * Decrypt a hex-encoded string previously produced by {@see encrypt()}.
     *
     * @param string $ciphertext Hex-encoded encrypted value.
     *
     * @return string Plaintext secret.
     *
     * @throws RuntimeException When ciphertext is invalid or decryption fails.
     */
    public function decrypt(string $ciphertext): string
    {
        $bin = \false;
        if (0 === \strlen($ciphertext) % 2 && '' !== $ciphertext && \ctype_xdigit($ciphertext)) {
            $bin = \hex2bin($ciphertext);
        }
        if (\false === $bin || \strlen($bin) < self::IV_LEN + self::TAG_LEN + 1) {
            throw new RuntimeException('Key ciphertext is invalid.');
        }
        $iv = \substr($bin, 0, self::IV_LEN);
        $tag = (string) \substr($bin, self::IV_LEN, self::TAG_LEN);
        $body = (string) \substr($bin, self::IV_LEN + self::TAG_LEN);
        $plain = \openssl_decrypt($body, self::CIPHER, $this->get_key(), \OPENSSL_RAW_DATA, $iv, $tag, '');
        if (\false === $plain) {
            throw new RuntimeException('Key decryption failed.');
        }
        return $plain;
    }
}
