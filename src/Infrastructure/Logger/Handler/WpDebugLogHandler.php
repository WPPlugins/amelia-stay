<?php

/**
 * Monolog handler for forwarding high-severity logs to wp debug log.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Logger\Handler;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Logger\Storage\WordPressFilesystemTrait;
use AmeliaStayVendor\Monolog\Handler\AbstractProcessingHandler;
/**
 * Writes ERROR+ records to PHP error_log, which WordPress routes when WP_DEBUG_LOG is enabled.
 */
final class WpDebugLogHandler extends AbstractProcessingHandler
{
    use WordPressFilesystemTrait;
    /**
     * Write one formatted record to error_log.
     *
     * @param array<string,mixed> $record Monolog record.
     */
    protected function write(array $record): void
    {
        $formatted = isset($record['formatted']) ? (string) $record['formatted'] : '';
        if ('' === $formatted) {
            return;
        }
        $path = $this->resolve_debug_log_path();
        if (null === $path) {
            return;
        }
        $wp_filesystem = $this->get_filesystem();
        if (null === $wp_filesystem) {
            return;
        }
        $this->append_line($wp_filesystem, $path, $formatted);
    }
    /**
     * Append one line to the debug log file.
     *
     * WP_Filesystem does not provide atomic append. To avoid concurrent write
     * interleaving, this method serializes read+write append with a lock option.
     *
     * @param \WP_Filesystem_Base $wp_filesystem Filesystem adapter.
     * @param string              $path          Debug log path.
     * @param string              $formatted     Formatted record message.
     */
    private function append_line(\WP_Filesystem_Base $wp_filesystem, string $path, string $formatted): void
    {
        $line = \rtrim($formatted) . "\n";
        $lock_key = $this->get_append_lock_key($path);
        if (!$this->acquire_lock($lock_key)) {
            return;
        }
        try {
            $prev = $wp_filesystem->exists($path) ? $wp_filesystem->get_contents($path) : '';
            if (\false === $prev) {
                $prev = '';
            }
            $mode = \defined('FS_CHMOD_FILE') ? (int) \FS_CHMOD_FILE : 0640;
            $wp_filesystem->put_contents($path, (string) $prev . $line, $mode);
        } finally {
            $this->release_lock($lock_key);
        }
    }
    /**
     * Resolve the active WP_DEBUG_LOG file path, if enabled.
     */
    private function resolve_debug_log_path(): ?string
    {
        if (!\defined('WP_DEBUG_LOG')) {
            return null;
        }
        if (\true === \WP_DEBUG_LOG || '1' === (string) \WP_DEBUG_LOG || 'true' === \strtolower((string) \WP_DEBUG_LOG)) {
            if (!\defined('WP_CONTENT_DIR')) {
                return null;
            }
            return \WP_CONTENT_DIR . '/debug.log';
        }
        if (\is_string(\WP_DEBUG_LOG) && '' !== \WP_DEBUG_LOG) {
            return \WP_DEBUG_LOG;
        }
        return null;
    }
}
