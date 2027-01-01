<?php

/**
 * Applies confirmed setup plans.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\AiSetup\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\AiSetup\AiSetupProduct;
use AmeliaStay\Domain\AiSetup\Exception\InvalidAiPlanTokenException;
use AmeliaStay\Domain\AiSetup\Port\AiApplyExecutorInterface;
use AmeliaStay\Domain\AiSetup\Port\AiApplyLockInterface;
use AmeliaStay\Domain\AiSetup\Port\AiSetupStorageInterface;
use AmeliaStay\Domain\AiSetup\Port\AiSiteInfoInterface;
use AmeliaStay\Domain\AiSetup\ValueObject\AiPlatformResponse;
use AmeliaStay\Domain\Shared\Port\TransactionManagerInterface;
use Closure;
use Throwable;
/**
 * Applies a confirmed plan to this site, and the same operations from the manual form.
 *
 * Only the plan decoded from the stored, re-verified token is executed. One apply at a time: a
 * lock is taken before the "site already has a property" check and held until the receipt is
 * stored, so a double click, a second tab or manual-then-AI cannot add a second property. The
 * run is all or nothing: it executes in one transaction, rolled back when any operation fails,
 * so a `failed` receipt means the database is as it was and the plan may run again. The receipt
 * is stored with the plan before it is reported, so a retry after `applied` returns it instead
 * of applying twice. The report runs outside the lock; its result is written back under the lock
 * and only onto the receipt that was reported, so a slow report cannot replace a newer receipt.
 */
