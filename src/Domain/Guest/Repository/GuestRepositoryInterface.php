<?php

/**
 * Guest persistence contract.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Guest\Repository;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Guest\Entity\Guest;
use AmeliaStay\Domain\Guest\Entity\GuestData;
use AmeliaStay\Domain\Guest\ReadModel\GuestBookingHistoryPage;
use AmeliaStay\Domain\Guest\ReadModel\GuestStats;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
/**
 * Repository for Guest aggregate.
 *
 * Property scoping:
 * - {@see find_by_email}, {@see find_or_create_by_email}: portfolio-wide dedup by email.
 * - {@see search}: optional scope via {@see GuestSearchCriteria::property_id} applied at booking level.
 * - {@see find_by_id}, {@see soft_delete}: keyed by PK after identity is already known; no extra property param.
 * - {@see get_stats}, {@see get_booking_history}: portfolio-wide for that guest id (bookings across all properties).
 */
interface GuestRepositoryInterface
{
    /**
     * Load a guest by primary key.
     *
     * @param EntityId $id Guest id.
     *
     * @return Guest|null
     */
    public function find_by_id(EntityId $id): ?Guest;
    /**
     * Find by email portfolio-wide (uses fingerprint internally).
     *
     * @param string $email Email address.
     *
     * @return Guest|null
     */
    public function find_by_email(string $email): ?Guest;
    /**
     * Dedup key is email; optional field fill for existing row.
     *
     * @param GuestData $data Input payload.
     *
     * @param int|null  $expected_guest_id Reviewed match; zero requires a new guest, null keeps legacy behavior.
     *
     * @return Guest
     */
    public function find_or_create_by_email(GuestData $data, ?int $expected_guest_id = null): Guest;
    /**
     * Insert or update a guest aggregate.
     *
     * @param Guest $guest Guest.
     *
     * @return Guest
     */
    public function save(Guest $guest): Guest;
    /**
     * Soft-delete a guest by id.
     *
     * @param EntityId $id Guest id.
     */
    public function soft_delete(EntityId $id): void;
    /**
     * Paginated search within criteria.property_id.
     *
     * @param GuestSearchCriteria $criteria Filters and sort.
     *
     * @return GuestSearchPage
     */
    public function search(\AmeliaStay\Domain\Guest\Repository\GuestSearchCriteria $criteria): \AmeliaStay\Domain\Guest\Repository\GuestSearchPage;
    /**
     * Derived booking stats for a guest.
     *
     * @param EntityId $guest_id    Guest id.
     * @param int|null $property_id Optional property scope; null for portfolio-wide.
     *
     * @return GuestStats
     */
    public function get_stats(EntityId $guest_id, ?int $property_id = null): GuestStats;
    /**
     * Derived booking stats for multiple guests.
     *
     * @param array<int, int> $guest_ids    Guest ids.
     * @param int|null        $property_id Optional property scope; null for portfolio-wide.
     *
     * @return array<int, GuestStats> Stats keyed by guest id.
     */
    public function get_stats_for_guest_ids(array $guest_ids, ?int $property_id = null): array;
    /**
     * Distinct ISO nationality codes used by active guests.
     *
     * @param int|null $property_id Optional property scope; null for portfolio-wide.
     *
     * @return list<string>
     */
    public function get_distinct_nationality_codes(?int $property_id = null): array;
    /**
     * Paginated booking history rows for a guest (all properties).
     *
     * @param EntityId $guest_id Guest id.
     * @param int      $page     Page (1-based).
     * @param int      $per_page Page size.
     *
     * @return GuestBookingHistoryPage
     */
    public function get_booking_history(EntityId $guest_id, int $page, int $per_page): GuestBookingHistoryPage;
}
