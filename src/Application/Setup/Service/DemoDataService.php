<?php

/**
 * "Explore with demo data": install and remove.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Setup\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\AiSetup\Service\AiPlanApplyService;
use AmeliaStay\Application\Setup\Demo\DemoBookingPlanner;
use AmeliaStay\Application\Setup\Demo\DemoBookingSeederInterface;
use AmeliaStay\Application\Setup\Demo\DemoCatalog;
use AmeliaStay\Domain\AiSetup\Port\AiApplyLockInterface;
use AmeliaStay\Domain\AiSetup\Port\AiSetupStorageInterface;
use AmeliaStay\Domain\AiSetup\ValueObject\AiPlatformResponse;
use AmeliaStay\Domain\Exception\DomainException;
use AmeliaStay\Domain\Property\Entity\Property;
use AmeliaStay\Domain\Property\Repository\PropertyQueryFilter;
use AmeliaStay\Domain\Property\Repository\PropertyRepositoryInterface;
use AmeliaStay\Domain\Setup\Port\DemoDataPurgerInterface;
use AmeliaStay\Domain\Setup\Port\DemoStateStorageInterface;
use AmeliaStay\Domain\Shared\Port\TransactionManagerInterface;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use RuntimeException;
/**
 * Installs the demo catalog through the one setup runner (one property per site, all or nothing),
 * adds the demo bookings, and remembers what it made so "Remove demo data" can take it all away
 * and open the welcome setup again. A demo site resets itself through {@see self::reseed()}: its
 * visitors' data goes, its setup stays, and its bookings plan is seeded for the new today.
 */
