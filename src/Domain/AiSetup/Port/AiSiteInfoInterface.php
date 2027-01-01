<?php

/**
 * AI setup site facts port.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\AiSetup\Port;

defined( 'ABSPATH' ) || exit;

/**
 * Facts about this site that the AI setup sends to the platform or uses to decide eligibility.
 */
interface AiSiteInfoInterface
{
    /**
     * Public origin (scheme://host[:port]) the platform uses to reach this site.
     */
    public function site_origin(): string;
    /**
     * Front page URL, e.g. https://example.com/. The platform reaches the verify route through it.
     */
    public function home_url(): string;
    /**
     * Installation environment for the platform: production, staging or local.
     */
    public function environment(): string;
    /**
     * Admin locale as WordPress reports it, e.g. sr_RS or de_DE_formal.
     */
    public function locale(): string;
    /**
     * Site timezone name, e.g. Europe/Belgrade (or an offset such as +02:00).
     */
    public function timezone(): string;
    /**
     * Site title.
     */
    public function site_name(): string;
    /**
     * Identifier of the installed plugins this site reports to the platform.
     */
    public function platform_plan(): string;
    /**
     * Plugin version.
     */
    public function product_version(): string;
    /**
     * Currency the site already uses, or null when unknown.
     */
    public function configured_currency(): ?string;
    /**
     * Signed-in WordPress user id.
     */
    public function current_user_id(): int;
    /**
     * Whether a non-deleted property already exists.
     */
    public function has_property(): bool;
}
