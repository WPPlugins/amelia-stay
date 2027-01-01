<?php

/**
 * Calendar restriction row (per accommodation type, optional rate plan, stay date).
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Restriction\Entity;

defined( 'ABSPATH' ) || exit;

use DateTimeImmutable;
use DateTimeZone;
/**
 * Restriction aggregate for persistence and evaluation inputs.
 */
final class Restriction
{
    /**
     * @var int|null
     */
    private ?int $id;
    /**
     * @var int
     */
    private int $property_id;
    /**
     * @var int
     */
    private int $accommodation_type_id;
    /**
     * @var int|null
     */
    private ?int $rate_plan_id;
    /**
     * @var DateTimeImmutable
     */
    private DateTimeImmutable $stay_date;
    /**
     * @var RestrictionRules
     */
    private \AmeliaStay\Domain\Restriction\Entity\RestrictionRules $rules;
    /**
     * @var DateTimeImmutable
     */
    private DateTimeImmutable $created_at;
    /**
     * @var DateTimeImmutable
     */
    private DateTimeImmutable $updated_at;
    /**
     * Constructor.
     *
     * @param int|null          $id           Primary key when persisted.
     * @param int               $property_id  Property scope.
     * @param int               $accommodation_type_id Accommodation type scope.
     * @param int|null          $rate_plan_id Null = all rate plans for accommodation type.
     * @param DateTimeImmutable $stay_date    Calendar date (date component used).
     * @param RestrictionRules  $rules        LOS and calendar flags.
     * @param DateTimeImmutable $created_at   Created timestamp.
     * @param DateTimeImmutable $updated_at   Updated timestamp.
     */
    public function __construct(?int $id, int $property_id, int $accommodation_type_id, ?int $rate_plan_id, DateTimeImmutable $stay_date, \AmeliaStay\Domain\Restriction\Entity\RestrictionRules $rules, DateTimeImmutable $created_at, DateTimeImmutable $updated_at)
    {
        $this->id = $id;
        $this->property_id = $property_id;
        $this->accommodation_type_id = $accommodation_type_id;
        $this->rate_plan_id = $rate_plan_id;
        $this->stay_date = $stay_date;
        $this->rules = $rules;
        $this->created_at = $created_at;
        $this->updated_at = $updated_at;
    }
    /**
     * Create a new unsaved restriction (timestamps = now UTC).
     *
     * @param int               $property_id   Property id.
     * @param int               $accommodation_type_id  Accommodation type id.
     * @param int|null          $rate_plan_id  Optional plan id.
     * @param DateTimeImmutable $stay_date     Stay date.
     * @param int|null          $min_los       Min LOS or null.
     * @param int|null          $max_los       Max LOS or null.
     * @param bool              $cta           CTA flag.
     * @param bool              $ctd           CTD flag.
     * @param bool              $stop_sell     Stop-sell flag.
     */
    public static function create(int $property_id, int $accommodation_type_id, ?int $rate_plan_id, DateTimeImmutable $stay_date, ?int $min_los, ?int $max_los, bool $cta, bool $ctd, bool $stop_sell): self
    {
        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        return new self(null, $property_id, $accommodation_type_id, $rate_plan_id, self::normalize_stay_date($stay_date), \AmeliaStay\Domain\Restriction\Entity\RestrictionRules::from_flags($min_los, $max_los, $cta, $ctd, $stop_sell), $now, $now);
    }
    /**
     * Rehydrate from persistence (normalized row).
     *
     * @param array<string, mixed> $row Mapper output.
     */
    public static function from_persistence(array $row): self
    {
        return new self(isset($row['id']) ? (int) $row['id'] : null, (int) $row['property_id'], (int) $row['accommodation_type_id'], self::rate_plan_id_from_row($row), self::normalize_stay_date(self::immutable_from_row_value($row['stay_date'])), \AmeliaStay\Domain\Restriction\Entity\RestrictionRules::from_persistence_row($row), self::immutable_from_row_value($row['created_at']), self::immutable_from_row_value($row['updated_at']));
    }
    /**
     * Nullable rate plan id from a row.
     *
     * @param array<string, mixed> $row Persistence row.
     */
    private static function rate_plan_id_from_row(array $row): ?int
    {
        if (!isset($row['rate_plan_id']) || '' === $row['rate_plan_id']) {
            return null;
        }
        return (int) $row['rate_plan_id'];
    }
    /**
     * Coerce stored value to UTC-parsed immutable.
     *
     * @param mixed $value String or DateTimeImmutable.
     */
    private static function immutable_from_row_value($value): DateTimeImmutable
    {
        if ($value instanceof DateTimeImmutable) {
            return $value;
        }
        return new DateTimeImmutable((string) $value, new DateTimeZone('UTC'));
    }
    /**
     * Normalize to UTC midnight for date-only comparisons.
     *
     * @param DateTimeImmutable $d Input date/time.
     *
     * @return DateTimeImmutable UTC midnight.
     */
    private static function normalize_stay_date(DateTimeImmutable $d): DateTimeImmutable
    {
        return $d->setTimezone(new DateTimeZone('UTC'))->setTime(0, 0, 0);
    }
    /**
     * Primary key when persisted.
     *
     * @return int|null Id or null when unsaved.
     */
    public function get_id(): ?int
    {
        return $this->id;
    }
    /**
     * Property scope.
     *
     * @return int Property id.
     */
    public function get_property_id(): int
    {
        return $this->property_id;
    }
    /**
     * Accommodation type scope.
     *
     * @return int Accommodation type id.
     */
    public function get_accommodation_type_id(): int
    {
        return $this->accommodation_type_id;
    }
    /**
     * Rate plan scope; null means all plans.
     *
     * @return int|null Rate plan id or null.
     */
    public function get_rate_plan_id(): ?int
    {
        return $this->rate_plan_id;
    }
    /**
     * Calendar stay date.
     *
     * @return DateTimeImmutable Stay date at UTC midnight.
     */
    public function get_stay_date(): DateTimeImmutable
    {
        return $this->stay_date;
    }
    /**
     * Minimum LOS on arrival when set.
     *
     * @return int|null Nights or null when off.
     */
    public function get_min_los(): ?int
    {
        return $this->rules->get_min_los();
    }
    /**
     * Maximum LOS on arrival when set.
     *
     * @return int|null Nights or null when off.
     */
    public function get_max_los(): ?int
    {
        return $this->rules->get_max_los();
    }
    /**
     * Closed to arrival on this date.
     *
     * @return bool True when CTA applies.
     */
    public function is_cta(): bool
    {
        return $this->rules->is_cta();
    }
    /**
     * Closed to departure on this date.
     *
     * @return bool True when CTD applies.
     */
    public function is_ctd(): bool
    {
        return $this->rules->is_ctd();
    }
    /**
     * Stop-sell for this date slice.
     *
     * @return bool True when stop-sell applies.
     */
    public function is_stop_sell(): bool
    {
        return $this->rules->is_stop_sell();
    }
    /**
     * Created timestamp (UTC).
     *
     * @return DateTimeImmutable Created at.
     */
    public function get_created_at(): DateTimeImmutable
    {
        return $this->created_at;
    }
    /**
     * Updated timestamp (UTC).
     *
     * @return DateTimeImmutable Updated at.
     */
    public function get_updated_at(): DateTimeImmutable
    {
        return $this->updated_at;
    }
}
