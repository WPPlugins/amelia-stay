<?php

/**
 * Translated pricing editor validation messages.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Error;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\RatePlan\Service\PricingRestrictionPatch;
/**
 * Keeps WordPress translations outside the pure domain validator.
 */
final class PricingErrorMessages
{
    /**
     * Translate the machine-readable pricing validation reason.
     *
     * @param string $reason Domain reason.
     * @param string $field Request field the reason is about, when there is one.
     * @return string
     */
    public static function for_reason(string $reason, string $field = ''): string
    {
        switch ($reason) {
            case 'stale':
                return esc_html__('Pricing data has changed. Review a new preview and save again.', 'amelia-stay');
            case 'operation_conflict':
                return esc_html__('This operation ID was already used for different input.', 'amelia-stay');
            case 'empty_selection':
                return esc_html__('No dates match the selection.', 'amelia-stay');
            case 'explicit_override_required':
                return esc_html__('Use the explicit override editor to change a derived price.', 'amelia-stay');
            case 'parent_rate_missing':
                return esc_html__('The parent has no price for this date. Set a parent price before restoring this override.', 'amelia-stay');
            case 'cost_floor':
                return esc_html__('The effective nightly price is below the configured cost floor.', 'amelia-stay');
            case 'past_date':
                return esc_html__('Past dates cannot be edited in the property timezone.', 'amelia-stay');
            case 'invalid_scope':
                return esc_html__('The selected plan or accommodation type is unavailable in this property.', 'amelia-stay');
            case 'override_requires_derived_plan':
                return esc_html__('Only a derived rate plan can have a manual override.', 'amelia-stay');
            case 'invalid_precondition':
                return esc_html__('A current revision and a unique operation ID are required.', 'amelia-stay');
            case 'invalid_integer':
                return esc_html__('Enter an integer amount or identifier in the expected unit.', 'amelia-stay');
            case 'invalid_action':
                return esc_html__('Choose a supported pricing operation.', 'amelia-stay');
            case 'scope_too_large':
                return esc_html__('One save can change at most 50,000 nightly prices and rules, including the prices of derived rate plans. Select fewer dates or accommodation types and save the rest separately.', 'amelia-stay');
            case 'too_many_prices':
                return esc_html__('You can price up to 50 accommodation types at once. Save 50 or fewer first, then edit the rate plan to add prices for the others.', 'amelia-stay');
            case 'preview_too_long':
                return esc_html__('The preview shows at most 14 days. Select a shorter range.', 'amelia-stay');
            case 'unsupported_field':
                return sprintf(
                    /* translators: %s: name of the request field. */
                    esc_html__('This request does not accept the field “%s”.', 'amelia-stay'),
                    esc_html($field)
                );
            case 'invalid_restriction':
                return esc_html__('Use keep, set or clear for each restriction.', 'amelia-stay');
            case 'invalid_los':
                return esc_html__('Minimum stay cannot exceed maximum stay.', 'amelia-stay');
            case 'min_los_too_long':
                return sprintf(
                    /* translators: %d: longest stay that can be booked, in nights. */
                    esc_html__('The minimum stay cannot be longer than %d nights, the longest stay that can be booked.', 'amelia-stay'),
                    PricingRestrictionPatch::MAX_NEW_MIN_LOS
                );
            case 'invalid_hierarchy':
                return esc_html__('The derived rate plan relationship is invalid.', 'amelia-stay');
            case 'effective_los_conflict':
                return esc_html__('The combined minimum stay exceeds the maximum stay for at least one date and rate plan. Review the shared, parent and plan-specific limits.', 'amelia-stay');
            default:
                return esc_html(self::other_text($reason));
        }
    }
    /**
     * Text of a reason this plugin does not give.
     *
     * @param string $reason Domain reason.
     */
    private static function other_text(string $reason): string
    {
        /**
         * Filters the text of a pricing error with a reason another plugin gave.
         *
         * @param string $text   Text shown to the user, not escaped.
         * @param string $reason Machine-readable reason.
         */
        return (string) apply_filters('ameliastay_pricing_error_text', __('Pricing operation is invalid.', 'amelia-stay'), $reason);
    }
}
