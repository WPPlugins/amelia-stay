<?php

/**
 * Guest document REST boundary.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Rest\Guest\Support;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Guest\Entity\GuestIdDocument;
use AmeliaStay\Domain\Guest\ValueObject\GuestIdDocumentData;
use AmeliaStay\Domain\Exception\GuestException;
/** Only masked data is shared between controllers. */
final class GuestIdDocumentResourceMapper
{
    /**
     * Read the registration fields.
     *
     * @param mixed $value Submitted object.
     * @throws GuestException For malformed input.
     */
    public static function input($value): ?GuestIdDocumentData
    {
        if (null === $value) {
            return null;
        }
        if (!is_array($value) || !empty($value) && array_key_exists(0, $value)) {
            throw GuestException::invalid_id_document('id_document', 'invalid');
        }
        return GuestIdDocumentData::from_input($value['type'] ?? null, $value['number'] ?? null, $value['issuing_country_code'] ?? null);
    }
    /**
     * List view.
     *
     * @param GuestIdDocument|null $document Latest document.
     * @return array<string,string>|null
     */
    public static function masked(?GuestIdDocument $document): ?array
    {
        return null === $document ? null : array('type' => $document->type->value, 'number_masked' => $document->masked_number(), 'issuing_country_code' => $document->issuing_country_code, 'updated_at' => $document->updated_at->format('Y-m-d\TH:i:s\Z'));
    }
}
