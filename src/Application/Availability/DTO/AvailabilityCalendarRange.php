<?php

/**
 * Validated date range of an availability calendar request.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Availability\DTO;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Availability\ValueObject\AvailabilityReasons;
use AmeliaStay\Domain\Exception\PricingException;
use DateInterval;
use DateTimeImmutable;
use DateTimeZone;
/**
 * Inclusive calendar days, each at UTC midnight.
 *
 * Pure PHP: messages are plain English and are translated at the REST boundary
 * ({@see \AmeliaStay\Infrastructure\WP\Error\DomainExceptionConverter}).
 */
final class AvailabilityCalendarRange
{
    /**
     * @var DateTimeImmutable
     */
    private DateTimeImmutable $from;
    /**
     * @var DateTimeImmutable
     */
    private DateTimeImmutable $to;
    /**
     * Constructor.
     *
     * @param DateTimeImmutable $from First day (UTC midnight).
     * @param DateTimeImmutable $to   Last day (UTC midnight).
     */
    private function __construct(DateTimeImmutable $from, DateTimeImmutable $to)
    {
        $this->from = $from;
        $this->to = $to;
    }
    /**
     * Parse and validate the two request dates.
     *
     * @param string $from     First day (Y-m-d).
     * @param string $to       Last day (Y-m-d).
     * @param int    $max_days Largest inclusive span accepted.
     *
     * @throws PricingException When a date is not Y-m-d, the range is reversed, or it is too long.
     */
    public static function from_strings(string $from, string $to, int $max_days): self
    {
        $first = self::parse($from);
        $last = self::parse($to);
        if (null === $first) {
            throw self::invalid_dates('Invalid date format, expected Y-m-d.', 'from');
        }
        if (null === $last) {
            throw self::invalid_dates('Invalid date format, expected Y-m-d.', 'to');
        }
        if ($first > $last) {
            throw self::invalid_dates('End date must be on or after start date.');
        }
        if ((int) $first->diff($last)->days + 1 > $max_days) {
            throw self::range_too_large((int) $max_days);
        }
        return new self($first, $last);
    }
    /**
     * First day (Y-m-d).
     */
    public function from(): string
    {
        return $this->from->format('Y-m-d');
    }
    /**
     * Last day (Y-m-d).
     */
    public function to(): string
    {
        return $this->to->format('Y-m-d');
    }
    /**
     * Every day of the range, ascending.
     *
     * @return DateTimeImmutable[]
     */
    public function dates(): array
    {
        $one_day = new DateInterval('P1D');
        $dates = array();
        $cursor = $this->from;
        while ($cursor <= $this->to) {
            $dates[] = $cursor;
            $cursor = $cursor->add($one_day);
        }
        return $dates;
    }
    /**
     * Parse a strict Y-m-d string at UTC midnight, or null when it is not a real calendar date.
     *
     * The shape is checked first: the date parser throws on some malformed input (a null byte)
     * instead of returning false, and normalises other input it should reject (2027-02-30).
     *
     * Surrounding whitespace is tolerated; the default trim() would also strip a null byte.
     *
     * @param string $value Raw request value.
     */
    private static function parse(string $value): ?DateTimeImmutable
    {
        $value = \trim($value, " \t\n\r");
        if (1 !== \preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $value)) {
            return null;
        }
        $date = DateTimeImmutable::createFromFormat('Y-m-d', $value, new DateTimeZone('UTC'));
        if (\false === $date || $date->format('Y-m-d') !== $value) {
            return null;
        }
        return $date->setTime(0, 0, 0);
    }
    /**
     * Rejection of the request dates.
     *
     * @param string      $message Plain English message, translated at the REST boundary.
     * @param string|null $field   Request field at fault, when it is one of the two.
     */
    private static function invalid_dates(string $message, ?string $field = null): PricingException
    {
        return new PricingException($message, AvailabilityReasons::INVALID_DATES, 422, null === $field ? array() : array('field' => $field));
    }
    /**
     * Rejection of a range longer than the maximum.
     *
     * @param int $max_days Largest inclusive span accepted.
     */
    private static function range_too_large(int $max_days): PricingException
    {
        return new PricingException(\sprintf('Date range must not exceed %d days.', $max_days), AvailabilityReasons::RANGE_TOO_LARGE, 422, array('max_days' => $max_days));
    }
}
