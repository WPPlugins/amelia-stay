<?php

/**
 * Connects and disconnects a property's Square seller through the Amelia middleware.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Payment\Square\Connect;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\PaymentException;
use AmeliaStay\Infrastructure\Payment\Connect\ConnectEndpoint;
use AmeliaStay\Infrastructure\Payment\Connect\ConnectAdministration;
use AmeliaStay\Infrastructure\Payment\Connect\ConnectOutcome;
use AmeliaStay\Infrastructure\Payment\Connect\HandoffSignature;
use AmeliaStay\Infrastructure\Payment\Connect\HandoffStore;
use AmeliaStay\Infrastructure\Payment\Settings\GatewaySettingsRepository;
use AmeliaStay\Infrastructure\Payment\Settings\SquareGatewaySettings;
use AmeliaStay\Infrastructure\Payment\Square\ApplePay\ApplePayDomains;
use AmeliaStay\Infrastructure\WP\Access\Capabilities;
use AmeliaStay\Infrastructure\Payment\Square\SquarePaymentConfiguration;
use AmeliaStayVendor\Psr\Log\LoggerInterface;
/**
 * Square OAuth through the shared Amelia middleware.
 *
 * The admin's browser opens the middleware with this site's
 * admin-ajax URL and a one-time handoff ID, and the middleware POSTs the seller's tokens
 * back, signed together with that URL and ID. The tokens arrive encrypted by the middleware
 * and also in plain text; only the encrypted ones are stored, the plain access token is
 * used once to list the seller's locations and is cached like a decrypted one.
 *
 * Square revokes every token the app holds for a seller at once, so a seller is revoked
 * only when no other property of this site uses it in the same environment.
 */
