<?php

/**
 * Applies `create charge_rule`.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\AiSetup\Apply;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\AiSetup\ValueObject\AiOperationResult;
use AmeliaStay\Domain\Exception\FinanceException;
use AmeliaStay\Domain\Finance\Entity\ChargeRule;
use AmeliaStay\Domain\Finance\Repository\ChargeRuleRepositoryInterface;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use AmeliaStay\Infrastructure\WP\Access\Capabilities;
use AmeliaStay\Infrastructure\WP\Support\RequestText;
/**
 * Creates a tax or fee the way `POST …/charge-rules` does, on every site.
 */
final class ChargeRuleApplyHandler implements \AmeliaStay\Infrastructure\WP\AiSetup\Apply\AiApplyHandlerInterface
{
    /**
     * @var ChargeRuleRepositoryInterface
     * @readonly
     */
    private ChargeRuleRepositoryInterface $rules;
    /**
     * @var AiApplyContext
     * @readonly
     */
    private \AmeliaStay\Infrastructure\WP\AiSetup\Apply\AiApplyContext $context;
    /**
     * Constructor.
     *
     * @param ChargeRuleRepositoryInterface $rules   Rule persistence.
     * @param AiApplyContext                $context Run state.
     */
    public function __construct(ChargeRuleRepositoryInterface $rules, \AmeliaStay\Infrastructure\WP\AiSetup\Apply\AiApplyContext $context)
    {
        $this->rules = $rules;
        $this->context = $context;
    }
    /**
     * {@inheritDoc}
     */
    public function capability(): string
    {
        return Capabilities::MANAGE_CHARGES;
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
     * @throws FinanceException When the rule is invalid.
     */
    public function execute(string $op, array $payload): AiOperationResult
    {
        unset($op);
        $property_id = $this->context->property_id($payload);
        $params = self::params($payload);
        if ('' === \trim((string) ($params['internal_name'] ?? '')) || '' === \trim((string) ($params['public_title'] ?? ''))) {
            throw new FinanceException(\esc_html__('Internal name and public title are required.', 'amelia-stay'), 'ameliastay_finance_charge_invalid_type', 422, array('field' => 'name'));
        }
        $params['sort_order'] = $params['sort_order'] ?? $this->next_sort_order($property_id);
        $params['property_id'] = $property_id;
        $saved = $this->rules->save(ChargeRule::from_array($params));
        return new AiOperationResult(null !== $saved->id() ? $saved->id()->to_int() : 0);
    }
    /**
     * Request params as the controller reads them: `name` fills the internal name and the title.
     *
     * @param array<string,mixed> $payload Resolved payload.
     *
     * @return array<string,mixed>
     */
    private static function params(array $payload): array
    {
        unset($payload['property_id'], $payload['id']);
        $payload = RequestText::sanitize($payload, array('name', 'internal_name', 'public_title', 'code'));
        if (isset($payload['name'])) {
            $payload['internal_name'] = $payload['internal_name'] ?? $payload['name'];
            $payload['public_title'] = $payload['public_title'] ?? $payload['name'];
        }
        return $payload;
    }
    /**
     * Next sort order after the property's rules.
     *
     * @param int $property_id Property id.
     */
    private function next_sort_order(int $property_id): int
    {
        $max = -1;
        foreach ($this->rules->find_by_property(new EntityId($property_id), \false) as $rule) {
            $max = \max($max, $rule->sort_order());
        }
        return $max + 1;
    }
}
