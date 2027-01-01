<?php

/**
 * Bank transfer settings of the property a booking belongs to.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Payment\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Domain\Payment\ValueObject\BankTransferSettings;
use AmeliaStay\Domain\Property\Repository\PropertyRepositoryInterface;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use DateTimeZone;
/**
 * One reader of the stored bank details and of the date a transfer is due (AMST-160).
 */
final class BankTransferTerms
{
    /**
     * @var PropertyRepositoryInterface
     * @readonly
     */
    private PropertyRepositoryInterface $properties;
    /**
     * Constructor.
     *
     * @param PropertyRepositoryInterface $properties Property storage.
     */
    public function __construct(PropertyRepositoryInterface $properties)
    {
        $this->properties = $properties;
    }
    /**
     * Stored settings; defaults when the property is missing or never saved them.
     *
     * @param int $property_id Property scope.
     */
    public function settings(int $property_id): BankTransferSettings
    {
        return BankTransferSettings::from_settings($this->property_row($property_id)['settings'] ?? array());
    }
    /**
     * Date a transfer opened for the booking is due.
     *
     * A date is promised only when the guest can be given the bank details; without
     * them the transfer has no due date and is never overdue.
     *
     * @param Booking $booking Persisted booking.
     *
     * @return string|null Y-m-d in the property timezone.
     */
    public function due_date(Booking $booking): ?string
    {
        $row = $this->property_row($booking->property_id);
        $settings = BankTransferSettings::from_settings($row['settings'] ?? array());
        if (!$settings->is_complete()) {
            return null;
        }
        try {
            $timezone = new DateTimeZone((string) ($row['timezone'] ?? 'UTC'));
        } catch (\Throwable $exception) {
            $timezone = new DateTimeZone('UTC');
        }
        return $settings->due_date($booking->timestamps->created_at->setTimezone($timezone)->format('Y-m-d'), $booking->stay->check_in->format('Y-m-d'));
    }
    /**
     * Persisted property columns; empty when the property does not exist.
     *
     * @param int $property_id Property scope.
     *
     * @return array<string, mixed>
     */
    private function property_row(int $property_id): array
    {
        $property = $this->properties->find_by_id(new EntityId($property_id));
        return null !== $property ? $property->to_array() : array();
    }
}
