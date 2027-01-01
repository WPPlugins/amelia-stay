<?php

/**
 * Result of validating one gateway settings write.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Payment\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Accepted field values and collected field errors for one PUT body.
 */
final class GatewaySettingsValidation
{
    /**
     * @var array<string, bool|string>
     * @readonly
     */
    public array $values;
    /**
     * @var list<array{field: string, message: string}>
     * @readonly
     */
    public array $errors;
    /**
     * Constructor.
     *
     * @param array<string, bool|string>                  $values Accepted values keyed by request field; secrets in plaintext.
     * @param list<array{field: string, message: string}> $errors Field errors, one per field.
     */
    public function __construct(array $values, array $errors)
    {
        $this->values = $values;
        $this->errors = $errors;
    }
    /**
     * Whether the write can be persisted.
     */
    public function is_valid(): bool
    {
        return array() === $this->errors;
    }
}
