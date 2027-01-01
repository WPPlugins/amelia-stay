<?php

/**
 * Build validated rate plan domain payloads from REST request bodies.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Rest\RatePlan\Support;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Pricing\Port\StayDiscountFieldsInterface;
use AmeliaStay\Application\Pricing\Service\NoStayDiscountFields;
use AmeliaStay\Domain\Exception\PricingException;
use AmeliaStay\Domain\RatePlan\Entity\RatePlan;
use AmeliaStay\Domain\Shared\ValueObject\LifecycleStatus;
use AmeliaStay\Infrastructure\WP\Support\RequestText;
use AmeliaStay\Infrastructure\WP\Support\SlugFromName;
/**
 * Maps request JSON objects to rate plan create/update payload arrays.
 */
final class RatePlanPayloadBuilder
{
    /**
     * Required fields for create payloads.
     *
     * @var string[]
     */
    private const REQUIRED_FIELDS = array('name');
    /**
     * Scalar / structured keys accepted for PATCH payloads.
     *
     * @var string[]
     */
    private const PATCHABLE_KEYS = array('name', 'slug', 'description', 'meal_plan', 'is_public', 'dow_adjustment', 'sort_order', 'status', 'parent_rate_plan_id', 'derivation_type', 'derivation_value', 'cost_floor', 'cascade_stop_sell', 'min_advance_hours', 'cancellation_policy_id');
    /**
     * Allowed top-level keys for create and full-replace payloads.
     *
     * @var string[]
     */
    private const CREATE_AND_REPLACE_ALLOWED_KEYS = array('name', 'slug', 'description', 'meal_plan', 'is_public', 'dow_adjustment', 'sort_order', 'status', 'parent_rate_plan_id', 'derivation_type', 'derivation_value', 'cost_floor', 'cascade_stop_sell', 'min_advance_hours', 'cancellation_policy_id');
    /**
     * Stay discount fields of the registered provider; core's has none.
     *
     * @var StayDiscountFieldsInterface
     */
    private StayDiscountFieldsInterface $discount;
    /**
     * Constructor.
     *
     * @param StayDiscountFieldsInterface|null $discount Stay discount fields; none when omitted.
     */
    public function __construct(?StayDiscountFieldsInterface $discount = null)
    {
        $this->discount = $discount ?? new NoStayDiscountFields();
    }
    /**
     * Whether a request body can be applied: every field is known.
     *
     * @param array<string, mixed> $body Request JSON body.
     */
    public function allows(array $body): bool
    {
        $known = \array_merge(self::CREATE_AND_REPLACE_ALLOWED_KEYS, $this->discount->fields());
        foreach (\array_keys($body) as $key) {
            if (!\in_array((string) $key, $known, \true)) {
                return \false;
            }
        }
        return \true;
    }
    /**
     * Build create payload from a request body.
     *
     * @param array<string, mixed> $body Request JSON body.
     *
     * @return array<string, mixed>
     */
    public function build_create_payload(array $body): array
    {
        $body = RequestText::sanitize($body, array('name'), array('description'));
        $this->assert_no_unknown_fields($body, \array_merge(self::CREATE_AND_REPLACE_ALLOWED_KEYS, $this->discount->fields()));
        $this->assert_required_fields($body, \esc_html__('This field is required.', 'amelia-stay'));
        return $this->normalize_payload_from_body($this->discount->normalize($body));
    }
    /**
     * Build full-replace payload from a request body.
     *
     * @param array<string, mixed> $body    Request JSON body.
     * @param array<string, mixed> $current Current entity {@see RatePlan::to_array()}.
     *
     * @return array<string, mixed>
     */
    public function build_full_replace_payload(array $body, array $current): array
    {
        $body = RequestText::sanitize($body, array('name'), array('description'));
        $this->assert_no_unknown_fields($body, \array_merge(self::CREATE_AND_REPLACE_ALLOWED_KEYS, $this->discount->fields()));
        $this->assert_required_fields($body, \esc_html__('This field is required for full update.', 'amelia-stay'));
        $merged = $this->normalize_payload_from_body($this->discount->normalize($body, !empty($current['parent_rate_plan_id'])));
        $merged['property_id'] = (int) ($current['property_id'] ?? 0);
        // Only an explicit flag changes "Close with parent plan": an omitted one keeps the stored value instead of the derived default.
        if (!\array_key_exists('cascade_stop_sell', $body)) {
            unset($merged['cascade_stop_sell']);
        }
        return $merged;
    }
    /**
     * Build partial update payload from a request body.
     *
     * @param array<string, mixed> $body Request JSON body.
     * @param bool                 $is_derived Whether the existing plan is derived.
     *
     * @return array<string, mixed>
     */
    public function build_patch_payload(array $body, bool $is_derived = \false): array
    {
        $keys = \array_merge(self::PATCHABLE_KEYS, $this->discount->fields());
        $body = RequestText::sanitize($body, array('name'), array('description'));
        $this->assert_no_unknown_fields($body, $keys);
        $patch = array();
        foreach ($keys as $key) {
            if (\array_key_exists($key, $body)) {
                $patch[$key] = $body[$key];
            }
        }
        if (isset($patch['slug'])) {
            $patch['slug'] = $this->sanitize_slug_value((string) $patch['slug']);
        }
        return $this->discount->normalize($patch, $is_derived);
    }
    /**
     * Normalize body into a domain payload (without property_id).
     *
     * Derivation money (aligned with nightly `amount_cents`):
     * - `derivation_type` `percentage`: `derivation_value` is a dimensionless factor (e.g. 0.9).
     * - `derivation_type` `fixed`: `derivation_value` is a signed integer delta in cents.
     * - `cost_floor`: optional non-negative integer cents (when derived).
     *
     * @param array<string, mixed> $body Request body.
     *
     * @return array<string, mixed>
     *
     * @throws PricingException When status or fields are invalid.
     */
    private function normalize_payload_from_body(array $body): array
    {
        $status = isset($body['status']) ? (string) $body['status'] : LifecycleStatus::Active()->value;
        if (LifecycleStatus::Deleted()->value === $status) {
            throw new PricingException(\esc_html__('Cannot set deleted status via create or replace.', 'amelia-stay'), 'ameliastay_rate_plan_invalid_field', 422, array('field' => 'status'));
        }
        $payload = array('name' => (string) $body['name'], 'slug' => $this->resolve_slug($body), 'description' => $body['description'] ?? null, 'is_public' => $body['is_public'] ?? \true, 'dow_adjustment' => $body['dow_adjustment'] ?? null, 'sort_order' => isset($body['sort_order']) ? (int) $body['sort_order'] : 0, 'status' => $status, 'parent_rate_plan_id' => $body['parent_rate_plan_id'] ?? null, 'derivation_type' => $body['derivation_type'] ?? null, 'derivation_value' => $body['derivation_value'] ?? null, 'cost_floor' => $body['cost_floor'] ?? null, 'cascade_stop_sell' => $body['cascade_stop_sell'] ?? null, 'min_advance_hours' => $body['min_advance_hours'] ?? 0, 'cancellation_policy_id' => $body['cancellation_policy_id'] ?? null);
        // Only an explicit key is applied: an absent one keeps the stored value on replace and lets a derived create copy its parent.
        if (\array_key_exists('meal_plan', $body)) {
            $payload['meal_plan'] = $body['meal_plan'];
        }
        // Stay discount fields pass only when the provider lists them; an absent one keeps the stored value on replace.
        foreach ($this->discount->fields() as $field) {
            if (\array_key_exists($field, $body)) {
                $payload[$field] = $body[$field];
            }
        }
        return $payload;
    }
    /**
     * Assert required fields exist.
     *
     * @param array<string, mixed> $body    Request body.
     * @param string               $message Validation message.
     *
     * @return void
     *
     * @throws PricingException When a required field is missing.
     */
    private function assert_required_fields(array $body, string $message): void
    {
        foreach (self::REQUIRED_FIELDS as $key) {
            if (!\array_key_exists($key, $body)) {
                $this->throw_missing_field($key, $message);
            }
            if (!\is_string($body[$key]) || '' === \trim((string) $body[$key])) {
                $this->throw_missing_field($key, $message);
            }
        }
    }
    /**
     * Throw structured missing-field exception.
     *
     * @param string $key     Field key.
     * @param string $message Human message.
     *
     * @return void
     *
     * @throws PricingException Always.
     */
    private function throw_missing_field(string $key, string $message): void
    {
        throw new PricingException(\esc_html__('Missing required field.', 'amelia-stay'), 'ameliastay_rate_plan_invalid_field', 422, array('field' => \esc_html($key), 'message' => \esc_html($message)));
    }
    /**
     * Assert that request payload contains only allowed top-level fields.
     *
     * @param array<string, mixed> $body         Request body.
     * @param string[]             $allowed_keys Allowed top-level keys.
     *
     * @return void
     *
     * @throws PricingException When an unknown field is present.
     */
    private function assert_no_unknown_fields(array $body, array $allowed_keys): void
    {
        foreach (\array_keys($body) as $key) {
            if (\in_array((string) $key, $allowed_keys, \true)) {
                continue;
            }
            throw new PricingException(\sprintf(
                /* translators: %s: unknown request field name. */
                \esc_html__('Unknown field: %s.', 'amelia-stay'),
                \esc_html((string) $key)
            ), 'ameliastay_rate_plan_invalid_field', 422, array('field' => \esc_html((string) $key), 'message' => \esc_html__('Unknown field.', 'amelia-stay')));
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
        return SlugFromName::dashed((string) ($body['name'] ?? ''), 'rate-plan');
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
