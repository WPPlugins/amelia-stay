<?php

/**
 * Stored public confirmation attempt.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Booking\ValueObject;

defined( 'ABSPATH' ) || exit;

use DateTimeImmutable;
/** Immutable snapshot of a claim and its optional answer. */
final class ConfirmKeyRecord
{
    /**
     * @var int|null
     * @readonly
     */
    public ?int $booking_id = null;
    /**
     * @var string
     * @readonly
     */
    public string $status = 'in_progress';
    /**
     * @var int|null
     * @readonly
     */
    public ?int $response_status = null;
    /**
     * @var array<string, mixed>|null
     * @readonly
     */
    public ?array $response = null;
    /**
     * @var DateTimeImmutable|null
     * @readonly
     */
    public ?DateTimeImmutable $completed_at = null;
    /**
     * Property scope.
     *
     * @var int
     * @readonly
     */
    public int $property_id;
    /**
     * Attempt identity.
     *
     * @var IdempotencyKey
     * @readonly
     */
    public \AmeliaStay\Domain\Booking\ValueObject\IdempotencyKey $key;
    /**
     * Payload digest.
     *
     * @var RequestFingerprint
     * @readonly
     */
    public \AmeliaStay\Domain\Booking\ValueObject\RequestFingerprint $request_hash;
    /**
     * Writer identity.
     *
     * @var string
     * @readonly
     */
    public string $claim_token;
    /**
     * Claim time.
     *
     * @var DateTimeImmutable
     * @readonly
     */
    public DateTimeImmutable $created_at;
    /**
     * Retention deadline.
     *
     * @var DateTimeImmutable
     * @readonly
     */
    public DateTimeImmutable $expires_at;
    /**
     * Constructor.
     *
     * @param ConfirmClaim             $claim           Persisted claim fields.
     * @param int|null                 $booking_id      Bound booking.
     * @param string                   $status          Attempt state.
     * @param int|null                 $response_status HTTP status.
     * @param array<string,mixed>|null $response        Whole JSON envelope.
     * @param DateTimeImmutable|null   $completed_at    Answer time.
     */
    public function __construct(\AmeliaStay\Domain\Booking\ValueObject\ConfirmClaim $claim, ?int $booking_id = null, string $status = 'in_progress', ?int $response_status = null, ?array $response = null, ?DateTimeImmutable $completed_at = null)
    {
        $this->booking_id = $booking_id;
        $this->status = $status;
        $this->response_status = $response_status;
        $this->response = $response;
        $this->completed_at = $completed_at;
        $this->property_id = $claim->property_id;
        $this->key = $claim->key;
        $this->request_hash = $claim->fingerprint;
        $this->claim_token = $claim->claim_token;
        $this->created_at = $claim->created_at;
        $this->expires_at = $claim->expires_at;
    }
    /** Whether the first request stored its whole answer. */
    public function has_answer(): bool
    {
        return 'completed' === $this->status && null !== $this->response_status && null !== $this->response;
    }
    /** Whether the stored answer contains a successful result. */
    public function answered_success(): bool
    {
        return $this->has_answer() && $this->response_status >= 200 && $this->response_status < 300;
    }
}
