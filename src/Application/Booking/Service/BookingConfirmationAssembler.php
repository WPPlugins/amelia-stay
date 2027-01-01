<?php

/**
 * Assemble guest-only booking data from existing read models.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Extras\ValueObject\BookingExtraLines;
use AmeliaStay\Application\Booking\DTO\BookingCouponFields;
use AmeliaStay\Application\Booking\DTO\BookingLosDiscountFields;
use AmeliaStay\Application\Booking\DTO\BookingConfirmationView;
use AmeliaStay\Application\Payment\Service\BankTransferInstructionsService;
use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Domain\Property\Repository\PropertyRepositoryInterface;
use AmeliaStay\Domain\AccommodationType\Repository\AccommodationTypeRepositoryInterface;
use AmeliaStay\Domain\RatePlan\Repository\RatePlanRepositoryInterface;
use AmeliaStay\Domain\Guest\Repository\GuestRepositoryInterface;
use AmeliaStay\Domain\Payment\Repository\PaymentRepositoryInterface;
use AmeliaStay\Domain\Payment\ValueObject\GatewayPaymentProgress;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use DateTimeImmutable;
use DateTimeZone;
/** No internal identifiers or gateway start secrets leave this assembler. */
final class BookingConfirmationAssembler
{
    /**
     * @var PropertyRepositoryInterface
     */
    private PropertyRepositoryInterface $properties;
    /**
     * @var AccommodationTypeRepositoryInterface
     */
    private AccommodationTypeRepositoryInterface $types;
    /**
     * @var RatePlanRepositoryInterface
     */
    private RatePlanRepositoryInterface $rates;
    /**
     * @var GuestRepositoryInterface
     */
    private GuestRepositoryInterface $guests;
    /**
     * @var CalendarBookingPaymentSummaryService
     */
    private \AmeliaStay\Application\Booking\Service\CalendarBookingPaymentSummaryService $payments;
    /**
     * @var BookingPolicyText
     */
    private \AmeliaStay\Application\Booking\Service\BookingPolicyText $policy;
    /**
     * @var BankTransferInstructionsService
     */
    private BankTransferInstructionsService $bank_transfer;
    /**
     * @var PaymentRepositoryInterface
     */
    private PaymentRepositoryInterface $rows;
    /**
     * @var GuestPaymentStatusResolver
     */
    private \AmeliaStay\Application\Booking\Service\GuestPaymentStatusResolver $statuses;
    /**
     * Constructor.
     *
     * @param PropertyRepositoryInterface          $properties Property name and operations.
     * @param AccommodationTypeRepositoryInterface $types Accommodation name.
     * @param RatePlanRepositoryInterface          $rates Rate plan name.
     * @param GuestRepositoryInterface             $guests Guest identity.
     * @param CalendarBookingPaymentSummaryService $payments Shared monetary read model.
     * @param BookingPolicyText                    $policy Shared email text and the terms still open today.
     * @param BankTransferInstructionsService      $bank_transfer Pending transfer instructions.
     * @param PaymentRepositoryInterface           $rows Payment state rows.
     * @param GuestPaymentStatusResolver           $statuses Guest outcome rules.
     */
    public function __construct(PropertyRepositoryInterface $properties, AccommodationTypeRepositoryInterface $types, RatePlanRepositoryInterface $rates, GuestRepositoryInterface $guests, \AmeliaStay\Application\Booking\Service\CalendarBookingPaymentSummaryService $payments, \AmeliaStay\Application\Booking\Service\BookingPolicyText $policy, BankTransferInstructionsService $bank_transfer, PaymentRepositoryInterface $rows, \AmeliaStay\Application\Booking\Service\GuestPaymentStatusResolver $statuses)
    {
        $this->properties = $properties;
        $this->types = $types;
        $this->rates = $rates;
        $this->guests = $guests;
        $this->payments = $payments;
        $this->policy = $policy;
        $this->bank_transfer = $bank_transfer;
        $this->rows = $rows;
        $this->statuses = $statuses;
    }
    /**
     * Assemble the contract in the caller's email locale scope.
     *
     * @param Booking                     $booking Eligible booking.
     * @param GatewayPaymentProgress|null $progress Gateway result.
     * @param DateTimeImmutable|null      $hold_expires_at Live payment hold in UTC.
     * @param BookingExtraLines|null      $extras Frozen booking lines.
     */
    public function assemble(Booking $booking, ?GatewayPaymentProgress $progress, ?DateTimeImmutable $hold_expires_at, ?BookingExtraLines $extras = null): BookingConfirmationView
    {
        $names = $this->names($booking);
        $timezone = new DateTimeZone($names['property']['timezone'] ?? 'UTC');
        $summary = $this->payments->for_booking($booking);
        [$status, $method] = $this->statuses->resolve($booking, $summary, $this->rows->find_all_by_booking_id($booking->property_id, (int) $booking->id), $progress);
        $today = new DateTimeImmutable('today', $timezone);
        $policy = $this->policy->summary_on($booking, $today);
        return new BookingConfirmationView(array('booking_number' => $booking->booking_number, 'status' => $booking->status->value(), 'currency' => $booking->financials->get_currency()), $names, array('check_in' => $booking->stay->check_in->format('Y-m-d'), 'check_out' => $booking->stay->check_out->format('Y-m-d'), 'nights' => (int) $booking->stay->check_in->diff($booking->stay->check_out)->days, 'adults' => $booking->stay->adults, 'children' => $booking->stay->children), array_merge(BookingLosDiscountFields::from_booking($booking), BookingCouponFields::from_booking($booking), array('total_cents' => $booking->financials->get_total_amount_cents(), 'tax_cents' => $booking->financials->get_tax_amount_cents(), 'extras_cents' => $booking->financials->get_extras_amount_cents(), 'fee_cents' => $booking->financials->get_fee_amount_cents(), 'due_at_booking_cents' => $booking->financials->get_deposit_amount_cents(), 'paid_cents' => $summary->paid_amount_cents, 'refunded_cents' => $summary->refunded_amount_cents, 'balance_cents' => $summary->balance_due_cents, 'balance_due_date' => $summary->balance_due_date)), array('status' => $status->value, 'method' => $method, 'hold_expires_at' => ($nullsafeVariable1 = $hold_expires_at) ? $nullsafeVariable1->setTimezone($timezone)->format(\DATE_ATOM) : null), array('text' => $this->policy->text($booking, $today), 'name' => ($nullsafeVariable2 = $policy) ? $nullsafeVariable2->name : null, 'payment' => ($nullsafeVariable3 = $policy) ? $nullsafeVariable3->payment : null, 'cancellation' => null === $policy ? null : $this->policy->cancellation_on($booking, $today)), ($nullsafeVariable4 = $this->bank_transfer->for_booking($booking)) ? $nullsafeVariable4->to_array() : null, array('booked_at' => $booking->timestamps->created_at->setTimezone($timezone)->format(\DATE_ATOM), 'confirmed_at' => ($nullsafeVariable5 = $booking->timestamps->confirmed_at) ? $nullsafeVariable5->setTimezone($timezone)->format(\DATE_ATOM) : null), array_map(static fn(array $line): array => array_intersect_key($line, array_flip(array('name', 'charge_type', 'quantity', 'amount_cents'))), (($nullsafeVariable6 = $extras) ? $nullsafeVariable6->to_array() : null) ?? array()));
    }
    /**
     * Read live labels with an explicit allowlist of public fields.
     *
     * @param Booking $booking Booking associations.
     * @return array<string,mixed>
     */
    private function names(Booking $booking): array
    {
        $property = ($nullsafeVariable7 = $this->properties->find_by_id(new EntityId($booking->property_id))) ? $nullsafeVariable7->to_api_array() : null;
        $type = ($nullsafeVariable8 = $this->types->find_by_id(new EntityId($booking->property_id), new EntityId($booking->accommodation_type_id))) ? $nullsafeVariable8->to_array() : null;
        $rate = null === $booking->rate_plan_id ? null : (($nullsafeVariable9 = $this->rates->find_by_id(new EntityId($booking->rate_plan_id))) ? $nullsafeVariable9->to_array() : null);
        $guest = $this->guests->find_by_id(new EntityId($booking->guest_id));
        return array('property' => null === $property ? null : array_intersect_key($property, array_flip(array('name', 'timezone', 'check_in_time', 'check_out_time'))), 'accommodation_type' => null === $type ? null : array('name' => $type['name']), 'rate_plan' => null === $rate ? null : array('name' => $rate['name']), 'guest' => null === $guest ? null : array('first_name' => $guest->get_name()->get_first_name(), 'last_name' => $guest->get_name()->get_last_name(), 'email' => $guest->get_email()->get_value()));
    }
}
