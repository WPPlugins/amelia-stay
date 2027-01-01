<?php

/**
 * Physical accommodation assignment workflow.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\DTO\BookingAssignmentResult;
use AmeliaStay\Domain\Booking\ValueObject\ActorType;
use AmeliaStay\Domain\Exception\BookingException;
use AmeliaStay\Domain\Shared\Port\TransactionManagerInterface;
use Throwable;
/**
 * Assigns or unassigns a physical room with collision and service-status checks.
 */
final class BookingAssignmentService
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
     * Constructor.
     *
     * @param TransactionManagerInterface $transactions Transaction boundary.
     * @param BookingAssignmentExecutor   $executor     Transaction-aware executor.
     */
    public function __construct(TransactionManagerInterface $transactions, \AmeliaStay\Application\Booking\Service\BookingAssignmentExecutor $executor)
    {
        $this->transactions = $transactions;
        $this->executor = $executor;
    }
    /**
     * Assign a room or null for the unassigned lane.
     *
     * @param int         $property_id     Property scope.
     * @param int         $booking_id      Booking id.
     * @param int|null    $accommodation_id Physical room id or null.
     * @param int         $actor_user_id   Acting administrator.
     * @param string|null $expected_version Version returned by assignment options.
     *
     * @throws BookingException When booking or assignment validation fails.
     */
    public function assign(int $property_id, int $booking_id, ?int $accommodation_id, int $actor_user_id, ?string $expected_version = null): BookingAssignmentResult
    {
        $this->transactions->begin();
        try {
            $result = $this->executor->execute($property_id, $booking_id, $accommodation_id, ActorType::admin(), $actor_user_id > 0 ? $actor_user_id : null, $expected_version);
            $this->transactions->commit();
        } catch (BookingException $exception) {
            $this->transactions->rollback();
            throw $exception;
        } catch (Throwable $cause) {
            $this->transactions->rollback();
            $exception = new BookingException('Could not assign accommodation.', 'ameliastay_booking_assignment_failed', 500, array(), $cause);
            throw $exception;
        }
        return $result;
    }
}
