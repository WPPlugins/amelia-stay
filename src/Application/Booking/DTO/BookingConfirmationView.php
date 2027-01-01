<?php

/**
 * Public booking confirmation without internal identities.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\DTO;

defined( 'ABSPATH' ) || exit;

/** Small immutable value groups keep the public contract explicit. */
final class BookingConfirmationView
{
    /**
     * @var array<string, string>
     * @readonly
     */
    public array $identity;
    /**
     * @var array<string, mixed>
     * @readonly
     */
    public array $names;
    /**
     * @var array<string, int|string>
     * @readonly
     */
    public array $stay;
    /**
     * @var array<string, mixed>
     * @readonly
     */
    public array $amounts;
    /**
     * @var array<string, string|null>
     * @readonly
     */
    public array $payment;
    /**
     * @var array<string, string|null>
     * @readonly
     */
    public array $policy;
    /**
     * @var array<string, mixed>|null
     * @readonly
     */
    public ?array $bank_transfer;
    /**
     * @var array<string, string|null>
     * @readonly
     */
    public array $timestamps;
    /**
     * @var array<int, array<string, mixed>>
     * @readonly
     */
    public array $extras = array();
    /**
     * Constructor.
     *
     * @param array<string,string>           $identity Public reference, booking status and currency.
     * @param array<string,mixed>            $names Live property, accommodation, rate and guest names.
     * @param array<string,int|string>       $stay Local stay dates and occupants.
     * @param array<string,mixed>            $amounts Minor-unit amounts and due date.
     * @param array<string,string|null>      $payment Guest payment outcome.
     * @param array<string,string|null>      $policy Shared email policy wording.
     * @param array<string,mixed>|null       $bank_transfer Pending transfer instructions.
     * @param array<string,string|null>      $timestamps Property-local instants.
     * @param array<int,array<string,mixed>> $extras Public booking lines.
     */
    public function __construct(array $identity, array $names, array $stay, array $amounts, array $payment, array $policy, ?array $bank_transfer, array $timestamps, array $extras = array())
    {
        $this->identity = $identity;
        $this->names = $names;
        $this->stay = $stay;
        $this->amounts = $amounts;
        $this->payment = $payment;
        $this->policy = $policy;
        $this->bank_transfer = $bank_transfer;
        $this->timestamps = $timestamps;
        $this->extras = $extras;
    }
    /**
     * Serialize exactly the public contract.
     *
     * @return array<string,mixed>
     */
    public function to_array(): array
    {
        return array('booking_number' => $this->identity['booking_number'], 'status' => $this->identity['status'], 'property' => $this->names['property'], 'accommodation_type' => $this->names['accommodation_type'], 'rate_plan' => $this->names['rate_plan'], 'stay' => $this->stay, 'guest' => $this->names['guest'], 'currency' => $this->identity['currency'], 'extras' => $this->extras, 'amounts' => $this->amounts, 'payment' => $this->payment, 'policy' => $this->policy, 'bank_transfer' => $this->bank_transfer, 'booked_at' => $this->timestamps['booked_at'], 'confirmed_at' => $this->timestamps['confirmed_at']);
    }
}
