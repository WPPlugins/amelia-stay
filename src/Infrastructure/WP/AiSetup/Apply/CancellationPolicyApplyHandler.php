<?php

/**
 * Applies `update cancellation_policy` and `create cancellation_policy`.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\AiSetup\Apply;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Finance\Service\BookingPolicyAdminService;
use AmeliaStay\Domain\AiSetup\ValueObject\AiOperationResult;
use AmeliaStay\Domain\Exception\FinanceException;
use AmeliaStay\Domain\Finance\Repository\CancellationPolicyRepositoryInterface;
use AmeliaStay\Domain\Finance\ValueObject\DepositType;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use AmeliaStay\Infrastructure\WP\Access\Capabilities;
use AmeliaStay\Infrastructure\WP\Rest\Finance\BookingPolicy\BookingPolicyPayloadParser;
/**
 * Booking policies through the same parser and repository as the policy REST controller. The
 * setup never configures payments, so a policy never announces a deposit: `deposit_type` is
 * always `none`.
 */
final class CancellationPolicyApplyHandler implements \AmeliaStay\Infrastructure\WP\AiSetup\Apply\AiApplyHandlerInterface
{
    /**
     * @var CancellationPolicyRepositoryInterface
     * @readonly
     */
    private CancellationPolicyRepositoryInterface $policies;
    /**
     * @var BookingPolicyAdminService
     * @readonly
     */
    private BookingPolicyAdminService $admin;
    /**
     * @var AiApplyContext
     * @readonly
     */
    private \AmeliaStay\Infrastructure\WP\AiSetup\Apply\AiApplyContext $context;
    /**
     * Constructor.
     *
     * @param CancellationPolicyRepositoryInterface $policies Policy persistence.
     * @param BookingPolicyAdminService             $admin    Set-default operation.
     * @param AiApplyContext                        $context  Run state.
     */
    public function __construct(CancellationPolicyRepositoryInterface $policies, BookingPolicyAdminService $admin, \AmeliaStay\Infrastructure\WP\AiSetup\Apply\AiApplyContext $context)
    {
        $this->policies = $policies;
        $this->admin = $admin;
        $this->context = $context;
    }
    /**
     * {@inheritDoc}
     */
    public function capability(): string
    {
        return Capabilities::MANAGE_SETTINGS;
    }
    /**
     * {@inheritDoc}
     *
     * @param string $op Operation.
     */
    public function supports(string $op): bool
    {
        return 'create' === $op || 'update' === $op;
    }
    /**
     * {@inheritDoc}
     *
     * @param string              $op      Operation.
     * @param array<string,mixed> $payload Resolved payload.
     */
    public function execute(string $op, array $payload): AiOperationResult
    {
        $property = new EntityId($this->context->property_id($payload));
        $body = self::body($payload);
        if ('update' === $op) {
            return $this->update($property, (int) ($payload['id'] ?? 0), $body);
        }
        $saved = $this->policies->create_with_default(BookingPolicyPayloadParser::policy_from_body($body, $property, null));
        $id = null !== $saved->id() ? $saved->id()->to_int() : 0;
        if ($id > 0 && !empty($payload['make_default'])) {
            $this->admin->set_default($property->to_int(), $id);
        }
        return new AiOperationResult($id);
    }
    /**
     * Replace an existing policy's name and rules (its default flag stays).
     *
     * @param EntityId            $property Property.
     * @param int                 $id       Policy id.
     * @param array<string,mixed> $body     Policy body.
     *
     * @throws FinanceException When the policy is not in the property or the body is invalid.
     */
    private function update(EntityId $property, int $id, array $body): AiOperationResult
    {
        if ($id < 1 || null === $this->policies->find_by_id($property, new EntityId($id))) {
            throw new FinanceException(\esc_html__('Cancellation policy not found.', 'amelia-stay'), 'ameliastay_finance_policy_not_found', 404, array('policy_id' => \absint($id)));
        }
        $this->policies->save(BookingPolicyPayloadParser::policy_from_body($body, $property, new EntityId($id)));
        return AiOperationResult::updated();
    }
    /**
     * The policy body the parser reads, with no deposit.
     *
     * @param array<string,mixed> $payload Resolved payload.
     *
     * @return array<string,mixed>
     */
    private static function body(array $payload): array
    {
        return array('name' => $payload['name'] ?? '', 'deposit_type' => DepositType::None()->value, 'deposit_value' => '0', 'rules' => $payload['rules'] ?? null);
    }
}
