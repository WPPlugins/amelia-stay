<?php

/**
 * Contract for building guest DTOs from admin booking JSON.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest\Booking\Admin;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Guest\Entity\GuestData;
/**
 * Converts nested guest JSON into a domain GuestData object.
 */
interface AdminBookingGuestDataBuilderInterface
{
    /**
     * Build guest data from full request params.
     *
     * @param array<string, mixed> $params Request body.
     */
    public function from_params(array $params): GuestData;
}
