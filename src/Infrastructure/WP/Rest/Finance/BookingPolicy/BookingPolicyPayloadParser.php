<?php

/**
 * Maps REST JSON to CancellationPolicy aggregate.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Rest\Finance\BookingPolicy;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\FinanceException;
use AmeliaStay\Domain\Finance\Entity\CancellationPolicy;
use AmeliaStay\Domain\Finance\ValueObject\CancellationRule;
use AmeliaStay\Domain\Finance\ValueObject\DepositType;
use AmeliaStay\Domain\Finance\ValueObject\PenaltyType;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
/**
 * Parses create/update payloads and inline preview policy objects.
 */
final class BookingPolicyPayloadParser
{
    /**
     * Build aggregate from request body (create: id null; update: id set).
     *
     * @param array<string, mixed> $body        Request JSON as array.
     * @param EntityId             $property_id Property scope.
     * @param EntityId|null        $id          Existing id for update.
     *
     * @throws FinanceException When invalid.
     */
    public static function policy_from_body(array $body, EntityId $property_id, ?EntityId $id): CancellationPolicy
    {
        $name = isset($body['name']) ? \sanitize_text_field((string) $body['name']) : '';
        $dep = isset($body['deposit_type']) ? \sanitize_text_field((string) $body['deposit_type']) : DepositType::None()->value;
        $dval = isset($body['deposit_value']) ? \sanitize_text_field((string) $body['deposit_value']) : '0';
        $bal = self::parse_balance_due($body);
        $rules_raw = $body['rules'] ?? null;
        if (!\is_array($rules_raw)) {
            throw new FinanceException(\esc_html__('Rules must be an array.', 'amelia-stay'), 'ameliastay_finance_invalid_field', 422, array('field' => 'rules'));
        }
        $rules = self::parse_rules_array($rules_raw);
        // Built first so a repeated threshold is reported as a duplicate, on its own row.
        $policy = new CancellationPolicy($id, $property_id, $name, DepositType::from_string($dep), $dval, $bal, $rules);
        self::assert_has_zero_day_rule($rules);
        return $policy;
    }
    /**
     * A written policy needs the day-0 rule: it is the last rule and the one a no-show uses.
     *
     * Thresholds are unique, so "at least one" means exactly one.
     *
     * @param array<int, CancellationRule> $rules Parsed rules.
     *
     * @throws FinanceException When no rule starts at 0 days before check-in.
     */
    private static function assert_has_zero_day_rule(array $rules): void
    {
        foreach ($rules as $rule) {
            if (0 === $rule->days_before_checkin()) {
                return;
            }
        }
        throw new FinanceException(\esc_html__('One cancellation rule must start at 0 days before check-in.', 'amelia-stay'), 'ameliastay_finance_zero_day_rule_required', 422, array('field' => 'rules'));
    }
    /**
     * Parse inline policy object for preview (may omit name).
     *
     * @param array<string, mixed> $policy      Policy subset.
     * @param EntityId             $property_id Property.
     *
     * @throws FinanceException When payload is invalid.
     */
    public static function policy_from_inline_preview(array $policy, EntityId $property_id): CancellationPolicy
    {
        if (!isset($policy['name']) || '' === \trim((string) $policy['name'])) {
            $policy['name'] = \__('Preview', 'amelia-stay');
        }
        return self::policy_from_body($policy, $property_id, null);
    }
    /**
     * Build rule value objects from API rows.
     *
     * @param array<string, mixed> $rows Raw rule rows.
     *
     * @return array<int, CancellationRule>
     *
     * @throws FinanceException When rules are missing or malformed.
     */
    private static function parse_rules_array(array $rows): array
    {
        if (array() === $rows) {
            throw new FinanceException(\esc_html__('At least one cancellation rule is required.', 'amelia-stay'), 'ameliastay_finance_rules_required', 422, array('field' => 'rules'));
        }
        $rules = array();
        foreach (\array_values($rows) as $index => $row) {
            $rules[] = self::parse_rule_row($row, $index);
        }
        return $rules;
    }
    /**
     * Parse one rule row; field errors point at `rules.{index}.{field}`.
     *
     * @param mixed $row   Raw rule row.
     * @param int   $index Row position in the request.
     *
     * @throws FinanceException When the row is invalid.
     */
    private static function parse_rule_row($row, int $index): CancellationRule
    {
        try {
            return self::rule_from_row($row);
        } catch (FinanceException $e) {
            $data = $e->get_data();
            $field = isset($data['field']) && 'rules' !== $data['field'] ? (string) $data['field'] : '';
            $data['field'] = '' === $field ? 'rules.' . $index : 'rules.' . $index . '.' . $field;
            $exception = new FinanceException(\esc_html($e->getMessage()), $e->get_error_code(), $e->get_http_status(), $data, $e);
            throw $exception;
        }
    }
    /**
     * Build a rule from a raw row.
     *
     * @param mixed $row Raw rule row.
     *
     * @throws FinanceException When the row is invalid.
     */
    private static function rule_from_row($row): CancellationRule
    {
        if (!\is_array($row)) {
            throw new FinanceException(\esc_html__('Each rule must be an object.', 'amelia-stay'), 'ameliastay_finance_invalid_field', 422, array('field' => 'rules'));
        }
        if (!\array_key_exists('penalty_type', $row) || !\array_key_exists('penalty_value', $row)) {
            throw new FinanceException(\esc_html__('Each rule must include penalty_type and penalty_value.', 'amelia-stay'), 'ameliastay_finance_invalid_field', 422, array('field' => 'rules'));
        }
        $days = (int) ($row['days_before_checkin'] ?? 0);
        if ($days < 0) {
            throw new FinanceException(\esc_html__('days_before_checkin must be non-negative.', 'amelia-stay'), 'ameliastay_finance_invalid_field', 422, array('field' => 'days_before_checkin'));
        }
        return new CancellationRule($days, PenaltyType::from_string(\sanitize_text_field((string) $row['penalty_type'])), \sanitize_text_field((string) $row['penalty_value']));
    }
    /**
     * Parse optional balance_due_days_before from body.
     *
     * @param array<string, mixed> $body Request body.
     *
     * @throws FinanceException When balance_due_days_before is negative.
     */
    private static function parse_balance_due(array $body): ?int
    {
        if (!\array_key_exists('balance_due_days_before', $body)) {
            return null;
        }
        $bal = $body['balance_due_days_before'];
        if (null === $bal || '' === $bal) {
            return null;
        }
        $days = (int) $bal;
        if ($days < 0) {
            throw new FinanceException(\esc_html__('balance_due_days_before must be non-negative.', 'amelia-stay'), 'ameliastay_finance_invalid_field', 422, array('field' => 'balance_due_days_before'));
        }
        return $days;
    }
}
