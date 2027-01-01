<?php

/**
 * Secret granting read access to one public booking confirmation.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Booking\ValueObject;

defined( 'ABSPATH' ) || exit;

/** 256 bits of entropy; only its SHA-256 digest belongs on the booking. */
final class BookingConfirmationToken implements \JsonSerializable
{
    /**
     * @var string
     * @readonly
     */
    private string $value;
    /**
     * Constructor.
     *
     * @param string $value Validated lowercase hexadecimal secret.
     */
    private function __construct(string $value)
    {
        $this->value = $value;
    }
    /** Generate one token for a new confirm attempt. */
    public static function generate(): self
    {
        return new self(bin2hex(random_bytes(32)));
    }
    /**
     * Validate a candidate without revealing why a lookup failed.
     *
     * @param string $value Candidate secret.
     */
    public static function from_string(string $value): ?self
    {
        return 1 === preg_match('/^[0-9a-f]{64}$/D', $value) ? new self($value) : null;
    }
    /** Plaintext for the first answer and gateway return URLs. Never log it. */
    public function value(): string
    {
        return $this->value;
    }
    /** Deterministic digest for assignment and lookup. */
    public function hash(): string
    {
        return hash('sha256', $this->value);
    }
    /** Serialize safely when a token reaches a logging context. */
    public function jsonSerialize(): string
    {
        return '[redacted]';
    }
    /**
     * Debug output never exposes the private secret.
     *
     * @return array<string,string> Redacted properties required by PHP's debug hook.
     */
    public function __debugInfo(): array
    {
        return array('value' => '[redacted]');
    }
}
