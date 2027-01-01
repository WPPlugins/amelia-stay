<?php

/**
 * Confirmed apply plans kept server-side.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\AiSetup\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\AiSetup\Exception\InvalidAiPlanTokenException;
use AmeliaStay\Domain\AiSetup\Port\AiSetupStorageInterface;
use AmeliaStay\Domain\AiSetup\Service\AiPlanTokenVerifier;
use AmeliaStay\Domain\AiSetup\ValueObject\AiPlatformResponse;
use Closure;
/**
 * A confirm response is verified with this installation's plan signing secret, and only the
 * verified token is kept (with its idempotency key and, later, the apply receipt). The browser
 * gets the plan id and the decoded plan as a preview; what runs is decoded again from the token.
 *
 * The plan token cannot be revoked on the platform (it is verified offline), so the plugin is
 * where a plan is stopped: one plan is current (`confirmed_plan` in the state, the pointer), only
 * the current plan may be applied, and it is dropped (record deleted, pointer cleared) before any
 * change to the draft is forwarded. The pointer survives a reload, so a confirmed setup does too.
 */
final class AiConfirmedPlanStore
{
    /**
     * @var AiSetupStorageInterface
     * @readonly
     */
    private AiSetupStorageInterface $storage;
    /**
     * @var AiInstallationRegistrar
     * @readonly
     */
    private \AmeliaStay\Application\AiSetup\Service\AiInstallationRegistrar $registrar;
    public const PLAN_ID_PATTERN = '/^[A-Za-z0-9_-]{8,128}$/';
    /** Where the current plan is named in the state. */
    public const POINTER_KEY = 'confirmed_plan';
    /** A receipt outlives its plan, so a retry after the plan expired still gets the outcome. */
    private const RECEIPT_TTL_SECONDS = 604800;
    /**
     * Clock returning Unix time.
     *
     * @var Closure(): int
     */
    private Closure $clock;
    /**
     * Constructor.
     *
     * @param AiSetupStorageInterface $storage   State storage.
     * @param AiInstallationRegistrar $registrar Credential source.
     * @param Closure|null            $clock     Returns the current Unix time.
     */
    public function __construct(AiSetupStorageInterface $storage, \AmeliaStay\Application\AiSetup\Service\AiInstallationRegistrar $registrar, ?Closure $clock = null)
    {
        $this->storage = $storage;
        $this->registrar = $registrar;
        $this->clock = $clock ?? static fn(): int => time();
    }
    /**
     * Verify a confirm response, keep its token and make it the current plan. The caller holds the
     * apply lock (the pointer shares the state option with the apply's record of the setup).
     *
     * @param AiPlatformResponse $response Successful confirm response.
     */
    public function store_confirmed(AiPlatformResponse $response): AiPlatformResponse
    {
        $body = $response->body();
        $token = $body['plan_token'] ?? null;
        $session_id = $body['session_id'] ?? null;
        if (!is_string($token) || !is_string($session_id) || empty($body['idempotency_key'])) {
            return self::invalid_output('The AI service returned an invalid apply plan.');
        }
        try {
            $plan = AiPlanTokenVerifier::verify($token, $this->secret(), $session_id, $this->now());
        } catch (InvalidAiPlanTokenException $exception) {
            return self::invalid_output('The apply plan could not be verified.', $exception->getMessage());
        }
        $plan_id = (string) $plan['plan_id'];
        if (1 !== preg_match(self::PLAN_ID_PATTERN, $plan_id)) {
            return self::invalid_output('The AI service returned an invalid apply plan.');
        }
        $pointer = array('session_id' => $session_id, 'plan_id' => $plan_id, 'snapshot_hash' => is_string($plan['snapshot_hash'] ?? null) ? $plan['snapshot_hash'] : '', 'expires_at' => (int) strtotime((string) $plan['expires_at']));
        $record = array_merge($pointer, array('plan_token' => $token, 'idempotency_key' => (string) $body['idempotency_key'], 'stored_at' => $this->now()));
        // The platform answers a repeated confirm with the same plan: a receipt that plan already
        // has stays with it, or the next apply would not find it and refuse a site it set up itself.
        $receipt = $this->storage->get_plan($plan_id)['receipt'] ?? null;
        if (is_array($receipt)) {
            $record['receipt'] = $receipt;
        }
        // Kept past the plan's expiry: a reload still shows the confirmed setup and confirms it again.
        $this->put($plan_id, $record);
        $this->point_to($pointer);
        $confirmation = \AmeliaStay\Application\AiSetup\Service\AiPlanRecords::confirmation_body($pointer, (string) ($body['status'] ?? 'confirmed'), $plan, \false);
        if (is_int($body['context_version'] ?? null)) {
            $confirmation['context_version'] = $body['context_version'];
        }
        return new AiPlatformResponse(200, $confirmation);
    }
    /**
     * The current plan: the one pointer the plugin keeps, with its record (null when the record is
     * gone). Null when there is no current plan.
     *
     * @return array{session_id:string,plan_id:string,snapshot_hash:string,expires_at:int,record:array<string,mixed>|null}|null
     */
    public function current(): ?array
    {
        $pointer = $this->storage->load_state()[self::POINTER_KEY] ?? null;
        if (!is_array($pointer) || !is_string($pointer['session_id'] ?? null) || 1 !== preg_match(\AmeliaStay\Application\AiSetup\Service\AiSetupApplicationService::SESSION_ID_PATTERN, $pointer['session_id']) || !is_string($pointer['plan_id'] ?? null)) {
            return null;
        }
        $record = $this->get($pointer['plan_id']);
        if (null !== $record && ($record['session_id'] ?? null) !== $pointer['session_id']) {
            $record = null;
        }
        return array('session_id' => $pointer['session_id'], 'plan_id' => $pointer['plan_id'], 'snapshot_hash' => is_string($pointer['snapshot_hash'] ?? null) ? $pointer['snapshot_hash'] : '', 'expires_at' => (int) ($pointer['expires_at'] ?? 0), 'record' => $record);
    }
    /**
     * The record of this plan of this session when it is the current plan and usable, or null:
     * the only plan that may be applied.
     *
     * @param string $session_id Session id.
     * @param mixed  $plan_id    Raw request field.
     *
     * @return array<string,mixed>|null
     */
    public function applicable(string $session_id, $plan_id): ?array
    {
        $record = is_string($plan_id) && $this->is_current($session_id, $plan_id) ? $this->get($plan_id) : null;
        return \AmeliaStay\Application\AiSetup\Service\AiPlanRecords::is_usable($record, $session_id) ? $record : null;
    }
    /**
     * Whether this plan of this session is the current one.
     *
     * @param string $session_id Session id.
     * @param string $plan_id    Plan id.
     */
    public function is_current(string $session_id, string $plan_id): bool
    {
        $current = $this->current();
        return null !== $current && $current['session_id'] === $session_id && $current['plan_id'] === $plan_id;
    }
    /**
     * Drop the current plan (only when it is of this session, when one is given): its record is
     * deleted and the pointer cleared, so it can never be applied. The caller holds the apply lock.
     *
     * @param string|null $session_id Session the plan must be of, or null for whichever.
     *
     * @return bool Whether a plan was dropped.
     */
    public function revoke(?string $session_id = null): bool
    {
        $state = $this->storage->load_state();
        $pointer = $state[self::POINTER_KEY] ?? null;
        if (!is_array($pointer) || null !== $session_id && ($pointer['session_id'] ?? null) !== $session_id) {
            return \false;
        }
        if (is_string($pointer['plan_id'] ?? null)) {
            $this->storage->delete_plan($pointer['plan_id']);
        }
        unset($state[self::POINTER_KEY]);
        $this->storage->save_state($state);
        return \true;
    }
    /**
     * The current plan as the page shows it after a reload: what `store_confirmed()` returned, with
     * whether it expired. The plan is decoded for display only (signature and session checked, not
     * the expiry); one that no longer decodes is shown as expired, without its operations.
     *
     * @param array{session_id:string,plan_id:string,snapshot_hash:string,expires_at:int,record:array<string,mixed>|null} $current Current plan.
     * @param string                                                                                                      $status  Session status.
     *
     * @return array<string,mixed>
     */
    public function confirmation(array $current, string $status): array
    {
        $token = $current['record']['plan_token'] ?? null;
        $plan = null;
        if (is_string($token)) {
            try {
                $plan = AiPlanTokenVerifier::preview($token, $this->secret(), $current['session_id']);
            } catch (InvalidAiPlanTokenException $exception) {
                $plan = null;
            }
        }
        if (null === $plan || ($plan['plan_id'] ?? null) !== $current['plan_id']) {
            return \AmeliaStay\Application\AiSetup\Service\AiPlanRecords::confirmation_body($current, $status, null, \true);
        }
        return \AmeliaStay\Application\AiSetup\Service\AiPlanRecords::confirmation_body($current, $status, $plan, $current['expires_at'] <= $this->now());
    }
    /**
     * A stored plan record, or null when unknown or expired.
     *
     * @param string $plan_id Plan id.
     *
     * @return array<string,mixed>|null
     */
    public function get(string $plan_id): ?array
    {
        return 1 === preg_match(self::PLAN_ID_PATTERN, $plan_id) ? $this->storage->get_plan($plan_id) : null;
    }
    /**
     * Keep a record (with its receipt) at least as long as a receipt lives.
     *
     * @param string              $plan_id Plan id.
     * @param array<string,mixed> $record  Record.
     */
    public function put(string $plan_id, array $record): void
    {
        $this->storage->store_plan($plan_id, $record, max(self::RECEIPT_TTL_SECONDS, (int) ($record['expires_at'] ?? 0) - $this->now()));
    }
    /**
     * Note on a stored receipt that it was reported, only while it still is the receipt that was
     * reported (a later run may have replaced it). The caller holds the apply lock.
     *
     * @param string              $plan_id Plan id.
     * @param array<string,mixed> $receipt The receipt as it was reported.
     */
    public function mark_reported(string $plan_id, array $receipt): void
    {
        $record = $this->get($plan_id);
        if (null === $record || ($record['receipt'] ?? null) !== $receipt) {
            return;
        }
        $record['receipt']['reported'] = \true;
        $this->put($plan_id, $record);
    }
    /**
     * Re-verify a stored token with the current secret.
     *
     * @param string $token      Plan token.
     * @param string $session_id Session id.
     *
     * @return array<string,mixed>
     *
     * @throws InvalidAiPlanTokenException When it no longer verifies.
     */
    public function decode(string $token, string $session_id): array
    {
        return AiPlanTokenVerifier::verify($token, $this->secret(), $session_id, $this->now());
    }
    /**
     * Make this plan the current one. A plan it replaces is deleted: it can no longer be applied.
     *
     * @param array{session_id:string,plan_id:string,snapshot_hash:string,expires_at:int} $pointer Pointer.
     */
    private function point_to(array $pointer): void
    {
        $state = $this->storage->load_state();
        $previous = $state[self::POINTER_KEY]['plan_id'] ?? null;
        if (is_string($previous) && $previous !== $pointer['plan_id']) {
            $this->storage->delete_plan($previous);
        }
        $state[self::POINTER_KEY] = $pointer;
        $this->storage->save_state($state);
    }
    /**
     * This installation's plan signing secret ('' when none).
     */
    private function secret(): string
    {
        return (string) (($nullsafeVariable1 = $this->registrar->stored_credential()) ? $nullsafeVariable1->plan_signing_secret() : null);
    }
    /**
     * The platform's output could not be trusted.
     *
     * @param string $message Message.
     * @param string $reason  Reason.
     */
    private static function invalid_output(string $message, string $reason = ''): AiPlatformResponse
    {
        return AiPlatformResponse::error(502, 'AI_OUTPUT_INVALID', $message, '' === $reason ? array() : array('reason' => $reason));
    }
    /**
     * Current Unix time.
     */
    private function now(): int
    {
        return ($this->clock)();
    }
}
