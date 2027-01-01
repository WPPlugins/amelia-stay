<?php

/**
 * Ability: `ameliastay/get-property-overview`.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Abilities\Portfolio;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Mcp\Service\DefaultPropertyResolver;
use AmeliaStay\Application\Mcp\Service\PropertyOverviewService;
use AmeliaStay\Infrastructure\WP\Abilities\AbilityCategoryRegistrar;
use AmeliaStay\Infrastructure\WP\Abilities\Support\AbilityInputReader;
use AmeliaStay\Infrastructure\WP\Abilities\Support\AbstractAbility;
use AmeliaStay\Infrastructure\WP\Access\Capabilities;
use AmeliaStayVendor\Psr\Log\LoggerInterface;
use WP_Error;
/**
 * Zero-arg-friendly daily property overview for hotel front-desk and managers.
 */
final class GetPropertyOverviewAbility extends AbstractAbility
{
    /**
     * @var DefaultPropertyResolver
     * @readonly
     */
    private DefaultPropertyResolver $property_resolver;
    /**
     * @var PropertyOverviewService
     * @readonly
     */
    private PropertyOverviewService $overview;
    /**
     * Constructor.
     *
     * @param DefaultPropertyResolver $property_resolver Property resolver.
     * @param PropertyOverviewService $overview          Overview builder.
     * @param LoggerInterface|null    $logger            Optional logger.
     */
    public function __construct(DefaultPropertyResolver $property_resolver, PropertyOverviewService $overview, ?LoggerInterface $logger = null)
    {
        $this->property_resolver = $property_resolver;
        $this->overview = $overview;
        parent::__construct($logger);
    }
    /**
     * {@inheritDoc}
     */
    public function id(): string
    {
        return 'ameliastay/get-property-overview';
    }
    /**
     * {@inheritDoc}
     */
    protected function label(): string
    {
        return \__('Get Property Overview', 'amelia-stay');
    }
    /**
     * {@inheritDoc}
     */
    protected function description(): string
    {
        return \__('Returns today\'s arrivals, departures, in-house stays, unassigned upcoming bookings, conflict count, and property timezone/currency. Omit property_id when only one active property exists.', 'amelia-stay');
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
        return array('readonly' => \true, 'destructive' => \false, 'idempotent' => \true);
    }
    /**
     * {@inheritDoc}
     */
    protected function required_capabilities(): array
    {
        return array(Capabilities::MANAGE_BOOKINGS, Capabilities::MANAGE_PROPERTIES);
    }
    /**
     * {@inheritDoc}
     */
    protected function input_schema(): array
    {
        return self::object_input_schema(array('property_id' => array('type' => 'integer', 'minimum' => 1, 'description' => \__('Property ID. Optional when the site has a single active property.', 'amelia-stay'))));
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
        $property = $this->property_resolver->resolve($property_id);
        return $this->overview->build($property);
    }
}
