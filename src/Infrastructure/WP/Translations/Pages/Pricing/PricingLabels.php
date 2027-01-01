<?php

/**
 * Rate calendar translations.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Translations\Pages\Pricing;

defined( 'ABSPATH' ) || exit;

/** Rate calendar UI labels. */
final class PricingLabels
{
    /**
     * Get translated pricing labels.
     *
     * @return array<string, mixed>
     */
    public static function all(): array
    {
        return array_merge(self::editor(), self::validation(), self::display(), self::restore(), self::history(), self::configuration(), self::stay_rules());
    }
    /**
     * Labels of the block check-in, block check-out and close for sale selects.
     *
     * @return array<string, string>
     */
    private static function stay_rules(): array
    {
        return array('ctaLabel' => \__('No check-in (CTA)', 'amelia-stay'), 'ctdLabel' => \__('No check-out (CTD)', 'amelia-stay'), 'stop_sell' => \__('Closed for sale', 'amelia-stay'), 'closeArrivals' => \__('Block check-in', 'amelia-stay'), 'openArrivals' => \__('Allow check-in', 'amelia-stay'), 'closeDepartures' => \__('Block check-out', 'amelia-stay'), 'openDepartures' => \__('Allow check-out', 'amelia-stay'), 'closeSales' => \__('Close for sale', 'amelia-stay'), 'openSales' => \__('Reopen for sale', 'amelia-stay'), 'stopSellHint' => \__('A parent rate plan closed this date for sale. Reopen it on that parent plan.', 'amelia-stay'), 'inheritedStopSellHint' => \__('A parent rate plan closed this date for sale. Reopen it on that parent plan.', 'amelia-stay'), 'inheritedArrivalHint' => \__('A parent rate plan closes this date to arrival or departure. Change it on that parent plan.', 'amelia-stay'));
    }
    /**
     * Get pricing configuration labels.
     *
     * @return array<string, mixed>
     */
    private static function configuration(): array
    {
        return array('taxes' => \__('Taxes & fees', 'amelia-stay'), 'tax' => \AmeliaStay\Infrastructure\WP\Translations\Pages\Pricing\PricingTaxLabels::all());
    }
    /**
     * Get editor labels.
     *
     * @return array<string, string>
     */
    private static function editor(): array
    {
        return array('title' => \__('Pricing', 'amelia-stay'), 'calendar' => \__('Rate calendar', 'amelia-stay'), 'policies' => __('Booking policies', 'amelia-stay'), 'plans' => \__('Rate plans', 'amelia-stay'), 'inheritedLosHint' => \__('The parent rate plan sets this stay length for this date. Set a value here to override it for this plan.', 'amelia-stay'), 'restrictions' => \__('Availability rules', 'amelia-stay'), 'plan' => \__('Rate plan', 'amelia-stay'), 'types' => \__('Accommodation types', 'amelia-stay'), 'type' => \__('Accommodation', 'amelia-stay'), 'typeHeader' => \__('Accommodation type', 'amelia-stay'), 'allTypes' => \__('All types', 'amelia-stay'), 'editDate' => \__('Edit date', 'amelia-stay'), 'legend' => \__('Legend', 'amelia-stay'), 'settings' => \__('View settings', 'amelia-stay'), 'date' => \__('Date', 'amelia-stay'), 'editBaseInline' => \__('Edit base price inline', 'amelia-stay'), 'inlineSummary' => \__('{type} · {date} · Base {base} · Nightly {effective}', 'amelia-stay'), 'inlineSummaryEqual' => \__('{type} · {date} · Nightly {effective}', 'amelia-stay'), 'inlineSave' => \__('Save', 'amelia-stay'), 'discardTitle' => \__('Discard price change?', 'amelia-stay'), 'discardDescription' => \__('This price has not been saved. Discard the change and continue?', 'amelia-stay'), 'keepEditing' => \__('Keep editing', 'amelia-stay'), 'discard' => \__('Discard change', 'amelia-stay'), 'finishInlineSave' => \__('Finish saving this price before changing the calendar.', 'amelia-stay'), 'editOverride' => \__('Edit override', 'amelia-stay'), 'restore' => \__('Restore derived rate', 'amelia-stay'), 'override' => \__('Manual override', 'amelia-stay'), 'derived' => \__('Derived', 'amelia-stay'), 'missing' => \__('Not set', 'amelia-stay'), 'base' => \__('Base nightly price ({currency})', 'amelia-stay'), 'baseShort' => \__('Base', 'amelia-stay'), 'baseVaries' => \__('Base varies by date', 'amelia-stay'), 'basePartial' => \__('Base missing on some dates', 'amelia-stay'), 'baseMissing' => \__('Base not set', 'amelia-stay'), 'effective' => \__('Final nightly price', 'amelia-stay'), 'baseCalculation' => \__('Base {amount} × {day} rule {multiplier}', 'amelia-stay'), 'oneOverridePreserved' => \__('1 manual override preserved', 'amelia-stay'), 'preview' => \__('Nightly price preview', 'amelia-stay'), 'saveRate' => \__('Save rate', 'amelia-stay'), 'saveRestrictions' => \__('Save availability rules', 'amelia-stay'), 'rates' => \__('Rates', 'amelia-stay'), 'close' => \__('Close', 'amelia-stay'), 'cancel' => \__('Cancel', 'amelia-stay'), 'save' => \__('Save changes', 'amelia-stay'), 'retry' => \__('Retry', 'amelia-stay'), 'loading' => \__('Loading…', 'amelia-stay'), 'noData' => \__('No rates to display', 'amelia-stay'), 'noDataDescription' => \__('Add accommodation types and a flat rate plan to start editing nightly prices.', 'amelia-stay'), 'loadFailed' => \__('Unable to load pricing data. Please try again.', 'amelia-stay'), 'previewFailed' => \__('Unable to calculate the preview.', 'amelia-stay'), 'saveFailed' => \__('Unable to save changes. Your input has been kept.', 'amelia-stay'), 'saved' => \__('Pricing updated.', 'amelia-stay'), 'refreshFailed' => \__('Changes were saved, but the calendar could not refresh. Retry loading the calendar.', 'amelia-stay'), 'stale' => \__('Pricing changed while you were editing. Review the refreshed preview and save again.', 'amelia-stay'), 'unknown' => \__('The result could not be confirmed. Retry the same operation to safely check and complete it.', 'amelia-stay'), 'amountInvalid' => \__('Enter a valid base amount with up to two decimal places.', 'amelia-stay'), 'keep' => \__('Keep existing', 'amelia-stay'), 'set' => \__('Set value', 'amelia-stay'), 'clear' => \__('Clear', 'amelia-stay'));
    }
    /**
     * Get field validation labels.
     *
     * @return array<string, string>
     */
    private static function validation(): array
    {
        return array('stayInvalid' => \__('Enter a whole number of nights: 1 to 90 for the minimum stay, 1 to 255 for the maximum stay.', 'amelia-stay'), 'stayOrder' => \__('Maximum stay must be at least the minimum stay.', 'amelia-stay'));
    }
    /**
     * Get display labels.
     *
     * @return array<string, string>
     */
    private static function display(): array
    {
        return array('cta' => \__('CTA', 'amelia-stay'), 'ctd' => \__('CTD', 'amelia-stay'), 'stopSell' => \__('Closed for sale', 'amelia-stay'), 'min_los' => \__('Minimum stay', 'amelia-stay'), 'max_los' => \__('Maximum stay', 'amelia-stay'), 'scope' => \__('Applies to', 'amelia-stay'), 'scopePlan' => \__('Selected rate plan', 'amelia-stay'), 'scopeType' => \__('All rate plans for this type', 'amelia-stay'), 'scopeWarningTitle' => \__('Rules for all rate plans', 'amelia-stay'), 'scopeTypeHint' => \__('Changes apply to all rate plans for this accommodation type on this date. Plan-specific rules are preserved.', 'amelia-stay'), 'sharedRestrictions' => \__('Rules for all rate plans', 'amelia-stay'), 'sharedRestrictionsHint' => \__('These rules apply to all rate plans. Plan-specific rules can add stricter limits. Clearing a rule here does not remove a rule set for all rate plans.', 'amelia-stay'), 'restrictionPreview' => \__('Availability rule preview', 'amelia-stay'), 'restriction' => \__('Rule', 'amelia-stay'), 'previewCta' => \__('No check-in', 'amelia-stay'), 'previewCtd' => \__('No check-out', 'amelia-stay'), 'noLimit' => \__('No limit', 'amelia-stay'), 'unchangedRestrictions' => \__('Still applies', 'amelia-stay'), 'effectiveRestrictionsUnchanged' => \__('Effective availability rules stay unchanged.', 'amelia-stay'), 'noRestrictionChanges' => \__('No availability rule changes for this date.', 'amelia-stay'), 'restrictionHint' => \__('The minimum stay applies to guests arriving on this date. No stay can be longer than 90 nights, even if the maximum stay is higher.', 'amelia-stay'), 'keepHint' => \__('Fields set to “Keep existing” remain unchanged. Existing bookings are not affected.', 'amelia-stay'), 'derivedUpdateHint' => \__('Linked derived rate plans update automatically. Manual overrides are preserved.', 'amelia-stay'), 'dowHint' => \__('Day-of-week adjustments are applied to the base nightly price.', 'amelia-stay'), 'dow' => \__('DOW {percent}%', 'amelia-stay'), 'selectionNights' => \__('1 night | {count} nights', 'amelia-stay'), 'protected' => \__('{count} manual overrides preserved', 'amelia-stay'), 'remaining' => \__('Remaining accommodations', 'amelia-stay'), 'los' => \__('Min / max stay', 'amelia-stay'), 'losSettings' => \__('Minimum / maximum stay', 'amelia-stay'), 'occupancy' => \__('Occupancy percentage', 'amelia-stay'), 'occupancyDescription' => \__('Show daily occupancy for the whole property.', 'amelia-stay'), 'remainingDescription' => \__('Show remaining accommodations for each accommodation type.', 'amelia-stay'), 'losDescription' => \__('Show minimum and maximum stay in nights.', 'amelia-stay'), 'settingsTitle' => \__('Rate calendar settings', 'amelia-stay'), 'settingsSubtitle' => \__('Customize your rate calendar view. These settings are personal to you.', 'amelia-stay'), 'display' => \__('Calendar display', 'amelia-stay'), 'left' => \__('{count} left', 'amelia-stay'), 'occupancyValue' => \__('{value}% occupancy', 'amelia-stay'), 'losValue' => \__('Min {min} / max {max}', 'amelia-stay'), 'priceHeader' => \__('Effective nightly price · {currency}', 'amelia-stay'), 'night' => \__('/ night', 'amelia-stay'), 'before' => \__('Before', 'amelia-stay'), 'after' => \__('After', 'amelia-stay'), 'change' => \__('Pricing updated', 'amelia-stay'), 'noChange' => \__('No price change for this date.', 'amelia-stay'), 'restrictionsLegend' => \__('AVAILABILITY RULES', 'amelia-stay'), 'pricingLegend' => \__('PRICING INDICATORS', 'amelia-stay'), 'ctaMeaning' => \__('No check-in', 'amelia-stay'), 'ctdMeaning' => \__('No check-out', 'amelia-stay'), 'stopSellMeaning' => \__('Closed for sale', 'amelia-stay'), 'minMaxMarker' => \__('2 / —', 'amelia-stay'), 'minMaxMeaning' => \__('Stay length', 'amelia-stay'), 'dowMeaning' => \__('Day-of-week adjustment', 'amelia-stay'), 'derivedMeaning' => \__('Derived rate', 'amelia-stay'), 'overrideMarker' => \__('Override', 'amelia-stay'), 'missingMeaning' => \__('Missing price', 'amelia-stay'), 'minMaxDescription' => \__("Nights; minimum checked on arrival.\n— means no maximum.", 'amelia-stay'), 'ctaDescription' => \__('Existing stays may continue.', 'amelia-stay'), 'ctdDescription' => \__('On this date.', 'amelia-stay'), 'stopSellDescription' => \__('For this accommodation type and rate plan.', 'amelia-stay'), 'dowDescription' => \__('Included in the nightly price.', 'amelia-stay'), 'derivedDescription' => \__('Calculated from a parent rate plan.', 'amelia-stay'), 'overrideDescription' => \__('Fixed price; parent changes do not apply.', 'amelia-stay'), 'missingDescription' => \__('No nightly price has been set.', 'amelia-stay'), 'past' => \__('Past dates cannot be edited.', 'amelia-stay'));
    }
    /**
     * Get override and restore labels.
     *
     * @return array<string, string>
     */
    private static function restore(): array
    {
        return array('manualBase' => \__('Manual base price ({currency})', 'amelia-stay'), 'overrideBase' => \__('Override base price ({currency})', 'amelia-stay'), 'createOverrideHint' => \__('This price is derived from its parent plan. Saving a manual price creates an override.', 'amelia-stay'), 'saveOverride' => \__('Save override', 'amelia-stay'), 'overrideHint' => \__('Parent price changes do not affect this override.', 'amelia-stay'), 'calculatedPrice' => \__('Calculated price: {amount}', 'amelia-stay'), 'removeOverride' => \__('Remove override', 'amelia-stay'), 'removeOverrideHint' => \__('Removing the override restores this rate.', 'amelia-stay'), 'restoreRate' => \__('Restore rate', 'amelia-stay'), 'back' => \__('Back', 'amelia-stay'), 'parentMissingTitle' => \__('Parent price is missing', 'amelia-stay'), 'restoreDescription' => \__('Removes the manual override for this night. Future changes to the parent rate will apply again.', 'amelia-stay'), 'costFloorApplied' => \__('Cost floor: {amount}', 'amelia-stay'));
    }
    /**
     * Get yes/no labels shared by the restriction preview.
     *
     * @return array<string, string>
     */
    private static function history(): array
    {
        return array('yes' => \__('Yes', 'amelia-stay'), 'no' => \__('No', 'amelia-stay'));
    }
}
