<?php

/**
 * Booking policy management translations.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Translations\Pages\Pricing;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\WP\Translations\TranslationSupport;
/** Translated UI copy; backend identifiers remain unchanged. */
final class BookingPolicyLabels
{
    /**
     * All feature labels.
     *
     * @return array<string, string>
     */
    public static function all(): array
    {
        return array_merge(self::columns(), self::group_0(), self::group_1(), self::group_2(), self::group_3(), self::group_4(), self::drawer(), self::summary());
    }
    /**
     * Table labels without triggering translations during plugin bootstrap.
     *
     * @return array<string, string>
     */
    public static function columns(): array
    {
        if (!TranslationSupport::can_translate()) {
            return array('name' => 'Name', 'deposit' => 'Deposit', 'balance' => 'Balance due', 'free' => 'Free cancellation', 'late' => 'Late cancellation');
        }
        return array('name' => __('Name', 'amelia-stay'), 'deposit' => __('Deposit', 'amelia-stay'), 'balance' => __('Balance due', 'amelia-stay'), 'free' => __('Free cancellation', 'amelia-stay'), 'late' => __('Late cancellation', 'amelia-stay'));
    }
    /**
     * Feature copy group 1.
     *
     * @return array<string, string>
     */
    private static function group_0(): array
    {
        return array('title' => __('Booking policies', 'amelia-stay'), 'singular' => __('Booking policy', 'amelia-stay'), 'new' => __('New booking policy', 'amelia-stay'), 'edit' => __('Edit', 'amelia-stay'), 'create' => __('Booking policy', 'amelia-stay'), 'default' => __('Default', 'amelia-stay'), 'search' => __('Search booking policies', 'amelia-stay'), 'empty' => __('No booking policies yet', 'amelia-stay'), 'emptyHint' => __('The first policy you create becomes the default.', 'amelia-stay'), 'noResults' => __('No booking policies found', 'amelia-stay'), 'noResultsHint' => __('Try a different name.', 'amelia-stay'), 'retry' => __('Try again', 'amelia-stay'), 'noProperty' => __('No property selected.', 'amelia-stay'), 'loadFailed' => __('Booking policies could not be loaded.', 'amelia-stay'), 'saveFailed' => __('The booking policy could not be saved. Try again.', 'amelia-stay'), 'forbidden' => __('You do not have permission to manage booking policies.', 'amelia-stay'), 'missing' => __('This booking policy is no longer available.', 'amelia-stay'), 'payment' => __('Payment', 'amelia-stay'), 'cancellation' => __('Cancellation', 'amelia-stay'), 'depositType' => __('Deposit type', 'amelia-stay'), 'none' => __('None', 'amelia-stay'), 'percentage' => __('Percentage', 'amelia-stay'), 'first_night' => __('First night', 'amelia-stay'));
    }
    /**
     * Feature copy group 2.
     *
     * @return array<string, string>
     */
    private static function group_1(): array
    {
        return array(
            'full_prepayment' => __('Full prepayment', 'amelia-stay'),
            'balanceHint' => __('Days before check-in when the rest is due.', 'amelia-stay'),
            'collectAtProperty' => __('Collect the balance at the property instead', 'amelia-stay'),
            'noDepositWarning' => __('Nothing is collected at booking. Cancellation fees in this policy have to be collected manually.', 'amelia-stay'),
            'newDefault' => __('This policy will become the default booking policy.', 'amelia-stay'),
            'editNotice' => __('Changes apply to new bookings only', 'amelia-stay'),
            'editNoticeDetail' => __('Existing bookings keep the terms they were booked with.', 'amelia-stay'),
            'feeExplanation' => __('Fees are calculated from the accommodation price. Rules go from the earliest cancellation at the top to the latest at the bottom.', 'amelia-stay'),
            'days' => __('Days before check-in', 'amelia-stay'),
            'fee' => __('Cancellation fee', 'amelia-stay'),
            'feeValue' => __('Fee', 'amelia-stay'),
            'feePercentage' => __('Fee (%)', 'amelia-stay'),
            'fee_none' => __('No fee', 'amelia-stay'),
            'fee_percentage' => __('% of accommodation price', 'amelia-stay'),
            'fee_nights' => __('Nights', 'amelia-stay'),
            'nightsUnit' => __('nights', 'amelia-stay'),
            'fee_full' => __('Full charge', 'amelia-stay'),
            'addRule' => __('Add rule', 'amelia-stay'),
            'removeRule' => __('Remove rule', 'amelia-stay'),
            'fixedRule' => __('Always the last rule. It also applies to no-shows.', 'amelia-stay'),
            'nameRequired' => __('Enter a name.', 'amelia-stay'),
            'nameLength' => __('Use no more than 150 characters.', 'amelia-stay'),
            'feeRequired' => __('Choose a cancellation fee.', 'amelia-stay'),
            'feeValueRequired' => __('Enter a fee.', 'amelia-stay'),
            'percentageRange' => __('Enter a percentage greater than 0 and up to 100, with up to four decimal places.', 'amelia-stay'),
            'depositPercentageRange' => __('Enter a percentage greater than 0 and less than 100, with up to four decimal places.', 'amelia-stay'),
            'daysRange' => __('Enter a whole number of days, 0 or greater.', 'amelia-stay'),
            'nightsRange' => __('Enter a whole number of nights, 1 or greater.', 'amelia-stay'),
            'daysMin' => __('Enter at least 1 day.', 'amelia-stay'),
            /* translators: Singular and plural forms separated by a pipe; named placeholder is the duplicated number of days. */
            'duplicateDays' => __('Another rule already uses {days} day. | Another rule already uses {days} days.', 'amelia-stay'),
            'invalidField' => __('Check this value.', 'amelia-stay'),
            'rulesRequired' => __('Add at least one cancellation rule.', 'amelia-stay'),
            'preview' => __('Refund preview', 'amelia-stay'),
        );
    }
    /**
     * Feature copy group 3.
     *
     * @return array<string, string>
     */
    private static function group_2(): array
    {
        return array(
            'simulation' => __('Simulation', 'amelia-stay'),
            'simulationHint' => __('Try a sample booking. Nothing is saved or charged.', 'amelia-stay'),
            'total' => __('Accommodation price', 'amelia-stay'),
            'firstNight' => __('First-night price', 'amelia-stay'),
            'paid' => __('Paid so far', 'amelia-stay'),
            'paidHint' => __('Defaults to the deposit until you edit it.', 'amelia-stay'),
            'daysUnit' => __('days', 'amelia-stay'),
            'matchedRuleSummary' => __('{window} · {fee}', 'amelia-stay'),
            'amountDueNotice' => __('The fee is higher than what was paid. {amount} is recorded on the cancelled booking as a balance due and collected manually.', 'amelia-stay'),
            'previewWaiting' => __('Complete the form to see the refund.', 'amelia-stay'),
            'previewChooseFee' => __('Choose a cancellation fee to see the refund.', 'amelia-stay'),
            'previewFixErrors' => __('Fix the errors in the form to see the refund.', 'amelia-stay'),
            'previewInvalid' => __('Check the sample amounts and days. Accommodation price must be greater than zero.', 'amelia-stay'),
            'calculating' => __('Calculating…', 'amelia-stay'),
            'previewFailed' => __('The refund preview could not be loaded.', 'amelia-stay'),
            'matchedRule' => __('Matched rule', 'amelia-stay'),
            'penalty' => __('Cancellation fee', 'amelia-stay'),
            'refund' => __('Refund', 'amelia-stay'),
            'amountDue' => __('Amount due', 'amelia-stay'),
            'retained' => __('Retained', 'amelia-stay'),
            'daysBefore' => __('{days}+ days before', 'amelia-stay'),
            /* translators: Singular and plural forms separated by a pipe; named placeholder is the number of days. */
            'daysBeforeExact' => __('{days} day before check‑in | {days} days before check‑in', 'amelia-stay'),
            /* translators: Singular and plural forms separated by a pipe; named placeholder is the number of days. */
            'dayExact' => __('{days} day before | {days} days before', 'amelia-stay'),
            'checkinDay' => __('On the day of check‑in', 'amelia-stay'),
            'dayRange' => __('{from}–{to} days before', 'amelia-stay'),
            'anytime' => __('Any time', 'amelia-stay'),
            'atProperty' => __('At the property', 'amelia-stay'),
            'arrival' => __('On arrival', 'amelia-stay'),
            'notAvailable' => __('Not available', 'amelia-stay'),
            'dash' => __('—', 'amelia-stay'),
            'percentLabel' => __('{value}%', 'amelia-stay'),
            'nightsLabel' => __('{value} night | {value} nights', 'amelia-stay'),
            'fullCharge' => __('Full charge', 'amelia-stay'),
            'setDefault' => __('Set as default', 'amelia-stay'),
            'delete' => __('Delete', 'amelia-stay'),
        );
    }
    /**
     * Feature copy group 4.
     *
     * @return array<string, string>
     */
    private static function group_3(): array
    {
        return array('defaultProtected' => __('Set another policy as default first.', 'amelia-stay'), 'deleteTitle' => __('Delete {name}?', 'amelia-stay'), 'defaultTitle' => __('Make {name} the default?', 'amelia-stay'), 'deleteHint' => __('This booking policy will be deleted. Existing bookings keep their saved terms.', 'amelia-stay'), 'defaultHint' => __('New bookings using the property default will use this policy. Existing bookings keep their saved terms.', 'amelia-stay'), 'inUseTitle' => __('Can’t delete {name}', 'amelia-stay'), 'inUseHint' => __('This policy is used by 1 rate plan. Choose a different booking policy on it, then try again. | This policy is used by {count} rate plans. Choose a different booking policy on them, then try again.', 'amelia-stay'), 'viewPlans' => __('View rate plans', 'amelia-stay'), 'actionFailed' => __('The change could not be saved. Try again.', 'amelia-stay'), 'deleteFailedTitle' => __('{name} could not be deleted', 'amelia-stay'), 'deleteFailedHint' => __('Check your connection and try again.', 'amelia-stay'), 'defaultFailedTitle' => __('Default could not be changed', 'amelia-stay'), 'defaultFailedHint' => __('{name} is still the default. Check your connection and try again.', 'amelia-stay'), 'defaultFailedWithoutCurrentHint' => __('Check your connection and try again.', 'amelia-stay'), 'deleted' => __('{name} deleted.', 'amelia-stay'), 'defaultSet' => __('{name} is now the default.', 'amelia-stay'), 'created' => __('Booking policy created.', 'amelia-stay'), 'saved' => __('Booking policy saved.', 'amelia-stay'), 'close' => __('Close', 'amelia-stay'), 'cancel' => __('Cancel', 'amelia-stay'), 'save' => __('Save', 'amelia-stay'), 'actions' => __('Actions for {name}', 'amelia-stay'), 'terms' => __('Booking terms', 'amelia-stay'), 'ruleWindow' => __('Cancelled {window}', 'amelia-stay'), 'previewToggle' => __('Toggle refund preview', 'amelia-stay'), 'saving' => __('Saving…', 'amelia-stay'), 'base' => __('Base', 'amelia-stay'), 'derived' => __('Derived', 'amelia-stay'), 'ownPrices' => __('Own prices', 'amelia-stay'));
    }
    /**
     * Feature copy group 5.
     *
     * @return array<string, string>
     */
    private static function group_4(): array
    {
        return array('value' => __('Value', 'amelia-stay'), 'usedInPreview' => __('Used in preview', 'amelia-stay'), 'formAnytime' => __('at any time before check‑in, or no‑show', 'amelia-stay'), 'formCheckinDay' => __('on the day of check‑in, or no‑show', 'amelia-stay'), 'newRuleHint' => __('Applies when cancelled this many days or more before check‑in.', 'amelia-stay'), 'depositHint' => __('{value}% of the total including taxes and fees, charged at booking.', 'amelia-stay'), 'depositLabel' => __('{value}% of total', 'amelia-stay'), 'columns' => __('Booking policy columns', 'amelia-stay'), 'editTableHint' => __('Choose which columns to show and drag to reorder them. Name stays visible and fixed.', 'amelia-stay'), 'chooseFee' => __('Choose a fee', 'amelia-stay'), 'anytimeNoShow' => __('Any time, or no-show', 'amelia-stay'), 'fromParent' => __('From {name}', 'amelia-stay'), 'active' => __('Active', 'amelia-stay'), 'inactive' => __('Inactive', 'amelia-stay'));
    }
    /**
     * Booking policy details drawer copy.
     *
     * @return array<string, string>
     */
    private static function drawer(): array
    {
        return array('editTitle' => __('Edit booking policy', 'amelia-stay'), 'ratePlans' => __('Rate plans', 'amelia-stay'), 'drawerCollected' => __('Collected at booking', 'amelia-stay'), 'drawerDepositPercent' => __('Of the total including taxes and fees, at booking', 'amelia-stay'), 'drawerBalanceDays' => __('{days} days before check-in', 'amelia-stay'), 'drawerFree' => __('Free', 'amelia-stay'), 'drawerPercentFee' => __('{value}% of accommodation price', 'amelia-stay'), 'drawerAnytime' => __('Any time, including no-show', 'amelia-stay'), 'drawerFromDays' => __('{days} or more days before check‑in', 'amelia-stay'), 'drawerRangeDays' => __('{from}–{to} days before check‑in', 'amelia-stay'), 'drawerLastDays' => __('{from}–{to} days before check‑in, or no‑show', 'amelia-stay'), 'drawerCheckinDay' => __('On the day of check‑in, or no‑show', 'amelia-stay'), 'drawerCancellationNote' => __('Fees are calculated from the accommodation price. No-show uses the check-in day rule.', 'amelia-stay'), 'drawerDefaultPlansNote' => __('Rate plans set to Property default follow the default policy.', 'amelia-stay'), 'drawerPlansNote' => __('Delete is blocked while rate plans use this policy.', 'amelia-stay'), 'drawerNoPlans' => __('No rate plan uses this policy.', 'amelia-stay'), 'drawerPlansFailed' => __('Rate plans could not be loaded. Try again.', 'amelia-stay'), 'drawerBasePlan' => __('Base · {source}', 'amelia-stay'), 'drawerDerivedPlan' => __('Derived · {name} {adjustment}', 'amelia-stay'));
    }
    /**
     * One-line payment and cancellation summaries shared by selectors and drawers.
     *
     * @return array<string, string>
     */
    private static function summary(): array
    {
        return array(
            'summaryNoDeposit' => __('No deposit', 'amelia-stay'),
            'summaryFirstNight' => __('First night at booking', 'amelia-stay'),
            'summaryFullPrepayment' => __('Full prepayment at booking', 'amelia-stay'),
            /* translators: Named placeholder is the deposit percentage. */
            'summaryPercentAtBooking' => __('{value}% at booking', 'amelia-stay'),
            'summaryPayAtProperty' => __('pay at the property', 'amelia-stay'),
            'summaryPayArrival' => __('pay on arrival', 'amelia-stay'),
            /* translators: Named placeholder is the number of days before check-in. */
            'summaryPayDays' => __('pay {days} days before check‑in', 'amelia-stay'),
            'summaryBalanceAtProperty' => __('balance at the property', 'amelia-stay'),
            'summaryBalanceArrival' => __('balance on arrival', 'amelia-stay'),
            /* translators: Named placeholder is the number of days before check-in. */
            'summaryBalanceDays' => __('balance {days} days before check‑in', 'amelia-stay'),
            /* translators: Named placeholders are two summary parts joined with a middle dot. */
            'summaryPair' => __('{first} · {second}', 'amelia-stay'),
            /* translators: Named placeholder is a cancellation fee phrase. */
            'summaryAnytime' => __('{fee} at any time, including no‑show', 'amelia-stay'),
            /* translators: Named placeholders are a cancellation fee phrase and a days-before-check-in threshold. */
            'summaryUntil' => __('{fee} until {days} days before check‑in', 'amelia-stay'),
            /* translators: Named placeholder is a cancellation fee phrase. */
            'summaryThen' => __('then {fee}', 'amelia-stay'),
            /* translators: Named placeholders are a cancellation fee phrase and a days-before-check-in threshold. */
            'summaryFrom' => __('{fee} from {days} days before', 'amelia-stay'),
            /* translators: Named placeholder is the final cancellation window phrase. */
            'summaryNoShow' => __('{text}, including no‑show', 'amelia-stay'),
            'summaryFreeLower' => __('free', 'amelia-stay'),
            'summaryFullChargeLower' => __('full charge', 'amelia-stay'),
            'detailPaidAtProperty' => __('Paid at the property', 'amelia-stay'),
            /* translators: Named placeholder is the number of days before check-in. */
            'detailPaidDays' => __('Paid {days} days before check‑in', 'amelia-stay'),
            'detailPaidArrival' => __('Paid on arrival', 'amelia-stay'),
            'detailBalanceAtProperty' => __('Balance paid at the property', 'amelia-stay'),
            /* translators: Named placeholder is the number of days before check-in. */
            'detailBalanceDays' => __('Balance {days} days before check‑in', 'amelia-stay'),
            'detailBalanceArrival' => __('Balance paid on arrival', 'amelia-stay'),
            'detailNothingLeft' => __('Nothing left to pay at the property', 'amelia-stay'),
        );
    }
}
