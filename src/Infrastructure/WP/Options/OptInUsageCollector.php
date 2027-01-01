<?php

/**
 * Usage tracking collector whose own default consent is always off.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Options;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Property\Repository\PropertyRepositoryInterface;
use AmeliaStay\Infrastructure\Container\ContainerFactory;
use AmeliaStay\Infrastructure\WP\Asset\AssetManager;
use Closure;
use AmeliaStayVendor\Melograno\UsageTracker\Collectors\Plugin\AmeliaStayCollector;
use Throwable;
/**
 * The library's Amelia Stay collector, except that the library never applies a default itself and
 * the consent notice stays off the setup wizard.
 *
 * The library's default for Amelia Stay is "on while Amelia Stay Pro is active": at the first run,
 * and from plugin-usage-tracker 1.5.2 on also at later boots while consent is off and the notice
 * unanswered. Amelia Stay does not apply it: tracking is opt-in, with or without
 * Amelia Stay Pro, and stays off until an administrator agrees. The library therefore gets "off"
 * here: its first run stores "off" and arms the notice, and its own re-apply (1.5.2) never turns
 * tracking on. Consent an earlier Pro default turned on is reset by core
 * ({@see UsageTrackingSettings::revoke_pro_consent()}).
 *
 * The setup wizard offers its own usage tracking switch, so the notice is not shown over it. The
 * library already skips a `page=ameliastay-welcome` admin page; Amelia Stay's wizard is the
 * dashboard app of a site without a property (every other Amelia Stay page sends such a site
 * there), so the pages that render it are skipped too: the Dashboard submenu and the top-level
 * `page=ameliastay` page (which the WordPress command palette opens), the same pages
 * {@see AssetManager::renders_dashboard()} names. Once the property exists the notice shows as before.
 *
 * The weekly send runs on the plugin's own hook, {@see self::CRON_HOOK_PREFIX} plus
 * `_usage_tracker_send`: the library moves an event scheduled under its former name
 * (`melograno_usage_tracker_ameliastay_send`, up to 1.3.0) at the time it was due. Option names,
 * payload and notice are the parent's, unchanged.
 */
final class OptInUsageCollector extends AmeliaStayCollector
{
    /** Prefix of the send's cron hook, given to the library. */
    public const CRON_HOOK_PREFIX = 'ameliastay';
    /**
     * Whether the site has a property.
     *
     * @var Closure(): bool
     */
    private Closure $has_property;
    /**
     * Constructor.
     *
     * @param (Closure(): bool)|null $has_property Override for tests; defaults to the property repository.
     */
    public function __construct(?Closure $has_property = null)
    {
        parent::__construct(null, null, self::CRON_HOOK_PREFIX);
        $this->has_property = $has_property ?? static fn(): bool => self::site_has_property();
    }
    /**
     * No default "on", with or without Pro: tracking waits for the administrator's consent.
     */
    public function shouldEnableConsentByDefault(): bool
    {
        return \false;
    }
    /**
     * The library's notice, except over the setup wizard, which offers the choice itself.
     */
    public function renderConsentAdminNotice(): void
    {
        if (self::on_dashboard() && !($this->has_property)()) {
            return;
        }
        parent::renderConsentAdminNotice();
    }
    /**
     * Whether the current admin screen renders the Amelia Stay dashboard app.
     */
    private static function on_dashboard(): bool
    {
        $screen = \function_exists('get_current_screen') ? \get_current_screen() : null;
        return null !== $screen && AssetManager::renders_dashboard($screen->id);
    }
    /**
     * Whether the site has a property. When it cannot be read, it is taken as set up, so the notice
     * shows as it always did.
     */
    private static function site_has_property(): bool
    {
        try {
            $properties = ContainerFactory::get_container()->get(PropertyRepositoryInterface::class);
            return !$properties instanceof PropertyRepositoryInterface || $properties->count() > 0;
        } catch (Throwable $exception) {
            unset($exception);
            return \true;
        }
    }
}
