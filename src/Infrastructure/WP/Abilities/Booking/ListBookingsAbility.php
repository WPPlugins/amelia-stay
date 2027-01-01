<?php

/**
 * Ability: `ameliastay/list-bookings`.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Abilities\Booking;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Mcp\Service\DefaultPropertyResolver;
use AmeliaStay\Domain\Availability\Port\ClockProviderInterface;
use AmeliaStay\Domain\Booking\ReadModel\BookingListCriteria;
use AmeliaStay\Infrastructure\Persistence\Booking\BookingListReader;
use AmeliaStay\Infrastructure\WP\Abilities\AbilityCategoryRegistrar;
use AmeliaStay\Infrastructure\WP\Abilities\Support\AbilityErrorMapper;
use AmeliaStay\Infrastructure\WP\Abilities\Support\AbilityInputReader;
use AmeliaStay\Infrastructure\WP\Abilities\Support\AbstractAbility;
use AmeliaStay\Infrastructure\WP\Access\Capabilities;
use InvalidArgumentException;
use AmeliaStayVendor\Psr\Log\LoggerInterface;
use WP_Error;
/**
 * Semantic-intent reservation listing covering arrivals, departures, in-house, unassigned, and filtered searches.
 */
final class ListBookingsAbility extends AbstractAbility
{
    /**
     * @var DefaultPropertyResolver
     * @readonly
     */
    private DefaultPropertyResolver $property_resolver;
    /**
     * @var BookingListReader
     * @readonly
     */
    private BookingListReader $reader;
    /**
     * @var ClockProviderInterface
     * @readonly
     */
    private ClockProviderInterface $clock;
    /**
     * Constructor.
     *
     * @param DefaultPropertyResolver $property_resolver Property resolver.
     * @param BookingListReader       $reader            Shared booking list read model.
     * @param ClockProviderInterface  $clock             UTC clock.
     * @param LoggerInterface|null    $logger            Optional logger.
     */
    public function __construct(DefaultPropertyResolver $property_resolver, BookingListReader $reader, ClockProviderInterface $clock, ?LoggerInterface $logger = null)
    {
        $this->property_resolver = $property_resolver;
        $this->reader = $reader;
        $this->clock = $clock;
        parent::__construct($logger);
    }
    /**
     * {@inheritDoc}
     */
    public function id(): string
    {
        return 'ameliastay/list-bookings';
    }
    /**
     * {@inheritDoc}
     */
    protected function label(): string
    {
        return \__('List Bookings', 'amelia-stay');
    }
    /**
     * {@inheritDoc}
     */
    protected function description(): string
    {
        return \__('Searches and filters reservations for a property by view (upcoming, in_house, needs_action, past, all), status, date_type (check_in, check_out, stay, created_at) with date_from/date_to, room_assignment (assigned/unassigned), guest_id, or free-text search.', 'amelia-stay');
    }
    /**
     * {@inheritDoc}
     */
    protected function category(): string
    {
        return AbilityCategoryRegistrar::BOOKINGS;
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
        return array(Capabilities::MANAGE_BOOKINGS);
    }
    /**
     * {@inheritDoc}
     */
    protected function input_schema(): array
    {
        return self::object_input_schema(array('property_id' => array('type' => 'integer', 'minimum' => 1, 'description' => \__('Property ID. Optional when only one active property exists.', 'amelia-stay')), 'view' => array('type' => 'string', 'enum' => BookingListCriteria::VIEWS, 'default' => 'all', 'description' => \__('Preset view filter.', 'amelia-stay')), 'status' => array('type' => 'string', 'enum' => BookingListCriteria::STATUSES, 'description' => \__('Optional booking status filter.', 'amelia-stay')), 'date_type' => array('type' => 'string', 'enum' => array('check_in', 'check_out', 'stay', 'created_at'), 'default' => 'check_in', 'description' => \__('Which date field date_from and date_to apply to.', 'amelia-stay')), 'date_from' => array('type' => 'string', 'description' => \__('Optional start date filter (YYYY-MM-DD in property timezone).', 'amelia-stay')), 'date_to' => array('type' => 'string', 'description' => \__('Optional end date filter (YYYY-MM-DD in property timezone).', 'amelia-stay')), 'room_assignment' => array('type' => 'string', 'enum' => array('assigned', 'unassigned'), 'description' => \__('Filter by physical room assignment state.', 'amelia-stay')), 'accommodation_type_id' => array('type' => 'integer', 'minimum' => 1, 'description' => \__('Optional accommodation type ID filter.', 'amelia-stay')), 'guest_id' => array('type' => 'integer', 'minimum' => 1, 'description' => \__('Optional guest ID filter.', 'amelia-stay')), 'search' => array('type' => 'string', 'description' => \__('Free-text search across booking number, guest name, or email.', 'amelia-stay')), 'page' => array('type' => 'integer', 'minimum' => 1, 'default' => 1), 'per_page' => array('type' => 'integer', 'minimum' => 1, 'maximum' => 100, 'default' => 25)));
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
        $property_id = AbilityInputReader::optional_positive_int($input, 'property_id');
        if ($property_id instanceof WP_Error) {
            return $property_id;
        }
        $filters = $this->build_criteria_filters($input);
        if ($filters instanceof WP_Error) {
            return $filters;
        }
        $property = $this->property_resolver->resolve($property_id);
        $property_data = $property->to_api_array();
        $resolved_id = (int) ($property_data['id'] ?? 0);
        $timezone = (string) ($property_data['timezone'] ?? 'UTC');
        try {
            $criteria = new BookingListCriteria($resolved_id, $filters, $timezone, $this->clock->now());
        } catch (InvalidArgumentException $exception) {
            return AbilityErrorMapper::invalid_field('date_range', $exception->getMessage());
        }
        $page = $this->reader->page($criteria);
        $page['property_id'] = $resolved_id;
        $page['currency'] = (string) ($property_data['base_currency'] ?? $property_data['currency'] ?? 'USD');
        return $page;
    }
    /**
     * Normalize ability input into `BookingListCriteria` filter map.
     *
     * @param array<string, mixed> $input Normalized input.
     *
     * @return array<string, mixed>|WP_Error
     */
    private function build_criteria_filters(array $input)
    {
        $pagination = AbilityInputReader::pagination($input, 25, 100);
        $view = AbilityInputReader::optional_string($input, 'view') ?? 'all';
        $date_type = AbilityInputReader::optional_string($input, 'date_type') ?? 'check_in';
        $filters = array('view' => $view, 'date_type' => $date_type, 'page' => $pagination['page'], 'per_page' => $pagination['per_page']);
        $status = AbilityInputReader::optional_string($input, 'status');
        if (null !== $status) {
            $filters['statuses'] = array($status);
        }
        foreach (array('date_from', 'date_to', 'room_assignment', 'search') as $str_key) {
            $val = AbilityInputReader::optional_string($input, $str_key);
            if (null !== $val) {
                $filters[$str_key] = $val;
            }
        }
        foreach (array('accommodation_type_id', 'guest_id') as $int_key) {
            $val = AbilityInputReader::optional_positive_int($input, $int_key);
            if ($val instanceof WP_Error) {
                return $val;
            }
            if (null !== $val) {
                $filters[$int_key] = $val;
            }
        }
        return $filters;
    }
}
