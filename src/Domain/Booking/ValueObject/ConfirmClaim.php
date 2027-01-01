<?php

/**
 * Ownership and retention of a public confirm attempt.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Booking\ValueObject;

defined( 'ABSPATH' ) || exit;

use DateTimeImmutable;
/** Created before the transaction, persisted only alongside the booking. */
final class ConfirmClaim
{
    /**
     * @var IdempotencyKey
     * @readonly
     */
    public \AmeliaStay\Domain\Booking\ValueObject\IdempotencyKey $key;
    /**
     * @var RequestFingerprint
     * @readonly
     */
    public \AmeliaStay\Domain\Booking\ValueObject\RequestFingerprint $fingerprint;
    /**
     * @var int
     * @readonly
     */
    public int $property_id;
    /**
     * @var string
     * @readonly
     */
    public string $claim_token;
    /**
     * @var DateTimeImmutable
     * @readonly
     */
    public DateTimeImmutable $created_at;
    /**
     * @var DateTimeImmutable
     * @readonly
     */
    public DateTimeImmutable $expires_at;
    /**
     * @var BookingConfirmationToken|null
     * @readonly
     */
    public ?\AmeliaStay\Domain\Booking\ValueObject\BookingConfirmationToken $confirmation_token = null;
    /**
     * @var string|null
     * @readonly
     */
    public ?string $return_page_url = null;
    /** Retention independent of session and payment holds. */
    public const RETENTION_HOURS = 24;
    /**
     * Constructor, also used when restoring a stored claim.
     *
     * @param IdempotencyKey                $key         Attempt identity.
     * @param RequestFingerprint            $fingerprint Sanitized payload digest.
     * @param int                           $property_id Property scope.
     * @param string                        $claim_token Private writer identity.
     * @param DateTimeImmutable             $created_at  Claim time.
     * @param DateTimeImmutable             $expires_at  Retention deadline.
     * @param BookingConfirmationToken|null $confirmation_token Secret only available to the first attempt.
     * @param string|null                   $return_page_url Validated return page of this attempt.
     */
    public function __construct(\AmeliaStay\Domain\Booking\ValueObject\IdempotencyKey $key, \AmeliaStay\Domain\Booking\ValueObject\RequestFingerprint $fingerprint, int $property_id, string $claim_token, DateTimeImmutable $created_at, DateTimeImmutable $expires_at, ?\AmeliaStay\Domain\Booking\ValueObject\BookingConfirmationToken $confirmation_token = null, ?string $return_page_url = null)
    {
        $this->key = $key;
        $this->fingerprint = $fingerprint;
        $this->property_id = $property_id;
        $this->claim_token = $claim_token;
        $this->created_at = $created_at;
        $this->expires_at = $expires_at;
        $this->confirmation_token = $confirmation_token;
        $this->return_page_url = $return_page_url;
    }
    /**
     * Open a new attempt with an unguessable writer token.
     *
     * @param IdempotencyKey     $key         Attempt identity.
     * @param RequestFingerprint $fingerprint Sanitized payload digest.
     * @param int                $property_id Property scope.
     * @param DateTimeImmutable  $now         Current instant.
     * @param string|null        $return_page_url Validated return page of this attempt.
     */
    public static function open(\AmeliaStay\Domain\Booking\ValueObject\IdempotencyKey $key, \AmeliaStay\Domain\Booking\ValueObject\RequestFingerprint $fingerprint, int $property_id, DateTimeImmutable $now, ?string $return_page_url = null): self
    {
        return new self($key, $fingerprint, $property_id, bin2hex(random_bytes(16)), $now, $now->modify('+' . self::RETENTION_HOURS . ' hours'), \AmeliaStay\Domain\Booking\ValueObject\BookingConfirmationToken::generate(), $return_page_url);
    }
}
