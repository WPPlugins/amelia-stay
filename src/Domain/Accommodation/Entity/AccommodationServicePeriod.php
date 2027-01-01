<?php

/**
 * Date-ranged accommodation service period.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Accommodation\Entity;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Accommodation\ValueObject\ServicePeriodReason;
use AmeliaStay\Domain\Accommodation\ValueObject\ServiceStatus;
use AmeliaStay\Domain\Exception\AccommodationException;
use DateTimeImmutable;
use DateTimeZone;
/**
 * An OOO hard block or OOS advisory period for one physical accommodation.
 */
final class AccommodationServicePeriod
{
    /**
     * Primary key.
     *
     * @var int|null
     */
    public ?int $id;
    /**
     * Property scope.
     *
     * @var int
     */
    public int $property_id;
    /**
     * Physical accommodation id.
     *
     * @var int
     */
    public int $accommodation_id;
    /**
     * Operational status.
     *
     * @var ServiceStatus
     */
    public ServiceStatus $service_status;
    /**
     * Structured reason.
     *
     * @var ServicePeriodReason
     */
    public ServicePeriodReason $reason;
    /**
     * Optional staff notes.
     *
     * @var string|null
     */
    public ?string $notes;
    /**
     * Inclusive start date.
     *
     * @var DateTimeImmutable
     */
    public DateTimeImmutable $start_date;
    /**
     * Exclusive end date.
     *
     * @var DateTimeImmutable|null
     */
    public ?DateTimeImmutable $end_date;
    /**
     * Creating WordPress user id.
     *
     * @var int
     */
    public int $created_by;
    /**
     * Creation instant.
     *
     * @var DateTimeImmutable
     */
    public DateTimeImmutable $created_at;
    /**
     * Last update instant.
     *
     * @var DateTimeImmutable
     */
    public DateTimeImmutable $updated_at;
    /**
     * Constructor.
     */
    private function __construct()
    {
    }
    /**
     * Create a new period after validating identifiers and date bounds.
     *
     * @param int                    $property_id     Property scope.
     * @param int                    $accommodation_id Physical room id.
     * @param ServiceStatus          $service_status Operational status.
     * @param ServicePeriodReason    $reason          Structured reason.
     * @param string|null            $notes           Optional notes.
     * @param DateTimeImmutable      $start_date      Inclusive start date.
     * @param DateTimeImmutable|null $end_date        Exclusive end date.
     * @param int                    $created_by      Creating user id.
     */
    public static function create(int $property_id, int $accommodation_id, ServiceStatus $service_status, ServicePeriodReason $reason, ?string $notes, DateTimeImmutable $start_date, ?DateTimeImmutable $end_date, int $created_by): self
    {
        self::assert_valid($property_id, $accommodation_id, $service_status, $reason, $start_date, $end_date);
        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $period = new self();
        $period->id = null;
        $period->property_id = $property_id;
        $period->accommodation_id = $accommodation_id;
        $period->service_status = $service_status;
        $period->reason = $reason;
        $period->notes = self::normalize_notes($notes);
        $period->start_date = self::date_only($start_date);
        $period->end_date = null !== $end_date ? self::date_only($end_date) : null;
        $period->created_by = \max(0, $created_by);
        $period->created_at = $now;
        $period->updated_at = $now;
        return $period;
    }
    /**
     * Rehydrate a persisted period.
     *
     * @param array<string, mixed> $row Database row.
     */
    public static function from_persistence(array $row): self
    {
        $utc = new DateTimeZone('UTC');
        $period = new self();
        $period->id = (int) $row['id'];
        $period->property_id = (int) $row['property_id'];
        $period->accommodation_id = (int) $row['accommodation_id'];
        $period->service_status = ServiceStatus::from((string) $row['service_status']);
        $period->reason = ServicePeriodReason::from((string) $row['reason']);
        $period->notes = isset($row['notes']) ? (string) $row['notes'] : null;
        $period->start_date = new DateTimeImmutable((string) $row['start_date'], $utc);
        $period->end_date = isset($row['end_date']) ? new DateTimeImmutable((string) $row['end_date'], $utc) : null;
        $period->created_by = (int) $row['created_by'];
        $period->created_at = new DateTimeImmutable((string) $row['created_at'], $utc);
        $period->updated_at = new DateTimeImmutable((string) $row['updated_at'], $utc);
        return $period;
    }
    /**
     * Replace editable period fields.
     *
     * @param ServiceStatus          $service_status Operational status.
     * @param ServicePeriodReason    $reason          Structured reason.
     * @param string|null            $notes           Optional notes.
     * @param DateTimeImmutable      $start_date      Inclusive start date.
     * @param DateTimeImmutable|null $end_date        Exclusive end date.
     */
    public function revise(ServiceStatus $service_status, ServicePeriodReason $reason, ?string $notes, DateTimeImmutable $start_date, ?DateTimeImmutable $end_date): void
    {
        self::assert_valid($this->property_id, $this->accommodation_id, $service_status, $reason, $start_date, $end_date);
        $this->service_status = $service_status;
        $this->reason = $reason;
        $this->notes = self::normalize_notes($notes);
        $this->start_date = self::date_only($start_date);
        $this->end_date = null !== $end_date ? self::date_only($end_date) : null;
        $this->updated_at = new DateTimeImmutable('now', new DateTimeZone('UTC'));
    }
    /**
     * Assign the period to another physical room in the same property.
     *
     * @param int $accommodation_id Physical room identifier.
     *
     * @throws AccommodationException When the identifier is invalid.
     */
    public function reassign(int $accommodation_id): void
    {
        if ($accommodation_id < 1) {
            throw new AccommodationException('Invalid accommodation.', 'ameliastay_service_period_invalid_accommodation', 422);
        }
        $this->accommodation_id = $accommodation_id;
        $this->updated_at = new DateTimeImmutable('now', new DateTimeZone('UTC'));
    }
    /**
     * Serialize public domain fields.
     *
     * @return array<string, mixed>
     */
    public function to_array(): array
    {
        return array('id' => $this->id, 'property_id' => $this->property_id, 'accommodation_id' => $this->accommodation_id, 'service_status' => $this->service_status->value, 'inventory_impact' => $this->service_status->blocks_inventory() ? 'blocked' : 'advisory', 'reason' => $this->reason->value, 'notes' => $this->notes, 'start_date' => $this->start_date->format('Y-m-d'), 'end_date' => null !== $this->end_date ? $this->end_date->format('Y-m-d') : null, 'created_by' => $this->created_by, 'created_at' => $this->created_at->format('Y-m-d\TH:i:s\Z'), 'updated_at' => $this->updated_at->format('Y-m-d\TH:i:s\Z'));
    }
    /**
     * Validate identifiers and exclusive range.
     *
     * @param int                    $property_id     Property scope.
     * @param int                    $accommodation_id Physical room id.
     * @param ServiceStatus          $service_status  Operational status.
     * @param ServicePeriodReason    $reason          Structured reason.
     * @param DateTimeImmutable      $start_date      Inclusive start date.
     * @param DateTimeImmutable|null $end_date        Exclusive end date.
     *
     * @throws AccommodationException When identifiers or dates are invalid.
     */
    private static function assert_valid(int $property_id, int $accommodation_id, ServiceStatus $service_status, ServicePeriodReason $reason, DateTimeImmutable $start_date, ?DateTimeImmutable $end_date): void
    {
        if ($property_id < 1 || $accommodation_id < 1) {
            throw new AccommodationException('Property and accommodation are required.', 'ameliastay_service_period_invalid_field', 422);
        }
        if (!$service_status->allows_reason($reason)) {
            throw new AccommodationException('Owner block requires an out-of-order service period.', 'ameliastay_service_period_reason_not_allowed', 422, array('field' => 'reason', 'service_status' => \esc_html($service_status->value), 'reason' => \esc_html($reason->value)));
        }
        if (null !== $end_date && self::date_only($end_date) <= self::date_only($start_date)) {
            throw new AccommodationException('End date must be after start date.', 'ameliastay_service_period_invalid_dates', 422);
        }
    }
    /**
     * Normalize to a UTC calendar date.
     *
     * @param DateTimeImmutable $date Source date.
     */
    private static function date_only(DateTimeImmutable $date): DateTimeImmutable
    {
        return new DateTimeImmutable($date->format('Y-m-d'), new DateTimeZone('UTC'));
    }
    /**
     * Trim notes and normalize empty strings to null.
     *
     * @param string|null $notes Raw notes.
     */
    private static function normalize_notes(?string $notes): ?string
    {
        $normalized = null !== $notes ? \trim($notes) : '';
        return '' !== $normalized ? $normalized : null;
    }
}
