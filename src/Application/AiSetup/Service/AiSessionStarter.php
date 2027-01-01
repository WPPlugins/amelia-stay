<?php

/**
 * Opens or resumes the welcome AI setup session.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\AiSetup\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\AiSetup\AiSetupProduct;
use AmeliaStay\Domain\AiSetup\ValueObject\AiPlatformResponse;
/**
 * Opens or resumes a setup session, bringing back a confirmed setup the plugin still holds.
 *
 * With a current plan, resuming asks the platform for that plan's session (GET) instead of
 * `POST /v1/sessions`: a platform that does not resume confirmed sessions abandons one on that
 * POST, and the confirmed setup would be lost. Confirmed (or failed to apply), the session comes
 * back with the plan as the page showed it. Gone or no longer confirmed, the plan is dropped and a
 * session is opened as usual. Any other failure is returned as it is, never followed by the POST.
 * The GET runs with the same credential lifecycle as the POST: this is a write request.
 */
final class AiSessionStarter
{
    /**
     * @var AiPlatformCaller
     * @readonly
     */
    private \AmeliaStay\Application\AiSetup\Service\AiPlatformCaller $caller;
    /**
     * @var AiSessionContextBuilder
     * @readonly
     */
    private \AmeliaStay\Application\AiSetup\Service\AiSessionContextBuilder $context;
    /**
     * @var AiConfirmedPlanStore
     * @readonly
     */
    private \AmeliaStay\Application\AiSetup\Service\AiConfirmedPlanStore $plans;
    /**
     * @var AiConfirmedPlanGuard
     * @readonly
     */
    private \AmeliaStay\Application\AiSetup\Service\AiConfirmedPlanGuard $guard;
    private const TIMEOUT = 15;
    /** Session statuses a current plan still belongs to. */
    private const PLAN_STATUSES = array('confirmed', 'apply_failed');
    /** Errors of the GET that say the session is over. */
    private const GONE_ERRORS = array('NOT_FOUND', 'SESSION_EXPIRED');
    /**
     * Constructor.
     *
     * @param AiPlatformCaller        $caller  Authenticated calls.
     * @param AiSessionContextBuilder $context Session context.
     * @param AiConfirmedPlanStore    $plans   Confirmed plans.
     * @param AiConfirmedPlanGuard    $guard   Plan changes under the apply lock.
     */
    public function __construct(\AmeliaStay\Application\AiSetup\Service\AiPlatformCaller $caller, \AmeliaStay\Application\AiSetup\Service\AiSessionContextBuilder $context, \AmeliaStay\Application\AiSetup\Service\AiConfirmedPlanStore $plans, \AmeliaStay\Application\AiSetup\Service\AiConfirmedPlanGuard $guard)
    {
        $this->caller = $caller;
        $this->context = $context;
        $this->plans = $plans;
        $this->guard = $guard;
    }
    /**
     * Open (or resume) a setup session.
     *
     * @param bool        $resume           Resume an open session; false starts over.
     * @param string|null $idempotency_key  Idempotency key (already validated).
     * @param string|null $visitor_timezone Time zone the admin's browser reports.
     */
    public function start(bool $resume, ?string $idempotency_key, ?string $visitor_timezone): AiPlatformResponse
    {
        if (!$resume) {
            return $this->guard->drop_all() ?? $this->open(\false, $idempotency_key, $visitor_timezone);
        }
        $current = $this->plans->current();
        if (null === $current) {
            return $this->open(\true, $idempotency_key, $visitor_timezone);
        }
        // With the credential lifecycle (rotation, re-registration, one retry on a rejected token):
        // an expired or rejected credential must not keep the confirmed setup out of reach.
        $response = $this->caller->call('GET', '/v1/sessions/' . $current['session_id'], null, null, self::TIMEOUT);
        if (!$response->is_success()) {
            return in_array($response->error_code(), self::GONE_ERRORS, \true) ? $this->drop_and_open($current['session_id'], $idempotency_key, $visitor_timezone) : $response;
        }
        $view = $response->body();
        $status = is_string($view['status'] ?? null) ? $view['status'] : '';
        if (($view['session_id'] ?? null) !== $current['session_id'] || !in_array($status, self::PLAN_STATUSES, \true)) {
            return $this->drop_and_open($current['session_id'], $idempotency_key, $visitor_timezone);
        }
        $view['resumed'] = \true;
        if (self::platform_holds_another_plan($view, $current['plan_id'])) {
            // The platform no longer stands behind the plan held here: the page reviews and confirms again.
            return $this->guard->drop_stale($current['session_id']) ?? new AiPlatformResponse(200, $view);
        }
        return new AiPlatformResponse(200, $this->with_plan($view, $current, $status));
    }
    /**
     * A platform that names the plan a confirmed session is confirmed with (`apply_plan_id`) names
     * another one than the plan held here. A platform without the field says nothing either way.
     *
     * @param array<string,mixed> $view    Session view.
     * @param string              $plan_id Plan held here.
     */
    private static function platform_holds_another_plan(array $view, string $plan_id): bool
    {
        return 'confirmed' === $view['status'] && array_key_exists('apply_plan_id', $view) && $view['apply_plan_id'] !== $plan_id;
    }
    /**
     * The session view with the plan as the page shows it, and its receipt when it has one.
     *
     * @param array<string,mixed>                                                                                         $view    Session view.
     * @param array{session_id:string,plan_id:string,snapshot_hash:string,expires_at:int,record:array<string,mixed>|null} $current Current plan.
     * @param string                                                                                                      $status  Session status.
     *
     * @return array<string,mixed>
     */
    private function with_plan(array $view, array $current, string $status): array
    {
        $view['confirmation'] = $this->plans->confirmation($current, $status);
        $receipt = $current['record']['receipt'] ?? null;
        if (is_array($receipt)) {
            $view['receipt'] = \AmeliaStay\Application\AiSetup\Service\AiPlanRecords::receipt_body($receipt);
        }
        return $view;
    }
    /**
     * Drop the plan of a session that is over, then open a session as usual.
     *
     * @param string      $session_id       Session of the plan.
     * @param string|null $idempotency_key  Idempotency key.
     * @param string|null $visitor_timezone Browser time zone.
     */
    private function drop_and_open(string $session_id, ?string $idempotency_key, ?string $visitor_timezone): AiPlatformResponse
    {
        return $this->guard->drop_stale($session_id) ?? $this->open(\true, $idempotency_key, $visitor_timezone);
    }
    /**
     * `POST /v1/sessions`.
     *
     * @param bool        $resume           Resume an open session.
     * @param string|null $idempotency_key  Idempotency key.
     * @param string|null $visitor_timezone Browser time zone.
     */
    private function open(bool $resume, ?string $idempotency_key, ?string $visitor_timezone): AiPlatformResponse
    {
        return $this->caller->call('POST', '/v1/sessions', array('agent_id' => AiSetupProduct::AGENT_ID, 'feature' => AiSetupProduct::FEATURE, 'context' => $this->context->build($visitor_timezone), 'resume' => $resume), $idempotency_key, self::TIMEOUT);
    }
}
