<?php

/**
 * Sanitized public shortcode attributes.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Frontend;

defined( 'ABSPATH' ) || exit;

/** Canonical names take precedence over their backwards-compatible aliases. */
final class BookingContext
{
    /**
     * @var int|null
     * @readonly
     */
    public ?int $property;
    /**
     * @var int|null
     * @readonly
     */
    public ?int $type;
    /**
     * @var int|null
     * @readonly
     */
    public ?int $rate_plan;
    /**
     * @var bool
     * @readonly
     */
    public bool $single = \false;
    /**
     * Shortcode defaults.
     *
     * @var array<string,string>
     */
    public const DEFAULTS = array('property' => '', 'type' => '', 'rate_plan' => '', 'property_id' => '', 'accommodation_type_id' => '', 'rate_plan_id' => '');
    /**
     * Sorted type filter, empty for the whole property; zero denotes invalid input.
     *
     * @var list<int>
     * @readonly
     */
    public array $type_ids;
    /**
     * Constructor.
     *
     * @param int|null       $property Property id; null when absent, zero when invalid.
     * @param int|null       $type Single type id; null for no filter or multiple types.
     * @param int|null       $rate_plan Plan id; null when absent, zero when invalid.
     * @param list<int>|null $type_ids Sorted filter; null retains the singular constructor contract.
     * @param bool           $single Whether the accommodation shortcode owns this context.
     */
    public function __construct(?int $property, ?int $type, ?int $rate_plan, ?array $type_ids = null, bool $single = \false)
    {
        $this->property = $property;
        $this->type = $type;
        $this->rate_plan = $rate_plan;
        $this->single = $single;
        $this->type_ids = $type_ids ?? (null === $type ? array() : array($type));
    }
    /**
     * Parse only supported attributes; old dates and party counts are ignored.
     *
     * @param array<string,mixed>|string $attributes WordPress shortcode attributes.
     * @param string                     $tag Registered booking shortcode tag.
     */
    public static function from_attributes($attributes, string $tag = \AmeliaStay\Infrastructure\WP\Frontend\BookingShortcode::TAG): self
    {
        $attributes = is_array($attributes) ? $attributes : array();
        foreach (array('property' => 'property_id', 'type' => 'accommodation_type_id', 'rate_plan' => 'rate_plan_id') as $canonical => $alias) {
            if (!array_key_exists($canonical, $attributes) && array_key_exists($alias, $attributes)) {
                $attributes[$canonical] = $attributes[$alias];
            }
        }
        $attributes = \shortcode_atts(self::DEFAULTS, $attributes, $tag);
        $single = \AmeliaStay\Infrastructure\WP\Frontend\BookingShortcode::ACCOMMODATION_TAG === $tag;
        $type_ids = self::types($attributes['type'], $single);
        $type = 1 === count($type_ids) ? $type_ids[0] : null;
        return new self(self::id($attributes['property']), $type, self::id($attributes['rate_plan']), $type_ids, $single);
    }
    /**
     * Reject the whole selection if any member is invalid; never silently broaden it.
     *
     * @param mixed $value Raw type attribute.
     * @param bool  $single Exactly one supplied id is required for an accommodation page.
     * @return list<int>
     */
    private static function types($value, bool $single): array
    {
        if (!is_scalar($value)) {
            return array(0);
        }
        $value = trim((string) $value);
        if ('' === $value) {
            return $single ? array(0) : array();
        }
        $parts = explode(',', $value);
        if ($single && 1 !== count($parts)) {
            return array(0);
        }
        $ids = array_map(static fn(string $part): int => self::id($part) ?? 0, $parts);
        if (in_array(0, $ids, \true)) {
            return array(0);
        }
        $ids = array_values(array_unique($ids));
        sort($ids, \SORT_NUMERIC);
        return $ids;
    }
    /**
     * Accept digits only without overflowing, distinguishing absence from invalid input.
     *
     * @param mixed $value Raw id attribute.
     */
    private static function id($value): ?int
    {
        if (!is_scalar($value)) {
            return 0;
        }
        $value = trim((string) $value);
        if ('' === $value) {
            return null;
        }
        $digits = ltrim($value, '0');
        return 1 === preg_match('/^\d+$/', $value) && (int) $value > 0 && (string) (int) $value === $digits ? (int) $value : 0;
    }
}
