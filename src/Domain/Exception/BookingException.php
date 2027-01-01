<?php

/**
 * Booking domain exception.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Exception;

defined( 'ABSPATH' ) || exit;

use Throwable;
/**
 * Thrown for booking-specific validation/conflict issues.
 */
final class BookingException extends \AmeliaStay\Domain\Exception\DomainException
{
    /**
     * Constructor.
     *
     * @param string              $message  Error message.
     * @param string              $code     Machine-readable code.
     * @param int                 $status   HTTP status.
     * @param array<string,mixed> $data     Structured data.
     * @param Throwable|null      $previous Previous exception.
     */
    public function __construct(string $message = 'Booking operation failed.', string $code = 'ameliastay_booking_conflict', int $status = 409, array $data = array(), ?Throwable $previous = null)
    {
        parent::__construct($message, $code, $status, $data, 0, $previous);
    }
    /**
     * A request asks for something this site cannot price. It is refused before anything is
     * charged, never dropped, because the guest would pay another amount than the one they saw.
     *
     * @param string $field Request field.
     */
    public static function unsupported_field(string $field): self
    {
        return new self(\sprintf(
            /* translators: %s: request field name. */
            \__('This request contains a field that is not supported: %s.', 'amelia-stay'),
            $field
        ), 'ameliastay_unsupported_field', 400, array('field' => $field));
    }
    /**
     * The stay no longer costs what the guest accepted. Nothing is booked or charged; the form
     * quotes the stay again and shows the new price before the guest can confirm it.
     *
     * @param int $total_amount_cents Total the booking would have now.
     */
    public static function price_changed(int $total_amount_cents): self
    {
        return new self(\__('The price of this stay has changed. Check the new price before you book.', 'amelia-stay'), 'ameliastay_booking_price_changed', 409, array('total_amount_cents' => $total_amount_cents));
    }
}
