<?php

/**
 * Notes, encryption flag, and soft-delete marker.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Guest\Entity;

defined( 'ABSPATH' ) || exit;

/**
 * Internal notes plus persisted PII / deletion state.
 */
final class GuestNotesAndFlags
{
    /**
     * @var string|null
     */
    private ?string $notes;
    /**
     * @var bool
     */
    private bool $pii_encrypted;
    /**
     * @var string|null
     */
    private ?string $deleted_at;
    /**
     * Constructor.
     *
     * @param string|null $notes          Internal notes.
     * @param bool        $pii_encrypted  Stored ciphertext flag.
     * @param string|null $deleted_at     Soft delete timestamp or null.
     */
    public function __construct(?string $notes, bool $pii_encrypted, ?string $deleted_at)
    {
        $this->notes = $notes;
        $this->pii_encrypted = $pii_encrypted;
        $this->deleted_at = $deleted_at;
    }
    /**
     * Internal notes when set.
     *
     * @return string|null
     */
    public function get_notes(): ?string
    {
        return $this->notes;
    }
    /**
     * Whether PII is stored encrypted at rest.
     *
     * @return bool
     */
    public function is_pii_encrypted(): bool
    {
        return $this->pii_encrypted;
    }
    /**
     * Soft-delete timestamp when set.
     *
     * @return string|null
     */
    public function get_deleted_at(): ?string
    {
        return $this->deleted_at;
    }
    /**
     * Copy with new notes.
     *
     * @param string|null $notes Notes.
     */
    public function with_notes(?string $notes): self
    {
        return new self($notes, $this->pii_encrypted, $this->deleted_at);
    }
    /**
     * Copy with PII ciphertext flag.
     *
     * @param bool $pii_encrypted Flag.
     */
    public function with_pii_flag(bool $pii_encrypted): self
    {
        return new self($this->notes, $pii_encrypted, $this->deleted_at);
    }
    /**
     * Copy with soft-delete timestamp.
     *
     * @param string|null $deleted_at Deleted at or null.
     */
    public function with_deleted_at(?string $deleted_at): self
    {
        return new self($this->notes, $this->pii_encrypted, $deleted_at);
    }
}
