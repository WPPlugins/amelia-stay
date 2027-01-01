<?php

/**
 * Runs transactional bulk inserts for {@see WpdbAccommodationRepository}.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Accommodation;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\AccommodationException;
use AmeliaStay\Domain\Accommodation\Entity\Accommodation;
use AmeliaStay\Infrastructure\Persistence\WpdbLocalTransaction;
/**
 * Wraps a multi-row insert in START TRANSACTION / COMMIT with rollback handling, or in the
 * transaction the caller already holds ({@see WpdbLocalTransaction}).
 */
final class WpdbAccommodationBulkTransaction
{
    /**
     * Execute inserter for each accommodation inside one transaction.
     *
     * @param object                    $wpdb        WordPress {@see \wpdb} (untyped for test doubles).
     * @param array<int, Accommodation> $accommodations       Entities without ids.
     * @param \Closure                  $inserter    function( Accommodation $accommodation, string $now ): void.
     * @param \Closure|null             $after_begin Optional hook after START TRANSACTION, before inserts.
     *
     * @return void
     *
     * @throws AccommodationException When persistence fails.
     */
    public static function run(object $wpdb, array $accommodations, \Closure $inserter, ?\Closure $after_begin = null): void
    {
        $transaction = new WpdbLocalTransaction($wpdb);
        if (!$transaction->begin()) {
            throw new AccommodationException(\esc_html__('Could not start accommodation bulk transaction.', 'amelia-stay'), 'ameliastay_accommodation_persistence_error', 500);
        }
        $now = \current_time('mysql', \true);
        try {
            if (null !== $after_begin) {
                $after_begin();
            }
            foreach ($accommodations as $accommodation) {
                $inserter($accommodation, $now);
            }
            if (!$transaction->commit()) {
                throw new AccommodationException(\esc_html__('Could not commit accommodation bulk transaction.', 'amelia-stay'), 'ameliastay_accommodation_persistence_error', 500);
            }
        } catch (AccommodationException $e) {
            $transaction->rollback();
            throw $e;
        } catch (\Throwable $e) {
            $transaction->rollback();
            $persistence_failure = $e;
            $wrapped = AccommodationException::for_bulk_persistence_failure($persistence_failure);
            throw $wrapped;
        }
    }
}
