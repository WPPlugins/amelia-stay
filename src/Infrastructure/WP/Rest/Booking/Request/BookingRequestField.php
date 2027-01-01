<?php

/**
 * One booking request field owned by a module.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest\Booking\Request;

defined( 'ABSPATH' ) || exit;

use Closure;
/** Argument schema, parsing and confirm fingerprint of the field are registered together. */
final class BookingRequestField
{
    /**
     * @var string
     * @readonly
     */
    public string $name;
    /**
     * @var array<string, array<string, mixed>>
     * @readonly
     */
    public array $schemas;
    /**
     * @var Closure
     * @readonly
     */
    private Closure $reader;
    /**
     * @var Closure|null
     * @readonly
     */
    private ?Closure $canonical = null;
    public const ROUTE_INITIATE = 'initiate';
    public const ROUTE_CONFIRM = 'confirm';
    /** Staff price preview and staff booking creation. */
    public const ROUTE_STAFF = 'staff';
    /**
     * Constructor.
     *
     * @param string                              $name      Request parameter.
     * @param array<string, array<string, mixed>> $schemas   Argument schema by route; the field is unsupported on other routes.
     * @param Closure                             $reader    Reads the sanitized value, null when absent: `fn( mixed, BookingRequestInputs, string ): void`.
     * @param Closure|null                        $canonical Form of the value in the confirm fingerprint: `fn( mixed ): mixed`; null keeps the value.
     */
    public function __construct(string $name, array $schemas, Closure $reader, ?Closure $canonical = null)
    {
        $this->name = $name;
        $this->schemas = $schemas;
        $this->reader = $reader;
        $this->canonical = $canonical;
    }
    /**
     * Read the field into the inputs of the request.
     *
     * @param mixed                $value  Sanitized value, null when absent.
     * @param BookingRequestInputs $inputs Inputs being filled.
     * @param string               $route  Route being served.
     */
    public function read($value, \AmeliaStay\Infrastructure\WP\Rest\Booking\Request\BookingRequestInputs $inputs, string $route): void
    {
        ($this->reader)($value, $inputs, $route);
    }
    /**
     * Value for the confirm fingerprint; null leaves the field out.
     *
     * @param mixed $value Sanitized value, null when absent.
     * @return mixed
     */
    public function canonical($value)
    {
        return null === $this->canonical ? $value : ($this->canonical)($value);
    }
}
