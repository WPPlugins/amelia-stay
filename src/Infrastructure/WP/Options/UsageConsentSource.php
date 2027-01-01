<?php

/**
 * Who made the last usage tracking choice.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Options;

defined( 'ABSPATH' ) || exit;

use AmeliaStayVendor\Melograno\UsageTracker\Collectors\ConsentNoticeCollectorInterface;
use AmeliaStayVendor\Melograno\UsageTracker\Collectors\PluginCollectorInterface;
use AmeliaStayVendor\Melograno\UsageTracker\Core\ConsentManager;
/**
 * Core-owned record of the source of the current usage tracking consent value.
 *
 * Values of {@see self::OPTION}:
 * - `admin`: an administrator chose. Any change of the consent value that core did not make itself
 *   (the switch in Settings › General saved with a different value, the notice's "Improve plugin"
 *   button, WP-CLI) and the consent notice being dismissed while tracking is off. A dismissed
 *   notice counts as an explicit "off".
 * - `pro`: written by core before 1.2.0, when an active Amelia Stay Pro turned tracking on while
 *   nobody had answered the consent notice. Core no longer writes it: tracking is always
 *   opt-in, and consent with this source is reset to off and the source cleared
 *   ({@see UsageTrackingSettings::revoke_pro_consent()}).
 * - empty: nobody chose yet. A site that stored consent before this option existed has an empty
 *   source: an "on" or "off" with a dismissed notice is the administrator's answer to the notice. An "on"
 *   without that answer may come from the default an active Amelia Stay Pro had before 1.2.0, so it is
 *   reset and the administrator is asked.
 *
 * The library handles the notice's buttons itself, so core sees them through the option hooks of
 * the consent and notice options. Core's own writes run through {@see self::without_recording()}.
 */
final class UsageConsentSource
{
    public const OPTION = 'ameliastay_usage_tracking_consent_source';
    public const ADMIN = 'admin';
    public const PRO = 'pro';
    /**
     * Value the library stores in the notice option once the notice was dismissed.
     */
    private const NOTICE_DISMISSED = 'no';
    /**
     * Value the library stores in the notice option while the notice waits for an answer.
     */
    private const NOTICE_ARMED = 'yes';
    /**
     * Suffix of the option in which the usage tracker (from 1.5.2 on) records that a person turned
     * tracking off through its API: `<consent option>_declined`.
     */
    private const DECLINED_SUFFIX = '_declined';
    /**
     * Depth of core's own consent writes in this request; the option hooks ignore them.
     *
     * @var int
     */
    private static int $own_writes = 0;
    /**
     * Consent option name.
     *
     * @var string
     */
    private string $consent_option;
    /**
     * Consent notice option name, empty when the collector has no notice.
     *
     * @var string
     */
    private string $notice_option;
    /**
     * Constructor.
     *
     * @param PluginCollectorInterface $collector Collector that names the consent and notice options.
     */
    public function __construct(PluginCollectorInterface $collector)
    {
        $this->consent_option = $collector->getConsentOptionName();
        $this->notice_option = $collector instanceof ConsentNoticeCollectorInterface ? $collector->getNoticeOptionName() : '';
    }
    /**
     * The recorded source: {@see self::ADMIN}, {@see self::PRO} or an empty string.
     */
    public function current(): string
    {
        $source = \get_option(self::OPTION, '');
        return \in_array($source, array(self::ADMIN, self::PRO), \true) ? $source : '';
    }
    /**
     * Record who set the current consent value.
     *
     * @param string $source {@see self::ADMIN} or {@see self::PRO}.
     */
    public function record(string $source): void
    {
        \update_option(self::OPTION, $source, \true);
    }
    /**
     * Forget who chose: nobody has answered the consent question yet.
     */
    public function clear(): void
    {
        \delete_option(self::OPTION);
    }
    /**
     * Whether an active Amelia Stay Pro turns tracking on now: the condition of the usage
     * tracker's `ReappliesDefaultConsentInterface` (plugin-usage-tracker 1.5.2), checked by core.
     *
     * Consent is stored as off, nobody opted out (no `<consent option>_declined` record, which the
     * tracker writes from 1.5.2 on when a person turns tracking off through its API) and the
     * consent notice is still armed: nobody dismissed it, and switching tracking off in
     * Settings › General dismisses it too. Whether Pro is active is the caller's part.
     *
     * @deprecated 1.2.0 Core no longer turns tracking on for Pro; kept callable for 1.x.
     */
    public function pro_default_applies(): bool
    {
        $consent = new ConsentManager($this->consent_option);
        if ('' === $this->notice_option || !$consent->isConfigured() || $consent->isEnabled()) {
            return \false;
        }
        return self::NOTICE_ARMED === \get_option($this->notice_option) && !(bool) \get_option($this->consent_option . self::DECLINED_SUFFIX, \false);
    }
    /**
     * Whether tracking is on without a record that the administrator agreed: Pro turned it on, or a
     * version before 1.2.0 stored it and nobody answered the consent notice. The consent option, which
     * every site has after the tracker's first run, is read first; the rest only when tracking is on.
     */
    public function enabled_without_consent(): bool
    {
        if (!(new ConsentManager($this->consent_option))->isEnabled()) {
            return \false;
        }
        $source = $this->current();
        return self::PRO === $source || '' === $source && ('' === $this->notice_option || self::NOTICE_DISMISSED !== \get_option($this->notice_option));
    }
    /**
     * Watch the consent and notice options for choices core did not make itself.
     */
    public function register_hooks(): void
    {
        \add_action('update_option_' . $this->consent_option, array($this, 'on_consent_changed'), 10, 0);
        if ('' !== $this->notice_option) {
            \add_action('update_option_' . $this->notice_option, array($this, 'on_notice_changed'), 10, 2);
        }
    }
    /**
     * The consent value changed outside core's own writes: the administrator chose.
     */
    public function on_consent_changed(): void
    {
        if (self::$own_writes > 0) {
            return;
        }
        $this->record(self::ADMIN);
    }
    /**
     * The notice was dismissed outside core's own writes: the administrator chose.
     *
     * @param mixed $old_value Previous notice option value.
     * @param mixed $new_value New notice option value.
     */
    public function on_notice_changed($old_value, $new_value): void
    {
        unset($old_value);
        if (self::$own_writes > 0 || self::NOTICE_DISMISSED !== $new_value) {
            return;
        }
        $this->record(self::ADMIN);
    }
    /**
     * Run one of core's own consent writes without recording it as the administrator's choice.
     *
     * @param callable $write Write to run.
     */
    public static function without_recording(callable $write): void
    {
        ++self::$own_writes;
        try {
            $write();
        } finally {
            --self::$own_writes;
        }
    }
}
