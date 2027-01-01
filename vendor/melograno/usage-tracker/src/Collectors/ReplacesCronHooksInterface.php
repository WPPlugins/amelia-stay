<?php
// Modified by Melograno Ventures on 2027-01-01 for Amelia Stay (PHP scoping and direct access protection).


declare (strict_types=1);
namespace AmeliaStayVendor\Melograno\UsageTracker\Collectors;

defined( 'ABSPATH' ) || exit;

/**
 * Optional contract for a collector whose cron hook was renamed.
 *
 * At boot the tracker moves an event still scheduled under a former name to
 * PluginCollectorInterface::getCronHookName(), at the time it was due, and unschedules the
 * former name. Turning tracking off and deactivating the host plugin clear both names.
 */
interface ReplacesCronHooksInterface
{
    /**
     * @return list<string> Former cron hook names; empty when the hook was never renamed.
     */
    public function getReplacedCronHookNames(): array;
}
