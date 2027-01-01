<?php

/**
 * Rate plan aggregate root.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\RatePlan\Entity;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\RatePlan\ValueObject\RatePlanPolicyReference;
use AmeliaStay\Domain\Exception\PricingException;
use AmeliaStay\Domain\RatePlan\Event\RatePlanCreated;
use AmeliaStay\Domain\RatePlan\Service\RatePlanApiPresenter;
use AmeliaStay\Domain\RatePlan\Service\RatePlanCancellationPolicyIdParser;
use AmeliaStay\Domain\RatePlan\Service\RatePlanIdAssignment;
use AmeliaStay\Domain\RatePlan\Service\RatePlanValidation;
use AmeliaStay\Domain\RatePlan\ValueObject\RatePlanGuestDetails;
use AmeliaStay\Domain\RatePlan\ValueObject\RatePlanPricingAdjustments;
use AmeliaStay\Domain\RatePlan\ValueObject\RatePlanDerivationState;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use AmeliaStay\Domain\Shared\ValueObject\ExtensionValues;
use AmeliaStay\Domain\Shared\ValueObject\LifecycleStatus;
use AmeliaStay\Domain\Shared\ValueObject\UtcTimestamps;
/**
 * Aggregate root for rate plan lifecycle and persistence boundaries.
 */
