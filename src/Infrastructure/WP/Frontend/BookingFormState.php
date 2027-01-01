<?php

/**
 * Server state for the public booking form.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Frontend;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Shared\Service\IsoCountryCodes;
use AmeliaStay\Application\Catalog\Service\PublicCatalogService;
use AmeliaStay\Infrastructure\WP\Rest\Catalog\PublicCatalogPayloadBuilder;
use AmeliaStay\Infrastructure\WP\Translations\TranslationSupport;
use AmeliaStay\Infrastructure\WP\Translations\Guest\BookingFormLabels;
use AmeliaStay\Infrastructure\WP\Translations\Guest\PluralForms;
/** Builds the checkout seed without shadowing any client visibility getters. */
final class BookingFormState
{
    /**
     * @var PublicCatalogService
     */
    private PublicCatalogService $catalogs;
    /**
     * @var PublicCatalogPayloadBuilder
     */
    private PublicCatalogPayloadBuilder $payloads;
    /**
     * Constructor.
     *
     * @param PublicCatalogService        $catalogs Public catalog read.
     * @param PublicCatalogPayloadBuilder $payloads Guest-safe payload builder.
     */
    public function __construct(PublicCatalogService $catalogs, PublicCatalogPayloadBuilder $payloads)
    {
        $this->catalogs = $catalogs;
        $this->payloads = $payloads;
    }
    /**
     * Build the seed for one resolved form.
     *
     * @param BookingFormTarget      $target Resolved shortcode target.
     * @param string                 $currency Payment configuration currency.
     * @param BookingFormTarget|null $resolved Target with editor diagnostics from the same catalog read.
     * @param-out BookingFormTarget $resolved
     * @return array<string, mixed>|null Null if the property became unavailable.
     */
    public function build(\AmeliaStay\Infrastructure\WP\Frontend\BookingFormTarget $target, string $currency, ?\AmeliaStay\Infrastructure\WP\Frontend\BookingFormTarget &$resolved = null): ?array
    {
        $catalog = $this->catalogs->for_property($target->property_id());
        if (null === $catalog) {
            $resolved = $target->without_catalog(\true);
            return null;
        }
        $payload = $this->payloads->build($catalog);
        $type_ids = \array_column($payload['accommodation_types'], 'id');
        $target = $target->for_catalog($type_ids, $catalog->unpriced_accommodation_type_ids);
        $resolved = $target;
        if (!$target->is_ready()) {
            return null;
        }
        $payload['property']['timezone'] = self::timezone($payload['property']['timezone']);
        foreach ($payload['amenities'] as &$amenity) {
            $amenity['icon_symbol'] = \AmeliaStay\Infrastructure\WP\Frontend\Icons::symbol((string) $amenity['icon']);
        }
        unset($amenity);
        $single = $target->is_single();
        $mode = $catalog->property->guest_id_document_booking_form();
        return \array_merge(self::checkout($target, $currency), 'off' === $mode ? array() : array('idDocumentCountryCodes' => IsoCountryCodes::all()), self::localization((string) ($catalog->property->to_api_array()['country_code'] ?? '')), array('idDocumentMode' => $mode, 'typeIds' => $target->type_ids(), 'mode' => $single ? 'single' : 'flow', 'view' => $single ? 'room' : 'search', 'catalog' => $payload, 'preferredRatePlanId' => $target->rate_plan_id(), 'initialGuestsLabel' => self::guests_label($payload, $target->type_ids())));
    }
    /**
     * Stable first paint before hydration, including children where the catalog allows them.
     *
     * @param array<string, mixed> $catalog Guest catalog.
     * @param int[]                $type_ids Fixed accommodation types, empty for all.
     */
    private static function guests_label(array $catalog, array $type_ids): string
    {
        $types = \array_filter($catalog['accommodation_types'], static fn(array $type): bool => array() === $type_ids || \in_array($type['id'], $type_ids, \true));
        $adults = \max(1, \min(2, \max(\array_merge(array(1), \array_column($types, 'max_adults'))), \max(\array_merge(array(1), \array_column($types, 'max_occupancy')))));
        $forms = \AmeliaStay\Infrastructure\WP\Translations\Guest\BookingPluralMessages::for_count($adults);
        $label = \str_replace('{count}', (string) $adults, $forms['adults']);
        if (\max(\array_merge(array(0), \array_column($types, 'max_children'))) < 1) {
            return $label;
        }
        $children = \AmeliaStay\Infrastructure\WP\Translations\Guest\BookingPluralMessages::for_count(0);
        return \strtr(BookingFormLabels::all()['guestsSummary'], array('{adults}' => $label, '{children}' => \str_replace('{count}', '0', $children['children'])));
    }
    /**
     * Use an IANA identifier understood by the browser, never a WordPress UTC offset.
     *
     * @param string $property_timezone Configured property time zone.
     */
    private static function timezone(string $property_timezone): string
    {
        if (self::valid_timezone($property_timezone)) {
            return $property_timezone;
        }
        $site_timezone = \wp_timezone_string();
        return self::valid_timezone($site_timezone) ? $site_timezone : 'UTC';
    }
    /**
     * Accept supported region names and backward aliases, excluding offsets and abbreviations.
     *
     * @param string $timezone Candidate time-zone name.
     */
    private static function valid_timezone(string $timezone): bool
    {
        if ('UTC' !== $timezone && strpos($timezone, '/') === \false) {
            return \false;
        }
        try {
            new \DateTimeZone($timezone);
            return \true;
        } catch (\Exception $exception) {
            return \false;
        }
    }
    /**
     * Existing payment contract fields. Only a successful quote replaces these on the client.
     *
     * @param BookingFormTarget $target Resolved target.
     * @param string            $currency Property currency.
     * @return array<string, mixed>
     */
    private static function checkout(\AmeliaStay\Infrastructure\WP\Frontend\BookingFormTarget $target, string $currency): array
    {
        return array('restUrl' => \rest_url(\AMELIA_STAY_REST_NAMESPACE . '/'), 'propertyId' => $target->property_id(), 'accommodationTypeId' => $target->accommodation_type_id(), 'ratePlanId' => $target->rate_plan_id(), 'checkIn' => '', 'checkOut' => '', 'adults' => 2, 'children' => 0, 'currency' => $currency, 'idempotencyKey' => '', 'sessionToken' => '', 'amountDueNowCents' => 0, 'amountAtArrivalCents' => 0, 'totalCents' => 0, 'guest' => array('firstName' => '', 'lastName' => '', 'email' => '', 'phone' => ''), 'idDocument' => array('type' => '', 'number' => '', 'country' => ''), 'specialRequests' => '');
    }
    /**
     * Labels, gettext plural rules and site display settings.
     *
     * @param string $country Property country, the first choice for the phone country.
     * @return array<string, mixed>
     */
    private static function localization(string $country): array
    {
        $locale = \str_replace('_', '-', TranslationSupport::display_locale());
        $indexes = PluralForms::index_table();
        \preg_match('/(?:^|-)([A-Z]{2})(?:-|$)/', $locale, $region);
        return array(
            'labels' => BookingFormLabels::all(),
            'plurals' => PluralForms::messages($indexes),
            'pluralEnglish' => PluralForms::english_keys($indexes),
            'pluralIndex' => $indexes,
            'locale' => $locale,
            'startOfWeek' => \max(0, \min(6, (int) \get_option('start_of_week', 1))),
            'priceFormat' => \AmeliaStay\Infrastructure\WP\Frontend\PaymentSection::price_format(),
            // Phone country candidates in order: property country, then the locale region (US last, in the script).
            'phoneRegions' => \array_values(\array_unique(\array_filter(array(\strtoupper(\trim($country)), $region[1] ?? '')))),
        );
    }
}
