<?php

/**
 * Applies `create accommodation_type`.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\AiSetup\Apply;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\AccommodationType\Entity\AccommodationType;
use AmeliaStay\Domain\AccommodationType\Repository\AccommodationTypeQueryFilter;
use AmeliaStay\Domain\AccommodationType\Repository\AccommodationTypeRepositoryInterface;
use AmeliaStay\Domain\AiSetup\ValueObject\AiOperationResult;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use AmeliaStay\Infrastructure\WP\Access\Capabilities;
use AmeliaStay\Infrastructure\WP\Rest\AccommodationType\AccommodationTypePayloadBuilder;
use AmeliaStay\Infrastructure\WP\Rest\AccommodationType\AccommodationTypePhotoAttachmentValidator;
/**
 * Creates an accommodation type the way `POST …/accommodation-types` does: the controller's
 * payload builder (amenities by catalog slug), the entity and the repository. Custom amenities
 * (free-text names) are created and assigned on every site.
 *
 * Two types of a plan may share the slug derived from their names ("Double Room" and
 * "Double-Room"); the second one moves to `<slug>-2`, `<slug>-3` … ({@see FreeSlug}).
 *
 * A type without an order goes after the property's last one, numbered from 1 as a reorder in
 * the admin numbers them, so the plan's types keep its order instead of all sharing 0.
 */
final class AccommodationTypeApplyHandler implements \AmeliaStay\Infrastructure\WP\AiSetup\Apply\AiApplyHandlerInterface
{
    /**
     * @var AccommodationTypePayloadBuilder
     * @readonly
     */
    private AccommodationTypePayloadBuilder $builder;
    /**
     * @var AccommodationTypeRepositoryInterface
     * @readonly
     */
    private AccommodationTypeRepositoryInterface $types;
    /**
     * @var CustomAmenityResolver
     * @readonly
     */
    private \AmeliaStay\Infrastructure\WP\AiSetup\Apply\CustomAmenityResolver $custom;
    /**
     * @var AiApplyContext
     * @readonly
     */
    private \AmeliaStay\Infrastructure\WP\AiSetup\Apply\AiApplyContext $context;
    /**
     * Constructor.
     *
     * @param AccommodationTypePayloadBuilder      $builder   Request payload mapper (with the amenity catalog).
     * @param AccommodationTypeRepositoryInterface $types     Type persistence.
     * @param CustomAmenityResolver                $custom    Custom amenity names to slugs.
     * @param AiApplyContext                       $context   Run state.
     */
    public function __construct(AccommodationTypePayloadBuilder $builder, AccommodationTypeRepositoryInterface $types, \AmeliaStay\Infrastructure\WP\AiSetup\Apply\CustomAmenityResolver $custom, \AmeliaStay\Infrastructure\WP\AiSetup\Apply\AiApplyContext $context)
    {
        $this->builder = $builder;
        $this->types = $types;
        $this->custom = $custom;
        $this->context = $context;
    }
    /**
     * {@inheritDoc}
     */
    public function capability(): string
    {
        return Capabilities::MANAGE_ACCOMMODATIONS;
    }
    /**
     * {@inheritDoc}
     *
     * @param string $op Operation.
     */
    public function supports(string $op): bool
    {
        return 'create' === $op;
    }
    /**
     * {@inheritDoc}
     *
     * @param string              $op      Operation.
     * @param array<string,mixed> $payload Resolved payload.
     */
    public function execute(string $op, array $payload): AiOperationResult
    {
        unset($op);
        $property_id = $this->context->property_id($payload);
        $custom = self::custom_names($payload);
        $body = $payload;
        unset($body['property_id'], $body['custom_amenities']);
        if (array() !== $custom) {
            $body['amenities'] = \array_values(\array_unique(\array_merge((array) ($body['amenities'] ?? array()), $this->custom->slugs($custom))));
        }
        $body['sort_order'] = $body['sort_order'] ?? $this->next_sort_order($property_id);
        $data = $this->builder->build_create_payload($body);
        AccommodationTypePhotoAttachmentValidator::assert_exist($data['photos'] ?? null);
        $data['property_id'] = $property_id;
        $data['slug'] = \AmeliaStay\Infrastructure\WP\AiSetup\Apply\FreeSlug::find((string) $data['slug'], fn(string $slug): bool => $this->types->exists_by_slug(new EntityId($property_id), $slug));
        $type = AccommodationType::create($data);
        $this->types->save($type);
        return new AiOperationResult((int) $type->id());
    }
    /**
     * The order after the property's last type: 1 for its first.
     *
     * @param int $property_id Property id.
     */
    private function next_sort_order(int $property_id): int
    {
        $last = $this->types->find_by_property(new EntityId($property_id), new AccommodationTypeQueryFilter(null, 1, 0, AccommodationTypeQueryFilter::ORDER_SORT_DESC))->all()[0] ?? null;
        return null === $last ? 1 : (int) $last->to_array()['sort_order'] + 1;
    }
    /**
     * Custom amenity names of the payload.
     *
     * @param array<string,mixed> $payload Payload.
     *
     * @return array<int,mixed>
     */
    private static function custom_names(array $payload): array
    {
        $names = $payload['custom_amenities'] ?? array();
        if (!\is_array($names) || array() === $names) {
            return array();
        }
        return \array_values(\array_filter($names, static fn($name): bool => \is_string($name) && '' !== \trim($name)));
    }
}
