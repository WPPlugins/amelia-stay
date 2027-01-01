<?php

/**
 * Accommodation service-period mutation result.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Accommodation\DTO;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Accommodation\Entity\AccommodationServicePeriod;
/**
 * Period plus dynamically resolved booking conflicts and advisory warnings.
 */
final class ServicePeriodResult
{
    /**
     * @var AccommodationServicePeriod
     * @readonly
     */
    public AccommodationServicePeriod $period;
    /**
     * @var array<int, array<string, mixed>>
     * @readonly
     */
    public array $conflicts = array();
    /**
     * @var array<int, array<string, string>>
     * @readonly
     */
    public array $warnings = array();
    /**
     * Construct a service-period mutation result.
     *
     * @param AccommodationServicePeriod        $period    Persisted period.
     * @param array<int, array<string, mixed>>  $conflicts Assigned booking conflicts.
     * @param array<int, array<string, string>> $warnings Non-fatal warnings.
     */
    public function __construct(AccommodationServicePeriod $period, array $conflicts = array(), array $warnings = array())
    {
        $this->period = $period;
        $this->conflicts = $conflicts;
        $this->warnings = $warnings;
    }
}
