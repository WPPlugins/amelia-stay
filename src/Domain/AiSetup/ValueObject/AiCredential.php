<?php

/**
 * AI platform installation credential.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\AiSetup\ValueObject;

defined( 'ABSPATH' ) || exit;

/**
 * Installation credential issued by the Melograno AI Platform.
 *
 * The token and the plan signing secret are server secrets: they are redacted from var_dump and
 * print_r, so they cannot end up in a log line, an exception trace or a browser response.
 */
final class AiCredential
{
    /**
     * Bearer token.
     *
     * @var string
     */
    private string $token;
    /**
     * Unix timestamp the token expires at.
     *
     * @var int
     */
    private int $expires_at;
    /**
     * Granted scopes.
     *
     * @var list<string>
     */
    private array $scopes;
    /**
     * Per-installation HMAC key for apply plan tokens (64 hex), or null.
     *
     * @var string|null
     */
    private ?string $plan_signing_secret;
    /**
     * Constructor.
     *
     * @param string           $token               Bearer token.
     * @param int              $expires_at          Unix timestamp.
     * @param array<int,mixed> $scopes         Scopes.
     * @param string|null      $plan_signing_secret Plan signing secret.
     */
    public function __construct(string $token, int $expires_at, array $scopes = array(), ?string $plan_signing_secret = null)
    {
        $this->token = $token;
        $this->expires_at = $expires_at;
        $this->scopes = array_values(array_map('strval', $scopes));
        $this->plan_signing_secret = null !== $plan_signing_secret && self::is_valid_secret($plan_signing_secret) ? $plan_signing_secret : null;
    }
    /**
     * Whether a string looks like a plan signing secret.
     *
     * @param string $secret Candidate.
     */
    public static function is_valid_secret(string $secret): bool
    {
        return 1 === preg_match('/^[0-9a-f]{64}$/', $secret);
    }
    /**
     * Restore from the stored shape.
     *
     * @param array<string,mixed>|null $data token, expires_at, scopes, plan_signing_secret.
     */
    public static function from_array(?array $data): ?self
    {
        if (null === $data || empty($data['token']) || !is_string($data['token']) || empty($data['expires_at'])) {
            return null;
        }
        return new self($data['token'], (int) $data['expires_at'], isset($data['scopes']) ? (array) $data['scopes'] : array(), isset($data['plan_signing_secret']) && is_string($data['plan_signing_secret']) ? $data['plan_signing_secret'] : null);
    }
    /**
     * Read the `credential` object of a platform verify or rotate response (ISO 8601 `expires_at`).
     *
     * @param mixed $data `credential` object of the response.
     */
    public static function from_platform($data): ?self
    {
        if (!is_array($data) || empty($data['token']) || !is_string($data['token']) || empty($data['expires_at'])) {
            return null;
        }
        $expires_at = strtotime((string) $data['expires_at']);
        if (\false === $expires_at) {
            return null;
        }
        return new self($data['token'], $expires_at, isset($data['scopes']) ? (array) $data['scopes'] : array(), isset($data['plan_signing_secret']) && is_string($data['plan_signing_secret']) ? $data['plan_signing_secret'] : null);
    }
    /**
     * The same credential with the plan signing secret of `$previous` when this one has none
     * (the secret survives token rotation).
     *
     * @param AiCredential $previous Credential before rotation.
     */
    public function with_secret_from(\AmeliaStay\Domain\AiSetup\ValueObject\AiCredential $previous): self
    {
        if (null !== $this->plan_signing_secret || null === $previous->plan_signing_secret) {
            return $this;
        }
        return new self($this->token, $this->expires_at, $this->scopes, $previous->plan_signing_secret);
    }
    /**
     * Stored shape.
     *
     * @return array{token:string,expires_at:int,scopes:list<string>,plan_signing_secret:string|null}
     */
    public function to_array(): array
    {
        return array('token' => $this->token, 'expires_at' => $this->expires_at, 'scopes' => $this->scopes, 'plan_signing_secret' => $this->plan_signing_secret);
    }
    /**
     * Bearer token.
     */
    public function token(): string
    {
        return $this->token;
    }
    /**
     * Expiry as a Unix timestamp.
     */
    public function expires_at(): int
    {
        return $this->expires_at;
    }
    /**
     * Plan signing secret, when the platform issued one.
     */
    public function plan_signing_secret(): ?string
    {
        return $this->plan_signing_secret;
    }
    /**
     * Whether the token has expired.
     *
     * @param int $now Unix time.
     */
    public function is_expired(int $now): bool
    {
        return $this->expires_at <= $now;
    }
    /**
     * Redacted debug output.
     *
     * @return array<string,mixed>
     */
    public function __debugInfo(): array
    {
        return array('token' => '[redacted]', 'expires_at' => $this->expires_at, 'scopes' => $this->scopes, 'plan_signing_secret' => null === $this->plan_signing_secret ? null : '[redacted]');
    }
}
