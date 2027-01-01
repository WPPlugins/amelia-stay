<?php
// Modified by Melograno Ventures on 2027-01-01 for Amelia Stay (PHP scoping and direct access protection).


declare (strict_types=1);
namespace AmeliaStayVendor\Melograno\UsageTracker\Collectors;

defined( 'ABSPATH' ) || exit;

/**
 * Marks a collector whose default consent can change after the first boot.
 *
 * Amelia Stay and IvyForms turn telemetry on by default only when their Pro plugin is active,
 * and the default is stored on the first boot of the base plugin. Buyers activate the base
 * plugin before Pro (IvyForms Pro requires it), so the stored default stays off even once Pro
 * is active.
 *
 * For a collector with this interface, every boot applies the default again while consent
 * is off, nobody has opted out and the admin notice is still armed. Turning tracking off
 * through the API (host settings, welcome wizard) records an opt-out, and dismissing the
 * notice disarms it, so both are kept. The armed notice also covers installs from before
 * opt-outs were recorded.
 */
interface ReappliesDefaultConsentInterface extends ConsentNoticeCollectorInterface
{
}
