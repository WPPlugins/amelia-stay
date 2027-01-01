<?php

/**
 * Supplies the current instant for availability checks (testable).
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Availability\Port;

defined( 'ABSPATH' ) || exit;

use DateTimeImmutable;
/**
 * Returns UTC "now" at resolution time, not container build time.
 */
interface ClockProviderInterface
{
    /**
     * Current instant (typically UTC).
     */
    public function now(): DateTimeImmutable;
}
