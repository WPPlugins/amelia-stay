<?php

/**
 * Square settings of a property.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Payment\Settings;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\PaymentException;
use AmeliaStay\Infrastructure\Payment\Square\ApplePay\ApplePayDomains;
use AmeliaStay\Infrastructure\Payment\Square\Connect\SquareConnection;
use AmeliaStay\Infrastructure\Payment\Square\SquarePaymentConfiguration;
use AmeliaStay\Infrastructure\Payment\Square\Connect\SquareLocations;
use AmeliaStay\Infrastructure\Payment\Square\Connect\SquareMiddleware;
/**
 * Square is connected through the Amelia middleware (SquareConnectService); the settings
 * only switch it on and choose the location payments are taken for.
 *
 * Square charges only in the location's currency, so Square can be switched on only when
 * that currency is the property currency (bookings are charged in it, AMST-155).
 */
final class SquareGatewaySettings implements \AmeliaStay\Infrastructure\Payment\Settings\GatewaySettings
{
    /**
     * @var SquareLocations
     */
    private SquareLocations $locations;
    /**
     * @var SquareMiddleware
     */
    private SquareMiddleware $middleware;
    /**
     * @var ApplePayDomains|null
     */
    private ?ApplePayDomains $apple_pay = null;
    /**
     * Constructor.
     *
     * @param SquareLocations      $locations  The seller's locations.
     * @param SquareMiddleware     $middleware Middleware of each environment.
     * @param ApplePayDomains|null $apple_pay  Apple Pay domain registration.
     */
    public function __construct(SquareLocations $locations, SquareMiddleware $middleware, ?ApplePayDomains $apple_pay = null)
    {
        $this->locations = $locations;
        $this->middleware = $middleware;
        $this->apple_pay = $apple_pay;
    }
    /**
     * {@inheritDoc}
     *
     * @return list<string>
     */
    public function property_columns(): array
    {
        return SquarePaymentConfiguration::PROPERTY_COLUMNS;
    }
    /**
     * {@inheritDoc}
     */
    public function secret_field(): string
    {
        return 'access_token';
    }
    /**
     * {@inheritDoc}
     *
     * Square has no secret the admin types.
     *
     * @param array<string, mixed> $row Property row.
     */
    public function stored_secret(array $row): ?string
    {
        return null;
    }
    /**
     * {@inheritDoc}
     *
     * Accepts `enabled` and `location_id`.
     *
     * @param array<string, mixed> $input         Request body.
     * @param array<string, mixed> $row           Property row.
     * @param string|null          $stored_secret Unused.
     */
    public function validate(array $input, array $row, ?string $stored_secret): \AmeliaStay\Infrastructure\Payment\Settings\GatewaySettingsValidation
    {
        $fields = new \AmeliaStay\Infrastructure\Payment\Settings\GatewaySettingsInput($input);
        $enabled = $fields->boolean('enabled');
        $location = $fields->text('location_id');
        $connection = SquareConnection::from_row($row);
        $values = array();
        if (null !== $location) {
            $chosen = $this->location($fields, $connection, $location);
            if (null !== $chosen) {
                $values['location_id'] = $chosen['id'];
                $values['currency'] = $chosen['currency'];
            }
        }
        if (null !== $enabled && !$fields->rejected('location_id')) {
            $currency = $values['currency'] ?? (($nullsafeVariable1 = $connection) ? $nullsafeVariable1->currency : null);
            $message = self::enable_error($enabled, $connection, $currency, \strtolower((string) ($row['base_currency'] ?? '')));
            if (null === $message) {
                $values['enabled'] = $enabled;
            } else {
                $fields->reject('enabled', $message);
            }
        }
        return new \AmeliaStay\Infrastructure\Payment\Settings\GatewaySettingsValidation(array() === $fields->errors() ? $values : array(), $fields->errors());
    }
    /**
     * {@inheritDoc}
     *
     * @param array<string, mixed> $values Validated values.
     * @param array<string, mixed> $row    Property row.
     */
    public function columns(array $values, array $row): array
    {
        $columns = array();
        if (isset($values['location_id'], $values['currency'])) {
            $columns['square_location_id'] = $values['location_id'];
            $columns['square_currency'] = $values['currency'];
            // A connected seller takes payments whenever its location charges in the property currency.
            $columns['square_enabled'] = \strtolower((string) ($row['base_currency'] ?? '')) === $values['currency'] ? 1 : 0;
        }
        if (isset($values['enabled'])) {
            $columns['square_enabled'] = (int) $values['enabled'];
        }
        return $columns;
    }
    /**
     * {@inheritDoc}
     */
    public function disconnect_columns(): array
    {
        return array('square_enabled' => 0, 'square_test_mode' => null, 'square_merchant_id' => null, 'square_location_id' => null, 'square_currency' => null, 'square_access_token' => null, 'square_refresh_token' => null, 'square_token_expires_at' => null);
    }
    /**
     * {@inheritDoc}
     *
     * Nothing to do after a write.
     *
     * @param int                  $property_id     Property ID.
     * @param array<string, mixed> $row             Property row.
     * @param string|null          $previous_secret Unused.
     * @param string|null          $secret          Unused.
     */
    public function after_write(int $property_id, array $row, ?string $previous_secret, ?string $secret): array
    {
        return array();
    }
    /**
     * {@inheritDoc}
     *
     * @param array<string, mixed> $row    Property row.
     * @param string|null          $secret Unused.
     */
    public function payload(array $row, ?string $secret): array
    {
        $connection = SquareConnection::from_row($row);
        $mode = null;
        if (null !== $connection) {
            $mode = $connection->test_mode ? 'test' : 'live';
        }
        return array(
            'enabled' => 1 === (int) ($row['square_enabled'] ?? 0),
            'currency' => \strtolower((string) ($row['base_currency'] ?? '')),
            'connected' => null !== $connection,
            'mode' => $mode,
            'merchant_id' => ($nullsafeVariable2 = $connection) ? $nullsafeVariable2->merchant_id : null,
            'location_id' => ($nullsafeVariable3 = $connection) ? $nullsafeVariable3->location_id : null,
            'location_currency' => ($nullsafeVariable4 = $connection) ? $nullsafeVariable4->currency : null,
            // Read-only: whether production sellers can be connected on this installation.
            'live_available' => $this->middleware->live_available(),
            // Read-only: whether sandbox sellers can be connected (false on production builds).
            'sandbox_available' => $this->middleware->sandbox_available(),
            // Read-only: verified, pending, failed or unavailable; null when not registered yet.
            'apple_pay' => null === $connection ? null : (($nullsafeVariable5 = $this->apple_pay) ? $nullsafeVariable5->status($connection) : null),
        );
    }
    /**
     * The chosen location, when the seller can take payments there.
     *
     * @param GatewaySettingsInput  $fields     Input, to reject the field.
     * @param SquareConnection|null $connection Seller connection.
     * @param string                $id         Location ID.
     * @return array{id: string, name: string, currency: string}|null
     */
    private function location(\AmeliaStay\Infrastructure\Payment\Settings\GatewaySettingsInput $fields, ?SquareConnection $connection, string $id): ?array
    {
        if (null === $connection) {
            $fields->reject('location_id', \__('Connect a Square account before you choose a location.', 'amelia-stay'));
            return null;
        }
        try {
            $location = SquareLocations::find($this->locations->usable($connection), $id);
        } catch (PaymentException $exception) {
            $fields->reject('location_id', \__('Square locations could not be loaded. Try again in a minute.', 'amelia-stay'));
            return null;
        }
        if (null === $location) {
            $fields->reject('location_id', \__('Choose an active Square location that accepts card payments.', 'amelia-stay'));
        }
        return $location;
    }
    /**
     * Why Square cannot be switched on, or null when it can.
     *
     * @param bool                  $enabled    Requested state.
     * @param SquareConnection|null $connection Seller connection.
     * @param string|null           $currency   Lowercase currency of the location.
     * @param string                $property   Lowercase property currency.
     */
    private static function enable_error(bool $enabled, ?SquareConnection $connection, ?string $currency, string $property): ?string
    {
        if (!$enabled) {
            return null;
        }
        if (null === $connection) {
            return \__('Connect a Square account before you enable Square.', 'amelia-stay');
        }
        if (null === $currency || $currency !== $property) {
            return \__('Square charges in the currency of the location. Choose a location in the property currency.', 'amelia-stay');
        }
        return null;
    }
}
