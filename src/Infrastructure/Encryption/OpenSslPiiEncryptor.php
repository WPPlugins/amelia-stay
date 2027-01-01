<?php

/**
 * AES-256-GCM PII encryptor.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Encryption;

defined( 'ABSPATH' ) || exit;

use RuntimeException;
/**
 * Stores IV + auth tag + ciphertext as lowercase hex (avoids discouraged base64 sniff).
 */
final class OpenSslPiiEncryptor implements \AmeliaStay\Infrastructure\Encryption\PiiEncryptorInterface
{
    private const CIPHER = 'aes-256-gcm';
    private const IV_LEN = 12;
    private const TAG_LEN = 16;
    /**
     * Raw 32-byte key.
     *
     * @var string
     */
    private string $key;
    /**
     * Constructor.
     *
     * @param string $key_binary 32-byte key.
     *
     * @throws RuntimeException When key length is not 32 bytes.
     */
    public function __construct(string $key_binary)
    {
        if (32 !== \strlen($key_binary)) {
            throw new RuntimeException('PII encryption key must be 32 bytes.');
        }
        $this->key = $key_binary;
    }
    /**
     * Encrypt plaintext to hex-encoded IV + tag + ciphertext.
     *
     * @param string $plaintext Cleartext.
     *
     * @return string Hex string.
     *
     * @throws RuntimeException When OpenSSL fails.
     */
    public function encrypt(string $plaintext): string
    {
        $iv = \random_bytes(self::IV_LEN);
        $tag = '';
        $raw = \openssl_encrypt($plaintext, self::CIPHER, $this->key, \OPENSSL_RAW_DATA, $iv, $tag, '', self::TAG_LEN);
        if (\false === $raw || self::TAG_LEN !== \strlen($tag)) {
            throw new RuntimeException('PII encryption failed.');
        }
        return \bin2hex($iv . $tag . $raw);
    }
    /**
     * Decrypt hex-encoded payload from {@see encrypt()}.
     *
     * @param string $ciphertext Hex string.
     *
     * @return string Cleartext.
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
            throw new RuntimeException('PII ciphertext is invalid.');
        }
        $iv = \substr($bin, 0, self::IV_LEN);
        $tag = (string) \substr($bin, self::IV_LEN, self::TAG_LEN);
        $body = (string) \substr($bin, self::IV_LEN + self::TAG_LEN);
        $plain = \openssl_decrypt($body, self::CIPHER, $this->key, \OPENSSL_RAW_DATA, $iv, $tag, '');
        if (\false === $plain) {
            throw new RuntimeException('PII decryption failed.');
        }
        return $plain;
    }
}