final class SquareConnectService implements ConnectAdministration
{
    /**
     * @var SquareMiddleware
     */
    private \AmeliaStay\Infrastructure\Payment\Square\Connect\SquareMiddleware $middleware;
    /**
     * @var HandoffStore
     */
    private HandoffStore $handoffs;
    /**
     * @var HandoffSignature
     */
    private HandoffSignature $signature;
    /**
     * @var SquareTokens
     */
    private \AmeliaStay\Infrastructure\Payment\Square\Connect\SquareTokens $tokens;
    /**
     * @var SquareLocations
     */
    private \AmeliaStay\Infrastructure\Payment\Square\Connect\SquareLocations $locations;
    /**
     * @var GatewaySettingsRepository
     */
    private GatewaySettingsRepository $repository;
    /**
     * @var SquareGatewaySettings
     */
    private SquareGatewaySettings $settings;
    /**
     * @var LoggerInterface
     */
    private LoggerInterface $logger;
    /**
     * @var ApplePayDomains|null
     */
    private ?ApplePayDomains $apple_pay = null;
    /**
     * Provider name at the middleware.
     */
    public const PROVIDER = 'square';
    /**
     * Call the middleware delivers the Square tokens to; part of the signed string.
     */
    public const CALL = '/square/token';
    /**
     * Constructor.
     *
     * @param SquareMiddleware          $middleware Middleware of each environment.
     * @param HandoffStore              $handoffs   One-time handoff IDs.
     * @param HandoffSignature          $signature  Verifies the middleware's signature.
     * @param SquareTokens              $tokens     Access tokens of connected sellers.
     * @param SquareLocations           $locations  The seller's locations.
     * @param GatewaySettingsRepository $repository Gateway columns of a property.
     * @param SquareGatewaySettings     $settings   Square settings contract.
     * @param LoggerInterface           $logger     Logger; never receives a token.
     * @param ApplePayDomains|null      $apple_pay  Registers this site's domain for Apple Pay.
     */
    public function __construct(\AmeliaStay\Infrastructure\Payment\Square\Connect\SquareMiddleware $middleware, HandoffStore $handoffs, HandoffSignature $signature, \AmeliaStay\Infrastructure\Payment\Square\Connect\SquareTokens $tokens, \AmeliaStay\Infrastructure\Payment\Square\Connect\SquareLocations $locations, GatewaySettingsRepository $repository, SquareGatewaySettings $settings, LoggerInterface $logger, ?ApplePayDomains $apple_pay = null)
    {
        $this->middleware = $middleware;
        $this->handoffs = $handoffs;
        $this->signature = $signature;
        $this->tokens = $tokens;
        $this->locations = $locations;
        $this->repository = $repository;
        $this->settings = $settings;
        $this->logger = $logger;
        $this->apple_pay = $apple_pay;
    }
    /**
     * URL the admin's browser opens to connect a Square seller to the property.
     *
     * @param int  $property_id Property ID.
     * @param bool $test_mode   Connect a sandbox seller.
     * @param int  $user_id     User who starts the flow.
     *
     * @throws PaymentException When the property does not exist, the environment is not available, a live seller would be connected without HTTPS or the middleware cannot be reached.
     */
    public function start_url(int $property_id, bool $test_mode, int $user_id): string
    {
        if (null === $this->repository->find($property_id, SquarePaymentConfiguration::PROPERTY_COLUMNS)) {
            throw new PaymentException(\esc_html__('Property not found.', 'amelia-stay'), 'ameliastay_property_not_found', 404);
        }
        if (!$test_mode) {
            $this->middleware->assert_live_connect();
        }
        // Throws ameliastay_square_sandbox_unavailable (422) on a build without a sandbox middleware.
        $site_client = $this->middleware->client($test_mode)->site();
        // The middleware connects Square only for a site it knows, so a cached registration is not trusted here.
        $site = $site_client->credentials(\true);
        if (null === $site) {
            throw new PaymentException(\esc_html__('Square cannot be connected right now. Try again in a minute.', 'amelia-stay'), 'ameliastay_square_connect_unavailable', 503);
        }
        return $site_client->url() . 'oauth/' . self::PROVIDER . '/start?' . \http_build_query(array('product' => ConnectEndpoint::PRODUCT, 'admin_ajax_url' => ConnectEndpoint::admin_ajax_url(), 'handoff' => $this->handoffs->issue(self::PROVIDER, $property_id, $user_id, $test_mode), 'site' => $site['id']));
    }
    /**
     * {@inheritDoc}
     *
     * @param string $token     Delivered token JSON.
     * @param string $handoff   Handoff ID.
     * @param string $signature Base64 signature.
     */
    public function complete(string $token, string $handoff, string $signature): ConnectOutcome
    {
        if (!$this->signature->verify(self::CALL, ConnectEndpoint::admin_ajax_url(), $handoff, $token, $signature)) {
            return ConnectOutcome::failed(self::PROVIDER, null, 'invalid');
        }
        $context = $this->handoffs->take(self::PROVIDER, $handoff);
        if (null === $context) {
            return ConnectOutcome::failed(self::PROVIDER, null, 'expired');
        }
        $property_id = $context['property_id'];
        $row = $this->repository->find($property_id, SquarePaymentConfiguration::PROPERTY_COLUMNS);
        // The callback is unauthenticated: the user who started the flow must still manage settings.
        if (null === $row || !\user_can($context['user_id'], Capabilities::MANAGE_SETTINGS)) {
            return ConnectOutcome::failed(self::PROVIDER, $property_id, 'forbidden');
        }
        $handed = self::parse_token($token, $property_id, $context['test_mode']);
        if (null === $handed) {
            return ConnectOutcome::failed(self::PROVIDER, $property_id, 'invalid');
        }
        $this->tokens->remember($handed['connection'], $handed['access_token']);
        return $this->store($property_id, $row, $handed['connection']);
    }
    /**
     * {@inheritDoc}
     *
     * @param string $handoff Handoff ID.
     * @param string $error   Error code sent by the middleware.
     */
    public function cancel(string $handoff, string $error): ConnectOutcome
    {
        $context = $this->handoffs->take(self::PROVIDER, $handoff);
        return ConnectOutcome::failed(self::PROVIDER, $context['property_id'] ?? null, '' === $error ? 'access_denied' : $error);
    }
    /**
     * Locations of the property's seller that can take card payments.
     *
     * @param int $property_id Property ID.
     * @return list<array{id: string, name: string, currency: string}>|null Null when the property does not exist.
     *
     * @throws PaymentException When no seller is connected or Square cannot be reached.
     */
    public function locations(int $property_id): ?array
    {
        $row = $this->repository->find($property_id, SquarePaymentConfiguration::PROPERTY_COLUMNS);
        if (null === $row) {
            return null;
        }
        $connection = \AmeliaStay\Infrastructure\Payment\Square\Connect\SquareConnection::from_row($row);
        if (null === $connection) {
            throw new PaymentException(\esc_html__('Connect a Square account first.', 'amelia-stay'), 'ameliastay_square_not_connected', 409);
        }
        return $this->locations->usable($connection);
    }
    /**
     * Disconnect the property's Square seller and switch Square off.
     *
     * @param int $property_id Property ID.
     * @return string|null SquareTokens::DISCONNECTED, NOT_BOUND or FAILED; null when the property does not exist.
     *
     * @throws PaymentException When the database rejected the write.
     */
    public function disconnect(int $property_id): ?string
    {
        $row = $this->repository->find($property_id, SquarePaymentConfiguration::PROPERTY_COLUMNS);
        if (null === $row) {
            return null;
        }
        $connection = \AmeliaStay\Infrastructure\Payment\Square\Connect\SquareConnection::from_row($row);
        $result = null === $connection ? \AmeliaStay\Infrastructure\Payment\Square\Connect\SquareTokens::DISCONNECTED : $this->release($connection);
        // The middleware could not be reached; keep the connection so the admin can retry.
        if (\AmeliaStay\Infrastructure\Payment\Square\Connect\SquareTokens::FAILED === $result) {
            return $result;
        }
        if (!$this->repository->update($property_id, $this->settings->disconnect_columns())) {
            throw new PaymentException(\esc_html__('Failed to save payment settings.', 'amelia-stay'), 'ameliastay_payment_settings_save_failed', 500);
        }
        return $result;
    }
    /**
     * Store a handed-off connection with a location on the property.
     *
     * @param int                  $property_id Property ID.
     * @param array<string, mixed> $row         Gateway columns before the write.
     * @param SquareConnection     $connection  Handed-off connection.
     */
    private function store(int $property_id, array $row, \AmeliaStay\Infrastructure\Payment\Square\Connect\SquareConnection $connection): ConnectOutcome
    {
        $previous = \AmeliaStay\Infrastructure\Payment\Square\Connect\SquareConnection::from_row($row);
        try {
            $locations = $this->locations->usable($connection);
        } catch (PaymentException $exception) {
            $this->logger->warning('SquareConnectService: the seller\'s locations could not be read.', array('property_id' => $property_id, 'error' => $exception->getMessage()));
            $this->release_unless_kept($connection, $previous);
            return ConnectOutcome::failed(self::PROVIDER, $property_id, 'connection_failed');
        }
        $location = self::choose_location($locations, $previous, $connection, \strtolower((string) ($row['base_currency'] ?? '')));
        if (null === $location) {
            $this->release_unless_kept($connection, $previous);
            return ConnectOutcome::failed(self::PROVIDER, $property_id, 'no_location');
        }
        $columns = $connection->columns() + array(
            'square_location_id' => $location['id'],
            'square_currency' => $location['currency'],
            // Square charges only in the location's currency; a property in another currency connects but stays off.
            'square_enabled' => \strtolower((string) ($row['base_currency'] ?? '')) === $location['currency'] ? 1 : 0,
        );
        if (!$this->repository->update($property_id, $columns)) {
            $this->release_unless_kept($connection, $previous);
            return ConnectOutcome::failed(self::PROVIDER, $property_id, 'save_failed');
        }
        if (null !== $previous && !self::same_seller($previous, $connection)) {
            $this->release($previous);
        }
        // The seller is connected either way; a refused domain is reported in the settings.
        ($nullsafeVariable1 = $this->apple_pay) ? $nullsafeVariable1->register_quietly($connection) : null;
        return ConnectOutcome::connected(self::PROVIDER, $property_id);
    }
    /**
     * Location to take payments for: the one the property used with this seller, else the
     * first in the property currency, else the first.
     *
     * @param list<array{id: string, name: string, currency: string}> $locations  Usable locations.
     * @param SquareConnection|null                                   $previous   Connection the property had.
     * @param SquareConnection                                        $connection New connection.
     * @param string                                                  $currency   Property currency.
     * @return array{id: string, name: string, currency: string}|null
     */
    private static function choose_location(array $locations, ?\AmeliaStay\Infrastructure\Payment\Square\Connect\SquareConnection $previous, \AmeliaStay\Infrastructure\Payment\Square\Connect\SquareConnection $connection, string $currency): ?array
    {
        if (null !== $previous && null !== $previous->location_id && self::same_seller($previous, $connection)) {
            $kept = \AmeliaStay\Infrastructure\Payment\Square\Connect\SquareLocations::find($locations, $previous->location_id);
            if (null !== $kept) {
                return $kept;
            }
        }
        foreach ($locations as $location) {
            if ($location['currency'] === $currency) {
                return $location;
            }
        }
        return $locations[0] ?? null;
    }
    /**
     * Release a connection that was not stored, unless the property still uses the same seller.
     *
     * Revoking it would also revoke the tokens the property already holds.
     *
     * @param SquareConnection      $connection Connection that was not stored.
     * @param SquareConnection|null $kept       Connection the property keeps.
     */
    private function release_unless_kept(\AmeliaStay\Infrastructure\Payment\Square\Connect\SquareConnection $connection, ?\AmeliaStay\Infrastructure\Payment\Square\Connect\SquareConnection $kept): void
    {
        if (null === $kept || !self::same_seller($kept, $connection)) {
            $this->release($connection);
        }
    }
    /**
     * Revoke a seller unless another property of this site still uses it.
     *
     * @param SquareConnection $connection Connection.
     * @return string SquareTokens::DISCONNECTED, NOT_BOUND or FAILED.
     */
    private function release(\AmeliaStay\Infrastructure\Payment\Square\Connect\SquareConnection $connection): string
    {
        if ($this->repository->other_property_uses_square_merchant($connection->property_id, $connection->merchant_id, $connection->test_mode)) {
            $this->tokens->forget($connection);
            return \AmeliaStay\Infrastructure\Payment\Square\Connect\SquareTokens::DISCONNECTED;
        }
        return $this->tokens->revoke($connection);
    }
    /**
     * Whether two connections are the same seller in the same environment.
     *
     * @param SquareConnection $first  Connection.
     * @param SquareConnection $second Connection.
     */
    private static function same_seller(\AmeliaStay\Infrastructure\Payment\Square\Connect\SquareConnection $first, \AmeliaStay\Infrastructure\Payment\Square\Connect\SquareConnection $second): bool
    {
        return $first->merchant_id === $second->merchant_id && $first->test_mode === $second->test_mode;
    }
    /**
     * Connection and plain access token carried by a handed-off token.
     *
     * @param string $token       Token JSON from the middleware.
     * @param int    $property_id Property the flow was for.
     * @param bool   $test_mode   Environment the flow was started in.
     * @return array{connection: SquareConnection, access_token: string}|null Null when the token is malformed.
     */
    private static function parse_token(string $token, int $property_id, bool $test_mode): ?array
    {
        $data = \json_decode($token, \true);
        if (!\is_array($data)) {
            return null;
        }
        foreach (array('access_token', 'refresh_token', 'decrypted_access_token', 'merchant_id') as $field) {
            if (!\is_string($data[$field] ?? null) || '' === $data[$field]) {
                return null;
            }
        }
        if (!\AmeliaStay\Infrastructure\Payment\Square\Connect\SquareConnection::is_handoff($data['merchant_id'], $data['expires_at'] ?? null)) {
            return null;
        }
        return array('connection' => new \AmeliaStay\Infrastructure\Payment\Square\Connect\SquareConnection($property_id, $data['merchant_id'], $data['access_token'], $data['refresh_token'], \AmeliaStay\Infrastructure\Payment\Square\Connect\SquareConnection::expiry($data['expires_at'] ?? null), $test_mode), 'access_token' => $data['decrypted_access_token']);
    }
}
