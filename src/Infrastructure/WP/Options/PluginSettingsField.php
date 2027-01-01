<?php

/**
 * One stored setting a module adds to the plugin settings.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Options;

defined( 'ABSPATH' ) || exit;

use Closure;
/**
 * Default, normalization, validation and output of one key of {@see PluginSettings::OPTION_KEY}
 * that a module owns. Core reads, writes and returns the key only while the module registers it
 * ({@see PluginSettingsFields}); otherwise a stored value is kept as it is and never output.
 */
final class PluginSettingsField
{
    /**
     * @var string
     * @readonly
     */
    public string $key;
    /**
     * @var string|null
     * @readonly
     */
    public ?string $section;
    /**
     * @var mixed
     * @readonly
     */
    public $fallback;
    /**
     * @var Closure
     * @readonly
     */
    private Closure $normalize;
    /**
     * @var Closure|null
     * @readonly
     */
    private ?Closure $validate = null;
    /**
     * @var Closure|null
     * @readonly
     */
    private ?Closure $override = null;
    /**
     * Constructor.
     *
     * @param string       $key       Key in the stored settings JSON.
     * @param string|null  $section   Section of the admin settings REST that returns and writes it; null for none.
     * @param mixed        $fallback  Default value.
     * @param Closure      $normalize Stored or merged value → normalized value: `fn( mixed ): mixed`.
     * @param Closure|null $validate  Written value → `array{0: mixed, 1: string|null}` (accepted value, error); null rejects every write.
     * @param Closure|null $override  Value in effect instead of the stored one (a wp-config constant), or null: `fn(): mixed`.
     */
    public function __construct(string $key, ?string $section, $fallback, Closure $normalize, ?Closure $validate = null, ?Closure $override = null)
    {
        $this->key = $key;
        $this->section = $section;
        $this->fallback = $fallback;
        $this->normalize = $normalize;
        $this->validate = $validate;
        $this->override = $override;
    }
    /**
     * Normalized value of a stored or merged value.
     *
     * @param mixed $value Raw value.
     * @return mixed
     */
    public function normalize($value)
    {
        return ($this->normalize)($value);
    }
    /**
     * Validate a written value.
     *
     * @param mixed $value Raw JSON value.
     * @return array{0: mixed, 1: string|null} Accepted value and error message (null when accepted).
     */
    public function validate($value): array
    {
        if (null === $this->validate) {
            return array(null, \__('Unknown key for this section.', 'amelia-stay'));
        }
        $result = ($this->validate)($value);
        return array($result[0] ?? null, $result[1] ?? null);
    }
    /**
     * Whether the field has an override hook.
     */
    public function has_override(): bool
    {
        return null !== $this->override;
    }
    /**
     * Value in effect instead of the stored one, or null when the stored value applies.
     * @return mixed
     */
    public function override()
    {
        return null === $this->override ? null : ($this->override)();
    }
}
