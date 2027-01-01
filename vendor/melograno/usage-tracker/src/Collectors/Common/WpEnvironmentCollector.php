<?php
// Modified by Melograno Ventures on 2027-01-01 for Amelia Stay (PHP scoping and direct access protection).


declare (strict_types=1);
namespace AmeliaStayVendor\Melograno\UsageTracker\Collectors\Common;

defined( 'ABSPATH' ) || exit;

class WpEnvironmentCollector
{
    /**
     * @return array<string, mixed>
     */
    public function collect(): array
    {
        global $wp_version;
        return array_filter(['wp_version' => $wp_version ?? null, 'php_version' => \PHP_VERSION, 'locale' => function_exists('get_locale') ? get_locale() : null, 'is_multisite' => function_exists('is_multisite') ? is_multisite() : null, 'timezone' => function_exists('wp_timezone_string') ? wp_timezone_string() : null], static function ($value) {
            return $value !== null;
        });
    }
}
