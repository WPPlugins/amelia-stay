<?php

/**
 * Base REST controller for Amelia Stay.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Rest;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\DomainException;
use AmeliaStay\Infrastructure\Logger\ChannelLoggerInterface;
use AmeliaStay\Infrastructure\WP\Access\Capabilities;
use AmeliaStay\Infrastructure\WP\Error\DomainExceptionConverter;
use AmeliaStay\Infrastructure\WP\Error\DomainExceptionMapper;
use AmeliaStay\Infrastructure\WP\Rest\Middleware\OncePerRequest;
use AmeliaStay\Infrastructure\WP\Rest\Middleware\RateLimiterInterface;
use Throwable;
use WP_Error;
use WP_REST_Controller;
use WP_REST_Request;
use WP_REST_Response;
/**
 * Provides shared response formatting, permission checks, and schema
 * helpers for every Amelia Stay REST endpoint.
 *
 * Concrete controllers set {@see $rest_base} and register their routes.
 */
abstract class AbstractController extends WP_REST_Controller
{
    /** Resource path used by grouped routes. */
    protected const REST_BASE = '';
    /**
     * Explicit route group for authenticated/admin endpoints.
     */
    protected const ROUTE_GROUP_ADMIN = 'admin';
    /**
     * Explicit route group for public endpoints.
     */
    protected const ROUTE_GROUP_PUBLIC = 'public';
    /**
     * Core's English message for a route that does not exist, sent with `rest_no_route` and 404.
     *
     * Untranslated: translating it would need core's text domain, and admin screens
     * show their own text for a failed request.
     */
    protected const NO_ROUTE_MESSAGE = 'No route was found matching the URL and request method.';
    /**
     * Register REST routes for the concrete controller.
     *
     * Uses the same metadata definitions as the lazy registrar while retaining
     * direct registration for existing callers and controller tests.
     */
    public function register_routes(): void
    {
        static::register_route_definitions(new \AmeliaStay\Infrastructure\WP\Rest\RouteDefinition(static::REST_BASE, fn(): self => $this));
    }
    /**
     * Register metadata without constructing the controller or its dependencies.
     *
     * @param RouteDefinition $routes Route metadata and deferred callbacks.
     * @throws \LogicException When a controller does not define its routes.
     */
    public static function register_route_definitions(\AmeliaStay\Infrastructure\WP\Rest\RouteDefinition $routes): void
    {
        unset($routes);
        throw new \LogicException(sprintf('%s must implement register_route_definitions().', static::class));
    }
    /** Return the resource path without constructing a controller. */
    public static function route_base(): string
    {
        return static::REST_BASE;
    }
    /**
     * REST namespace shared by all Amelia Stay endpoints.
     *
     * @var string
     */
    protected $namespace = '';
    /**
     * Rate limiter instance (optional, injected for public endpoints).
     *
     * @var RateLimiterInterface|null
     */
    protected ?RateLimiterInterface $rate_limiter = null;
    /**
     * Logger instance (optional).
     *
     * @var ChannelLoggerInterface|null
     */
    protected ?ChannelLoggerInterface $logger = null;
    /**
     * Source of the shared logger for unexpected errors in controllers built without one.
     *
     * @var (\Closure():ChannelLoggerInterface)|null
     */
    private ?\Closure $logger_source = null;
    /**
     * Constructor.
     *
     * @param RateLimiterInterface|null   $rate_limiter Optional rate limiter.
     * @param ChannelLoggerInterface|null $logger       Optional logger.
     */
    public function __construct(?RateLimiterInterface $rate_limiter = null, ?ChannelLoggerInterface $logger = null)
    {
        if ('' !== static::REST_BASE) {
            $this->rest_base = static::REST_BASE;
        }
        $this->namespace = \defined('AMELIA_STAY_REST_NAMESPACE') ? \AMELIA_STAY_REST_NAMESPACE : 'ameliastay/v1';
        $this->rate_limiter = $rate_limiter;
        $this->logger = $logger;
    }
    /**
     * Tell a controller built without a logger where to get the shared one for unexpected errors.
     *
     * Most bindings pass no logger, so an unexpected error answered 500 and left no trace. The
     * source is only called for such an error: a normal request builds no logger, and expected
     * domain errors (validation, conflicts) are still logged only by controllers given a logger.
     *
     * @param \Closure $source Returns the shared plugin logger (ChannelLoggerInterface).
     */
    public function ensure_logger(\Closure $source): void
    {
        $this->logger_source = $source;
    }
    // -------------------------------------------------------------------------
    // Response Envelope
    // -------------------------------------------------------------------------
    /**
     * Return a success envelope.
     *
     * @param mixed                                        $data     Response payload.
     * @param int                                          $status   HTTP status code.
     * @param list<array{code:string,message:string}>|null $warnings Non-fatal notices; omitted when null or empty.
     *
     * @return WP_REST_Response
     */
    protected function success($data = null, int $status = 200, ?array $warnings = null): WP_REST_Response
    {
        $body = array('success' => \true, 'data' => $data, 'errors' => array());
        if (null !== $warnings && array() !== $warnings) {
            $body['warnings'] = $warnings;
        }
        return new WP_REST_Response($body, $status);
    }
    /**
     * Return an error envelope.
     *
     * @param string                         $code Machine-readable error code.
     * @param string                         $message Human-readable summary.
     * @param int                            $status HTTP status code.
     * @param array<int,array<string,mixed>> $errors Optional field-level errors.
     * @param array<string,mixed>            $data Optional structured error data.
     *
     * @return WP_REST_Response
     */
    protected function error(string $code, string $message, int $status = 400, array $errors = array(), array $data = array()): WP_REST_Response
    {
        return new WP_REST_Response(array('success' => \false, 'data' => null, 'errors' => array_merge(array(array_filter(array('code' => $code, 'message' => $message, 'data' => $data), static function ($value): bool {
            return array() !== $value;
        })), $errors)), $status);
    }
    /**
     * Convert a WP_Error into the standard error envelope.
     *
     * @param WP_Error $wp_error WordPress error object.
     * @param int      $status   HTTP status code.
     *
     * @return WP_REST_Response
     */
    protected function wp_error_response(WP_Error $wp_error, int $status = 400): WP_REST_Response
    {
        $errors = array();
        foreach ($wp_error->get_error_codes() as $code) {
            $errors[] = array('code' => $code, 'message' => $wp_error->get_error_message($code));
        }
        return new WP_REST_Response(array('success' => \false, 'data' => null, 'errors' => $errors), $status);
    }
    /**
     * Execute REST callback with standardized exception handling.
     *
     * @param callable $callback Callback returning response payload.
     * @param string   $channel  Logger channel.
     */
    protected function execute_with_error_handling(callable $callback, string $channel = 'rest'): WP_REST_Response
    {
        try {
            $result = $callback();
            return $result instanceof WP_REST_Response ? $result : $this->success($result);
        } catch (DomainException $exception) {
            $this->log_domain_exception($exception, $channel);
            return $this->domain_exception_response($exception);
        } catch (Throwable $exception) {
            $this->log_unexpected_exception($exception, $channel);
            return $this->error('ameliastay_internal_error', \__('An unexpected error occurred.', 'amelia-stay'), 500);
        }
    }
    /**
     * Convert a domain exception into the standard REST envelope.
     *
     * @param DomainException $exception Domain exception.
     */
    protected function domain_exception_response(DomainException $exception): WP_REST_Response
    {
        $error_item = DomainExceptionConverter::to_rest_error_item($exception);
        $status = DomainExceptionMapper::to_status($exception);
        return $this->error((string) $error_item['code'], (string) $error_item['message'], $status, array(), isset($error_item['data']) && \is_array($error_item['data']) ? $error_item['data'] : array());
    }
    /**
     * Convert a domain exception into WP_Error for non-REST boundaries.
     *
     * @param DomainException $exception Domain exception.
     */
    protected function domain_exception_to_wp_error(DomainException $exception): WP_Error
    {
        return DomainExceptionConverter::to_wp_error($exception);
    }
    /**
     * Log a caught domain exception at ERROR level.
     *
     * @param DomainException $exception Domain exception.
     * @param string          $channel   Logger channel.
     */
    private function log_domain_exception(DomainException $exception, string $channel): void
    {
        ($nullsafeVariable1 = $this->logger) ? $nullsafeVariable1->channel($channel)->error($exception->getMessage(), array('exception_class' => get_class($exception), 'trace' => $exception->getTraceAsString(), 'status' => DomainExceptionMapper::to_status($exception), 'error_code' => DomainExceptionMapper::to_error_code($exception), 'data' => DomainExceptionMapper::to_data($exception))) : null;
    }
    /**
     * Log a caught unexpected exception at CRITICAL level.
     *
     * @param Throwable $exception Unexpected exception.
     * @param string    $channel   Logger channel.
     */
    protected function log_unexpected_exception(Throwable $exception, string $channel): void
    {
        $logger = $this->logger ?? (($nullsafeVariable2 = $this->logger_source) ? $nullsafeVariable2->__invoke() : null);
        ($nullsafeVariable3 = $logger) ? $nullsafeVariable3->channel($channel)->critical($exception->getMessage(), array('exception_class' => get_class($exception), 'trace' => $exception->getTraceAsString())) : null;
    }
    // -------------------------------------------------------------------------
    // Property ID Scoping
    // -------------------------------------------------------------------------
    /**
     * Extract and validate property_id from the request.
     *
     * @param WP_REST_Request $request REST request.
     *
     * @return int Property ID (0 when absent or invalid).
     */
    protected function get_property_id(WP_REST_Request $request): int
    {
        return \absint($request->get_param('property_id'));
    }
    // -------------------------------------------------------------------------
    // Permission Helpers
    // -------------------------------------------------------------------------
    /**
     * Admin permission check: user must hold the given capability.
     *
     * @param string               $capability WordPress capability slug.
     * @param WP_REST_Request|null $request    Request used for nonce verification.
     *
     * @return true|WP_Error
     */
    protected function check_admin_permission(string $capability = '', ?WP_REST_Request $request = null)
    {
        if ('' === $capability) {
            $capability = Capabilities::MANAGE_SETTINGS;
        }
        if (!\is_user_logged_in()) {
            return new WP_Error('ameliastay_unauthenticated', \__('Authentication is required.', 'amelia-stay'), array('status' => 401));
        }
        if (!\current_user_can($capability)) {
            return new WP_Error('ameliastay_forbidden', \__('You do not have permission to perform this action.', 'amelia-stay'), array('status' => 403));
        }
        $nonce_check = \AmeliaStay\Infrastructure\WP\Rest\RestNonceVerifier::verify($request);
        if (\true !== $nonce_check) {
            return $nonce_check;
        }
        return \true;
    }
    /**
     * Public permission check: always allows access.
     *
     * @return true|WP_Error
     */
    protected function check_public_permission()
    {
        return \true;
    }
    /**
     * Public permission check with rate limiting.
     *
     * Delegates to the injected RateLimiter.
     *
     * @param string $endpoint_key Unique key for the endpoint being limited.
     *
     * @return true|WP_Error
     */
    protected function check_public_rate_limited(string $endpoint_key = 'default')
    {
        if (null === $this->rate_limiter) {
            return new WP_Error('ameliastay_rate_limiter_unavailable', \__('Rate limiter is unavailable.', 'amelia-stay'), array('status' => 503));
        }
        return $this->rate_limiter->check_request($endpoint_key);
    }
    // -------------------------------------------------------------------------
    // Route Grouping Helpers
    // -------------------------------------------------------------------------
    /**
     * Register an explicitly grouped admin route.
     *
     * If no permission callback is supplied, this defaults to
     * {@see check_admin_permission()} using the provided capability.
     *
     * @param string $route_suffix REST path after /admin/{rest_base}.
     * @param array  $endpoint     Single endpoint definition.
     * @param string $capability   Optional capability for default permission check.
     */
    protected function register_admin_route(string $route_suffix, array $endpoint, string $capability = ''): void
    {
        if (!isset($endpoint['permission_callback'])) {
            $endpoint['permission_callback'] = function (?WP_REST_Request $request = null) use ($capability) {
                return $this->check_admin_permission($capability, $request);
            };
        }
        $this->register_grouped_route(self::ROUTE_GROUP_ADMIN, $route_suffix, $endpoint);
    }
    /**
     * Register multiple HTTP methods on the same admin route path.
     *
     * @param string                           $route_suffix REST path after /admin/{rest_base}.
     * @param array<int, array<string, mixed>> $endpoints Endpoint definitions.
     * @param string                           $capability   Capability for default permission checks.
     */
    protected function register_admin_routes(string $route_suffix, array $endpoints, string $capability = ''): void
    {
        foreach ($endpoints as $index => $endpoint) {
            if (!isset($endpoint['permission_callback'])) {
                $endpoints[$index]['permission_callback'] = function (?WP_REST_Request $request = null) use ($capability) {
                    return $this->check_admin_permission($capability, $request);
                };
            }
        }
        \register_rest_route($this->namespace, $this->build_grouped_route(self::ROUTE_GROUP_ADMIN, $route_suffix), $endpoints);
    }
    /**
     * Register an explicitly grouped public route.
     *
     * If no permission callback is supplied, this defaults to either
     * {@see check_public_permission()} or rate-limited access depending on
     * the provided options.
     *
     * @param string $route_suffix REST path after /public/{rest_base}.
     * @param array  $endpoint     Single endpoint definition.
     * @param bool   $rate_limited Whether to apply rate limiting.
     * @param string $endpoint_key Rate-limit endpoint key.
     */
    protected function register_public_route(string $route_suffix, array $endpoint, bool $rate_limited = \false, string $endpoint_key = 'default'): void
    {
        $permission_callback = $endpoint['permission_callback'] ?? null;
        $once = new OncePerRequest();
        $endpoint['permission_callback'] = function (...$args) use ($rate_limited, $endpoint_key, $permission_callback, $once) {
            if ($rate_limited) {
                // One HTTP request counts once, although WordPress asks this callback again for the Allow header.
                $rate_limit_result = $once->decide($args[0] ?? null, fn() => $this->check_public_rate_limited($endpoint_key));
                if (\true !== $rate_limit_result) {
                    return $rate_limit_result;
                }
            }
            if (\is_callable($permission_callback)) {
                return \call_user_func_array($permission_callback, $args);
            }
            return $this->check_public_permission();
        };
        $this->register_grouped_route(self::ROUTE_GROUP_PUBLIC, $route_suffix, $endpoint);
    }
    /**
     * Build and register a grouped route.
     *
     * @param string $group        Route group (admin|public).
     * @param string $route_suffix REST path after /{group}/{rest_base}.
     * @param array  $endpoint     Single endpoint definition.
     */
    private function register_grouped_route(string $group, string $route_suffix, array $endpoint): void
    {
        \register_rest_route($this->namespace, $this->build_grouped_route($group, $route_suffix), array($endpoint));
    }
    /**
     * Build grouped route path with normalized slash handling.
     *
     * @param string $group        Route group (admin|public).
     * @param string $route_suffix REST path after /{group}/{rest_base}.
     *
     * @return string
     */
    protected function build_grouped_route(string $group, string $route_suffix): string
    {
        $route_suffix = \ltrim($route_suffix, '/');
        // A controller without a resource path (such as payment-config) puts its whole path in the suffix.
        $route = '' === $this->rest_base ? "/{$group}" : "/{$group}/{$this->rest_base}";
        if ('' !== $route_suffix) {
            $route .= "/{$route_suffix}";
        }
        return $route;
    }
    // -------------------------------------------------------------------------
    // Schema Helpers
    // -------------------------------------------------------------------------
    /**
     * Parameter schema for a resource ID in the URL path.
     *
     * @return array<string,mixed>
     */
    protected static function id_param_schema(): array
    {
        return array('description' => \__('Unique identifier for the resource.', 'amelia-stay'), 'type' => 'integer', 'minimum' => 1, 'required' => \true, 'sanitize_callback' => 'absint', 'validate_callback' => array(\AmeliaStay\Infrastructure\WP\Rest\RequestValidation::class, 'positive_int'));
    }
    /**
     * Parameter schema for property_id.
     *
     * @param bool $required Whether property_id is required.
     *
     * @return array<string,mixed>
     */
    public static function property_id_param_schema(bool $required = \false): array
    {
        return array('description' => \__('Property ID to scope the request.', 'amelia-stay'), 'type' => 'integer', 'minimum' => 1, 'required' => $required, 'sanitize_callback' => 'absint', 'validate_callback' => array(\AmeliaStay\Infrastructure\WP\Rest\RequestValidation::class, 'positive_int'));
    }
    /**
     * Standard pagination parameter schemas.
     *
     * @return array<string,array<string,mixed>>
     */
    protected static function pagination_params_schema(): array
    {
        return array('page' => array('description' => \__('Current page of the collection.', 'amelia-stay'), 'type' => 'integer', 'default' => 1, 'minimum' => 1, 'sanitize_callback' => 'absint', 'validate_callback' => array(\AmeliaStay\Infrastructure\WP\Rest\RequestValidation::class, 'positive_int')), 'per_page' => array('description' => \__('Maximum number of items per page.', 'amelia-stay'), 'type' => 'integer', 'default' => 20, 'minimum' => 1, 'maximum' => 100, 'sanitize_callback' => 'absint', 'validate_callback' => array(\AmeliaStay\Infrastructure\WP\Rest\RequestValidation::class, 'positive_int')));
    }
}
