<?php

/**
 * Payment at booking answer of the admin Payments settings.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest\Payment;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Finance\Repository\CancellationPolicyRepositoryInterface;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use AmeliaStay\Infrastructure\Payment\PropertyPaymentMethods;
use AmeliaStay\Application\Payment\Service\PaymentGatewayRegistry;
/**
 * The methods a new checkout of the property offers and whether an in-use booking policy takes payment.
 *
 * Uses the same definition of enabled as the checkout, so a property counts as taking online
 * payments whichever gateway is its only online method (AMST-400).
 */
final class PaymentAtBookingReader
{
    /**
     * @var CancellationPolicyRepositoryInterface
     * @readonly
     */
    private CancellationPolicyRepositoryInterface $policies;
    /**
     * @var PaymentGatewayRegistry|null
     * @readonly
     */
    private ?PaymentGatewayRegistry $gateways = null;
    /**
     * Constructor.
     *
     * @param CancellationPolicyRepositoryInterface $policies    Booking policy reads.
     * @param PaymentGatewayRegistry|null           $gateways    Registered contributions.
     */
    public function __construct(CancellationPolicyRepositoryInterface $policies, ?PaymentGatewayRegistry $gateways = null)
    {
        $this->policies = $policies;
        $this->gateways = $gateways;
    }
    /**
     * Read the answer, or null when the property does not exist.
     *
     * @param object $wpdb        Database connection.
     * @param int    $property_id Property scope.
     *
     * @return array{enabled_methods: list<string>, policy_takes_payment_at_booking: bool}|null
     */
    public function read(object $wpdb, int $property_id): ?array
    {
        $methods = PropertyPaymentMethods::for_property($wpdb, $property_id, $this->gateways);
        if (null === $methods) {
            return null;
        }
        return array('enabled_methods' => \array_values($methods->names()), 'policy_takes_payment_at_booking' => $this->policies->has_policy_in_use_with_deposit(new EntityId($property_id)));
    }
}
