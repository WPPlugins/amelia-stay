<?php

/**
 * Booking request fields registered by the modules accepted on the current blog.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest\Booking\Request;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\BookingException;
use AmeliaStay\Infrastructure\Container\ContainerFactory;
use AmeliaStay\Infrastructure\Module\BookingRequestFieldProviderInterface;
use WP_REST_Request;
/**
 * The guest endpoints and the staff endpoints read the same registry. A body field (JSON or form)
 * that neither the endpoint nor a module knows is refused, so nothing a guest or a staff member sent
 * is lost without a word (a misspelled name, or a form opened before the plugins of the site changed).
 * The URL query is shared with WordPress and other plugins (`_locale`, `lang`), so an unknown name
 * there is not looked at; any other name is refused, so a typing mistake is not saved as success.
 */
final class BookingRequestFields
{
    /**
     * Registered fields of one route by name, in module order.
     *
     * @param string $route Route, one of the BookingRequestField constants.
     * @return array<string, BookingRequestField>
     */
    private static function for_route(string $route): array
    {
        $fields = array();
        foreach (self::registered() as $field) {
            if (isset($field->schemas[$route])) {
                $fields[$field->name] ??= $field;
            }
        }
        return $fields;
    }
    /**
     * Fields of all routes, in module order.
     *
     * @return list<BookingRequestField>
     */
    private static function registered(): array
    {
        $fields = array();
        foreach (ContainerFactory::get_module_registry()->all() as $module) {
            if ($module instanceof BookingRequestFieldProviderInterface) {
                \array_push($fields, ...$module->booking_request_fields());
            }
        }
        return $fields;
    }
    /**
     * Argument schemas the modules add to a route.
     *
     * @param string $route Route.
     * @return array<string, array<string, mixed>>
     */
    public static function args(string $route): array
    {
        return \array_map(static fn(\AmeliaStay\Infrastructure\WP\Rest\Booking\Request\BookingRequestField $field): array => $field->schemas[$route], self::for_route($route));
    }
    /**
     * Read the registered fields; a filled field nobody knows is refused.
     *
     * @param WP_REST_Request $request Sanitized request.
     * @param string          $route   Route being served.
     * @param string[]        $own     Fields the endpoint itself reads.
     * @throws BookingException When the request carries an unknown field.
     */
    public static function read(WP_REST_Request $request, string $route, array $own): \AmeliaStay\Infrastructure\WP\Rest\Booking\Request\BookingRequestInputs
    {
        $fields = self::for_route($route);
        self::refuse_unknown($request, \array_merge($own, \array_map('strval', \array_keys($fields))));
        $inputs = new \AmeliaStay\Infrastructure\WP\Rest\Booking\Request\BookingRequestInputs();
        foreach ($fields as $name => $field) {
            $field->read($request->get_param($name), $inputs, $route);
        }
        return $inputs;
    }
    /**
     * Refuse a filled field that is not one of the known ones.
     *
     * @param WP_REST_Request $request Request.
     * @param string[]        $known   Fields the endpoint reads.
     * @throws BookingException When the request carries an unknown field.
     */
    public static function refuse_unknown(WP_REST_Request $request, array $known): void
    {
        foreach (self::sent_fields($request) as $name) {
            if (!\in_array($name, $known, \true)) {
                $exception = BookingException::unsupported_field(\sanitize_key($name));
                throw $exception;
            }
        }
    }
    /**
     * Names of the filled fields the sender meant for this endpoint, from every part of the request.
     *
     * @param WP_REST_Request $request Request.
     * @return list<string>
     */
    private static function sent_fields(WP_REST_Request $request): array
    {
        $query = \array_keys(\array_filter($request->get_query_params(), array(self::class, 'is_filled')));
        $names = \array_map(static fn(\AmeliaStay\Infrastructure\WP\Rest\Booking\Request\BookingRequestField $field): string => $field->name, self::registered());
        return \array_merge(self::body_fields($request), \array_values(\array_intersect($names, \array_map('strval', $query))));
    }
    /**
     * Names of the filled fields of the body, JSON or form.
     *
     * @param WP_REST_Request $request Request.
     * @return list<string>
     */
    private static function body_fields(WP_REST_Request $request): array
    {
        $json = $request->get_json_params();
        $names = \array_keys(\array_filter(\is_array($json) ? $json : array(), array(self::class, 'is_filled')));
        foreach (\array_keys(\array_filter($request->get_body_params(), array(self::class, 'is_filled'))) as $name) {
            // A form post may carry WordPress's own `_wpnonce` and `_method`.
            if (strncmp((string) $name, '_', strlen('_')) !== 0) {
                $names[] = $name;
            }
        }
        return \array_map('strval', $names);
    }
    /**
     * Values the confirm fingerprint has besides the endpoint's own arguments.
     *
     * A registered field gives its own form of the value. Any other filled field of the body counts as
     * it was sent: a confirm made while a module was there still finds its committed answer after the
     * module left, because the booking form sends the values in the form the module gives them.
     *
     * @param WP_REST_Request $request Sanitized request.
     * @param string[]        $known   Arguments of the endpoint.
     * @return array<string|int, mixed>
     */
    public static function fingerprint(WP_REST_Request $request, array $known): array
    {
        $sent = array();
        foreach (\array_diff(self::body_fields($request), $known) as $name) {
            $sent[$name] = $request->get_param($name);
        }
        $values = self::plain($sent);
        foreach (self::for_route(\AmeliaStay\Infrastructure\WP\Rest\Booking\Request\BookingRequestField::ROUTE_CONFIRM) as $name => $field) {
            $values[$name] = $field->canonical($request->get_param($name));
        }
        return $values;
    }
    /**
     * Sent values with sanitized names and texts; WordPress sanitizes registered arguments only.
     *
     * @param array<string|int, mixed> $values Raw values.
     * @return array<string|int, mixed>
     */
    private static function plain(array $values): array
    {
        $plain = array();
        foreach ($values as $name => $value) {
            if (\is_array($value)) {
                $value = self::plain($value);
            }
            $plain[\sanitize_text_field((string) $name)] = \is_string($value) ? \sanitize_text_field($value) : $value;
        }
        return $plain;
    }
    /**
     * Whether a field asks for something; an empty list or text does not.
     *
     * @param mixed $value Raw value.
     */
    public static function is_filled($value): bool
    {
        return \is_string($value) ? '' !== \trim($value) : null !== $value && array() !== $value;
    }
}
