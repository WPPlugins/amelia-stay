<?php

/**
 * Payment domain exception.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Exception;

defined( 'ABSPATH' ) || exit;

use Throwable;
/**
 * Thrown for payment gateway and settlement failures.
 */
final class PaymentException extends \AmeliaStay\Domain\Exception\DomainException
{
    /**
     * The gateway refused the refund and made none, so a new attempt needs a new idempotency key.
     */
    public const REFUND_DECLINED = 'ameliastay_refund_gateway_declined';
    /**
     * Constructor.
     *
     * @param string              $message  Error message.
     * @param string              $code     Machine-readable code.
     * @param int                 $status   HTTP status.
     * @param array<string,mixed> $data     Structured data.
     * @param Throwable|null      $previous Previous exception.
     */
    public function __construct(string $message = 'Payment operation failed.', string $code = 'ameliastay_payment_error', int $status = 502, array $data = array(), ?Throwable $previous = null)
    {
        parent::__construct($message, $code, $status, $data, 0, $previous);
    }
    /**
     * Gateway statuses that reject the request outright, so no refund was made:
     * invalid request, authentication, payment required, forbidden, not found and
     * unprocessable.
     */
    private const REFUND_REFUSAL_STATUSES = array(400, 401, 402, 403, 404, 422);
    /**
     * Whether a gateway's error reply to a refund means it refused and made none.
     *
     * Only the statuses in REFUND_REFUSAL_STATUSES count. Any other status, other
     * 4xx codes such as 408, 409, 424 and 429 included, and no reply at all leave
     * it unknown whether the gateway made the refund.
     *
     * @param int $gateway_status Gateway HTTP status; 0 when there was no reply.
     */
    public static function is_refund_refusal(int $gateway_status): bool
    {
        return \in_array($gateway_status, self::REFUND_REFUSAL_STATUSES, \true);
    }
}
