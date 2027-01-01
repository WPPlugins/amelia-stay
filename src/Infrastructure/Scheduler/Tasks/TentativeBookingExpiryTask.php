<?php

/**
 * Tentative booking expiry task.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Scheduler\Tasks;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\Service\TentativeBookingExpiryService;
use AmeliaStay\Infrastructure\Scheduler\AbstractScheduledTask;
use RuntimeException;
/**
 * Reconciles expired optional holds to cancelled bookings.
 *
 * Availability queries exclude expired holds synchronously; this task makes
 * the persisted lifecycle status and audit-facing cancellation reason agree.
 */
final class TentativeBookingExpiryTask extends AbstractScheduledTask
{
    /**
     * @var TentativeBookingExpiryService|null
     */
    private ?TentativeBookingExpiryService $expiry_service = null;
    /**
     * @var object|null
     */
    private ?object $database = null;
    /**
     * Constructor, safe before the container is initialized during activation.
     *
     * @param TentativeBookingExpiryService|null $expiry_service Optional expiry service.
     * @param object|null                        $database Optional database connection.
     */
    public function __construct(?TentativeBookingExpiryService $expiry_service = null, ?object $database = null)
    {
        $this->expiry_service = $expiry_service;
        $this->database = $database;
    }
    /** {@inheritDoc} */
    public function get_hook(): string
    {
        return 'ameliastay_task_tentative_booking_expiry';
    }
    /** {@inheritDoc} */
    public function get_schedule(): string
    {
        return 'ameliastay_five_minutes';
    }
    /** {@inheritDoc} */
    public function get_lock_ttl(): int
    {
        return 120;
    }
    /** {@inheritDoc} */
    public function get_label(): string
    {
        return \__('Tentative booking expiry', 'amelia-stay');
    }
    /** {@inheritDoc} */
    public function get_description(): string
    {
        return \__('Cancel tentative bookings after their optional hold deadline.', 'amelia-stay');
    }
    /**
     * Cancel every expired tentative hold idempotently.
     *
     * @throws RuntimeException When database access or update fails.
     */
    public function run(): void
    {
        global $wpdb;
        $database = $this->database ?? $wpdb;
        if (!\is_object($database) || !isset($database->prefix)) {
            throw new RuntimeException('wpdb is unavailable for tentative booking expiry.');
        }
        $service = $this->expiry_service ?? \AmeliaStay\Infrastructure\Container\ContainerFactory::get_container()->get(\AmeliaStay\Application\Booking\Service\TentativeBookingExpiryService::class);
        $updated = 0;
        $failure = null;
        foreach ($this->candidates($database) as $row) {
            try {
                $updated += (int) $service->expire((int) $row['property_id'], (int) $row['id']);
            } catch (\Throwable $error) {
                $failure ??= $error;
            }
        }
        if (null !== $failure) {
            $exception = new RuntimeException('Could not expire one or more tentative bookings.', 0, $failure);
            throw $exception;
        }
        \do_action('ameliastay_tentative_booking_expiry_completed', (int) $updated);
    }
    /**
     * Walk a fixed expiry window without retrying failed rows in this run.
     *
     * @param object $wpdb Database connection.
     * @return \Generator<int,array{id:int,property_id:int}>
     * @throws RuntimeException When candidate reads fail.
     */
    private function candidates(object $wpdb): \Generator
    {
        $cutoff = gmdate('Y-m-d H:i:s');
        $last_expiry = '1000-01-01 00:00:00';
        $last_id = 0;
        do {
            $rows = $wpdb->get_results($wpdb->prepare('SELECT id, property_id, hold_expires_at FROM %i
					WHERE deleted_at IS NULL AND status = %s AND hold_expires_at <= %s
					AND (hold_expires_at > %s OR (hold_expires_at = %s AND id > %d))
					ORDER BY hold_expires_at, id LIMIT 100', $wpdb->prefix . 'amst_bookings', 'tentative', $cutoff, $last_expiry, $last_expiry, $last_id), \ARRAY_A);
            if (!is_array($rows) || '' !== (string) $wpdb->last_error) {
                throw new RuntimeException('Could not read expired tentative bookings.');
            }
            foreach ($rows as $row) {
                $last_expiry = (string) $row['hold_expires_at'];
                $last_id = (int) $row['id'];
                yield array('id' => $last_id, 'property_id' => (int) $row['property_id']);
            }
            $batch_size = count($rows);
        } while (100 === $batch_size);
    }
}
