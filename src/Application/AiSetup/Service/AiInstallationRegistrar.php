<?php

/**
 * AI platform installation registration.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\AiSetup\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\AiSetup\AiSetupProduct;
use AmeliaStay\Domain\AiSetup\Port\AiPlatformGatewayInterface;
use AmeliaStay\Domain\AiSetup\Port\AiSetupStorageInterface;
use AmeliaStay\Domain\AiSetup\Port\AiSiteInfoInterface;
use AmeliaStay\Domain\AiSetup\ValueObject\AiCredential;
use AmeliaStay\Domain\AiSetup\ValueObject\AiPlatformResponse;
use Closure;
/**
 * The installation's identity on the platform (ADR-002): challenge → pending nonce stored →
 * verify → credential stored; token rotation after a day; re-registration when the credential is
 * gone, expired, revoked, the site was cloned to another origin, or the plan id changed.
 *
 * The token and the plan signing secret never leave this class except as the bearer header of an
 * outbound call; nothing it returns carries them.
 */
final class AiInstallationRegistrar
{
    /**
     * @var AiPlatformGatewayInterface
     * @readonly
     */
    private AiPlatformGatewayInterface $gateway;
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
    /** Platform tokens live 7 days; rotate on any write once a token is older than a day. */
    private const TOKEN_TTL_SECONDS = 604800;
    private const ROTATE_AFTER_SECONDS = 86400;
    /** Silent re-registration at most once a day (the platform caps registrations per domain). */
    private const REREGISTER_COOLDOWN_SECONDS = 86400;
    private const CHALLENGE_FALLBACK_TTL_SECONDS = 600;
    private const TIMEOUT_VERIFY = 20;
    /**
     * Clock returning Unix time.
     *
     * @var Closure(): int
     */
    private Closure $clock;
    /**
     * Constructor.
     *
     * @param AiPlatformGatewayInterface $gateway   Platform gateway.
     * @param AiSetupStorageInterface    $storage   State storage.
     * @param AiSiteInfoInterface        $site_info Site facts.
     * @param Closure|null               $clock     Returns the current Unix time.
     */
    public function __construct(AiPlatformGatewayInterface $gateway, AiSetupStorageInterface $storage, AiSiteInfoInterface $site_info, ?Closure $clock = null)
    {
        $this->gateway = $gateway;
        $this->storage = $storage;
        $this->site_info = $site_info;
        $this->clock = $clock ?? static fn(): int => time();
    }
    /**
     * Register with the consent already recorded in `$state`.
     *
     * @param array<string,mixed> $state State with consent recorded.
     */
    public function register(array $state): AiPlatformResponse
    {
        $origin = $this->origin();
        $state = $this->with_identity($state);
        $challenge = $this->gateway->request('POST', '/v1/installations/challenge', $this->challenge_body($state, $origin));
        $nonce = $challenge->body()['nonce'] ?? null;
        if (!$challenge->is_success() || !is_string($nonce) || strlen($nonce) < 32) {
            $this->storage->save_state($state);
            return $challenge->is_success() ? AiPlatformResponse::error(502, 'CHALLENGE_FAILED', 'The AI service returned an invalid challenge.') : $challenge;
        }
        // Stored before verify: the platform fetches the document in a separate request.
        $expires_at = strtotime((string) ($challenge->body()['expires_at'] ?? ''));
        $state['pending_challenge'] = array('nonce' => $nonce, 'installation_id' => (string) $state['installation_id'], 'expires_at' => \false !== $expires_at ? $expires_at : $this->now() + self::CHALLENGE_FALLBACK_TTL_SECONDS);
        $this->storage->save_state($state);
        return $this->verify($state, $nonce, $origin);
    }
    /**
     * Register again (credential gone, expired, revoked or cloned), at most once a day.
     *
     * @param array<string,mixed> $state           Current state.
     * @param bool                $ignore_cooldown Skip the daily cap (a plan change cannot loop).
     */
    public function reregister(array $state, bool $ignore_cooldown = \false): AiPlatformResponse
    {
        if (empty($state['consent'])) {
            return AiPlatformResponse::error(403, AiSetupProduct::ERROR_CONSENT_REQUIRED, 'AI setup has not been enabled on this site.');
        }
        $last = (int) ($state['last_reregister_at'] ?? 0);
        if (!$ignore_cooldown && $last > 0 && $this->now() - $last < self::REREGISTER_COOLDOWN_SECONDS) {
            return AiPlatformResponse::error(503, AiSetupProduct::ERROR_REAUTH_LIMIT, 'The AI service needs to reconnect this site. Please try again later.');
        }
        $state['last_reregister_at'] = $this->now();
        return $this->register($state);
    }
    /**
     * The platform takes the plan only from a verified challenge, so a site whose plan id changed
     * registers again to report it. On failure the current (still valid) credential is kept.
     *
     * @param array<string,mixed> $state      Current state.
     * @param AiCredential        $credential Current credential.
     */
    public function reregister_for_plan(array $state, AiCredential $credential): AiCredential
    {
        if (!$this->reregister($state, \true)->is_success()) {
            return $credential;
        }
        return $this->stored_credential() ?? $credential;
    }
    /**
     * Rotate an ageing token. Best effort: on failure the current credential keeps being used.
     *
     * @param AiCredential $credential Current credential.
     */
    public function rotate_if_due(AiCredential $credential): AiCredential
    {
        $issued_at = $credential->expires_at() - self::TOKEN_TTL_SECONDS;
        if ($this->now() - $issued_at < self::ROTATE_AFTER_SECONDS) {
            return $credential;
        }
        $response = $this->gateway->request('POST', '/v1/installations/rotate', null, $credential);
        $rotated = $response->is_success() ? AiCredential::from_platform($response->body()['credential'] ?? null) : null;
        if (null !== $rotated) {
            // The plan signing secret survives rotation; keep it if the response omits it.
            $rotated = $rotated->with_secret_from($credential);
            $state = $this->storage->load_state();
            $state['credential'] = $rotated->to_array();
            $this->storage->save_state($state);
            return $rotated;
        }
        $stored = $this->stored_credential();
        return null !== $stored && !$stored->is_expired($this->now()) ? $stored : $credential;
    }
    /**
     * Forget the credential (the platform revoked the installation).
     */
    public function clear_credential(): void
    {
        $state = $this->storage->load_state();
        $state['credential'] = null;
        $this->storage->save_state($state);
    }
    /**
     * The stored credential, if any.
     */
    public function stored_credential(): ?AiCredential
    {
        $credential = $this->storage->load_state()['credential'] ?? null;
        return AiCredential::from_array(is_array($credential) ? $credential : null);
    }
    /**
     * A copied database on another origin must not reuse the original installation identity.
     *
     * @param array<string,mixed> $state Current state.
     */
    public function is_cloned_site(array $state): bool
    {
        return !empty($state['site_origin']) && $state['site_origin'] !== $this->origin();
    }
    /**
     * Also true for a site registered before the reported plan id was recorded, so it reports it once.
     *
     * @param array<string,mixed> $state Current state.
     */
    public function is_plan_changed(array $state): bool
    {
        return ($state['registered_plan'] ?? null) !== $this->site_info->platform_plan();
    }
    /**
     * Verify the challenge and store the credential.
     *
     * @param array<string,mixed> $state  State with the pending challenge.
     * @param string              $nonce  Challenge nonce.
     * @param string              $origin Site origin.
     */
    private function verify(array $state, string $nonce, string $origin): AiPlatformResponse
    {
        $installation_id = (string) $state['installation_id'];
        $verify = $this->gateway->request('POST', '/v1/installations/verify', array('installation_id' => $installation_id, 'nonce' => $nonce), null, null, self::TIMEOUT_VERIFY);
        $state['pending_challenge'] = null;
        $credential = $verify->is_success() ? AiCredential::from_platform($verify->body()['credential'] ?? null) : null;
        if (null === $credential) {
            $this->storage->save_state($state);
            return $verify->is_success() ? AiPlatformResponse::error(502, 'CHALLENGE_FAILED', 'The AI service returned no credential.') : $verify;
        }
        $plan = $verify->body()['plan'] ?? null;
        $plan = is_string($plan) ? $plan : AiSetupProduct::DEFAULT_PLAN;
        $state['credential'] = $credential->to_array();
        $state['site_origin'] = $origin;
        $state['plan'] = $plan;
        $state['registered_plan'] = $this->site_info->platform_plan();
        $state['verified_at'] = AiSetupProduct::iso($this->now());
        $this->storage->save_state($state);
        // Deliberately not the verify body: that one carries the token.
        return new AiPlatformResponse(200, array('registered' => \true, 'installation_id' => $installation_id));
    }
    /**
     * State with an installation id that belongs to this origin.
     *
     * @param array<string,mixed> $state Current state.
     *
     * @return array<string,mixed>
     */
    private function with_identity(array $state): array
    {
        if (empty($state['installation_id']) || $this->is_cloned_site($state)) {
            $state['installation_id'] = \wp_generate_uuid4();
            $state['credential'] = null;
            $state['plan'] = null;
            $state['verified_at'] = null;
        }
        return $state;
    }
    /**
     * The challenge request.
     *
     * @param array<string,mixed> $state  State with identity and consent.
     * @param string              $origin Site origin.
     *
     * @return array<string,mixed>
     */
    private function challenge_body(array $state, string $origin): array
    {
        $consent = is_array($state['consent'] ?? null) ? $state['consent'] : array();
        return array(
            'product' => AiSetupProduct::PRODUCT,
            'product_version' => substr($this->site_info->product_version(), 0, 32),
            'installation_id' => (string) $state['installation_id'],
            'site_origin' => $origin,
            'environment' => $this->environment($origin),
            'consent' => array('terms_version' => (string) ($consent['terms_version'] ?? AiSetupProduct::TERMS_VERSION), 'accepted_at' => (string) ($consent['accepted_at'] ?? AiSetupProduct::iso($this->now()))),
            // The platform applies this plan when the challenge verifies.
            'plan' => $this->site_info->platform_plan(),
        );
    }
    /**
     * Installation environment: a plain http site is a local one (a local platform fetches it, a
     * deployed one registers it without the fetch).
     *
     * @param string $origin Site origin.
     */
    private function environment(string $origin): string
    {
        if (strncmp($origin, 'http://', strlen('http://')) === 0) {
            return 'local';
        }
        $environment = $this->site_info->environment();
        return in_array($environment, array('production', 'staging', 'local'), \true) ? $environment : 'production';
    }
    /**
     * Site origin without a trailing slash.
     */
    private function origin(): string
    {
        return rtrim($this->site_info->site_origin(), '/');
    }
    /**
     * Current Unix time.
     */
    private function now(): int
    {
        return ($this->clock)();
    }
}
