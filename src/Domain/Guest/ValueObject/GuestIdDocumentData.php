<?php

/**
 * Validated document input.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Guest\ValueObject;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\GuestException;
use AmeliaStay\Domain\Shared\Service\IsoCountryCodes;
/** A complete document supplied by a guest or staff. */
final class GuestIdDocumentData
{
    /**
     * @var GuestIdDocumentType
     * @readonly
     */
    public \AmeliaStay\Domain\Guest\ValueObject\GuestIdDocumentType $type;
    /**
     * @var string
     * @readonly
     */
    public string $number;
    /**
     * @var string
     * @readonly
     */
    public string $issuing_country_code;
    /** Maximum plaintext characters. */
    public const NUMBER_MAX_LENGTH = 40;
    /**
     * Construct after validation.
     *
     * @param GuestIdDocumentType $type Type.
     * @param string              $number Number.
     * @param string              $issuing_country_code Issuing country code.
     */
    private function __construct(\AmeliaStay\Domain\Guest\ValueObject\GuestIdDocumentType $type, string $number, string $issuing_country_code)
    {
        $this->type = $type;
        $this->number = $number;
        $this->issuing_country_code = $issuing_country_code;
    }
    /**
     * Normalize and validate all fields together.
     *
     * @param mixed $type Type.
     * @param mixed $number Number.
     * @param mixed $country Country.
     * @throws GuestException If input or guest is invalid.
     */
    public static function from_input($type, $number, $country): self
    {
        $kind = \AmeliaStay\Domain\Guest\ValueObject\GuestIdDocumentType::tryFrom(self::required($type, 'type'));
        if (null === $kind) {
            throw GuestException::invalid_id_document('id_document.type', 'invalid');
        }
        $value = self::required($number, 'number');
        if (mb_strlen($value) > self::NUMBER_MAX_LENGTH) {
            throw GuestException::invalid_id_document('id_document.number', 'too_long');
        }
        $code = strtoupper(self::required($country, 'issuing_country_code'));
        if (!IsoCountryCodes::exists($code)) {
            throw GuestException::invalid_id_document('id_document.issuing_country_code', 'invalid');
        }
        return new self($kind, $value, $code);
    }
    /**
     * Validate before trimming can hide control characters.
     *
     * @param mixed  $value Value.
     * @param string $field Field.
     * @throws GuestException If input or guest is invalid.
     */
    private static function required($value, string $field): string
    {
        if (null === $value || is_string($value) && '' === trim($value)) {
            throw GuestException::invalid_id_document('id_document.' . \esc_html($field), 'required');
        }
        if (!is_string($value) || preg_match('/[\x00-\x1F\x7F]/', $value)) {
            throw GuestException::invalid_id_document('id_document.' . \esc_html($field), 'invalid');
        }
        return trim($value);
    }
}
