<?php

/**
 * Configuration domain exception.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Exception;

defined( 'ABSPATH' ) || exit;

use Throwable;
/**
 * Thrown when required configuration is missing or invalid.
 */
final class ConfigurationException extends \AmeliaStay\Domain\Exception\DomainException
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
    public function __construct(string $message = 'Configuration error.', string $code = 'ameliastay_configuration_error', int $status = 500, array $data = array(), ?Throwable $previous = null)
    {
        parent::__construct($message, $code, $status, $data, 0, $previous);
    }
}
