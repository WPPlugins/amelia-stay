<?php

/**
 * Hard-deletes everything a demo property owns.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Setup\Port;

defined( 'ABSPATH' ) || exit;

/**
 * Removes a property and every row that belongs to it (bookings, rates, units, policies, …), then
 * the demo guests that have no bookings left. A plain delete of the property is not enough: some
 * foreign keys restrict it and several tables have none.
 */
interface DemoDataPurgerInterface
{
    /**
     * Delete the property's rows, the property, then the given guests (those without bookings).
     * The caller owns the transaction.
     *
     * @param int   $property_id Property.
     * @param int[] $guest_ids   Guests created for the demo.
     */
    public function purge(int $property_id, array $guest_ids): void;
    /**
     * Delete what visitors and the demo bookings left on a property (bookings and everything that
     * hangs off them: items, payments, obligations, invoices, queued emails, holds, confirm keys,
     * the audit log), then their guests that have no bookings left. The property and its setup
     * (room types, units, rates, policies, taxes, email templates, iCal feeds) stay. The caller owns
     * the transaction.
     *
     * @param int $property_id Property.
     */
    public function purge_visitor_data(int $property_id): void;
}
