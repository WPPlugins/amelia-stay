<?php

/**
 * Applies `create accommodations`.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\AiSetup\Apply;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Accommodation\Entity\Accommodation;
use AmeliaStay\Domain\Accommodation\Repository\AccommodationRepositoryInterface;
use AmeliaStay\Domain\AccommodationType\Repository\AccommodationTypeRepositoryInterface;
use AmeliaStay\Domain\AiSetup\ValueObject\AiOperationResult;
use AmeliaStay\Domain\Exception\AccommodationTypeException;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use AmeliaStay\Infrastructure\WP\Access\Capabilities;
use AmeliaStay\Infrastructure\WP\Rest\Accommodation\AccommodationPayloadBuilder;
/**
 * Creates a type's units in one batch, the way `POST …/accommodations/bulk` does (`range` or an
 * explicit list, at most 500, numbers unique in the property).
 */
final class AccommodationsApplyHandler implements \AmeliaStay\Infrastructure\WP\AiSetup\Apply\AiApplyHandlerInterface
{
    /**
     * @var AccommodationPayloadBuilder
     * @readonly
     */
    private AccommodationPayloadBuilder $builder;
    /**
     * @var AccommodationRepositoryInterface
     * @readonly
     */
    private AccommodationRepositoryInterface $accommodations;
    /**
     * @var AccommodationTypeRepositoryInterface
     * @readonly
     */
    private AccommodationTypeRepositoryInterface $types;
    /**
     * @var AiApplyContext
     * @readonly
     */
    private \AmeliaStay\Infrastructure\WP\AiSetup\Apply\AiApplyContext $context;
    /**
     * Body keys of the bulk endpoint.
     */
    private const BULK_KEYS = array('accommodation_type_id', 'accommodations', 'range');
    /**
     * Constructor.
     *
     * @param AccommodationPayloadBuilder          $builder        Bulk payload mapper.
     * @param AccommodationRepositoryInterface     $accommodations Unit persistence.
     * @param AccommodationTypeRepositoryInterface $types          Type lookup.
     * @param AiApplyContext                       $context        Run state.
     */
    public function __construct(AccommodationPayloadBuilder $builder, AccommodationRepositoryInterface $accommodations, AccommodationTypeRepositoryInterface $types, \AmeliaStay\Infrastructure\WP\AiSetup\Apply\AiApplyContext $context)
    {
        $this->builder = $builder;
        $this->accommodations = $accommodations;
        $this->types = $types;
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
     *
     * @throws AccommodationTypeException When the type is not in the property.
     */
    public function execute(string $op, array $payload): AiOperationResult
    {
        unset($op);
        $property_id = $this->context->property_id($payload);
        $payloads = $this->builder->build_bulk_create_payloads($property_id, \array_intersect_key($payload, \array_flip(self::BULK_KEYS)));
        $type_id = (int) ($payloads[0]['accommodation_type_id'] ?? 0);
        if (null === $this->types->find_by_id(new EntityId($property_id), new EntityId($type_id))) {
            throw new AccommodationTypeException(\esc_html__('Accommodation type not found.', 'amelia-stay'), 'ameliastay_accommodation_type_not_found', 404);
        }
        $entities = \array_map(static fn(array $data): Accommodation => Accommodation::create($data), $payloads);
        $this->accommodations->bulk_create($entities);
        return new AiOperationResult((int) $entities[0]->id(), array(), \count($entities));
    }
}
