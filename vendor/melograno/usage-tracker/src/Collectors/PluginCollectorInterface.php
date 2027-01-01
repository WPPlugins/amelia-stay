<?php
// Modified by Melograno Ventures on 2027-01-01 for Amelia Stay (PHP scoping and direct access protection).


declare (strict_types=1);
namespace AmeliaStayVendor\Melograno\UsageTracker\Collectors;

defined( 'ABSPATH' ) || exit;

interface PluginCollectorInterface
{
    public function getPluginSlug(): string;
    public function getConsentOptionName(): string;
    public function getCronHookName(): string;
    public function getCronSchedule(): string;
    /**
     * @return array<string, mixed>
     */
    public function collect(): array;
}
