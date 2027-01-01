<?php

/**
 * Ability: `ameliastay/get-availability-calendar`.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Abilities\Availability;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Availability\Service\AvailabilityCalendarService;
use AmeliaStay\Application\Mcp\Service\DefaultPropertyResolver;
use AmeliaStay\Domain\Availability\Port\ClockProviderInterface;
use AmeliaStay\Infrastructure\Persistence\Calendar\CalendarTimelineQuery;
use AmeliaStay\Infrastructure\WP\Abilities\AbilityCategoryRegistrar;
use AmeliaStay\Infrastructure\WP\Abilities\Support\AbilityInputReader;
use AmeliaStay\Infrastructure\WP\Abilities\Support\AbstractAbility;
use AmeliaStay\Infrastructure\WP\Access\Capabilities;
use DateTimeImmutable;
use DateTimeZone;
use AmeliaStayVendor\Psr\Log\LoggerInterface;
use WP_Error;
/**
 * Per-day availability, arrival/departure closures, remaining inventory, and base nightly rates.
 */
final class GetAvailabilityCalendarAbility extends AbstractAbility
{
    /**
     * @var DefaultPropertyResolver
     * @readonly
     */
    private DefaultPropertyResolver $property_resolver;
    /**
     * @var AvailabilityCalendarService
     * @readonly
     */
    private AvailabilityCalendarService $calendar;
    /**
     * @var CalendarTimelineQuery
     * @readonly
     */
    private CalendarTimelineQuery $timeline;
    /**
     * @var ClockProviderInterface
     * @readonly
     */
    private ClockProviderInterface $clock;
    private const DEFAULT_SPAN_DAYS = 14;
    private const MAX_SPAN_DAYS = 89;
    /**
     * Constructor.
     *
     * @param DefaultPropertyResolver     $property_resolver Property resolver.
     * @param AvailabilityCalendarService $calendar          Arrival/departure closure service.
     * @param CalendarTimelineQuery       $timeline          Inventory and rate statistics query.
     * @param ClockProviderInterface      $clock             UTC clock.
     * @param LoggerInterface|null        $logger            Optional logger.
     */
    public function __construct(DefaultPropertyResolver $property_resolver, AvailabilityCalendarService $calendar, CalendarTimelineQuery $timeline, ClockProviderInterface $clock, ?LoggerInterface $logger = null)
    {
        $this->property_resolver = $property_resolver;
        $this->calendar = $calendar;
        $this->timeline = $timeline;
        $this->clock = $clock;
        parent::__construct($logger);
    }
    /**
     * {@inheritDoc}
     */
    public function id(): string
    {
        return 'ameliastay/get-availability-calendar';
    }
    /**
     * {@inheritDoc}
     */
    protected function label(): string
    {
        return \__('Get Availability Calendar', 'amelia-stay');
    }
    /**
     * {@inheritDoc}
     */
    protected function description(): string
    {
        return \__('Returns per-day arrival/departure availability, remaining room counts, and base nightly rates in cents across a date range (defaults to next 14 days, clamped to 90 days).', 'amelia-stay');
    }
    /**
     * {@inheritDoc}
     */
    protected function category(): string
    {
        return AbilityCategoryRegistrar::AVAILABILITY;
    }
    /**
     * {@inheritDoc}
     */
    protected function annotations(): array
    {
        return array('readonly' => \true, 'destructive' => \false, 'idempotent' => \true);
    }
    /**
     * {@inheritDoc}
     */
    protected function required_capabilities(): array
    {
        return array(Capabilities::MANAGE_BOOKINGS, Capabilities::MANAGE_RATES);
    }
    /**
     * {@inheritDoc}
     */
    protected function input_schema(): array
    {
        return self::object_input_schema(array('property_id' => array('type' => 'integer', 'minimum' => 1, 'description' => \__('Property ID. Optional when only one active property exists.', 'amelia-stay')), 'accommodation_type_id' => array('type' => 'integer', 'minimum' => 1, 'description' => \__('Optional accommodation type ID filter.', 'amelia-stay')), 'from' => array('type' => 'string', 'description' => \__('Start date in YYYY-MM-DD format (defaults to today in property timezone).', 'amelia-stay')), 'to' => array('type' => 'string', 'description' => \__('Inclusive end date in YYYY-MM-DD format (defaults to +14 days, max 90-day span).', 'amelia-stay')), 'rate_plan_id' => array('type' => 'integer', 'minimum' => 1, 'description' => \__('Optional rate plan ID for daily rate statistics.', 'amelia-stay'))));
    }
    /**
     * Execute the ability with normalized input.
     *
     * @param array<string, mixed> $input Normalized input.
     *
     * @return mixed
     */
    protected function handle(array $input)
    {
        $ids = $this->parse_optional_ids($input);
        if ($ids instanceof WP_Error) {
            return $ids;
        }
        $property = $this->property_resolver->resolve($ids['property_id']);
        $property_data = $property->to_api_array();
        $resolved_id = (int) ($property_data['id'] ?? 0);
        $timezone = new DateTimeZone((string) ($property_data['timezone'] ?? 'UTC'));
        $window = $this->resolve_window($input, $timezone);
        if ($window instanceof WP_Error) {
            return $window;
        }
        $closures = $this->calendar->calendar($resolved_id, $ids['accommodation_type_id'], $window[0]->format('Y-m-d'), $window[1]->format('Y-m-d'))->to_array();
        $timeline_data = $this->timeline->run($resolved_id, $window[0], $window[1]->modify('+1 day'), array(), $ids['rate_plan_id']);
        $types = $this->filter_type_statistics($timeline_data['accommodation_types'] ?? array(), $ids['accommodation_type_id']);
        return array('property_id' => $resolved_id, 'currency' => (string) ($property_data['base_currency'] ?? $property_data['currency'] ?? 'USD'), 'from' => $closures['from'], 'to' => $closures['to'], 'today' => $closures['today'], 'dates' => $closures['dates'], 'accommodation_types' => $types, 'overbooking_conflicts' => $timeline_data['overbooking_conflicts'] ?? array());
    }
    /**
     * Validate optional integer filter IDs.
     *
     * @param array<string, mixed> $input Normalized input.
     *
     * @return array{property_id: ?int, accommodation_type_id: ?int, rate_plan_id: ?int}|WP_Error
     */
    private function parse_optional_ids(array $input)
    {
        $out = array('property_id' => null, 'accommodation_type_id' => null, 'rate_plan_id' => null);
        foreach (\array_keys($out) as $key) {
            $parsed = AbilityInputReader::optional_positive_int($input, $key);
            if ($parsed instanceof WP_Error) {
                return $parsed;
            }
            $out[$key] = $parsed;
        }
        return $out;
    }
    /**
     * Parse and clamp the `[from, to]` date range.
     *
     * @param array<string, mixed> $input    Normalized input.
     * @param DateTimeZone         $timezone Property timezone.
     *
     * @return array{0: DateTimeImmutable, 1: DateTimeImmutable}|WP_Error
     */
    private function resolve_window(array $input, DateTimeZone $timezone)
    {
        $utc = new DateTimeZone('UTC');
        $from = AbilityInputReader::optional_ymd_date($input, 'from', $utc);
        if ($from instanceof WP_Error) {
            return $from;
        }
        $to = AbilityInputReader::optional_ymd_date($input, 'to', $utc);
        if ($to instanceof WP_Error) {
            return $to;
        }
        $today_str = $this->clock->now()->setTimezone($timezone)->format('Y-m-d');
        $today = DateTimeImmutable::createFromFormat('!Y-m-d', $today_str, $utc);
        $fallback = $today instanceof DateTimeImmutable ? $today : new DateTimeImmutable('today', $utc);
        return AbilityInputReader::clamp_date_window($from, $to, $fallback, self::DEFAULT_SPAN_DAYS, self::MAX_SPAN_DAYS);
    }
    /**
     * Compact timeline resource rows to daily inventory and rate statistics.
     *
     * @param mixed    $raw_types             Timeline accommodation_types array.
     * @param int|null $accommodation_type_id Optional filter ID.
     *
     * @return array<int, array<string, mixed>>
     */
    private function filter_type_statistics($raw_types, ?int $accommodation_type_id): array
    {
        if (!\is_array($raw_types)) {
            return array();
        }
        $out = array();
        foreach ($raw_types as $type) {
            if (!\is_array($type)) {
                continue;
            }
            $type_id = (int) ($type['id'] ?? 0);
            if (null !== $accommodation_type_id && $accommodation_type_id !== $type_id) {
                continue;
            }
            $out[] = array('id' => $type_id, 'name' => (string) ($type['name'] ?? ''), 'daily_statistics' => $type['daily_statistics'] ?? array());
        }
        return $out;
    }
}
