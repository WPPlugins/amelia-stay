<?php

/**
 * Maps REST JSON to guest payloads.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Rest\Guest\Support;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\GuestException;
use AmeliaStay\Domain\Guest\Entity\GuestComplianceDetails;
use AmeliaStay\Domain\Guest\Entity\GuestData;
use AmeliaStay\Domain\Guest\Entity\GuestExtras;
use AmeliaStay\Domain\Guest\ValueObject\Gender;
use AmeliaStay\Infrastructure\WP\Rest\RequestValidation;
use DateTimeImmutable;
use DateTimeZone;
/**
 * Builds {@see GuestData} and update arrays from request bodies.
 */
final class GuestPayloadBuilder
{
    /**
     * Data for manual create (requires property_id separately).
     *
     * @param array<string, mixed> $body JSON body.
     */
    public function build_create_data(array $body): GuestData
    {
        $first = RequestValidation::text($body['first_name'] ?? '');
        $last = RequestValidation::text($body['last_name'] ?? '');
        $email = isset($body['email']) ? \trim((string) $body['email']) : '';
        $extras = new GuestExtras($this->optional_string($body, 'phone'), $this->optional_string($body, 'address_line1'), $this->optional_string($body, 'address_line2'), $this->optional_string($body, 'city'), $this->optional_string($body, 'postal_code'), $this->optional_string($body, 'language_code'), new GuestComplianceDetails($this->optional_country_code($body, 'residence_country_code'), $this->optional_country_code($body, 'nationality_code'), $this->optional_date_of_birth($body), $this->optional_gender($body)), $this->optional_notes($body), $this->optional_wp_user_id($body));
        return new GuestData($first, $last, $email, $extras);
    }
    /**
     * Normalized map for applying to an existing guest.
     *
     * @param array<string, mixed> $body JSON body.
     *
     * @return array<string, mixed>
     */
    public function build_update_patch(array $body): array
    {
        $patch = array();
        $this->append_name_fields($patch, $body);
        $this->append_contact_fields($patch, $body);
        $this->append_compliance_fields($patch, $body);
        $this->append_notes_and_user($patch, $body);
        return $patch;
    }
    /**
     * Append name and email keys into the patch array.
     *
     * @param array<string, mixed> $patch Patched output (by ref).
     * @param array<string, mixed> $body  JSON body.
     */
    private function append_name_fields(array &$patch, array $body): void
    {
        if (\array_key_exists('first_name', $body)) {
            $patch['first_name'] = RequestValidation::text($body['first_name']);
        }
        if (\array_key_exists('last_name', $body)) {
            $patch['last_name'] = RequestValidation::text($body['last_name']);
        }
        if (\array_key_exists('email', $body)) {
            $patch['email'] = \trim((string) $body['email']);
        }
    }
    /**
     * Append address and contact keys into the patch array.
     *
     * @param array<string, mixed> $patch Patched output (by ref).
     * @param array<string, mixed> $body  JSON body.
     */
    private function append_contact_fields(array &$patch, array $body): void
    {
        if (\array_key_exists('phone', $body)) {
            $patch['phone'] = $this->optional_string($body, 'phone');
        }
        if (\array_key_exists('address_line1', $body)) {
            $patch['address_line1'] = $this->optional_string($body, 'address_line1');
        }
        if (\array_key_exists('address_line2', $body)) {
            $patch['address_line2'] = $this->optional_string($body, 'address_line2');
        }
        if (\array_key_exists('city', $body)) {
            $patch['city'] = $this->optional_string($body, 'city');
        }
        if (\array_key_exists('postal_code', $body)) {
            $patch['postal_code'] = $this->optional_string($body, 'postal_code');
        }
        if (\array_key_exists('language_code', $body)) {
            $patch['language_code'] = $this->optional_string($body, 'language_code');
        }
    }
    /**
     * Append compliance keys into the patch array.
     *
     * @param array<string, mixed> $patch Patched output (by ref).
     * @param array<string, mixed> $body  JSON body.
     */
    private function append_compliance_fields(array &$patch, array $body): void
    {
        $this->append_country_code_field($patch, $body, 'residence_country_code');
        $this->append_country_code_field($patch, $body, 'nationality_code');
        if (\array_key_exists('date_of_birth', $body)) {
            $patch['date_of_birth'] = $this->optional_date_of_birth($body);
        }
        if (\array_key_exists('gender', $body)) {
            $patch['gender'] = $this->optional_gender($body);
        }
    }
    /**
     * Append normalized country code when the key exists on the body.
     *
     * @param array<string, mixed> $patch Patched output (by ref).
     * @param array<string, mixed> $body  JSON body.
     * @param string               $key   Country field.
     */
    private function append_country_code_field(array &$patch, array $body, string $key): void
    {
        if (!\array_key_exists($key, $body)) {
            return;
        }
        $patch[$key] = $this->optional_country_code($body, $key);
    }
    /**
     * Append notes and wp_user_id into the patch array.
     *
     * @param array<string, mixed> $patch Patched output (by ref).
     * @param array<string, mixed> $body  JSON body.
     */
    private function append_notes_and_user(array &$patch, array $body): void
    {
        if (\array_key_exists('notes', $body)) {
            $patch['notes'] = $this->optional_notes($body);
        }
        if (\array_key_exists('wp_user_id', $body)) {
            $patch['wp_user_id'] = null === $body['wp_user_id'] ? null : \absint($body['wp_user_id']);
        }
    }
    /**
     * Parse optional wp_user_id from create body.
     *
     * @param array<string, mixed> $body Body.
     *
     * @return int|null
     */
    private function optional_wp_user_id(array $body): ?int
    {
        if (!isset($body['wp_user_id'])) {
            return null;
        }
        $id = \absint($body['wp_user_id']);
        return $id > 0 ? $id : null;
    }
    /**
     * Optional internal notes, kept verbatim apart from control characters.
     *
     * Notes are free text rendered as escaped plain text in the admin UI, so
     * markers such as `<QA>` and line breaks must survive the round trip
     * instead of being stripped as HTML.
     *
     * @param array<string, mixed> $body Body.
     *
     * @return string|null
     */
    private function optional_notes(array $body): ?string
    {
        if (!\array_key_exists('notes', $body) || null === $body['notes']) {
            return null;
        }
        $s = RequestValidation::plain_text($body['notes']);
        return '' === $s ? null : $s;
    }
    /**
     * Optional trimmed string field from body.
     *
     * @param array<string, mixed> $body Body.
     * @param string               $key  Field key.
     *
     * @return string|null
     */
    private function optional_string(array $body, string $key): ?string
    {
        if (!\array_key_exists($key, $body)) {
            return null;
        }
        $v = $body[$key];
        if (null === $v) {
            return null;
        }
        $s = RequestValidation::text($v);
        if ('phone' === $key) {
            $s = \AmeliaStay\Infrastructure\WP\Rest\Guest\Support\GuestContactValidator::normalize_phone($s);
        }
        \AmeliaStay\Infrastructure\WP\Rest\Guest\Support\GuestContactValidator::validate($key, $s);
        return '' === $s ? null : $s;
    }
    /**
     * Optional ISO alpha-2 country code (delegates to {@see GuestCountryCodeParser}).
     *
     * @param array<string, mixed> $body Body.
     * @param string               $key  Field key.
     *
     * @throws GuestException When invalid.
     */
    private function optional_country_code(array $body, string $key): ?string
    {
        return \AmeliaStay\Infrastructure\WP\Rest\Guest\Support\GuestCountryCodeParser::optional_field($body, $key);
    }
    /**
     * Optional date of birth.
     *
     * @param array<string, mixed> $body Body.
     *
     * @throws GuestException When invalid.
     */
    private function optional_date_of_birth(array $body): ?string
    {
        if (!\array_key_exists('date_of_birth', $body) || null === $body['date_of_birth']) {
            return null;
        }
        $raw = \trim((string) $body['date_of_birth']);
        if ('' === $raw) {
            return null;
        }
        $dob = DateTimeImmutable::createFromFormat('!Y-m-d', $raw, new DateTimeZone('UTC'));
        if (\false === $dob || $dob->format('Y-m-d') !== $raw) {
            throw $this->invalid_date_of_birth();
        }
        $today = new DateTimeImmutable('today', new DateTimeZone('UTC'));
        if ($dob > $today) {
            throw $this->invalid_date_of_birth();
        }
        return $raw;
    }
    /**
     * Optional gender enum value.
     *
     * @param array<string, mixed> $body Body.
     *
     * @throws GuestException When invalid.
     */
    private function optional_gender(array $body): ?Gender
    {
        if (!\array_key_exists('gender', $body) || null === $body['gender']) {
            return null;
        }
        $raw = \trim((string) $body['gender']);
        if ('' === $raw) {
            return null;
        }
        $gender = Gender::tryFrom($raw);
        if (null === $gender) {
            throw new GuestException(\esc_html__('Invalid guest gender.', 'amelia-stay'), 'ameliastay_guest_validation_failed', 422, array('field' => 'gender'));
        }
        return $gender;
    }
    /**
     * Invalid date of birth exception.
     */
    private function invalid_date_of_birth(): GuestException
    {
        return new GuestException(\esc_html__('date_of_birth must be a valid date not in the future.', 'amelia-stay'), 'ameliastay_guest_validation_failed', 422, array('field' => 'date_of_birth'));
    }
}
