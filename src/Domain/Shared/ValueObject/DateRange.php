<?php

/**
 * Date range value object.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Shared\ValueObject;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\PricingException;
use DateTimeImmutable;
use Generator;
/**
 * Immutable date range (start and end inclusive, date-only precision).
 */
final class DateRange implements \AmeliaStay\Domain\Shared\ValueObject\ValueObject
{
    /**
     * Start date.
     *
     * @var DateTimeImmutable
     */
    private DateTimeImmutable $start;
    /**
     * End date.
     *
     * @var DateTimeImmutable
     */
    private DateTimeImmutable $end;
    /**
     * Constructor.
     *
     * @param DateTimeImmutable $start Start date.
     * @param DateTimeImmutable $end   End date.
     * @param int               $max_days Maximum span in days.
     *
     * @throws PricingException When range is invalid.
     */
    public function __construct(DateTimeImmutable $start, DateTimeImmutable $end, int $max_days = 365)
    {
        $start = $start->setTime(0, 0, 0);
        $end = $end->setTime(0, 0, 0);
        if ($start > $end) {
            throw new PricingException('Start date must not be after end date.', 'ameliastay_rate_invalid_date_range', 422, array('field' => 'date_range'));
        }
        $diff = (int) $start->diff($end)->days + 1;
        if ($diff > $max_days) {
            throw new PricingException(\sprintf('Date range must not exceed %d days.', \intval($max_days)), 'ameliastay_rate_invalid_date_range', 422, array('field' => 'date_range', 'max_days' => \intval($max_days)));
        }
        $this->start = $start;
        $this->end = $end;
    }
    /**
     * Create from Y-m-d strings.
     *
     * @param string $start   Start date Y-m-d.
     * @param string $end     End date Y-m-d.
     * @param int    $max_days Maximum span.
     *
     * @return self
     *
     * @throws PricingException When format is invalid.
     */
    public static function from_strings(string $start, string $end, int $max_days = 365): self
    {
        $start_date = self::parse_date($start, 'start_date');
        $end_date = self::parse_date($end, 'end_date');
        return new self($start_date, $end_date, $max_days);
    }
    /**
     * Start date.
     */
    public function start(): DateTimeImmutable
    {
        return $this->start;
    }
    /**
     * End date.
     */
    public function end(): DateTimeImmutable
    {
        return $this->end;
    }
    /**
     * Number of days in the range (inclusive).
     */
    public function days(): int
    {
        return (int) $this->start->diff($this->end)->days + 1;
    }
    /**
     * Whether the range contains a specific date.
     *
     * @param DateTimeImmutable $date Date to check.
     *
     * @return bool
     */
    public function contains(DateTimeImmutable $date): bool
    {
        $date = $date->setTime(0, 0, 0);
        return $date >= $this->start && $date <= $this->end;
    }
    /**
     * Iterate each day in the range.
     *
     * @return Generator<DateTimeImmutable>
     */
    public function each_day(): Generator
    {
        $current = $this->start;
        while ($current <= $this->end) {
            yield $current;
            $current = $current->modify('+1 day');
        }
    }
    /**
     * Structural equality comparison.
     *
     * @param object $other Other object.
     *
     * @return bool
     */
    public function equals(object $other): bool
    {
        return $other instanceof self && $this->start->format('Y-m-d') === $other->start->format('Y-m-d') && $this->end->format('Y-m-d') === $other->end->format('Y-m-d');
    }
    /**
     * Parse a Y-m-d string into DateTimeImmutable.
     *
     * @param string $value Date string.
     * @param string $field Field name for error context.
     *
     * @return DateTimeImmutable
     *
     * @throws PricingException When format is invalid.
     */
    private static function parse_date(string $value, string $field): DateTimeImmutable
    {
        $value = \trim($value);
        $date = DateTimeImmutable::createFromFormat('Y-m-d', $value);
        if (\false === $date || $date->format('Y-m-d') !== $value) {
            throw new PricingException('Invalid date format, expected Y-m-d.', 'ameliastay_rate_invalid_date_range', 422, array('field' => \esc_html($field)));
        }
        return $date->setTime(0, 0, 0);
    }
}
