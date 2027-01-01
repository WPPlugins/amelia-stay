<?php

/**
 * Phase-1 allow-list validation for property settings JSON.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Rest\Property;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Property\Port\PropertySettingsFieldsInterface;
use AmeliaStay\Domain\Exception\PropertyException;
use AmeliaStay\Domain\Property\Entity\Property;
/**
 * Validates settings keys on API input and normalizes values.
 */
final class PropertySettingsValidator
{
    public const KEY_COLLECT_GUEST_ID_DOCUMENTS = Property::SETTING_COLLECT_GUEST_ID_DOCUMENTS;
    public const KEY_GUEST_ID_DOCUMENT_BOOKING_FORM = Property::SETTING_GUEST_ID_DOCUMENT_BOOKING_FORM;
    public const KEY_AUTO_ASSIGN_ROOM_ON_CONFIRMATION = Property::SETTING_AUTO_ASSIGN_ROOM_ON_CONFIRMATION;
    public const KEY_CONTACT_EMAIL = 'contact_email';
    public const KEY_CONTACT_PHONE = 'contact_phone';
    public const KEY_WEBSITE_URL = 'website_url';
    public const KEY_LOGO_ATTACHMENT_ID = 'logo_attachment_id';
    /**
     * Accepted and returned keys: the core ones and those a module adds.
     *
     * @param PropertySettingsFieldsInterface $fields Fields a module adds.
     *
     * @return string[]
     */
    public static function allowed_keys(PropertySettingsFieldsInterface $fields): array
    {
        return array_merge($fields->keys(), [self::KEY_CONTACT_EMAIL, self::KEY_CONTACT_PHONE, self::KEY_WEBSITE_URL, self::KEY_LOGO_ATTACHMENT_ID, self::KEY_COLLECT_GUEST_ID_DOCUMENTS, self::KEY_GUEST_ID_DOCUMENT_BOOKING_FORM, self::KEY_AUTO_ASSIGN_ROOM_ON_CONFIRMATION]);
    }
    /**
     * Reject unknown keys (422).
     *
     * @param array<string, mixed>            $input  Raw settings object from request.
     * @param PropertySettingsFieldsInterface $fields Fields a module adds.
     *
     * @throws PropertyException When an unknown key is present.
     */
    public static function assert_known_keys_only(array $input, PropertySettingsFieldsInterface $fields): void
    {
        $allowed = self::allowed_keys($fields);
        foreach (\array_keys($input) as $key) {
            if (!\in_array($key, $allowed, \true)) {
                throw new PropertyException('Unknown settings key.', 'ameliastay_property_invalid_field', 422, array('field' => 'settings.' . \esc_html($key), 'message' => 'Unknown settings key.'));
            }
        }
    }
    /**
     * Normalize and type-check allow-listed values.
     *
     * @param array<string, mixed>            $input  Validated-key subset.
     * @param PropertySettingsFieldsInterface $fields Fields a module adds.
     *
     * @return array<string, mixed>
     *
     * @throws PropertyException When a value has the wrong type.
     */
    public static function normalize(array $input, PropertySettingsFieldsInterface $fields): array
    {
        $out = $fields->normalize($input);
        $switches = array(self::KEY_AUTO_ASSIGN_ROOM_ON_CONFIRMATION, self::KEY_COLLECT_GUEST_ID_DOCUMENTS);
        foreach (array_intersect($switches, array_keys($input)) as $key) {
            $out[$key] = self::strict_boolean($input[$key], $key);
        }
        if (array_key_exists(self::KEY_GUEST_ID_DOCUMENT_BOOKING_FORM, $input)) {
            $out[self::KEY_GUEST_ID_DOCUMENT_BOOKING_FORM] = self::booking_form_mode($input[self::KEY_GUEST_ID_DOCUMENT_BOOKING_FORM]);
        }
        if (\array_key_exists(self::KEY_CONTACT_EMAIL, $input)) {
            $out[self::KEY_CONTACT_EMAIL] = self::nullable_contact($input[self::KEY_CONTACT_EMAIL], self::KEY_CONTACT_EMAIL);
        }
        if (\array_key_exists(self::KEY_CONTACT_PHONE, $input)) {
            $out[self::KEY_CONTACT_PHONE] = self::nullable_string($input[self::KEY_CONTACT_PHONE], self::KEY_CONTACT_PHONE);
        }
        if (\array_key_exists(self::KEY_WEBSITE_URL, $input)) {
            $out[self::KEY_WEBSITE_URL] = self::nullable_contact($input[self::KEY_WEBSITE_URL], self::KEY_WEBSITE_URL);
        }
        if (\array_key_exists(self::KEY_LOGO_ATTACHMENT_ID, $input)) {
            $out[self::KEY_LOGO_ATTACHMENT_ID] = self::nullable_positive_int($input[self::KEY_LOGO_ATTACHMENT_ID], self::KEY_LOGO_ATTACHMENT_ID);
        }
        return $out;
    }
    /**
     * Validate a settings switch without coercion.
     *
     * @param mixed  $value Raw setting.
     * @param string $key Settings key.
     * @return bool
     * @throws PropertyException When the switch is not a boolean.
     */
    private static function strict_boolean($value, string $key): bool
    {
        if (!\is_bool($value)) {
            throw new PropertyException(\esc_html__('Invalid settings value type.', 'amelia-stay'), 'ameliastay_property_invalid_field', 422, array('field' => 'settings.' . \esc_html($key), 'message' => \esc_html__('Expected boolean.', 'amelia-stay')));
        }
        return $value;
    }
    /**
     * Validate optional email and HTTP(S) website settings.
     *
     * @param mixed  $value Raw setting value.
     * @param string $field Contact setting key.
     * @return string|null
     * @throws PropertyException When the contact value is invalid.
     */
    private static function nullable_contact($value, string $field): ?string
    {
        $value = self::nullable_string($value, $field);
        if (null === $value) {
            return null;
        }
        $valid = self::KEY_CONTACT_EMAIL === $field ? self::valid_email($value) : self::valid_website($value);
        if (!$valid) {
            throw new PropertyException('Invalid contact value.', 'ameliastay_property_invalid_field', 422, array('field' => 'settings.' . \esc_html($field)));
        }
        return $value;
    }
    /**
     * WordPress `is_email()`, plus no empty parts between dots in the local part.
     *
     * `is_email()` only checks which characters occur, so it accepts `a..b@example.com`; its
     * patterns also let a line break through at the end of a part.
     *
     * @param string $value Trimmed address.
     * @return bool
     */
    private static function valid_email(string $value): bool
    {
        if (1 === \preg_match('/[\s\p{C}]/u', $value) || \false === \is_email($value)) {
            return \false;
        }
        $local = (string) \strstr($value, '@', \true);
        return strpos($local, '..') === \false && strncmp($local, '.', strlen('.')) !== 0 && substr_compare($local, '.', -strlen('.')) !== 0;
    }
    /**
     * Validate an ASCII host representation without changing the stored URL.
     *
     * @param string $value Original website URL.
     * @return bool
     */
    private static function valid_website(string $value): bool
    {
        $host = \wp_parse_url($value, \PHP_URL_HOST);
        if (!\is_string($host) || !\preg_match('~^https?://(?:[^/?#]*@)?~i', $value, $authority)) {
            return \false;
        }
        $ascii_host = self::ascii_host($host);
        if (null === $ascii_host) {
            return \false;
        }
        $value = \substr_replace($value, $ascii_host, \strlen($authority[0]), \strlen($host));
        $ascii_url = \preg_replace_callback('/[^\x00-\x7F]+/u', static fn(array $characters): string => \rawurlencode($characters[0]), $value);
        return null !== $ascii_url && \false !== \filter_var($ascii_url, \FILTER_VALIDATE_URL);
    }
    /**
     * ASCII form of a host, or null when a Unicode host is not a valid international name.
     *
     * The host is checked as entered, because the entered URL is what gets stored: intl would
     * silently drop a zero-width space and then accept what is left.
     *
     * With the intl extension the check follows IDNA: a zero-width joiner is accepted only where
     * it is allowed (after a virama, as in Devanagari), and a label may not mix text directions.
     * Without it no such checks exist, so only letters, marks, digits and hyphens are accepted
     * and a label may not start with a mark; anything else would be Punycode-encoded into a
     * valid-looking label.
     *
     * @param string $host Host as entered.
     * @return string|null
     */
    private static function ascii_host(string $host): ?string
    {
        if (1 !== \preg_match('/[^\x00-\x7F]/', $host)) {
            return $host;
        }
        if (\function_exists('idn_to_ascii')) {
            $without_joiners = \str_replace(array("‌", "‍"), '', $host);
            if (1 === \preg_match('/[\p{Z}\p{C}]/u', $without_joiners)) {
                return null;
            }
            $ascii = \idn_to_ascii($host, \IDNA_NONTRANSITIONAL_TO_ASCII | \IDNA_CHECK_CONTEXTJ | \IDNA_CHECK_BIDI | \IDNA_USE_STD3_RULES, \INTL_IDNA_VARIANT_UTS46);
            return \is_string($ascii) && '' !== $ascii ? $ascii : null;
        }
        if (1 === \preg_match('/[^\p{L}\p{M}\p{N}.\-]|(?:^|\.)\p{M}/u', $host)) {
            return null;
        }
        try {
            return \implode('.', \array_map(static fn(string $label): string => \WpOrg\Requests\IdnaEncoder::to_ascii($label), \explode('.', $host)));
        } catch (\WpOrg\Requests\Exception $exception) {
            return null;
        }
    }
    /**
     * Coerce nullable string settings values.
     *
     * @param mixed  $value Raw value.
     * @param string $field Allow-list key (for error payload).
     *
     * @return string|null
     *
     * @throws PropertyException When the type is invalid.
     */
    private static function nullable_string($value, string $field): ?string
    {
        if (null === $value) {
            return null;
        }
        if (!\is_string($value)) {
            throw new PropertyException('Invalid settings value type.', 'ameliastay_property_invalid_field', 422, array('field' => 'settings.' . \esc_html($field), 'message' => 'Expected string or null.'));
        }
        $trim = \trim($value);
        return '' === $trim ? null : $trim;
    }
    /**
     * Coerce nullable positive integer settings values.
     *
     * @param mixed  $value Raw value.
     * @param string $field Allow-list key (for error payload).
     *
     * @return int|null
     *
     * @throws PropertyException When the type is invalid.
     */
    private static function nullable_positive_int($value, string $field): ?int
    {
        if (null === $value || '' === $value) {
            return null;
        }
        if (!\is_int($value) && !\is_string($value)) {
            throw new PropertyException('Invalid settings value type.', 'ameliastay_property_invalid_field', 422, array('field' => 'settings.' . \esc_html($field), 'message' => 'Expected positive integer or null.'));
        }
        if (\is_string($value) && !\ctype_digit($value)) {
            throw new PropertyException('Invalid settings value type.', 'ameliastay_property_invalid_field', 422, array('field' => 'settings.' . \esc_html($field), 'message' => 'Expected positive integer or null.'));
        }
        $int = (int) $value;
        if ($int < 1) {
            return null;
        }
        return $int;
    }
    /**
     * Only the three explicit public modes are supported.
     *
     * @param mixed $value Raw mode.
     * @throws PropertyException For unsupported values.
     */
    private static function booking_form_mode($value): string
    {
        if (!in_array($value, array('off', 'optional', 'required'), \true)) {
            throw new PropertyException(\esc_html__('Invalid settings value type.', 'amelia-stay'), 'ameliastay_property_invalid_field', 422, array('field' => 'settings.' . \esc_html(self::KEY_GUEST_ID_DOCUMENT_BOOKING_FORM)));
        }
        return $value;
    }
}
