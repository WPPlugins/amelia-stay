<?php

/**
 * Applies `update restrictions`.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\AiSetup\Apply;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\AiSetup\ValueObject\AiOperationResult;
use AmeliaStay\Infrastructure\WP\Access\Capabilities;
use AmeliaStay\Infrastructure\WP\Rest\Restriction\PutRestrictionsAction;
/**
 * Sets a type's restrictions (e.g. `min_los`) for every night of the next 365 through
 * `PUT /restrictions`'s own action: its validation, the pricing lock and only the fields given.
 * `rate_plan_id: null` applies them to all of the type's rate plans.
 */
final class RestrictionsApplyHandler implements \AmeliaStay\Infrastructure\WP\AiSetup\Apply\AiApplyHandlerInterface
{
    /**
     * @var PutRestrictionsAction
     * @readonly
     */
    private PutRestrictionsAction $restrictions;
    /**
     * @var AiApplyContext
     * @readonly
     */
    private \AmeliaStay\Infrastructure\WP\AiSetup\Apply\AiApplyContext $context;
    /** Payload fields the step uses; any other one is reported as not applied. */
    private const FIELDS = array('property_id', 'accommodation_type_id', 'rate_plan_id', 'restrictions');
    /**
     * Constructor.
     *
     * @param PutRestrictionsAction $restrictions Bulk restriction write.
     * @param AiApplyContext        $context      Run state.
     */
    public function __construct(PutRestrictionsAction $restrictions, \AmeliaStay\Infrastructure\WP\AiSetup\Apply\AiApplyContext $context)
    {
        $this->restrictions = $restrictions;
        $this->context = $context;
    }
    /**
     * {@inheritDoc}
     */
    public function capability(): string
    {
        return Capabilities::MANAGE_RATES;
    }
    /**
     * {@inheritDoc}
     *
     * @param string $op Operation.
     */
    public function supports(string $op): bool
    {
        return 'update' === $op;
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
        list($from, $to) = $this->context->nights();
        $this->restrictions->persist_bulk_from_body($property_id, array('accommodation_type_id' => $payload['accommodation_type_id'] ?? null, 'rate_plan_id' => $payload['rate_plan_id'] ?? null, 'restrictions' => $payload['restrictions'] ?? null, 'from' => $from, 'to' => $to));
        return AiOperationResult::updated(\array_map('strval', \array_keys(\array_diff_key($payload, \array_flip(self::FIELDS)))));
    }
}
