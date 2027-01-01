<?php

/**
 * Applies `update settings`.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\AiSetup\Apply;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\AiSetup\ValueObject\AiOperationResult;
use AmeliaStay\Infrastructure\WP\Access\Capabilities;
use AmeliaStay\Infrastructure\WP\Options\PluginSettings;
use AmeliaStay\Infrastructure\WP\Options\PluginSettingsFields;
use RuntimeException;
/**
 * Writes the few global settings the setup knows (sender name, notification email) into
 * `ameliastay_settings`, merged with what is stored and normalized by {@see PluginSettings}.
 * A setting registered on this blog ({@see PluginSettingsFields}) is written too when the plan
 * sets it and its field accepts the value. Every other field of the plan is named in the result,
 * so the page can say that it was not used.
 */
final class SettingsApplyHandler implements \AmeliaStay\Infrastructure\WP\AiSetup\Apply\AiApplyHandlerInterface
{
    /**
     * The plugin's own settings an apply plan may change.
     */
    public const KEYS = array('sender_name', 'admin_notify_email');
    /**
     * Fields of the plan the property's currency already decides.
     */
    private const FROM_CURRENCY = array('price_prefix', 'price_suffix');
    /**
     * {@inheritDoc}
     */
    public function capability(): string
    {
        return Capabilities::MANAGE_SETTINGS;
    }
    /**
     * {@inheritDoc}
     *
     * @param string $op Operation.
     */
    public function supports(string $op): bool
    {
        return 'update' === $op;
    }
    /**
     * {@inheritDoc}
     *
     * @param string              $op      Operation.
     * @param array<string,mixed> $payload Resolved payload.
     *
     * @throws RuntimeException When the settings cannot be written.
     */
    public function execute(string $op, array $payload): AiOperationResult
    {
        unset($op);
        $fragment = \array_merge(\array_intersect_key($payload, \array_flip(self::KEYS)), self::registered_values($payload));
        $not_applied = \array_map('strval', \array_keys(\array_diff_key($payload, $fragment, \array_flip(self::FROM_CURRENCY))));
        if (array() === $fragment) {
            return AiOperationResult::updated($not_applied);
        }
        $value = PluginSettings::sanitize_option_value($fragment);
        // update_option() is also false when nothing changed, so a refusal counts only when the
        // stored settings are not the ones just written.
        if (!\update_option(PluginSettings::OPTION_KEY, $value, \false) && !self::is_stored($value)) {
            throw new RuntimeException(\esc_html__('The settings could not be saved.', 'amelia-stay'));
        }
        return AiOperationResult::updated($not_applied);
    }
    /**
     * Values of the plan for the settings registered with a settings section, as their fields accept them.
     *
     * @param array<string,mixed> $payload Resolved payload.
     * @return array<string,mixed>
     */
    private static function registered_values(array $payload): array
    {
        $values = array();
        foreach (PluginSettingsFields::registered() as $key => $field) {
            if (null === $field->section || !\array_key_exists($key, $payload)) {
                continue;
            }
            list($accepted, $error) = $field->validate($payload[$key]);
            if (null === $error) {
                $values[$key] = $accepted;
            }
        }
        return $values;
    }
    /**
     * Whether the stored settings are the given JSON (compared decoded, so encoding details do not matter).
     *
     * @param string $value Settings JSON.
     */
    private static function is_stored(string $value): bool
    {
        $stored = \json_decode((string) \get_option(PluginSettings::OPTION_KEY, ''), \true);
        return \is_array($stored) && \json_decode($value, \true) === $stored;
    }
}
