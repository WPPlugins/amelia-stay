<?php

/**
 * Single restriction evaluation outcome.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Restriction\ValueObject;

defined( 'ABSPATH' ) || exit;

use DateTimeImmutable;
/**
 * Machine code + optional trigger date + diagnostic payload.
 */
final class RestrictionViolation
{
    /**
     * @var string
     */
    private string $code;
    /**
     * @var DateTimeImmutable|null
     */
    private ?DateTimeImmutable $stay_date = null;
    /**
     * @var array<string, mixed>
     */
    private array $detail = array();
    /**
     * Constructor.
     *
     * @param string                 $code     Machine-readable code.
     * @param DateTimeImmutable|null $stay_date Date that triggered the rule, if any.
     * @param array<string, mixed>   $detail   Context for clients.
     */
    public function __construct(string $code, ?DateTimeImmutable $stay_date = null, array $detail = array())
    {
        $this->code = $code;
        $this->stay_date = $stay_date;
        $this->detail = $detail;
    }
    /**
     * Violation code.
     */
    public function get_code(): string
    {
        return $this->code;
    }
    /**
     * Stay date when the rule fired (null for min-advance).
     */
    public function get_stay_date(): ?DateTimeImmutable
    {
        return $this->stay_date;
    }
    /**
     * Structured detail payload.
     *
     * @return array<string, mixed>
     */
    public function get_detail(): array
    {
        return $this->detail;
    }
}
