<?php

/**
 * Ability: `ameliastay/preview-booking-settlement`.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Abilities\Booking;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\DTO\SettlementAction;
use AmeliaStay\Application\Booking\Service\BookingSettlementPreviewService;
use AmeliaStay\Domain\Booking\Repository\BookingRepositoryInterface;
use AmeliaStay\Infrastructure\WP\Abilities\AbilityCategoryRegistrar;
use AmeliaStay\Infrastructure\WP\Abilities\Booking\Support\BookingAbilitySerializer;
use AmeliaStay\Infrastructure\WP\Abilities\Support\AbilityErrorMapper;
use AmeliaStay\Infrastructure\WP\Abilities\Support\AbilityInputReader;
use AmeliaStay\Infrastructure\WP\Abilities\Support\AbstractAbility;
use AmeliaStay\Infrastructure\WP\Access\Capabilities;
use AmeliaStayVendor\Psr\Log\LoggerInterface;
use WP_Error;
/**
 * Previews cancellation or no-show penalties, refunds, and retained amounts without mutating state.
 */
final class PreviewBookingSettlementAbility extends AbstractAbility
{
    /**
     * @var BookingRepositoryInterface
     * @readonly
     */
    private BookingRepositoryInterface $bookings;
    /**
     * @var BookingSettlementPreviewService
     * @readonly
     */
    private BookingSettlementPreviewService $preview;
    /**
     * Constructor.
     *
     * @param BookingRepositoryInterface      $bookings Bookings repository.
     * @param BookingSettlementPreviewService $preview  Shared settlement preview service.
     * @param LoggerInterface|null            $logger   Optional logger.
     */
    public function __construct(BookingRepositoryInterface $bookings, BookingSettlementPreviewService $preview, ?LoggerInterface $logger = null)
    {
        $this->bookings = $bookings;
        $this->preview = $preview;
        parent::__construct($logger);
    }
    /**
     * {@inheritDoc}
     */
    public function id(): string
    {
        return 'ameliastay/preview-booking-settlement';
    }
    /**
     * {@inheritDoc}
     */
    protected function label(): string
    {
        return \__('Preview Booking Settlement', 'amelia-stay');
    }
    /**
     * {@inheritDoc}
     */
    protected function description(): string
    {
        return \__('Calculates the exact cancellation or no-show penalty, refund, and amount due from the booking policy snapshot without changing booking status.', 'amelia-stay');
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
        return array('readonly' => \true, 'destructive' => \false, 'idempotent' => \true);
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
        return self::object_input_schema(array('booking_id' => array('type' => 'integer', 'minimum' => 1, 'description' => \__('Booking primary key ID.', 'amelia-stay')), 'property_id' => array('type' => 'integer', 'minimum' => 1, 'description' => \__('Optional property ID scope guard.', 'amelia-stay')), 'action' => array('type' => 'string', 'enum' => array('cancel', 'no_show'), 'default' => 'cancel', 'description' => \__('Settlement scenario to preview: cancel or no_show.', 'amelia-stay')), 'waive_fee' => array('type' => 'boolean', 'default' => \false, 'description' => \__('Whether to preview with an explicit administrator fee waiver.', 'amelia-stay'))), array('booking_id'));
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
        $input = AbilityInputReader::apply_defaults($input, array('action' => 'cancel', 'waive_fee' => \false));
        $booking_id = AbilityInputReader::require_positive_int($input, 'booking_id');
        if ($booking_id instanceof WP_Error) {
            return $booking_id;
        }
        $property_id = AbilityInputReader::optional_positive_int($input, 'property_id');
        if ($property_id instanceof WP_Error) {
            return $property_id;
        }
        $action_raw = AbilityInputReader::optional_string($input, 'action') ?? 'cancel';
        if ('cancel' !== $action_raw && 'no_show' !== $action_raw) {
            return AbilityErrorMapper::invalid_field('action', \__('Action must be "cancel" or "no_show".', 'amelia-stay'));
        }
        $booking = BookingAbilitySerializer::load_scoped_booking($this->bookings, $booking_id, null, $property_id);
        $action = 'no_show' === $action_raw ? SettlementAction::NoShow() : SettlementAction::Cancel();
        $waive_fee = (bool) $input['waive_fee'];
        $settlement = $this->preview->preview($booking_id, $booking->property_id, $action, $waive_fee);
        return array('booking_id' => $booking_id, 'booking_number' => $booking->booking_number, 'property_id' => $booking->property_id, 'action' => $action_raw, 'waive_fee' => $waive_fee, 'settlement' => BookingAbilitySerializer::settlement_detail($settlement, $booking->financials->get_currency()));
    }
}
