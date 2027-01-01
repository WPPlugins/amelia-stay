<?php

/**
 * Resolves log paths under wp-content/uploads.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Logger\Storage;

defined( 'ABSPATH' ) || exit;

use DateTimeImmutable;
/**
 * Handles log directory path resolution and cleanup.
 */
final class WordPressUploadsLogPathResolver
{
    /**
     * Directory name under uploads.
     */
    private const LOG_DIRECTORY = 'ameliastay-logs';
    /**
     * Filename prefix for daily logs.
     */
    private const LOG_FILE_PREFIX = 'ameliastay-';
    /**
     * Prefix of the option rows that serialize appends to one log file; md5( path ) follows.
     */
    public const APPEND_LOCK_OPTION_PREFIX = 'ameliastay_log_append_';
    /**
     * Deny rules for Apache 2.4 and 2.2; other servers ignore the file, so names are not guessable either.
     */
    private const HTACCESS = "<IfModule mod_authz_core.c>\n\tRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n\tDeny from all\n</IfModule>\n";
    /**
     * Default maximum log file size in bytes (10 MB).
     */
    private const DEFAULT_MAX_FILE_SIZE = 10485760;
    /**
     * Explicit base directory (tests), or null to resolve via wp_upload_dir.
     *
     * @var string|null
     */
    private ?string $base_dir;
    /**
     * Max file size before suffix rotation.
     *
     * @var int
     */
    private int $max_file_size;
    /**
     * Explicit filesystem adapter (tests), or null to use the direct adapter.
     *
     * @var \WP_Filesystem_Base|null
     */
    private ?\WP_Filesystem_Base $filesystem;
    /**
     * Constructor.
     *
     * @param string|null              $base_dir      Optional uploads base dir override.
     * @param int                      $max_file_size Max per-file size in bytes.
     * @param \WP_Filesystem_Base|null $filesystem    Optional filesystem adapter override.
     */
    public function __construct(?string $base_dir = null, int $max_file_size = self::DEFAULT_MAX_FILE_SIZE, ?\WP_Filesystem_Base $filesystem = null)
    {
        $this->base_dir = $base_dir;
        $this->max_file_size = $max_file_size > 0 ? $max_file_size : self::DEFAULT_MAX_FILE_SIZE;
        $this->filesystem = $filesystem;
    }
    /**
     * Return log directory absolute path.
     */
    public function get_logs_directory(): string
    {
        $base_directory = $this->resolve_uploads_base_directory();
        return \rtrim($base_directory, '/\\') . '/' . self::LOG_DIRECTORY;
    }
    /**
     * Ensure log directory exists.
     */
    public function ensure_log_directory(): bool
    {
        $directory = $this->get_logs_directory();
        if (\is_dir($directory)) {
            return \true;
        }
        return \wp_mkdir_p($directory);
    }
    /**
     * Ensure security marker files exist.
     */
    public function ensure_security_files(): void
    {
        if (!$this->ensure_log_directory()) {
            return;
        }
        $directory = $this->get_logs_directory();
        $htaccess_path = $directory . '/.htaccess';
        $index_php_path = $directory . '/index.php';
        if (\file_exists($htaccess_path) && \file_exists($index_php_path)) {
            return;
        }
        $wp_filesystem = $this->get_filesystem();
        if (null === $wp_filesystem) {
            return;
        }
        $mode = \defined('FS_CHMOD_FILE') ? (int) \FS_CHMOD_FILE : 0640;
        $this->write_if_missing($wp_filesystem, $htaccess_path, self::HTACCESS, $mode);
        $this->write_if_missing($wp_filesystem, $index_php_path, "<?php\n", $mode);
    }
    /**
     * Resolve the active file path for current day and size.
     *
     * @param DateTimeImmutable|null $date Date override for testing.
     */
    public function resolve_file_path_for_write(?DateTimeImmutable $date = null): string
    {
        $date = $date instanceof DateTimeImmutable ? $date : new DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $base_name = self::LOG_FILE_PREFIX . $this->file_name_token() . '-' . $date->format('Y-m-d');
        $directory = $this->get_logs_directory();
        $suffix = 0;
        while (\true) {
            $file_name = 0 === $suffix ? $base_name . '.log' : $base_name . '-' . $suffix . '.log';
            $path = $directory . '/' . $file_name;
            if (!\file_exists($path)) {
                return $path;
            }
            $size = \filesize($path);
            if (\false === $size || $size < $this->max_file_size) {
                return $path;
            }
            ++$suffix;
        }
    }
    /**
     * Delete log files older than retention days, and rename the ones that still have a guessable name.
     *
     * @param int                    $retention_days Days to retain.
     * @param DateTimeImmutable|null $now            Current time override.
     *
     * @return int Number of deleted files.
     */
    public function cleanup_old_files(int $retention_days = 30, ?DateTimeImmutable $now = null): int
    {
        $retention_days = $retention_days > 0 ? $retention_days : 30;
        $now = $now instanceof DateTimeImmutable ? $now : new DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $cutoff = $now->setTime(0, 0)->modify('-' . $retention_days . ' days');
        $directory = $this->get_logs_directory();
        if (!\is_dir($directory)) {
            return 0;
        }
        $paths = (array) \glob($directory . '/' . self::LOG_FILE_PREFIX . '*.log');
        $paths = \array_merge($paths, (array) \glob($directory . '/' . self::LOG_FILE_PREFIX . '*.log.*'));
        $deleted = 0;
        foreach ($paths as $path) {
            if ($this->should_delete_log_file($path, $cutoff) && $this->delete_file($path)) {
                ++$deleted;
            }
        }
        $this->hide_guessable_names();
        return $deleted;
    }
    /**
     * Rename the log files written before names carried the token (up to 1.3.0). Runs once after an
     * update; a file that cannot be renamed then is tried again by every daily cleanup.
     *
     * @return bool Whether no guessable name is left.
     */
    public function hide_guessable_names(): bool
    {
        $hidden = \true;
        foreach ((array) \glob($this->get_logs_directory() . '/' . self::LOG_FILE_PREFIX . '[0-9][0-9][0-9][0-9]-*.log*') as $path) {
            $hidden = $this->hide_guessable_name((string) $path) && $hidden;
        }
        return $hidden;
    }
    /**
     * Remove the log directory with every file in it (uninstall with data deletion).
     *
     * @return bool True when the directory was removed or never existed.
     */
    public function remove_log_directory(): bool
    {
        $directory = $this->get_logs_directory();
        if (!\is_dir($directory)) {
            return \true;
        }
        $wp_filesystem = $this->get_filesystem();
        if (null === $wp_filesystem) {
            return \false;
        }
        return $wp_filesystem->delete($directory, \true);
    }
    /**
     * Secret part of the file names: servers that ignore .htaccess (Nginx) serve uploads as they are,
     * so a name made of the date alone could be requested by anyone. The sites of a network share the
     * salts, so the site id is part of it.
     */
    private function file_name_token(): string
    {
        return \substr(\hash_hmac('sha256', self::LOG_DIRECTORY . '|' . \get_current_blog_id(), \wp_salt('auth')), 0, 32);
    }
    /**
     * Give one log file a name with the token.
     *
     * @param string $path File path.
     * @return bool Whether the old name is gone.
     */
    private function hide_guessable_name(string $path): bool
    {
        $file_name = \basename($path);
        if (!\is_file($path)) {
            return \true;
        }
        $hidden = self::LOG_FILE_PREFIX . $this->file_name_token() . '-' . \substr($file_name, \strlen(self::LOG_FILE_PREFIX)) . '.old';
        $wp_filesystem = $this->get_filesystem();
        return null !== $wp_filesystem && $wp_filesystem->move($path, \dirname($path) . '/' . $hidden, \true);
    }
    /**
     * Resolve uploads base directory.
     */
    private function resolve_uploads_base_directory(): string
    {
        if (null !== $this->base_dir && '' !== $this->base_dir) {
            return $this->base_dir;
        }
        if (!\function_exists('wp_get_upload_dir') && !\function_exists('AmeliaStayVendor\wp_get_upload_dir')) {
            return \ABSPATH . 'wp-content/uploads';
        }
        // Read-only lookup: wp_upload_dir() would create the current month's folder as a side effect.
        $upload_info = \wp_get_upload_dir();
        return (string) $upload_info['basedir'];
    }
    /**
     * Extract YYYY-MM-DD date from log filename.
     *
     * @param string $file_name Log file name.
     */
    private function extract_date_from_file_name(string $file_name): ?DateTimeImmutable
    {
        $matches = array();
        if (!\preg_match('/^ameliastay-(?:[0-9a-f]{32}-)?(\d{4}-\d{2}-\d{2})(?:-\d+)?\.log(?:\..+)?$/', $file_name, $matches)) {
            return null;
        }
        try {
            return new DateTimeImmutable($matches[1] . ' 00:00:00', new \DateTimeZone('UTC'));
        } catch (\Exception $exception) {
            unset($exception);
            return null;
        }
    }
    /**
     * Determine whether a log file should be deleted.
     *
     * @param string            $path   File path.
     * @param DateTimeImmutable $cutoff Cutoff date.
     */
    private function should_delete_log_file(string $path, DateTimeImmutable $cutoff): bool
    {
        $log_date = $this->extract_date_from_file_name(\basename($path));
        if (null === $log_date) {
            return \false;
        }
        return $log_date < $cutoff && \is_file($path);
    }
    /**
     * Delete a file using WordPress helper when available.
     *
     * @param string $path File path.
     */
    private function delete_file(string $path): bool
    {
        \wp_delete_file($path);
        return !\is_file($path);
    }
    /**
     * Return the filesystem adapter log files are written and removed with.
     *
     * Never the request-wide `$wp_filesystem`; see LogFilesystem for the reason.
     */
    private function get_filesystem(): ?\WP_Filesystem_Base
    {
        return $this->filesystem ?? \AmeliaStay\Infrastructure\Logger\Storage\LogFilesystem::direct();
    }
    /**
     * Create a file with known content when it does not yet exist.
     *
     * @param \WP_Filesystem_Base $wp_filesystem Filesystem adapter.
     * @param string              $path File path.
     * @param string              $contents File contents.
     * @param int                 $mode Filesystem mode.
     */
    private function write_if_missing(\WP_Filesystem_Base $wp_filesystem, string $path, string $contents, int $mode): void
    {
        if (\file_exists($path)) {
            return;
        }
        $wp_filesystem->put_contents($path, $contents, $mode);
    }
}
