<?php

/**
 * Resolved target for the public booking form.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Frontend;

defined( 'ABSPATH' ) || exit;

/** A ready property/type/plan or an unavailable target with an editor-facing reason. */
final class BookingFormTarget
{
    /**
     * @var int
     */
    private int $property_id;
    /**
     * @var int|null
     */
    private ?int $accommodation_type_id;
    /**
     * @var int|null
     */
    private ?int $rate_plan_id;
    /**
     * @var int|null
     */
    private ?int $ignored_rate_plan_id;
    /**
     * @var string|null
     */
    private ?string $reason;
    /**
     * @var int
     */
    private int $subject_id;
    /**
     * @var int[]
     */
    private array $type_ids = array();
    /**
     * @var bool
     */
    private bool $single = \false;
    /**
     * @var int[]
     * @readonly
     */
    public array $unpriced_ids = array();
    /** No active property can supply a default. */
    public const NO_ACTIVE_PROPERTY = 'no_active_property';
    /** The explicitly selected property is unavailable. */
    public const PROPERTY_UNAVAILABLE = 'property_unavailable';
    /** The selected type is unavailable in the resolved property. */
    public const TYPE_UNAVAILABLE = 'type_unavailable';
    /** The selected types have no public nightly price. */
    public const TYPE_UNPRICED = 'type_unpriced';
    /** No type in this property has a public nightly price. */
    public const NO_PRICED_TYPES = 'no_priced_types';
    /**
     * Constructor; callers use the named constructors.
     *
     * @param int         $property_id Property id.
     * @param int|null    $accommodation_type_id Type id.
     * @param int|null    $rate_plan_id Plan id.
     * @param int|null    $ignored_rate_plan_id Ignored plan id.
     * @param string|null $reason Unavailable reason.
     * @param int         $subject_id Invalid selection.
     * @param int[]       $type_ids Stable sorted shortcode filter.
     * @param bool        $single Accommodation page mode.
     * @param int[]       $unpriced_ids Requested types omitted for lack of public prices.
     */
    private function __construct(int $property_id, ?int $accommodation_type_id, ?int $rate_plan_id, ?int $ignored_rate_plan_id, ?string $reason, int $subject_id, array $type_ids = array(), bool $single = \false, array $unpriced_ids = array())
    {
        $this->property_id = $property_id;
        $this->accommodation_type_id = $accommodation_type_id;
        $this->rate_plan_id = $rate_plan_id;
        $this->ignored_rate_plan_id = $ignored_rate_plan_id;
        $this->reason = $reason;
        $this->subject_id = $subject_id;
        $this->type_ids = $type_ids;
        $this->single = $single;
        $this->unpriced_ids = $unpriced_ids;
    }
    /**
     * A target the form can render.
     *
     * @param int      $property_id Property id.
     * @param int|null $accommodation_type_id Type id.
     * @param int|null $rate_plan_id Plan id.
     * @param int|null $ignored_rate_plan_id Ignored plan id.
     * @param int[]    $type_ids Stable sorted shortcode filter.
     * @param bool     $single Accommodation page mode.
     */
    public static function ready(int $property_id, ?int $accommodation_type_id, ?int $rate_plan_id, ?int $ignored_rate_plan_id, array $type_ids = array(), bool $single = \false): self
    {
        return new self($property_id, $accommodation_type_id, $rate_plan_id, $ignored_rate_plan_id, null, 0, array() !== $type_ids ? $type_ids : (null === $accommodation_type_id ? array() : array($accommodation_type_id)), $single);
    }
    /**
     * An unavailable selection, never silently broadened to another target.
     *
     * @param string $reason Unavailable reason.
     * @param int    $subject_id Invalid selection.
     */
    public static function unavailable(string $reason, int $subject_id): self
    {
        return new self(0, null, null, null, $reason, $subject_id);
    }
    /**
     * Reclassify a ready target when its catalog cannot supply the requested form.
     *
     * @param bool     $property_available Whether payment configuration still resolves the property.
     * @param int|null $missing_type_id The listed type the catalog lacks, when known.
     */
    public function without_catalog(bool $property_available, ?int $missing_type_id = null): self
    {
        return $property_available && array() !== $this->type_ids ? self::unavailable(self::TYPE_UNAVAILABLE, $missing_type_id ?? $this->type_ids[0]) : self::unavailable(self::PROPERTY_UNAVAILABLE, $this->property_id);
    }
    /**
     * Narrow a valid shortcode filter to its publicly priced types.
     *
     * @param int[] $priced Catalog type ids.
     * @param int[] $unpriced Hidden active type ids.
     */
    public function for_catalog(array $priced, array $unpriced): self
    {
        $missing = \array_values(\array_diff($this->type_ids, $priced, $unpriced));
        if (array() !== $missing) {
            return $this->without_catalog(\true, $missing[0]);
        }
        $dropped = \array_values(\array_intersect($this->type_ids, $unpriced));
        $kept = \array_values(\array_diff($this->type_ids, $dropped));
        if (array() !== $dropped && array() === $kept) {
            return new self(0, null, null, null, self::TYPE_UNPRICED, $dropped[0], array(), \false, $dropped);
        }
        if (array() === $priced) {
            return self::unavailable(self::NO_PRICED_TYPES, $this->property_id);
        }
        if (array() === $dropped) {
            return $this;
        }
        return new self($this->property_id, null, $this->rate_plan_id, $this->ignored_rate_plan_id, null, 0, $kept, \false, $dropped);
    }
    /** Whether the target can render a form. */
    public function is_ready(): bool
    {
        return null === $this->reason;
    }
    /** Resolved property. */
    public function property_id(): int
    {
        return $this->property_id;
    }
    /** Optional type. */
    public function accommodation_type_id(): ?int
    {
        return $this->accommodation_type_id;
    }
    /**
     * Stable type filter.
     *
     * @return list<int>
     */
    public function type_ids(): array
    {
        return $this->type_ids;
    }
    /** Whether this target is an accommodation page. */
    public function is_single(): bool
    {
        return $this->single;
    }
    /** Optional public plan. */
    public function rate_plan_id(): ?int
    {
        return $this->rate_plan_id;
    }
    /** Plan ignored because it is not public for this property. */
    public function ignored_rate_plan_id(): ?int
    {
        return $this->ignored_rate_plan_id;
    }
    /** Unavailable reason, if any. */
    public function reason(): ?string
    {
        return $this->reason;
    }
    /** Id used in the editor's unavailable notice. */
    public function subject_id(): int
    {
        return $this->subject_id;
    }
}
