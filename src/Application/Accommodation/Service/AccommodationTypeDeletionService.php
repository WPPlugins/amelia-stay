<?php

/**
 * Accommodation type deletion workflow.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Accommodation\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\AccommodationType\Repository\AccommodationTypeRepositoryInterface;
use AmeliaStay\Domain\Availability\Port\ExternalCalendarConnectionsInterface;
use AmeliaStay\Domain\Shared\Port\TransactionManagerInterface;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use Throwable;
/**
 * Soft-deletes an accommodation type together with its retained calendar data.
 */
final class AccommodationTypeDeletionService
{
    /**
     * @var TransactionManagerInterface
     */
    private TransactionManagerInterface $transactions;
    /**
     * @var AccommodationTypeRepositoryInterface
     */
    private AccommodationTypeRepositoryInterface $accommodation_types;
    /**
     * @var ExternalCalendarConnectionsInterface
     */
    private ExternalCalendarConnectionsInterface $ical_connections;
    /**
     * Constructor.
     *
     * @param TransactionManagerInterface          $transactions        Transaction manager.
     * @param AccommodationTypeRepositoryInterface $accommodation_types Accommodation type repository.
     * @param ExternalCalendarConnectionsInterface $ical_connections    Stored calendar connections.
     */
    public function __construct(TransactionManagerInterface $transactions, AccommodationTypeRepositoryInterface $accommodation_types, ExternalCalendarConnectionsInterface $ical_connections)
    {
        $this->transactions = $transactions;
        $this->accommodation_types = $accommodation_types;
        $this->ical_connections = $ical_connections;
    }
    /**
     * Run the connection hook and the soft-delete in one transaction.
     *
     * @param int $property_id Property scope.
     * @param int $type_id     Accommodation type id.
     *
     * @throws Throwable When the hook or the soft-delete fails; nothing is changed.
     */
    public function delete(int $property_id, int $type_id): void
    {
        $this->transactions->begin();
        try {
            $this->ical_connections->before_type_delete($property_id, $type_id);
            $this->accommodation_types->soft_delete(new EntityId($property_id), new EntityId($type_id));
            $this->transactions->commit();
        } catch (Throwable $exception) {
            $this->transactions->rollback();
            throw $exception;
        }
    }
}
