<?php

/**
 * Changes to the current confirmed plan, under the apply lock.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\AiSetup\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\AiSetup\Port\AiApplyLockInterface;
use AmeliaStay\Domain\AiSetup\ValueObject\AiPlatformResponse;
/**
 * The current plan is only made, replaced or dropped while the apply lock is held, the same lock
 * an apply holds from its "is this the current plan" check until its receipt is stored. So a plan
 * dropped here is never applied afterwards, and a plan being applied is never dropped meanwhile:
 * the drop is refused (`APPLY_IN_PROGRESS`) and nothing is forwarded.
 */
final class AiConfirmedPlanGuard
{
    /**
     * @var AiConfirmedPlanStore
     * @readonly
     */
    private \AmeliaStay\Application\AiSetup\Service\AiConfirmedPlanStore $plans;
    /**
     * @var AiApplyLockInterface
     * @readonly
     */
    private AiApplyLockInterface $lock;
    /**
     * @var AiConfirmedPlanMessages
     * @readonly
     */
    private \AmeliaStay\Application\AiSetup\Service\AiConfirmedPlanMessages $messages;
    /**
     * Constructor.
     *
     * @param AiConfirmedPlanStore    $plans    Confirmed plans.
     * @param AiApplyLockInterface    $lock     One apply at a time.
     * @param AiConfirmedPlanMessages $messages The refusals, translated.
     */
    public function __construct(\AmeliaStay\Application\AiSetup\Service\AiConfirmedPlanStore $plans, AiApplyLockInterface $lock, \AmeliaStay\Application\AiSetup\Service\AiConfirmedPlanMessages $messages)
    {
        $this->plans = $plans;
        $this->lock = $lock;
        $this->messages = $messages;
    }
    /**
     * Keep a confirm response as the current plan.
     *
     * @param AiPlatformResponse $confirmed Successful confirm response.
     */
    public function keep(AiPlatformResponse $confirmed): AiPlatformResponse
    {
        if (!$this->lock->acquire(\AmeliaStay\Application\AiSetup\Service\AiPlanApplyService::LOCK_STALE_SECONDS)) {
            return $this->in_progress();
        }
        try {
            return $this->plans->store_confirmed($confirmed);
        } finally {
            $this->lock->release();
        }
    }
    /**
     * "Start over": whatever plan is current is dropped. Refused while an apply runs, also when no
     * plan is current: the apply may be of the session that is about to be abandoned.
     *
     * @return AiPlatformResponse|null The refusal, or null when nothing (more) is current.
     */
    public function drop_all(): ?AiPlatformResponse
    {
        return $this->drop(null, \false);
    }
    /**
     * The platform no longer stands behind this session's plan (session gone, closed, or confirmed
     * with another plan): it is dropped.
     *
     * @param string $session_id Session id.
     *
     * @return AiPlatformResponse|null The refusal, or null when nothing (more) is current.
     */
    public function drop_stale(string $session_id): ?AiPlatformResponse
    {
        return $this->is_for($session_id) ? $this->drop($session_id, \false) : null;
    }
    /**
     * The draft of this session is about to change (a message, "Change something"): its plan is
     * dropped first. Refused once the plan was applied: an applied setup is not edited here.
     *
     * @param string $session_id Session id.
     *
     * @return AiPlatformResponse|null The refusal, or null when nothing (more) is current.
     */
    public function drop_for_edit(string $session_id): ?AiPlatformResponse
    {
        return $this->is_for($session_id) ? $this->drop($session_id, \true) : null;
    }
    /**
     * "Change something" on the confirmed setup: its plan is dropped here (nothing is sent to the
     * platform), so the review, the cards and the chat can change the draft again.
     *
     * @param string $session_id Session id.
     */
    public function reopen(string $session_id): AiPlatformResponse
    {
        return $this->drop_for_edit($session_id) ?? new AiPlatformResponse(200, array('session_id' => $session_id, 'reopened' => \true));
    }
    /**
     * Whether the current plan is of this session.
     *
     * @param string $session_id Session id.
     */
    private function is_for(string $session_id): bool
    {
        return ($this->plans->current()['session_id'] ?? null) === $session_id;
    }
    /**
     * Drop the current plan under the lock.
     *
     * @param string|null $session_id     Session the plan must be of, or null for whichever.
     * @param bool        $unless_applied Refuse when the plan was applied.
     */
    private function drop(?string $session_id, bool $unless_applied): ?AiPlatformResponse
    {
        if (!$this->lock->acquire(\AmeliaStay\Application\AiSetup\Service\AiPlanApplyService::LOCK_STALE_SECONDS)) {
            return $this->in_progress();
        }
        try {
            if ($unless_applied && $this->is_applied($session_id)) {
                return AiPlatformResponse::error(409, \AmeliaStay\Application\AiSetup\Service\AiPlanApplyService::ERROR_ALREADY_SET_UP, $this->messages->already_set_up);
            }
            $this->plans->revoke($session_id);
            return null;
        } finally {
            $this->lock->release();
        }
    }
    /**
     * Whether the current plan (of this session) carries a receipt that is not `failed`.
     *
     * @param string|null $session_id Session id.
     */
    private function is_applied(?string $session_id): bool
    {
        $current = $this->plans->current();
        return null !== $current && (null === $session_id || $current['session_id'] === $session_id) && null !== $current['record'] && \AmeliaStay\Application\AiSetup\Service\AiPlanRecords::is_settled($current['record']);
    }
    /**
     * Another apply holds the lock.
     */
    private function in_progress(): AiPlatformResponse
    {
        return AiPlatformResponse::error(409, \AmeliaStay\Application\AiSetup\Service\AiPlanApplyService::ERROR_APPLY_IN_PROGRESS, $this->messages->apply_in_progress);
    }
}
