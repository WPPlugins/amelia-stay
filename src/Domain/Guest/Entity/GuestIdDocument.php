<?php

/**
 * Stored guest document.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Guest\Entity;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Guest\ValueObject\GuestIdDocumentType;
use DateTimeImmutable;
/** An unreadable protected number stays null. */
final class GuestIdDocument
{
    /**
     * @var int
     * @readonly
     */
    public int $id;
    /**
     * @var int
     * @readonly
     */
    public int $guest_id;
    /**
     * @var GuestIdDocumentType
     * @readonly
     */
    public GuestIdDocumentType $type;
    /**
     * @var string|null
     * @readonly
     */
    public ?string $number;
    /**
     * @var string
     * @readonly
     */
    public string $issuing_country_code;
    /**
     * @var bool
     * @readonly
     */
    public bool $number_protected;
    /**
     * @var DateTimeImmutable
     * @readonly
     */
    public DateTimeImmutable $updated_at;
    /**
     * Hydrate a document.
     *
     * @param int                 $id Id.
     * @param int                 $guest_id Guest id.
     * @param GuestIdDocumentType $type Type.
     * @param string|null         $number Number.
     * @param string              $issuing_country_code Issuing country code.
     * @param bool                $number_protected Number protected.
     * @param DateTimeImmutable   $updated_at Updated at.
     */
    public function __construct(int $id, int $guest_id, GuestIdDocumentType $type, ?string $number, string $issuing_country_code, bool $number_protected, DateTimeImmutable $updated_at)
    {
        $this->id = $id;
        $this->guest_id = $guest_id;
        $this->type = $type;
        $this->number = $number;
        $this->issuing_country_code = $issuing_country_code;
        $this->number_protected = $number_protected;
        $this->updated_at = $updated_at;
    }
    /** Reveal at most half the characters, capped at four. */
    public function masked_number(): string
    {
        $value = $this->number ?? '';
        $count = min(4, intdiv(mb_strlen($value), 2));
        return '••••' . (0 === $count ? '' : mb_substr($value, -$count));
    }
}
