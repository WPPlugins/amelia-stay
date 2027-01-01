<?php

/**
 * Property page translation labels.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Translations\Pages\Property;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\WP\Translations\TranslationSupport;
/**
 * Property page translation labels.
 */
final class PropertyLabels
{
    /**
     * Get property labels.
     *
     * @return array<string, mixed>
     */
    public static function all(): array
    {
        return array('title' => \__('Property', 'amelia-stay'), 'general' => \AmeliaStay\Infrastructure\WP\Translations\Pages\Property\PropertyGeneralLabels::all(), 'tabs' => array('general' => \__('General', 'amelia-stay'), 'accommodationTypes' => \__('Accommodation types', 'amelia-stay'), 'accommodations' => \__('Accommodations', 'amelia-stay'), 'amenities' => \__('Amenities', 'amelia-stay')), 'accommodationTypes' => self::accommodation_types(), 'accommodations' => \AmeliaStay\Infrastructure\WP\Translations\Pages\Property\AccommodationLabels::all(), 'amenities' => self::amenities());
    }
    /**
     * Get amenity catalog labels.
     *
     * @return array<string, mixed>
     */
    private static function amenities(): array
    {
        return array('search' => \__('Search amenities', 'amelia-stay'), 'amenity' => \__('Amenity', 'amelia-stay'), 'filters' => array('category' => \__('Category', 'amelia-stay'), 'type' => \__('Type', 'amelia-stay'), 'predefined' => \__('Predefined', 'amelia-stay'), 'custom' => \__('Custom', 'amelia-stay')), 'actions' => array('delete' => \__('Delete', 'amelia-stay'), 'edit' => \__('Edit', 'amelia-stay'), 'editTable' => \__('Edit table', 'amelia-stay')), 'empty' => array('title' => \__('No amenities yet', 'amelia-stay'), 'subtitle' => \__('Create a custom amenity for your accommodation catalog.', 'amelia-stay'), 'filteredTitle' => \__('No amenities found', 'amelia-stay'), 'filteredSubtitle' => \__('Try adjusting your search or filters.', 'amelia-stay')), 'editTable' => array('title' => \__('Edit amenities table', 'amelia-stay'), 'subtitle' => \__('Choose which amenity columns are visible and reorder them.', 'amelia-stay')), 'form' => array('addTitle' => \__('Add amenity', 'amelia-stay'), 'editTitle' => \__('Edit amenity', 'amelia-stay'), 'name' => \__('Name', 'amelia-stay'), 'category' => \__('Category', 'amelia-stay'), 'nameInput' => \__('Amenity name', 'amelia-stay'), 'categoryInput' => \__('Select category', 'amelia-stay')), 'validation' => array('nameRequired' => \__('Name is required.', 'amelia-stay'), 'nameMax' => \__('Name must be 200 characters or fewer.', 'amelia-stay'), 'nameTaken' => \__('An amenity with this name or slug already exists.', 'amelia-stay'), 'categoryRequired' => \__('Category is required.', 'amelia-stay')), 'deleteDialog' => array('title' => \__('Delete amenity', 'amelia-stay'), 'subtitle' => \__('This amenity will be removed from your list.', 'amelia-stay')), 'messages' => array('categoriesLoadFailed' => \__('Amenity categories could not be loaded.', 'amelia-stay'), 'created' => \__('Amenity created.', 'amelia-stay'), 'deleted' => \__('Amenity deleted.', 'amelia-stay'), 'deleteFailed' => \__('Amenity could not be deleted.', 'amelia-stay'), 'inUse' => \__('This amenity cannot be deleted while it is assigned to an accommodation type.', 'amelia-stay'), 'loadFailed' => \__('Amenities could not be loaded.', 'amelia-stay'), 'saveFailed' => \__('Amenity could not be saved.', 'amelia-stay'), 'updated' => \__('Amenity updated.', 'amelia-stay')), 'values' => array('custom' => \__('Custom', 'amelia-stay'), 'predefined' => \__('Predefined', 'amelia-stay'), 'notUsed' => \__('Not used', 'amelia-stay'), 'usageOne' => \__('Used by {count} accommodation type', 'amelia-stay'), 'usageMany' => \__('Used by {count} accommodation types', 'amelia-stay')));
    }
    /**
     * Get accommodation type tab labels.
     *
     * @return array<string, mixed>
     */
    private static function accommodation_types(): array
    {
        return array('noPrice' => \__('No price', 'amelia-stay'), 'noPriceTitle' => \__('{name} created. It has no price yet', 'amelia-stay'), 'noPriceBody' => \__("Guests can't book {name} until it has a nightly price. Set its prices in the base rate plan.", 'amelia-stay'), 'setPrices' => \__('Set prices', 'amelia-stay'), 'search' => \__('Search accommodation types', 'amelia-stay'), 'accommodationType' => \__('Accommodation type', 'amelia-stay'), 'mobile' => array('occupancy' => \__('{count} max occupancy', 'amelia-stay'), 'units' => \__('{count} accommodations', 'amelia-stay')), 'filters' => array('status' => \__('Status', 'amelia-stay'), 'active' => \__('Active', 'amelia-stay'), 'inactive' => \__('Inactive', 'amelia-stay')), 'actions' => array('delete' => \__('Delete', 'amelia-stay'), 'edit' => \__('Edit', 'amelia-stay'), 'editTable' => \__('Edit table', 'amelia-stay'), 'reorder' => \__('Reorder', 'amelia-stay')), 'amenityLabels' => \AmeliaStay\Infrastructure\WP\Translations\Pages\Property\AmenityLabels::all(), 'bedTypeLabels' => self::bed_type_labels(), 'empty' => array('noPropertyTitle' => \__('No property selected', 'amelia-stay'), 'noPropertySubtitle' => \__('Select a property before managing accommodation types.', 'amelia-stay'), 'title' => \__('No accommodation types yet', 'amelia-stay'), 'filteredTitle' => \__('No accommodation types found', 'amelia-stay'), 'filteredSubtitle' => \__('Try adjusting your search or filters.', 'amelia-stay'), 'subtitle' => \__('Create accommodation types to organize accommodations, capacity, beds, and booking inventory.', 'amelia-stay')), 'editTable' => array('title' => \__('Edit accommodation type table', 'amelia-stay'), 'subtitle' => \__('Choose which accommodation type columns are visible and reorder them.', 'amelia-stay')), 'manage' => self::accommodation_type_manage(), 'deleteDialog' => array('title' => \__('Delete accommodation type', 'amelia-stay'), 'subtitle' => \__('Are you sure you want to delete {name}?', 'amelia-stay')), 'drawer' => self::accommodation_type_drawer(), 'reorderDialog' => array('title' => \__('Reorder accommodation types', 'amelia-stay'), 'description' => \__('Drag accommodation types into the order they should appear.', 'amelia-stay'), 'meta' => \__('{code} · {occupancy} max occupancy · {units} accommodations', 'amelia-stay')), 'messages' => array('bulkDeleted' => \__('{count} accommodation types deleted.', 'amelia-stay'), 'bulkDeleteFailed' => \__('{count} accommodation types could not be deleted.', 'amelia-stay'), 'deleted' => \__('Accommodation type deleted.', 'amelia-stay'), 'deleteFailed' => \__('Accommodation type could not be deleted.', 'amelia-stay'), 'loadFailed' => \__('Accommodation types could not be loaded.', 'amelia-stay'), 'loadSingleFailed' => \__('Accommodation type could not be loaded.', 'amelia-stay'), 'noProperty' => \__('Property context is required.', 'amelia-stay'), 'reordered' => \__('Accommodation types reordered.', 'amelia-stay'), 'reorderFailed' => \__('Accommodation types could not be reordered.', 'amelia-stay')), 'values' => array('active' => \__('Active', 'amelia-stay'), 'inactive' => \__('Inactive', 'amelia-stay'), 'order' => \__('#{value}', 'amelia-stay')));
    }
    /**
     * Get accommodation type drawer labels.
     *
     * @return array<string, mixed>
     */
    private static function accommodation_type_drawer(): array
    {
        return array('title' => \__('Accommodation type details', 'amelia-stay'), 'adult' => \__('{count} adult', 'amelia-stay'), 'adults' => \__('{count} adults', 'amelia-stay'), 'adultsChildren' => \__('{adults}, {children}', 'amelia-stay'), 'amenities' => \__('Amenities', 'amelia-stay'), 'baseOccupancy' => \__('Base occupancy', 'amelia-stay'), 'beds' => \__('Beds', 'amelia-stay'), 'child' => \__('{count} child', 'amelia-stay'), 'children' => \__('{count} children', 'amelia-stay'), 'code' => \__('Code', 'amelia-stay'), 'cover' => \__('Cover', 'amelia-stay'), 'description' => \__('Description', 'amelia-stay'), 'maxOccupancy' => \__('Max occupancy', 'amelia-stay'), 'photoAlt' => \__('Accommodation photo {number}', 'amelia-stay'), 'photos' => \__('Photos', 'amelia-stay'), 'size' => \__('Size', 'amelia-stay'), 'sizeValue' => array('sqm' => \__('{value} m²', 'amelia-stay'), 'sqft' => \__('{value} ft²', 'amelia-stay')), 'units' => \__('Accommodations', 'amelia-stay'));
    }
    /**
     * Get accommodation type add/edit labels.
     *
     * @return array<string, mixed>
     */
    private static function accommodation_type_manage(): array
    {
        return array('createTitle' => \__('New accommodation type', 'amelia-stay'), 'editTitle' => \__('Edit accommodation type', 'amelia-stay'), 'fields' => array('amenities' => \__('Amenities', 'amelia-stay'), 'addBed' => \__('Add bed', 'amelia-stay'), 'baseOccupancy' => \__('Base occupancy', 'amelia-stay'), 'bedConfigurations' => \__('Bed configurations', 'amelia-stay'), 'bedQuantity' => \__('Quantity', 'amelia-stay'), 'bedType' => \__('Bed type', 'amelia-stay'), 'code' => \__('Code', 'amelia-stay'), 'description' => \__('Description', 'amelia-stay'), 'maxAdults' => \__('Max adults', 'amelia-stay'), 'maxChildren' => \__('Max children', 'amelia-stay'), 'maxOccupancy' => \__('Max occupancy', 'amelia-stay'), 'name' => \__('Name', 'amelia-stay'), 'prepNightsBeforeArrival' => \__('Prep nights before arrival', 'amelia-stay'), 'shortDescription' => \__('Short description', 'amelia-stay'), 'size' => array('sqm' => \__('Size (m²)', 'amelia-stay'), 'sqft' => \__('Size (ft²)', 'amelia-stay')), 'status' => \__('Status', 'amelia-stay'), 'turnoverNightsAfterDeparture' => \__('Turnover nights after departure', 'amelia-stay')), 'menu' => array('amenities' => \__('Amenities', 'amelia-stay'), 'configuration' => \__('Configuration', 'amelia-stay'), 'details' => \__('Details', 'amelia-stay'), 'photos' => \__('Photos', 'amelia-stay')), 'amenities' => array('allCategories' => \__('All categories', 'amelia-stay'), 'categorySummary' => \__('{selected} selected / {featured} featured', 'amelia-stay'), 'copy' => \__('Copy from another type', 'amelia-stay'), 'copyDialogTitle' => \__('Copy amenities from another type', 'amelia-stay'), 'copyDialogSubtitle' => \__('The current amenity selection will be replaced when you confirm.', 'amelia-stay'), 'copyFailed' => \__('Amenities could not be copied.', 'amelia-stay'), 'copySource' => \__('Accommodation type', 'amelia-stay'), 'feature' => \__('Mark {name} as featured', 'amelia-stay'), 'featuredCount' => \__('{count} / 10 featured', 'amelia-stay'), 'featuredLimitReached' => \__('Up to 10 amenities can be featured.', 'amelia-stay'), 'loadFailed' => \__('Amenities could not be loaded.', 'amelia-stay'), 'noCopySources' => \__('There are no other accommodation types to copy from.', 'amelia-stay'), 'noResults' => \__('No amenities match these filters.', 'amelia-stay'), 'retry' => \__('Retry', 'amelia-stay'), 'search' => \__('Search amenities', 'amelia-stay'), 'showSelectedOnly' => \__('Show selected only', 'amelia-stay'), 'unfeature' => \__('Remove {name} from featured amenities', 'amelia-stay')), 'messages' => array('created' => \__('Accommodation type created.', 'amelia-stay'), 'loadFailed' => \__('Accommodation type could not be loaded.', 'amelia-stay'), 'saveFailed' => \__('Accommodation type could not be saved.', 'amelia-stay'), 'updated' => \__('Accommodation type updated.', 'amelia-stay')), 'photos' => array('clickToUpload' => \__('Click to upload', 'amelia-stay'), 'moveDown' => \__('Move down', 'amelia-stay'), 'moveUp' => \__('Move up', 'amelia-stay'), 'requirements' => \__('JPG, PNG, JPEG', 'amelia-stay'), 'search' => \__('Search photos', 'amelia-stay'), 'upload' => \__('Upload', 'amelia-stay')), 'placeholders' => array('amenities' => \__('Amenities', 'amelia-stay')), 'tooltips' => array('baseOccupancy' => \__('Default guest count used for pricing and standard setup.', 'amelia-stay'), 'maxOccupancy' => \__('Maximum guests allowed in this accommodation type.', 'amelia-stay'), 'prepNightsBeforeArrival' => \__('Extra nights blocked before the arrival date of existing bookings.', 'amelia-stay'), 'turnoverNightsAfterDeparture' => \__('Extra nights blocked after the departure date of existing bookings.', 'amelia-stay')), 'validation' => array('baseOccupancyCapacity' => \__('Base occupancy cannot exceed adult and child capacity.', 'amelia-stay'), 'baseOccupancyMax' => \__('Base occupancy cannot exceed max occupancy.', 'amelia-stay'), 'bedsRequired' => \__('At least one bed is required.', 'amelia-stay'), 'bedTypesUnique' => \__('Each bed type can only be added once.', 'amelia-stay'), 'bufferNightsAfter' => \__('Turnover nights after departure must be between 0 and 30.', 'amelia-stay'), 'bufferNightsBefore' => \__('Prep nights before arrival must be between 0 and 30.', 'amelia-stay'), 'codeInvalid' => \__('Use up to 5 letters or numbers.', 'amelia-stay'), 'descriptionMax' => \__('Description is too long.', 'amelia-stay'), 'invalidField' => \__('Please enter a valid value.', 'amelia-stay'), 'maxAdultsOccupancy' => \__('Max adults cannot exceed max occupancy.', 'amelia-stay'), 'maxGuestsOccupancy' => \__('Max adults plus max children cannot exceed max occupancy.', 'amelia-stay'), 'nameMax' => \__('Name must be 200 characters or fewer.', 'amelia-stay'), 'nameRequired' => \__('Name is required.', 'amelia-stay'), 'photosDuplicate' => \__('Each photo can only be added once.', 'amelia-stay'), 'photosInvalid' => \__('Remove invalid photos before saving.', 'amelia-stay'), 'shortDescriptionMax' => \__('Short description must be 500 characters or fewer.', 'amelia-stay'), 'size' => \__('Size must be a positive number.', 'amelia-stay'), 'statusRequired' => \__('Status is required.', 'amelia-stay')));
    }
    /**
     * Get accommodation type bed type labels.
     *
     * @return array<string, string>
     */
    private static function bed_type_labels(): array
    {
        return array('bunk' => \__('Bunk', 'amelia-stay'), 'crib' => \__('Crib', 'amelia-stay'), 'double' => \__('Double', 'amelia-stay'), 'futon' => \__('Futon', 'amelia-stay'), 'king' => \__('King', 'amelia-stay'), 'queen' => \__('Queen', 'amelia-stay'), 'single' => \__('Single', 'amelia-stay'), 'sofa_bed' => \__('Sofa bed', 'amelia-stay'), 'twin' => \__('Twin', 'amelia-stay'));
    }
    /**
     * Get accommodation type table column labels.
     *
     * @return array<string, string>
     */
    public static function accommodation_type_columns(): array
    {
        if (!TranslationSupport::can_translate()) {
            return array('baseOccupancy' => 'Base occupancy', 'beds' => 'Beds', 'code' => 'Code', 'maxOccupancy' => 'Max occupancy', 'name' => 'Name', 'number' => 'Order', 'status' => 'Status', 'units' => 'Accommodations');
        }
        return array('number' => \__('Order', 'amelia-stay'), 'name' => \__('Name', 'amelia-stay'), 'code' => \__('Code', 'amelia-stay'), 'beds' => \__('Beds', 'amelia-stay'), 'baseOccupancy' => \__('Base occupancy', 'amelia-stay'), 'maxOccupancy' => \__('Max occupancy', 'amelia-stay'), 'units' => \__('Accommodations', 'amelia-stay'), 'status' => \__('Status', 'amelia-stay'));
    }
    /**
     * Get amenity table column labels.
     *
     * @return array<string, string>
     */
    public static function amenity_columns(): array
    {
        if (!TranslationSupport::can_translate()) {
            return array('name' => 'Name', 'category' => 'Category', 'type' => 'Type', 'usage' => 'Usage');
        }
        return array('name' => \__('Name', 'amelia-stay'), 'category' => \__('Category', 'amelia-stay'), 'type' => \__('Type', 'amelia-stay'), 'usage' => \__('Usage', 'amelia-stay'));
    }
}
