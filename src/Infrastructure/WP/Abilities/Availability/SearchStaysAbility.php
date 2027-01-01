<?php

/**
 * Ability: `ameliastay/search-stays`.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Abilities\Availability;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Availability\DTO\StaySearchQuery;
use AmeliaStay\Application\Availability\Service\StaySearchService;
use AmeliaStay\Application\Mcp\Service\DefaultPropertyResolver;
use AmeliaStay\Infrastructure\WP\Abilities\AbilityCategoryRegistrar;
use AmeliaStay\Infrastructure\WP\Abilities\Support\AbilityErrorMapper;
use AmeliaStay\Infrastructure\WP\Abilities\Support\AbilityInputReader;
use AmeliaStay\Infrastructure\WP\Abilities\Support\AbstractAbility;
use AmeliaStay\Infrastructure\WP\Access\Capabilities;
use DateTimeZone;
use AmeliaStayVendor\Psr\Log\LoggerInterface;
use WP_Error;
/**
 * Answers what accommodation types and rate plans can be booked for `[check_in, check_out)` and party size, with exact pricing.
 */
final class SearchStaysAbility extends AbstractAbility
{
    /**
     * @var DefaultPropertyResolver
     * @readonly
     */
    private DefaultPropertyResolver $property_resolver;
    /**
     * @var StaySearchService
     * @readonly
     */
    private StaySearchService $stay_search;
    /**
     * Constructor.
     *
     * @param DefaultPropertyResolver $property_resolver Property resolver.
     * @param StaySearchService       $stay_search       Shared stay search service.
     * @param LoggerInterface|null    $logger            Optional logger.
     */
    public function __construct(DefaultPropertyResolver $property_resolver, StaySearchService $stay_search, ?LoggerInterface $logger = null)
    {
        $this->property_resolver = $property_resolver;
        $this->stay_search = $stay_search;
        parent::__construct($logger);
    }
    /**
     * {@inheritDoc}
     */
    public function id(): string
    {
        return 'ameliastay/search-stays';
    }
    /**
     * {@inheritDoc}
     */
    protected function label(): string
    {
        return \__('Search Bookable Stays', 'amelia-stay');
    }
    /**
     * {@inheritDoc}
     */
    protected function description(): string
    {
        return \__('Checks availability and calculates full stay quotes (rates, taxes, fees, deposits, cancellation terms) across all active accommodation types for check_in to check_out and guest counts.', 'amelia-stay');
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
        return self::object_input_schema(array('property_id' => array('type' => 'integer', 'minimum' => 1, 'description' => \__('Property ID. Optional when only one active property exists.', 'amelia-stay')), 'check_in' => array('type' => 'string', 'description' => \__('Inclusive arrival date in YYYY-MM-DD format (property timezone).', 'amelia-stay')), 'check_out' => array('type' => 'string', 'description' => \__('Exclusive departure date in YYYY-MM-DD format (property timezone).', 'amelia-stay')), 'adults' => array('type' => 'integer', 'minimum' => 1, 'default' => 2, 'description' => \__('Number of adult guests (default 2).', 'amelia-stay')), 'children' => array('type' => 'integer', 'minimum' => 0, 'default' => 0, 'description' => \__('Number of child guests (default 0).', 'amelia-stay'))), array('check_in', 'check_out'));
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
        $input = AbilityInputReader::apply_defaults($input, array('adults' => 2, 'children' => 0));
        $property_id = AbilityInputReader::optional_positive_int($input, 'property_id');
        if ($property_id instanceof WP_Error) {
            return $property_id;
        }
        $property = $this->property_resolver->resolve($property_id);
        $property_data = $property->to_api_array();
        $resolved_id = (int) ($property_data['id'] ?? 0);
        $utc = new DateTimeZone('UTC');
        $check_in = AbilityInputReader::require_ymd_date($input, 'check_in', $utc);
        if ($check_in instanceof WP_Error) {
            return $check_in;
        }
        $check_out = AbilityInputReader::require_ymd_date($input, 'check_out', $utc);
        if ($check_out instanceof WP_Error) {
            return $check_out;
        }
        $adults = \is_int($input['adults']) ? $input['adults'] : -1;
        $children = \is_int($input['children']) ? $input['children'] : -1;
        if (1 > $adults) {
            return AbilityErrorMapper::invalid_field('adults', \__('The "adults" parameter must be at least 1.', 'amelia-stay'));
        }
        if (0 > $children) {
            return AbilityErrorMapper::invalid_field('children', \__('The "children" parameter cannot be negative.', 'amelia-stay'));
        }
        return $this->stay_search->search(new StaySearchQuery($resolved_id, $check_in, $check_out, $adults, $children));
    }
}
