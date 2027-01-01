<?php

/**
 * Result of a rate plan create or replace operation.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\RatePlan\DTO;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\RatePlan\Entity\RatePlan;
/**
 * Carries the saved rate plan and any non-fatal warnings (e.g. empty parent).
 */
final class RatePlanSaveResult
{
    /**
     * @var RatePlan
     * @readonly
     */
    public RatePlan $rate_plan;
    /**
     * @var list<array<string, string>>
     * @readonly
     */
    public array $warnings;
    /**
     * Constructor.
     *
     * @param RatePlan                    $rate_plan Persisted rate plan entity.
     * @param list<array<string, string>> $warnings  Non-fatal warning objects (code + message).
     */
    public function __construct(RatePlan $rate_plan, array $warnings)
    {
        $this->rate_plan = $rate_plan;
        $this->warnings = $warnings;
    }
}
