<?php

/**
 * Per-field validation errors in the settings REST envelope.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest;

defined( 'ABSPATH' ) || exit;

/**
 * One definition of the 422 shape shared by every settings form endpoint.
 *
 * The first field error is carried in `errors[0].data`; each further one becomes
 * its own item with the same `data` shape.
 */
final class FieldErrorEnvelope
{
    /**
     * Error code of every item in a field-error response.
     */
    public const CODE = 'ameliastay_settings_invalid_field';
    /**
     * Split collected field errors into the leading `data` and the appended items.
     *
     * @param list<array{field: string, message: string}> $errors Collected field errors.
     * @return array{0: array<string, string>, 1: list<array{code: string, message: string, data: array{field: string, message: string}}>}
     */
    public static function split(array $errors): array
    {
        $first = \array_shift($errors);
        $rest = \array_map(static function (array $field_error): array {
            return array('code' => self::CODE, 'message' => $field_error['message'], 'data' => $field_error);
        }, $errors);
        return array($first ?? array(), $rest);
    }
}
