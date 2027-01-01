<?php

/**
 * Read/write wrapper for anonymous usage tracking consent.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Options;

defined( 'ABSPATH' ) || exit;

use AmeliaStayVendor\Melograno\UsageTracker\Collectors\ConsentNoticeCollectorInterface;
use AmeliaStayVendor\Melograno\UsageTracker\Collectors\PluginCollectorInterface;
use AmeliaStayVendor\Melograno\UsageTracker\Core\ConsentManager;
use AmeliaStayVendor\Melograno\UsageTracker\Core\NoticeManager;
use AmeliaStayVendor\Melograno\UsageTracker\Core\UsageTracker;
use RuntimeException;
/**
 * Exposes the plugin-usage-tracker consent flag to the admin settings REST layer
 * without writing anything into {@see PluginSettings::OPTION_KEY}. Tracking is always
 * opt-in: only the administrator turns it on. Consent an earlier Amelia Stay Pro default turned on
 * without asking is reset ({@see self::revoke_pro_consent()}).
 */
final class UsageTrackingSettings
{
    /**
     * Who may agree for the site: the same people the tracker's own consent notice asks.
     */
    public const CAPABILITY = 'manage_options';
    /**
     * Telemetry collector instance.
     *
     * @var PluginCollectorInterface
     */
    private PluginCollectorInterface $collector;
    /**
     * Who made the last choice.
     *
     * @var UsageConsentSource
     */
    private \AmeliaStay\Infrastructure\WP\Options\UsageConsentSource $source;
    /**
     * Constructor.
     *
     * @param PluginCollectorInterface|null $collector Collector override for tests.
     */
    public function __construct(?PluginCollectorInterface $collector = null)
    {
        $this->collector = $collector ?? new \AmeliaStay\Infrastructure\WP\Options\OptInUsageCollector();
        $this->source = new \AmeliaStay\Infrastructure\WP\Options\UsageConsentSource($this->collector);
    }
    /**
     * Whether anonymous usage tracking is currently enabled.
     */
    public function is_enabled(): bool
    {
        try {
            $settings = UsageTracker::getSettings($this->collector);
            return (bool) ($settings['usageTrackingEnabled'] ?? \false);
        } catch (RuntimeException $exception) {
            unset($exception);
            return (new ConsentManager($this->collector->getConsentOptionName()))->isEnabled();
        }
    }
    /**
     * The administrator's choice from Settings › General. An unchanged value is not a choice: it
     * neither records a source nor dismisses the consent notice.
     *
     * @param bool $enabled Whether anonymous usage tracking is enabled.
     */
    public function set_enabled(bool $enabled): void
    {
        if ($enabled === $this->is_enabled()) {
            return;
        }
        $this->apply($enabled);
        $this->source->record(\AmeliaStay\Infrastructure\WP\Options\UsageConsentSource::ADMIN);
    }
    /**
     * No-op kept for compatibility: Amelia Stay Pro no longer turns usage tracking on.
     *
     * Tracking is opt-in, with or without Amelia Stay Pro: it stays off until an
     * administrator agrees (consent notice, setup wizard or Settings › General). Core no longer
     * calls this; it stays callable for all of 1.x so that any caller keeps working, and it never
     * changes consent.
     *
     * @deprecated 1.2.0 Tracking is never turned on without the administrator's consent.
     *
     * @param bool $pro_active Ignored.
     * @return bool Always false: this call never turns tracking on.
     */
    public function apply_pro_default(bool $pro_active): bool
    {
        unset($pro_active);
        return \false;
    }
    /**
     * Turn tracking off where an earlier Amelia Stay Pro default turned it on without the
     * administrator's consent, whether Pro is still active or not.
     *
     * Only consent without a record of the administrator is reset
     * ({@see UsageConsentSource::enabled_without_consent()}): an administrator's choice (notice button,
     * setup wizard, Settings › General, WP-CLI) records {@see UsageConsentSource::ADMIN} and is kept. The send is unscheduled, the consent notice is
     * armed again so the administrator is asked, the source is cleared (nobody chose yet) and no
     * opt-out is recorded.
     *
     * Written with the tracker's option classes rather than its consent API: from 1.5.2 on, the API
     * records every "off" as a person's opt-out, which this is not.
     *
     * @return bool Whether this call turned tracking off.
     */
    public function revoke_pro_consent(): bool
    {
        if (!$this->source->enabled_without_consent()) {
            return \false;
        }
        \AmeliaStay\Infrastructure\WP\Options\UsageConsentSource::without_recording(function (): void {
            (new ConsentManager($this->collector->getConsentOptionName()))->disable();
            \wp_clear_scheduled_hook($this->collector->getCronHookName());
            if ($this->collector instanceof ConsentNoticeCollectorInterface && $this->collector->shouldShowAdminNotice()) {
                (new NoticeManager($this->collector->getNoticeOptionName()))->arm();
            }
        });
        $this->source->clear();
        return \true;
    }
    /**
     * Former name of {@see self::revoke_pro_consent()}, kept callable for 1.x.
     *
     * Consent Pro turned on is now reset whether Pro is active or not, so the argument is ignored.
     *
     * @deprecated 1.2.0 Use {@see self::revoke_pro_consent()}.
     *
     * @param bool $pro_active Ignored.
     * @return bool Whether this call turned tracking off.
     */
    public function release_pro_consent(bool $pro_active): bool
    {
        unset($pro_active);
        return $this->revoke_pro_consent();
    }
    /**
     * Store consent through the library, which also (un)schedules the send and dismisses the notice.
     *
     * @param bool $enabled Whether anonymous usage tracking is enabled.
     */
    private function apply(bool $enabled): void
    {
        $settings = array('usageTrackingEnabled' => $enabled);
        try {
            UsageTracker::updateSettings($settings, $this->collector);
        } catch (RuntimeException $exception) {
            unset($exception);
            (new UsageTracker($this->collector))->applyConsent($enabled);
        }
    }
}
