<?php

/**
 * Welcome AI setup.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\AiSetup\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\AiSetup\AiSetupProduct;
use AmeliaStay\Domain\AiSetup\Port\AiSetupStorageInterface;
use AmeliaStay\Domain\AiSetup\Port\AiSiteInfoInterface;
use AmeliaStay\Domain\AiSetup\ValueObject\AiCredential;
use AmeliaStay\Domain\AiSetup\ValueObject\AiPlatformResponse;
use Closure;
use stdClass;
/**
 * Welcome AI Setup (on the Melograno AI Platform): consent, registration, the status the
 * welcome page needs, the public verification document, and the server-side proxy for the chat.
 * Port of Amelia's `AiSetupApplicationService` (amelia-plugin, fix/welcome-ai-retest).
 */
final class AiSetupApplicationService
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
     * @var AiEligibilityChecker
     * @readonly
     */
    private \AmeliaStay\Application\AiSetup\Service\AiEligibilityChecker $eligibility;
    /**
     * @var AiInstallationRegistrar
     * @readonly
     */
    private \AmeliaStay\Application\AiSetup\Service\AiInstallationRegistrar $registrar;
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
     * @var AiConfirmedPlanGuard
     * @readonly
     */
    private \AmeliaStay\Application\AiSetup\Service\AiConfirmedPlanGuard $guard;
    /**
     * @var AiSessionStarter
     * @readonly
     */
    private \AmeliaStay\Application\AiSetup\Service\AiSessionStarter $starter;
    public const OPERATION_GET = 'get';
    public const OPERATION_MESSAGES = 'messages';
    public const OPERATION_REVIEW = 'review';
    public const OPERATION_CONFIRM = 'confirm';
    public const OPERATION_REOPEN = 'reopen';
    public const SESSION_ID_PATTERN = '/^sess_[A-Za-z0-9_-]{8,64}$/';
    private const IDEMPOTENCY_KEY_PATTERN = '/^[A-Za-z0-9_-]{8,128}$/';
    private const TIMEOUT_DEFAULT = 15;
    private const TIMEOUT_MESSAGES = 45;
    /** Request keys the browser may send per operation; everything else is dropped. */
    private const ALLOWED_PAYLOAD_KEYS = array(self::OPERATION_MESSAGES => array('context_version', 'message', 'action'), self::OPERATION_CONFIRM => array('context_version', 'snapshot_hash'));
    /**
     * Clock returning Unix time.
     *
     * @var Closure(): int
     */
    private Closure $clock;
    /**
     * Constructor.
     *
     * @param AiSetupStorageInterface $storage     State storage.
     * @param AiSiteInfoInterface     $site_info   Site facts.
     * @param AiEligibilityChecker    $eligibility Eligibility.
     * @param AiInstallationRegistrar $registrar   Registration lifecycle.
     * @param AiPlatformCaller        $caller      Authenticated calls.
     * @param AiSessionContextBuilder $context     Session context.
     * @param AiConfirmedPlanGuard    $guard       Confirmed plan changes under the apply lock.
     * @param AiSessionStarter        $starter     Opens or resumes the session.
     * @param Closure|null            $clock       Returns the current Unix time.
     */
    public function __construct(AiSetupStorageInterface $storage, AiSiteInfoInterface $site_info, \AmeliaStay\Application\AiSetup\Service\AiEligibilityChecker $eligibility, \AmeliaStay\Application\AiSetup\Service\AiInstallationRegistrar $registrar, \AmeliaStay\Application\AiSetup\Service\AiPlatformCaller $caller, \AmeliaStay\Application\AiSetup\Service\AiSessionContextBuilder $context, \AmeliaStay\Application\AiSetup\Service\AiConfirmedPlanGuard $guard, \AmeliaStay\Application\AiSetup\Service\AiSessionStarter $starter, ?Closure $clock = null)
    {
        $this->storage = $storage;
        $this->site_info = $site_info;
        $this->eligibility = $eligibility;
        $this->registrar = $registrar;
        $this->caller = $caller;
        $this->context = $context;
        $this->guard = $guard;
        $this->starter = $starter;
        $this->clock = $clock ?? static fn(): int => time();
    }
    /**
     * What the welcome page needs to decide whether to offer the AI setup. Before consent it never
     * contacts the platform, and it never rotates or re-registers.
     *
     * @return array<string,mixed>
     */
    public function status(): array
    {
        $state = $this->storage->load_state();
        $credential = $this->registrar->stored_credential();
        $ineligible = $this->eligibility->reason();
        $declined = !empty($state['consent_declined_at']);
        $registered = null !== $credential;
        $needs_reauth = $registered && $this->needs_reauth($credential, $state);
        $status = array('available' => null === $ineligible && !$declined, 'reason' => $ineligible ?? ($declined ? 'consent_declined' : null), 'eligible' => null === $ineligible, 'registered' => $registered, 'needsReauth' => $needs_reauth, 'consentGiven' => !empty($state['consent']), 'consentDeclined' => $declined, 'termsVersion' => AiSetupProduct::TERMS_VERSION, 'hasProperty' => $this->site_info->has_property(), 'applied' => !empty($state['applied_plan_id']));
        if ($status['available'] && $registered && !$needs_reauth) {
            $status = $this->with_capability($status);
        }
        return $status;
    }
    /**
     * Record the user's consent and register this installation.
     *
     * @param mixed $terms_version The consent text version the user agreed to.
     */
    public function register($terms_version): AiPlatformResponse
    {
        if (AiSetupProduct::TERMS_VERSION !== $terms_version) {
            return AiPlatformResponse::error(400, AiSetupProduct::ERROR_CONSENT_REQUIRED, 'Consent to the current AI terms is required.', array('terms_version' => AiSetupProduct::TERMS_VERSION));
        }
        $reason = $this->eligibility->reason();
        if (null !== $reason) {
            return AiPlatformResponse::error(400, AiSetupProduct::ERROR_NOT_ELIGIBLE, 'This site cannot be connected to the AI service.', array('reason' => $reason));
        }
        $state = $this->storage->load_state();
        $state['consent'] = array('terms_version' => AiSetupProduct::TERMS_VERSION, 'accepted_at' => AiSetupProduct::iso($this->now()), 'user_id' => $this->site_info->current_user_id());
        $state['consent_declined_at'] = null;
        $this->storage->save_state($state);
        return $this->registrar->register($state);
    }
    /**
     * "Set up manually instead" on the consent screen: the welcome page stops offering AI.
     */
    public function decline_consent(): void
    {
        $state = $this->storage->load_state();
        $state['consent_declined_at'] = AiSetupProduct::iso($this->now());
        $this->storage->save_state($state);
    }
    /**
     * The document the platform fetches from the public verify route, or null when the nonce is not
     * this site's own pending, unexpired challenge. Never echoes an arbitrary nonce: that would let
     * anyone register this installation id for this origin.
     *
     * @param mixed $nonce Raw query parameter.
     *
     * @return array<string,string>|null
     */
    public function verification_document($nonce): ?array
    {
        $pending = $this->storage->load_state()['pending_challenge'] ?? null;
        if (!is_string($nonce) || '' === $nonce || !is_array($pending) || empty($pending['nonce']) || empty($pending['installation_id']) || (int) ($pending['expires_at'] ?? 0) <= $this->now() || !hash_equals((string) $pending['nonce'], $nonce)) {
            return null;
        }
        return array('nonce' => (string) $pending['nonce'], 'installation_id' => (string) $pending['installation_id']);
    }
    /**
     * Open (or resume) a setup session. The context is built here; of the browser only its time
     * zone is taken, validated, as a suggestion for a site that has none of its own. A confirmed
     * setup the plugin still holds comes back with its plan (see {@see AiSessionStarter}).
     *
     * @param bool        $resume           Resume an open session.
     * @param string|null $idempotency_key  Idempotency key.
     * @param string|null $visitor_timezone Time zone the admin's browser reports.
     */
    public function create_session(bool $resume, ?string $idempotency_key = null, ?string $visitor_timezone = null): AiPlatformResponse
    {
        return \AmeliaStay\Application\AiSetup\Service\AiSessionView::of($this->starter->start($resume, $this->valid_idempotency_key($idempotency_key), $visitor_timezone));
    }
    /**
     * Forward one chat call for an existing session.
     *
     * @param string        $operation       One of the OPERATION_* constants.
     * @param mixed         $session_id      Raw route argument.
     * @param stdClass|null $payload         Decoded JSON body (objects keep `{}` intact).
     * @param string|null   $idempotency_key Idempotency key.
     */
    public function forward(string $operation, $session_id, ?stdClass $payload = null, ?string $idempotency_key = null): AiPlatformResponse
    {
        if (!is_string($session_id) || 1 !== preg_match(self::SESSION_ID_PATTERN, $session_id)) {
            return AiPlatformResponse::error(400, 'BAD_REQUEST', 'Invalid session id.');
        }
        $path = '/v1/sessions/' . $session_id;
        $key = $this->valid_idempotency_key($idempotency_key);
        switch ($operation) {
            case self::OPERATION_GET:
                return \AmeliaStay\Application\AiSetup\Service\AiSessionView::of($this->caller->get($path));
            case self::OPERATION_MESSAGES:
                return \AmeliaStay\Application\AiSetup\Service\AiSessionView::of($this->message($session_id, $path, $payload, $key));
            case self::OPERATION_REVIEW:
                return \AmeliaStay\Application\AiSetup\Service\AiSessionView::of($this->caller->call('POST', $path . '/review', null, null, self::TIMEOUT_DEFAULT));
            case self::OPERATION_CONFIRM:
                return $this->confirm($path, $payload, $key);
            case self::OPERATION_REOPEN:
                return $this->guard->reopen($session_id);
            default:
                return AiPlatformResponse::error(400, 'BAD_REQUEST', 'Unknown operation.');
        }
    }
    /**
     * A message changes the draft: the plan confirmed from it is dropped before the message is
     * forwarded (refused while it is being applied, or once it was). If the message then fails,
     * the platform still has the confirmed draft and confirming again brings the plan back.
     *
     * @param string        $session_id Session id.
     * @param string        $path       Session path.
     * @param stdClass|null $payload    Body.
     * @param string|null   $key        Idempotency key.
     */
    private function message(string $session_id, string $path, ?stdClass $payload, ?string $key): AiPlatformResponse
    {
        return $this->guard->drop_for_edit($session_id) ?? $this->caller->call('POST', $path . '/messages', $this->message_body($payload), $key, self::TIMEOUT_MESSAGES);
    }
    /**
     * Confirm and keep the verified plan as the current one.
     *
     * @param string        $path    Session path.
     * @param stdClass|null $payload Body.
     * @param string|null   $key     Idempotency key.
     */
    private function confirm(string $path, ?stdClass $payload, ?string $key): AiPlatformResponse
    {
        $body = self::filter_payload($payload, self::ALLOWED_PAYLOAD_KEYS[self::OPERATION_CONFIRM]);
        $response = $this->caller->call('POST', $path . '/confirm', $body, $key, self::TIMEOUT_DEFAULT);
        return $response->is_success() ? $this->guard->keep($response) : $response;
    }
    /**
     * A message body with the admin's locale.
     *
     * @param stdClass|null $payload Body.
     */
    private function message_body(?stdClass $payload): stdClass
    {
        $body = self::filter_payload($payload, self::ALLOWED_PAYLOAD_KEYS[self::OPERATION_MESSAGES]);
        $locale = $this->context->bcp47_locale();
        if (null !== $locale) {
            $body->locale = $locale;
        }
        return $body;
    }
    /**
     * Whether the stored credential can no longer be used as is (expired, or the site was cloned).
     *
     * @param AiCredential        $credential Stored credential.
     * @param array<string,mixed> $state      Current state.
     */
    private function needs_reauth(AiCredential $credential, array $state): bool
    {
        return $credential->is_expired($this->now()) || $this->registrar->is_cloned_site($state);
    }
    /**
     * Status with the platform's capability answer.
     *
     * @param array<string,mixed> $status Status so far.
     *
     * @return array<string,mixed>
     */
    private function with_capability(array $status): array
    {
        $response = $this->caller->get('/v1/capabilities?feature=' . AiSetupProduct::FEATURE);
        if (!$response->is_success()) {
            $reauth = in_array($response->error_code(), AiSetupProduct::REAUTH_ERRORS, \true);
            $status['needsReauth'] = $reauth;
            $status['available'] = $reauth;
            $status['reason'] = $reauth ? null : strtolower((string) $response->error_code());
            return $status;
        }
        // `??` also yields null when `features` is not an object.
        $feature = $response->body()['features'][AiSetupProduct::FEATURE] ?? null;
        if (!is_array($feature) || empty($feature['available'])) {
            $status['available'] = \false;
            $status['reason'] = is_array($feature) && !empty($feature['reason']) ? (string) $feature['reason'] : 'unavailable';
        }
        return $status;
    }
    /**
     * Keep only allowed keys.
     *
     * @param stdClass|null $payload      Body.
     * @param string[]      $allowed_keys Keys.
     */
    private static function filter_payload(?stdClass $payload, array $allowed_keys): stdClass
    {
        $filtered = new stdClass();
        foreach ($allowed_keys as $key) {
            if (null !== $payload && property_exists($payload, $key)) {
                $filtered->{$key} = $payload->{$key};
            }
        }
        return $filtered;
    }
    /**
     * A well-formed idempotency key, or null.
     *
     * @param string|null $key Raw header.
     */
    private function valid_idempotency_key(?string $key): ?string
    {
        return null !== $key && 1 === preg_match(self::IDEMPOTENCY_KEY_PATTERN, $key) ? $key : null;
    }
    /**
     * Current Unix time.
     */
    private function now(): int
    {
        return ($this->clock)();
    }
}
