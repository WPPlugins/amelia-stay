<?php

/**
 * Explicit nightly override persistence.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\RatePlan;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\PricingException;
use AmeliaStay\Domain\RatePlan\Entity\NightlyRate;
/**
 * Replaces only the explicitly selected override or restore target.
 */
final class WpdbNightlyOverrideWriter
{
    /**
     * @var object
     */
    private object $wpdb;
    /**
     * Constructor.
     *
     * @param object $wpdb Database connection.
     */
    public function __construct(object $wpdb)
    {
        $this->wpdb = $wpdb;
    }
    /**
     * Replace only an explicitly requested target, preserving its natural identity.
     *
     * @param NightlyRate $rate Validated override or restored row.
     * @throws PricingException On write failure.
     */
    public function save_override(NightlyRate $rate): void
    {
        $wpdb = $this->wpdb;
        $row = $rate->to_array();
        $result = $wpdb->query($wpdb->prepare('INSERT INTO %i (property_id, rate_plan_id, accommodation_type_id, date, amount_cents, amount_adjusted_cents, currency, is_override, created_at, updated_at)
             VALUES (%d, %d, %d, %s, %d, %d, %s, %d, UTC_TIMESTAMP(), UTC_TIMESTAMP())
             ON DUPLICATE KEY UPDATE amount_cents = VALUES(amount_cents), amount_adjusted_cents = VALUES(amount_adjusted_cents), currency = VALUES(currency), is_override = VALUES(is_override), updated_at = UTC_TIMESTAMP()', $wpdb->prefix . 'amst_nightly_rates', $row['property_id'], $row['rate_plan_id'], $row['accommodation_type_id'], $row['date'], $row['amount_cents'], $row['amount_adjusted_cents'], $row['currency'], $row['is_override']));
        if (\false === $result) {
            throw new PricingException(esc_html__('The override could not be saved.', 'amelia-stay'), 'ameliastay_pricing_write_failed', 500);
        }
    }
}
