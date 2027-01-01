<?php

/**
 * Ability: `ameliastay/cancel-booking`.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Abilities\Booking;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\Service\BookingCancellationService;
use AmeliaStay\Domain\Booking\Repository\BookingRepositoryInterface;
use AmeliaStay\Infrastructure\WP\Abilities\AbilityCategoryRegistrar;
use AmeliaStay\Infrastructure\WP\Abilities\Booking\Support\BookingAbilitySerializer;
use AmeliaStay\Infrastructure\WP\Abilities\Support\AbilityInputReader;
use AmeliaStay\Infrastructure\WP\Abilities\Support\AbstractAbility;
use AmeliaStay\Infrastructure\WP\Access\Capabilities;
use AmeliaStayVendor\Psr\Log\LoggerInterface;
use WP_Error;
/**
 * Cancels a booking and records its settlement and audit log atomically.
 */
final class CancelBookingAbility extends AbstractAbility
{
    /**
     * @var BookingRepositoryInterface
     * @readonly
     */
    private BookingRepositoryInterface $bookings;
    /**
     * @var BookingCancellationService
     * @readonly
     */
    private BookingCancellationService $cancellation;
    /**
     * Constructor.
     *
     * @param BookingRepositoryInterface $bookings     Bookings repository.
     * @param BookingCancellationService $cancellation Shared cancellation service.
     * @param LoggerInterface|null       $logger       Optional logger.
     */
    public function __construct(BookingRepositoryInterface $bookings, BookingCancellationService $cancellation, ?LoggerInterface $logger = null)
    {
        $this->bookings = $bookings;
        $this->cancellation = $cancellation;
        parent::__construct($logger);
    }
    /**
     * {@inheritDoc}
     */
    public function id(): string
    {
        return 'ameliastay/cancel-booking';
    }
    /**
     * {@inheritDoc}
     */
    protected function label(): string
    {
        return \__('Cancel Booking', 'amelia-stay');
    }
    /**
     * {@inheritDoc}
     */
    protected function description(): string
    {
        return \__('Cancels a reservation and records its cancellation fee/refund settlement. Always run ameliastay/preview-booking-settlement and confirm with the user first.', 'amelia-stay');
    }
    /**
     * {@inheritDoc}
     */
    protected function category(): string
    {
        return AbilityCategoryRegistrar::BOOKINGS;
    }
    /**
     * {@inheritDoc}
     */
    protected function annotations(): array
    {
        return array('readonly' => \false, 'destructive' => \true, 'idempotent' => \false);
    }
    /**
     * {@inheritDoc}
     */
    protected function required_capabilities(): array
    {
        return array(Capabilities::MANAGE_BOOKINGS);
    }
    /**
     * {@inheritDoc}
     */
    protected function input_schema(): array
    {
        return self::object_input_schema(array('booking_id' => array('type' => 'integer', 'minimum' => 1, 'description' => \__('Booking primary key ID.', 'amelia-stay')), 'property_id' => array('type' => 'integer', 'minimum' => 1, 'description' => \__('Optional property ID scope guard.', 'amelia-stay')), 'reason' => array('type' => 'string', 'description' => \__('Optional cancellation reason recorded in the audit log.', 'amelia-stay')), 'waive_fee' => array('type' => 'boolean', 'default' => \false, 'description' => \__('Explicitly waive the cancellation penalty.', 'amelia-stay')), 'expected_penalty_cents' => array('type' => 'integer', 'minimum' => 0, 'description' => \__('Optional previewed penalty_amount_cents for stale-settlement protection.', 'amelia-stay')), 'expected_refund_cents' => array('type' => 'integer', 'minimum' => 0, 'description' => \__('Optional previewed refund_amount_cents for stale-settlement protection.', 'amelia-stay')), 'expected_amount_due_cents' => array('type' => 'integer', 'minimum' => 0, 'description' => \__('Optional previewed amount_due_cents for stale-settlement protection.', 'amelia-stay'))), array('booking_id'));
    }
    /**
     * Execute the ability with normalized input.
     *
     * @param array<string, mixed> $input Normalized input.
     *
     * @return mixed
     */
    protected function handle(array $input)
    {
        $input = AbilityInputReader::apply_defaults($input, array('waive_fee' => \false));
        $booking_id = AbilityInputReader::require_positive_int($input, 'booking_id');
        if ($booking_id instanceof WP_Error) {
            return $booking_id;
        }
        $property_id = AbilityInputReader::optional_positive_int($input, 'property_id');
        if ($property_id instanceof WP_Error) {
            return $property_id;
        }
        $expected = BookingAbilitySerializer::parse_settlement_expectation($input);
        if ($expected instanceof WP_Error) {
            return $expected;
        }
        $scoped = BookingAbilitySerializer::load_scoped_booking($this->bookings, $booking_id, null, $property_id);
        $result = $this->cancellation->cancel($booking_id, $scoped->property_id, AbilityInputReader::optional_string($input, 'reason'), (bool) $input['waive_fee'], \get_current_user_id(), $expected);
        return array('booking' => BookingAbilitySerializer::booking_detail($result->booking), 'settlement' => BookingAbilitySerializer::settlement_detail($result->settlement, $result->booking->financials->get_currency()));
    }
}
