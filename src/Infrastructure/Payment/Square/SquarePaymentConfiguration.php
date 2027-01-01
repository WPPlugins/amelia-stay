<?php

/**
 * Square checkout property and public configuration.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Payment\Square;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\Command\SquareBookingOptions;
use AmeliaStay\Domain\Payment\ValueObject\GatewayAmountPolicy;
use AmeliaStay\Infrastructure\Payment\Square\ApplePay\ApplePayDomains;
use AmeliaStay\Infrastructure\Payment\Square\Connect\SquareConnection;
/** Square-specific decoding isolated from optional gateway contributions. */
final class SquarePaymentConfiguration
{
    /**
     * Property columns Square stores its switch, seller and location in.
     */
    public const PROPERTY_COLUMNS = array('square_enabled', 'square_test_mode', 'square_merchant_id', 'square_access_token', 'square_refresh_token', 'square_token_expires_at', 'square_location_id', 'square_currency');
    /**
     * Decode enabled Square options from stored property columns.
     *
     * @param array<string,mixed> $row Property row.
     */
    public static function options(array $row): ?SquareBookingOptions
    {
        $currency = strtolower((string) ($row['base_currency'] ?? ''));
        $connection = SquareConnection::from_row($row);
        if (1 !== (int) ($row['square_enabled'] ?? 0) || null === $connection || null === $connection->location_id || '' === $currency || $connection->currency !== $currency) {
            return null;
        }
        return new SquareBookingOptions($currency, $connection->credentials());
    }
    /**
     * Public Square configuration; never contains a credential.
     *
     * @param SquareBookingOptions $options Enabled options.
     * @param GatewayAmountPolicy  $policy Currency rules.
     * @param ApplePayDomains|null $apple_pay Apple Pay status.
     * @return array<string,mixed>
     */
    public static function public_config(SquareBookingOptions $options, GatewayAmountPolicy $policy, ?ApplePayDomains $apple_pay): array
    {
        $square = SquareConnection::from_credentials($options->credentials);
        if (null === $square) {
            return array();
        }
        // What the Square Web Payments SDK needs to show the card form; the token it returns goes with the booking.
        return array(
            'method' => 'square',
            'min_amount_cents' => $policy->minimum ?? 1,
            'amount_decimals' => $policy->decimals,
            'amount_multiple' => $policy->multiple,
            'application_id' => \AmeliaStay\Infrastructure\Payment\Square\SquareApplication::id($square->test_mode),
            'location_id' => $square->location_id,
            'environment' => $square->test_mode ? 'sandbox' : 'production',
            // Square and Apple verified this domain for the seller; the form may show Apple Pay.
            'apple_pay' => ApplePayDomains::VERIFIED === (($nullsafeVariable1 = $apple_pay) ? $nullsafeVariable1->status($square) : null),
        );
    }
}
