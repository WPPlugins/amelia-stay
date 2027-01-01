<?php

/**
 * Public property catalog endpoint.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Rest\Catalog;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Catalog\Service\PublicCatalogService;
use AmeliaStay\Domain\Exception\PropertyException;
use AmeliaStay\Infrastructure\Logger\ChannelLoggerInterface;
use AmeliaStay\Infrastructure\WP\Rest\AbstractController;
use AmeliaStay\Infrastructure\WP\Rest\Middleware\RateLimiterInterface;
use AmeliaStay\Infrastructure\WP\Rest\RouteDefinition;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;
/**
 * GET /public/catalog?property_id=… — what the booking form shows before dates are chosen:
 * the property, its active accommodation types and the rate plans sold online (AMST-290).
 *
 * Public: no login and no nonce, rate limited per IP under the key `catalog`.
 */
final class PublicCatalogController extends AbstractController
{
    /**
     * @var PublicCatalogService
     * @readonly
     */
    private PublicCatalogService $catalogs;
    /**
     * @var PublicCatalogPayloadBuilder
     * @readonly
     */
    private \AmeliaStay\Infrastructure\WP\Rest\Catalog\PublicCatalogPayloadBuilder $payloads;
    /**
     * REST base segment.
     *
     * @var string
     */
    protected const REST_BASE = 'catalog';
    /** Rate-limit bucket of the endpoint. */
    public const RATE_LIMIT_KEY = 'catalog';
    /**
     * Constructor.
     *
     * @param PublicCatalogService        $catalogs     Catalog read.
     * @param PublicCatalogPayloadBuilder $payloads     Guest-safe response.
     * @param RateLimiterInterface|null   $rate_limiter Rate limiter.
     * @param ChannelLoggerInterface|null $logger       Logger.
     */
    public function __construct(PublicCatalogService $catalogs, \AmeliaStay\Infrastructure\WP\Rest\Catalog\PublicCatalogPayloadBuilder $payloads, ?RateLimiterInterface $rate_limiter = null, ?ChannelLoggerInterface $logger = null)
    {
        $this->catalogs = $catalogs;
        $this->payloads = $payloads;
        parent::__construct($rate_limiter, $logger);
    }
    /**
     * Register routes.
     *
     * @param RouteDefinition $routes Route metadata and deferred callbacks.
     */
    public static function register_route_definitions(RouteDefinition $routes): void
    {
        $routes->register_public_route('', array('methods' => WP_REST_Server::READABLE, 'callback' => $routes->callback('get_catalog'), 'args' => array('property_id' => self::property_id_param_schema(\true))), \true, self::RATE_LIMIT_KEY);
    }
    /**
     * GET /public/catalog — catalog of one active property.
     *
     * @param WP_REST_Request $request Request.
     */
    public function get_catalog(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): array {
            $catalog = $this->catalogs->for_property($this->get_property_id($request));
            if (null === $catalog) {
                throw new PropertyException(\esc_html__('Property not found.', 'amelia-stay'), 'ameliastay_property_not_found', 404);
            }
            return $this->payloads->build($catalog);
        }, 'rest:catalog:get');
    }
}
