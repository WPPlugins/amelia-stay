<?php

/**
 * Resolves the base currency for a property with REST error handling.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest\Booking\Preview;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Property\Repository\PropertyRepositoryInterface;
use AmeliaStay\Domain\Shared\ValueObject\CurrencyCode;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use Closure;
use WP_REST_Response;
/**
 * Loads the property and returns its configured base currency, or a 404 REST error.
 */
final class PropertyCurrencyResolver implements \AmeliaStay\Infrastructure\WP\Rest\Booking\Preview\PropertyCurrencyResolverInterface
{
    /**
     * Property scope.
     *
     * @var PropertyRepositoryInterface
     */
    private PropertyRepositoryInterface $properties;
    /**
     * REST error factory with the same signature as AbstractController::error().
     *
     * @var Closure
     */
    private Closure $rest_error;
    /**
     * Constructor.
     *
     * @param PropertyRepositoryInterface $properties Property scope.
     * @param Closure                     $rest_error REST error factory.
     */
    public function __construct(PropertyRepositoryInterface $properties, Closure $rest_error)
    {
        $this->properties = $properties;
        $this->rest_error = $rest_error;
    }
    /**
     * {@inheritDoc}
     *
     * @param int $property_id Property primary key.
     * @return string|\WP_REST_Response
     */
    public function resolve(int $property_id)
    {
        $property = $this->properties->find_by_id(new EntityId($property_id));
        if (null === $property) {
            return ($this->rest_error)('ameliastay_property_not_found', \__('Property not found.', 'amelia-stay'), 404);
        }
        $prop_row = $property->to_array();
        if (isset($prop_row['base_currency']) && \is_string($prop_row['base_currency']) && '' !== $prop_row['base_currency']) {
            return (string) $prop_row['base_currency'];
        }
        return CurrencyCode::DEFAULT_CURRENCY;
    }
}
