<?php

/**
 * Guest document storage port.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Guest\Repository;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Guest\Entity\GuestIdDocument;
use AmeliaStay\Domain\Guest\ValueObject\GuestIdDocumentData;
use AmeliaStay\Domain\Guest\ValueObject\GuestIdDocumentType;
/** Portfolio document operations. */
interface GuestIdDocumentRepositoryInterface
{
    /**
     * Most recently edited document.
     *
     * @param int  $guest_id Guest id.
     * @param bool $current Read the current row even inside a repeatable-read transaction.
     */
    public function latest_for_guest(int $guest_id, bool $current = \false): ?GuestIdDocument;
    /**
     * Fetch a page of documents keyed by guest.
     *
     * @param int[] $guest_ids Guest ids.
     * @return array<int, GuestIdDocument>
     */
    public function latest_for_guests(array $guest_ids): array;
    /**
     * Find a conflicting type before a staff replacement.
     *
     * @param int                 $guest_id Guest id.
     * @param GuestIdDocumentType $type Type.
     */
    public function find_for_guest_and_type(int $guest_id, GuestIdDocumentType $type): ?GuestIdDocument;
    /**
     * Save the first document.
     *
     * @param int                 $guest_id Guest id.
     * @param GuestIdDocumentData $data Data.
     */
    public function insert(int $guest_id, GuestIdDocumentData $data): GuestIdDocument;
    /**
     * Replace an existing document in place.
     *
     * @param int                 $id Id.
     * @param GuestIdDocumentData $data Data.
     */
    public function update(int $id, GuestIdDocumentData $data): GuestIdDocument;
    /**
     * Delete a single document.
     *
     * @param int $id Id.
     */
    public function delete(int $id): void;
    /**
     * Purge documents after soft deletion.
     *
     * @param int $guest_id Guest id.
     */
    public function delete_for_guest(int $guest_id): void;
}
