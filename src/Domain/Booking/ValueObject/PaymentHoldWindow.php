<?php

/**
 * How long a pending booking keeps its unit while the guest pays online.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Booking\ValueObject;

defined( 'ABSPATH' ) || exit;

use DateInterval;
use DateTimeImmutable;
/**
 * Length of a payment hold, kept between one minute and two hours.
 */
final class PaymentHoldWindow
{
    public const DEFAULT_MINUTES = 30;
    public const MAX_MINUTES = 120;
    /**
     * Hold length in minutes, already within bounds.
     *
     * @var int
     */
    private int $minutes;
    /**
     * Constructor.
     *
     * @param int $minutes Requested length; values outside 1 to 120 are moved to the nearest bound.
     */
    public function __construct(int $minutes = self::DEFAULT_MINUTES)
    {
        $this->minutes = \max(1, \min(self::MAX_MINUTES, $minutes));
    }
    /** Hold length in minutes. */
    public function minutes(): int
    {
        return $this->minutes;
    }
    /**
     * When a hold opened at the given instant ends.
     *
     * @param DateTimeImmutable $now Instant the hold is opened.
     */
    public function expires_at(DateTimeImmutable $now): DateTimeImmutable
    {
        return $now->add(new DateInterval('PT' . $this->minutes . 'M'));
    }
}
