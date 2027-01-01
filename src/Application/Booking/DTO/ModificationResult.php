<?php

/**
 * Summary of a booking modification for hooks and audit.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Application\Booking\DTO;

defined( 'ABSPATH' ) || exit;

/**
 * Immutable totals diff after repricing.
 */
final class ModificationResult
{
    /**
     * @var int
     */
    public int $old_total_cents;
    /**
     * @var int
     */
    public int $new_total_cents;
    /**
     * @var int
     */
    public int $diff_cents;
    /**
     * Constructor.
     *
     * @param int $old_total_cents Previous grand total (minor units).
     * @param int $new_total_cents New grand total (minor units).
     * @param int $diff_cents      Signed difference (minor units).
     */
    public function __construct(int $old_total_cents, int $new_total_cents, int $diff_cents)
    {
        $this->old_total_cents = $old_total_cents;
        $this->new_total_cents = $new_total_cents;
        $this->diff_cents = $diff_cents;
    }
}
