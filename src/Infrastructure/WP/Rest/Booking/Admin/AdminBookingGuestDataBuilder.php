<?php

/**
 * Builds guest payload DTOs for admin booking creation.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest\Booking\Admin;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\BookingException;
use AmeliaStay\Domain\Guest\Entity\GuestComplianceDetails;
use AmeliaStay\Domain\Guest\Entity\GuestData;
use AmeliaStay\Domain\Guest\Entity\GuestExtras;
use AmeliaStay\Domain\Guest\ValueObject\Gender;
use AmeliaStay\Infrastructure\WP\Rest\Booking\Request\BookingRequestFields;
use InvalidArgumentException;
/**
 * Converts nested guest JSON into domain guest objects.
 */
final class AdminBookingGuestDataBuilder implements \AmeliaStay\Infrastructure\WP\Rest\Booking\Admin\AdminBookingGuestDataBuilderInterface
{
    /** Guest fields a staff booking can set. */
    private const FIELDS = array('first_name', 'last_name', 'email', 'phone', 'residence_country_code', 'country', 'nationality_code', 'date_of_birth', 'gender');
    /**
     * Build guest data from full request params.
     *
     * @param array<string, mixed> $params Request body.
     *
     * @return GuestData
     */
    public function from_params(array $params): GuestData
    {
        $guest_in = $this->guest_payload_array($params);
        $this->assert_known_fields($guest_in);
        $phone = $this->optional_guest_phone($guest_in);
        $identity = $this->require_guest_identity($guest_in, $phone);
        $extras = new GuestExtras($phone, null, null, null, null, null, $this->compliance_details($guest_in));
        return new GuestData($identity['first'], $identity['last'], $identity['email'], $extras);
    }
    /**
     * Refuse a filled guest field that would not be saved.
     *
     * @param array<string, mixed> $guest_in Guest object from JSON.
     *
     * @throws BookingException When a field is unknown.
     */
    private function assert_known_fields(array $guest_in): void
    {
        foreach ($guest_in as $name => $value) {
            if (!\in_array((string) $name, self::FIELDS, \true) && BookingRequestFields::is_filled($value)) {
                $exception = BookingException::unsupported_field('guest.' . \sanitize_key((string) $name));
                throw $exception;
            }
        }
    }
    /**
     * Returns the nested guest object from JSON or an empty array.
     *
     * @param array<string, mixed> $params JSON body.
     *
     * @return array<string, mixed>
     */
    private function guest_payload_array(array $params): array
    {
        if (isset($params['guest']) && \is_array($params['guest'])) {
            return $params['guest'];
        }
        return array();
    }
    /**
     * Parses and validates guest identity and at least one contact method.
     *
     * @param array<string, mixed> $guest_in Guest object from JSON.
     * @param string|null          $phone    Normalized optional phone.
     *
     * @return array{first: string, last: string, email: string}
     *
     * @throws InvalidArgumentException When identity or contact data is invalid.
     */
    private function require_guest_identity(array $guest_in, ?string $phone): array
    {
        $first = isset($guest_in['first_name']) ? \sanitize_text_field((string) $guest_in['first_name']) : '';
        $last = isset($guest_in['last_name']) ? \sanitize_text_field((string) $guest_in['last_name']) : '';
        if ('' === $first || '' === $last) {
            throw new InvalidArgumentException(\esc_html__('guest.first_name and guest.last_name are required.', 'amelia-stay'));
        }
        $email = $this->validated_optional_email($guest_in);
        $this->assert_contact_method($email, $phone);
        return array('first' => $first, 'last' => $last, 'email' => $email);
    }
    /**
     * Normalize an optional email and reject malformed non-empty values.
     *
     * @param array<string, mixed> $guest_in Guest object from JSON.
     *
     * @throws InvalidArgumentException When a provided email is malformed.
     */
    private function validated_optional_email(array $guest_in): string
    {
        $raw = isset($guest_in['email']) ? \trim((string) $guest_in['email']) : '';
        $email = \sanitize_email($raw);
        if ('' !== $raw && '' === $email) {
            throw new InvalidArgumentException(\esc_html__('guest.email must be a valid email address.', 'amelia-stay'));
        }
        return $email;
    }
    /**
     * Require at least one contact method for a staff-created booking.
     *
     * @param string      $email Normalized optional email.
     * @param string|null $phone Normalized optional phone.
     *
     * @throws InvalidArgumentException When neither contact method is provided.
     */
    private function assert_contact_method(string $email, ?string $phone): void
    {
        if ('' === $email && (null === $phone || '' === \trim($phone))) {
            throw new InvalidArgumentException(\esc_html__('Provide either guest.email or guest.phone.', 'amelia-stay'));
        }
    }
    /**
     * Reads an optional phone number from the guest JSON object.
     *
     * @param array<string, mixed> $guest_in Guest object from JSON.
     *
     * @return string|null
     */
    private function optional_guest_phone(array $guest_in): ?string
    {
        if (!isset($guest_in['phone'])) {
            return null;
        }
        return \sanitize_text_field((string) $guest_in['phone']);
    }
    /**
     * Reads an optional uppercase country code from the guest JSON object.
     *
     * @param array<string, mixed> $guest_in Guest object from JSON.
     *
     * @return string|null
     */
    private function optional_guest_country(array $guest_in): ?string
    {
        if (!isset($guest_in['residence_country_code']) && !isset($guest_in['country'])) {
            return null;
        }
        $value = $guest_in['residence_country_code'] ?? $guest_in['country'];
        $sanitized = \sanitize_text_field((string) $value);
        $country = \strtoupper(\trim($sanitized));
        return '' !== $country ? $country : null;
    }
    /**
     * Reads guest compliance details from the nested booking guest payload.
     *
     * @param array<string, mixed> $guest_in Guest object from JSON.
     */
    private function compliance_details(array $guest_in): GuestComplianceDetails
    {
        return new GuestComplianceDetails($this->optional_guest_country($guest_in), $this->optional_upper_string($guest_in, 'nationality_code'), $this->optional_text_field($guest_in, 'date_of_birth'), $this->optional_guest_gender($guest_in));
    }
    /**
     * Reads an optional uppercased text field.
     *
     * @param array<string, mixed> $guest_in Guest object from JSON.
     * @param string               $key      Field key.
     */
    private function optional_upper_string(array $guest_in, string $key): ?string
    {
        $value = $this->optional_text_field($guest_in, $key);
        return null !== $value ? \strtoupper($value) : null;
    }
    /**
     * Reads an optional sanitized text field.
     *
     * @param array<string, mixed> $guest_in Guest object from JSON.
     * @param string               $key      Field key.
     */
    private function optional_text_field(array $guest_in, string $key): ?string
    {
        if (!isset($guest_in[$key])) {
            return null;
        }
        $value = \trim(\sanitize_text_field((string) $guest_in[$key]));
        return '' !== $value ? $value : null;
    }
    /**
     * Reads an optional gender enum.
     *
     * @param array<string, mixed> $guest_in Guest object from JSON.
     */
    private function optional_guest_gender(array $guest_in): ?Gender
    {
        $value = $this->optional_text_field($guest_in, 'gender');
        return null !== $value ? Gender::tryFrom($value) : null;
    }
}