final class RatePlan
{
    /**
     * Primary key when persisted.
     *
     * @var EntityId|null
     */
    private ?EntityId $id;
    /**
     * Owning property.
     *
     * @var EntityId
     */
    private EntityId $property_id;
    /**
     * Parent link and derivation rule.
     *
     * @var RatePlanDerivationState
     */
    private RatePlanDerivationState $derivation;
    /**
     * Display name.
     *
     * @var string
     */
    private string $name;
    /**
     * URL slug unique per property.
     *
     * @var string
     */
    private string $slug;
    /**
     * Guest-facing description and meal plan.
     *
     * @var RatePlanGuestDetails
     */
    private RatePlanGuestDetails $guest_details;
    /**
     * Whether visible in the public booking widget.
     *
     * @var bool
     */
    private bool $is_public;
    /**
     * Booking policy reference (null id = property default) and its resolvability.
     *
     * @var RatePlanPolicyReference
     */
    private RatePlanPolicyReference $booking_policy;
    /**
     * Weekday adjustments.
     *
     * @var RatePlanPricingAdjustments
     */
    private RatePlanPricingAdjustments $adjustments;
    /**
     * Manual sort order.
     *
     * @var int
     */
    private int $sort_order;
    /**
     * Minimum hours before check-in when booking (0 = none).
     *
     * @var int
     */
    private int $min_advance_hours;
    /**
     * Lifecycle status.
     *
     * @var LifecycleStatus
     */
    private LifecycleStatus $status;
    /**
     * Created/updated UTC timestamps.
     *
     * @var UtcTimestamps
     */
    private UtcTimestamps $timestamps;
    /**
     * Values of optional code.
     *
     * @var ExtensionValues
     */
    private ExtensionValues $extensions;
    /**
     * Buffered domain events.
     *
     * @var list<object>
     */
    private array $domain_events = array();
    /**
     * Named constructor for new rate plans.
     *
     * @param array<string, mixed> $data Input payload.
     *
     * @return self
     *
     * @throws PricingException When validation fails.
     */
    public static function create(array $data): self
    {
        $p = \AmeliaStay\Domain\RatePlan\Entity\RatePlanAssembly::parts_for_create($data);
        $self = new self();
        $self->id = null;
        self::hydrate_core_fields($self, $p);
        $self->timestamps = new UtcTimestamps();
        $self->domain_events[] = new RatePlanCreated($p['property_id_int'], $p['slug_value']);
        return $self;
    }
    /**
     * Hydrate from a database row.
     *
     * @param array<string, mixed>|\stdClass $row Database row.
     *
     * @return self
     *
     * @throws PricingException When id is missing or invalid.
     */
    public static function reconstitute($row): self
    {
        $p = \AmeliaStay\Domain\RatePlan\Entity\RatePlanAssembly::parts_for_row((array) $row);
        $self = new self();
        $self->id = $p['id'];
        self::hydrate_core_fields($self, $p);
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
        $data = array('property_id' => $this->property_id->to_int(), 'name' => $this->name, 'slug' => $this->slug, 'description' => $this->guest_details->description(), 'meal_plan' => $this->guest_details->meal_plan_key(), 'is_public' => $this->is_public ? 1 : 0, 'cancellation_policy_id' => $this->booking_policy->policy_id_int(), 'sort_order' => $this->sort_order, 'min_advance_hours' => $this->min_advance_hours, 'status' => $this->status->value, 'created_at' => $this->timestamps->created(), 'updated_at' => $this->timestamps->updated());
        $data = array_merge($data, $this->derivation->to_persistence_columns(), $this->adjustments->to_persistence_columns());
        if (null !== $this->id) {
            $data['id'] = $this->id->to_int();
        }
        return $data;
    }
    /**
     * Drain recorded domain events.
     *
     * @return list<object>
     */
    public function pull_domain_events(): array
    {
        $events = $this->domain_events;
        $this->domain_events = array();
        return $events;
    }
    /**
     * Identifier when persisted.
     */
    public function get_id(): ?int
    {
        return null === $this->id ? null : $this->id->to_int();
    }
    /**
     * Owning property id.
     */
    public function get_property_id(): int
    {
        return $this->property_id->to_int();
    }
    /**
     * Minimum advance booking hours (0 = none).
     */
    public function get_min_advance_hours(): int
    {
        return $this->min_advance_hours;
    }
    /**
     * Human-readable plan name.
     */
    public function get_name(): string
    {
        return $this->name;
    }
    /**
     * Meal plan key, or null when not set.
     */
    public function get_meal_plan(): ?string
    {
        return $this->guest_details->meal_plan_key();
    }
    /**
     * Return the DOW multiplier for a specific day.
     *
     * @param string $day_of_week Lowercase full day name (e.g. "monday").
     *
     * @return float
     */
    public function get_dow_multiplier(string $day_of_week): float
    {
        return $this->adjustments->dow()->multiplier_for($day_of_week);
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
        RatePlanIdAssignment::assign_after_insert($this, $id);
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
     * Replace mutable fields from a partial payload (PATCH semantics for provided keys).
     *
     * @param array<string, mixed> $data Changed fields only.
     *
     * @return void
     *
     * @throws PricingException When validation fails.
     */
    public function apply_update(array $data): void
    {
        $this->apply_identity_patch($data);
        $this->apply_settings_patch($data);
        $this->apply_derivation_patch($data);
        $this->apply_status_patch($data);
    }
    /**
     * Values optional code keeps with this plan. The plan does not use them.
     */
    public function extensions(): ExtensionValues
    {
        return $this->extensions;
    }
    /**
     * API-facing representation.
     *
     * @return array<string, mixed>
     */
    public function to_api_array(): array
    {
        return RatePlanApiPresenter::to_api_array($this);
    }
    /**
     * Whether this plan derives from a parent (BAR, etc.).
     */
    public function is_derived(): bool
    {
        return $this->derivation->is_derived();
    }
    /**
     * Parent rate plan id when derived.
     */
    public function get_parent_rate_plan_id(): ?int
    {
        return $this->derivation->get_parent_rate_plan_id();
    }
    /**
     * Derivation rule type when derived (percentage or fixed).
     *
     * @return string|null percentage|fixed
     */
    public function get_derivation_type(): ?string
    {
        return $this->derivation->get_derivation_type();
    }
    /**
     * Percentage derivation factor when type is percentage.
     */
    public function get_derivation_percentage_factor(): ?float
    {
        return $this->derivation->get_derivation_percentage_factor();
    }
    /**
     * Fixed derivation delta in cents when type is fixed.
     */
    public function get_derivation_fixed_delta_cents(): ?int
    {
        return $this->derivation->get_derivation_fixed_delta_cents();
    }
    /**
     * Optional minimum derived amount in cents (property base currency).
     */
    public function get_cost_floor_cents(): ?int
    {
        return $this->derivation->get_cost_floor_cents();
    }
    /**
     * Whether derived stop-sell changes propagate.
     */
    public function is_cascade_stop_sell(): bool
    {
        return $this->derivation->is_cascade_stop_sell();
    }
    /**
     * Lifecycle status (active, inactive, deleted).
     */
    public function get_status(): string
    {
        return $this->status->value;
    }
    /**
     * Whether the plan is shown in public booking surfaces.
     */
    public function is_public(): bool
    {
        return $this->is_public;
    }
    /**
     * Active and public — suitable for guest-facing availability and search.
     */
    public function is_eligible_for_public_booking(): bool
    {
        return LifecycleStatus::Active() === $this->status && $this->is_public && $this->booking_policy->is_resolvable();
    }
    /**
     * Explicit booking policy id, or null when the plan uses the property default.
     */
    public function get_cancellation_policy_id(): ?int
    {
        return $this->booking_policy->policy_id_int();
    }
    /**
     * Update name, slug, description and meal plan when present.
     *
     * @param array<string, mixed> $data Payload.
     *
     * @return void
     */
    private function apply_identity_patch(array $data): void
    {
        if (isset($data['name'])) {
            $this->name = RatePlanValidation::assert_name((string) $data['name']);
        }
        if (isset($data['slug'])) {
            $this->slug = RatePlanValidation::assert_slug((string) $data['slug']);
        }
        $this->guest_details = $this->guest_details->with_patch($data);
    }
    /**
     * Update visibility, DOW adjustment, sort order.
     *
     * @param array<string, mixed> $data Payload.
     *
     * @return void
     */
    private function apply_settings_patch(array $data): void
    {
        if (\array_key_exists('is_public', $data)) {
            $this->is_public = RatePlanValidation::normalize_is_public($data['is_public']);
        }
        $this->adjustments->apply_dow_update($data);
        if (isset($data['sort_order'])) {
            $this->sort_order = RatePlanValidation::assert_sort_order((int) $data['sort_order']);
        }
        if (\array_key_exists('min_advance_hours', $data)) {
            $this->min_advance_hours = RatePlanValidation::normalize_min_advance_hours($data['min_advance_hours']);
        }
        if (\array_key_exists('cancellation_policy_id', $data)) {
            $this->booking_policy = $this->booking_policy->with_policy_id(RatePlanCancellationPolicyIdParser::parse_optional($data['cancellation_policy_id']));
        }
    }
    /**
     * Update parent / derivation when any related key is present.
     *
     * @param array<string, mixed> $data Payload.
     *
     * @return void
     */
    private function apply_derivation_patch(array $data): void
    {
        if (!\AmeliaStay\Domain\RatePlan\Entity\RatePlanDerivationPatchAssistant::derivation_payload_touched($data)) {
            return;
        }
        $next_parent = \AmeliaStay\Domain\RatePlan\Entity\RatePlanDerivationPatchAssistant::resolve_next_parent($this->derivation, $data);
        $inputs = \AmeliaStay\Domain\RatePlan\Entity\RatePlanDerivationPatchAssistant::merge_derivation_inputs($this->derivation, $data, null !== $next_parent);
        $d = RatePlanValidation::normalize_derivation_fields($next_parent, $inputs['type'], $inputs['value'], $inputs['floor'], $inputs['cascade']);
        $this->derivation->set_from_normalized($next_parent, $d);
    }
    /**
     * Update lifecycle status when allowed.
     *
     * @param array<string, mixed> $data Payload.
     *
     * @return void
     *
     * @throws PricingException When deleted status is requested.
     */
    private function apply_status_patch(array $data): void
    {
        if (!isset($data['status'])) {
            return;
        }
        $next = RatePlanValidation::assert_status((string) $data['status']);
        if (LifecycleStatus::Deleted() === $next) {
            throw new PricingException('Cannot set rate plan status to deleted via update.', 'ameliastay_rate_plan_invalid_field', 422, array('field' => 'status'));
        }
        $this->status = $next;
    }
    /**
     * Shared field wiring for {@see self::create()} and {@see self::reconstitute()}.
     *
     * @param self                 $aggregate Mutable instance being hydrated.
     * @param array<string, mixed> $p         Normalized assembly payload (create or row).
     */
    private static function hydrate_core_fields(self $aggregate, array $p): void
    {
        $aggregate->property_id = $p['property_id'];
        $aggregate->derivation = new RatePlanDerivationState($p['parent_rate_plan_id'], $p['derivation_type'], $p['percentage_factor'], $p['fixed_delta_cents'], $p['cost_floor_cents'], $p['cascade_stop_sell']);
        $aggregate->name = $p['name'];
        $aggregate->slug = $p['slug'];
        $aggregate->guest_details = new RatePlanGuestDetails($p['description'], $p['meal_plan']);
        $aggregate->is_public = $p['is_public'];
        $aggregate->booking_policy = new RatePlanPolicyReference($p['cancellation_policy_id'], (bool) ($p['has_booking_policy'] ?? \true));
        $aggregate->adjustments = new RatePlanPricingAdjustments($p['dow_adjustment']);
        $aggregate->sort_order = $p['sort_order'];
        $aggregate->min_advance_hours = $p['min_advance_hours'];
        $aggregate->status = $p['status'];
    }
    /**
     * Construct an empty aggregate used by static factories.
     */
    private function __construct()
    {
        $this->timestamps = new UtcTimestamps();
        $this->extensions = new ExtensionValues();
    }
}
