<?php

/**
 * Payment methods a guest may choose for a property.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Payment;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Payment\Service\PaymentGatewayRegistry;
use AmeliaStay\Infrastructure\Container\ContainerFactory;
use AmeliaStay\Domain\Shared\ValueObject\CurrencyCode;
/**
 * Builds the public payment configuration of a property: its currency and what each
 * enabled gateway's browser SDK needs. Shared by `GET /public/payment-config`
 * and the server-rendered guest checkout, so both offer the same methods.
 *
 * Each online method carries `min_amount_cents`, the smallest amount its gateway charges in
 * the property currency, in plugin hundredths (GatewayMinimumAmounts); bank transfer has none.
 * A gateway is listed under the same condition as the confirm route takes it: its options for the
 * property are not null (AMST-400 T1). A gateway with its own pay page carries nothing else.
 * Gateways whose browser SDK takes the amount from the page, such as Square, also carry
 * `amount_decimals` and `amount_multiple` (GatewayAmountUnits) so the page computes the same
 * gateway integer as the server: round_half_up( hundredths × 10^(amount_decimals − 2) / amount_multiple ) × amount_multiple.
 *
 * Nothing secret leaves here: no access token, refresh token, signing secret or
 * bank account details (those are given only with a booking, AMST-160).
 */
class PublicPaymentConfig
{
    /**
     * @var object|null
     */
    private ?object $apple_pay = null;
    /**
     * @var PaymentGatewayRegistry|null
     */
    private ?PaymentGatewayRegistry $gateways = null;
    /**
     * Constructor.
     *
     * @param object|null                 $apple_pay Apple Pay domain registration of Square sellers.
     * @param PaymentGatewayRegistry|null $gateways  Registered gateway contributions.
     */
    public function __construct(?object $apple_pay = null, ?PaymentGatewayRegistry $gateways = null)
    {
        $this->apple_pay = $apple_pay;
        $this->gateways = $gateways;
        $this->gateways ??= ContainerFactory::get_container()->get(PaymentGatewayRegistry::class);
    }
    /**
     * Currency and enabled payment methods of a property.
     *
     * @param int $property_id Property ID.
     * @return array{currency: string, methods: list<array<string, mixed>>}|null Null when the property does not exist or is deleted.
     */
    public function for_property(int $property_id): ?array
    {
        global $wpdb;
        $row = \AmeliaStay\Infrastructure\Payment\PropertyGatewayRow::active($wpdb, $property_id, $this->gateways->property_columns());
        if (null === $row) {
            return null;
        }
        return array('currency' => \strtolower((string) ($row['base_currency'] ?? '')), 'methods' => $this->methods($row));
    }
    /**
     * Enabled methods in display order.
     *
     * @param array<string, mixed> $row Property columns.
     * @return list<array<string, mixed>>
     */
    private function methods(array $row): array
    {
        $enabled = \AmeliaStay\Infrastructure\Payment\PropertyPaymentMethods::from_row($row, $this->gateways);
        // Bookings of a property without a currency are taken in the default one (BookingCurrencyResolver).
        $currency = \trim((string) ($row['base_currency'] ?? ''));
        $currency = '' === $currency ? CurrencyCode::DEFAULT_CURRENCY : $currency;
        $methods = array();
        foreach ($this->gateways->all() as $descriptor) {
            $options = $enabled->get($descriptor->id());
            if (null !== $options && null !== $descriptor->checkout->public_config) {
                $config = ($descriptor->checkout->public_config)(new \AmeliaStay\Infrastructure\Payment\GatewayPublicConfigContext($row, $options, $descriptor->amount_policy($currency), $this->apple_pay));
                if (array() !== $config) {
                    $methods[] = $config;
                }
            }
        }
        if (null !== $enabled->bank_transfer) {
            $methods[] = \AmeliaStay\Infrastructure\Payment\BankTransferPaymentMethod::public_config($enabled->bank_transfer);
        }
        return $methods;
    }
}
