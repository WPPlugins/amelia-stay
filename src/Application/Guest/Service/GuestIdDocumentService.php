<?php

/**
 * Manage the latest document for a guest.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Application\Guest\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Guest\Entity\GuestIdDocument;
use AmeliaStay\Domain\Guest\ValueObject\GuestIdDocumentData;
use AmeliaStay\Domain\Guest\Repository\GuestIdDocumentRepositoryInterface;
use AmeliaStay\Domain\Property\Repository\PropertyRepositoryInterface;
use AmeliaStay\Domain\Shared\Port\TransactionManagerInterface;
use AmeliaStay\Domain\Guest\Entity\Guest;
use AmeliaStay\Domain\Guest\Repository\GuestRepositoryInterface;
use AmeliaStay\Domain\Exception\GuestException;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use AmeliaStay\Domain\Property\Repository\PropertyQueryFilter;
/** Staff can replace a document, public checkout can only fill a gap. */
final class GuestIdDocumentService
{
    /**
     * @var GuestIdDocumentRepositoryInterface
     */
    private GuestIdDocumentRepositoryInterface $documents;
    /**
     * @var GuestRepositoryInterface
     */
    private GuestRepositoryInterface $guests;
    /**
     * @var PropertyRepositoryInterface
     */
    private PropertyRepositoryInterface $properties;
    /**
     * @var TransactionManagerInterface
     */
    private TransactionManagerInterface $transactions;
    /**
     * Coordinate guest and document writes.
     *
     * @param GuestIdDocumentRepositoryInterface $documents Documents.
     * @param GuestRepositoryInterface           $guests Guests.
     * @param PropertyRepositoryInterface        $properties Properties.
     * @param TransactionManagerInterface        $transactions Staff document transactions.
     */
    public function __construct(GuestIdDocumentRepositoryInterface $documents, GuestRepositoryInterface $guests, PropertyRepositoryInterface $properties, TransactionManagerInterface $transactions)
    {
        $this->documents = $documents;
        $this->guests = $guests;
        $this->properties = $properties;
        $this->transactions = $transactions;
    }
    /**
     * Find the current document.
     *
     * @param int $guest_id Guest id.
     */
    public function latest(int $guest_id): ?GuestIdDocument
    {
        return $this->documents->latest_for_guest($guest_id);
    }
    /**
     * Batch lookup for a guest page.
     *
     * @param int[] $ids Guest ids.
     * @return array<int,GuestIdDocument>
     */
    public function latest_for_guests(array $ids): array
    {
        return $this->documents->latest_for_guests($ids);
    }
    /**
     * Save staff input for the booking guest.
     *
     * @param int                 $guest_id Guest id.
     * @param GuestIdDocumentData $data Data.
     * @throws GuestException If input or guest is invalid.
     */
    public function replace_latest_for_guest_id(int $guest_id, GuestIdDocumentData $data): GuestIdDocument
    {
        if ($this->guests->find_by_id(new EntityId($guest_id)) === null) {
            throw GuestException::not_found();
        }
        $guest = $this->guests->find_by_id(new EntityId($guest_id));
        return $this->replace_latest($guest, $data);
    }
    /**
     * Keep the latest row even on a type change.
     *
     * @param Guest               $guest Guest.
     * @param GuestIdDocumentData $data Data.
     * @throws \Throwable On failure after rolling back staff writes.
     */
    public function replace_latest(Guest $guest, GuestIdDocumentData $data): GuestIdDocument
    {
        $this->transactions->begin();
        try {
            $document = $this->write_latest((int) $guest->get_id(), $data);
            $this->protect_guest($guest, $document);
            $this->transactions->commit();
        } catch (\Throwable $error) {
            $this->transactions->rollback();
            throw $error;
        }
        return $document;
    }
    /**
     * Replace any conflicting type within the staff transaction.
     *
     * @param int                 $guest_id Guest id.
     * @param GuestIdDocumentData $data Data.
     */
    private function write_latest(int $guest_id, GuestIdDocumentData $data): GuestIdDocument
    {
        $latest = $this->latest($guest_id);
        if (null === $latest) {
            return $this->documents->insert($guest_id, $data);
        }
        if ($latest->type !== $data->type) {
            $other = $this->documents->find_for_guest_and_type($guest_id, $data->type);
            if (null !== $other && $other->id !== $latest->id) {
                $this->documents->delete($other->id);
            }
        }
        return $this->documents->update($latest->id, $data);
    }
    /**
     * Never replace a document on the basis of an email match.
     *
     * @param Guest               $guest Guest.
     * @param GuestIdDocumentData $data Data.
     * @throws \RuntimeException If the insert failed without a concurrent document.
     */
    public function add_if_none(Guest $guest, GuestIdDocumentData $data): void
    {
        $guest_id = (int) $guest->get_id();
        if (null !== $this->latest($guest_id)) {
            return;
        }
        try {
            $document = $this->documents->insert($guest_id, $data);
        } catch (\RuntimeException $exception) {
            // Another checkout may have committed after our transaction's snapshot.
            if (null !== $this->documents->latest_for_guest($guest_id, \true)) {
                return;
            }
            throw $exception;
        }
        $this->protect_guest($guest, $document);
    }
    /**
     * Ensure the key inspector sees every protected guest.
     *
     * @param Guest           $guest Guest.
     * @param GuestIdDocument $document Document.
     */
    private function protect_guest(Guest $guest, GuestIdDocument $document): void
    {
        if ($document->number_protected) {
            $this->guests->save($guest);
        }
    }
    /**
     * Clear the visible document.
     *
     * @param int $guest_id Guest id.
     */
    public function delete_latest(int $guest_id): void
    {
        $latest = $this->latest($guest_id);
        if (null !== $latest) {
            $this->documents->delete($latest->id);
        }
    }
    /**
     * Purge a deleted guest.
     *
     * @param int $guest_id Guest id.
     */
    public function delete_all(int $guest_id): void
    {
        $this->documents->delete_for_guest($guest_id);
    }
    /** Determine whether to show empty states on portfolio guest rows. */
    public function collected_by_any_property(): bool
    {
        $offset = 0;
        do {
            $page = $this->properties->find_all(new PropertyQueryFilter(null, null, null, 50, $offset));
            foreach ($page as $property) {
                if ($property->collects_guest_id_documents()) {
                    return \true;
                }
            }
            $offset += 50;
            $size = count($page);
        } while (50 === $size);
        return \false;
    }
}
