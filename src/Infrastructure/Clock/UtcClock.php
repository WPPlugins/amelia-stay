<?php

/**
 * System clock in UTC for availability and transactional timing.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Clock;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Availability\Port\ClockProviderInterface;
use DateTimeImmutable;
use DateTimeZone;
/**
 * {@inheritDoc}
 */
final class UtcClock implements ClockProviderInterface
{
    /**
     * {@inheritDoc}
     */
    public function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', new DateTimeZone('UTC'));
    }
}
