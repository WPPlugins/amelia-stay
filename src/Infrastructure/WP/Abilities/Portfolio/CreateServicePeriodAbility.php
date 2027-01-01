<?php

/**
 * Ability: `ameliastay/create-service-period`.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Abilities\Portfolio;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Accommodation\Service\AccommodationServicePeriodService;
use AmeliaStay\Application\Mcp\Service\DefaultPropertyResolver;
use AmeliaStay\Infrastructure\WP\Abilities\AbilityCategoryRegistrar;
use AmeliaStay\Infrastructure\WP\Abilities\Support\AbilityInputReader;
use AmeliaStay\Infrastructure\WP\Abilities\Support\AbstractAbility;
use AmeliaStay\Infrastructure\WP\Access\Capabilities;
use DateTimeZone;
use AmeliaStayVendor\Psr\Log\LoggerInterface;
use WP_Error;
/**
 * Places a physical room into Out-of-Order (inventory-blocking) or Out-of-Service (advisory) maintenance.
 */
final class CreateServicePeriodAbility extends AbstractAbility
{
    /**
     * @var DefaultPropertyResolver
     * @readonly
     */
    private DefaultPropertyResolver $property_resolver;
    /**
     * @var AccommodationServicePeriodService
     * @readonly
     */
    private AccommodationServicePeriodService $service_periods;
    /**
     * Constructor.
     *
     * @param DefaultPropertyResolver           $property_resolver Property resolver.
     * @param AccommodationServicePeriodService $service_periods   Shared service period workflow.
     * @param LoggerInterface|null              $logger            Optional logger.
     */
    public function __construct(DefaultPropertyResolver $property_resolver, AccommodationServicePeriodService $service_periods, ?LoggerInterface $logger = null)
    {
        $this->property_resolver = $property_resolver;
        $this->service_periods = $service_periods;
        parent::__construct($logger);
    }
    /**
     * {@inheritDoc}
     */
    public function id(): string
    {
        return 'ameliastay/create-service-period';
    }
    /**
     * {@inheritDoc}
     */
    protected function label(): string
    {
        return \__('Create Room Service Period', 'amelia-stay');
    }
    /**
     * {@inheritDoc}
     */
    protected function description(): string
    {
        return \__('Creates an out_of_order (blocks sellable inventory) or out_of_service (advisory) period on a physical accommodation over [start_date, end_date).', 'amelia-stay');
    }
    /**
     * {@inheritDoc}
     */
    protected function category(): string
    {
        return AbilityCategoryRegistrar::PORTFOLIO;
    }
    /**
     * {@inheritDoc}
     */
    protected function annotations(): array
    {
        return array('readonly' => \false, 'destructive' => \false, 'idempotent' => \false);
    }
    /**
     * {@inheritDoc}
     */
    protected function required_capabilities(): array
    {
        return array(Capabilities::MANAGE_ACCOMMODATIONS);
    }
    /**
     * {@inheritDoc}
     */
    protected function input_schema(): array
    {
        return self::object_input_schema(array('property_id' => array('type' => 'integer', 'minimum' => 1, 'description' => \__('Property ID. Optional when only one active property exists.', 'amelia-stay')), 'accommodation_id' => array('type' => 'integer', 'minimum' => 1, 'description' => \__('Physical accommodation room ID.', 'amelia-stay')), 'service_status' => array('type' => 'string', 'enum' => array('out_of_order', 'out_of_service'), 'description' => \__('out_of_order removes the room from sellable inventory; out_of_service is advisory.', 'amelia-stay')), 'reason' => array('type' => 'string', 'enum' => array('maintenance', 'damage', 'renovation', 'owner_block', 'other'), 'description' => \__('Structured service-period reason (owner_block requires out_of_order).', 'amelia-stay')), 'start_date' => array('type' => 'string', 'description' => \__('Inclusive start date (YYYY-MM-DD).', 'amelia-stay')), 'end_date' => array('type' => 'string', 'description' => \__('Optional exclusive end date (YYYY-MM-DD); omit for an open-ended block.', 'amelia-stay')), 'notes' => array('type' => 'string', 'description' => \__('Optional internal housekeeping/maintenance note.', 'amelia-stay'))), array('accommodation_id', 'service_status', 'reason', 'start_date'));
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
        $room_id = AbilityInputReader::require_positive_int($input, 'accommodation_id');
        if ($room_id instanceof WP_Error) {
            return $room_id;
        }
        $status = AbilityInputReader::require_non_empty_string($input, 'service_status');
        if ($status instanceof WP_Error) {
            return $status;
        }
        $reason = AbilityInputReader::require_non_empty_string($input, 'reason');
        if ($reason instanceof WP_Error) {
            return $reason;
        }
        $utc = new DateTimeZone('UTC');
        $start = AbilityInputReader::require_ymd_date($input, 'start_date', $utc);
        if ($start instanceof WP_Error) {
            return $start;
        }
        $end = AbilityInputReader::optional_ymd_date($input, 'end_date', $utc);
        if ($end instanceof WP_Error) {
            return $end;
        }
        $property_data = $this->property_resolver->resolve($property_id)->to_api_array();
        $resolved_id = (int) ($property_data['id'] ?? 0);
        $result = $this->service_periods->create($resolved_id, $room_id, $status, $reason, AbilityInputReader::optional_string($input, 'notes'), $start, $end, \get_current_user_id());
        $period = $result->period;
        return array('service_period' => array('id' => $period->id, 'property_id' => $period->property_id, 'accommodation_id' => $period->accommodation_id, 'service_status' => $period->service_status->value, 'reason' => $period->reason->value, 'notes' => $period->notes, 'start_date' => $period->start_date->format('Y-m-d'), 'end_date' => null !== $period->end_date ? $period->end_date->format('Y-m-d') : null, 'blocks_inventory' => $period->service_status->blocks_inventory()), 'conflicts' => $result->conflicts, 'warnings' => $result->warnings);
    }
}
