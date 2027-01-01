<?php

/**
 * Deterministic room ranking for booking assignment.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Booking\Service;

defined( 'ABSPATH' ) || exit;

/**
 * Orders room candidates by eligibility and operational readiness.
 */
final class RoomAssignmentRanker
{
    /** Public strategy identifier returned by assignment APIs. */
    public const STRATEGY = 'operational_readiness_v1';
    /**
     * Rank and annotate room candidates.
     *
     * @param array<int,array<string,mixed>> $candidates Evaluated room candidates.
     *
     * @return array<int,array<string,mixed>>
     */
    public function rank(array $candidates): array
    {
        \usort($candidates, fn(array $left, array $right): int => $this->compare($left, $right));
        $rank = 0;
        $recommendation_made = \false;
        foreach ($candidates as $index => $candidate) {
            $eligibility = (string) ($candidate['eligibility'] ?? 'blocked');
            $auto_assignable = 'assignable' === $eligibility;
            $selectable = 'blocked' !== $eligibility;
            $candidates[$index]['rank'] = $selectable ? ++$rank : null;
            $candidates[$index]['recommended'] = $auto_assignable && !$recommendation_made;
            $candidates[$index]['auto_assignable'] = $auto_assignable;
            $candidates[$index]['ranking_reasons'] = $this->ranking_reasons($candidate);
            if ($candidates[$index]['recommended']) {
                $recommendation_made = \true;
            }
        }
        return $candidates;
    }
    /**
     * Compare two evaluated candidates.
     *
     * @param array<string,mixed> $left  First candidate.
     * @param array<string,mixed> $right Second candidate.
     */
    private function compare(array $left, array $right): int
    {
        $eligibility = $this->eligibility_priority((string) ($left['eligibility'] ?? 'blocked')) <=> $this->eligibility_priority((string) ($right['eligibility'] ?? 'blocked'));
        if (0 !== $eligibility) {
            return $eligibility;
        }
        $housekeeping = $this->housekeeping_priority((string) ($left['housekeeping_status'] ?? '')) <=> $this->housekeeping_priority((string) ($right['housekeeping_status'] ?? ''));
        if (0 !== $housekeeping) {
            return $housekeeping;
        }
        $sort_order = (int) ($left['sort_order'] ?? 0) <=> (int) ($right['sort_order'] ?? 0);
        return 0 !== $sort_order ? $sort_order : (int) ($left['accommodation_id'] ?? 0) <=> (int) ($right['accommodation_id'] ?? 0);
    }
    /**
     * Eligibility group priority.
     *
     * @param string $eligibility Eligibility slug.
     */
    private function eligibility_priority(string $eligibility): int
    {
        switch ($eligibility) {
            case 'assignable':
                return 0;
            case 'warning':
                return 1;
            default:
                return 2;
        }
    }
    /**
     * Housekeeping readiness priority.
     *
     * @param string $housekeeping Housekeeping status.
     */
    private function housekeeping_priority(string $housekeeping): int
    {
        switch ($housekeeping) {
            case 'inspected':
                return 0;
            case 'clean':
                return 1;
            case 'dirty':
                return 2;
            default:
                return 3;
        }
    }
    /**
     * Stable codes explaining the applied ranking dimensions.
     *
     * @param array<string,mixed> $candidate Ranked candidate.
     *
     * @return string[]
     */
    private function ranking_reasons(array $candidate): array
    {
        return array('eligibility_' . (string) ($candidate['eligibility'] ?? 'blocked'), 'housekeeping_' . (string) ($candidate['housekeeping_status'] ?? 'unknown'), 'configured_room_order');
    }
}
