<?php

/**
 * Public registration validation.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Rest\Booking\Support;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\GuestException;
use AmeliaStay\Domain\Guest\ValueObject\GuestIdDocumentData;
use AmeliaStay\Domain\Property\Repository\PropertyRepositoryInterface;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use WP_REST_Request;
/** Validate before claiming a public confirm key. */
final class PublicGuestIdDocumentInput
{
    /**
     * @var PropertyRepositoryInterface
     */
    private PropertyRepositoryInterface $properties;
    private const FIELDS = array('id_document.type' => 'id_document_type', 'id_document.number' => 'id_document_number', 'id_document.issuing_country_code' => 'id_document_country');
    /**
     * The property's setting decides, as in the booking form.
     *
     * @param PropertyRepositoryInterface $properties Properties.
     */
    public function __construct(PropertyRepositoryInterface $properties)
    {
        $this->properties = $properties;
    }
    /**
     * Register optional strings without defaults to preserve old fingerprints.
     *
     * @return array<string,mixed>
     */
    public static function args(): array
    {
        return array_fill_keys(array_values(self::FIELDS), array('type' => 'string', 'sanitize_callback' => 'sanitize_text_field'));
    }
    /**
     * Translate validation errors to public field names without reflecting guest data.
     *
     * @param WP_REST_Request $request Confirm input.
     * @param int             $property_id Booking property.
     * @throws GuestException On missing or invalid fields.
     */
    public function from_request(WP_REST_Request $request, int $property_id): ?GuestIdDocumentData
    {
        $property = $this->properties->find_by_id(new EntityId($property_id));
        $mode = null === $property ? 'off' : $property->guest_id_document_booking_form();
        if ('off' === $mode) {
            return null;
        }
        $values = array();
        foreach (self::FIELDS as $field) {
            $values[$field] = trim((string) $request->get_param($field));
        }
        if ('optional' === $mode && !array_diff($values, array(''))) {
            return null;
        }
        try {
            return GuestIdDocumentData::from_input($values['id_document_type'], $values['id_document_number'], $values['id_document_country']);
        } catch (GuestException $error) {
            $data = $error->get_data();
            throw new GuestException('Invalid ID document.', 'ameliastay_guest_id_document_invalid', 422, array('field' => esc_html(self::FIELDS[$data['field']]), 'reason' => esc_html($data['reason'])));
        }
    }
}
