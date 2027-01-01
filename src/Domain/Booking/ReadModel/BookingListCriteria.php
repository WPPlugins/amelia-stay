<?php

/**
 * Filters of the booking list.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Booking\ReadModel;

defined( 'ABSPATH' ) || exit;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
/**
 * Validated, property-scoped booking list request.
 */
final class BookingListCriteria
{
    /**
     * @var int
     * @readonly
     */
    public int $property_id;
    /**
     * @var array<string, mixed>
     * @readonly
     */
    public array $filters;
    /**
     * @var string
     * @readonly
     */
    public string $timezone;
    /**
     * @var DateTimeImmutable|null
     * @readonly
     */
    public ?DateTimeImmutable $instant = null;
    /**
     * @var array<int, array<string, mixed>>
     * @readonly
     */
    public array $attention = array();
    /**
     * @var int[]
     * @readonly
     */
    public array $guest_order = array();
    /**
     * Supported booking states.
     *
     * @var string[]
     */
    public const STATUSES = array('pending', 'tentative', 'confirmed', 'checked_in', 'checked_out', 'cancelled', 'no_show');
    /**
     * Supported ordering columns.
     *
     * @var string[]
     */
    public const SORTS = array('guest', 'booking_number', 'status', 'payment_state', 'total_amount_cents', 'total_cents', 'check_in', 'check_out', 'created_at', 'urgency');
    /**
     * Constructor.
     *
     * @param int                            $property_id Property scope.
     * @param array<string, mixed>           $filters Input filters.
     * @param string                         $timezone Property timezone.
     * @param DateTimeImmutable|null         $instant Frozen UTC clock.
     * @param array<int,array<string,mixed>> $attention Shared attention membership.
     * @param int[]                          $guest_order Decrypted alphabetical guest ordering.
     * @throws InvalidArgumentException When the property is missing.
     */
    public function __construct(int $property_id, array $filters, string $timezone, ?DateTimeImmutable $instant = null, array $attention = array(), array $guest_order = array())
    {
        $this->property_id = $property_id;
        $this->filters = $filters;
        $this->timezone = $timezone;
        $this->instant = $instant;
        $this->attention = $attention;
        $this->guest_order = $guest_order;
        if ($property_id < 1) {
            throw new InvalidArgumentException('A property is required.');
        }
        new DateTimeZone($timezone);
        $this->validate_dates();
    }
    /** Supported list views. @var string[] */
    public const VIEWS = array('upcoming', 'in_house', 'needs_action', 'past', 'all');
    /** Read the selected view. */
    public function view(): string
    {
        return (string) ($this->filters['view'] ?? 'all');
    }
    /** Current hotel-local date, frozen for the complete request. */
    public function today(): string
    {
        return $this->now()->setTimezone(new DateTimeZone($this->timezone))->format('Y-m-d');
    }
    /** Current UTC instant. */
    public function now(): DateTimeImmutable
    {
        return $this->instant ?? new DateTimeImmutable('now', new DateTimeZone('UTC'));
    }
    /**
     * IDs matching one or more attention issues, in urgency order.
     *
     * @return int[]
     */
    public function attention_ids(): array
    {
        $issues = $this->values('issue');
        $rows = array_filter($this->attention, static fn(array $row): bool => array() === $issues || array() !== array_intersect($issues, $row['issues']));
        return array_map('intval', array_column($rows, 'id'));
    }
    /**
     * Normalized search text.
     */
    public function search(): string
    {
        return trim((string) ($this->filters['q'] ?? $this->filters['search'] ?? ''));
    }
    /**
     * Return a validated list of filter values.
     *
     * @param string $key Filter name.
     * @return string[]
     */
    public function values(string $key): array
    {
        $aliases = array('statuses' => 'status', 'accommodation_type_ids' => 'accommodation_type_id');
        $value = $this->filters[$aliases[$key] ?? $key] ?? $this->filters[$key] ?? array();
        return array_values(array_filter(array_map('strval', is_array($value) ? $value : explode(',', (string) $value))));
    }
    /**
     * Date comparison boundaries; creation timestamps are converted to UTC.
     *
     * @return array{kind:string,from:string,to:string}
     */
    public function dates(): array
    {
        $kind = (string) ($this->filters['date_field'] ?? $this->filters['date_type'] ?? 'check_in');
        $from = (string) ($this->filters['date_from'] ?? '');
        $to = (string) ($this->filters['date_to'] ?? '');
        if ('created' === $kind) {
            $kind = 'created_at';
        }
        if ('created_at' === $kind) {
            $zone = new DateTimeZone($this->timezone);
            $utc = new DateTimeZone('UTC');
            $from = '' === $from ? '' : (new DateTimeImmutable($from, $zone))->setTimezone($utc)->format('Y-m-d H:i:s');
            $to = '' === $to ? '' : (new DateTimeImmutable($to, $zone))->modify('+1 day')->setTimezone($utc)->format('Y-m-d H:i:s');
        }
        return array('kind' => $kind, 'from' => $from, 'to' => $to);
    }
    /**
     * Reject invalid or reversed local dates.
     *
     * @throws InvalidArgumentException When dates are invalid.
     */
    private function validate_dates(): void
    {
        foreach (array('date_from', 'date_to') as $key) {
            $value = (string) ($this->filters[$key] ?? '');
            $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
            if ('' !== $value && (\false === $date || $date->format('Y-m-d') !== $value)) {
                throw new InvalidArgumentException('Invalid date.');
            }
        }
        $from = (string) ($this->filters['date_from'] ?? '');
        $to = (string) ($this->filters['date_to'] ?? '');
        if ('' !== $from && '' !== $to && $from > $to) {
            throw new InvalidArgumentException('The end date must not precede the start date.');
        }
    }
}
