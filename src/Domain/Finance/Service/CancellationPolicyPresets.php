<?php

/**
 * The cancellation policy presets the setup wizard offers.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Finance\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Finance\ValueObject\PenaltyType;
/**
 * Three presets, as the booking policy parser reads them (`{days_before_checkin, penalty_type,
 * penalty_value}` rows, one of them at day 0). Pure PHP: the names are translated by the caller.
 *
 * - `flexible`: free cancellation at any time; the property's starter policy already is this one.
 * - `moderate`: free until 14 days before check-in, half the stay until 7 days, then the full stay.
 * - `strict`: half the stay until 30 days before check-in, then the full stay.
 */
final class CancellationPolicyPresets
{
    public const FLEXIBLE = 'flexible';
    public const MODERATE = 'moderate';
    public const STRICT = 'strict';
    /** Every preset, the default first. */
    public const ALL = array(self::FLEXIBLE, self::MODERATE, self::STRICT);
    /**
     * Whether a value names a preset.
     *
     * @param mixed $value Value.
     */
    public static function is_preset($value): bool
    {
        return \is_string($value) && \in_array($value, self::ALL, \true);
    }
    /**
     * The rules of a preset, latest deadline first, as the parser's rows.
     *
     * @param string $preset Preset.
     *
     * @return list<array{days_before_checkin:int,penalty_type:string,penalty_value:string}>
     */
    public static function rules(string $preset): array
    {
        switch ($preset) {
            case self::MODERATE:
                return array(self::rule(14, PenaltyType::None(), '0'), self::rule(7, PenaltyType::Percentage(), '50'), self::rule(0, PenaltyType::Full(), '0'));
            case self::STRICT:
                return array(self::rule(30, PenaltyType::Percentage(), '50'), self::rule(0, PenaltyType::Full(), '0'));
            default:
                return array(self::rule(0, PenaltyType::None(), '0'));
        }
    }
    /**
     * One rule row.
     *
     * @param int         $days  Days before check-in the rule starts to apply.
     * @param PenaltyType $type  Penalty.
     * @param string      $value Penalty value (percent, nights) as the plugin stores it.
     *
     * @return array{days_before_checkin:int,penalty_type:string,penalty_value:string}
     */
    private static function rule(int $days, PenaltyType $type, string $value): array
    {
        return array('days_before_checkin' => $days, 'penalty_type' => $type->value, 'penalty_value' => $value);
    }
}
