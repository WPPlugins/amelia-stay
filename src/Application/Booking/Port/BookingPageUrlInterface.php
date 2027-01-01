<?php

/**
 * Published booking page URL port.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\Port;

defined( 'ABSPATH' ) || exit;

/** AMST-294 uses this URL for payment returns and owns any fallback. */
interface BookingPageUrlInterface
{
    /** Return the published booking page URL, or null when unavailable. */
    public function url(): ?string;
}
