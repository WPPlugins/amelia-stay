<?php

/**
 * REST controller providing active property and accommodation type options for the block editor.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest\Block;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\AccommodationType\Repository\AccommodationTypeQueryFilter;
use AmeliaStay\Domain\AccommodationType\Repository\AccommodationTypeRepositoryInterface;
use AmeliaStay\Domain\Property\Entity\Property;
use AmeliaStay\Domain\Property\Repository\PropertyQueryFilter;
use AmeliaStay\Domain\Property\Repository\PropertyRepositoryInterface;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use AmeliaStay\Domain\Shared\ValueObject\LifecycleStatus;
use AmeliaStay\Infrastructure\Logger\ChannelLoggerInterface;
use AmeliaStay\Infrastructure\WP\Rest\AbstractController;
use AmeliaStay\Infrastructure\WP\Rest\Middleware\RateLimiterInterface;
use AmeliaStay\Infrastructure\WP\Rest\RouteDefinition;
use WP_REST_Response;
use WP_REST_Server;
/**
 * GET /admin/booking-block/options — editor-safe property and accommodation type choices.
 */
final class BookingBlockOptionsController extends AbstractController
{
    /**
     * @var PropertyRepositoryInterface
     * @readonly
     */
    private PropertyRepositoryInterface $properties;
    /**
     * @var AccommodationTypeRepositoryInterface
     * @readonly
     */
    private AccommodationTypeRepositoryInterface $accommodation_types;
    /**
     * REST base segment.
     *
     * @var string
     */
    protected const REST_BASE = 'booking-block/options';
    /**
     * Page size when iterating repository pages.
     */
    private const PAGE_SIZE = 500;
    /**
     * Constructor.
     *
     * @param PropertyRepositoryInterface          $properties          Properties repository.
     * @param AccommodationTypeRepositoryInterface $accommodation_types Accommodation types repository.
     * @param RateLimiterInterface|null            $rate_limiter        Optional rate limiter.
     * @param ChannelLoggerInterface|null          $logger              Optional logger.
     */
    public function __construct(PropertyRepositoryInterface $properties, AccommodationTypeRepositoryInterface $accommodation_types, ?RateLimiterInterface $rate_limiter = null, ?ChannelLoggerInterface $logger = null)
    {
        $this->properties = $properties;
        $this->accommodation_types = $accommodation_types;
        parent::__construct($rate_limiter, $logger);
    }
    /**
     * Register block editor options route gated by WordPress `edit_posts` capability.
     *
     * @param RouteDefinition $routes Route metadata and deferred callbacks.
     */
    public static function register_route_definitions(RouteDefinition $routes): void
    {
        $routes->register_admin_route('', array('methods' => WP_REST_Server::READABLE, 'callback' => $routes->callback('get_options')), 'edit_posts');
    }
    /**
     * GET /admin/booking-block/options
     */
    public function get_options(): WP_REST_Response
    {
        return $this->execute_with_error_handling(fn(): array => $this->build_options(), 'rest:booking-block:options');
    }
    /**
     * Build active property and accommodation type selector payload.
     *
     * @return array{default_property_id: int|null, properties: list<array{id: int, name: string, accommodation_types: list<array{id: int, name: string}>}>}
     */
    private function build_options(): array
    {
        $active_properties = $this->active_properties();
        $default_property_id = null;
        $items = array();
        foreach ($active_properties as $property) {
            $property_id = $property->id();
            if (null === $property_id || $property_id < 1) {
                continue;
            }
            if (null === $default_property_id) {
                $default_property_id = $property_id;
            }
            $data = $property->to_api_array();
            $items[] = array('id' => $property_id, 'name' => \sanitize_text_field((string) ($data['name'] ?? '')), 'accommodation_types' => $this->active_types($property_id));
        }
        return array('default_property_id' => $default_property_id, 'properties' => $items);
    }
    /**
     * Load all active properties in ascending ID order.
     *
     * @return list<Property>
     */
    private function active_properties(): array
    {
        $items = array();
        $offset = 0;
        do {
            $page = $this->properties->find_all(new PropertyQueryFilter(LifecycleStatus::Active()->value, null, null, self::PAGE_SIZE, $offset));
            foreach ($page->all() as $property) {
                $items[] = $property;
            }
            $offset += self::PAGE_SIZE;
        } while (self::PAGE_SIZE === $page->count());
        return $items;
    }
    /**
     * Load active accommodation types for one property in display order.
     *
     * @param int $property_id Property ID.
     * @return list<array{id: int, name: string}>
     */
    private function active_types(int $property_id): array
    {
        $items = array();
        $offset = 0;
        do {
            $page = $this->accommodation_types->find_by_property(new EntityId($property_id), new AccommodationTypeQueryFilter(LifecycleStatus::Active()->value, self::PAGE_SIZE, $offset, AccommodationTypeQueryFilter::ORDER_SORT_ASC));
            foreach ($page->all() as $type) {
                $type_id = $type->id();
                if (null === $type_id || $type_id < 1) {
                    continue;
                }
                $data = $type->to_api_array();
                $items[] = array('id' => $type_id, 'name' => \sanitize_text_field((string) ($data['name'] ?? '')));
            }
            $offset += self::PAGE_SIZE;
        } while (self::PAGE_SIZE === $page->count());
        return $items;
    }
}
