<?php

/**
 * Pricing domain exception.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Exception;

defined( 'ABSPATH' ) || exit;

use Throwable;
/**
 * Thrown for pricing/rate-calculation failures.
 */
final class PricingException extends \AmeliaStay\Domain\Exception\DomainException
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
    public function __construct(string $message = 'Pricing operation failed.', string $code = 'ameliastay_pricing_error', int $status = 422, array $data = array(), ?Throwable $previous = null)
    {
        parent::__construct($message, $code, $status, $data, 0, $previous);
    }
}
