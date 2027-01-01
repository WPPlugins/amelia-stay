<?php

/**
 * Authenticated calls to the AI platform.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\AiSetup\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\AiSetup\AiSetupProduct;
use AmeliaStay\Domain\AiSetup\Port\AiPlatformGatewayInterface;
use AmeliaStay\Domain\AiSetup\Port\AiSetupStorageInterface;
use AmeliaStay\Domain\AiSetup\ValueObject\AiCredential;
use AmeliaStay\Domain\AiSetup\ValueObject\AiPlatformResponse;
use Closure;
/**
 * Calls the platform with the installation credential and keeps it alive: write calls rotate an
 * ageing token, re-register an expired, revoked or cloned one, report a changed plan id, and retry
 * once when the platform rejects the credential. Read calls never write.
 */
final class AiPlatformCaller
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
     * @var AiInstallationRegistrar
     * @readonly
     */
    private \AmeliaStay\Application\AiSetup\Service\AiInstallationRegistrar $registrar;
    /**
     * Clock returning Unix time.
     *
     * @var Closure(): int
     */
    private Closure $clock;
    /**
     * Constructor.
     *
     * @param AiPlatformGatewayInterface $gateway    Platform gateway.
     * @param AiSetupStorageInterface    $storage    State storage.
     * @param AiInstallationRegistrar    $registrar  Registration lifecycle.
     * @param Closure|null               $clock      Returns the current Unix time.
     */
    public function __construct(AiPlatformGatewayInterface $gateway, AiSetupStorageInterface $storage, \AmeliaStay\Application\AiSetup\Service\AiInstallationRegistrar $registrar, ?Closure $clock = null)
    {
        $this->gateway = $gateway;
        $this->storage = $storage;
        $this->registrar = $registrar;
        $this->clock = $clock ?? static fn(): int => time();
    }
    /**
     * A call with the credential lifecycle, made from a write request (any method: a GET made
     * while handling a POST may rotate or re-register too).
     *
     * @param string                          $method          HTTP method.
     * @param string                          $path            Platform path.
     * @param array<string,mixed>|object|null $body            JSON body.
     * @param string|null                     $idempotency_key Idempotency key.
     * @param int                             $timeout         Seconds.
     */
    public function call(string $method, string $path, $body, ?string $idempotency_key, int $timeout): AiPlatformResponse
    {
        $state = $this->storage->load_state();
        if (!self::has_consent($state)) {
            return self::consent_required();
        }
        $credential = $this->usable_credential($state);
        if (!$credential instanceof AiCredential) {
            return $credential;
        }
        $response = $this->gateway->request($method, $path, $body, $credential, $idempotency_key, $timeout);
        if (!in_array($response->error_code(), AiSetupProduct::REAUTH_ERRORS, \true)) {
            if ('INSTALLATION_REVOKED' === $response->error_code()) {
                $this->registrar->clear_credential();
            }
            return $response;
        }
        $retry = $this->credential_after_rejection($credential, $response);
        return $retry instanceof AiCredential ? $this->gateway->request($method, $path, $body, $retry, $idempotency_key, $timeout) : $retry;
    }
    /**
     * A read call: no rotation, no re-registration, no writes (GET requests carry no nonce).
     *
     * @param string $path Platform path.
     */
    public function get(string $path): AiPlatformResponse
    {
        if (!self::has_consent($this->storage->load_state())) {
            return self::consent_required();
        }
        $credential = $this->registrar->stored_credential();
        if (null === $credential) {
            return AiPlatformResponse::error(401, AiSetupProduct::ERROR_NOT_CONNECTED, \__('AI setup is not connected.', 'amelia-stay'));
        }
        return $this->gateway->request('GET', $path, null, $credential);
    }
    /**
     * Whether consent stands. Declining after an earlier consent withdraws it: nothing is sent,
     * read or write, until it is given again.
     *
     * @param array<string,mixed> $state Current state.
     */
    private static function has_consent(array $state): bool
    {
        return !empty($state['consent']) && empty($state['consent_declined_at']);
    }
    /**
     * The refusal of a call made without consent.
     */
    private static function consent_required(): AiPlatformResponse
    {
        return AiPlatformResponse::error(403, AiSetupProduct::ERROR_CONSENT_REQUIRED, \__('AI setup has not been enabled on this site.', 'amelia-stay'));
    }
    /**
     * A credential to call with, or the response that stops the call.
     *
     * @param array<string,mixed> $state Current state.
     * @return \AmeliaStay\Domain\AiSetup\ValueObject\AiCredential|\AmeliaStay\Domain\AiSetup\ValueObject\AiPlatformResponse
     */
    private function usable_credential(array $state)
    {
        $credential = $this->registrar->stored_credential();
        if (null === $credential || $credential->is_expired($this->now()) || $this->registrar->is_cloned_site($state)) {
            $registration = $this->registrar->reregister($state);
            if (!$registration->is_success()) {
                return $registration;
            }
            return $this->registrar->stored_credential() ?? AiPlatformResponse::error(401, AiSetupProduct::ERROR_NOT_CONNECTED, \__('AI setup is not connected.', 'amelia-stay'));
        }
        if ($this->registrar->is_plan_changed($state)) {
            $credential = $this->registrar->reregister_for_plan($state, $credential);
        }
        return $this->registrar->rotate_if_due($credential);
    }
    /**
     * After the platform rejected the credential: another request may already have rotated it;
     * otherwise register again. Returns the credential to retry with, or the response to return.
     *
     * @param AiCredential       $rejected Credential the platform rejected.
     * @param AiPlatformResponse $response The rejection.
     * @return \AmeliaStay\Domain\AiSetup\ValueObject\AiCredential|\AmeliaStay\Domain\AiSetup\ValueObject\AiPlatformResponse
     */
    private function credential_after_rejection(AiCredential $rejected, AiPlatformResponse $response)
    {
        $stored = $this->registrar->stored_credential();
        if (null !== $stored && $stored->token() !== $rejected->token() && !$stored->is_expired($this->now())) {
            return $stored;
        }
        $registration = $this->registrar->reregister($this->storage->load_state());
        if (!$registration->is_success()) {
            return AiSetupProduct::ERROR_REAUTH_LIMIT === $registration->error_code() ? $registration : $response;
        }
        return $this->registrar->stored_credential() ?? $response;
    }
    /**
     * Current Unix time.
     */
    private function now(): int
    {
        return ($this->clock)();
    }
}
