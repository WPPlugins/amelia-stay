<?php

/**
 * Typed access to the fields of one gateway settings write.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Payment\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Reads sent fields and collects one error per field.
 *
 * A field that is missing or null was not sent and keeps its stored value.
 */
final class GatewaySettingsInput
{
    /**
     * @var array<string, mixed>
     */
    private array $input;
    /**
     * Collected field errors keyed by field.
     *
     * @var array<string, array{field: string, message: string}>
     */
    private array $errors = array();
    /**
     * Constructor.
     *
     * @param array<string, mixed> $input Request fields.
     */
    public function __construct(array $input)
    {
        $this->input = $input;
    }
    /**
     * A sent boolean; anything but a JSON boolean is rejected.
     *
     * @param string $field Request field.
     * @return bool|null Null when the field was not sent or is invalid.
     */
    public function boolean(string $field): ?bool
    {
        $value = $this->input[$field] ?? null;
        if (null === $value || \is_bool($value)) {
            return $value;
        }
        $this->reject($field, \__('Must be true or false.', 'amelia-stay'));
        return null;
    }
    /**
     * A sent string, trimmed; an empty string is a valid, sent value.
     *
     * @param string $field Request field.
     * @return string|null Null when the field was not sent or is invalid.
     */
    public function text(string $field): ?string
    {
        $value = $this->input[$field] ?? null;
        if (null === $value) {
            return null;
        }
        if (!\is_string($value)) {
            $this->reject($field, \__('Must be text.', 'amelia-stay'));
            return null;
        }
        return \trim($value);
    }
    /**
     * Record an error for a field; the first error of a field wins.
     *
     * @param string $field   Request field.
     * @param string $message Translated message shown under the field.
     */
    public function reject(string $field, string $message): void
    {
        if (!isset($this->errors[$field])) {
            $this->errors[$field] = array('field' => $field, 'message' => $message);
        }
    }
    /**
     * Whether a field already carries an error.
     *
     * @param string $field Request field.
     */
    public function rejected(string $field): bool
    {
        return isset($this->errors[$field]);
    }
    /**
     * Collected errors in the order they were found.
     *
     * @return list<array{field: string, message: string}>
     */
    public function errors(): array
    {
        return \array_values($this->errors);
    }
}
