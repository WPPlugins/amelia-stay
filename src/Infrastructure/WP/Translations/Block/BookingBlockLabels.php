<?php

/**
 * Labels for the Gutenberg Booking Form block editor UI.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Translations\Block;

defined( 'ABSPATH' ) || exit;

/**
 * Translated strings injected into `window.ameliaStayBookingBlock` for the block editor.
 */
final class BookingBlockLabels
{
    /**
     * Return all block editor labels.
     *
     * @return array<string, string>
     */
    public static function all(): array
    {
        return array(
            'blockTitle' => \__('Booking Form', 'amelia-stay'),
            'accommodationBlockTitle' => \__('Accommodation Page', 'amelia-stay'),
            'diviModuleTitle' => \__('Amelia Stay Booking Form', 'amelia-stay'),
            'diviModulePluralTitle' => \__('Amelia Stay Booking Forms', 'amelia-stay'),
            'diviAccommodationModuleTitle' => \__('Amelia Stay Accommodation Page', 'amelia-stay'),
            'diviAccommodationModulePluralTitle' => \__('Amelia Stay Accommodation Pages', 'amelia-stay'),
            'blockDescription' => \__('Display the Amelia Stay booking form for a property or accommodation type.', 'amelia-stay'),
            'accommodationBlockDescription' => \__('Display the Amelia Stay accommodation page with gallery, calendar, and booking box for one accommodation type.', 'amelia-stay'),
            'settingsPanelTitle' => \__('Booking target', 'amelia-stay'),
            'accommodationSettingsPanelTitle' => \__('Accommodation target', 'amelia-stay'),
            'propertyLabel' => \__('Property', 'amelia-stay'),
            'propertyHelp' => \__('Choose which property this form books, or use the default active property.', 'amelia-stay'),
            'accommodationPropertyHelp' => \__('Choose which property this accommodation belongs to, or use the default active property.', 'amelia-stay'),
            'defaultPropertyOption' => \__('Automatic (default active property)', 'amelia-stay'),
            /* translators: {name}: active default property name. */
            'defaultPropertyNamedOption' => \__('Automatic ({name})', 'amelia-stay'),
            /* translators: {id}: property ID. */
            'unavailablePropertyOption' => \__('Property #{id} (unavailable)', 'amelia-stay'),
            /* translators: {id}: property ID. */
            'unavailablePropertyNotice' => \__('The selected property (#{id}) is inactive or no longer exists. Choose an active property.', 'amelia-stay'),
            'accommodationTypeLabel' => \__('Accommodation type', 'amelia-stay'),
            'accommodationTypesLabel' => \__('Accommodation types', 'amelia-stay'),
            'accommodationTypeHelp' => \__('Show all accommodation types for the property, or lock the form to a single accommodation type.', 'amelia-stay'),
            'accommodationTypesHelp' => \__('Leave all unchecked to include all accommodation types, or select specific types to filter the form.', 'amelia-stay'),
            'singleAccommodationTypeHelp' => \__('Choose the accommodation type displayed on this page.', 'amelia-stay'),
            'allAccommodationTypesOption' => \__('All accommodation types', 'amelia-stay'),
            'selectAccommodationTypeOption' => \__('Select an accommodation type…', 'amelia-stay'),
            'selectAccommodationTypeNotice' => \__('Select an accommodation type to display its page.', 'amelia-stay'),
            'clearAccommodationTypesAction' => \__('Show all types', 'amelia-stay'),
            /* translators: {id}: accommodation type ID. */
            'unavailableAccommodationTypeOption' => \__('Accommodation type #{id} (unavailable)', 'amelia-stay'),
            /* translators: {id}: accommodation type ID. */
            'unavailableAccommodationTypeNotice' => \__('The selected accommodation type (#{id}) is inactive, deleted, or belongs to another property.', 'amelia-stay'),
            'noActivePropertyNotice' => \__('No active property found. Activate a property in Amelia Stay before publishing this form.', 'amelia-stay'),
            'noAccommodationTypesNotice' => \__('This property has no active accommodation types yet.', 'amelia-stay'),
            'openPropertiesLink' => \__('Open Property settings', 'amelia-stay'),
            'loadingOptions' => \__('Loading properties and accommodation types…', 'amelia-stay'),
            'loadingPreview' => \__('Loading booking form preview…', 'amelia-stay'),
            'loadingAccommodationPreview' => \__('Loading accommodation page preview…', 'amelia-stay'),
            'optionsError' => \__('Could not load properties and accommodation types.', 'amelia-stay'),
            'previewError' => \__('Could not load the booking form preview.', 'amelia-stay'),
            'accommodationPreviewError' => \__('Could not load the accommodation page preview.', 'amelia-stay'),
            'retryAction' => \__('Try again', 'amelia-stay'),
            /* translators: {name}: active default property name. */
            'scopeDefaultProperty' => \__('{name} (default)', 'amelia-stay'),
            'scopeUnconfigured' => \__('No active property', 'amelia-stay'),
            'duplicateWidgetNotice' => \__('Only one booking form is shown per page. Remove the extra Booking Form widget so visitors see the intended form.', 'amelia-stay'),
        );
    }
    /**
     * Return localized block inserter search keywords.
     *
     * @return list<string>
     */
    public static function keywords(): array
    {
        return array(\__('booking', 'amelia-stay'), \__('hotel', 'amelia-stay'), \__('reservation', 'amelia-stay'), \__('room', 'amelia-stay'), \__('accommodation', 'amelia-stay'), \__('amelia', 'amelia-stay'));
    }
}
