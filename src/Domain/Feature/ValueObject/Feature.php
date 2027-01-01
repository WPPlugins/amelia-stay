<?php

/**
 * Compatibility class for older add-on versions.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Feature\ValueObject;

defined( 'ABSPATH' ) || exit;

/**
 * Feature keys are plain strings that belong to the registered modules (`ProModuleInterface::feature()`).
 *
 * Amelia Stay Pro 1.0 and 1.1 read this class and call its methods on every request, before anyone
 * can update them, and would stop the site without it.
 */
final class Feature
{
    /**
     * Always empty.
     *
     * @deprecated 1.2 Kept for Amelia Stay Pro 1.0 and 1.1; removed in 2.0.
     *
     * @return list<self>
     */
    public static function tier_controlled(): array
    {
        return array();
    }
    /**
     * Never a feature: those versions map the keys of a configuration file with it.
     *
     * @deprecated 1.3.1 Kept for Amelia Stay Pro 1.0 and 1.1; removed in 2.0.
     *
     * @param string $key Feature key.
     * @return null
     */
    public static function tryFrom(string $key)
    {
        unset($key);
        return null;
    }
}
