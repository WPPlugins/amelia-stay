<?php

/**
 * Scheduled guest emails contributed by a module.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\Port;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Booking\Entity\Booking;
use DateTimeImmutable;
/**
 * Scheduled guest emails contributed by a module.
 *
 * Core binds no implementation: without a module that binds this port, core queues no
 * scheduled email. The module chooses the types; it registers each of them with
 * {@see \AmeliaStay\Infrastructure\Module\EmailTemplateProviderInterface::email_types()}.
 */
interface ScheduledGuestEmailsInterface
{
    /**
     * When each scheduled email of a booking goes out, in queueing order.
     *
     * Send times may lie in the past; the caller decides whether a past email is queued.
     *
     * @param Booking $booking Booking aggregate.
     *
     * @return array<string, DateTimeImmutable> Send time by type.
     */
    public function send_times(Booking $booking): array;
}
