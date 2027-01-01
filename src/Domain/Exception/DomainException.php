<?php

/**
 * Base exception for Amelia Stay domain errors.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Exception;

defined( 'ABSPATH' ) || exit;

use RuntimeException;
use Throwable;
/**
 * Base typed domain exception.
 */
class DomainException extends RuntimeException
{
    /**
     * Machine-readable error code for API and WP_Error conversion.
     *
     * @var string
     */
    private string $error_code;
    /**
     * HTTP status mapped at infrastructure boundaries.
     *
     * @var int
     */
    private int $http_status;
    /**
     * Additional structured payload.
     *
     * @var array<string,mixed>
     */
    private array $data;
    /**
     * Constructor.
     *
     * @param string              $message Human-readable message.
     * @param string              $error_code Machine-readable code.
     * @param int                 $http_status HTTP status.
     * @param array<string,mixed> $data Extra payload.
     * @param int                 $code Native exception code.
     * @param Throwable|null      $previous Previous exception.
     */
    public function __construct(string $message, string $error_code = 'ameliastay_domain_error', int $http_status = 400, array $data = array(), int $code = 0, ?Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);
        $this->error_code = $error_code;
        $this->http_status = $http_status;
        $this->data = $data;
    }
    /**
     * Return machine-readable domain error code.
     */
    public function get_error_code(): string
    {
        return $this->error_code;
    }
    /**
     * Return mapped HTTP status.
     */
    public function get_http_status(): int
    {
        return $this->http_status;
    }
    /**
     * Return additional structured payload.
     *
     * @return array<string,mixed>
     */
    public function get_data(): array
    {
        return $this->data;
    }
}
