<?php

/**
 * Shared admin UI translation labels.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Translations;

defined( 'ABSPATH' ) || exit;

/**
 * Shared admin UI translation labels.
 */
final class CommonLabels
{
    /**
     * Get shared UI labels.
     *
     * @return array<string, string>
     */
    public static function all(): array
    {
        return array(
            'add' => \__('Add', 'amelia-stay'),
            'apply' => \__('Apply', 'amelia-stay'),
            'areYouSureDeleteItems' => \__('Are you sure you want to delete selected items?', 'amelia-stay'),
            'backToPreviousPage' => \__('Back to previous page', 'amelia-stay'),
            'cancel' => \__('Cancel', 'amelia-stay'),
            'clear' => \__('Clear', 'amelia-stay'),
            'clearFilters' => \__('Clear filters', 'amelia-stay'),
            'close' => \__('Close', 'amelia-stay'),
            'csvDelimiter' => \__('CSV delimiter', 'amelia-stay'),
            'comma' => \__('Comma (,)', 'amelia-stay'),
            'semicolon' => \__('Semicolon (;)', 'amelia-stay'),
            'countSelected' => \__('{count} selected', 'amelia-stay'),
            'delete' => \__('Delete', 'amelia-stay'),
            'darkTheme' => \__('Dark theme', 'amelia-stay'),
            'documentation' => \__('Documentation', 'amelia-stay'),
            /* translators: Placeholder shown in place of a missing value. */
            'emptyValue' => \__('—', 'amelia-stay'),
            'export' => \__('Export', 'amelia-stay'),
            'filters' => \__('Filters', 'amelia-stay'),
            'from' => \__('From', 'amelia-stay'),
            'heading' => \__('Heading', 'amelia-stay'),
            'invalidDateRange' => \__('Choose a valid start and end date.', 'amelia-stay'),
            'invalidHexColorMessage' => \__('Enter a valid HEX color.', 'amelia-stay'),
            'lightTheme' => \__('Light theme', 'amelia-stay'),
            'mediaLibraryUnavailable' => \__('Media library is unavailable. Refresh the page and try again.', 'amelia-stay'),
            'moreActions' => \__('More actions', 'amelia-stay'),
            'noResultsFoundEmpty' => \__('No results found.', 'amelia-stay'),
            'noResultsFoundFor' => \__('No results found for', 'amelia-stay'),
            /* translators: Read by screen readers after the text of a link that opens in a new tab. */
            'opensInNewTab' => \__('(opens in a new tab)', 'amelia-stay'),
            'overlayLoadFailed' => \__('Unable to open this window', 'amelia-stay'),
            'overlayLoadRecovery' => \__('Try again. If the problem continues, refresh the page.', 'amelia-stay'),
            /* translators: Pagination, before the page number field: "Go to [ 3 ]". */
            'paginationGoTo' => \__('Go to', 'amelia-stay'),
            /* translators: Pagination, after the page size: "10/page". Keep the slash if your language uses one. */
            'paginationPageSize' => \__('/page', 'amelia-stay'),
            /* translators: Pagination, number of results. {total}: number. */
            'paginationTotal' => \__('Total {total}', 'amelia-stay'),
            /* translators: Pagination, accessible name of the page number field. */
            'paginationPage' => \__('Page', 'amelia-stay'),
            /* translators: Pagination, accessible name of the previous page button. */
            'paginationPrevious' => \__('Go to previous page', 'amelia-stay'),
            /* translators: Pagination, accessible name of the next page button. */
            'paginationNext' => \__('Go to next page', 'amelia-stay'),
            /* translators: Pagination, accessible name of a page button. {pager}: page number. */
            'paginationCurrentPage' => \__('page {pager}', 'amelia-stay'),
            /* translators: Pagination, accessible name of the button that jumps back. {pager}: number of pages. */
            'paginationPreviousPages' => \__('Previous {pager} pages', 'amelia-stay'),
            /* translators: Pagination, accessible name of the button that jumps forward. {pager}: number of pages. */
            'paginationNextPages' => \__('Next {pager} pages', 'amelia-stay'),
            'paragraph' => \__('Paragraph', 'amelia-stay'),
            'replace' => \__('Replace', 'amelia-stay'),
            'reset' => \__('Reset', 'amelia-stay'),
            'save' => \__('Save', 'amelia-stay'),
            'search' => \__('Search', 'amelia-stay'),
            'selectColumns' => \__('Select at least one column.', 'amelia-stay'),
            'settings' => \__('Settings', 'amelia-stay'),
            'sort' => \__('Sort', 'amelia-stay'),
            'support' => \__('Support', 'amelia-stay'),
            'to' => \__('To', 'amelia-stay'),
            'translate' => \__('Translate', 'amelia-stay'),
            'tryAdjustingSearch' => \__('Try adjusting your search.', 'amelia-stay'),
            'tryAgain' => \__('Try again', 'amelia-stay'),
            'uploadAvatar' => \__('Upload avatar', 'amelia-stay'),
            'validationFailed' => \__('Please correct the highlighted fields before saving.', 'amelia-stay'),
        );
    }
}
