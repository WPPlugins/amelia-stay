<?php

/**
 * Core property setting fields beyond its own: none.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Property\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Property\Port\PropertySettingsFieldsInterface;
/** Adds no request or response field to the property settings. */
final class NoPropertySettingsFields implements PropertySettingsFieldsInterface
{
    /**
     * No extra field.
     *
     * @return list<string>
     */
    public function keys(): array
    {
        return array();
    }
    /**
     * No extra value.
     *
     * @param array<string, mixed> $input Submitted settings.
     * @return array<string, mixed>
     */
    public function normalize(array $input): array
    {
        unset($input);
        return array();
    }
}
