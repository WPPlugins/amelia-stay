<?php

/**
 * Applies `create property`.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\AiSetup\Apply;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Property\Service\PropertyCreationService;
use AmeliaStay\Domain\AiSetup\ValueObject\AiOperationResult;
use AmeliaStay\Domain\Finance\Repository\CancellationPolicyRepositoryInterface;
use AmeliaStay\Domain\Property\Repository\PropertyRepositoryInterface;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use AmeliaStay\Infrastructure\WP\Access\Capabilities;
use AmeliaStay\Infrastructure\WP\Rest\Property\PropertyPayloadBuilder;
/**
 * Creates the property (and, in the same transaction, its default "Free cancellation" policy)
 * the way `POST /admin/properties` does, and registers that policy as `policy:default`.
 *
 * The slug derived from the name moves to `<slug>-2`, `<slug>-3` … while it is taken: a
 * soft-deleted property keeps its slug, and the column is unique ({@see FreeSlug}).
 */
final class PropertyApplyHandler implements \AmeliaStay\Infrastructure\WP\AiSetup\Apply\AiApplyHandlerInterface
{
    /**
     * @var PropertyPayloadBuilder
     * @readonly
     */
    private PropertyPayloadBuilder $builder;
    /**
     * @var PropertyCreationService
     * @readonly
     */
    private PropertyCreationService $creation;
    /**
     * @var PropertyRepositoryInterface
     * @readonly
     */
    private PropertyRepositoryInterface $properties;
    /**
     * @var CancellationPolicyRepositoryInterface
     * @readonly
     */
    private CancellationPolicyRepositoryInterface $policies;
    /**
     * @var AiApplyContext
     * @readonly
     */
    private \AmeliaStay\Infrastructure\WP\AiSetup\Apply\AiApplyContext $context;
    /**
     * Client ref of the default booking policy the property is created with.
     */
    public const DEFAULT_POLICY_REF = 'policy:default';
    /**
     * Constructor.
     *
     * @param PropertyPayloadBuilder                $builder    Request payload mapper (derives the slug).
     * @param PropertyCreationService               $creation   Property + default policy creation.
     * @param PropertyRepositoryInterface           $properties Slug lookup.
     * @param CancellationPolicyRepositoryInterface $policies   Policy lookup.
     * @param AiApplyContext                        $context    Run state.
     */
    public function __construct(PropertyPayloadBuilder $builder, PropertyCreationService $creation, PropertyRepositoryInterface $properties, CancellationPolicyRepositoryInterface $policies, \AmeliaStay\Infrastructure\WP\AiSetup\Apply\AiApplyContext $context)
    {
        $this->builder = $builder;
        $this->creation = $creation;
        $this->properties = $properties;
        $this->policies = $policies;
        $this->context = $context;
    }
    /**
     * {@inheritDoc}
     */
    public function capability(): string
    {
        return Capabilities::MANAGE_PROPERTIES;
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
        $data = $this->builder->build_create_payload($payload);
        $data['slug'] = \AmeliaStay\Infrastructure\WP\AiSetup\Apply\FreeSlug::find((string) $data['slug'], fn(string $slug): bool => $this->properties->exists_by_slug($slug));
        $property = $this->creation->create($data);
        $id = (int) $property->id();
        $this->context->start($id, (string) $data['timezone']);
        $default = $this->policies->find_default(new EntityId($id));
        $refs = array();
        if (null !== $default && null !== $default->id()) {
            $refs[self::DEFAULT_POLICY_REF] = $default->id()->to_int();
        }
        return new AiOperationResult($id, $refs);
    }
}
