<?php

/**
 * Result of validating one settings section fragment.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Accepted values, task toggles and collected field errors for one PUT body.
 */
final class PluginSettingsSectionValidation
{
    /**
     * @var array<string, mixed>
     * @readonly
     */
    public array $values;
    /**
     * @var list<array{hook: string, enabled: bool}>
     * @readonly
     */
    public array $toggles;
    /**
     * @var list<array{field: string, message: string}>
     * @readonly
     */
    public array $errors;
    /**
     * @var bool|null
     * @readonly
     */
    public ?bool $usage_tracking_enabled = null;
    /**
     * Constructor.
     *
     * @param array<string, mixed>                        $values                 Accepted stored-key values (sanitized).
     * @param list<array{hook: string, enabled: bool}>    $toggles                Accepted scheduled task toggles.
     * @param list<array{field: string, message: string}> $errors                 Field errors in input order.
     * @param bool|null                                   $usage_tracking_enabled Accepted usage tracking toggle when sent.
     */
    public function __construct(array $values, array $toggles, array $errors, ?bool $usage_tracking_enabled = null)
    {
        $this->values = $values;
        $this->toggles = $toggles;
        $this->errors = $errors;
        $this->usage_tracking_enabled = $usage_tracking_enabled;
    }
    /**
     * Whether the fragment can be persisted.
     */
    public function is_valid(): bool
    {
        return array() === $this->errors;
    }
}
