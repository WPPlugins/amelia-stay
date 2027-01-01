<?php

/**
 * GET /admin/bookings/price-preview — quote totals without persisting.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest\Booking\Admin;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\Service\AdminBookingCreationService;
use AmeliaStay\Application\Booking\Service\AdminBookingStayValidator;
use AmeliaStay\Domain\Availability\Service\AvailabilityEngineInterface;
use AmeliaStay\Domain\Availability\ValueObject\AvailabilityQuery;
use AmeliaStay\Domain\Availability\ValueObject\AvailabilityQueryContext;
use AmeliaStay\Domain\Property\Repository\PropertyRepositoryInterface;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use AmeliaStay\Infrastructure\WP\Rest\Booking\Preview\PreviewRequestProcessor;
use AmeliaStay\Infrastructure\WP\Rest\Booking\Preview\PreviewRequestProcessorInterface;
use AmeliaStay\Infrastructure\WP\Rest\Booking\Preview\PricePreviewBuilder;
use AmeliaStay\Infrastructure\WP\Rest\Booking\Preview\PricePreviewBuilderInterface;
use AmeliaStay\Infrastructure\WP\Rest\Booking\Preview\PropertyCurrencyResolver;
use AmeliaStay\Infrastructure\WP\Rest\Booking\Preview\PropertyCurrencyResolverInterface;
use AmeliaStay\Infrastructure\WP\Rest\Booking\Preview\UnavailabilityResponseMapper;
use AmeliaStay\Infrastructure\WP\Rest\Booking\Preview\UnavailabilityResponseMapperInterface;
use Closure;
use WP_REST_Request;
use WP_REST_Response;
/**
 * Encapsulates preview logic so {@see BookingAdminController} stays within PHPMD limits.
 */
final class AdminBookingPricePreviewRunner
{
    /**
     * Availability engine.
     *
     * @var AvailabilityEngineInterface
     */
    private AvailabilityEngineInterface $availability;
    /**
     * Property currency resolver.
     *
     * @var PropertyCurrencyResolverInterface
     */
    private PropertyCurrencyResolverInterface $currency_resolver;
    /**
     * Preview request parser and validator.
     *
     * @var PreviewRequestProcessorInterface
     */
    private PreviewRequestProcessorInterface $request_processor;
    /**
     * Unavailability-to-REST-error mapper.
     *
     * @var UnavailabilityResponseMapperInterface
     */
    private UnavailabilityResponseMapperInterface $unavail_mapper;
    /**
     * Preview response builder.
     *
     * @var PricePreviewBuilderInterface
     */
    private PricePreviewBuilderInterface $preview_builder;
    /**
     * REST error factory — used only for the missing-property-id guard.
     *
     * @var Closure
     */
    private Closure $rest_error;
    /**
     * Admin assignment validator.
     *
     * @var AdminBookingCreationService
     */
    private AdminBookingCreationService $admin_creation;
    /**
     * Property reads for timezone validation.
     *
     * @var PropertyRepositoryInterface
     */
    private PropertyRepositoryInterface $properties;
    /**
     * Shared stay-date validator.
     *
     * @var AdminBookingStayValidator
     */
    private AdminBookingStayValidator $stay_validator;
    /**
     * Constructor.
     *
     * @param AvailabilityEngineInterface $availability Availability engine.
     * @param PricePreviewBuilder         $price_preview Charge pricing.
     * @param PropertyRepositoryInterface $properties   Property scope.
     * @param AdminBookingCreationService $admin_creation Assignment validation.
     * @param Closure                     $rest_error   Same signature as {@see \AmeliaStay\Infrastructure\WP\Rest\AbstractController::error()}.
     */
    public function __construct(AvailabilityEngineInterface $availability, PricePreviewBuilder $price_preview, PropertyRepositoryInterface $properties, AdminBookingCreationService $admin_creation, Closure $rest_error)
    {
        $this->availability = $availability;
        $this->rest_error = $rest_error;
        $this->admin_creation = $admin_creation;
        $this->properties = $properties;
        $this->stay_validator = new AdminBookingStayValidator();
        $this->currency_resolver = new PropertyCurrencyResolver($properties, $rest_error);
        $this->request_processor = new PreviewRequestProcessor($rest_error);
        $this->unavail_mapper = new UnavailabilityResponseMapper($rest_error);
        $this->preview_builder = $price_preview;
    }
    /**
     * Builds a preview payload or an error response.
     *
     * @param int             $property_id Property id from the request.
     * @param WP_REST_Request $request     REST request with preview query args.
     *
     * @return WP_REST_Response|array<string, mixed> Error response or success payload for the REST envelope.
     */
    public function run(int $property_id, WP_REST_Request $request)
    {
        return $this->run_preview_flow($property_id, $request);
    }
    /**
     * Main preview flow implementation.
     *
     * @param int             $property_id Property id from the request.
     * @param WP_REST_Request $request     REST request with preview query args.
     *
     * @return WP_REST_Response|array<string, mixed>
     */
    private function run_preview_flow(int $property_id, WP_REST_Request $request)
    {
        if ($property_id < 1) {
            return ($this->rest_error)('ameliastay_missing_property', \__('property_id is required.', 'amelia-stay'), 422);
        }
        $currency = $this->currency_resolver->resolve($property_id);
        if ($currency instanceof WP_REST_Response) {
            return $currency;
        }
        $parsed = $this->request_processor->process($request);
        if ($parsed instanceof WP_REST_Response) {
            return $parsed;
        }
        $property = $this->properties->find_by_id(new EntityId($property_id));
        $row = null !== $property ? $property->to_array() : array();
        $timezone = \is_string($row['timezone'] ?? null) ? $row['timezone'] : 'UTC';
        $this->stay_validator->validate($parsed['check_in'], $parsed['check_out'], $timezone);
        $rate_plan_id = $parsed['use_override'] ? 0 : (int) $parsed['rate_plan_id'];
        $avail = $this->availability->check_single(new AvailabilityQuery($property_id, $parsed['accommodation_type_id'], $rate_plan_id, $parsed['check_in'], $parsed['check_out'], $parsed['adults'], $parsed['children'], new AvailabilityQueryContext(\false, null, $parsed['use_override'], \true)));
        $unavail = $this->unavail_mapper->map($avail, $parsed['use_override']);
        if (null !== $unavail) {
            return $unavail;
        }
        $warnings = $this->admin_creation->validate_preview_assignment($property_id, $parsed['accommodation_type_id'], $parsed['accommodation_id'], $parsed['check_in'], $parsed['check_out']);
        return $this->preview_builder->build($property_id, $currency, $parsed, $avail, $warnings);
    }
}
