<?php

/**
 * Reads and checks the manual setup form's fields.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\AiSetup\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\DomainException;
/**
 * One field at a time, by its form path (`property.name`, `room_types.0.price`): the value as the
 * builder needs it, or '' / 0 with the error recorded on that path. Text limits are the plugin's
 * columns, or the platform's when shorter.
 */
final class ManualSetupFieldReader
{
    /**
     * Text fields and their maximum length (the plugin's columns, or the platform's when shorter).
     * A room type's fields are listed without their position (`room_types.name`).
     *
     * @var array<string,int>
     */
    private const TEXT_LIMITS = array('property.name' => 200, 'property.address' => 255, 'property.city' => 100, 'room_types.name' => 120, 'tax.name' => 120);
    /**
     * The optional address where booking notifications go; blank means the site's admin email.
     *
     * @param array<string,mixed>  $input  Section.
     * @param string               $path   Form path.
     * @param array<string,string> $errors Field errors, by path.
     */
    public static function email(array $input, string $path, array &$errors): string
    {
        $value = self::raw($input, $path);
        $value = is_string($value) ? trim($value) : '';
        if ('' !== $value && (strlen($value) > 254 || \false === filter_var($value, \FILTER_VALIDATE_EMAIL))) {
            $errors[$path] = \__('Enter a valid email address.', 'amelia-stay');
            return '';
        }
        return $value;
    }
    /**
     * A required text field, trimmed and length-checked.
     *
     * @param array<string,mixed>  $input  Section.
     * @param string               $path   Form path.
     * @param array<string,string> $errors Field errors, by path.
     */
    public static function text(array $input, string $path, array &$errors): string
    {
        $value = self::required($input, $path, $errors);
        $limit = self::TEXT_LIMITS[(string) preg_replace('/\.\d+\./', '.', $path)];
        if (mb_strlen($value, 'UTF-8') > $limit) {
            /* translators: %d: maximum number of characters */
            $errors[$path] = sprintf(\__('Use at most %d characters.', 'amelia-stay'), $limit);
        }
        return $value;
    }
    /**
     * An optional text field: blank is '', else trimmed and length-checked like a required one.
     *
     * @param array<string,mixed>  $input  Section.
     * @param string               $path   Form path.
     * @param array<string,string> $errors Field errors, by path.
     */
    public static function optional_text(array $input, string $path, array &$errors): string
    {
        $value = self::raw($input, $path);
        if (null === $value || is_string($value) && '' === trim($value)) {
            return '';
        }
        if (!is_string($value)) {
            $errors[$path] = \__('This value is not valid.', 'amelia-stay');
            return '';
        }
        return self::text($input, $path, $errors);
    }
    /**
     * A required field normalized by one of the plugin's validators (which throw when invalid).
     *
     * @param array<string,mixed>  $input   Section.
     * @param string               $path    Form path.
     * @param array<string,string> $errors  Field errors, by path.
     * @param callable             $parse   Validator returning the normalized value.
     * @param string               $message Message when the validator refuses the value.
     */
    public static function parsed(array $input, string $path, array &$errors, callable $parse, string $message): string
    {
        $value = self::required($input, $path, $errors);
        if ('' === $value) {
            return '';
        }
        try {
            return (string) $parse($value);
        } catch (DomainException $exception) {
            unset($exception);
            $errors[$path] = $message;
            return '';
        }
    }
    /**
     * A required string, trimmed; records the error and returns '' when missing.
     *
     * @param array<string,mixed>  $input  Section.
     * @param string               $path   Form path.
     * @param array<string,string> $errors Field errors, by path.
     */
    public static function required(array $input, string $path, array &$errors): string
    {
        $value = self::raw($input, $path);
        $value = is_string($value) ? trim($value) : '';
        if ('' === $value) {
            $errors[$path] = \__('This field is required.', 'amelia-stay');
        }
        return $value;
    }
    /**
     * A whole number from 1 to `$max`.
     *
     * @param array<string,mixed>  $input  Section.
     * @param string               $path   Form path.
     * @param int                  $max    Maximum.
     * @param array<string,string> $errors Field errors, by path.
     */
    public static function integer(array $input, string $path, int $max, array &$errors): int
    {
        // Ints, integral floats and digit strings pass; null, arrays, fractions and out-of-range fail.
        $int = filter_var(self::raw($input, $path), \FILTER_VALIDATE_INT, array('options' => array('min_range' => 1, 'max_range' => $max)));
        if (\false === $int) {
            /* translators: 1: minimum, 2: maximum */
            $errors[$path] = sprintf(\__('Enter a whole number from %1$d to %2$d.', 'amelia-stay'), 1, $max);
            return 0;
        }
        return (int) $int;
    }
    /**
     * The raw value at a form path: `property.name` reads `name` from the property section,
     * `room_types.0.name` from that room type.
     *
     * @param array<string,mixed> $input Section.
     * @param string              $path  Form path.
     * @return mixed
     */
    public static function raw(array $input, string $path)
    {
        return $input[substr((string) strrchr($path, '.'), 1)] ?? null;
    }
    /**
     * Whether no value of a section holds anything (nulls and blank strings only).
     *
     * @param array<mixed> $input Section.
     */
    public static function is_blank(array $input): bool
    {
        return '' === trim(implode('', array_map('strval', array_filter($input, 'is_scalar'))));
    }
    /**
     * A section with each given field set to its default when it is absent, null or blank.
     *
     * @param array<string,mixed>  $input    Section.
     * @param array<string,string> $defaults Default per field.
     *
     * @return array<string,mixed>
     */
    public static function with_defaults(array $input, array $defaults): array
    {
        foreach ($defaults as $key => $default) {
            $value = $input[$key] ?? null;
            if (null === $value || is_string($value) && '' === trim($value)) {
                $input[$key] = $default;
            }
        }
        return $input;
    }
}
