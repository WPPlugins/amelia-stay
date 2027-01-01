<?php

/**
 * AI session context builder.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\AiSetup\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\AiSetup\Port\AiSiteInfoInterface;
/**
 * Facts shared when opening a session (`SessionContextInput` on the platform): site settings and
 * `product_state.has_property`, nothing about the WordPress account that opens it. Built here, never
 * taken from the browser, and only values the platform accepts: one invalid field would refuse the
 * session. The consent screen and the readme list what is sent; keep them in step.
 */
final class AiSessionContextBuilder
{
    /**
     * @var AiSiteInfoInterface
     * @readonly
     */
    private AiSiteInfoInterface $site_info;
    /**
     * Constructor.
     *
     * @param AiSiteInfoInterface $site_info Site facts.
     */
    public function __construct(AiSiteInfoInterface $site_info)
    {
        $this->site_info = $site_info;
    }
    /**
     * The session context.
     *
     * @param string|null $visitor_timezone Time zone the admin's browser reports: a suggestion
     *                                      used only while the site has no time zone of its own.
     *
     * @return array<string,mixed>
     */
    public function build(?string $visitor_timezone = null): array
    {
        $locale = $this->bcp47_locale();
        $context = array('locale' => $locale ?? 'en', 'timezone' => $this->timezone($visitor_timezone), 'product_state' => array('has_property' => $this->site_info->has_property()));
        $country = $this->country_code($context['timezone'], $locale);
        if (null !== $country) {
            $context['country'] = $country;
        }
        $currency = $this->site_info->configured_currency();
        if (null !== $currency && 1 === preg_match('/^[A-Z]{3}$/', $currency)) {
            $context['currency'] = $currency;
        }
        $site_name = trim($this->site_info->site_name());
        if ('' !== $site_name) {
            $context['site_name'] = mb_substr($site_name, 0, 120);
        }
        return $context;
    }
    /**
     * The site's time zone when one was chosen in WordPress; a fresh site (UTC or a manual
     * offset) takes the browser's zone instead, when it is a real one.
     *
     * @param string|null $visitor_timezone Time zone the browser reports.
     */
    private function timezone(?string $visitor_timezone): string
    {
        $site = trim($this->site_info->timezone());
        $visitor = trim((string) $visitor_timezone);
        if (self::is_zone($site)) {
            return $site;
        }
        if (self::is_zone($visitor)) {
            return $visitor;
        }
        return '' !== $site && strlen($site) <= 64 ? $site : 'UTC';
    }
    /**
     * Whether the name is an IANA zone that places the site somewhere (UTC does not).
     *
     * @param string $timezone Time zone name.
     */
    private static function is_zone(string $timezone): bool
    {
        return 'UTC' !== $timezone && in_array($timezone, \DateTimeZone::listIdentifiers(), \true);
    }
    /**
     * WordPress locale (sr_RS, de_DE_formal) → the BCP 47 tag the platform accepts (sr-RS, de-DE).
     */
    public function bcp47_locale(): ?string
    {
        $parts = explode('_', str_replace('-', '_', trim($this->site_info->locale())));
        $language = strtolower($parts[0]);
        if (1 !== preg_match('/^[a-z]{2,3}$/', $language)) {
            return null;
        }
        $region = $parts[1] ?? '';
        if (1 === preg_match('/^[A-Za-z]{2}$/', $region)) {
            return $language . '-' . strtoupper($region);
        }
        return $language;
    }
    /**
     * Country of the site timezone (Europe/Belgrade → RS), falling back to the locale region.
     *
     * @param string      $timezone Timezone name.
     * @param string|null $locale   BCP 47 locale.
     */
    private function country_code(string $timezone, ?string $locale): ?string
    {
        try {
            $location = (new \DateTimeZone($timezone))->getLocation();
            $country = is_array($location) ? (string) ($location['country_code'] ?? '') : '';
            if (1 === preg_match('/^[A-Z]{2}$/', $country)) {
                return $country;
            }
        } catch (\Exception $exception) {
            unset($exception);
        }
        // en-US is what WordPress starts with everywhere: it says nothing about the country.
        if (null !== $locale && 'en-US' !== $locale && 1 === preg_match('/^[a-z]{2,3}-([A-Z]{2})$/', $locale, $matches)) {
            return $matches[1];
        }
        return null;
    }
}
