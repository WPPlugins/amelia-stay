<?php

/**
 * Payment methods available for a new booking.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\Command;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Payment\ValueObject\BankTransferSettings;
/** Enabled methods with complete property credentials or bank details. */
final class EnabledPaymentMethods
{
    /**
     * @var array<string, object>
     * @readonly
     */
    private array $online = array();
    /**
     * @var BankTransferSettings|null
     * @readonly
     */
    public ?BankTransferSettings $bank_transfer = null;
    /**
     * Constructor.
     *
     * @param array<string,object>      $online        Options of the enabled online gateways by gateway id, in display order.
     * @param BankTransferSettings|null $bank_transfer Bank transfer settings when the checkout offers it.
     */
    public function __construct(array $online = array(), ?BankTransferSettings $bank_transfer = null)
    {
        $this->online = $online;
        $this->bank_transfer = $bank_transfer;
    }
    /**
     * Enabled method names in public display order.
     *
     * @return list<string>
     */
    public function names(): array
    {
        $names = array_keys($this->all_online());
        if (null !== $this->bank_transfer) {
            $names[] = 'bank_transfer';
        }
        return $names;
    }
    /**
     * Whether the requested method is enabled.
     *
     * @param string $method Method name.
     */
    public function has(string $method): bool
    {
        return \in_array($method, $this->names(), \true);
    }
    /**
     * Online options in descriptor registration order.
     *
     * @return array<string,object>
     */
    public function all_online(): array
    {
        return $this->online;
    }
    /**
     * Options of the selected online gateway.
     *
     * @param string $gateway Gateway identity.
     */
    public function get(string $gateway): ?object
    {
        return $this->all_online()[$gateway] ?? null;
    }
}
