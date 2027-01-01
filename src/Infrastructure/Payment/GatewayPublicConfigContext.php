<?php

/**
 * Inputs for one gateway public configuration contribution.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Payment;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Payment\ValueObject\GatewayAmountPolicy;
/** Request-local inputs; no gateway service is constructed by this context. */
final class GatewayPublicConfigContext
{
    /**
     * @var array<string, mixed>
     */
    public array $row;
    /**
     * @var object
     */
    public object $options;
    /**
     * @var GatewayAmountPolicy
     */
    public GatewayAmountPolicy $policy;
    /**
     * @var object|null
     */
    public ?object $apple_pay;
    /**
     * Constructor.
     *
     * @param array<string,mixed> $row Property data.
     * @param object              $options Enabled booking options.
     * @param GatewayAmountPolicy $policy Currency amount rules.
     * @param object|null         $apple_pay Apple Pay domain status.
     */
    public function __construct(array $row, object $options, GatewayAmountPolicy $policy, ?object $apple_pay)
    {
        $this->row = $row;
        $this->options = $options;
        $this->policy = $policy;
        $this->apple_pay = $apple_pay;
    }
}
