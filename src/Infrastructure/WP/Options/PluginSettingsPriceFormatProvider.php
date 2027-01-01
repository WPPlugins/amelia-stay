<?php

/**
 * Price format read from the plugin settings (AMST-234).
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Options;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Shared\Port\PriceFormatProviderInterface;
use AmeliaStay\Domain\Shared\ValueObject\PriceFormat;
/**
 * Settings › General › Price format for emails and invoice PDFs.
 */
final class PluginSettingsPriceFormatProvider implements PriceFormatProviderInterface
{
    /**
     * Format stored right now; settings are loaded on every call.
     */
    public function price_format(): PriceFormat
    {
        return \AmeliaStay\Infrastructure\WP\Options\PluginSettings::load()->price_format();
    }
}
