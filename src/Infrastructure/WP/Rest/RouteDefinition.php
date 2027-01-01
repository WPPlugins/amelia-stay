<?php

/**
 * Lightweight route registration context with request-local controller resolution.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Rest;

defined( 'ABSPATH' ) || exit;

use Closure;
/** Keeps metadata registration independent of application service construction. */
final class RouteDefinition extends \AmeliaStay\Infrastructure\WP\Rest\AbstractController
{
    /**
     * @var Closure
     */
    private Closure $factory;
    /**
     * Resolved controller, shared by all callbacks for this registration.
     *
     * @var AbstractController|null
     */
    private ?\AmeliaStay\Infrastructure\WP\Rest\AbstractController $resolved = null;
    /**
     * Constructor.
     *
     * @param string  $rest_base Resource path.
     * @param Closure $factory  Deferred controller factory.
     */
    public function __construct(string $rest_base, Closure $factory)
    {
        $this->factory = $factory;
        parent::__construct();
        $this->rest_base = $rest_base;
    }
    /** Resolve once, including when WordPress dispatches several internal requests. */
    private function resolve_controller(): \AmeliaStay\Infrastructure\WP\Rest\AbstractController
    {
        if (null === $this->resolved) {
            $this->resolved = ($this->factory)();
        }
        return $this->resolved;
    }
    /**
     * Build a callback without resolving its controller.
     *
     * @param string $method Controller method.
     */
    public function callback(string $method): Closure
    {
        return fn(...$args) => $this->resolve_controller()->{$method}(...$args);
    }
    /**
     * Defer a controller-scoped closure, including scoped action handlers.
     *
     * @param Closure $callback Callback receiving the controller before request arguments.
     */
    public function defer(Closure $callback): Closure
    {
        return fn(...$args) => $callback($this->resolve_controller(), ...$args);
    }
    /**
     * Resolve public middleware only when WordPress checks this endpoint.
     *
     * @param string $endpoint_key Rate-limit bucket.
     * @return true|\WP_Error
     */
    protected function check_public_rate_limited(string $endpoint_key = 'default')
    {
        return $this->resolve_controller()->check_public_rate_limited($endpoint_key);
    }
}
