<?php

/**
 * Countries of the IANA time zones.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Asset;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Shared\ValueObject\CurrencyCode;
use DateTimeZone;
use NumberFormatter;
use Throwable;
/**
 * The country each time zone lies in (`Europe/Belgrade` → `RS`), from PHP's own zone database.
 * The welcome setup uses it to suggest a country, and that country's currency, for the time zone
 * the browser reports.
 */
final class TimeZoneCountries
{
    /**
     * Utility class.
     */
    private function __construct()
    {
    }
    /**
     * Time zone name → ISO 3166-1 alpha-2 country code. Zones without a country (UTC) are left out.
     *
     * @return array<string,string>
     */
    public static function map(): array
    {
        $map = array();
        foreach (DateTimeZone::listIdentifiers() as $zone) {
            $location = (new DateTimeZone($zone))->getLocation();
            $country = \is_array($location) ? (string) ($location['country_code'] ?? '') : '';
            if (1 === \preg_match('/^[A-Z]{2}$/', $country)) {
                $map[$zone] = $country;
            }
        }
        return $map;
    }
    /**
     * Country code → the currency it uses (`RS` → `RSD`), for the currencies the plugin accepts.
     * Read from the intl extension's locale data; without it there is nothing to suggest.
     *
     * @param array<int,string> $countries Country codes.
     *
     * @return array<string,string>
     */
    public static function currencies(array $countries): array
    {
        if (!\class_exists(NumberFormatter::class)) {
            return array();
        }
        $map = array();
        foreach (\array_unique($countries) as $country) {
            try {
                // The region decides the currency, not the language. PHP 8.5 rejects the
                // undetermined language ("und_RS") as an invalid locale, so English is used.
                $formatter = new NumberFormatter('en_' . $country, NumberFormatter::CURRENCY);
                $currency = new CurrencyCode((string) $formatter->getTextAttribute(NumberFormatter::CURRENCY_CODE));
                $map[$country] = $currency->value();
            } catch (Throwable $exception) {
                // No currency known for the country, or not one the plugin accepts: no suggestion.
                unset($exception);
            }
        }
        return $map;
    }
}