final class DemoDataService
{
    /**
     * @var AiPlanApplyService
     * @readonly
     */
    private AiPlanApplyService $apply;
    /**
     * @var PropertyRepositoryInterface
     * @readonly
     */
    private PropertyRepositoryInterface $properties;
    /**
     * @var DemoBookingSeederInterface
     * @readonly
     */
    private DemoBookingSeederInterface $bookings;
    /**
     * @var DemoStateStorageInterface
     * @readonly
     */
    private DemoStateStorageInterface $state;
    /**
     * @var DemoDataPurgerInterface
     * @readonly
     */
    private DemoDataPurgerInterface $purger;
    /**
     * @var AiSetupStorageInterface
     * @readonly
     */
    private AiSetupStorageInterface $setup;
    /**
     * @var TransactionManagerInterface
     * @readonly
     */
    private TransactionManagerInterface $transactions;
    /**
     * @var BookingPageService|null
     * @readonly
     */
    private ?\AmeliaStay\Application\Setup\Service\BookingPageService $pages = null;
    /**
     * @var AiApplyLockInterface|null
     * @readonly
     */
    private ?AiApplyLockInterface $lock = null;
    public const ERROR_NO_DEMO = 'ameliastay_demo_not_installed';
    /** Key of the demo flag in the property's settings. */
    public const SETTING_FLAG = 'demo';
    /**
     * Constructor.
     *
     * @param AiPlanApplyService          $apply        Setup runner.
     * @param PropertyRepositoryInterface $properties   Properties.
     * @param DemoBookingSeederInterface  $bookings     Demo bookings.
     * @param DemoStateStorageInterface   $state        What the demo made.
     * @param DemoDataPurgerInterface     $purger       Hard delete.
     * @param AiSetupStorageInterface     $setup        The site's setup record (reopened on removal).
     * @param TransactionManagerInterface $transactions Removal transaction.
     * @param BookingPageService|null     $pages        The booking page the setup made (discarded with the demo).
     * @param AiApplyLockInterface|null   $lock         Serializes demo seeding and removal with setup runs.
     */
    public function __construct(AiPlanApplyService $apply, PropertyRepositoryInterface $properties, DemoBookingSeederInterface $bookings, DemoStateStorageInterface $state, DemoDataPurgerInterface $purger, AiSetupStorageInterface $setup, TransactionManagerInterface $transactions, ?\AmeliaStay\Application\Setup\Service\BookingPageService $pages = null, ?AiApplyLockInterface $lock = null)
    {
        $this->apply = $apply;
        $this->properties = $properties;
        $this->bookings = $bookings;
        $this->state = $state;
        $this->purger = $purger;
        $this->setup = $setup;
        $this->transactions = $transactions;
        $this->pages = $pages;
        $this->lock = $lock;
    }
    /**
     * Whether demo data is installed, and which property it is.
     *
     * @return array{active:bool,property_id:int|null}
     */
    public function status(): array
    {
        $state = $this->state->load();
        return array('active' => null !== $state, 'property_id' => null === $state ? null : $state['property_id']);
    }
    /**
     * Install the demo: the catalog through the setup runner (refused with `ALREADY_SET_UP` when
     * the site has a property), then the bookings. The platform response carries the receipt and
     * `bookings`, the number created.
     *
     * @param string $timezone      Site time zone.
     * @param string $currency      Currency.
     * @param string $country_code  Country.
     * @param int    $actor_user_id Who installs it.
     *
     * @throws \Throwable When the bookings or the record fail (the install is rolled back first).
     */
    public function install(string $timezone, string $currency, string $country_code, int $actor_user_id): AiPlatformResponse
    {
        $response = $this->apply->apply_manual(DemoCatalog::operations($timezone, $currency, $country_code));
        if (!$response->is_success() || 'applied' !== ($response->body()['outcome'] ?? null)) {
            return $response;
        }
        $property = $this->require_demo_property();
        $property_id = (int) $property->id();
        if (!$this->acquire_lock()) {
            $this->discard_quietly($property_id, array());
            return AiPlatformResponse::error(409, AiPlanApplyService::ERROR_APPLY_IN_PROGRESS, \__('Another setup operation is in progress.', 'amelia-stay'));
        }
        try {
            return $this->finish_install($property, $property_id, $response, $currency, $timezone, $actor_user_id);
        } finally {
            ($nullsafeVariable1 = $this->lock) ? $nullsafeVariable1->release() : null;
        }
    }
    /**
     * Flag the demo property, record it, seed its bookings and return the enriched receipt.
     *
     * @param Property           $property      Created demo property.
     * @param int                $property_id   Demo property id.
     * @param AiPlatformResponse $response      Catalog apply response.
     * @param string             $currency      Currency.
     * @param string             $timezone      Time zone.
     * @param int                $actor_user_id Actor.
     *
     * @throws \Throwable When seeding or saving state fails (rolled back first).
     */
    private function finish_install(Property $property, int $property_id, AiPlatformResponse $response, string $currency, string $timezone, int $actor_user_id): AiPlatformResponse
    {
        $record = array('property_id' => $property_id, 'guest_ids' => array(), 'booking_ids' => array(), 'installed_at' => (string) ($response->body()['applied_at'] ?? ''));
        try {
            $property->merge_settings(array(self::SETTING_FLAG => \true));
            $this->properties->save($property);
            // Recorded before the first booking: whatever fails next, the demo can still be removed.
            $this->state->save($record);
            $record = array_merge($record, $this->seed($property_id, $currency, $timezone, $actor_user_id));
            $this->state->save($record);
        } catch (\Throwable $failure) {
            // Half a demo is not left behind: the site goes back to before it, then the error is told.
            $this->discard_quietly($property_id, $record['guest_ids']);
            throw $failure;
        }
        return new AiPlatformResponse($response->status(), array_merge($response->body(), array('bookings' => count($record['booking_ids']))));
    }
    /**
     * The demo bookings, made with notifications off.
     *
     * @param int    $property_id   Demo property.
     * @param string $currency      Its currency.
     * @param string $timezone      Its time zone.
     * @param int    $actor_user_id Who installs it.
     *
     * @return array{booking_ids:list<int>,guest_ids:list<int>}
     */
    private function seed(int $property_id, string $currency, string $timezone, int $actor_user_id): array
    {
        return self::quietly(fn(): array => $this->bookings->seed($property_id, $currency, $timezone, $actor_user_id));
    }
    /**
     * Run a seed with booking notifications off.
     *
     * @param \Closure $run The seed, returning the booking and guest ids.
     *
     * @return array{booking_ids:list<int>,guest_ids:list<int>}
     */
    private static function quietly(\Closure $run): array
    {
        \AmeliaStay\Application\Setup\Service\DemoRunContext::begin();
        try {
            return $run();
        } finally {
            \AmeliaStay\Application\Setup\Service\DemoRunContext::end();
        }
    }
    /**
     * Reset a demo site's property: delete what visitors and earlier seeds left (bookings, their
     * payments, invoices, queued emails, holds, and guests with no bookings left), then seed the
     * bookings plan for the property's today with notifications off. The plan is checked before
     * anything is deleted and the deletion is one transaction, so a bad plan or a failed deletion
     * leaves the site as it was. The property and its setup stay. Running it twice gives the same
     * result. When the property is the installed demo, its record follows the new bookings.
     *
     * @param int                     $property_id   Property.
     * @param array<int|string,mixed> $rows          Bookings plan rows, see {@see DemoBookingPlanner::validate()}.
     * @param int                     $actor_user_id Who runs the reset.
     *
     * @return array{booking_ids:list<int>,guest_ids:list<int>}
     *
     * @throws DomainException When the property does not exist, or another setup operation runs. A
     *                         malformed plan throws InvalidArgumentException before anything is
     *                         deleted; a failed deletion is rolled back and its error passed on.
     */
    public function reseed(int $property_id, array $rows, int $actor_user_id): array
    {
        $rows = DemoBookingPlanner::validate($rows);
        $property = $property_id > 0 ? $this->properties->find_by_id(new EntityId($property_id)) : null;
        if (null === $property) {
            throw new DomainException(\esc_html__('The property does not exist.', 'amelia-stay'), 'ameliastay_demo_property_not_found', 404);
        }
        if (!$this->acquire_lock()) {
            throw new DomainException(\esc_html__('Another setup operation is in progress.', 'amelia-stay'), 'APPLY_IN_PROGRESS', 409);
        }
        try {
            $this->in_transaction(fn() => $this->purger->purge_visitor_data($property_id));
            $data = $property->to_array();
            $seeded = self::quietly(fn(): array => $this->bookings->seed_plan($property_id, (string) $data['base_currency'], (string) $data['timezone'], $actor_user_id, $rows));
            $this->follow_record($property_id, $seeded);
            return $seeded;
        } finally {
            ($nullsafeVariable2 = $this->lock) ? $nullsafeVariable2->release() : null;
        }
    }
    /**
     * Keep the installed demo's record on the bookings a reset made, so "Remove demo data" still
     * finds them.
     *
     * @param int                                              $property_id Property reset.
     * @param array{booking_ids:list<int>,guest_ids:list<int>} $seeded      What the reset made.
     */
    private function follow_record(int $property_id, array $seeded): void
    {
        $state = $this->state->load();
        if (null !== $state && $property_id === $state['property_id']) {
            $this->state->save(array_merge($state, $seeded));
        }
    }
    /**
     * Remove everything the demo made and open the welcome setup again.
     *
     * @throws DomainException When no demo data is installed; a failed removal is rolled back
     *                         first and its error passed on.
     */
    public function remove(): void
    {
        if (!$this->acquire_lock()) {
            throw new DomainException(\esc_html__('Another setup operation is in progress.', 'amelia-stay'), 'APPLY_IN_PROGRESS', 409);
        }
        try {
            $state = $this->state->load();
            if (null === $state) {
                // The literal code, not the constant: the escaping sniff reads every argument of a throw.
                throw new DomainException(\esc_html__('No demo data is installed.', 'amelia-stay'), 'ameliastay_demo_not_installed', 404);
            }
            // The purge tolerates rows already gone: a removal stopped midway can simply be run again.
            $this->purge($state['property_id'], $state['guest_ids']);
            // The page booked the demo property: gone with it, while an unrelated page stays.
            ($nullsafeVariable3 = $this->pages) ? $nullsafeVariable3->discard($state['property_id']) : null;
            $this->reopen_setup();
            // Last: until every stage above is done, a retry still finds the demo to remove.
            $this->state->clear();
        } finally {
            ($nullsafeVariable4 = $this->lock) ? $nullsafeVariable4->release() : null;
        }
    }
    /**
     * Take the setup lock when one is configured.
     */
    private function acquire_lock(): bool
    {
        return null === $this->lock || $this->lock->acquire(AiPlanApplyService::LOCK_STALE_SECONDS);
    }
    /**
     * Delete the demo property's data and guests in one transaction.
     *
     * @param int   $property_id Demo property.
     * @param int[] $guest_ids   Demo guests.
     *
     * @throws \Throwable When the removal fails (rolled back first).
     */
    private function purge(int $property_id, array $guest_ids): void
    {
        $this->in_transaction(fn() => $this->purger->purge($property_id, $guest_ids));
    }
    /**
     * Run a deletion in one transaction.
     *
     * @param \Closure $run The deletion.
     *
     * @throws \Throwable When it fails (rolled back first).
     */
    private function in_transaction(\Closure $run): void
    {
        $this->transactions->begin();
        try {
            $run();
            $this->transactions->commit();
        } catch (\Throwable $failure) {
            $this->transactions->rollback();
            throw $failure;
        }
    }
    /**
     * Undo a failed install: purge, reopen the setup, forget the record. Its own failure must not
     * hide the install's; the record, when it was saved, still lets "Remove demo data" finish.
     *
     * @param int   $property_id Demo property.
     * @param int[] $guest_ids   Demo guests recorded so far.
     */
    private function discard_quietly(int $property_id, array $guest_ids): void
    {
        try {
            $this->purge($property_id, $guest_ids);
            ($nullsafeVariable5 = $this->pages) ? $nullsafeVariable5->discard($property_id) : null;
            $this->reopen_setup();
            $this->state->clear();
        } catch (\Throwable $failure) {
            unset($failure);
        }
    }
    /**
     * The site is no longer set up: the welcome page opens on the next visit.
     */
    private function reopen_setup(): void
    {
        $setup = $this->setup->load_state();
        unset($setup['applied_plan_id'], $setup['applied_at']);
        $this->setup->save_state($setup);
    }
    /**
     * The property the catalog just created; throws if it cannot be read back.
     *
     * @throws RuntimeException When the created property is missing.
     */
    private function require_demo_property(): Property
    {
        $all = $this->properties->find_all(new PropertyQueryFilter(null, null, null, 1, 0))->all();
        $property = $all[0] ?? null;
        if (null === $property || null === $property->id()) {
            throw new RuntimeException('The demo property could not be loaded.');
        }
        return $property;
    }
}