final class AiPlanApplyService
{
    /**
     * @var AiSetupStorageInterface
     * @readonly
     */
    private AiSetupStorageInterface $storage;
    /**
     * @var AiSiteInfoInterface
     * @readonly
     */
    private AiSiteInfoInterface $site_info;
    /**
     * @var AiConfirmedPlanStore
     * @readonly
     */
    private \AmeliaStay\Application\AiSetup\Service\AiConfirmedPlanStore $plans;
    /**
     * @var AiPlatformCaller
     * @readonly
     */
    private \AmeliaStay\Application\AiSetup\Service\AiPlatformCaller $caller;
    /**
     * @var AiApplyExecutorInterface
     * @readonly
     */
    private AiApplyExecutorInterface $executor;
    /**
     * @var AiApplyLockInterface
     * @readonly
     */
    private AiApplyLockInterface $lock;
    /**
     * @var TransactionManagerInterface
     * @readonly
     */
    private TransactionManagerInterface $transactions;
    public const ERROR_PLAN_NOT_FOUND = 'PLAN_NOT_FOUND';
    public const ERROR_ALREADY_SET_UP = 'ALREADY_SET_UP';
    public const ERROR_APPLY_IN_PROGRESS = 'APPLY_IN_PROGRESS';
    public const ERROR_PLAN_INVALID = 'PLAN_INVALID';
    public const ERROR_PLAN_EXPIRED = 'PLAN_EXPIRED';
    public const ERROR_PLAN_CHANGED = 'PLAN_CHANGED';
    /**
     * A lock older than this was left by a request that died holding it, and is taken over.
     */
    public const LOCK_STALE_SECONDS = 600;
    private const TIMEOUT_REPORT = 15;
    /**
     * Clock returning Unix time.
     *
     * @var Closure(): int
     */
    private Closure $clock;
    /**
     * Constructor.
     *
     * @param AiSetupStorageInterface     $storage      State storage.
     * @param AiSiteInfoInterface         $site_info    Site facts.
     * @param AiConfirmedPlanStore        $plans        Confirmed plans.
     * @param AiPlatformCaller            $caller       Authenticated calls (apply-result).
     * @param AiApplyExecutorInterface    $executor     Executor.
     * @param AiApplyLockInterface        $lock         One apply at a time.
     * @param TransactionManagerInterface $transactions The run's transaction.
     * @param Closure|null                $clock        Returns the current Unix time.
     */
    public function __construct(AiSetupStorageInterface $storage, AiSiteInfoInterface $site_info, \AmeliaStay\Application\AiSetup\Service\AiConfirmedPlanStore $plans, \AmeliaStay\Application\AiSetup\Service\AiPlatformCaller $caller, AiApplyExecutorInterface $executor, AiApplyLockInterface $lock, TransactionManagerInterface $transactions, ?Closure $clock = null)
    {
        $this->storage = $storage;
        $this->site_info = $site_info;
        $this->plans = $plans;
        $this->caller = $caller;
        $this->executor = $executor;
        $this->lock = $lock;
        $this->transactions = $transactions;
        $this->clock = $clock ?? static fn(): int => time();
    }
    /**
     * Apply a confirmed plan.
     *
     * @param mixed $session_id Raw route argument.
     * @param mixed $plan_id    Raw request field.
     */
    public function apply($session_id, $plan_id): AiPlatformResponse
    {
        if (!self::is_session_id($session_id)) {
            return AiPlatformResponse::error(400, 'BAD_REQUEST', \__('Invalid session id.', 'amelia-stay'));
        }
        $record = $this->plans->applicable((string) $session_id, $plan_id);
        if (null === $record) {
            return self::plan_not_found();
        }
        $plan_id = (string) $plan_id;
        $retryable = \AmeliaStay\Application\AiSetup\Service\AiPlanRecords::has_receipt($record, \AmeliaStay\Application\AiSetup\Service\AiApplyPlanRunner::OUTCOME_FAILED);
        if (!$retryable && \AmeliaStay\Application\AiSetup\Service\AiPlanRecords::has_receipt($record)) {
            return self::receipt_response($this->report($plan_id, $record));
        }
        $plan = $this->decode_for_apply($session_id, $record);
        if ($plan instanceof AiPlatformResponse) {
            // A failed receipt stays the answer when the plan can no longer run, with the reason it
            // cannot (expired, no longer verifies, made for another platform plan): trying again would change nothing.
            return $retryable ? self::receipt_response($this->report($plan_id, $record), $plan) : $plan;
        }
        $receipt = $this->run_guarded($plan_id, $plan['operations'], $session_id);
        if ($receipt instanceof AiPlatformResponse) {
            return $receipt;
        }
        $record = $this->plans->get($plan_id) ?? $record;
        $record['receipt'] = $receipt;
        return self::receipt_response($this->report($plan_id, $record));
    }
    /**
     * Apply operations built by the manual form (no plan token, nothing reported).
     *
     * @param array<int,mixed> $operations Operations in apply plan shape.
     *
     * @return AiPlatformResponse Receipt (`outcome`, `created`, `errors`).
     */
    public function apply_manual(array $operations): AiPlatformResponse
    {
        $receipt = $this->run_guarded('manual', $operations);
        return $receipt instanceof AiPlatformResponse ? $receipt : self::receipt_response($receipt);
    }
    /**
     * Whether a raw route argument is a well-formed session id.
     *
     * @param mixed $session_id Raw route argument.
     */
    private static function is_session_id($session_id): bool
    {
        return is_string($session_id) && 1 === preg_match(\AmeliaStay\Application\AiSetup\Service\AiSetupApplicationService::SESSION_ID_PATTERN, $session_id);
    }
    /**
     * Take the lock, check the plan again (when there is one), refuse a site that already has a
     * property, run the operations and keep the receipt with the plan record, all before the lock
     * is released.
     *
     * The plan is read again under the lock: it may have been dropped ("Start over", an edit) or
     * applied by another request since it was first read, and both only happen under this lock.
     *
     * @param string           $plan_id    Plan id ('manual' for the form).
     * @param array<int,mixed> $operations Operations.
     * @param string|null      $session_id Session of the plan, or null for the manual form.
     *
     * @return array<string,mixed>|AiPlatformResponse The receipt, or the refusal.
     */
    private function run_guarded(string $plan_id, array $operations, ?string $session_id = null)
    {
        if (!$this->lock->acquire(self::LOCK_STALE_SECONDS)) {
            return AiPlatformResponse::error(409, self::ERROR_APPLY_IN_PROGRESS, \__('Another setup is being applied right now. Please wait a moment and try again.', 'amelia-stay'));
        }
        try {
            $record = null === $session_id ? null : $this->plans->applicable($session_id, $plan_id);
            $answer = null === $session_id ? null : self::answer_without_run($record);
            if (null !== $answer) {
                return $answer;
            }
            if ($this->executor->has_property()) {
                return self::already_set_up();
            }
            $receipt = $this->run($plan_id, $operations);
            if (null !== $record) {
                // Stored before anything else: whatever happens next, a retry must not apply the plan again.
                $record['receipt'] = $receipt;
                $this->plans->put($plan_id, $record);
            }
            return $receipt;
        } finally {
            $this->lock->release();
        }
    }
    /**
     * The answer for a plan read again under the lock, when it must not run: dropped or replaced
     * meanwhile (not found), or applied by another request meanwhile (its receipt).
     *
     * @param array<string,mixed>|null $record The record read under the lock.
     *
     * @return array<string,mixed>|AiPlatformResponse|null Null when the plan may run.
     */
    private static function answer_without_run(?array $record)
    {
        if (null === $record) {
            return self::plan_not_found();
        }
        return \AmeliaStay\Application\AiSetup\Service\AiPlanRecords::is_settled($record) ? (array) $record['receipt'] : null;
    }
    /**
     * Run the operations and build the receipt.
     *
     * @param string           $plan_id    Plan id ('manual' for the form).
     * @param array<int,mixed> $operations Operations.
     *
     * @return array<string,mixed> Receipt.
     */
    private function run(string $plan_id, array $operations): array
    {
        $applied_at = AiSetupProduct::iso($this->now());
        return array_merge(array('plan_id' => $plan_id), $this->run_atomically($plan_id, $applied_at, $operations), array('applied_at' => $applied_at, 'reported' => \false));
    }
    /**
     * Run the operations in one transaction: committed, with the site's setup recorded, when every
     * operation applied; rolled back otherwise (and when the transaction itself fails), so a
     * `failed` run leaves the database as it was.
     *
     * @param string           $plan_id    Plan id.
     * @param string           $applied_at When the run started (ISO 8601 UTC).
     * @param array<int,mixed> $operations Operations.
     *
     * @return array{outcome:string,created:array<string,int>,updated:array<string,int>,not_applied:list<string>,errors:list<array{client_ref:string,code:string,message:string}>}
     */
    private function run_atomically(string $plan_id, string $applied_at, array $operations): array
    {
        try {
            $this->transactions->begin();
            $result = (new \AmeliaStay\Application\AiSetup\Service\AiApplyPlanRunner($this->executor))->run($operations);
            if (\AmeliaStay\Application\AiSetup\Service\AiApplyPlanRunner::OUTCOME_APPLIED !== $result['outcome']) {
                $this->roll_back();
                return $result;
            }
            $this->record_setup($plan_id, $applied_at);
            $this->transactions->commit();
            return $result;
        } catch (Throwable $exception) {
            $this->roll_back();
            return \AmeliaStay\Application\AiSetup\Service\AiApplyPlanRunner::failed('' !== $exception->getMessage() ? $exception->getMessage() : \__('The setup could not be saved.', 'amelia-stay'));
        }
    }
    /**
     * Take the run back, with what it left outside the transaction.
     */
    private function roll_back(): void
    {
        $this->transactions->rollback();
        $this->executor->discard_run();
    }
    /**
     * An applied run is the site's setup (a later apply is refused by `has_property()`).
     *
     * @param string $plan_id    Plan id ('manual' for the form).
     * @param string $applied_at When the run started (ISO 8601 UTC).
     */
    private function record_setup(string $plan_id, string $applied_at): void
    {
        $state = $this->storage->load_state();
        $state['applied_plan_id'] = $plan_id;
        $state['applied_at'] = $applied_at;
        $this->storage->save_state($state);
    }
    /**
     * Re-verify the stored token and check that the setup was confirmed for the site as it is now.
     *
     * @param string              $session_id Session id.
     * @param array<string,mixed> $record     Plan record.
     *
     * @return array<string,mixed>|AiPlatformResponse The plan, or the refusal.
     */
    private function decode_for_apply(string $session_id, array $record)
    {
        try {
            $plan = $this->plans->decode((string) $record['plan_token'], $session_id);
        } catch (InvalidAiPlanTokenException $exception) {
            $expired = (int) ($record['expires_at'] ?? 0) <= $this->now();
            return AiPlatformResponse::error(409, $expired ? self::ERROR_PLAN_EXPIRED : self::ERROR_PLAN_INVALID, $expired ? \__('The confirmed setup has expired. Please confirm again.', 'amelia-stay') : \__('The apply plan could not be verified.', 'amelia-stay'), array('reason' => $exception->getMessage()));
        }
        // A setup confirmed before the plugins of the site changed may hold steps this site does not have.
        if (($plan['plan'] ?? null) !== $this->site_info->platform_plan()) {
            return AiPlatformResponse::error(409, self::ERROR_PLAN_CHANGED, \__('The active plugins of this site changed after the setup was confirmed. Please review it and confirm again.', 'amelia-stay'));
        }
        return $plan;
    }
    /**
     * Send the stored receipt to the platform once (retried on later calls while it fails).
     *
     * @param string              $plan_id Plan id.
     * @param array<string,mixed> $record  Record with its receipt.
     *
     * @return array<string,mixed> The receipt.
     */
    private function report(string $plan_id, array $record): array
    {
        $receipt = (array) $record['receipt'];
        if (!empty($receipt['reported'])) {
            return $receipt;
        }
        $outcome = (string) $receipt['outcome'];
        $response = $this->caller->call(
            'POST',
            '/v1/sessions/' . $record['session_id'] . '/apply-result',
            array('plan_id' => $plan_id, 'idempotency_key' => (string) $record['idempotency_key'], 'outcome' => $outcome, 'created' => (object) self::counts($receipt), 'errors' => array_values((array) $receipt['errors']), 'applied_at' => (string) $receipt['applied_at']),
            // The body binds the report to the plan; the request key must differ per outcome, or the
            // platform replays the first report (failed) for the retry (applied).
            (string) $record['idempotency_key'] . '-' . $outcome,
            self::TIMEOUT_REPORT
        );
        if ($response->is_success()) {
            $this->mark_reported($plan_id, $receipt);
            $receipt['reported'] = \true;
        }
        return $receipt;
    }
    /**
     * Note on the stored receipt that it was reported, unless a later run replaced it meanwhile.
     *
     * Receipts are only written under the lock, so the stored one cannot change between the check
     * and the write. While another apply holds the lock nothing is written: the receipt stays
     * unreported and a later call sends it again with the same idempotency key.
     *
     * @param string              $plan_id Plan id.
     * @param array<string,mixed> $receipt The receipt as it was reported.
     */
    private function mark_reported(string $plan_id, array $receipt): void
    {
        if (!$this->lock->acquire(self::LOCK_STALE_SECONDS)) {
            return;
        }
        try {
            $this->plans->mark_reported($plan_id, $receipt);
        } finally {
            $this->lock->release();
        }
    }
    /**
     * Counts only: created per entity, updated as `<entity>_updated`.
     *
     * @param array<string,mixed> $receipt Receipt.
     *
     * @return array<string,int>
     */
    private static function counts(array $receipt): array
    {
        $counts = array_map('intval', (array) $receipt['created']);
        foreach ((array) ($receipt['updated'] ?? array()) as $entity => $count) {
            $counts[$entity . '_updated'] = (int) $count;
        }
        return $counts;
    }
    /**
     * The receipt as the browser sees it; with `plan_error` (code and message) when the plan of a
     * failed run can no longer run.
     *
     * @param array<string,mixed>     $receipt Receipt.
     * @param AiPlatformResponse|null $refusal Why the plan can no longer run.
     */
    private static function receipt_response(array $receipt, ?AiPlatformResponse $refusal = null): AiPlatformResponse
    {
        $body = \AmeliaStay\Application\AiSetup\Service\AiPlanRecords::receipt_body($receipt);
        if (null !== $refusal) {
            $body['plan_error'] = array('code' => $refusal->error_code(), 'message' => $refusal->error_message());
        }
        return new AiPlatformResponse(200, $body);
    }
    /**
     * No plan to apply: unknown, or no longer the current one.
     */
    private static function plan_not_found(): AiPlatformResponse
    {
        return AiPlatformResponse::error(404, self::ERROR_PLAN_NOT_FOUND, \__('Unknown apply plan. Please confirm again.', 'amelia-stay'));
    }
    /**
     * One setup per site.
     */
    private static function already_set_up(): AiPlatformResponse
    {
        return AiPlatformResponse::error(409, self::ERROR_ALREADY_SET_UP, \__('This site already has a property. Change it in Amelia Stay instead.', 'amelia-stay'));
    }
    /**
     * Current Unix time.
     */
    private function now(): int
    {
        return ($this->clock)();
    }
}
