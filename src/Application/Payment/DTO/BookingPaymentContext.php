<?php

/**
 * Frozen checkout inputs supplied to one registered payment initiator.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Payment\DTO;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\Command\BookingRequest;
use AmeliaStay\Application\Payment\Service\PaymentService;
use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Domain\Booking\ValueObject\BookingConfirmationToken;
use AmeliaStay\Domain\Payment\ValueObject\PaymentType;
use AmeliaStayVendor\Psr\Log\LoggerInterface;
/** A descriptor receives the same inputs previously passed to its gateway branch. */
final class BookingPaymentContext
{
    /**
     * @var Booking
     * @readonly
     */
    public Booking $booking;
    /**
     * @var BookingRequest
     * @readonly
     */
    public BookingRequest $request;
    /**
     * @var PaymentService
     * @readonly
     */
    public PaymentService $payments;
    /**
     * @var object
     * @readonly
     */
    public object $options;
    /**
     * @var BookingConfirmationToken|null
     * @readonly
     */
    public ?BookingConfirmationToken $confirmation_token;
    /**
     * @var string|null
     * @readonly
     */
    public ?string $return_page_url;
    /**
     * @var LoggerInterface|null
     * @readonly
     */
    public ?LoggerInterface $logger;
    /**
     * Amount due now in plugin hundredths.
     *
     * @var int
     * @readonly
     */
    public int $amount;
    /**
     * Immediate or deposit charge.
     *
     * @var PaymentType
     * @readonly
     */
    public PaymentType $type;
    /**
     * Constructor.
     *
     * @param Booking                       $booking Persisted booking.
     * @param BookingRequest                $request Guest checkout inputs.
     * @param PaymentService                $payments Payment service resolving the selected adapter.
     * @param object                        $options Enabled options of the selected gateway.
     * @param BookingConfirmationToken|null $confirmation_token Booking confirmation secret.
     * @param string|null                   $return_page_url Validated guest return page.
     * @param LoggerInterface|null          $logger Safe diagnostics.
     */
    public function __construct(Booking $booking, BookingRequest $request, PaymentService $payments, object $options, ?BookingConfirmationToken $confirmation_token, ?string $return_page_url, ?LoggerInterface $logger)
    {
        $this->booking = $booking;
        $this->request = $request;
        $this->payments = $payments;
        $this->options = $options;
        $this->confirmation_token = $confirmation_token;
        $this->return_page_url = $return_page_url;
        $this->logger = $logger;
        $this->amount = $booking->financials->get_deposit_amount_cents();
        $this->type = PaymentType::for_amounts($this->amount, $booking->financials->get_total_amount_cents());
    }
    /**
     * Typed options for the descriptor's existing gateway implementation.
     *
     * @template T of object
     * @param string $class_name Expected options class.
     * @phpstan-param class-string<T> $class_name
     * @return T
     * @throws \InvalidArgumentException When a descriptor supplies incompatible booking options.
     */
    public function options_for(string $class_name): object
    {
        if (!$this->options instanceof $class_name) {
            throw new \InvalidArgumentException('Unexpected booking payment options.');
        }
        return $this->options;
    }
}
