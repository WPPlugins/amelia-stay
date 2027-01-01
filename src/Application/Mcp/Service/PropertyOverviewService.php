<?php

/**
 * Builds the daily operational overview of a property.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Mcp\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Mcp\Port\PropertyOverviewReaderInterface;
use AmeliaStay\Domain\Accommodation\Repository\AccommodationRepositoryInterface;
use AmeliaStay\Domain\AccommodationType\Repository\AccommodationTypeQueryFilter;
use AmeliaStay\Domain\AccommodationType\Repository\AccommodationTypeRepositoryInterface;
use AmeliaStay\Domain\Availability\Port\ClockProviderInterface;
use AmeliaStay\Domain\Property\Entity\Property;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use AmeliaStay\Domain\Shared\ValueObject\LifecycleStatus;
use DateTimeZone;
/**
 * Aggregates property metadata, inventory counts, and daily front-desk indicators.
 */
final class PropertyOverviewService
{
    /**
     * @var AccommodationTypeRepositoryInterface
     * @readonly
     */
    private AccommodationTypeRepositoryInterface $accommodation_types;
    /**
     * @var AccommodationRepositoryInterface
     * @readonly
     */
    private AccommodationRepositoryInterface $accommodations;
    /**
     * @var PropertyOverviewReaderInterface
     * @readonly
     */
    private PropertyOverviewReaderInterface $overview_reader;
    /**
     * @var ClockProviderInterface
     * @readonly
     */
    private ClockProviderInterface $clock;
    /**
     * Constructor.
     *
     * @param AccommodationTypeRepositoryInterface $accommodation_types Accommodation types.
     * @param AccommodationRepositoryInterface     $accommodations      Physical rooms.
     * @param PropertyOverviewReaderInterface      $overview_reader     Daily counters read model.
     * @param ClockProviderInterface               $clock               UTC clock.
     */
    public function __construct(AccommodationTypeRepositoryInterface $accommodation_types, AccommodationRepositoryInterface $accommodations, PropertyOverviewReaderInterface $overview_reader, ClockProviderInterface $clock)
    {
        $this->accommodation_types = $accommodation_types;
        $this->accommodations = $accommodations;
        $this->overview_reader = $overview_reader;
        $this->clock = $clock;
    }
    /**
     * Compute the operational snapshot for the given property.
     *
     * @param Property $property Target property.
     *
     * @return array<string, mixed>
     */
    public function build(Property $property): array
    {
        $data = $property->to_api_array();
        $property_id = (int) ($data['id'] ?? 0);
        $timezone = (string) ($data['timezone'] ?? 'UTC');
        $today = $this->clock->now()->setTimezone(new DateTimeZone($timezone))->format('Y-m-d');
        $entity_id = new EntityId($property_id);
        $active_type = new AccommodationTypeQueryFilter(LifecycleStatus::Active()->value, 1, 0);
        $counts = $this->overview_reader->read_counts($property_id, $timezone, $today);
        return array('property' => array('id' => $property_id, 'name' => (string) ($data['name'] ?? ''), 'type' => (string) ($data['type'] ?? ''), 'status' => (string) ($data['status'] ?? ''), 'timezone' => $timezone, 'currency' => (string) ($data['base_currency'] ?? $data['currency'] ?? 'USD'), 'check_in_time' => (string) ($data['check_in_time'] ?? ''), 'check_out_time' => (string) ($data['check_out_time'] ?? '')), 'business_date' => $today, 'inventory' => array('active_accommodation_types' => $this->accommodation_types->count_by_property($entity_id, $active_type), 'active_rooms' => $this->accommodations->count_by_property($entity_id, LifecycleStatus::Active()->value)), 'front_desk' => array('arriving_today' => $counts['arriving_today'], 'departing_today' => $counts['departing_today'], 'in_house' => $counts['in_house'], 'needs_action' => $counts['needs_action'], 'unassigned_upcoming' => $counts['unassigned_upcoming']), 'conflicts' => array('conflict_dates_count' => $counts['conflict_dates_count']));
    }
}
