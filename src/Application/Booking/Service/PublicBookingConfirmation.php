<?php

/**
 * Idempotent orchestration of the public confirm boundary.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\Command\BookingRequest;
use AmeliaStay\Application\Booking\DTO\BookingCreationResult;
use AmeliaStay\Application\Booking\DTO\ConfirmAnswer;
use AmeliaStay\Domain\Availability\Port\ClockProviderInterface;
use AmeliaStay\Domain\Booking\Repository\BookingRepositoryInterface;
use AmeliaStay\Domain\Booking\Repository\ConfirmKeyRepositoryInterface;
use AmeliaStay\Domain\Booking\Service\ConfirmKeyErrors;
use AmeliaStay\Domain\Booking\Service\ConfirmKeyPolicy;
use AmeliaStay\Domain\Booking\ValueObject\ConfirmClaim;
use AmeliaStay\Domain\Booking\ValueObject\ConfirmKeyRecord;
use AmeliaStay\Domain\Booking\ValueObject\BookingConfirmationToken;
use AmeliaStay\Domain\Booking\ValueObject\ConfirmKeyDecision;
use AmeliaStay\Domain\Booking\ValueObject\IdempotencyKey;
use AmeliaStay\Domain\Booking\ValueObject\RequestFingerprint;
use AmeliaStay\Domain\Exception\DomainException;
use AmeliaStayVendor\Psr\Log\LoggerInterface;
/** Replays never enter the creation transaction or payment gateway. */
final class PublicBookingConfirmation
{
    /**
     * @var BookingCreationService
     */
    private \AmeliaStay\Application\Booking\Service\BookingCreationService $creation;
    /**
     * @var ConfirmKeyRepositoryInterface
     */
    private ConfirmKeyRepositoryInterface $keys;
    /**
     * @var BookingRepositoryInterface
     */
    private BookingRepositoryInterface $bookings;
    /**
     * @var ClockProviderInterface
     */
    private ClockProviderInterface $clock;
    /**
     * @var LoggerInterface
     */
    private LoggerInterface $logger;
    /**
     * Constructor.
     *
     * @param BookingCreationService        $creation Booking creation and payment start.
     * @param ConfirmKeyRepositoryInterface $keys     Confirm attempts.
     * @param BookingRepositoryInterface    $bookings Replay eligibility.
     * @param ClockProviderInterface        $clock    Current UTC instant.
     * @param LoggerInterface               $logger   Persistence warnings.
     */
    public function __construct(\AmeliaStay\Application\Booking\Service\BookingCreationService $creation, ConfirmKeyRepositoryInterface $keys, BookingRepositoryInterface $bookings, ClockProviderInterface $clock, LoggerInterface $logger)
    {
        $this->creation = $creation;
        $this->keys = $keys;
        $this->bookings = $bookings;
        $this->clock = $clock;
        $this->logger = $logger;
    }
    /**
     * Run or replay one public checkout attempt.
     *
     * @param BookingRequest                                                          $request     Checkout details.
     * @param IdempotencyKey                                                          $key         Attempt identity.
     * @param RequestFingerprint                                                      $fingerprint Sanitized arguments digest.
     * @param callable(BookingCreationResult, BookingConfirmationToken):ConfirmAnswer $on_success  First success response builder.
     * @param callable(DomainException, ?BookingConfirmationToken):ConfirmAnswer      $on_error    First error response builder.
     * @param string|null                                                             $return_page_url Validated return page of this attempt.
     * @throws DomainException When creation fails or the key cannot be replayed.
     * @throws \LogicException When an opened claim has no confirmation token.
     */
    public function confirm(BookingRequest $request, IdempotencyKey $key, RequestFingerprint $fingerprint, callable $on_success, callable $on_error, ?string $return_page_url): ConfirmAnswer
    {
        $existing = $this->existing($key, $fingerprint);
        if (null !== $existing) {
            return $existing;
        }
        $claim = ConfirmClaim::open($key, $fingerprint, $request->property_id, $this->clock->now(), $return_page_url);
        if ($claim->confirmation_token === null) {
            throw new \LogicException('An opened confirm claim must carry a confirmation token.');
        }
        $token = $claim->confirmation_token;
        try {
            $result = $this->creation->create($request, $claim);
        } catch (DomainException $exception) {
            if (ConfirmKeyErrors::IN_PROGRESS === $exception->get_error_code()) {
                if ($this->existing($key, $fingerprint) === null) {
                    throw $exception;
                }
                return $this->existing($key, $fingerprint);
            }
            return $this->failed_attempt($claim, $exception, $on_error);
        }
        $answer = $on_success($result, $token);
        $this->store($claim, $answer);
        return $answer;
    }
    /**
     * An ownership lookup failure must not replace the original domain error.
     *
     * @param ConfirmClaim $claim Attempt whose error may be stored.
     */
    private function owned_claim(ConfirmClaim $claim): ?ConfirmKeyRecord
    {
        try {
            $row = $this->keys->find($claim->key);
            return null !== $row && $row->claim_token === $claim->claim_token ? $row : null;
        } catch (\Throwable $exception) {
            $this->logger->warning('Public booking confirmation ownership could not be read.', array('booking_id' => null));
            return null;
        }
    }
    /**
     * Return the stored first error unless its booking is known to have been removed.
     *
     * @param ConfirmClaim                                                       $claim Attempt identity.
     * @param DomainException                                                    $exception Original checkout failure.
     * @param callable(DomainException, ?BookingConfirmationToken):ConfirmAnswer $on_error Error builder.
     * @throws DomainException When no booking survived the attempt.
     */
    private function failed_attempt(ConfirmClaim $claim, DomainException $exception, callable $on_error): ConfirmAnswer
    {
        $row = $this->owned_claim($claim);
        if (null !== $row) {
            $kept = \false;
            try {
                $kept = null !== $row->booking_id && null !== $this->bookings->find_by_id($row->booking_id);
            } catch (\Throwable $lookup_error) {
                $kept = \true;
            }
            $answer = $on_error($exception, $kept ? $claim->confirmation_token : null);
            $this->store($claim, $answer, $row);
            if ($kept) {
                $this->logger->warning('Public booking confirmation kept its booking after payment failure.', array('booking_id' => $row->booking_id, 'error_code' => $exception->get_error_code()));
                return $answer;
            }
        }
        throw $exception;
    }
    /**
     * Decide an existing committed attempt in autocommit, before creation begins.
     *
     * @param IdempotencyKey     $key         Attempt identity.
     * @param RequestFingerprint $fingerprint Sanitized arguments digest.
     * @throws DomainException When the key is not eligible for replay.
     */
    public function existing(IdempotencyKey $key, RequestFingerprint $fingerprint): ?ConfirmAnswer
    {
        $row = $this->keys->find($key);
        $booking_status = null;
        if (null !== $row && $row->answered_success() && null !== $row->booking_id) {
            $booking_status = ($nullsafeVariable1 = $this->bookings->find_by_id($row->booking_id)) ? $nullsafeVariable1->status->value() : null;
        }
        $decision = (new ConfirmKeyPolicy())->decide($row, $fingerprint, $booking_status, $this->clock->now());
        if (ConfirmKeyDecision::Run() === $decision) {
            return null;
        }
        if (ConfirmKeyDecision::Replay() === $decision) {
            return new ConfirmAnswer($row->response_status, $row->response);
        }
        switch ($decision) {
            case ConfirmKeyDecision::Reused():
                $exception = ConfirmKeyErrors::key_reused();
                break;
            case ConfirmKeyDecision::InProgress():
                $exception = ConfirmKeyErrors::in_progress();
                break;
            case ConfirmKeyDecision::Incomplete():
                $exception = ConfirmKeyErrors::incomplete();
                break;
            case ConfirmKeyDecision::Expired():
                $exception = ConfirmKeyErrors::expired();
                break;
        }
        throw $exception;
    }
    /**
     * A response-storage failure must never hide an already-created booking's answer.
     *
     * @param ConfirmClaim          $claim  Owned attempt.
     * @param ConfirmAnswer         $answer First answer.
     * @param ConfirmKeyRecord|null $owned Already-read owned claim on a failed attempt.
     */
    private function store(ConfirmClaim $claim, ConfirmAnswer $answer, ?ConfirmKeyRecord $owned = null): void
    {
        $booking_id = ($nullsafeVariable2 = $owned) ? $nullsafeVariable2->booking_id : null;
        try {
            if (null === $owned) {
                $booking_id = ($nullsafeVariable3 = $this->keys->find($claim->key)) ? $nullsafeVariable3->booking_id : null;
            }
            if ($this->keys->complete($claim, $answer->status, $answer->body, $this->clock->now())) {
                return;
            }
        } catch (\Throwable $exception) {
            // Do not log the response, key, payload, or exception: they may contain payment secrets.
            $this->logger->warning('Public booking confirmation answer could not be stored.', array('booking_id' => $booking_id));
            return;
        }
        $this->logger->warning('Public booking confirmation answer could not be stored.', array('booking_id' => $booking_id));
    }
}
