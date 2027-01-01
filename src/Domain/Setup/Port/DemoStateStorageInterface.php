<?php

/**
 * Where the demo data's record lives.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Setup\Port;

defined( 'ABSPATH' ) || exit;

/**
 * What the "Explore with demo data" install created, so it can be removed in one click: the demo
 * property and the guests and bookings made for it. Null when no demo data is installed.
 */
interface DemoStateStorageInterface
{
    /**
     * The record of the installed demo data, or null.
     *
     * @return array{property_id:int,guest_ids:list<int>,booking_ids:list<int>,installed_at:string}|null
     */
    public function load(): ?array;
    /**
     * Keep the record.
     *
     * @param array{property_id:int,guest_ids:list<int>,booking_ids:list<int>,installed_at:string} $state Record.
     */
    public function save(array $state): void;
    /**
     * Forget the record.
     */
    public function clear(): void;
}
