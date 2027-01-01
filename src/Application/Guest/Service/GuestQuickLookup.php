<?php

/**
 * Lightweight guest search rows for admin booking UIs.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Guest\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Guest\Repository\GuestRepositoryInterface;
use AmeliaStay\Domain\Guest\Repository\GuestSearchCriteria;
/**
 * Encapsulates the /admin/guests/search lookup used by admin booking UIs.
 */
final class GuestQuickLookup
{
    /**
     * @var GuestRepositoryInterface
     */
    private GuestRepositoryInterface $guests;
    /**
     * Constructor.
     *
     * @param GuestRepositoryInterface $guests Guest persistence.
     */
    public function __construct(GuestRepositoryInterface $guests)
    {
        $this->guests = $guests;
    }
    /**
     * Returns guest rows for a search string, optionally property-scoped.
     *
     * @param string   $query       Search text (already trimmed by caller).
     * @param int|null $property_id Optional property scope.
     *
     * @return list<array{id:int, first_name:string, last_name:string, email:string, phone:string|null, residence_country_code:string|null, total_stays:int, last_stay_date:string|null}>
     */
    public function search_rows(string $query, ?int $property_id = null): array
    {
        $criteria = new GuestSearchCriteria($property_id, $query, null, 1, 50, 'created_at', 'desc');
        $result = $this->guests->search($criteria);
        $guests = array_values(array_filter($result->guests->all(), static fn($guest): bool => null !== $guest->get_id()));
        $stats = $this->guests->get_stats_for_guest_ids(array_map(static fn($guest): int => (int) $guest->get_id(), $guests), $property_id);
        $items = array();
        foreach ($guests as $guest) {
            $id = (int) $guest->get_id();
            $compliance = $guest->get_compliance_details();
            $items[] = array('id' => $id, 'first_name' => $guest->get_name()->get_first_name(), 'last_name' => $guest->get_name()->get_last_name(), 'email' => $guest->get_email()->get_value(), 'phone' => $guest->get_phone(), 'residence_country_code' => $compliance->residence_country_code, 'total_stays' => isset($stats[$id]) ? $stats[$id]->total_stays : 0, 'last_stay_date' => isset($stats[$id]) ? $stats[$id]->last_stay_date : null);
        }
        return $items;
    }
}
