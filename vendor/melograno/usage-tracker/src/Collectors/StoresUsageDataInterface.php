<?php
// Modified by Melograno Ventures on 2027-01-01 for Amelia Stay (PHP scoping and direct access protection).


declare (strict_types=1);
namespace AmeliaStayVendor\Melograno\UsageTracker\Collectors;

defined( 'ABSPATH' ) || exit;

/**
 * Optional contract for a collector that keeps options of its own besides consent and notice.
 */
interface StoresUsageDataInterface
{
    /**
     * Deletes them; called by UsageTracker::deleteStoredOptions() when the host is uninstalled.
     */
    public function deleteStoredData(): void;
}
