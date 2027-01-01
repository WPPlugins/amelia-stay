<?php

/**
 * Logger factory for channelized Monolog instances.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Logger;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Logger\Formatter\JsonLineFormatter;
use AmeliaStay\Infrastructure\Logger\Handler\DailyRotatingFileHandler;
use AmeliaStay\Infrastructure\Logger\Handler\WpDebugLogHandler;
use AmeliaStay\Infrastructure\Logger\Storage\WordPressUploadsLogPathResolver;
use AmeliaStayVendor\Monolog\Logger;
/**
 * Creates and caches channel-specific Monolog loggers.
 */
final class LoggerFactory
{
    /**
     * Path resolver.
     *
     * @var WordPressUploadsLogPathResolver
     */
    private WordPressUploadsLogPathResolver $path_resolver;
    /**
     * Context sanitizer.
     *
     * @var LogSanitizer
     */
    private \AmeliaStay\Infrastructure\Logger\LogSanitizer $sanitizer;
    /**
     * Request ID provider.
     *
     * @var RequestIdProvider
     */
    private \AmeliaStay\Infrastructure\Logger\RequestIdProvider $request_id_provider;
    /**
     * Optional override for WP_DEBUG_LOG integration.
     *
     * @var bool|null
     */
    private ?bool $force_wp_debug_log;
    /**
     * Cached channel loggers.
     *
     * @var array<string,Logger>
     */
    private array $loggers = array();
    /**
     * Constructor.
     *
     * @param WordPressUploadsLogPathResolver $path_resolver      Path resolver.
     * @param LogSanitizer                    $sanitizer          Context sanitizer.
     * @param RequestIdProvider               $request_id_provider Request ID provider.
     * @param bool|null                       $force_wp_debug_log Optional test override.
     */
    public function __construct(WordPressUploadsLogPathResolver $path_resolver, \AmeliaStay\Infrastructure\Logger\LogSanitizer $sanitizer, \AmeliaStay\Infrastructure\Logger\RequestIdProvider $request_id_provider, ?bool $force_wp_debug_log = null)
    {
        $this->path_resolver = $path_resolver;
        $this->sanitizer = $sanitizer;
        $this->request_id_provider = $request_id_provider;
        $this->force_wp_debug_log = $force_wp_debug_log;
    }
    /**
     * Return a logger for the given channel.
     *
     * @param string $channel Channel name.
     */
    public function get_logger(string $channel = 'default'): Logger
    {
        $channel = '' === $channel ? 'default' : $channel;
        if (isset($this->loggers[$channel])) {
            return $this->loggers[$channel];
        }
        $logger = new Logger($channel);
        $this->register_handlers($logger);
        $this->register_processors($logger, $channel);
        $this->loggers[$channel] = $logger;
        return $logger;
    }
    /**
     * Attach all handlers to a Monolog instance.
     *
     * @param Logger $logger Logger instance.
     */
    private function register_handlers(Logger $logger): void
    {
        $file_handler = new DailyRotatingFileHandler($this->path_resolver);
        $file_handler->setFormatter(new JsonLineFormatter());
        $logger->pushHandler($file_handler);
        if (!$this->is_wp_debug_log_enabled()) {
            return;
        }
        $wp_debug_handler = new WpDebugLogHandler(Logger::ERROR);
        $wp_debug_handler->setFormatter(new JsonLineFormatter());
        $logger->pushHandler($wp_debug_handler);
    }
    /**
     * Attach processors to a Monolog instance.
     *
     * @param Logger $logger  Logger instance.
     * @param string $channel Logger channel.
     */
    private function register_processors(Logger $logger, string $channel): void
    {
        $sanitizer = $this->sanitizer;
        $request_id_provider = $this->request_id_provider;
        $logger->pushProcessor(static function (array $record) use ($channel, $sanitizer, $request_id_provider): array {
            $record['context'] = self::build_sanitized_context($record, $channel, $sanitizer, $request_id_provider);
            return $record;
        });
    }
    /**
     * Build sanitized context and inject required defaults.
     *
     * @param array<string,mixed> $record Record payload.
     * @param string              $channel Logger channel.
     * @param LogSanitizer        $sanitizer Sanitizer instance.
     * @param RequestIdProvider   $request_id_provider Request ID provider.
     *
     * @return array<string,mixed>
     */
    private static function build_sanitized_context(array $record, string $channel, \AmeliaStay\Infrastructure\Logger\LogSanitizer $sanitizer, \AmeliaStay\Infrastructure\Logger\RequestIdProvider $request_id_provider): array
    {
        $context = array();
        if (isset($record['context']) && \is_array($record['context'])) {
            $context = $record['context'];
        }
        if (!isset($context['channel']) || '' === (string) $context['channel']) {
            $context['channel'] = $channel;
        }
        if (!isset($context['request_id']) || '' === (string) $context['request_id']) {
            $context['request_id'] = $request_id_provider->get_request_id();
        }
        return $sanitizer->sanitize_context($context);
    }
    /**
     * Determine whether WP debug log mirroring should be active.
     */
    private function is_wp_debug_log_enabled(): bool
    {
        if (null !== $this->force_wp_debug_log) {
            return $this->force_wp_debug_log;
        }
        return \defined('WP_DEBUG_LOG') && (bool) \constant('WP_DEBUG_LOG');
    }
}
