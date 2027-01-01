<?php

/**
 * Assembles Mustache merge fields for booking notification emails.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Extras\Repository\BookingExtraRepositoryInterface;
use AmeliaStay\Application\Payment\DTO\BankTransferInstructions;
use AmeliaStay\Application\Booking\DTO\BookingCouponFields;
use AmeliaStay\Application\Booking\DTO\BookingLosDiscountFields;
use AmeliaStay\Application\Payment\Service\BankTransferInstructionsService;
use AmeliaStay\Application\Payment\Service\PaymentGatewayRegistry;
use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Domain\Finance\ValueObject\RefundResult;
use AmeliaStay\Domain\Guest\Entity\Guest;
use AmeliaStay\Domain\Payment\Entity\Payment;
use AmeliaStay\Domain\Payment\ValueObject\CapturedPayment;
use AmeliaStay\Domain\Property\Repository\PropertyRepositoryInterface;
use AmeliaStay\Domain\AccommodationType\Repository\AccommodationTypeRepositoryInterface;
use AmeliaStay\Domain\Shared\Port\PriceFormatProviderInterface;
use AmeliaStay\Domain\Shared\Service\PriceFormatter;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
/**
 * Single source of truth for how booking data maps to email template placeholders.
 */
final class BookingMergeFieldsBuilder
{
    /**
     * @var CalendarBookingPaymentSummaryService
     * @readonly
     */
    private \AmeliaStay\Application\Booking\Service\CalendarBookingPaymentSummaryService $payment_summary;
    /**
     * @var BookingPolicyText
     * @readonly
     */
    private \AmeliaStay\Application\Booking\Service\BookingPolicyText $policy_text;
    /**
     * @var BookingExtraRepositoryInterface|null
     * @readonly
     */
    private ?BookingExtraRepositoryInterface $extras = null;
    /**
     * Property repository.
     *
     * @var PropertyRepositoryInterface
     */
    private PropertyRepositoryInterface $properties;
    /**
     * Accommodation type repository.
     *
     * @var AccommodationTypeRepositoryInterface
     */
    private AccommodationTypeRepositoryInterface $accommodation_types;
    /**
     * Configured price format.
     *
     * @var PriceFormatProviderInterface
     */
    private PriceFormatProviderInterface $price_formats;
    /**
     * Bank transfer instructions shared with the confirmation step.
     *
     * @var BankTransferInstructionsService
     */
    private BankTransferInstructionsService $bank_transfer;
    /**
     * Registered gateway display names.
     *
     * @var PaymentGatewayRegistry
     */
    private PaymentGatewayRegistry $gateways;
    /**
     * Constructor.
     *
     * @param PropertyRepositoryInterface          $properties Property repository.
     * @param AccommodationTypeRepositoryInterface $accommodation_types Accommodation type repository.
     * @param PriceFormatProviderInterface         $price_formats Configured price format.
     * @param BankTransferInstructionsService      $bank_transfer Bank transfer instructions.
     * @param CalendarBookingPaymentSummaryService $payment_summary Collected money and policy obligation.
     * @param BookingPolicyText                    $policy_text Policy text shared with the booking form.
     * @param PaymentGatewayRegistry               $gateways Registered gateway display names.
     * @param BookingExtraRepositoryInterface|null $extras Booking snapshots.
     */
    public function __construct(PropertyRepositoryInterface $properties, AccommodationTypeRepositoryInterface $accommodation_types, PriceFormatProviderInterface $price_formats, BankTransferInstructionsService $bank_transfer, \AmeliaStay\Application\Booking\Service\CalendarBookingPaymentSummaryService $payment_summary, \AmeliaStay\Application\Booking\Service\BookingPolicyText $policy_text, PaymentGatewayRegistry $gateways, ?BookingExtraRepositoryInterface $extras = null)
    {
        $this->payment_summary = $payment_summary;
        $this->policy_text = $policy_text;
        $this->extras = $extras;
        $this->properties = $properties;
        $this->accommodation_types = $accommodation_types;
        $this->price_formats = $price_formats;
        $this->bank_transfer = $bank_transfer;
        $this->gateways = $gateways;
    }
    /**
     * Build the full merge fields array for a booking + guest pair.
     *
     * @param Booking $booking Booking aggregate.
     * @param Guest   $guest   Guest aggregate.
     *
     * @return array<string, mixed>
     */
    public function build(Booking $booking, Guest $guest): array
    {
        $property = $this->properties->find_by_id(new EntityId($booking->property_id));
        $accommodation_type = $this->accommodation_types->find_by_id(new EntityId($booking->property_id), new EntityId($booking->accommodation_type_id));
        $property_data = null !== $property ? $property->to_api_array() : array();
        $accommodation_type_data = null !== $accommodation_type ? $accommodation_type->to_array() : array();
        $property_name = (string) ($property_data['name'] ?? '');
        $accommodation_type_name = (string) ($accommodation_type_data['name'] ?? '');
        $property_address = null !== $property ? \implode(', ', $property->address_lines()) : '';
        // A stay date is a calendar date, not a moment in time: print it as stored, never shifted to a timezone.
        $date_format = (string) \get_option('date_format', 'F j, Y');
        $check_in_dt = new \DateTimeImmutable($booking->stay->check_in->format('Y-m-d'), new \DateTimeZone('UTC'));
        $check_out_dt = new \DateTimeImmutable($booking->stay->check_out->format('Y-m-d'), new \DateTimeZone('UTC'));
        $nights = (int) $check_in_dt->diff($check_out_dt)->days;
        $total_cents = $booking->financials->get_total_amount_cents();
        $deposit_cents = $booking->financials->get_deposit_amount_cents();
        $currency = $booking->financials->get_currency();
        $has_deposit = $deposit_cents > 0;
        $extras = (($nullsafeVariable1 = $this->extras) ? $nullsafeVariable1->find_by_booking($booking->property_id, (int) $booking->id, \true)->lines : null) ?? array();
        $names = array();
        foreach ($extras as $extra) {
            $names[] = $extra->terms->name . ($extra->quantity > 1 ? ' × ' . $extra->quantity : '');
        }
        return $this->los_discount_fields($booking) + $this->coupon_fields($booking) + $this->payment_fields($booking) + self::bank_transfer_fields($this->bank_transfer->for_booking($booking)) + array(
            'guest_name' => $guest->get_name()->get_full_name(),
            'property_name' => $property_name,
            'booking_number' => $booking->booking_number,
            'accommodation_type' => $accommodation_type_name,
            'check_in_date' => \wp_date($date_format, $check_in_dt->getTimestamp(), new \DateTimeZone('UTC')),
            'check_out_date' => \wp_date($date_format, $check_out_dt->getTimestamp(), new \DateTimeZone('UTC')),
            'nights' => $nights,
            'has_extras' => !empty($names),
            'extras_list' => implode(', ', $names),
            'extras_amount' => $this->format_amount($booking->financials->get_extras_amount_cents(), $currency),
            'total_amount' => $this->format_amount($total_cents, $currency),
            'has_deposit' => $has_deposit,
            // A deposit that covers the total is a full prepayment, as on the confirmation step (AMST-38 §8.4).
            'is_full_prepayment' => $has_deposit && $deposit_cents >= $total_cents,
            'deposit_amount' => $has_deposit ? $this->format_amount($deposit_cents, $currency) : '',
            // Only the periods still open when the email is built, as on the confirmation step (AMST-38 D-1).
            'cancellation_policy' => $this->policy_text->text($booking, $this->property_today($property_data)),
            'property_address' => $property_address,
        );
    }
    /**
     * Frozen saving in the caller's email locale, like the other merge fields.
     *
     * @param Booking $booking Booking with its original tier snapshot.
     * @return array<string, bool|string>
     */
    private function los_discount_fields(Booking $booking): array
    {
        $discount = BookingLosDiscountFields::from_booking($booking)['los_discount'];
        $fields = array('has_los_discount' => \false, 'los_discount_amount' => '', 'los_discount_label' => '');
        if (null === $discount) {
            return $fields;
        }
        $currency = $booking->financials->get_currency();
        /* translators: 1: discount percentage, 2: minimum number of nights. */
        $label = \sprintf(\__('%1$d%% for %2$d+ nights', 'amelia-stay'), $discount['value'], $discount['min_nights']);
        if ('fixed' === $discount['type']) {
            /* translators: 1: formatted discount per night, 2: minimum number of nights. */
            $label = \sprintf(\__('%1$s/night for %2$d+ nights', 'amelia-stay'), $this->format_amount($discount['value'], $currency), $discount['min_nights']);
        }
        return array('has_los_discount' => \true, 'los_discount_amount' => $this->format_amount(-$discount['amount_cents'], $currency), 'los_discount_label' => $label);
    }
    /**
     * Promo code row from the frozen coupon snapshot, after the LOS row (AMST-434).
     *
     * @param Booking $booking Booking with its coupon snapshot.
     * @return array{has_coupon: bool, coupon_code: string, coupon_amount: string}
     */
    private function coupon_fields(Booking $booking): array
    {
        $coupon = BookingCouponFields::from_booking($booking)['coupon'];
        if (null === $coupon) {
            return array('has_coupon' => \false, 'coupon_code' => '', 'coupon_amount' => '');
        }
        return array('has_coupon' => \true, 'coupon_code' => $coupon['code'], 'coupon_amount' => $this->format_amount(-$coupon['amount_cents'], $booking->financials->get_currency()));
    }
    /**
     * Payment wording uses the shared calendar summary, never a second formula.
     *
     * @param Booking $booking Booking with frozen policy.
     * @return array<string, bool|string>
     */
    private function payment_fields(Booking $booking): array
    {
        $summary = $this->payment_summary->for_booking($booking);
        $currency = $booking->financials->get_currency();
        $date = $summary->balance_due_date;
        return array('deposit_received' => $summary->deposit_required_cents > 0 && 0 === $summary->deposit_due_cents, 'amount_paid' => $this->format_amount($summary->net_collected_cents, $currency), 'deposit_due_amount' => $this->format_amount($summary->deposit_due_cents, $currency), 'has_balance_due' => $summary->balance_due_cents > 0, 'balance_due_amount' => $this->format_amount($summary->balance_due_cents, $currency), 'has_balance_due_date' => null !== $date, 'balance_due_date' => null === $date ? '' : \wp_date((string) \get_option('date_format', 'F j, Y'), (new \DateTimeImmutable($date, new \DateTimeZone('UTC')))->getTimestamp(), new \DateTimeZone('UTC')));
    }
    /**
     * Bank transfer block of the confirmation email (AMST-160).
     *
     * The same instructions the guest sees on the confirmation step. Every field is
     * present and empty when the booking does not wait for a transfer.
     *
     * @param BankTransferInstructions|null $instructions Instructions; null without a pending transfer.
     *
     * @return array<string, bool|string>
     */
    private static function bank_transfer_fields(?BankTransferInstructions $instructions): array
    {
        $text = (string) (($nullsafeVariable2 = $instructions) ? $nullsafeVariable2->instructions : null);
        return array(
            'has_bank_transfer' => null !== $instructions,
            'bank_transfer_summary' => (string) (($nullsafeVariable3 = $instructions) ? $nullsafeVariable3->summary : null),
            'bank_transfer_amount' => (string) (($nullsafeVariable4 = $instructions) ? $nullsafeVariable4->amount_label : null),
            'bank_transfer_reference' => (string) (($nullsafeVariable5 = $instructions) ? $nullsafeVariable5->payment_reference : null),
            'bank_transfer_due_date' => (string) (($nullsafeVariable6 = $instructions) ? $nullsafeVariable6->due_date_label : null),
            'has_bank_transfer_due_date' => '' !== (string) (($nullsafeVariable7 = $instructions) ? $nullsafeVariable7->due_date_label : null),
            'bank_transfer_account_holder' => (string) (($nullsafeVariable8 = $instructions) ? $nullsafeVariable8->account->account_holder : null),
            'bank_transfer_account_number' => (string) (($nullsafeVariable9 = $instructions) ? $nullsafeVariable9->account->account_number : null),
            'bank_transfer_bank_name' => (string) (($nullsafeVariable10 = $instructions) ? $nullsafeVariable10->account->bank_name : null),
            'has_bank_transfer_bank_name' => '' !== (string) (($nullsafeVariable11 = $instructions) ? $nullsafeVariable11->account->bank_name : null),
            // Escaped here and rendered with a triple mustache so line breaks survive.
            'bank_transfer_instructions_html' => \nl2br(\esc_html($text)),
            'has_bank_transfer_instructions' => '' !== $text,
        );
    }
    /**
     * Fee, refund and amount still owed for the cancellation email (AMST-181).
     *
     * The fee is the full penalty from the frozen policy; the amount due is the part
     * the guest has not paid yet, which the property collects manually in 1.0.
     *
     * @param RefundResult $settlement Settlement of the cancellation.
     *
     * @return array{cancellation_fee:string,refund_amount:string,amount_due:string,has_cancellation_fee:bool,has_refund:bool,has_amount_due:bool}
     */
    public function settlement_fields(RefundResult $settlement): array
    {
        $currency = $settlement->paid_amount()->currency()->value();
        $fee = $settlement->penalty_amount()->amount_cents();
        $refund = $settlement->refund_amount()->amount_cents();
        $due = $settlement->amount_due()->amount_cents();
        return array('cancellation_fee' => $this->format_amount($fee, $currency), 'refund_amount' => $this->format_amount($refund, $currency), 'amount_due' => $this->format_amount($due, $currency), 'has_cancellation_fee' => $fee > 0, 'has_refund' => $refund > 0, 'has_amount_due' => $due > 0);
    }
    /**
     * Format a minor-unit (cents) amount with the configured price format (AMST-234).
     *
     * The symbol comes from the currency the booking was made in, never from the
     * current property currency.
     *
     * @param int    $cents    Amount in minor units.
     * @param string $currency ISO 4217 currency code.
     *
     * @return string e.g. "$120.50"
     */
    private function format_amount(int $cents, string $currency): string
    {
        return PriceFormatter::format($cents, $currency, $this->price_formats->price_format());
    }
    /**
     * Today in the property timezone; UTC when the property has none or an unknown one.
     *
     * @param array<string, mixed> $property_data Property API array.
     */
    private function property_today(array $property_data): \DateTimeImmutable
    {
        $name = \is_string($property_data['timezone'] ?? null) ? $property_data['timezone'] : '';
        $zone = \in_array($name, \DateTimeZone::listIdentifiers(), \true) ? $name : 'UTC';
        return new \DateTimeImmutable('today', new \DateTimeZone($zone));
    }
    /**
     * Staff reconciliation fields, even when the guest no longer exists.
     *
     * @param Booking              $booking Lost booking.
     * @param Guest|null           $guest Guest when available.
     * @param Payment              $payment Recorded capture.
     * @param string               $reason Capture outcome reason.
     * @param CapturedPayment|null $captured Gateway evidence, absent when unverified.
     * @return array<string, mixed>
     */
    public function late_payment_fields(Booking $booking, ?Guest $guest, Payment $payment, string $reason, ?CapturedPayment $captured): array
    {
        $property = $this->properties->find_by_id(new EntityId($booking->property_id));
        $date_format = (string) \get_option('date_format', 'F j, Y');
        $received = null !== $captured && \strtolower($captured->currency) !== \strtolower($payment->currency) ? $captured : $payment;
        return array('booking_number' => $booking->booking_number, 'property_name' => (($nullsafeVariable12 = $property) ? $nullsafeVariable12->to_api_array() : null)['name'] ?? '', 'guest_name' => (($nullsafeVariable13 = $guest) ? $nullsafeVariable13->get_name()->get_full_name() : null) ?? '', 'guest_email' => (($nullsafeVariable14 = $guest) ? $nullsafeVariable14->get_email()->get_value() : null) ?? '', 'check_in_date' => \wp_date($date_format, $booking->stay->check_in->getTimestamp(), new \DateTimeZone('UTC')), 'check_out_date' => \wp_date($date_format, $booking->stay->check_out->getTimestamp(), new \DateTimeZone('UTC')), 'amount_received' => $this->format_amount($received->amount_cents, $received->currency), 'amount_unverified' => null === $captured, 'gateway_label' => $this->gateways->display_name($payment->gateway), 'reason' => $reason, 'booking_admin_url' => \admin_url('admin.php?page=ameliastay-calendar') . '#/?' . \http_build_query(array('booking' => $booking->id, 'date' => $booking->stay->check_in->format('Y-m-d'))), 'payment_id' => $payment->id);
    }
    /**
     * Merge data for the staff notice about a payment that could not be verified.
     *
     * `gateway` is the stored gateway's display name, known even while its module is not
     * registered (PaymentGatewayRegistry keeps the names of stored payments).
     *
     * @param Booking    $booking Cancelled booking.
     * @param Guest|null $guest Booking guest, when it can be read.
     * @param Payment    $payment Payment that could not be verified.
     * @return array<string, mixed>
     */
    public function unverified_payment_fields(Booking $booking, ?Guest $guest, Payment $payment): array
    {
        $date_format = (string) \get_option('date_format', 'F j, Y');
        return array('booking_number' => $booking->booking_number, 'guest_name' => (($nullsafeVariable15 = $guest) ? $nullsafeVariable15->get_name()->get_full_name() : null) ?? '', 'check_in' => \wp_date($date_format, $booking->stay->check_in->getTimestamp(), new \DateTimeZone('UTC')), 'check_out' => \wp_date($date_format, $booking->stay->check_out->getTimestamp(), new \DateTimeZone('UTC')), 'amount' => $this->format_amount($payment->amount_cents, $payment->currency), 'gateway' => $this->gateways->display_name($payment->gateway), 'payment_id' => $payment->id);
    }
}
