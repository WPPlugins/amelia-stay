<?php

/**
 * Build validated domain payloads from REST request bodies.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Rest\Property;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Property\Port\PropertySettingsFieldsInterface;
use AmeliaStay\Application\Property\Service\NoPropertySettingsFields;
use AmeliaStay\Domain\Exception\PropertyException;
use AmeliaStay\Domain\Property\Entity\Property;
use AmeliaStay\Domain\Property\Service\PropertyValidation;
use AmeliaStay\Domain\Shared\ValueObject\LifecycleStatus;
use AmeliaStay\Infrastructure\WP\Support\RequestText;
use AmeliaStay\Infrastructure\WP\Support\SlugFromName;
/**
 * Maps request JSON objects to property create/update payload arrays.
 */
final class PropertyPayloadBuilder
{
    /**
     * Required fields for create and full replace payloads.
     *
     * @var string[]
     */
    private const REQUIRED_FIELDS = array('name', 'type', 'country_code', 'timezone', 'base_currency', 'check_in_time', 'check_out_time');
    /**
     * Scalar keys accepted for PATCH payloads.
     *
     * @var string[]
     */
    private const PATCHABLE_SCALAR_KEYS = array('name', 'slug', 'type', 'description', 'star_rating', 'address_line_1', 'address_line_2', 'city', 'state_province', 'postal_code', 'country_code', 'latitude', 'longitude', 'timezone', 'base_currency', 'check_in_time', 'check_out_time', 'status');
    /**
     * Allowed top-level keys for create and full-replace payloads.
     *
     * @var string[]
     */
    private const CREATE_AND_REPLACE_ALLOWED_KEYS = array('name', 'slug', 'type', 'description', 'star_rating', 'address_line_1', 'address_line_2', 'city', 'state_province', 'postal_code', 'country_code', 'latitude', 'longitude', 'timezone', 'base_currency', 'check_in_time', 'check_out_time', 'settings', 'status');
    /**
     * Single-line text fields.
     *
     * @var string[]
     */
    private const TEXT_FIELDS = array('name', 'address_line_1', 'address_line_2', 'city', 'state_province', 'postal_code');
    /**
     * Settings fields a module adds.
     *
     * @var PropertySettingsFieldsInterface
     */
    private PropertySettingsFieldsInterface $fields;
    /**
     * Constructor.
     *
     * @param PropertySettingsFieldsInterface|null $fields Settings fields a module adds; none by default.
     */
    public function __construct(?PropertySettingsFieldsInterface $fields = null)
    {
        $this->fields = $fields ?? new NoPropertySettingsFields();
    }
    /**
     * Validate and normalize a settings object.
     *
     * @param array<string, mixed> $settings Request settings object.
     *
     * @return array<string, mixed>
     *
     * @throws PropertyException When settings are invalid.
     */
    public function validated_settings(array $settings): array
    {
        \AmeliaStay\Infrastructure\WP\Rest\Property\PropertySettingsValidator::assert_known_keys_only($settings, $this->fields);
        return \AmeliaStay\Infrastructure\WP\Rest\Property\PropertySettingsValidator::normalize($settings, $this->fields);
    }
    /**
     * Property as the admin API returns it: its settings hold the fields a save accepts.
     *
     * @param Property $property Property.
     *
     * @return array<string, mixed>
     */
    public function response(Property $property): array
    {
        $data = $property->to_api_array();
        $data['settings'] = (object) \array_intersect_key((array) $data['settings'], \array_flip(\AmeliaStay\Infrastructure\WP\Rest\Property\PropertySettingsValidator::allowed_keys($this->fields)));
        return $data;
    }
    /**
     * Build create payload from a request body.
     *
     * @param array<string, mixed> $body Request JSON body.
     *
     * @return array<string, mixed>
     *
     * @throws PropertyException When required values are missing.
     */
    public function build_create_payload(array $body): array
    {
        $body = RequestText::sanitize($body, self::TEXT_FIELDS, array('description'));
        $this->assert_no_unknown_fields($body, self::CREATE_AND_REPLACE_ALLOWED_KEYS);
        $this->assert_required_fields($body, \esc_html__('This field is required.', 'amelia-stay'));
        $defaults = $this->normalize_address_defaults($body);
        $settings = $this->extract_validated_settings($body);
        return array('name' => (string) $body['name'], 'slug' => $this->resolve_slug($body), 'type' => (string) $body['type'], 'description' => $body['description'] ?? null, 'star_rating' => $body['star_rating'] ?? null, 'address_line_1' => $defaults['address_line_1'], 'address_line_2' => $body['address_line_2'] ?? null, 'city' => $defaults['city'], 'state_province' => $body['state_province'] ?? null, 'postal_code' => $body['postal_code'] ?? null, 'country_code' => (string) $body['country_code'], 'latitude' => $body['latitude'] ?? null, 'longitude' => $body['longitude'] ?? null, 'timezone' => (string) $body['timezone'], 'base_currency' => (string) $body['base_currency'], 'check_in_time' => (string) $body['check_in_time'], 'check_out_time' => (string) $body['check_out_time'], 'settings' => $settings, 'status' => $this->assert_creatable_status($body));
    }
    /**
     * Build full-replace payload from a request body.
     *
     * @param array<string, mixed> $body    Request JSON body.
     * @param array<string, mixed> $current Current persisted entity data.
     *
     * @return array<string, mixed>
     *
     * @throws PropertyException When required values are missing.
     */
    public function build_full_replace_payload(array $body, array $current): array
    {
        $body = RequestText::sanitize($body, self::TEXT_FIELDS, array('description'));
        $this->assert_no_unknown_fields($body, self::CREATE_AND_REPLACE_ALLOWED_KEYS);
        $this->assert_required_fields($body, \esc_html__('This field is required for full update.', 'amelia-stay'));
        $defaults = $this->normalize_address_defaults($body);
        $settings = \array_key_exists('settings', $body) ? $this->extract_validated_settings($body) : (\is_array($current['settings'] ?? null) ? $current['settings'] : array());
        return array('name' => (string) $body['name'], 'slug' => $this->resolve_slug($body), 'type' => (string) $body['type'], 'description' => $body['description'] ?? null, 'star_rating' => $body['star_rating'] ?? null, 'address_line_1' => $defaults['address_line_1'], 'address_line_2' => $body['address_line_2'] ?? null, 'city' => $defaults['city'], 'state_province' => $body['state_province'] ?? null, 'postal_code' => $body['postal_code'] ?? null, 'country_code' => (string) $body['country_code'], 'latitude' => $body['latitude'] ?? null, 'longitude' => $body['longitude'] ?? null, 'timezone' => (string) $body['timezone'], 'base_currency' => (string) $body['base_currency'], 'check_in_time' => (string) $body['check_in_time'], 'check_out_time' => (string) $body['check_out_time'], 'settings' => $settings, 'status' => isset($body['status']) ? (string) $body['status'] : (string) ($current['status'] ?? LifecycleStatus::Active()->value));
    }
    /**
     * Build partial update payload from a request body.
     *
     * @param array<string, mixed> $body Request JSON body.
     *
     * @return array<string, mixed>
     */
    public function build_patch_payload(array $body): array
    {
        $body = RequestText::sanitize($body, self::TEXT_FIELDS, array('description'));
        $this->assert_no_unknown_fields($body, \array_merge(self::PATCHABLE_SCALAR_KEYS, array('settings')));
        $patch = array();
        foreach (self::PATCHABLE_SCALAR_KEYS as $key) {
            if (\array_key_exists($key, $body)) {
                $patch[$key] = $body[$key];
            }
        }
        if (isset($patch['slug'])) {
            $patch['slug'] = $this->sanitize_slug_value((string) $patch['slug']);
        }
        if (\array_key_exists('settings', $body)) {
            $patch['settings'] = $this->extract_validated_settings($body);
        }
        return $patch;
    }
    /**
     * Assert required fields exist and are non-empty strings.
     *
     * @param array<string, mixed> $body Request body.
     * @param string               $message Validation message for missing fields.
     *
     * @return void
     *
     * @throws PropertyException When a required field is missing.
     */
    private function assert_required_fields(array $body, string $message): void
    {
        foreach (self::REQUIRED_FIELDS as $key) {
            if (\array_key_exists($key, $body) && \is_string($body[$key]) && '' !== \trim((string) $body[$key])) {
                continue;
            }
            throw new PropertyException(\esc_html__('Missing required field.', 'amelia-stay'), 'ameliastay_property_invalid_field', 422, array('field' => \esc_html($key), 'message' => \esc_html($message)));
        }
    }
    /**
     * Normalize optional address/city values to strings.
     *
     * @param array<string, mixed> $body Request body.
     *
     * @return array<string, string>
     */
    private function normalize_address_defaults(array $body): array
    {
        $address_line_1 = isset($body['address_line_1']) ? (string) $body['address_line_1'] : '';
        $city = isset($body['city']) ? (string) $body['city'] : '';
        return array('address_line_1' => $address_line_1, 'city' => $city);
    }
    /**
     * Validate and normalize settings payload.
     *
     * @param array<string, mixed> $body Request body.
     *
     * @return array<string, mixed>
     *
     * @throws PropertyException When settings are invalid.
     */
    private function extract_validated_settings(array $body): array
    {
        if (!isset($body['settings'])) {
            return array();
        }
        if (!\is_array($body['settings'])) {
            throw new PropertyException(\esc_html__('Settings must be an object.', 'amelia-stay'), 'ameliastay_property_invalid_field', 422, array('field' => 'settings', 'message' => \esc_html__('Settings must be an object.', 'amelia-stay')));
        }
        return $this->validated_settings($body['settings']);
    }
    /**
     * Assert that request payload contains only allowed top-level fields.
     *
     * @param array<string, mixed> $body Request body.
     * @param string[]             $allowed_keys Allowed top-level keys.
     *
     * @return void
     *
     * @throws PropertyException When unknown top-level field is found.
     */
    private function assert_no_unknown_fields(array $body, array $allowed_keys): void
    {
        foreach (\array_keys($body) as $key) {
            if (\in_array((string) $key, $allowed_keys, \true)) {
                continue;
            }
            throw new PropertyException(
                /* translators: %s is an unknown request field name. */
                \sprintf(\esc_html__('Unknown field: %s.', 'amelia-stay'), \esc_html((string) $key)),
                'ameliastay_property_invalid_field',
                422,
                array('field' => \esc_html((string) $key), 'message' => \esc_html__('Unknown field.', 'amelia-stay'))
            );
        }
    }
    /**
     * Resolve explicit or generated slug value: a slug sent by the client wins; otherwise the slug
     * is derived from the name (transliterated, so a Cyrillic name still gets a valid slug).
     *
     * @param array<string, mixed> $body Request body.
     *
     * @return string
     */
    private function resolve_slug(array $body): string
    {
        $slug = isset($body['slug']) ? (string) $body['slug'] : '';
        if ('' !== \trim($slug)) {
            return $this->sanitize_slug_value($slug);
        }
        $slug = SlugFromName::dashed((string) ($body['name'] ?? ''), 'property');
        return \rtrim(\substr($slug, 0, PropertyValidation::SLUG_MAX_LENGTH), '-');
    }
    /**
     * Validate create-time status value.
     *
     * @param array<string, mixed> $body Request body.
     *
     * @return string
     *
     * @throws PropertyException When create status is invalid.
     */
    private function assert_creatable_status(array $body): string
    {
        $status = isset($body['status']) ? (string) $body['status'] : LifecycleStatus::Active()->value;
        if (LifecycleStatus::Deleted()->value !== $status) {
            return $status;
        }
        throw new PropertyException(\esc_html__('Cannot create a property with deleted status.', 'amelia-stay'), 'ameliastay_property_invalid_field', 422, array('field' => 'status'));
    }
    /**
     * Sanitize raw slug with WordPress helper.
     *
     * @param string $slug Raw slug value.
     *
     * @return string
     */
    private function sanitize_slug_value(string $slug): string
    {
        return \sanitize_title($slug);
    }
}
