<?php

/**
 * Monolog handler for Amelia Stay daily file logs.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Logger\Handler;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Logger\Storage\WordPressFilesystemTrait;
use AmeliaStay\Infrastructure\Logger\Storage\WordPressUploadsLogPathResolver;
use AmeliaStayVendor\Monolog\Handler\AbstractProcessingHandler;
use AmeliaStayVendor\Monolog\Logger;
/**
 * Writes logs into uploads/ameliastay-logs with daily and size rotation.
 */
final class DailyRotatingFileHandler extends AbstractProcessingHandler
{
    use WordPressFilesystemTrait;
    /**
     * Log path resolver.
     *
     * @var WordPressUploadsLogPathResolver
     */
    private WordPressUploadsLogPathResolver $path_resolver;
    /**
     * Constructor.
     *
     * @param WordPressUploadsLogPathResolver $path_resolver Path resolver.
     * @param bool                            $bubble Bubble behavior.
     */
    public function __construct(WordPressUploadsLogPathResolver $path_resolver, bool $bubble = \true)
    {
        parent::__construct(Logger::DEBUG, $bubble);
        $this->path_resolver = $path_resolver;
    }
    /**
     * Write one formatted record to file.
     *
     * @param array<string,mixed> $record Monolog record.
     */
    protected function write(array $record): void
    {
        if (!$this->path_resolver->ensure_log_directory()) {
            return;
        }
        $this->path_resolver->ensure_security_files();
        $path = $this->path_resolver->resolve_file_path_for_write();
        $wp_filesystem = $this->get_filesystem();
        if (null === $wp_filesystem) {
            return;
        }
        $formatted = isset($record['formatted']) ? (string) $record['formatted'] : '';
        if ('' === $formatted) {
            return;
        }
        $this->append_line($wp_filesystem, $path, $formatted);
    }
    /**
     * Append a formatted line to the log file.
     *
     * WP_Filesystem does not provide atomic append. To avoid concurrent write
     * interleaving, this method serializes read+write append with a lock option.
     *
     * @param \WP_Filesystem_Base $wp_filesystem Filesystem adapter.
     * @param string              $path Log file path.
     * @param string              $formatted Formatted record.
     */
    private function append_line(\WP_Filesystem_Base $wp_filesystem, string $path, string $formatted): void
    {
        $lock_key = $this->get_append_lock_key($path);
        if (!$this->acquire_lock($lock_key)) {
            return;
        }
        try {
            $existing = $wp_filesystem->exists($path) ? $wp_filesystem->get_contents($path) : '';
            if (\false === $existing) {
                $existing = '';
            }
            $mode = \defined('FS_CHMOD_FILE') ? (int) \FS_CHMOD_FILE : 0640;
            $wp_filesystem->put_contents($path, (string) $existing . $formatted, $mode);
        } finally {
            $this->release_lock($lock_key);
        }
    }
}
