<?php

/**
 * Global Settings page translations.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Translations\Pages\Settings;

defined( 'ABSPATH' ) || exit;

/** Provides the Settings shell and section copy. */
final class SettingsLabels
{
    /**
     * Settings labels.
     *
     * @return array<string, mixed>
     */
    public static function all(): array
    {
        return array('general' => self::general(), 'notifications' => self::notifications(), 'tasks' => self::tasks(), 'advanced' => self::advanced(), 'payments' => self::payments(), 'title' => \__('Settings', 'amelia-stay'), 'menu' => array('general' => \__('General', 'amelia-stay'), 'notifications' => \__('Notifications', 'amelia-stay'), 'payments' => \__('Payments', 'amelia-stay'), 'advanced' => \__('Advanced', 'amelia-stay')), 'saved' => \__('Settings saved.', 'amelia-stay'), 'saveFailed' => \__('Settings could not be saved. Please try again.', 'amelia-stay'), 'invalidFields' => \__('Some settings are invalid. Check the highlighted fields.', 'amelia-stay'), 'loadFailed' => \__('Settings could not be loaded.', 'amelia-stay'), 'forbidden' => \__('You do not have permission to manage settings.', 'amelia-stay'), 'retry' => \__('Try again', 'amelia-stay'));
    }
    /**
     * General price and measurement copy.
     *
     * @return array<string, mixed>
     */
    private static function general(): array
    {
        return array('priceFormat' => \__('Price format', 'amelia-stay'), 'priceFormatDescription' => \__('How prices look in the admin, in emails and on the booking form.', 'amelia-stay'), 'symbolPosition' => \__('Symbol position', 'amelia-stay'), 'decimalPlaces' => \__('Decimal places', 'amelia-stay'), 'decimalSeparator' => \__('Decimal separator', 'amelia-stay'), 'thousandSeparator' => \__('Thousand separator', 'amelia-stay'), 'decimalDot' => \__('Dot (1.50)', 'amelia-stay'), 'decimalComma' => \__('Comma (1,50)', 'amelia-stay'), 'thousandComma' => \__('Comma (1,000)', 'amelia-stay'), 'thousandDot' => \__('Dot (1.000)', 'amelia-stay'), 'thousandSpace' => \__('Space (1 000)', 'amelia-stay'), 'preview' => \__('Preview: {prices}', 'amelia-stay'), 'symbolPositions' => array('before' => \__('Before ({example})', 'amelia-stay'), 'before_with_space' => \__('Before with space ({example})', 'amelia-stay'), 'after' => \__('After ({example})', 'amelia-stay'), 'after_with_space' => \__('After with space ({example})', 'amelia-stay')), 'roomSizeUnit' => \__('Size unit', 'amelia-stay'), 'roomSizeDescription' => \__('Unit for accommodation sizes in the admin and on the booking form.', 'amelia-stay'), 'sqm' => \__('Square metres (m²)', 'amelia-stay'), 'sqft' => \__('Square feet (ft²)', 'amelia-stay'), 'sqmShort' => \__('m²', 'amelia-stay'), 'sqftShort' => \__('ft²', 'amelia-stay'), 'propertyNoteTitle' => \__('Set on the property', 'amelia-stay'), 'propertyNote' => \__('Currency, timezone and check-in times are set on Property › General.', 'amelia-stay'), 'usageTracking' => \__('Usage tracking', 'amelia-stay'), 'usageTrackingDescription' => \__('Share anonymous configuration and feature usage to help prioritize improvements to Amelia Stay.', 'amelia-stay'), 'usageTrackingToggle' => \__('Share anonymous usage data', 'amelia-stay'), 'usageTrackingToggleHint' => \__('Collects periodic summary data such as enabled payment gateways, accommodation type count, and plugin version.', 'amelia-stay'), 'usageTrackingNote' => \__('No personal guest data, booking details, or API keys are ever collected.', 'amelia-stay'), 'usageTrackingPrivacy' => \__('Privacy policy', 'amelia-stay'));
    }
    /**
     * Sender and staff copy; the reminders card copy comes from the ScheduledEmails module.
     *
     * @return array<string, string>
     */
    private static function notifications(): array
    {
        return array('sender' => \__('Sender', 'amelia-stay'), 'senderDescription' => \__('Shown on every email to guests and staff. Leave empty to use the site title and the WordPress admin email.', 'amelia-stay'), 'senderName' => \__('Sender name', 'amelia-stay'), 'replyTo' => \__('Reply-to email', 'amelia-stay'), 'replyToTooltip' => \__('Replies are sent to this address. Leave empty to use the WordPress admin email.', 'amelia-stay'), 'previewTitle' => \__('How guests see it in their inbox', 'amelia-stay'), 'from' => \__('From', 'amelia-stay'), 'replyToPreview' => \__('Reply-to', 'amelia-stay'), 'staff' => \__('Staff notifications', 'amelia-stay'), 'notifyStaff' => \__('Email staff about new bookings', 'amelia-stay'), 'notifyStaffDescription' => \__('Sent when a booking is confirmed. Leave the email empty to use the WordPress admin email.', 'amelia-stay'), 'notificationEmail' => \__('Notification email', 'amelia-stay'));
    }
    /**
     * Scheduled task names, status and relative time.
     *
     * @return array<string, mixed>
     */
    private static function tasks(): array
    {
        return array(
            'title' => \__('Scheduled tasks', 'amelia-stay'),
            'description' => \__('Background jobs run by WP-Cron. Turn one off only while troubleshooting.', 'amelia-stay'),
            'task' => \__('Task', 'amelia-stay'),
            'lastRun' => \__('Last run', 'amelia-stay'),
            'result' => \__('Result', 'amelia-stay'),
            'enabled' => \__('On', 'amelia-stay'),
            'completed' => \__('Completed', 'amelia-stay'),
            'completedWithErrors' => \__('With errors', 'amelia-stay'),
            /* translators: {count} is the number of failed items and {error} is the first error message. */
            'failedItems' => \__('1 item failed: {error} | {count} items failed: {error}', 'amelia-stay'),
            /* translators: {count} is the number of failed items when no error message is available. */
            'failedItemsCount' => \__('1 item failed | {count} items failed', 'amelia-stay'),
            'failed' => \__('Failed', 'amelia-stay'),
            'never' => \__('Never', 'amelia-stay'),
            'justNow' => \__('Just now', 'amelia-stay'),
            'minutesAgo' => \__('{n} min ago', 'amelia-stay'),
            'hoursAgo' => \__('{n} h ago', 'amelia-stay'),
            'today' => \__('Today {time}', 'amelia-stay'),
            'names' => array('email_queue' => \__('Email queue', 'amelia-stay'), 'tentative_booking_expiry' => \__('Expire tentative holds', 'amelia-stay'), 'stale_booking_cleanup' => \__('Clean up stale bookings', 'amelia-stay'), 'pending_payment_cleanup' => \__('Clean up pending payments', 'amelia-stay'), 'pending_refund_reconciliation' => \__('Reconcile pending refunds', 'amelia-stay')),
            'about' => \__('About {task}', 'amelia-stay'),
            'help' => array('email_queue' => \__('Sends the emails waiting in the queue. While off, queued emails are not sent.', 'amelia-stay'), 'tentative_booking_expiry' => \__('Cancels tentative bookings whose hold deadline has passed. While off, expired holds stay tentative.', 'amelia-stay'), 'stale_booking_cleanup' => \__('Cancels old pending bookings that have no successful payment. While off, they stay pending.', 'amelia-stay'), 'pending_payment_cleanup' => \__('Checks online payments that stayed pending and removes the booking when the payment failed or was abandoned. Bank transfers are not affected. While off, these bookings stay pending.', 'amelia-stay'), 'pending_refund_reconciliation' => \__('Asks the payment gateway whether pending refunds have completed or failed. While off, refunds stay pending.', 'amelia-stay')),
            'schedules' => array('daily' => \__('Runs once a day.', 'amelia-stay'), 'twiceDaily' => \__('Runs twice a day.', 'amelia-stay'), 'hourly' => \__('Runs every hour.', 'amelia-stay'), 'fiveMinutes' => \__('Runs every 5 minutes.', 'amelia-stay'), 'thirtyMinutes' => \__('Runs every 30 minutes.', 'amelia-stay')),
        );
    }
    /**
     * Gateway and section feedback copy.
     *
     * @return array<string, mixed>
     */
    private static function payments(): array
    {
        return array('noProperty' => \__('Add a property to configure payments.', 'amelia-stay'), 'unchanged' => \__('No changes to save.', 'amelia-stay'), 'partlySaved' => \__('Saved: {saved}. Not saved: {notSaved}. Fix the marked fields and save again.', 'amelia-stay'), 'gatewayNotSaved' => \__('This payment method could not be saved. Please try again.', 'amelia-stay'), 'notConnected' => \__('Not connected', 'amelia-stay'), 'bookingNoteTitle' => \__('Payment at booking', 'amelia-stay'), 'bookingNote' => \__('How much guests pay when they book is set in Pricing › Booking policies.', 'amelia-stay'), 'noPaymentTitle' => \__('No payment is taken at booking', 'amelia-stay'), 'openPolicies' => \__('Open booking policies', 'amelia-stay'), 'noPayment' => array('square' => \__('Square is on, but none of your booking policies asks for a payment at booking. Guests book without paying.', 'amelia-stay'), 'several' => \__('Online payments are on, but none of your booking policies asks for a payment at booking. Guests book without paying.', 'amelia-stay')), 'square' => self::square(), 'bankTransfer' => self::bank_transfer());
    }
    /**
     * Square connection, location and feedback.
     *
     * @return array<string, mixed>
     */
    private static function square(): array
    {
        return array('title' => \__('Square', 'amelia-stay'), 'description' => \__('Cards, Google Pay and Apple Pay through Square.', 'amelia-stay'), 'test' => \__('Test', 'amelia-stay'), 'live' => \__('Live', 'amelia-stay'), 'testMode' => \__('Test mode', 'amelia-stay'), 'liveUnavailable' => \__('This installation can only connect Square test accounts.', 'amelia-stay'), 'connectInfo' => \__('You log in to Square and are sent back here when you are done.', 'amelia-stay'), 'connect' => \__('Connect with Square', 'amelia-stay'), 'connectedAs' => \__('Connected merchant', 'amelia-stay'), 'location' => \__('Location', 'amelia-stay'), 'locationHint' => \__('Payments are taken for this Square location, in its currency.', 'amelia-stay'), 'locationsFailed' => \__('Square locations could not be loaded. Try again in a minute.', 'amelia-stay'), 'currencyTitle' => \__('The location charges in another currency', 'amelia-stay'), 'currencyNote' => \__('Square charges only in the currency of the location. Choose a location in {currency} to switch Square on.', 'amelia-stay'), 'applePay' => \__('Apple Pay', 'amelia-stay'), 'applePayRetry' => \__('Verify domain', 'amelia-stay'), 'applePayFailed' => \__('The domain could not be verified right now. Try again in a minute.', 'amelia-stay'), 'applePayStatus' => array('verified' => \__('Verified for this site', 'amelia-stay'), 'pending' => \__('Verification pending', 'amelia-stay'), 'failed' => \__('Not verified', 'amelia-stay'), 'unavailable' => \__('Not available on this site', 'amelia-stay'), 'none' => \__('Not verified yet', 'amelia-stay')), 'applePayNote' => array('pending' => \__('Apple is still checking the domain. Verify again in a few minutes.', 'amelia-stay'), 'failed' => \__('Apple could not read the verification file at /.well-known/apple-developer-merchantid-domain-association. If your server handles /.well-known itself, upload the file from Square there, then verify again.', 'amelia-stay'), 'unavailable' => \__('Apple Pay needs the site on HTTPS, with WordPress at the root of the domain. Cards and Google Pay still work.', 'amelia-stay'), 'none' => \__('Verify the domain to offer Apple Pay. Cards and Google Pay work without it.', 'amelia-stay')), 'disconnect' => \__('Disconnect', 'amelia-stay'), 'disconnectTitle' => \__('Disconnect this Square account?', 'amelia-stay'), 'disconnectNote' => \__('Square is switched off for new bookings. Payments already taken stay in Square. Square also signs out every other site connected to this account through the same app.', 'amelia-stay'), 'disconnectConfirm' => \__('Disconnect', 'amelia-stay'), 'disconnectCancel' => \__('Cancel', 'amelia-stay'), 'disconnected' => \__('Square is disconnected.', 'amelia-stay'), 'notBound' => \__('Square is disconnected here. If the app still shows in your Square dashboard, remove it there.', 'amelia-stay'), 'connected' => \__('Square is connected.', 'amelia-stay'), 'connectFailed' => \__('Square could not be connected right now. Try again in a minute.', 'amelia-stay'), 'disconnectFailed' => \__('Square could not be disconnected right now. Try again in a minute.', 'amelia-stay'), 'otherProperty' => \__('Switch to the property you connected to see its Square account.', 'amelia-stay'), 'connectErrors' => array('access_denied' => \__('Square was not connected because the connection was cancelled.', 'amelia-stay'), 'exchange_failed' => \__('Square did not confirm the connection. Try again.', 'amelia-stay'), 'expired' => \__('The connection took too long or was already used. Start it again.', 'amelia-stay'), 'invalid' => \__('The connection could not be verified. Start it again.', 'amelia-stay'), 'forbidden' => \__('You are not allowed to change payment settings for this property.', 'amelia-stay'), 'no_location' => \__('The Square account has no active location that accepts card payments.', 'amelia-stay'), 'connection_failed' => \__('Square could not be connected right now. Try again in a minute.', 'amelia-stay'), 'save_failed' => \__('The Square account could not be saved. Try again.', 'amelia-stay')));
    }
    /**
     * Bank transfer details and deadline controls.
     *
     * @return array<string, string>
     */
    private static function bank_transfer(): array
    {
        return array('title' => \__('Bank transfer', 'amelia-stay'), 'description' => \__('Guests pay before arrival. Your bank details appear on the confirmation page and email.', 'amelia-stay'), 'accountHolder' => \__('Account holder', 'amelia-stay'), 'bankName' => \__('Bank', 'amelia-stay'), 'accountNumber' => \__('IBAN or account number', 'amelia-stay'), 'deadlineDays' => \__('Pay within (days)', 'amelia-stay'), 'deadlineBasis' => \__('Payment deadline basis', 'amelia-stay'), 'beforeArrival' => \__('Before arrival', 'amelia-stay'), 'afterBooking' => \__('After booking', 'amelia-stay'), 'paymentReference' => \__('Payment reference', 'amelia-stay'), 'referenceExample' => \__('Booking number, e.g. {example}', 'amelia-stay'), 'instructions' => \__('Instructions for guests', 'amelia-stay'));
    }
    /**
     * Retention, environment override and uninstall copy.
     *
     * @return array<string, string>
     */
    private static function advanced(): array
    {
        return array('retention' => \__('Data retention', 'amelia-stay'), 'logRetention' => \__('Delete logs after {days} days', 'amelia-stay'), 'logRetentionLabel' => \__('Log retention days', 'amelia-stay'), 'dangerZone' => \__('Danger zone', 'amelia-stay'), 'deleteData' => \__('Delete all data when the plugin is deleted', 'amelia-stay'), 'deleteDataDescription' => \__('Removes all Amelia Stay data, such as bookings, guests, payments and settings, when the plugin is deleted, not when it is deactivated. This cannot be undone. When this is on, the booking page that Amelia Stay created is moved to the trash. While this is off, deleting the plugin keeps all data, including guest personal data and the encryption key.', 'amelia-stay'), 'deleteWarning' => \__('All data will be deleted', 'amelia-stay'), 'deleteWarningDescription' => \__('Deleting the plugin from WordPress › Plugins permanently removes all Amelia Stay data, including every booking, guest, payment and setting. Back up what you need first.', 'amelia-stay'));
    }
}
