<?php

/**
 * Gettext-extractable default email text, keyed by stable slug.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Translations\Emails;

defined( 'ABSPATH' ) || exit;

/** Email labels cached separately for every locale. */
final class EmailLabels
{
    /**
     * Cached labels.
     *
     * @var array<string, array<string, string>> Locale label cache. */
    private static array $cache = array();
    /**
     * Get the catalog in the current locale.
     *
     * @return array<string, string>
     */
    public static function all(): array
    {
        $locale = \determine_locale();
        if (!isset(self::$cache[$locale])) {
            self::$cache[$locale] = array_merge(self::guest_template_messages(), self::table_and_transfer_labels(), self::deposit_and_staff_messages(), self::late_payment_staff_messages(), self::unverified_payment_staff_messages());
        }
        return self::$cache[$locale];
    }
    /** Clear locale caches between isolated tests. */
    public static function reset_for_tests(): void
    {
        self::$cache = array();
    }
    /**
     * Guest template subjects and prose.
     *
     * @return array<string, string>
     */
    private static function guest_template_messages(): array
    {
        return array(
            /* translators: Preserve all {{...}} merge tags and HTML tags unchanged. */
            'confirmation_heading' => \__('You\'re all booked, {{guest_name}}.', 'amelia-stay'),
            /* translators: Preserve all {{...}} merge tags and HTML tags unchanged. */
            'confirmation_intro' => \__('Your reservation at <strong>{{property_name}}</strong> is confirmed. Here\'s a summary:', 'amelia-stay'),
            /* translators: Preserve all {{...}} merge tags and HTML tags unchanged. */
            'cancellation_heading' => \__('Your booking has been cancelled.', 'amelia-stay'),
            /* translators: Preserve all {{...}} merge tags and HTML tags unchanged. */
            'cancellation_intro' => \__('Hi {{guest_name}}, we\'ve processed the cancellation of your booking at <strong>{{property_name}}</strong>.', 'amelia-stay'),
            /* translators: Preserve all {{...}} merge tags and HTML tags unchanged. */
            'cancellation_refund' => \__('No cancellation fee applies. A refund of <strong>{{refund_amount}}</strong> will be returned to your original payment method.', 'amelia-stay'),
            /* translators: Preserve all {{...}} merge tags and HTML tags unchanged. */
            'cancellation_amount_due' => \__('Under the cancellation policy, <strong>{{amount_due}}</strong> of the cancellation fee is still owed. {{property_name}} will contact you to arrange payment.', 'amelia-stay'),
            /* translators: Preserve all {{...}} merge tags and HTML tags unchanged. */
            'cancellation_contact' => \__('If you have questions about a refund or believe this cancellation was made in error, please contact us directly.', 'amelia-stay'),
            /* translators: Preserve all {{...}} merge tags and HTML tags unchanged. */
            'cancellation_closing' => \__('We hope to welcome you to <strong>{{property_name}}</strong> in the future.', 'amelia-stay'),
            /* translators: Preserve all {{...}} merge tags and HTML tags unchanged. */
            'confirmation_subject' => \__('Your booking at {{property_name}} is confirmed — #{{booking_number}}', 'amelia-stay'),
            /* translators: Preserve all {{...}} merge tags and HTML tags unchanged. */
            'cancellation_subject' => \__('Your booking #{{booking_number}} at {{property_name}} has been cancelled', 'amelia-stay'),
        );
    }
    /**
     * Shared table headings and bank transfer labels.
     *
     * @return array<string, string>
     */
    private static function table_and_transfer_labels(): array
    {
        return array(
            /* translators: Preserve all {{...}} merge tags and HTML tags unchanged. */
            'booking_reference' => \__('Booking reference', 'amelia-stay'),
            /* translators: Preserve all {{...}} merge tags and HTML tags unchanged. */
            'accommodation' => \__('Accommodation', 'amelia-stay'),
            /* translators: Preserve all {{...}} merge tags and HTML tags unchanged. */
            'check_in' => \__('Check-in', 'amelia-stay'),
            /* translators: Preserve all {{...}} merge tags and HTML tags unchanged. */
            'check_out' => \__('Check-out', 'amelia-stay'),
            /* translators: Preserve all {{...}} merge tags and HTML tags unchanged. */
            'long_stay_discount' => \__('Long-stay discount', 'amelia-stay'),
            /* translators: Preserve all {{...}} merge tags and HTML tags unchanged. */
            'promo_code' => \__('Promo code', 'amelia-stay'),
            'extras' => \__('Extras', 'amelia-stay'),
            'total' => \__('Total', 'amelia-stay'),
            /* translators: Preserve all {{...}} merge tags and HTML tags unchanged. */
            'cancellation_policy' => \__('Cancellation policy', 'amelia-stay'),
            /* translators: Preserve all {{...}} merge tags and HTML tags unchanged. */
            'property_address' => \__('Property address', 'amelia-stay'),
            /* translators: Preserve all {{...}} merge tags and HTML tags unchanged. */
            'cancellation_policy_applied' => \__('Cancellation policy applied', 'amelia-stay'),
            /* translators: Preserve all {{...}} merge tags and HTML tags unchanged. */
            'cancellation_fee' => \__('Cancellation fee', 'amelia-stay'),
            /* translators: Preserve all {{...}} merge tags and HTML tags unchanged. */
            'refund' => \__('Refund', 'amelia-stay'),
            /* translators: Preserve all {{...}} merge tags and HTML tags unchanged. */
            'amount_still_owed' => \__('Amount still owed', 'amelia-stay'),
            /* translators: Preserve all {{...}} merge tags and HTML tags unchanged. */
            'amount' => \__('Amount', 'amelia-stay'),
            /* translators: Preserve all {{...}} merge tags and HTML tags unchanged. */
            'account_holder' => \__('Account holder', 'amelia-stay'),
            /* translators: Preserve all {{...}} merge tags and HTML tags unchanged. */
            'bank' => \__('Bank', 'amelia-stay'),
            /* translators: Preserve all {{...}} merge tags and HTML tags unchanged. */
            'iban_account_number' => \__('IBAN / account number', 'amelia-stay'),
            /* translators: Preserve all {{...}} merge tags and HTML tags unchanged. */
            'payment_reference' => \__('Payment reference', 'amelia-stay'),
            /* translators: Preserve all {{...}} merge tags and HTML tags unchanged. */
            'pay_by' => \__('Pay by', 'amelia-stay'),
            /* translators: Preserve all {{...}} merge tags and HTML tags unchanged. */
            'nights' => \__('Nights', 'amelia-stay'),
            /* translators: Preserve all {{...}} merge tags and HTML tags unchanged. */
            'guest' => \__('Guest', 'amelia-stay'),
            /* translators: Preserve all {{...}} merge tags and HTML tags unchanged. */
            'paid' => \__('Paid', 'amelia-stay'),
            /* translators: Preserve all {{...}} merge tags and HTML tags unchanged. */
            'balance_due' => \__('Balance due', 'amelia-stay'),
        );
    }
    /**
     * Deposit clauses and staff template subjects and prose.
     *
     * @return array<string, string>
     */
    private static function deposit_and_staff_messages(): array
    {
        return array(
            /* translators: Preserve all {{...}} merge tags and HTML tags unchanged. */
            'deposit_received' => \__('We have received your payment of {{amount_paid}}.', 'amelia-stay'),
            /* translators: Preserve all {{...}} merge tags and HTML tags unchanged. */
            'balance_at_property' => \__('The remaining {{balance_due_amount}} is paid at the property.', 'amelia-stay'),
            /* translators: Preserve all {{...}} merge tags and HTML tags unchanged. */
            'balance_by_date' => \__('The remaining {{balance_due_amount}} is due by {{balance_due_date}}.', 'amelia-stay'),
            /* translators: Preserve all {{...}} merge tags and HTML tags unchanged. */
            'paid_in_full' => \__('Your stay is paid in full.', 'amelia-stay'),
            /* translators: Preserve all {{...}} merge tags and HTML tags unchanged. */
            'deposit_outstanding' => \__('A deposit of {{deposit_due_amount}} is required to secure your reservation. {{property_name}} will contact you to arrange payment.', 'amelia-stay'),
            /* translators: Full prepayment still owed, never called a deposit. Preserve all {{...}} merge tags and HTML tags unchanged. */
            'payment_outstanding' => \__('A payment of {{deposit_due_amount}} is required to secure your reservation. {{property_name}} will contact you to arrange payment.', 'amelia-stay'),
            /* translators: Preserve all {{...}} merge tags and HTML tags unchanged. */
            'staff_subject' => \__('New confirmed booking at {{property_name}} — #{{booking_number}}', 'amelia-stay'),
            /* translators: Preserve all {{...}} merge tags and HTML tags unchanged. */
            'staff_heading' => \__('A booking has been confirmed.', 'amelia-stay'),
            /* translators: Preserve all {{...}} merge tags and HTML tags unchanged. */
            'staff_intro' => \__('{{guest_name}} has a confirmed reservation at {{property_name}}.', 'amelia-stay'),
        );
    }
    /**
     * Staff notice for money received after a booking was lost.
     *
     * @return array<string, string>
     */
    private static function late_payment_staff_messages(): array
    {
        return array(
            /* translators: Preserve all {{...}} merge tags unchanged. */
            'staff_late_payment_subject' => \__('Refund due: payment received for booking #{{booking_number}} at {{property_name}}', 'amelia-stay'),
            'staff_late_payment_heading' => \__('A payment arrived for a booking that could not be kept.', 'amelia-stay'),
            /* translators: Preserve all {{...}} merge tags unchanged. */
            'staff_late_payment_intro' => \__('{{guest_name}} paid {{amount_received}} through {{gateway_label}}, but the booking is no longer active. The guest has been charged and a refund is due.', 'amelia-stay'),
            'staff_late_payment_reason_cancelled' => \__('The booking had already been cancelled when the payment arrived.', 'amelia-stay'),
            'staff_late_payment_reason_hold_expired' => \__('The payment time ran out and the accommodation was no longer available for these dates.', 'amelia-stay'),
            'staff_late_payment_amount_unverified' => \__('The gateway did not confirm the amount. Check it in the gateway dashboard before refunding.', 'amelia-stay'),
            'staff_late_payment_action' => \__('Refund the guest from the booking in Amelia Stay and let them know. The guest has not been emailed.', 'amelia-stay'),
            'staff_late_payment_button' => \__('Open the booking', 'amelia-stay'),
            'guest_email' => \__('Guest email', 'amelia-stay'),
            'amount_received' => \__('Amount received', 'amelia-stay'),
            'gateway' => \__('Gateway', 'amelia-stay'),
            'reason' => \__('Reason', 'amelia-stay'),
        );
    }
    /**
     * Staff notice for a gateway payment that could not be verified.
     *
     * @return array<string, string>
     */
    private static function unverified_payment_staff_messages(): array
    {
        return array(
            /* translators: Preserve all {{...}} merge tags unchanged. */
            'staff_unverified_payment_subject' => \__('Payment could not be verified for booking {{booking_number}}', 'amelia-stay'),
            /* translators: Preserve all {{...}} merge tags unchanged. {{gateway}} is a payment provider such as Stripe or PayPal. */
            'staff_unverified_payment_intro' => \__('A {{gateway}} payment of {{amount}} for booking {{booking_number}} ({{guest_name}}, {{check_in}} – {{check_out}}) could not be verified, because {{gateway}} payments are not available on this site right now.', 'amelia-stay'),
            'staff_unverified_payment_outcome' => \__('The booking was cancelled and its dates were released. The guest may still have been charged.', 'amelia-stay'),
            /* translators: Preserve all {{...}} merge tags unchanged. {{gateway}} is a payment provider such as Stripe or PayPal. */
            'staff_unverified_payment_action' => \__('Please check your {{gateway}} account for this payment. If the guest was charged, refund the payment there or create the booking again.', 'amelia-stay'),
        );
    }
}
