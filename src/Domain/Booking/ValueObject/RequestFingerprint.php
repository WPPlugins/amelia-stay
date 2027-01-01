<?php

/**
 * Canonical fingerprint of sanitized confirm arguments.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Booking\ValueObject;

defined( 'ABSPATH' ) || exit;

/** Preserves scalar types and ignores absent optional arguments. */
final class RequestFingerprint
{
    /**
     * @var string
     * @readonly
     */
    private string $hash;
    /**
     * Constructor.
     *
     * @param string $hash SHA-256 digest.
     */
    private function __construct(string $hash)
    {
        $this->hash = $hash;
    }
    /**
     * Hash canonical arguments.
     *
     * @param array<string|int,mixed> $fields Sanitized arguments.
     */
    public static function of(array $fields): self
    {
        return new self(hash('sha256', json_encode(self::canonical($fields), \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE)));
    }
    /**
     * Restore a persisted digest.
     *
     * @param string $hash SHA-256 digest.
     */
    public static function from_hash(string $hash): self
    {
        return new self($hash);
    }
    /** Return the digest. */
    public function value(): string
    {
        return $this->hash;
    }
    /**
     * Compare without timing-dependent string comparison.
     *
     * @param self $other Other fingerprint.
     */
    public function equals(self $other): bool
    {
        return hash_equals($this->hash, $other->hash);
    }
    /**
     * Sort nested keys and omit null values at every level.
     *
     * @param array<string|int,mixed> $fields Argument tree.
     * @return array<string|int,mixed> Canonical tree.
     */
    private static function canonical(array $fields): array
    {
        $fields = array_filter($fields, static fn($value): bool => null !== $value);
        ksort($fields);
        foreach ($fields as $key => $value) {
            if (is_array($value)) {
                $fields[$key] = self::canonical($value);
            }
        }
        return $fields;
    }
}
