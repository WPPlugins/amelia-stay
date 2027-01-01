<?php

/**
 * Encrypts guest PII fields at rest.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Encryption;

defined( 'ABSPATH' ) || exit;

/**
 * Symmetric encryption for short string fields.
 */
interface PiiEncryptorInterface
{
    /**
     * Encrypt plaintext; returns a storable ASCII-safe blob (e.g. hex).
     *
     * @param string $plaintext Cleartext.
     */
    public function encrypt(string $plaintext): string;
    /**
     * Decrypt blob from {@see encrypt()}.
     *
     * @param string $ciphertext Encrypted payload.
     */
    public function decrypt(string $ciphertext): string;
}
