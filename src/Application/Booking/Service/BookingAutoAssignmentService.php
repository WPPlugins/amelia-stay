<?php

/**
 * Bulk commit workflow for booking auto-assignment.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Booking\ValueObject\ActorType;
use AmeliaStay\Domain\Exception\BookingException;
use AmeliaStay\Domain\Shared\Port\TransactionManagerInterface;
use AmeliaStayVendor\Psr\Log\LoggerInterface;
use Throwable;
/**
 * Commits previewed room proposals with best-effort domain conflict handling.
 */
final class BookingAutoAssignmentService
{
    /**
     * @var TransactionManagerInterface
     */
    private TransactionManagerInterface $transactions;
    /**
     * @var BookingAssignmentExecutor
     */
    private \AmeliaStay\Application\Booking\Service\BookingAssignmentExecutor $executor;
    /**
     * @var LoggerInterface
     */
    private LoggerInterface $logger;
    /**
     * Constructor.
     *
     * @param TransactionManagerInterface $transactions Database transaction boundary.
     * @param BookingAssignmentExecutor   $executor     Locked assignment operation.
     * @param LoggerInterface             $logger       Commit failure logger.
     */
    public function __construct(TransactionManagerInterface $transactions, \AmeliaStay\Application\Booking\Service\BookingAssignmentExecutor $executor, LoggerInterface $logger)
    {
        $this->transactions = $transactions;
        $this->executor = $executor;
        $this->logger = $logger;
    }
    /**
     * Commit exact preview proposals.
     *
     * @param int                            $property_id Property scope.
     * @param array<int,array<string,mixed>> $proposals  Token-verified proposals.
     * @param int                            $actor_id    Acting administrator.
     *
     * @return array<string,mixed>
     *
     * @throws BookingException On an unexpected transaction or persistence failure.
     */
    public function commit(int $property_id, array $proposals, int $actor_id): array
    {
        $stage = 'begin';
        $assigned = array();
        $unchanged = array();
        $skipped = array();
        try {
            $this->transactions->begin();
            $stage = 'commit';
            // Every room before the first booking is read: a later proposal's room locked after
            // that read would be checked against a stale snapshot.
            $room_locks = $this->executor->lock_rooms($property_id, \array_map(static fn(array $proposal): int => (int) $proposal['accommodation_id'], $proposals));
            foreach ($proposals as $proposal) {
                try {
                    $result = $this->executor->execute($property_id, (int) $proposal['booking_id'], (int) $proposal['accommodation_id'], ActorType::admin(), $actor_id > 0 ? $actor_id : null, (string) $proposal['expected_version'], \true, $room_locks);
                    $item = $this->result_item($result->booking);
                    if ($result->changed) {
                        $assigned[] = $item;
                    } else {
                        $unchanged[] = $item;
                    }
                } catch (BookingException $exception) {
                    if ($exception->get_http_status() >= 500) {
                        throw $exception;
                    }
                    $skipped[] = array('booking_id' => (int) $proposal['booking_id'], 'code' => $exception->get_error_code(), 'message' => $exception->getMessage());
                }
            }
            $this->transactions->commit();
        } catch (Throwable $cause) {
            if ('commit' === $stage) {
                try {
                    $this->transactions->rollback();
                } catch (Throwable $rollback_failure) {
                    $this->log_commit_failure('rollback', $rollback_failure);
                }
            }
            $this->log_commit_failure($stage, $cause);
            $exception = new BookingException('Could not commit automatic room assignments.', 'ameliastay_auto_assignment_commit_failed', 500, array(), $cause);
            throw $exception;
        }
        return $this->response(\count($proposals), $assigned, $unchanged, $skipped);
    }
    /**
     * Record an infrastructure failure without exposing it in the REST payload.
     *
     * @param string    $stage   Failed transaction stage.
     * @param Throwable $failure Root failure.
     */
    private function log_commit_failure(string $stage, Throwable $failure): void
    {
        $this->logger->error('Automatic room assignment transaction failed.', array('stage' => $stage, 'exception' => $failure));
    }
    /**
     * Stable result representation for assigned or unchanged bookings.
     *
     * @param \AmeliaStay\Domain\Booking\Entity\Booking $booking Persisted booking.
     *
     * @return array<string,mixed>
     */
    private function result_item(\AmeliaStay\Domain\Booking\Entity\Booking $booking): array
    {
        return array('booking_id' => (int) $booking->id, 'accommodation_id' => $booking->calendar->accommodation_id, 'version' => $booking->timestamps->updated_at->format('Y-m-d\TH:i:s\Z'));
    }
    /**
     * Build the commit outcome envelope data.
     *
     * @param int                            $requested Proposal count.
     * @param array<int,array<string,mixed>> $assigned  Newly assigned results.
     * @param array<int,array<string,mixed>> $unchanged Idempotent results.
     * @param array<int,array<string,mixed>> $skipped   Domain conflicts.
     *
     * @return array<string,mixed>
     */
    private function response(int $requested, array $assigned, array $unchanged, array $skipped): array
    {
        $succeeded = \count($assigned) + \count($unchanged);
        return array('outcome' => 0 === $succeeded ? 'none' : (array() === $skipped ? 'complete' : 'partial'), 'summary' => array('requested' => $requested, 'assigned' => \count($assigned), 'unchanged' => \count($unchanged), 'skipped' => \count($skipped)), 'assigned' => $assigned, 'unchanged' => $unchanged, 'skipped' => $skipped);
    }
}
