<?php

/**
 * Source, currency, and optional notes for a manual admin booking.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\Command;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Booking\ValueObject\BookingSource;
/**
 * Non-stay fields attached to an admin booking command.
 */
final class AdminBookingMetaSection
{
    /**
     * @var BookingSource
     */
    public BookingSource $source;
    /**
     * @var string
     */
    public string $currency;
    /**
     * @var string|null
     */
    public ?string $special_requests = null;
    /**
     * @var string|null
     */
    public ?string $admin_notes = null;
    /**
     * @var string|null
     */
    public ?string $payment_method = null;
    /**
     * Constructor.
     *
     * @param BookingSource $source            manual|phone.
     * @param string        $currency          ISO 4217 code (property base).
     * @param string|null   $special_requests  Guest-facing notes.
     * @param string|null   $admin_notes       Internal notes.
     * @param string|null   $payment_method    bank_transfer|unpaid; bank_transfer opens an expected transfer in the payment ledger.
     */
    public function __construct(BookingSource $source, string $currency, ?string $special_requests = null, ?string $admin_notes = null, ?string $payment_method = null)
    {
        $this->source = $source;
        $this->currency = $currency;
        $this->special_requests = $special_requests;
        $this->admin_notes = $admin_notes;
        $this->payment_method = $payment_method;
    }
}
