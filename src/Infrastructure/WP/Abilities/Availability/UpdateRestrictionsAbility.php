<?php

/**
 * Ability: `ameliastay/update-restrictions`.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Abilities\Availability;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Mcp\Service\DefaultPropertyResolver;
use AmeliaStay\Application\Restriction\Service\RestrictionBulkService;
use AmeliaStay\Infrastructure\WP\Abilities\AbilityCategoryRegistrar;
use AmeliaStay\Infrastructure\WP\Abilities\Support\AbilityErrorMapper;
use AmeliaStay\Infrastructure\WP\Abilities\Support\AbilityInputReader;
use AmeliaStay\Infrastructure\WP\Abilities\Support\AbstractAbility;
use AmeliaStay\Infrastructure\WP\Access\Capabilities;
use AmeliaStayVendor\Psr\Log\LoggerInterface;
use WP_Error;
/**
 * Bulk-upserts MinLOS, MaxLOS, CTA, CTD, or stop-sell restrictions over an inclusive date range.
 */
final class UpdateRestrictionsAbility extends AbstractAbility
{
    /**
     * @var DefaultPropertyResolver
     * @readonly
     */
    private DefaultPropertyResolver $property_resolver;
    /**
     * @var RestrictionBulkService
     * @readonly
     */
    private RestrictionBulkService $restrictions;
    /**
     * Allowed restriction field keys merged with stored rows.
     */
    private const RESTRICTION_KEYS = array('min_los', 'max_los', 'cta', 'ctd', 'stop_sell');
    /**
     * Constructor.
     *
     * @param DefaultPropertyResolver $property_resolver Property resolver.
     * @param RestrictionBulkService  $restrictions      Shared bulk restriction service.
     * @param LoggerInterface|null    $logger            Optional logger.
     */
    public function __construct(DefaultPropertyResolver $property_resolver, RestrictionBulkService $restrictions, ?LoggerInterface $logger = null)
    {
        $this->property_resolver = $property_resolver;
        $this->restrictions = $restrictions;
        parent::__construct($logger);
    }
    /**
     * {@inheritDoc}
     */
    public function id(): string
    {
        return 'ameliastay/update-restrictions';
    }
    /**
     * {@inheritDoc}
     */
    protected function label(): string
    {
        return \__('Update Restrictions', 'amelia-stay');
    }
    /**
     * {@inheritDoc}
     */
    protected function description(): string
    {
        return \sprintf(
            /* translators: %s: comma-separated restriction field names, such as "min_los, max_los". */
            \__('Bulk-updates %s restrictions across an inclusive [from_date, to_date] range. Omitted restriction fields preserve their existing values.', 'amelia-stay'),
            \implode(', ', self::RESTRICTION_KEYS)
        );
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
        return array('readonly' => \false, 'destructive' => \true, 'idempotent' => \true);
    }
    /**
     * {@inheritDoc}
     */
    protected function required_capabilities(): array
    {
        return array(Capabilities::MANAGE_RATES);
    }
    /**
     * {@inheritDoc}
     */
    protected function input_schema(): array
    {
        $properties = array('property_id' => array('type' => 'integer', 'minimum' => 1, 'description' => \__('Property ID. Optional when only one active property exists.', 'amelia-stay')), 'accommodation_type_id' => array('type' => 'integer', 'minimum' => 1, 'description' => \__('Accommodation type ID.', 'amelia-stay')), 'rate_plan_id' => array('type' => 'integer', 'minimum' => 1, 'description' => \__('Optional rate plan ID (omit for room-type-level restrictions).', 'amelia-stay')), 'from_date' => array('type' => 'string', 'description' => \__('Inclusive first stay date (YYYY-MM-DD).', 'amelia-stay')), 'to_date' => array('type' => 'string', 'description' => \__('Inclusive last stay date (YYYY-MM-DD, max 366 days).', 'amelia-stay')), 'min_los' => array('type' => array('integer', 'null'), 'description' => \__('Minimum length of stay (1-90, or null to clear).', 'amelia-stay')), 'max_los' => array('type' => array('integer', 'null'), 'description' => \__('Maximum length of stay (1-255, or null to clear).', 'amelia-stay')), 'cta' => array('type' => 'boolean', 'description' => \__('Closed to Arrival on each night in range.', 'amelia-stay')), 'ctd' => array('type' => 'boolean', 'description' => \__('Closed to Departure on each date in range.', 'amelia-stay')), 'stop_sell' => array('type' => 'boolean', 'description' => \__('Stop-sell flag closing new bookings on each night in range.', 'amelia-stay')));
        return self::object_input_schema($properties, array('accommodation_type_id', 'from_date', 'to_date'));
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
        $type_id = AbilityInputReader::require_positive_int($input, 'accommodation_type_id');
        if ($type_id instanceof WP_Error) {
            return $type_id;
        }
        $rate_plan_id = AbilityInputReader::optional_positive_int($input, 'rate_plan_id');
        if ($rate_plan_id instanceof WP_Error) {
            return $rate_plan_id;
        }
        $from = AbilityInputReader::require_non_empty_string($input, 'from_date');
        $to = AbilityInputReader::require_non_empty_string($input, 'to_date');
        if ($from instanceof WP_Error) {
            return $from;
        }
        if ($to instanceof WP_Error) {
            return $to;
        }
        $fields = array();
        foreach (self::RESTRICTION_KEYS as $key) {
            if (\array_key_exists($key, $input)) {
                $fields[$key] = $input[$key];
            }
        }
        if (array() === $fields) {
            return AbilityErrorMapper::missing_field('restrictions', \sprintf(
                /* translators: %s: comma-separated restriction field names, such as "min_los, max_los". */
                \__('Provide at least one restriction field to update: %s.', 'amelia-stay'),
                \implode(', ', self::RESTRICTION_KEYS)
            ));
        }
        $property_data = $this->property_resolver->resolve($property_id)->to_api_array();
        $resolved_id = (int) ($property_data['id'] ?? 0);
        $rows_written = $this->restrictions->persist_edit_from_body($resolved_id, array('accommodation_type_id' => $type_id, 'rate_plan_id' => $rate_plan_id, 'from' => $from, 'to' => $to, 'restrictions' => $fields));
        return array('property_id' => $resolved_id, 'accommodation_type_id' => $type_id, 'rate_plan_id' => $rate_plan_id, 'from_date' => $from, 'to_date' => $to, 'updated_fields' => \array_keys($fields), 'rows_written' => $rows_written);
    }
}
