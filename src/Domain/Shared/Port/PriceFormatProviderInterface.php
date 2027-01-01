<?php

/**
 * Source of the configured price format (AMST-234).
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Shared\Port;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Shared\ValueObject\PriceFormat;
/**
 * Price format port (Settings › General › Price format in production).
 */
interface PriceFormatProviderInterface
{
    /**
     * Format in force right now; read on every call so a settings change applies at once.
     */
    public function price_format(): PriceFormat;
}
