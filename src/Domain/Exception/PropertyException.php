<?php

/**
 * Property domain exception.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Exception;

defined( 'ABSPATH' ) || exit;

use Throwable;
/**
 * Thrown for property validation, conflicts, and not-found cases.
 */
final class PropertyException extends \AmeliaStay\Domain\Exception\DomainException
{
    /**
     * Constructor.
     *
     * @param string               $message  Error message.
     * @param string               $code     Machine-readable code.
     * @param int                  $status   HTTP status.
     * @param array<string, mixed> $data     Structured data.
     * @param Throwable|null       $previous Previous exception.
     */
    public function __construct(string $message = 'Property operation failed.', string $code = 'ameliastay_property_invalid_field', int $status = 422, array $data = array(), ?Throwable $previous = null)
    {
        parent::__construct($message, $code, $status, $data, 0, $previous);
    }
}
