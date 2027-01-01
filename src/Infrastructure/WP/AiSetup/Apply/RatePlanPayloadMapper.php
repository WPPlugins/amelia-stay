<?php

/**
 * Maps `create rate_plan` payloads to the rate plan services' inputs.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\AiSetup\Apply;

defined( 'ABSPATH' ) || exit;

/**
 * A base plan arrives as `{ plan, coverage: { prices } }` (the shape of `POST …/rate-plans/setup`
 * without the dates); a derived plan as a flat rate plan body with `parent_rate_plan_id`.
 */
final class RatePlanPayloadMapper
{
    /** How every rate plan is priced. */
    private const PRICED_PER_ACCOMMODATION = 'per_accommodation';
    /**
     * Whether the payload is a base plan with its initial prices.
     *
     * @param array<string,mixed> $payload Resolved payload.
     */
    public static function is_base(array $payload): bool
    {
        return \is_array($payload['plan'] ?? null);
    }
    /**
     * The rate plan body for the payload builder. The AI service's contract names a pricing model;
     * every plan is priced per accommodation, so the key is left out ({@see self::not_applied()}).
     *
     * @param array<string,mixed> $payload Resolved payload.
     *
     * @return array<string,mixed>
     */
    public static function plan_body(array $payload): array
    {
        if (self::is_base($payload)) {
            $payload = $payload['plan'];
        }
        unset($payload['plan'], $payload['coverage'], $payload['property_id'], $payload['pricing_model']);
        return $payload;
    }
    /**
     * Fields of the plan this site does not use: a pricing model other than per accommodation.
     *
     * @param array<string,mixed> $payload Resolved payload.
     *
     * @return list<string>
     */
    public static function not_applied(array $payload): array
    {
        $plan = self::is_base($payload) ? $payload['plan'] : $payload;
        $model = $plan['pricing_model'] ?? null;
        return null === $model || self::PRICED_PER_ACCOMMODATION === $model ? array() : array('pricing_model');
    }
    /**
     * Setup coverage over the given nights, or null when the plan comes without prices.
     *
     * @param array<string,mixed> $payload Resolved payload.
     * @param string              $from    First night (Y-m-d).
     * @param string              $through Last night (Y-m-d).
     *
     * @return array<string,mixed>|null
     */
    public static function coverage(array $payload, string $from, string $through): ?array
    {
        $coverage = $payload['coverage'] ?? null;
        if (!\is_array($coverage) || !\array_key_exists('prices', $coverage)) {
            return null;
        }
        return array('from' => $from, 'through' => $through, 'prices' => $coverage['prices']);
    }
    /**
     * A fresh operation id for the pricing receipt (`^[a-zA-Z0-9_-]{8,64}$`).
     *
     * @param string $step Step name.
     */
    public static function operation_id(string $step): string
    {
        return 'ai-setup-' . $step . '-' . \bin2hex(\random_bytes(8));
    }
}
