<?php

/**
 * Applies `create rate_plan`.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\AiSetup\Apply;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\RatePlan\Service\RatePlanAdminService;
use AmeliaStay\Application\RatePlan\Service\RatePlanSetupService;
use AmeliaStay\Domain\AiSetup\ValueObject\AiOperationResult;
use AmeliaStay\Domain\RatePlan\Repository\RatePlanRepositoryInterface;
use AmeliaStay\Domain\Shared\ValueObject\DateRange;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use AmeliaStay\Infrastructure\WP\Access\Capabilities;
use AmeliaStay\Infrastructure\WP\Rest\RatePlan\Support\RatePlanPayloadBuilder;
/**
 * A base plan goes through the rate plan setup the admin uses (setup → preview → commit) over the
 * next 365 nights from the property's today; a derived plan through {@see RatePlanAdminService},
 * which fills its prices from the parent over the same window.
 *
 * Two plans of a plan may share the slug derived from their names; the second one moves to
 * `<slug>-2`, `<slug>-3` … ({@see FreeSlug}).
 */
final class RatePlanApplyHandler implements \AmeliaStay\Infrastructure\WP\AiSetup\Apply\AiApplyHandlerInterface
{
    /**
     * @var RatePlanSetupService
     * @readonly
     */
    private RatePlanSetupService $setups;
    /**
     * @var RatePlanAdminService
     * @readonly
     */
    private RatePlanAdminService $admin;
    /**
     * @var RatePlanRepositoryInterface
     * @readonly
     */
    private RatePlanRepositoryInterface $rate_plans;
    /**
     * @var AiApplyContext
     * @readonly
     */
    private \AmeliaStay\Infrastructure\WP\AiSetup\Apply\AiApplyContext $context;
    /**
     * @var RatePlanPayloadBuilder|null
     * @readonly
     */
    private ?RatePlanPayloadBuilder $plans = null;
    /**
     * Constructor.
     *
     * @param RatePlanSetupService        $setups     Plan setup workflow.
     * @param RatePlanAdminService        $admin      Plan create with derived-rate cascade.
     * @param RatePlanRepositoryInterface $rate_plans Slug lookup.
     * @param AiApplyContext              $context    Run state.
     * @param RatePlanPayloadBuilder|null $plans      Plan body mapper; the core fields when omitted.
     */
    public function __construct(RatePlanSetupService $setups, RatePlanAdminService $admin, RatePlanRepositoryInterface $rate_plans, \AmeliaStay\Infrastructure\WP\AiSetup\Apply\AiApplyContext $context, ?RatePlanPayloadBuilder $plans = null)
    {
        $this->setups = $setups;
        $this->admin = $admin;
        $this->rate_plans = $rate_plans;
        $this->context = $context;
        $this->plans = $plans;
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
        return 'create' === $op;
    }
    /**
     * Plan body mapper with the stay discount fields of this site.
     */
    private function builder(): RatePlanPayloadBuilder
    {
        return $this->plans ?? new RatePlanPayloadBuilder();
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
        $not_applied = \AmeliaStay\Infrastructure\WP\AiSetup\Apply\RatePlanPayloadMapper::not_applied($payload);
        $property_id = $this->context->property_id($payload);
        $plan = $this->builder()->build_create_payload(\AmeliaStay\Infrastructure\WP\AiSetup\Apply\RatePlanPayloadMapper::plan_body($payload));
        $plan['slug'] = \AmeliaStay\Infrastructure\WP\AiSetup\Apply\FreeSlug::find((string) $plan['slug'], fn(string $slug): bool => $this->rate_plans->exists_by_slug(new EntityId($property_id), $slug));
        list($from, $through) = $this->context->nights();
        if (!\AmeliaStay\Infrastructure\WP\AiSetup\Apply\RatePlanPayloadMapper::is_base($payload)) {
            // Same window as the parent's prices: the property's today, not UTC's.
            $range = DateRange::from_strings($from, $through, \AmeliaStay\Infrastructure\WP\AiSetup\Apply\AiApplyContext::NIGHTS);
            return new AiOperationResult($this->admin->create($property_id, $plan, $range)->rate_plan->get_id(), array(), 1, $not_applied);
        }
        $coverage = \AmeliaStay\Infrastructure\WP\AiSetup\Apply\RatePlanPayloadMapper::coverage($payload, $from, $through);
        $created = $this->setups->create($property_id, $plan, $coverage, \AmeliaStay\Infrastructure\WP\AiSetup\Apply\RatePlanPayloadMapper::operation_id('plan'));
        $plan_id = (int) $created['plan']['id'];
        if (null !== $coverage) {
            $preview = $this->setups->preview($property_id, $plan_id);
            $this->setups->commit($property_id, $plan_id, array('version' => $preview['version'], 'revision' => $preview['revision'], 'operation_id' => \AmeliaStay\Infrastructure\WP\AiSetup\Apply\RatePlanPayloadMapper::operation_id('prices')));
        }
        return new AiOperationResult($plan_id, array(), 1, $not_applied);
    }
}
