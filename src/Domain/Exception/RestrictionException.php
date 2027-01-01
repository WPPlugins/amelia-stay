<?php

/**
 * Restriction domain exception.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Exception;

defined( 'ABSPATH' ) || exit;

use Throwable;
/**
 * Thrown for restriction validation, granularity conflicts, and not-found cases.
 */
final class RestrictionException extends \AmeliaStay\Domain\Exception\DomainException
{
    public const CODE_NOT_FOUND = 'ameliastay_restriction_not_found';
    public const CODE_GRANULARITY_CONFLICT = 'ameliastay_restriction_granularity_conflict';
    public const CODE_DATE_RANGE_TOO_LARGE = 'ameliastay_restriction_date_range_too_large';
    public const CODE_VALIDATION_FAILED = 'ameliastay_restriction_validation_failed';
    /**
     * Constructor.
     *
     * @param string               $message  Error message.
     * @param string               $code     Machine-readable code.
     * @param int                  $status   HTTP status.
     * @param array<string, mixed> $data     Structured data.
     * @param Throwable|null       $previous Previous exception.
     */
    public function __construct(string $message = 'Restriction operation failed.', string $code = self::CODE_VALIDATION_FAILED, int $status = 422, array $data = array(), ?Throwable $previous = null)
    {
        parent::__construct($message, $code, $status, $data, 0, $previous);
    }
    /**
     * The request carries a field nobody reads.
     *
     * @param string $field Field name as sent.
     */
    public static function unsupported_field(string $field): self
    {
        $field = (string) \preg_replace('/[^a-z0-9_\-]/', '', \strtolower($field));
        return new self(\sprintf(
            /* translators: %s: request field name. */
            \__('This request contains a field that is not supported: %s.', 'amelia-stay'),
            $field
        ), 'ameliastay_unsupported_field', 400, array('field' => $field));
    }
    /**
     * A rule was sent beside `restrictions`, where the other rules are.
     *
     * @param string $rule Rule name.
     */
    public static function rule_outside_restrictions(string $rule): self
    {
        return new self(\sprintf(
            /* translators: 1: name of a rule, e.g. cta, 2: name of the request field the rules belong in. */
            \__('Send “%1$s” inside “%2$s”.', 'amelia-stay'),
            $rule,
            'restrictions'
        ), 'ameliastay_unsupported_field', 400, array('field' => $rule));
    }
    /**
     * The request names no rule to change.
     */
    public static function no_rule_given(): self
    {
        return new self(\__('Provide at least one rule to change: min_los, max_los, cta, ctd or stop_sell.', 'amelia-stay'), self::CODE_VALIDATION_FAILED, 400);
    }
    /**
     * A flag is neither true nor false.
     *
     * @param string $field Flag name.
     */
    public static function invalid_flag(string $field): self
    {
        return new self(\sprintf(
            /* translators: %s: request field name. */
            \__('%s must be true or false.', 'amelia-stay'),
            $field
        ), self::CODE_VALIDATION_FAILED, 400, array('field' => $field));
    }
    /**
     * No stay can be long enough for the minimum.
     *
     * @param int $limit Longest stay that can be booked, in nights.
     */
    public static function min_los_above_limit(int $limit): self
    {
        return new self(\sprintf(
            /* translators: %d: longest stay that can be booked, in nights. */
            \__('The minimum stay cannot be longer than %d nights, the longest stay that can be booked.', 'amelia-stay'),
            $limit
        ), self::CODE_VALIDATION_FAILED, 422, array('field' => 'min_los'));
    }
    /**
     * Transaction rollback failed after an earlier error.
     *
     * @param Throwable $previous Original failure.
     */
    public static function for_transaction_rollback_failure(Throwable $previous): self
    {
        return new self('Restriction transaction rollback failed.', self::CODE_VALIDATION_FAILED, 500, array(), $previous);
    }
    /**
     * Rethrow the original failure after a successful rollback.
     *
     * @param Throwable $throwable Original failure.
     *
     * @throws Throwable Always; this is a pure rethrow helper.
     */
    public static function rethrow_after_rollback(Throwable $throwable): void
    {
        throw $throwable;
    }
}
