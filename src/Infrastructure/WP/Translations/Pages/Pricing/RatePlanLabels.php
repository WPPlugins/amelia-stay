<?php

/**
 * Rate plan management translations.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Translations\Pages\Pricing;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\WP\Translations\MealPlanLabels;
use AmeliaStay\Infrastructure\WP\Translations\TranslationSupport;
/** Labels shared by rate plan lists, drawers and forms. */
final class RatePlanLabels
{
    /**
     * All labels.
     *
     * @return array<string, string>
     */
    public static function all(): array
    {
        return array_merge(self::columns(), self::listing(), self::general(), self::meal_plans(), self::prices(), self::booking(), self::drawer());
    }
    /**
     * Table labels without triggering translations during plugin bootstrap.
     *
     * @return array<string, string>
     */
    public static function columns(): array
    {
        if (!TranslationSupport::can_translate()) {
            return array('name' => 'Name', 'type' => 'Type', 'formula' => 'Parent / formula', 'policy' => 'Booking policy', 'status' => 'Status', 'visibility' => 'Visibility');
        }
        return array('name' => \__('Name', 'amelia-stay'), 'type' => \__('Type', 'amelia-stay'), 'formula' => \__('Parent / formula', 'amelia-stay'), 'policy' => \__('Booking policy', 'amelia-stay'), 'status' => \__('Status', 'amelia-stay'), 'visibility' => \__('Visibility', 'amelia-stay'));
    }
    /**
     * List labels.
     *
     * @return array<string, string>
     */
    private static function listing(): array
    {
        return array(
            'singular' => \__('Rate plan', 'amelia-stay'),
            'title' => \__('Rate plans', 'amelia-stay'),
            'new' => \__('New rate plan', 'amelia-stay'),
            'search' => \__('Search rate plans', 'amelia-stay'),
            'base' => \__('Base', 'amelia-stay'),
            'derived' => \__('Derived', 'amelia-stay'),
            'active' => \__('Active', 'amelia-stay'),
            'inactive' => \__('Inactive', 'amelia-stay'),
            'public' => \__('Public', 'amelia-stay'),
            'private' => \__('Private', 'amelia-stay'),
            'openCalendar' => \__('Open calendar', 'amelia-stay'),
            'edit' => \__('Edit', 'amelia-stay'),
            'duplicate' => \__('Duplicate', 'amelia-stay'),
            'duplicateTitle' => \__('Duplicate rate plan', 'amelia-stay'),
            'duplicateHint' => \__('Review the copied settings and initial prices before creating this plan. Calendar changes, availability rules and linked derived plans are not copied.', 'amelia-stay'),
            /* translators: Named placeholder is replaced with the source plan name. */
            'copyName' => \__('{name} (copy)', 'amelia-stay'),
            'delete' => \__('Delete', 'amelia-stay'),
            'deleteTitle' => \__('Delete rate plan?', 'amelia-stay'),
            'deleteHint' => \__('This removes the plan from sale. Existing bookings are preserved. Linked derived plans become base plans.', 'amelia-stay'),
            'empty' => \__('No rate plans yet', 'amelia-stay'),
            'emptyHint' => \__('Create a base rate plan to set your nightly prices.', 'amelia-stay'),
            'noResults' => \__('No matching rate plans', 'amelia-stay'),
            'noResultsHint' => \__('Try another search or clear the filters.', 'amelia-stay'),
            'allStatuses' => \__('All statuses', 'amelia-stay'),
            'allTypes' => \__('All types', 'amelia-stay'),
            'columns' => \__('Edit table', 'amelia-stay'),
            'export' => \__('Export', 'amelia-stay'),
            'propertyDefault' => \__('Property default', 'amelia-stay'),
            'managePolicies' => \__('Manage booking policies', 'amelia-stay'),
            'policyUnavailable' => \__('Booking policy unavailable', 'amelia-stay'),
            'setupPending' => \__('Setup incomplete', 'amelia-stay'),
            'noProperty' => \__('Select a property to manage rate plans.', 'amelia-stay'),
            'loadFailed' => \__('Could not load rate plans.', 'amelia-stay'),
            'saveFailed' => \__('Could not save your changes.', 'amelia-stay'),
            'saved' => \__('Rate plan saved.', 'amelia-stay'),
            'deleted' => \__('Rate plan deleted.', 'amelia-stay'),
            'retry' => \__('Retry', 'amelia-stay'),
            'cancel' => \__('Cancel', 'amelia-stay'),
            'close' => \__('Close', 'amelia-stay'),
            'save' => \__('Save changes', 'amelia-stay'),
            'next' => \__('Continue', 'amelia-stay'),
            'back' => \__('Back', 'amelia-stay'),
            'finish' => \__('Create rate plan', 'amelia-stay'),
            'finishLater' => \__('Finish later', 'amelia-stay'),
            'resume' => \__('Finish setup', 'amelia-stay'),
            'general' => \__('General', 'amelia-stay'),
            'prices' => \__('Prices', 'amelia-stay'),
            'pricing' => \__('Pricing', 'amelia-stay'),
            'booking' => \__('Booking conditions', 'amelia-stay'),
            'review' => \__('Review', 'amelia-stay'),
            'restrictions' => \__('Availability rules', 'amelia-stay'),
        );
    }
    /**
     * General labels.
     *
     * @return array<string, string>
     */
    private static function general(): array
    {
        return array(
            'choose' => \__('Choose plan type', 'amelia-stay'),
            'chooseHint' => \__('Start with a base plan or calculate prices from another plan.', 'amelia-stay'),
            /* translators: Named placeholder is replaced with the parent plan name. */
            'derivedFrom' => \__('Derived · from {name}', 'amelia-stay'),
            'ownPrices' => \__('Own prices', 'amelia-stay'),
            'baseHint' => \__('Set nightly prices for each accommodation type.', 'amelia-stay'),
            'derivedHint' => \__('Calculate prices from a parent plan using a percentage or fixed adjustment.', 'amelia-stay'),
            'change' => \__('Change', 'amelia-stay'),
            'planName' => \__('Plan name', 'amelia-stay'),
            'mealPlan' => \__('Meal plan', 'amelia-stay'),
            'mealPlanHint' => \__('Shown to guests next to this rate in the booking form. It does not change the price.', 'amelia-stay'),
            'mealPlanNotSet' => \__('Not set', 'amelia-stay'),
            'description' => \__('Guest-facing description', 'amelia-stay'),
            'currency' => \__('Currency', 'amelia-stay'),
            'currencyHint' => \__('Set in property settings', 'amelia-stay'),
            'typeLocked' => \__('The type can’t be changed after the plan is created.', 'amelia-stay'),
            'required' => \__('This field is required.', 'amelia-stay'),
            'invalid' => \__('Check the highlighted fields.', 'amelia-stay'),
            'unsavedTitle' => \__('Discard changes?', 'amelia-stay'),
            'unsavedHint' => \__('Your unsaved changes will be lost.', 'amelia-stay'),
            'discard' => \__('Discard changes', 'amelia-stay'),
            'keepEditing' => \__('Keep editing', 'amelia-stay'),
            'parent' => \__('Parent plan', 'amelia-stay'),
            'adjustment' => \__('Adjustment', 'amelia-stay'),
            'decrease' => \__('Decrease', 'amelia-stay'),
            'increase' => \__('Increase', 'amelia-stay'),
            'percentage' => \__('Percentage', 'amelia-stay'),
            'fixed' => \__('Fixed amount', 'amelia-stay'),
            'floor' => \__('Cost floor', 'amelia-stay'),
            'floorHint' => \__('Price will never drop below this.', 'amelia-stay'),
            'cascade' => \__('Close with parent plan', 'amelia-stay'),
            'cascadeHint' => \__('When the parent is closed for sale, this plan closes too.', 'amelia-stay'),
            'preview' => \__('Price preview', 'amelia-stay'),
            'previewDate' => \__('Preview date', 'amelia-stay'),
            'previewDayHint' => \__('Compare all accommodation types for the selected night.', 'amelia-stay'),
            'previewHint' => \__('Uses the parent’s effective nightly prices, including its day-of-week adjustments.', 'amelia-stay'),
            'previewMissing' => \__('No parent prices for these dates. Set parent prices in the rate calendar.', 'amelia-stay'),
            'floorApplied' => \__('Cost floor applied', 'amelia-stay'),
            'parentPrice' => \__('Parent price', 'amelia-stay'),
            'effectivePrice' => \__('Effective price', 'amelia-stay'),
            'previewStale' => \__('Preview is out of date. Refresh it before saving.', 'amelia-stay'),
            'refreshPreview' => \__('Refresh preview', 'amelia-stay'),
            'noParent' => \__('Create an active base plan before adding a derived plan.', 'amelia-stay'),
        );
    }
    /**
     * Meal plan option labels from the shared source, keyed `mealPlanRoomOnly`, `mealPlanBreakfast` and so on.
     *
     * @return array<string, string>
     */
    private static function meal_plans(): array
    {
        $labels = array();
        foreach (MealPlanLabels::all() as $key => $label) {
            $labels['mealPlan' . \str_replace('_', '', \ucwords($key, '_'))] = $label;
        }
        return $labels;
    }
    /**
     * Prices labels.
     *
     * @return array<string, string>
     */
    private static function prices(): array
    {
        return array(
            'accommodation' => \__('Accommodation type', 'amelia-stay'),
            'pricePerNight' => \__('Price / night', 'amelia-stay'),
            'selectAccommodationsHint' => \__('Select accommodation types to enter nightly prices.', 'amelia-stay'),
            'accommodations' => \__('Accommodation types', 'amelia-stay'),
            'firstNight' => \__('First night', 'amelia-stay'),
            'lastNight' => \__('Last night', 'amelia-stay'),
            'coverageHint' => \__('Sets initial nightly prices for this date range, including both dates. This does not limit the plan’s validity or change prices outside the range.', 'amelia-stay'),
            'editCoverageHint' => \__('Changes apply only to the selected accommodation types and date range. Existing prices within this range will be replaced; prices outside it remain unchanged.', 'amelia-stay'),
            'nightly' => \__('Nightly prices', 'amelia-stay'),
            'nightlyHint' => \__('Leave a price blank to keep it unset. Zero is not a valid nightly price.', 'amelia-stay'),
            'noPrice' => \__('No price', 'amelia-stay'),
            'dow' => \__('Day-of-week adjustments', 'amelia-stay'),
            'dowHint' => \__('Adjust each night by a percentage of the base price.', 'amelia-stay'),
            'editDowHint' => \__('Adjust each night by a percentage of the base price. Applies to nights priced from now on.', 'amelia-stay'),
            'dowKeepsPricesTitle' => \__('Nights that already have a price keep it', 'amelia-stay'),
            'dowKeepsPricesHint' => \__('To use the new percentages for them, select the accommodation types and dates above and enter the nightly price.', 'amelia-stay'),
            /* translators: Named placeholders describe one nightly price calculation. */
            'weekdayExample' => \__('{name} · {day}: {basePrice} {sign} {percentage} = {result}', 'amelia-stay'),
            'example' => \__('Example nightly prices', 'amelia-stay'),
            'positivePrice' => \__('Enter an amount greater than zero, with at most two decimal places.', 'amelia-stay'),
            'tooManyTypes' => \__('You can price up to 50 accommodation types at once. Select 50 or fewer, save, then edit the rate plan to add prices for the others.', 'amelia-stay'),
            'invalidRange' => \__('Choose a range of up to 365 nights, starting today or later.', 'amelia-stay'),
            'invalidDow' => \__('Enter a percentage between −99.99% and 1000%, with at most two decimal places.', 'amelia-stay'),
            'invalidAdjustment' => \__('Enter a valid adjustment.', 'amelia-stay'),
            'coverage' => \__('Price coverage', 'amelia-stay'),
            'noCoverage' => \__('No saved initial coverage. Manage existing nightly prices in the rate calendar.', 'amelia-stay'),
            'preserved' => \__('Manual overrides and existing bookings are preserved.', 'amelia-stay'),
            'savedPlan' => \__('Rate plan saved', 'amelia-stay'),
            'recoveryTitle' => \__('Plan created, prices not saved', 'amelia-stay'),
            'pricesFailed' => \__('Prices weren’t saved', 'amelia-stay'),
            'recoveryHint' => \__('Your plan and price inputs are saved. Retry now or finish setup later from the rate plan list.', 'amelia-stay'),
            'editSetup' => \__('Edit setup', 'amelia-stay'),
            'editSetupHint' => \__('Initial prices haven’t been applied yet. Review the details and save to finish setup.', 'amelia-stay'),
            'unknownResult' => \__('The result could not be confirmed. Retry this same request to safely check its outcome.', 'amelia-stay'),
            'stale' => \__('Prices changed since your preview. Review the latest prices before saving again.', 'amelia-stay'),
            'setupStale' => \__('Another administrator changed this setup. Reload it before continuing.', 'amelia-stay'),
            'reload' => \__('Reload setup', 'amelia-stay'),
            'planInfo' => \__('Plan information', 'amelia-stay'),
            'linked' => \__('Linked derived plans', 'amelia-stay'),
            'priceProtection' => \__('Price protection', 'amelia-stay'),
        );
    }
    /**
     * Drawer labels.
     *
     * @return array<string, string>
     */
    private static function drawer(): array
    {
        return array(
            'descriptionLabel' => \__('Description', 'amelia-stay'),
            'noPricesSet' => \__('Initial prices not saved', 'amelia-stay'),
            'pendingPricesHint' => \__('Finish setup to apply the saved initial prices. Any existing nightly prices remain unchanged.', 'amelia-stay'),
            /* translators: Named placeholder is replaced with the property default booking policy name. */
            'currentlyPolicy' => \__('Currently {name}', 'amelia-stay'),
            'defaultUnset' => \__('No default booking policy set', 'amelia-stay'),
            'derivedPlan' => \__('Derived plan', 'amelia-stay'),
            'editPlan' => \__('Edit rate plan', 'amelia-stay'),
            'priceCalculation' => \__('Price calculation', 'amelia-stay'),
            /* translators: Named placeholder is replaced with the formatted minimum nightly price. */
            'minimumNightlyPrice' => \__('Minimum nightly price: {value}', 'amelia-stay'),
            'parentWeekdays' => \__('Nightly price with weekday rules', 'amelia-stay'),
            'shownPublic' => \__('Shown in the booking engine', 'amelia-stay'),
            'hiddenPublic' => \__('Hidden from the booking engine', 'amelia-stay'),
            'parentShort' => \__('Parent', 'amelia-stay'),
            'thisPlan' => \__('This plan', 'amelia-stay'),
            'on' => \__('On', 'amelia-stay'),
            'off' => \__('Off', 'amelia-stay'),
            'noLinked' => \__('No derived plans use this plan yet.', 'amelia-stay'),
            'linkedHint' => \__('Price changes on this plan update its derived plans. Derived plans set to Close with parent plan also close when this plan is closed for sale.', 'amelia-stay'),
            /* translators: Named placeholder is replaced with the parent plan name. */
            'fromParent' => \__('From {name}', 'amelia-stay'),
            /* translators: Named placeholder is replaced with the multiplication factor. */
            'factorFormula' => \__('Parent × {value}', 'amelia-stay'),
            /* translators: Named placeholder is replaced with the signed currency adjustment. */
            'fixedFormula' => \__('Parent {value}', 'amelia-stay'),
            /* translators: Named placeholder is replaced with the parent plan name. */
            'inheritedWeekdays' => \__('Weekday rules are inherited from {name} and applied once, before this plan’s adjustment. Manual overrides remain unchanged.', 'amelia-stay'),
            /* translators: Named placeholder is replaced with the number of days. */
            'noticeDays' => \__('{value} day | {value} days', 'amelia-stay'),
        );
    }
    /**
     * Booking labels.
     *
     * @return array<string, string>
     */
    private static function booking(): array
    {
        return array(
            'advance' => \__('Minimum advance notice', 'amelia-stay'),
            'advanceHint' => \__('How far in advance guests must book, in days or hours. Enter 0 for no minimum advance notice.', 'amelia-stay'),
            'advanceUnit' => \__('Advance notice unit', 'amelia-stay'),
            'days' => \__('Days', 'amelia-stay'),
            'hours' => \__('Hours', 'amelia-stay'),
            'activeHint' => \__('Allow this plan to be used for new bookings.', 'amelia-stay'),
            'publicBooking' => \__('Visible in public booking engine', 'amelia-stay'),
            'publicHint' => \__('Guests can find and book this plan on your website. Turn it off for plans you book only from the admin.', 'amelia-stay'),
            'policyHint' => \__('Use the property default or choose a booking policy for this plan.', 'amelia-stay'),
            /* translators: Named placeholder is replaced with the property default booking policy name. */
            'propertyDefaultNamed' => \__('Property default · {name}', 'amelia-stay'),
            'propertyDefaultUnset' => \__('Property default · not set', 'amelia-stay'),
            'propertyDefaultFollows' => \__('Follows the property default, also when it changes later.', 'amelia-stay'),
            'noDefaultTitle' => \__('This property has no default booking policy', 'amelia-stay'),
            'noDefaultHint' => \__('Rate plans set to Property default can’t be booked and are hidden from the booking engine until a default is set. Choose a booking policy for this rate plan, or set a property default.', 'amelia-stay'),
            'restrictionsHint' => \__('Set date rules (minimum and maximum stay, no check-in, no check-out, closed for sale) in the rate calendar. Minimum advance notice is set here, on the rate plan.', 'amelia-stay'),
            'openRestrictions' => \__('Manage availability rules', 'amelia-stay'),
            'reviewHint' => \__('Review your plan before creating it.', 'amelia-stay'),
            'noNotice' => \__('No minimum notice', 'amelia-stay'),
            /* translators: Named placeholders are replaced in the admin app. */
            'noticeValue' => \__('{value} hour | {value} hours', 'amelia-stay'),
            /* translators: Named placeholders are replaced in the admin app. */
            'range' => \__('{from} – {through}', 'amelia-stay'),
            'exportFailed' => \__('Failed to export rate plans.', 'amelia-stay'),
            'editTableHint' => \__('Choose visible columns and drag them into the order you prefer.', 'amelia-stay'),
            'saveUncertain' => \__('Keep this page open and retry to confirm the saved result.', 'amelia-stay'),
        );
    }
}
