<?php

/**
 * Nightly rate entity.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\RatePlan\Entity;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\PricingException;
use AmeliaStay\Domain\Shared\ValueObject\CurrencyCode;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use AmeliaStay\Domain\Shared\ValueObject\Money;
use AmeliaStay\Domain\Shared\ValueObject\UtcTimestamps;
/**
 * Per-night price for a rate plan + accommodation type combination.
 *
 * This is a lightweight child entity managed via bulk operations — no domain
 * events, no apply_update(). Nightly rates are replaced via bulk upsert.
 */
final class NightlyRate
{
    /**
     * Primary key when persisted.
     *
     * @var EntityId|null
     */
    private ?EntityId $id;
    /**
     * Owning property (denormalized for query performance).
     *
     * @var EntityId
     */
    private EntityId $property_id;
    /**
     * Rate plan this price belongs to.
     *
     * @var EntityId
     */
    private EntityId $rate_plan_id;
    /**
     * Accommodation type this price applies to.
     *
     * @var EntityId
     */
    private EntityId $accommodation_type_id;
    /**
     * Date this rate applies to (Y-m-d).
     *
     * @var string
     */
    private string $date;
    /**
     * Base price before DOW adjustment (minor units).
     *
     * @var int
     */
    private int $amount_cents;
    /**
     * Final price after DOW adjustment (minor units).
     *
     * @var int
     */
    private int $amount_adjusted_cents;
    /**
     * ISO 4217 currency code.
     *
     * @var CurrencyCode
     */
    private CurrencyCode $currency;
    /**
     * Manual override on a derived plan (skip when parent recalculates).
     *
     * @var bool
     */
    private bool $is_override;
    /**
     * Created/updated UTC timestamps.
     *
     * @var UtcTimestamps
     */
    private UtcTimestamps $timestamps;
    /**
     * Named constructor for new nightly rates.
     *
     * @param array<string, mixed> $data Input payload.
     *
     * @return self
     *
     * @throws PricingException When validation fails.
     */
    public static function create(array $data): self
    {
        $p = \AmeliaStay\Domain\RatePlan\Entity\NightlyRateAssembly::parts_for_create($data);
        $self = new self();
        $self->id = null;
        $self->property_id = $p['property_id'];
        $self->rate_plan_id = $p['rate_plan_id'];
        $self->accommodation_type_id = $p['accommodation_type_id'];
        $self->date = $p['date'];
        $self->amount_cents = $p['amount_cents'];
        $self->amount_adjusted_cents = $p['amount_adjusted_cents'];
        $self->currency = $p['currency'];
        $self->is_override = $p['is_override'];
        $self->timestamps = new UtcTimestamps();
        return $self;
    }
    /**
     * Hydrate from a database row.
     *
     * @param array<string, mixed>|\stdClass $row Database row.
     *
     * @return self
     *
     * @throws PricingException When required fields are invalid.
     */
    public static function reconstitute($row): self
    {
        $p = \AmeliaStay\Domain\RatePlan\Entity\NightlyRateAssembly::parts_for_row((array) $row);
        $self = new self();
        $self->id = $p['id'];
        $self->property_id = $p['property_id'];
        $self->rate_plan_id = $p['rate_plan_id'];
        $self->accommodation_type_id = $p['accommodation_type_id'];
        $self->date = $p['date'];
        $self->amount_cents = $p['amount_cents'];
        $self->amount_adjusted_cents = $p['amount_adjusted_cents'];
        $self->currency = $p['currency'];
        $self->is_override = $p['is_override'];
        $self->timestamps = $p['timestamps'];
        return $self;
    }
    /**
     * Persistable associative array (DB column names).
     *
     * @return array<string, mixed>
     */
    public function to_array(): array
    {
        $data = array('property_id' => $this->property_id->to_int(), 'rate_plan_id' => $this->rate_plan_id->to_int(), 'accommodation_type_id' => $this->accommodation_type_id->to_int(), 'date' => $this->date, 'amount_cents' => $this->amount_cents, 'amount_adjusted_cents' => $this->amount_adjusted_cents, 'currency' => $this->currency->value(), 'is_override' => $this->is_override ? 1 : 0, 'created_at' => $this->timestamps->created(), 'updated_at' => $this->timestamps->updated());
        if (null !== $this->id) {
            $data['id'] = $this->id->to_int();
        }
        return $data;
    }
    /**
     * API-facing representation.
     *
     * @return array<string, mixed>
     */
    public function to_api_array(): array
    {
        $base = Money::from_minor_units($this->amount_cents, $this->currency);
        $adjusted = Money::from_minor_units($this->amount_adjusted_cents, $this->currency);
        return array('id' => null === $this->id ? null : $this->id->to_int(), 'property_id' => $this->property_id->to_int(), 'rate_plan_id' => $this->rate_plan_id->to_int(), 'accommodation_type_id' => $this->accommodation_type_id->to_int(), 'date' => $this->date, 'amount' => $base->amount_cents() / 100.0, 'amount_adjusted' => $adjusted->amount_cents() / 100.0, 'currency' => $this->currency->value(), 'is_override' => $this->is_override, 'created_at' => $this->timestamps->created(), 'updated_at' => $this->timestamps->updated());
    }
    /**
     * Identifier when persisted.
     */
    public function id(): ?int
    {
        return null === $this->id ? null : $this->id->to_int();
    }
    /**
     * Owning property id.
     */
    public function property_id(): int
    {
        return $this->property_id->to_int();
    }
    /**
     * Rate plan id.
     */
    public function rate_plan_id(): int
    {
        return $this->rate_plan_id->to_int();
    }
    /**
     * Accommodation type id.
     */
    public function accommodation_type_id(): int
    {
        return $this->accommodation_type_id->to_int();
    }
    /**
     * Whether this row is a manual override (derived plans skip cascade overwrite).
     */
    public function is_override(): bool
    {
        return $this->is_override;
    }
    /**
     * Assign id after first insert (repository only).
     *
     * @param int $id Persisted id.
     *
     * @return void
     *
     * @throws PricingException When id is invalid.
     */
    public function assign_id_after_insert(int $id): void
    {
        if ($id < 1) {
            throw new PricingException('Invalid nightly rate id after insert.', 'ameliastay_rate_plan_invalid_field', 422, array('field' => 'id'));
        }
        $this->id = new EntityId($id);
    }
    /**
     * Mark timestamps from persistence layer.
     *
     * @param string $created Created at UTC mysql.
     * @param string $updated Updated at UTC mysql.
     *
     * @return void
     */
    public function stamp_timestamps(string $created, string $updated): void
    {
        $this->timestamps = $this->timestamps->stamp($created, $updated);
    }
    /**
     * Construct an empty entity used by static factories.
     */
    private function __construct()
    {
        $this->timestamps = new UtcTimestamps();
    }
}
