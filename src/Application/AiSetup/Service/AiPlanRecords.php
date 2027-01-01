<?php

/**
 * Reading confirmed plan records.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\AiSetup\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\AiSetup\AiSetupProduct;
/**
 * What a stored plan record says (is it usable, does it carry a receipt), and how a plan and its
 * receipt are shown to the browser: never with the token or the idempotency key.
 */
final class AiPlanRecords
{
    /**
     * Whether a record is a usable plan of this session: a token and an idempotency key.
     *
     * @param array<string,mixed>|null $record     Plan record.
     * @param string                   $session_id Session id.
     */
    public static function is_usable(?array $record, string $session_id): bool
    {
        return null !== $record && ($record['session_id'] ?? null) === $session_id && is_string($record['plan_token'] ?? null) && !empty($record['idempotency_key']);
    }
    /**
     * Whether the record carries a receipt (with this outcome, when given).
     *
     * @param array<string,mixed> $record  Plan record.
     * @param string|null         $outcome Outcome the receipt must have, or null for any.
     */
    public static function has_receipt(array $record, ?string $outcome = null): bool
    {
        $receipt = $record['receipt'] ?? null;
        return is_array($receipt) && (null === $outcome || ($receipt['outcome'] ?? null) === $outcome);
    }
    /**
     * Whether the plan ran and is not to run again: a receipt that is not `failed`.
     *
     * @param array<string,mixed> $record Plan record.
     */
    public static function is_settled(array $record): bool
    {
        return self::has_receipt($record) && !self::has_receipt($record, \AmeliaStay\Application\AiSetup\Service\AiApplyPlanRunner::OUTCOME_FAILED);
    }
    /**
     * A stored receipt as the browser sees it.
     *
     * @param array<string,mixed> $receipt Receipt.
     *
     * @return array<string,mixed>
     */
    public static function receipt_body(array $receipt): array
    {
        return array('plan_id' => $receipt['plan_id'] ?? null, 'outcome' => $receipt['outcome'] ?? null, 'created' => (object) ($receipt['created'] ?? array()), 'updated' => (object) ($receipt['updated'] ?? array()), 'not_applied' => array_values((array) ($receipt['not_applied'] ?? array())), 'errors' => array_map(static fn($error) => self::receipt_error($error), array_values((array) ($receipt['errors'] ?? array()))), 'applied_at' => $receipt['applied_at'] ?? null);
    }
    /**
     * A receipt error as the page shows it. A stored entry with a code this version does not write is
     * of an operation an earlier version left out, and reads like one left out now.
     *
     * @param mixed $error Stored error entry.
     * @return mixed
     */
    private static function receipt_error($error)
    {
        if (!is_array($error) || in_array($error['code'] ?? null, \AmeliaStay\Application\AiSetup\Service\AiApplyPlanRunner::ERROR_CODES, \true)) {
            return $error;
        }
        $message = is_string($error['message'] ?? null) ? $error['message'] : '';
        $dependency = 1 === preg_match('/: depends on (.+)\.$/', $message, $match) ? $match[1] : null;
        $error['code'] = \AmeliaStay\Application\AiSetup\Service\AiApplyPlanRunner::ERROR_INVALID_OPERATION;
        $error['message'] = \AmeliaStay\Application\AiSetup\Service\AiApplyPlanRunner::not_supported_message($dependency);
        return $error;
    }
    /**
     * What the page gets for a confirmed plan. The decoded plan is a preview only: what will be
     * applied is what PHP decodes from the stored token.
     *
     * @param array{session_id:string,plan_id:string,snapshot_hash:string,expires_at:int} $pointer Pointer.
     * @param string                                                                      $status  Session status.
     * @param array<string,mixed>|null                                                    $plan    Decoded plan, or null when it no longer decodes.
     * @param bool                                                                        $expired Whether it can no longer be applied as it is.
     *
     * @return array<string,mixed>
     */
    public static function confirmation_body(array $pointer, string $status, ?array $plan, bool $expired): array
    {
        $operations = is_array($plan['operations'] ?? null) ? $plan['operations'] : array();
        return array('session_id' => $pointer['session_id'], 'status' => $status, 'plan_id' => $pointer['plan_id'], 'expires_at' => is_string($plan['expires_at'] ?? null) ? $plan['expires_at'] : AiSetupProduct::iso($pointer['expires_at']), 'operations_count' => count($operations), 'apply_plan' => array('operations' => $operations), 'snapshot_hash' => $pointer['snapshot_hash'], 'expired' => $expired);
    }
}
