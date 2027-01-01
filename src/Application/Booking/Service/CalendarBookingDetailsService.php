<?php

/**
 * Calendar booking detail presentation service.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Extras\Repository\BookingExtraRepositoryInterface;
use AmeliaStay\Application\Guest\Service\GuestIdDocumentService;
use AmeliaStay\Application\Booking\DTO\BookingCouponFields;
use AmeliaStay\Application\Payment\Service\BookingBalanceAdjustmentPolicy;
use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Domain\Booking\ValueObject\BookingStatus;
use AmeliaStay\Domain\Guest\Repository\GuestRepositoryInterface;
use AmeliaStay\Domain\Payment\Entity\BookingObligation;
use AmeliaStay\Domain\Payment\Repository\BookingObligationRepositoryInterface;
use AmeliaStay\Domain\Property\Repository\PropertyRepositoryInterface;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
/**
 * Bundles server-owned drawer policies behind one details dependency.
 */
final class CalendarBookingDetailsService
{
    /**
     * @var BookingTransitionCapabilitiesService
     * @readonly
     */
    private \AmeliaStay\Application\Booking\Service\BookingTransitionCapabilitiesService $transition_capabilities;
    /**
     * @var CalendarBookingPaymentSummaryService
     * @readonly
     */
    private \AmeliaStay\Application\Booking\Service\CalendarBookingPaymentSummaryService $payment_summary;
    /**
     * @var CalendarBookingConflictService
     * @readonly
     */
    private \AmeliaStay\Application\Booking\Service\CalendarBookingConflictService $conflicts;
    /**
     * @var GuestRepositoryInterface
     * @readonly
     */
    private GuestRepositoryInterface $guests;
    /**
     * @var PropertyRepositoryInterface
     * @readonly
     */
    private PropertyRepositoryInterface $properties;
    /**
     * @var BookingObligationRepositoryInterface
     * @readonly
     */
    private BookingObligationRepositoryInterface $obligations;
    /**
     * @var BookingBalanceAdjustmentPolicy
     * @readonly
     */
    private BookingBalanceAdjustmentPolicy $adjustments;
    /**
     * @var GuestIdDocumentService|null
     * @readonly
     */
    private ?GuestIdDocumentService $id_documents = null;
    /**
     * @var BookingExtraRepositoryInterface|null
     * @readonly
     */
    private ?BookingExtraRepositoryInterface $extras = null;
    /**
     * Constructor.
     *
     * @param BookingTransitionCapabilitiesService $transition_capabilities Lifecycle action policy.
     * @param CalendarBookingPaymentSummaryService $payment_summary Payment presentation policy.
     * @param CalendarBookingConflictService       $conflicts Conflict presentation policy.
     * @param GuestRepositoryInterface             $guests Guest profile reads.
     * @param PropertyRepositoryInterface          $properties Property display reads.
     * @param BookingObligationRepositoryInterface $obligations Cancellation and no-show fees, balance adjustments.
     * @param BookingBalanceAdjustmentPolicy       $adjustments When the balance may be adjusted (AMST-159).
     * @param GuestIdDocumentService|null          $id_documents Registration details.
     * @param BookingExtraRepositoryInterface|null $extras Booking snapshots.
     */
    public function __construct(\AmeliaStay\Application\Booking\Service\BookingTransitionCapabilitiesService $transition_capabilities, \AmeliaStay\Application\Booking\Service\CalendarBookingPaymentSummaryService $payment_summary, \AmeliaStay\Application\Booking\Service\CalendarBookingConflictService $conflicts, GuestRepositoryInterface $guests, PropertyRepositoryInterface $properties, BookingObligationRepositoryInterface $obligations, BookingBalanceAdjustmentPolicy $adjustments, ?GuestIdDocumentService $id_documents = null, ?BookingExtraRepositoryInterface $extras = null)
    {
        $this->transition_capabilities = $transition_capabilities;
        $this->payment_summary = $payment_summary;
        $this->conflicts = $conflicts;
        $this->guests = $guests;
        $this->properties = $properties;
        $this->obligations = $obligations;
        $this->adjustments = $adjustments;
        $this->id_documents = $id_documents;
        $this->extras = $extras;
    }
    /**
     * Return the server-derived fields used by the booking drawer.
     *
     * @param Booking $booking Booking aggregate.
     *
     * @return array<string, mixed>
     */
    public function for_booking(Booking $booking): array
    {
        $guest = $this->guests->find_by_id(new EntityId($booking->guest_id));
        $guest_stats = null !== $guest ? $this->guests->get_stats(new EntityId($booking->guest_id)) : null;
        $property = $this->properties->find_by_id(new EntityId($booking->property_id));
        $property_data = null !== $property ? $property->to_api_array() : array();
        $payment = $this->payment_summary->for_booking($booking);
        $fee = \in_array($booking->status, array(BookingStatus::Cancelled(), BookingStatus::NoShow()), \true) ? $this->obligations->find_fee($booking->property_id, (int) $booking->id) : null;
        // Money owed back to the guest that only staff can return (AMST-184).
        $refund_methods = $payment->refund_due_cents > 0 ? $this->payment_summary->manual_refund_methods($booking) : array();
        return array_merge(\AmeliaStay\Application\Booking\Service\RetainedStayPricingService::stored_discount_fields($booking), BookingCouponFields::from_booking($booking), array(
            'extras' => (($nullsafeVariable1 = ($nullsafeVariable4 = $this->extras) ? $nullsafeVariable4->find_by_booking($booking->property_id, (int) $booking->id, \true) : null) ? $nullsafeVariable1->to_array() : null) ?? array(),
            'extras_amount_cents' => $booking->financials->get_extras_amount_cents(),
            'guest_id_document' => $this->document_details($booking, $property),
            'available_actions' => $this->transition_capabilities->for_booking($booking),
            'payment_summary' => $payment->to_array(),
            'fee' => ($nullsafeVariable2 = $fee) ? $nullsafeVariable2->to_array() : null,
            'adjustments' => \array_map(static fn(BookingObligation $adjustment): array => $adjustment->to_array(), $this->obligations->find_adjustments($booking->property_id, (int) $booking->id)),
            'can_record_payment' => $booking->status->accepts_recorded_payment() && $payment->balance_due_cents > 0,
            'can_record_refund' => array() !== $refund_methods,
            // Writing off what the guest owes is possible once the price is final (AMST-159).
            'can_adjust_balance' => null === $this->adjustments->unavailable_reason($booking, $payment),
            'stay_finished' => $this->adjustments->stay_finished($booking),
            'manual_refund_methods' => $refund_methods,
            'conflicts' => $this->conflicts->for_booking($booking),
            'guest' => null === $guest ? null : array('id' => $guest->get_id(), 'name' => $guest->get_name()->get_full_name(), 'email' => $guest->get_email()->get_value(), 'phone' => $guest->get_phone(), 'total_stays' => $guest_stats->total_stays, 'is_repeat' => $guest_stats->is_repeat),
            'property_name' => isset($property_data['name']) ? (string) $property_data['name'] : null,
            'show_property_name' => 1 < $this->properties->count(),
            // The policy the guest booked under, so the drawer names the deposit it shows (AMST-396).
            'policy_name' => $booking->snapshots->policy_name(),
            'meal_plan' => $booking->snapshots->meal_plan(),
        ));
    }
    /**
     * Mask the number independently of the guest profile fields used by abilities.
     *
     * @param Booking                                          $booking Booking guest.
     * @param \AmeliaStay\Domain\Property\Entity\Property|null $property Booking property.
     * @return array<string,mixed>
     */
    private function document_details(Booking $booking, ?\AmeliaStay\Domain\Property\Entity\Property $property): array
    {
        $document = ($nullsafeVariable3 = $this->id_documents) ? $nullsafeVariable3->latest($booking->guest_id) : null;
        return array('collect' => null !== $this->id_documents && null !== $property && $property->collects_guest_id_documents(), 'document' => null === $document ? null : array('type' => $document->type->value, 'number_masked' => $document->masked_number(), 'issuing_country_code' => $document->issuing_country_code));
    }
}
