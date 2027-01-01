<?php

/**
 * Default beds of a room type the setup creates.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\AiSetup\Service;

defined( 'ABSPATH' ) || exit;

/**
 * The beds a room type gets when the setup does not ask for them, and their configuration's name
 * as the adapter writes it (`bedConfigName` in apply-plan.ts).
 */
final class DefaultBeds
{
    /**
     * Beds that sleep the given guests: a double for each two, a single for one left over.
     *
     * @param int $guests Maximum guests of the room type (at least 1).
     *
     * @return list<array{type:string,count:int}>
     */
    public static function for_guests(int $guests): array
    {
        $beds = array();
        $doubles = intdiv($guests, 2);
        if ($doubles > 0) {
            $beds[] = array('type' => 'double', 'count' => $doubles);
        }
        if (1 === $guests % 2) {
            $beds[] = array('type' => 'single', 'count' => 1);
        }
        return $beds;
    }
    /**
     * "Double", "2 × Twin + Sofa bed" (`bedConfigName` in apply-plan.ts).
     *
     * @param list<array{type:string,count:int}> $beds Beds.
     */
    public static function configuration_name(array $beds): string
    {
        return implode(' + ', array_map(static fn(array $bed): string => ($bed['count'] > 1 ? $bed['count'] . ' × ' : '') . self::bed_label($bed['type']), $beds));
    }
    /**
     * A bed's label in the site's language (`BED_LABEL` in apply-plan.ts).
     *
     * @param string $type Bed type.
     */
    private static function bed_label(string $type): string
    {
        $labels = array('single' => \__('Single', 'amelia-stay'), 'double' => \__('Double', 'amelia-stay'), 'queen' => \__('Queen', 'amelia-stay'), 'king' => \__('King', 'amelia-stay'), 'twin' => \__('Twin', 'amelia-stay'), 'sofa_bed' => \__('Sofa bed', 'amelia-stay'), 'bunk' => \__('Bunk', 'amelia-stay'), 'futon' => \__('Futon', 'amelia-stay'), 'crib' => \__('Crib', 'amelia-stay'));
        return $labels[$type] ?? $type;
    }
}
