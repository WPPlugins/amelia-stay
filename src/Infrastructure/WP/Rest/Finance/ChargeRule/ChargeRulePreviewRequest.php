<?php

/**
 * Normalized charge rule preview request.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Rest\Finance\ChargeRule;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\FinanceException;
use AmeliaStay\Domain\Shared\ValueObject\CurrencyCode;
use AmeliaStay\Domain\Shared\ValueObject\Money;
use DateTimeImmutable;
use DateTimeZone;
use WP_REST_Request;
/**
 * Parses and validates preview inputs.
 */
final class ChargeRulePreviewRequest
{
    /**
     * @var Money
     */
    public Money $accommodation_subtotal;
    /**
     * @var int
     */
    public int $nights;
    /**
     * @var int
     */
    public int $adult_count;
    /**
     * @var int
     */
    public int $child_count;
    /**
     * @var int|null
     */
    public ?int $accommodation_type_id;
    /**
     * @var DateTimeImmutable|null
     */
    public ?DateTimeImmutable $check_in;
    /**
     * @var DateTimeImmutable|null
     */
    public ?DateTimeImmutable $check_out;
    /**
     * Constructor.
     *
     * @param Money                  $accommodation_subtotal Accommodation subtotal.
     * @param int                    $nights        Stay length.
     * @param int                    $adult_count   Adult count.
     * @param int                    $child_count   Child count.
     * @param int|null               $accommodation_type_id Accommodation type context.
     * @param DateTimeImmutable|null $check_in Check-in date.
     * @param DateTimeImmutable|null $check_out Check-out date.
     */
    private function __construct(Money $accommodation_subtotal, int $nights, int $adult_count, int $child_count, ?int $accommodation_type_id, ?DateTimeImmutable $check_in, ?DateTimeImmutable $check_out)
    {
        $this->accommodation_subtotal = $accommodation_subtotal;
        $this->nights = $nights;
        $this->adult_count = $adult_count;
        $this->child_count = $child_count;
        $this->accommodation_type_id = $accommodation_type_id;
        $this->check_in = $check_in;
        $this->check_out = $check_out;
    }
    /**
     * Build from REST request.
     *
     * @param WP_REST_Request $request  Request.
     * @param CurrencyCode    $currency Property currency.
     *
     * @throws FinanceException When input is invalid.
     */
    public static function from_request(WP_REST_Request $request, CurrencyCode $currency): self
    {
        $params = $request->get_json_params();
        $accommodation_raw = isset($params['accommodation_subtotal']) ? (string) $params['accommodation_subtotal'] : '';
        if ('' === \trim($accommodation_raw)) {
            throw new FinanceException(\esc_html__('accommodation_subtotal is required.', 'amelia-stay'), 'ameliastay_finance_charge_invalid_rate', 422, array('field' => 'accommodation_subtotal'));
        }
        $preview = new self(new Money($accommodation_raw, $currency), self::int_param($params, 'nights', 1), self::int_param($params, 'adult_count', 1), self::int_param($params, 'child_count', 0), self::optional_int_param($params, 'accommodation_type_id'), self::optional_date($params['check_in'] ?? null, 'check_in'), self::optional_date($params['check_out'] ?? null, 'check_out'));
        self::assert_at_least('nights', $preview->nights, 1);
        self::assert_at_least('adult_count', $preview->adult_count, 1);
        self::assert_at_least('child_count', $preview->child_count, 0);
        if (null !== $preview->accommodation_type_id) {
            self::assert_at_least('accommodation_type_id', $preview->accommodation_type_id, 1);
        }
        return $preview;
    }
    /**
     * Integer param with default.
     *
     * @param array<string, mixed> $params  Params.
     * @param string               $key     Param key.
     * @param int                  $fallback Default value.
     */
    private static function int_param(array $params, string $key, int $fallback): int
    {
        return isset($params[$key]) ? (int) $params[$key] : $fallback;
    }
    /**
     * Optional integer param.
     *
     * @param array<string, mixed> $params Params.
     * @param string               $key    Param key.
     */
    private static function optional_int_param(array $params, string $key): ?int
    {
        return isset($params[$key]) ? (int) $params[$key] : null;
    }
    /**
     * Parse an optional Y-m-d date.
     *
     * @param mixed  $value Raw value.
     * @param string $field Field name.
     *
     * @throws FinanceException When date is invalid.
     */
    private static function optional_date($value, string $field): ?DateTimeImmutable
    {
        $raw = null !== $value ? \trim((string) $value) : '';
        if ('' === $raw) {
            return null;
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $raw, new DateTimeZone('UTC'));
        if (\false !== $date && $date->format('Y-m-d') === $raw) {
            return $date;
        }
        throw new FinanceException(\esc_html__('Date must use Y-m-d format.', 'amelia-stay'), 'ameliastay_finance_charge_invalid_type', 422, array('field' => \sanitize_key($field)));
    }
    /**
     * Validate integer lower bound.
     *
     * @param string $field Field name.
     * @param int    $value Input value.
     * @param int    $min   Minimum value.
     *
     * @throws FinanceException When value is below minimum.
     */
    private static function assert_at_least(string $field, int $value, int $min): void
    {
        if ($value >= $min) {
            return;
        }
        $message = self::message_for_field($field, $min);
        throw new FinanceException(\esc_html($message), 'ameliastay_finance_charge_invalid_type', 422, array('field' => \sanitize_key($field)));
    }
    /**
     * Build translated validation message.
     *
     * @param string $field Field name.
     * @param int    $min   Minimum value.
     */
    private static function message_for_field(string $field, int $min): string
    {
        if (0 === $min) {
            return \__('child_count cannot be negative.', 'amelia-stay');
        }
        return \sprintf(
            /* translators: %s: request field name. */
            \__('%s must be at least 1.', 'amelia-stay'),
            $field
        );
    }
}
