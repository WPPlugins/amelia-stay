<?php
// Modified by Melograno Ventures on 2027-01-01 for Amelia Stay (PHP scoping and direct access protection).


declare (strict_types=1);
namespace AmeliaStayVendor\Melograno\UsageTracker\Collectors;

defined( 'ABSPATH' ) || exit;

interface ConsentNoticeCollectorInterface extends PluginCollectorInterface
{
    public function getNoticeOptionName(): string;
    /**
     * Plugin version that introduces opt-in consent; null skips upgrade migration.
     */
    public function getOptInMigrationVersion(): ?string;
    public function shouldEnableConsentByDefault(): bool;
    public function shouldShowAdminNotice(): bool;
    public function shouldMigrateConsentOnUpgrade(): bool;
    /**
     * Prefix for wp_ajax actions: {prefix}_enable_usage_tracking, {prefix}_dismiss_usage_tracking_notice.
     * Nonce action for those handlers: {prefix}_usage_tracking_consent.
     */
    public function getConsentNoticeAjaxPrefix(): string;
    /**
     * @return array{
     *     accentColor: string,
     *     iconUrl: string,
     *     iconAlt: string,
     *     title: string,
     *     description: string,
     *     enableLabel: string,
     *     learnMoreLabel: string,
     *     learnMoreUrl: string,
     *     dismissLabel: string,
     *     spaPageId?: string|null,
     *     spaAppRootSelector?: string|null
     * }
     */
    public function getConsentNoticePresentation(): array;
    public function renderConsentAdminNotice(): void;
}
