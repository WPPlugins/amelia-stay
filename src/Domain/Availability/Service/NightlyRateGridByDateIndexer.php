<?php

/**
 * Index nightly rate rows by calendar date for one accommodation type.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Availability\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\RatePlan\Entity\NightlyRate;
/**
 * Small helper extracted from {@see AvailabilityEngine} to keep class complexity in bounds.
 */
final class NightlyRateGridByDateIndexer
{
    /**
     * Maps nightly rates by calendar date for one accommodation type.
     *
     * @param array $rates        NightlyRate entities from repository.
     * @param int   $accommodation_type_id Expected accommodation type.
     *
     * @return array<string, array<string, mixed>> Y-m-d => nightly row array.
     */
    public static function index(array $rates, int $accommodation_type_id): array
    {
        $out = array();
        foreach ($rates as $rate) {
            if (!$rate instanceof NightlyRate) {
                continue;
            }
            if ($rate->accommodation_type_id() !== $accommodation_type_id) {
                continue;
            }
            $row = $rate->to_array();
            $out[(string) $row['date']] = $row;
        }
        return $out;
    }
}
