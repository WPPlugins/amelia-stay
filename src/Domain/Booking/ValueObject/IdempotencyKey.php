<?php

/**
 * Public checkout attempt identity.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Booking\ValueObject;

defined( 'ABSPATH' ) || exit;

/** A lowercase UUID, independent of the booking's payment gateway. */
final class IdempotencyKey
{
    /**
     * @var string
     * @readonly
     */
    private string $key;
    /**
     * Constructor.
     *
     * @param string $key Validated UUID.
     */
    private function __construct(string $key)
    {
        $this->key = $key;
    }
    /**
     * Validate an attempt key.
     *
     * @param string $key Client UUID.
     * @throws \InvalidArgumentException When the key is not a lowercase UUID.
     */
    public static function from(string $key): self
    {
        if (1 !== preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\z/', $key)) {
            throw new \InvalidArgumentException('The idempotency key must be a lowercase UUID.');
        }
        return new self($key);
    }
    /** Return the validated UUID. */
    public function value(): string
    {
        return $this->key;
    }
}
