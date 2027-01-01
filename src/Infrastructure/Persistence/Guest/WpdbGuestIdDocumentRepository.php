<?php

/**
 * Guest document persistence.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Guest;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Guest\Entity\GuestIdDocument;
use AmeliaStay\Domain\Guest\ValueObject\GuestIdDocumentData;
use AmeliaStay\Domain\Guest\ValueObject\GuestIdDocumentType;
use AmeliaStay\Domain\Guest\Repository\GuestIdDocumentRepositoryInterface;
/** Keep document queries separate from guest search and exports. */
final class WpdbGuestIdDocumentRepository implements GuestIdDocumentRepositoryInterface
{
    /**
     * @var object
     */
    private object $wpdb;
    /**
     * @var GuestPiiValueCipher
     */
    private \AmeliaStay\Infrastructure\Persistence\Guest\GuestPiiValueCipher $cipher;
    /**
     * Use the current blog and guest key.
     *
     * @param object              $wpdb Wpdb.
     * @param GuestPiiValueCipher $cipher Cipher.
     */
    public function __construct(object $wpdb, \AmeliaStay\Infrastructure\Persistence\Guest\GuestPiiValueCipher $cipher)
    {
        $this->wpdb = $wpdb;
        $this->cipher = $cipher;
    }
    /** Current blog's document table. */
    private function table(): string
    {
        return $this->wpdb->prefix . 'amst_guest_id_documents';
    }
    /**
     * Most recently edited document.
     *
     * @param int  $guest_id Guest id.
     * @param bool $current Read the current row even inside a repeatable-read transaction.
     */
    public function latest_for_guest(int $guest_id, bool $current = \false): ?GuestIdDocument
    {
        $wpdb = $this->wpdb;
        if ($current) {
            return $this->one($wpdb->get_row($wpdb->prepare('SELECT * FROM %i WHERE guest_id = %d ORDER BY updated_at DESC, id DESC LIMIT 1 LOCK IN SHARE MODE', $this->table(), $guest_id), \ARRAY_A));
        }
        return $this->one($wpdb->get_row($wpdb->prepare('SELECT * FROM %i WHERE guest_id = %d ORDER BY updated_at DESC, id DESC LIMIT 1', $this->table(), $guest_id), \ARRAY_A));
    }
    /**
     * Fetch a page of documents keyed by guest.
     *
     * @param int[] $guest_ids Guest ids.
     * @return array<int, GuestIdDocument>
     */
    public function latest_for_guests(array $guest_ids): array
    {
        if (empty($guest_ids)) {
            return array();
        }
        $wpdb = $this->wpdb;
        $rows = $wpdb->get_results($wpdb->prepare('SELECT * FROM %i WHERE guest_id IN (' . implode(',', array_fill(0, count($guest_ids), '%d')) . ') ORDER BY updated_at DESC, id DESC', array_merge(array($this->table()), $guest_ids)), \ARRAY_A);
        $this->check($rows);
        $latest = array();
        foreach ($rows as $row) {
            $guest_id = (int) $row['guest_id'];
            if (!array_key_exists($guest_id, $latest)) {
                $latest[$guest_id] = $this->hydrate($row);
            }
        }
        return array_filter($latest);
    }
    /**
     * Find a conflicting type before a staff replacement.
     *
     * @param int                 $guest_id Guest id.
     * @param GuestIdDocumentType $type Type.
     */
    public function find_for_guest_and_type(int $guest_id, GuestIdDocumentType $type): ?GuestIdDocument
    {
        $wpdb = $this->wpdb;
        return $this->one($wpdb->get_row($wpdb->prepare('SELECT * FROM %i WHERE guest_id = %d AND type = %s', $this->table(), $guest_id, $type->value), \ARRAY_A));
    }
    /**
     * Save the first document.
     *
     * @param int                 $guest_id Guest id.
     * @param GuestIdDocumentData $data Data.
     */
    public function insert(int $guest_id, GuestIdDocumentData $data): GuestIdDocument
    {
        $wpdb = $this->wpdb;
        $row = $this->row($data);
        $row['guest_id'] = $guest_id;
        $row['created_at'] = $row['updated_at'];
        $previous = $wpdb->suppress_errors(\true);
        try {
            $this->check($wpdb->insert($this->table(), $row));
        } finally {
            $wpdb->suppress_errors($previous);
        }
        return $this->saved((int) $wpdb->insert_id);
    }
    /**
     * Replace an existing document in place.
     *
     * @param int                 $id Id.
     * @param GuestIdDocumentData $data Data.
     */
    public function update(int $id, GuestIdDocumentData $data): GuestIdDocument
    {
        $wpdb = $this->wpdb;
        $previous = $wpdb->suppress_errors(\true);
        try {
            $this->check($wpdb->update($this->table(), $this->row($data), array('id' => $id)));
        } finally {
            $wpdb->suppress_errors($previous);
        }
        return $this->saved($id);
    }
    /**
     * Delete a single document.
     *
     * @param int $id Id.
     */
    public function delete(int $id): void
    {
        $this->check($this->wpdb->delete($this->table(), array('id' => $id)));
    }
    /**
     * Purge documents before soft deletion.
     *
     * @param int $guest_id Guest id.
     */
    public function delete_for_guest(int $guest_id): void
    {
        $this->check($this->wpdb->delete($this->table(), array('guest_id' => $guest_id)));
    }
    /**
     * Encode the mutable columns.
     *
     * @param GuestIdDocumentData $data Data.
     * @return array<string,mixed>
     */
    private function row(GuestIdDocumentData $data): array
    {
        list($number, $encrypted) = $this->cipher->for_storage($data->number);
        return array('type' => $data->type->value, 'number' => $number, 'issuing_country_code' => $data->issuing_country_code, 'pii_encrypted' => (int) $encrypted, 'updated_at' => gmdate('Y-m-d H:i:s'));
    }
    /**
     * Load the saved row by its own key.
     *
     * @param int $id Id.
     * @throws \RuntimeException On storage failure.
     */
    private function saved(int $id): GuestIdDocument
    {
        $wpdb = $this->wpdb;
        $row = $wpdb->get_row($wpdb->prepare('SELECT * FROM %i WHERE id = %d', $this->table(), $id), \ARRAY_A);
        if ($this->one($row) === null) {
            throw new \RuntimeException('Missing guest document.');
        }
        return $this->one($row);
    }
    /**
     * Distinguish an empty result from a failed read.
     *
     * @param mixed $row Row.
     */
    private function one($row): ?GuestIdDocument
    {
        $this->check($row);
        return is_array($row) ? $this->hydrate($row) : null;
    }
    /**
     * Build a document from a database row.
     *
     * @param array<string,mixed> $row Row.
     */
    private function hydrate(array $row): ?GuestIdDocument
    {
        $type = GuestIdDocumentType::tryFrom($row['type']);
        if (null === $type) {
            return null;
        }
        $flag = (bool) $row['pii_encrypted'];
        return new GuestIdDocument((int) $row['id'], (int) $row['guest_id'], $type, $this->cipher->from_storage($row['number'], $flag, 'id_document_number'), $row['issuing_country_code'], $flag, new \DateTimeImmutable($row['updated_at'], new \DateTimeZone('UTC')));
    }
    /**
     * Never propagate SQL or values into error messages.
     *
     * @param mixed $result Result.
     * @throws \RuntimeException On storage failure.
     */
    private function check($result): void
    {
        if (\false === $result || '' !== $this->wpdb->last_error) {
            throw new \RuntimeException('Guest document storage failed.');
        }
    }
}
