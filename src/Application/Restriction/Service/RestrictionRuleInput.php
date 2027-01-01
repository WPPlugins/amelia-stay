<?php

/**
 * Rules of a restriction request.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Restriction\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\RestrictionException;
use AmeliaStay\Domain\RatePlan\Service\PricingRestrictionPatch;
/**
 * Reads the `restrictions` object strictly: what cannot be saved as sent is refused, never ignored or guessed.
 */
final class RestrictionRuleInput
{
    /**
     * Parse restrictions sub-object into flags and optional LOS.
     *
     * @param mixed $payload The `restrictions` of the request.
     *
     * @return array{0: array{cta: bool, ctd: bool, stop_sell: bool}, 1: int|null, 2: int|null}
     *
     * @throws RestrictionException When payload is invalid.
     */
    public static function read($payload): array
    {
        if (!\is_array($payload)) {
            throw new RestrictionException('restrictions object is required.', 'ameliastay_restriction_validation_failed', 422);
        }
        self::refuse_unknown($payload, \array_keys(PricingRestrictionPatch::DEFAULTS));
        if (array() === $payload) {
            $exception = RestrictionException::no_rule_given();
            throw $exception;
        }
        $flags = array('cta' => self::parse_flag($payload, 'cta'), 'ctd' => self::parse_flag($payload, 'ctd'), 'stop_sell' => self::parse_flag($payload, 'stop_sell'));
        $min_los = self::normalize_optional_los($payload['min_los'] ?? null);
        $max_los = self::normalize_optional_los($payload['max_los'] ?? null);
        if (null !== $min_los && PricingRestrictionPatch::MAX_NEW_MIN_LOS < $min_los) {
            $exception = RestrictionException::min_los_above_limit(PricingRestrictionPatch::MAX_NEW_MIN_LOS);
            throw $exception;
        }
        if (null !== $min_los && null !== $max_los && $max_los < $min_los) {
            throw new RestrictionException('max_los cannot be less than min_los.', 'ameliastay_restriction_validation_failed', 422);
        }
        return array($flags, $min_los, $max_los);
    }
    /**
     * Refuse a key nobody reads, rather than answer a success that changed nothing.
     *
     * @param array<int|string, mixed> $given Payload or its `restrictions`.
     * @param string[]                 $known Keys that are read.
     *
     * @throws RestrictionException When a key is unknown.
     */
    public static function refuse_unknown(array $given, array $known): void
    {
        $unknown = \array_diff(\array_map('strval', \array_keys($given)), $known);
        if (array() !== $unknown) {
            $field = \reset($unknown);
            $exception = \in_array('restrictions', $known, \true) && \array_key_exists($field, PricingRestrictionPatch::DEFAULTS) ? RestrictionException::rule_outside_restrictions($field) : RestrictionException::unsupported_field($field);
            throw $exception;
        }
    }
    /**
     * A flag in the forms the WordPress REST API reads as a boolean; false when it is not given.
     *
     * @param array<string, mixed> $payload Rules of the request.
     * @param string               $field   Flag name.
     *
     * @throws RestrictionException When the value is no boolean.
     */
    private static function parse_flag(array $payload, string $field): bool
    {
        if (!\array_key_exists($field, $payload)) {
            return \false;
        }
        $value = \is_string($payload[$field]) ? \strtolower($payload[$field]) : $payload[$field];
        if (\in_array($value, array(\true, 1, '1', 'true'), \true)) {
            return \true;
        }
        if (\in_array($value, array(\false, 0, '0', 'false'), \true)) {
            return \false;
        }
        $exception = RestrictionException::invalid_flag($field);
        throw $exception;
    }
    /**
     * Optional LOS integer 1–255 or null.
     *
     * @param mixed $value Raw value.
     *
     * @throws RestrictionException When not numeric or out of range.
     */
    private static function normalize_optional_los($value): ?int
    {
        if (null === $value || '' === $value) {
            return null;
        }
        if (\is_string($value)) {
            $trimmed = \trim($value);
            if (1 !== \preg_match('/^-?\d+$/', $trimmed) || \strlen($trimmed) > 4) {
                throw new RestrictionException('Length of stay field must be an integer between 1 and 255 or null.', 'ameliastay_restriction_validation_failed', 422);
            }
            $parsed = (int) $trimmed;
        } elseif (\is_int($value)) {
            $parsed = $value;
        } else {
            throw new RestrictionException('Length of stay field must be an integer between 1 and 255 or null.', 'ameliastay_restriction_validation_failed', 422);
        }
        if (1 > $parsed || 255 < $parsed) {
            throw new RestrictionException('Length of stay field must be between 1 and 255.', 'ameliastay_restriction_validation_failed', 422);
        }
        return $parsed;
    }
}
