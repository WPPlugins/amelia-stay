<?php

/**
 * User-configurable plugin settings stored as one JSON option.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Options;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Shared\ValueObject\PriceFormat;
/**
 * Typed read model for consolidated plugin settings JSON.
 */
final class PluginSettings
{
    public const OPTION_KEY = 'ameliastay_settings';
    /**
     * Historical hook name for {@see \apply_filters()} on queue batch size (matches former option key).
     */
    public const FILTER_QUEUE_BATCH_SIZE = 'ameliastay_email_queue_batch_size';
    public const DEFAULT_QUEUE_BATCH = 20;
    public const DEFAULT_LOG_RETENTION_DAYS = 30;
    /**
     * Outbound email From name override.
     *
     * @var string
     * @readonly
     */
    public string $sender_name;
    /**
     * Reply-To header override.
     *
     * @var string
     * @readonly
     */
    public string $reply_to;
    /**
     * Whether admins receive booking confirmation copies.
     *
     * @var bool
     * @readonly
     */
    public bool $admin_notify_on_booking;
    /**
     * Admin notification mailbox override.
     *
     * @var string
     * @readonly
     */
    public string $admin_notify_email;
    /**
     * Upload log retention in days.
     *
     * @var int
     * @readonly
     */
    public int $log_retention_days;
    /**
     * Admin table column settings keyed by page, for the pages registered on this blog.
     *
     * @var array<string, list<array<string, mixed>>>
     * @readonly
     */
    public array $page_column_settings;
    /**
     * Price decimal separator.
     *
     * @var string
     * @readonly
     */
    public string $decimal_separator;
    /**
     * Price decimal places count.
     *
     * @var int
     * @readonly
     */
    public int $decimal_places;
    /**
     * Price thousand separator.
     *
     * @var string
     * @readonly
     */
    public string $thousand_separator;
    /**
     * Where the currency symbol goes: one of {@see PriceFormat::SYMBOL_POSITIONS}.
     *
     * @var string
     * @readonly
     */
    public string $symbol_position;
    /**
     * Settings that do not need standalone fields.
     *
     * @var array{room_size_unit: string}
     * @readonly
     */
    private array $additional_settings;
    /**
     * Normalized values of the keys modules registered ({@see PluginSettingsFields}).
     *
     * @var array<string, mixed>
     * @readonly
     */
    private array $module_values;
    /**
     * Constructor.
     *
     * @param array<string, mixed> $normalized Output of {@see PluginSettingsNormalizer::normalize()}.
     */
    private function __construct(array $normalized)
    {
        $this->sender_name = (string) $normalized['sender_name'];
        $this->reply_to = (string) $normalized['reply_to'];
        $this->admin_notify_on_booking = (bool) $normalized['admin_notify_on_booking'];
        $this->admin_notify_email = (string) $normalized['admin_notify_email'];
        $this->log_retention_days = (int) $normalized['log_retention_days'];
        $this->page_column_settings = \AmeliaStay\Infrastructure\WP\Options\PluginPageColumnSettingsNormalizer::registered_pages(\is_array($normalized['page_column_settings']) ? $normalized['page_column_settings'] : array());
        $this->decimal_separator = (string) $normalized['decimal_separator'];
        $this->decimal_places = (int) $normalized['decimal_places'];
        $this->thousand_separator = (string) $normalized['thousand_separator'];
        $this->symbol_position = (string) $normalized['symbol_position'];
        $this->additional_settings = array('room_size_unit' => (string) $normalized['room_size_unit']);
        $this->module_values = \array_intersect_key($normalized, \AmeliaStay\Infrastructure\WP\Options\PluginSettingsFields::registered());
    }
    /**
     * Normalized value of a key a module registered, or null when no module on this blog registers it.
     *
     * @param string $key Settings key.
     * @return mixed
     */
    public function module_value(string $key)
    {
        return $this->module_values[$key] ?? null;
    }
    /**
     * Default associative shape (for registration and defaults).
     *
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        return \AmeliaStay\Infrastructure\WP\Options\PluginSettingsNormalizer::defaults();
    }
    /**
     * Room size display unit.
     */
    public function room_size_unit(): string
    {
        return $this->additional_settings['room_size_unit'];
    }
    /**
     * Price format applied to every amount shown to staff or guests (AMST-234).
     */
    public function price_format(): PriceFormat
    {
        return new PriceFormat($this->decimal_separator, $this->thousand_separator, $this->decimal_places, $this->symbol_position);
    }
    /**
     * Load settings from the JSON option (persist defaults when missing, repair invalid JSON).
     */
    public static function load(): self
    {
        $raw = \get_option(self::OPTION_KEY, \false);
        if (\false === $raw || '' === $raw) {
            $normalized = \AmeliaStay\Infrastructure\WP\Options\PluginSettingsNormalizer::normalize(self::defaults());
            self::persist_normalized($normalized, \false);
            return new self($normalized);
        }
        $decoded = \AmeliaStay\Infrastructure\WP\Options\PluginSettingsNormalizer::decode_stored($raw);
        $merged = \array_merge(self::defaults(), $decoded);
        $normalized = \AmeliaStay\Infrastructure\WP\Options\PluginSettingsNormalizer::normalize($merged);
        $instance = new self($normalized);
        $should_persist = \is_array($raw) || \is_string($raw) && (\AmeliaStay\Infrastructure\WP\Options\PluginSettingsNormalizer::json_string_is_invalid($raw) || \AmeliaStay\Infrastructure\WP\Options\PluginSettingsNormalizer::stored_json_root_is_not_associative_array($raw));
        if ($should_persist) {
            self::persist_normalized($normalized, \false);
        }
        return $instance;
    }
    /**
     * Ensure the JSON option exists (activation).
     */
    public static function ensure_defaults_installed(): void
    {
        $raw = \get_option(self::OPTION_KEY, \false);
        if (\false !== $raw && '' !== $raw) {
            $decoded = \AmeliaStay\Infrastructure\WP\Options\PluginSettingsNormalizer::decode_stored($raw);
            $normalized = \AmeliaStay\Infrastructure\WP\Options\PluginSettingsNormalizer::normalize(\array_merge(self::defaults(), $decoded));
            if ($decoded !== $normalized) {
                self::persist_normalized($normalized, \false);
            }
            return;
        }
        self::load();
    }
    /**
     * Settings API sanitize: build JSON string from array or JSON string input.
     *
     * Merges with current decoded values so partial admin posts do not wipe fields.
     *
     * @param mixed $value Raw value from WordPress.
     */
    public static function sanitize_option_value($value): string
    {
        return (string) \wp_json_encode(\AmeliaStay\Infrastructure\WP\Options\PluginSettingsStore::merge_fragment($value));
    }
    /**
     * Batch size after {@see self::FILTER_QUEUE_BATCH_SIZE}.
     */
    public static function get_queue_batch_size(): int
    {
        /**
         * Filters how many queued emails one run of the email task sends.
         *
         * The literal name, so the hook a plugin can filter reads in the code as it is fired; it
         * equals self::FILTER_QUEUE_BATCH_SIZE, which callers that add the filter keep using.
         *
         * @param int $size 20.
         */
        $filtered = (int) \apply_filters('ameliastay_email_queue_batch_size', self::DEFAULT_QUEUE_BATCH);
        if (1 > $filtered) {
            return self::DEFAULT_QUEUE_BATCH;
        }
        return $filtered;
    }
    /**
     * Persist columns for one editable table page.
     *
     * @param string                    $page    Page key.
     * @param list<array<string,mixed>> $columns Client-provided columns.
     * @return array<string, list<array<string, mixed>>> Normalized column settings of the registered pages.
     */
    public static function update_page_columns(string $page, array $columns): array
    {
        $settings = self::current_normalized();
        $page_column_settings = \is_array($settings['page_column_settings']) ? $settings['page_column_settings'] : array();
        $page_column_settings[$page] = \AmeliaStay\Infrastructure\WP\Options\PluginPageColumnSettingsNormalizer::sanitize_page_columns($page, $columns);
        $settings['page_column_settings'] = \AmeliaStay\Infrastructure\WP\Options\PluginPageColumnSettingsNormalizer::normalize($page_column_settings);
        self::persist_normalized($settings, \false);
        return \AmeliaStay\Infrastructure\WP\Options\PluginPageColumnSettingsNormalizer::registered_pages($settings['page_column_settings']);
    }
    /**
     * Store the switch of one module feature.
     *
     * @param string $feature Feature key of a registered module.
     * @param bool   $enabled Whether the feature is on.
     */
    public static function update_feature_setting(string $feature, bool $enabled): void
    {
        $settings = self::current_normalized();
        $settings['feature_settings'][$feature] = array('enabled' => $enabled);
        self::persist_normalized($settings, \false);
    }
    /**
     * Export feature settings as a boolean map.
     *
     * @return array<string, bool>
     */
    public static function feature_settings_map(): array
    {
        return \AmeliaStay\Infrastructure\WP\Options\PluginFeatureSettingsNormalizer::to_bool_map(self::current_normalized()['feature_settings']);
    }
    /**
     * Current normalized settings array (defaults + stored) without persisting repairs.
     *
     * @return array<string, mixed>
     */
    private static function current_normalized(): array
    {
        return \AmeliaStay\Infrastructure\WP\Options\PluginSettingsStore::merge_fragment(array());
    }
    /**
     * Write normalized settings to the JSON option.
     *
     * @param array<string, mixed> $normalized Normalized settings.
     * @param bool                 $autoload   Autoload flag for wp_options.
     */
    private static function persist_normalized(array $normalized, bool $autoload): void
    {
        \update_option(self::OPTION_KEY, (string) \wp_json_encode($normalized), $autoload);
    }
}
