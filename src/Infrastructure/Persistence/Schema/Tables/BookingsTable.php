<?php

/**
 * Canonical schema for bookings (baseline 1).
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Schema\Tables;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Persistence\Schema\AbstractSchemaTable;
/** Final table definition; no historical conversions. */
final class BookingsTable extends AbstractSchemaTable
{
    /** Table name without the WordPress/plugin prefix. */
    public const NAME = 'bookings';
    /** Required columns, in storage order. */
    protected const COLUMNS = array('id', 'property_id', 'guest_id', 'accommodation_type_id', 'accommodation_id', 'check_in', 'check_out', 'total_amount_cents', 'deposit_amount_cents', 'balance_due_days_before', 'cancellation_policy_snapshot', 'status', 'hold_expires_at', 'deleted_at', 'created_at', 'updated_at', 'charge_snapshot', 'booking_number', 'rate_plan_id', 'adults', 'children', 'source', 'tax_amount_cents', 'fee_amount_cents', 'currency', 'special_requests', 'admin_notes', 'confirmed_at', 'cancelled_at', 'cancellation_reason', 'coupon_id', 'coupon_code', 'coupon_discount_cents', 'coupon_snapshot', 'confirmation_token_hash');
    /** Required index names. */
    protected const INDEXES = array('PRIMARY', 'uq_booking_number', 'invoice_booking_scope', 'idx_booking_guest', 'idx_booking_property', 'idx_booking_accommodation_type', 'idx_booking_accommodation_type_check_in', 'idx_booking_check_in', 'idx_booking_status', 'idx_booking_deleted', 'fk_amst_bookings_accommodation_type', 'fk_amst_bookings_rate_plan', 'idx_bookings_coupon_id', 'idx_booking_accommodation_dates', 'idx_booking_tentative_expiry', 'uq_booking_confirmation_token');
    /** Required foreign key count. */
    protected const FOREIGN_KEYS = 5;
    /**
     * Match the index MySQL creates for the legacy accommodation foreign key.
     *
     * @return string[]
     */
    protected function required_indexes(): array
    {
        return array_merge(parent::required_indexes(), array($this->foreign_key_name('bookings_accommodation')));
    }
    /** Create only a missing table; failures propagate before version stamping. */
    public function create(): void
    {
        $wpdb = $this->wpdb;
        $this->assert_created($wpdb->query($wpdb->prepare("CREATE TABLE %i (\n\t\t\t\t`id` bigint unsigned NOT NULL AUTO_INCREMENT,\n\t\t\t\t`property_id` bigint unsigned NOT NULL,\n\t\t\t\t`guest_id` bigint unsigned NOT NULL,\n\t\t\t\t`accommodation_type_id` bigint unsigned DEFAULT NULL,\n\t\t\t\t`accommodation_id` bigint unsigned DEFAULT NULL,\n\t\t\t\t`check_in` date NOT NULL,\n\t\t\t\t`check_out` date DEFAULT NULL,\n\t\t\t\t`total_amount_cents` bigint NOT NULL DEFAULT '0',\n\t\t\t\t`deposit_amount_cents` bigint NOT NULL DEFAULT '0',\n\t\t\t\t`balance_due_days_before` int unsigned DEFAULT NULL,\n\t\t\t\t`cancellation_policy_snapshot` longtext,\n\t\t\t\t`status` enum('pending','tentative','confirmed','checked_in','checked_out','cancelled','no_show') NOT NULL DEFAULT 'pending',\n\t\t\t\t`hold_expires_at` datetime DEFAULT NULL,\n\t\t\t\t`deleted_at` datetime DEFAULT NULL,\n\t\t\t\t`created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,\n\t\t\t\t`updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,\n\t\t\t\t`charge_snapshot` longtext,\n\t\t\t\t`booking_number` varchar(30) NOT NULL DEFAULT '',\n\t\t\t\t`rate_plan_id` bigint unsigned DEFAULT NULL,\n\t\t\t\t`adults` tinyint unsigned NOT NULL DEFAULT '1',\n\t\t\t\t`children` tinyint unsigned NOT NULL DEFAULT '0',\n\t\t\t\t`source` enum('online','manual','phone','ical') NOT NULL DEFAULT 'online',\n\t\t\t\t`tax_amount_cents` int unsigned NOT NULL DEFAULT '0',\n\t\t\t\t`fee_amount_cents` int unsigned NOT NULL DEFAULT '0',\n\t\t\t\t`currency` char(3) NOT NULL DEFAULT 'USD',\n\t\t\t\t`special_requests` text,\n\t\t\t\t`admin_notes` text,\n\t\t\t\t`confirmed_at` datetime DEFAULT NULL,\n\t\t\t\t`cancelled_at` datetime DEFAULT NULL,\n\t\t\t\t`cancellation_reason` varchar(50) DEFAULT NULL,\n\t\t\t\t`coupon_id` bigint unsigned DEFAULT NULL,\n\t\t\t\t`coupon_code` varchar(100) DEFAULT NULL,\n\t\t\t\t`coupon_discount_cents` int unsigned DEFAULT '0',\n\t\t\t\t`coupon_snapshot` longtext,\n\t\t\t\t`confirmation_token_hash` char(64) DEFAULT NULL,\n\t\t\t\tPRIMARY KEY (`id`),\n\t\t\t\tUNIQUE KEY `uq_booking_number` (`booking_number`),\n\t\t\t\tUNIQUE KEY `invoice_booking_scope` (`property_id`,`id`),\n\t\t\t\tKEY `idx_booking_guest` (`guest_id`),\n\t\t\t\tKEY `idx_booking_property` (`property_id`),\n\t\t\t\tKEY `idx_booking_accommodation_type` (`accommodation_type_id`),\n\t\t\t\tKEY `idx_booking_accommodation_type_check_in` (`accommodation_type_id`,`check_in`),\n\t\t\t\tKEY `idx_booking_check_in` (`check_in`),\n\t\t\t\tKEY `idx_booking_status` (`status`),\n\t\t\t\tKEY `idx_booking_deleted` (`deleted_at`),\n\t\t\t\tKEY `fk_amst_bookings_accommodation_type` (`property_id`,`accommodation_type_id`),\n\t\t\t\tKEY `fk_amst_bookings_rate_plan` (`rate_plan_id`),\n\t\t\t\tKEY `idx_bookings_coupon_id` (`coupon_id`),\n\t\t\t\tKEY `idx_booking_accommodation_dates` (`property_id`,`accommodation_id`,`check_in`,`check_out`),\n\t\t\t\tKEY `idx_booking_tentative_expiry` (`status`,`hold_expires_at`),\n\t\t\t\tKEY %i (`accommodation_id`),\n\t\t\t\tUNIQUE KEY `uq_booking_confirmation_token` (`confirmation_token_hash`),\n\t\t\t\tCONSTRAINT %i FOREIGN KEY (`property_id`, `accommodation_type_id`) REFERENCES %i (`property_id`, `id`) ON DELETE RESTRICT,\n\t\t\t\tCONSTRAINT %i FOREIGN KEY (`guest_id`) REFERENCES %i (`id`) ON DELETE RESTRICT,\n\t\t\t\tCONSTRAINT %i FOREIGN KEY (`property_id`) REFERENCES %i (`id`) ON DELETE CASCADE,\n\t\t\t\tCONSTRAINT %i FOREIGN KEY (`rate_plan_id`) REFERENCES %i (`id`) ON DELETE SET NULL,\n\t\t\t\tCONSTRAINT %i FOREIGN KEY (`accommodation_id`) REFERENCES %i (`id`) ON DELETE SET NULL\n\t\t\t\t) ENGINE=InnoDB DEFAULT CHARACTER SET %i COLLATE %i", $this->table('bookings'), $this->foreign_key_name('bookings_accommodation'), $this->foreign_key_name('bookings_accommodation_type'), $this->table('accommodation_types'), $this->foreign_key_name('bookings_guest'), $this->table('guests'), $this->foreign_key_name('bookings_property'), $this->table('properties'), $this->foreign_key_name('bookings_rate_plan'), $this->table('rate_plans'), $this->foreign_key_name('bookings_accommodation'), $this->table('accommodations'), $this->charset, $this->collation)));
    }
}
