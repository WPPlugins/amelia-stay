<?php

/**
 * Shared transactional and presentation ports for booking use-cases.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Guest\Entity\Guest;
use AmeliaStay\Domain\Guest\ValueObject\GuestIdDocumentData;
use AmeliaStay\Application\Guest\Service\GuestIdDocumentService;
use AmeliaStay\Domain\Shared\Port\EventDispatcherInterface;
use AmeliaStay\Domain\Shared\Port\HtmlEscaperInterface;
use AmeliaStay\Domain\Shared\Port\TransactionManagerInterface;
use AmeliaStayVendor\Psr\Log\LoggerInterface;
use AmeliaStayVendor\Psr\Log\NullLogger;
/**
 * Groups DB transactions, integration hooks, and HTML escaping for booking services.
 */
final class BookingWorkflowPorts
{
    /**
     * @var TransactionManagerInterface
     */
    public TransactionManagerInterface $transactions;
    /**
     * @var EventDispatcherInterface
     */
    public EventDispatcherInterface $events;
    /**
     * @var HtmlEscaperInterface
     */
    public HtmlEscaperInterface $html;
    /**
     * @var LoggerInterface
     */
    public LoggerInterface $logger;
    /**
     * @var ConfirmationRoomAutoAssigner|null
     */
    public ?\AmeliaStay\Application\Booking\Service\ConfirmationRoomAutoAssigner $room_assigner = null;
    /**
     * @var GuestIdDocumentService|null
     */
    public ?GuestIdDocumentService $guest_id_documents = null;
    /**
     * Bundles transactional and presentation dependencies for booking workflows.
     *
     * @param TransactionManagerInterface       $transactions DB transactions.
     * @param EventDispatcherInterface          $events       Side-effect hooks.
     * @param HtmlEscaperInterface              $html         HTML escaping helper.
     * @param LoggerInterface                   $logger       Workflow failure logging.
     * @param ConfirmationRoomAutoAssigner|null $room_assigner Confirmation assignment.
     * @param GuestIdDocumentService|null       $guest_id_documents Optional public registration.
     */
    public function __construct(TransactionManagerInterface $transactions, EventDispatcherInterface $events, HtmlEscaperInterface $html, ?LoggerInterface $logger = null, ?\AmeliaStay\Application\Booking\Service\ConfirmationRoomAutoAssigner $room_assigner = null, ?GuestIdDocumentService $guest_id_documents = null)
    {
        $logger ??= new NullLogger();
        $this->transactions = $transactions;
        $this->events = $events;
        $this->html = $html;
        $this->logger = $logger;
        $this->room_assigner = $room_assigner;
        $this->guest_id_documents = $guest_id_documents;
    }
    /**
     * Dispatch a hook after a committed change; a failing listener is reported, never rethrown.
     *
     * @param string|null $event       Hook name; null dispatches nothing.
     * @param string      $error_event Hook that receives the listener's exception.
     * @param mixed       ...$payload  Listener arguments.
     */
    public function dispatch_after_commit(?string $event, string $error_event, ...$payload): void
    {
        if (null === $event) {
            return;
        }
        try {
            $this->events->dispatch($event, ...$payload);
        } catch (\Throwable $exception) {
            $this->report_listener_failure($event, $error_event, $exception);
        }
    }
    /**
     * Hand a listener's exception to the error hook; a failing error listener is only logged.
     *
     * The change is already committed, so neither failure may fail the request or skip the next hook.
     *
     * @param string     $event       Hook whose listener failed.
     * @param string     $error_event Hook that receives the listener's exception.
     * @param \Throwable $exception   The listener's exception.
     */
    private function report_listener_failure(string $event, string $error_event, \Throwable $exception): void
    {
        try {
            $this->events->dispatch($error_event, $exception);
        } catch (\Throwable $report_error) {
            $this->logger->error('Booking workflow error hook failed.', array('event' => $event, 'error_event' => $error_event, 'listener_error' => $exception->getMessage(), 'report_error' => $report_error->getMessage()));
        }
    }
    /**
     * Retain an existing guest document when confirming a public booking.
     *
     * @param Guest                    $guest Guest.
     * @param GuestIdDocumentData|null $document Document.
     */
    public function register_guest_document(Guest $guest, ?GuestIdDocumentData $document): void
    {
        if (null !== $document) {
            ($nullsafeVariable1 = $this->guest_id_documents) ? $nullsafeVariable1->add_if_none($guest, $document) : null;
        }
    }
}
