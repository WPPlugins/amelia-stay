<?php

/**
 * Outcome of one gateway settings request.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Payment\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Either the settings as stored after the request, or why nothing was returned.
 */
final class GatewaySettingsResult
{
    /**
     * @var string
     * @readonly
     */
    public string $outcome;
    /**
     * @var array<string, mixed>
     * @readonly
     */
    public array $settings = array();
    /**
     * @var list<array{field: string, message: string}>
     * @readonly
     */
    public array $errors = array();
    public const OK = 'ok';
    public const NOT_FOUND = 'not_found';
    public const INVALID = 'invalid';
    public const FAILED = 'failed';
    /**
     * Constructor.
     *
     * @param string                                      $outcome  One of the outcome constants.
     * @param array<string, mixed>                        $settings Response body when the outcome is OK.
     * @param list<array{field: string, message: string}> $errors   Field errors when the outcome is INVALID.
     */
    private function __construct(string $outcome, array $settings = array(), array $errors = array())
    {
        $this->outcome = $outcome;
        $this->settings = $settings;
        $this->errors = $errors;
    }
    /**
     * Settings as stored after the request.
     *
     * @param array<string, mixed> $settings Response body.
     */
    public static function ok(array $settings): self
    {
        return new self(self::OK, $settings);
    }
    /**
     * The property does not exist.
     */
    public static function not_found(): self
    {
        return new self(self::NOT_FOUND);
    }
    /**
     * The write was rejected; nothing was stored.
     *
     * @param list<array{field: string, message: string}> $errors Field errors.
     */
    public static function invalid(array $errors): self
    {
        return new self(self::INVALID, array(), $errors);
    }
    /**
     * The database rejected the write.
     */
    public static function failed(): self
    {
        return new self(self::FAILED);
    }
}
