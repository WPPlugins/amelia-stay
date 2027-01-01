<?php

/**
 * Signature the middleware puts on a handed-off token.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Payment\Connect;

defined( 'ABSPATH' ) || exit;

/**
 * Verifies the RSA-SHA256 (PKCS#1 v1.5) signature of a handoff with the middleware's public key.
 *
 * The signature covers the call, this site's admin-ajax URL, the handoff ID and the token,
 * so a token cannot be replayed to another site, another plugin or another flow.
 */
class HandoffSignature
{
    /**
     * @var string
     */
    private string $public_key = self::PUBLIC_KEY;
    /**
     * Version prefix of the signed string (OAuthHandoff::signedPayload in the middleware).
     */
    private const VERSION = 'amelia-oauth-handoff-v2';
    /**
     * The Amelia middleware's public key.
     */
    private const PUBLIC_KEY = '-----BEGIN PUBLIC KEY-----
MIIBIjANBgkqhkiG9w0BAQEFAAOCAQ8AMIIBCgKCAQEAuBviz1x8ocjJnoGmum6E
vBG1jz5Hnr/FNA9lYnoYVCP3P/gFm77AFP+vfl+jCLyWzB22uD8uoea/stUmP9U9
0bqVT5jMZorb4BoesPD8fG+iz8WzdfotRo/xatlhyZkE+9nE45BWHwZulf0ff1P8
IKi6FLtXukqngJ+m63fJ0GelAH8KuMj6gzM1O+SSojGO+HBCdwlCcrxBal5M2x3Z
dSKBh3U+qdCtnRSahkAO3DU7O2d9U+HZWBaKUJcb0LB1pM9mUlb3oFIaxQjLNdIk
krr9L9okRlHeB1MqxfraexHRMmcrq1jawAerFIwSQrcZHGiQalbi3PKYZFEJgxqX
WQIDAQAB
-----END PUBLIC KEY-----';
    /**
     * Constructor.
     *
     * @param string $public_key PEM public key; tests stand in their own.
     */
    public function __construct(string $public_key = self::PUBLIC_KEY)
    {
        $this->public_key = $public_key;
    }
    /**
     * The exact string the middleware signs. None of the fields can contain a newline.
     *
     * @param string $call           Call the token was delivered to.
     * @param string $admin_ajax_url This site's admin-ajax URL.
     * @param string $handoff        Handoff ID.
     * @param string $token          Delivered token.
     */
    public static function payload(string $call, string $admin_ajax_url, string $handoff, string $token): string
    {
        return \implode("\n", array(self::VERSION, $call, $admin_ajax_url, $handoff, $token));
    }
    /**
     * Whether the middleware signed this handoff.
     *
     * @param string $call           Call the token was delivered to.
     * @param string $admin_ajax_url This site's admin-ajax URL.
     * @param string $handoff        Handoff ID.
     * @param string $token          Delivered token.
     * @param string $signature      Base64 signature.
     */
    public function verify(string $call, string $admin_ajax_url, string $handoff, string $token, string $signature): bool
    {
        return '' !== $token && $this->verify_signed(self::payload($call, $admin_ajax_url, $handoff, $token), $signature);
    }
    /**
     * Whether the middleware's key signed a string.
     *
     * @param string $payload   Signed string.
     * @param string $signature Base64 signature.
     */
    public function verify_signed(string $payload, string $signature): bool
    {
        $raw = self::decode($signature);
        $key = \openssl_pkey_get_public($this->public_key);
        if ('' === $raw || \false === $key) {
            return \false;
        }
        return 1 === \openssl_verify($payload, $raw, $key, \OPENSSL_ALGO_SHA256);
    }
    /**
     * Raw signature bytes; empty when the value is not standard base64.
     *
     * @param string $signature Base64 signature.
     */
    private static function decode(string $signature): string
    {
        if ('' === $signature) {
            return '';
        }
        try {
            return \sodium_base642bin($signature, \SODIUM_BASE64_VARIANT_ORIGINAL);
        } catch (\SodiumException $exception) {
            return '';
        }
    }
}
