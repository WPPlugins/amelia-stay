<?php

/**
 * Resolve public shortcode selections against active property inventory.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Frontend;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\AccommodationType\Repository\AccommodationTypeRepositoryInterface;
use AmeliaStay\Domain\Availability\Service\PublicStayScope;
use AmeliaStay\Domain\Property\Repository\PropertyQueryFilter;
use AmeliaStay\Domain\Property\Entity\Property;
use AmeliaStay\Domain\Property\Repository\PropertyRepositoryInterface;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use AmeliaStay\Domain\Shared\ValueObject\LifecycleStatus;
/** Resolves defaults without allowing invalid explicit attributes to broaden the form. */
final class BookingFormTargetResolver
{
    /**
     * @var PropertyRepositoryInterface
     */
    private PropertyRepositoryInterface $properties;
    /**
     * @var AccommodationTypeRepositoryInterface
     */
    private AccommodationTypeRepositoryInterface $types;
    /**
     * @var PublicStayScope
     */
    private PublicStayScope $scope;
    /**
     * Constructor.
     *
     * @param PropertyRepositoryInterface          $properties Properties.
     * @param AccommodationTypeRepositoryInterface $types Scoped types.
     * @param PublicStayScope                      $scope Public plan scope.
     */
    public function __construct(PropertyRepositoryInterface $properties, AccommodationTypeRepositoryInterface $types, PublicStayScope $scope)
    {
        $this->properties = $properties;
        $this->types = $types;
        $this->scope = $scope;
    }
    /**
     * Resolve a requested or default target.
     *
     * @param BookingContext $context Parsed attributes.
     */
    public function resolve(\AmeliaStay\Infrastructure\WP\Frontend\BookingContext $context): \AmeliaStay\Infrastructure\WP\Frontend\BookingFormTarget
    {
        $property = $this->property($context->property);
        if (null === $property && null === $context->property) {
            return \AmeliaStay\Infrastructure\WP\Frontend\BookingFormTarget::unavailable(\AmeliaStay\Infrastructure\WP\Frontend\BookingFormTarget::NO_ACTIVE_PROPERTY, 0);
        }
        if (null === $property || LifecycleStatus::Active()->value !== (string) ($property->to_array()['status'] ?? '')) {
            return \AmeliaStay\Infrastructure\WP\Frontend\BookingFormTarget::unavailable(\AmeliaStay\Infrastructure\WP\Frontend\BookingFormTarget::PROPERTY_UNAVAILABLE, (int) $context->property);
        }
        $property_id = (int) $property->id();
        foreach ($context->type_ids as $type_id) {
            if (!$this->active_type($property_id, $type_id)) {
                return \AmeliaStay\Infrastructure\WP\Frontend\BookingFormTarget::unavailable(\AmeliaStay\Infrastructure\WP\Frontend\BookingFormTarget::TYPE_UNAVAILABLE, $type_id);
            }
        }
        $ignored = null;
        $plan = $context->rate_plan;
        if (null !== $plan && !in_array($plan, $this->scope->rate_plan_ids($property_id), \true)) {
            $ignored = $plan;
            $plan = null;
        }
        return \AmeliaStay\Infrastructure\WP\Frontend\BookingFormTarget::ready($property_id, $context->type, $plan, $ignored, $context->type_ids, $context->single);
    }
    /**
     * Load the explicit property or the lowest-id active default.
     *
     * @param int|null $id Requested property id.
     */
    private function property(?int $id): ?Property
    {
        if (null === $id) {
            return $this->properties->find_all(new PropertyQueryFilter(LifecycleStatus::Active()->value, null, null, 1, 0))->all()[0] ?? null;
        }
        return $id > 0 ? $this->properties->find_by_id(new EntityId($id)) : null;
    }
    /**
     * Check the type inside the resolved property's scope.
     *
     * @param int $property_id Property id.
     * @param int $type_id Type id.
     */
    private function active_type(int $property_id, int $type_id): bool
    {
        $type = $type_id > 0 ? $this->types->find_by_id(new EntityId($property_id), new EntityId($type_id)) : null;
        return null !== $type && LifecycleStatus::Active()->value === (string) ($type->to_array()['status'] ?? '');
    }
}
