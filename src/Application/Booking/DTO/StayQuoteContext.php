<?php

/**
 * What every quote of one property shares within one request.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\DTO;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Finance\ValueObject\BookingPolicySnapshot;
use AmeliaStay\Domain\Shared\ValueObject\PriceFormat;
use DateTimeImmutable;
/**
 * Property currency, active charge rules, the property's today and the price format, loaded
 * once and reused for each quoted stay. It also remembers the booking policy each rate plan resolved to, so a
 * request that quotes one plan for many accommodation types reads the policy once.
 *
 * Lives for one request; never keep it longer.
 */
final class StayQuoteContext
{
    /**
     * @var string
     * @readonly
     */
    public string $currency;
    /**
     * @var array<int, \AmeliaStay\Domain\Finance\Entity\ChargeRule>
     * @readonly
     */
    public array $charge_rules;
    /**
     * @var DateTimeImmutable
     * @readonly
     */
    public DateTimeImmutable $today;
    /**
     * @var PriceFormat
     * @readonly
     */
    public PriceFormat $price_format;
    /**
     * Resolved policy by rate plan id.
     *
     * @var array<int, BookingPolicySnapshot>
     */
    private array $policies = array();
    /**
     * What the stay discount resolved per rate plan id, including an absent setting, kept for this
     * request only; its shape belongs to the bound stay discount.
     *
     * @var array<int, mixed>
     */
    public array $stay_discount_terms = array();
    /**
     * Constructor.
     *
     * @param string                                                   $currency     Property currency (ISO 4217).
     * @param array<int, \AmeliaStay\Domain\Finance\Entity\ChargeRule> $charge_rules Active charge rules of the property.
     * @param DateTimeImmutable                                        $today        Today at midnight in the property timezone.
     * @param PriceFormat                                              $price_format Price format from Settings, for amounts printed in text.
     */
    public function __construct(string $currency, array $charge_rules, DateTimeImmutable $today, PriceFormat $price_format)
    {
        $this->currency = $currency;
        $this->charge_rules = $charge_rules;
        $this->today = $today;
        $this->price_format = $price_format;
    }
    /**
     * Policy snapshot an earlier quote resolved for the rate plan, if any.
     *
     * @param int $rate_plan_id Rate plan id.
     */
    public function policy(int $rate_plan_id): ?BookingPolicySnapshot
    {
        return $this->policies[$rate_plan_id] ?? null;
    }
    /**
     * Remember the policy a rate plan resolved to.
     *
     * @param int                   $rate_plan_id Rate plan id.
     * @param BookingPolicySnapshot $snapshot     Resolved policy with any basis.
     */
    public function remember_policy(int $rate_plan_id, BookingPolicySnapshot $snapshot): void
    {
        $this->policies[$rate_plan_id] = $snapshot;
    }
}
