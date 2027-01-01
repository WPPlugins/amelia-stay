<?php

/**
 * Reports an unusable guest PII encryption key to administrators.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Bootstrap;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Container\ContainerFactory;
use AmeliaStay\Infrastructure\Encryption\PiiKeyState;
use AmeliaStayVendor\Psr\Log\LoggerInterface;
use AmeliaStayVendor\Psr\Log\NullLogger;
use Throwable;
/**
 * Logs key problems once per change and shows a persistent admin notice while they last.
 */
final class PiiKeyAlert
{
    /**
     * @var LoggerInterface
     */
    private LoggerInterface $logger;
    /**
     * Option holding the last logged state signature (state + key hash, never the key).
     */
    public const OPTION = 'ameliastay_pii_key_alert';
    /**
     * Whether a per-value decryption failure was already logged in this request.
     *
     * @var bool
     */
    private bool $decryption_failure_logged = \false;
    /**
     * Constructor.
     *
     * @param LoggerInterface $logger Plugin logger.
     */
    public function __construct(LoggerInterface $logger)
    {
        $this->logger = $logger;
    }
    /**
     * Build with the plugin logger, falling back to a null logger when the container is unavailable.
     */
    public static function from_container(): self
    {
        try {
            $logger = ContainerFactory::get_container()->get(LoggerInterface::class);
        } catch (Throwable $exception) {
            $logger = null;
        }
        return new self($logger instanceof LoggerInterface ? $logger : new NullLogger());
    }
    /**
     * Report the key state: clear the alert when usable, otherwise log on change and show the notice.
     *
     * @param PiiKeyState $state   Key state.
     * @param string      $key_hex Stored key option value.
     */
    public function report(PiiKeyState $state, string $key_hex): void
    {
        if ($state->is_usable()) {
            if (\false !== \get_option(self::OPTION, \false)) {
                \delete_option(self::OPTION);
            }
            return;
        }
        $signature = $state->value . ':' . \substr(\hash('sha256', 'ameliastay-pii-key|' . $key_hex), 0, 16);
        if (\get_option(self::OPTION, \false) !== $signature) {
            \update_option(self::OPTION, $signature, \false);
            $this->logger->error('Guest PII encryption key is unusable; guest data cannot be decrypted and guest writes are blocked.', array('key_state' => $state->value));
        }
        $message = self::message($state);
        $notice = static function () use ($message): void {
            if (\current_user_can('manage_options')) {
                echo '<div class="notice notice-error"><p>' . \esc_html($message) . '</p></div>';
            }
        };
        \add_action('admin_notices', $notice);
        \add_action('network_admin_notices', $notice);
    }
    /**
     * Log individual undecryptable values once per request.
     */
    public function listen_for_decryption_failures(): void
    {
        \add_action('ameliastay_pii_decryption_failed', array($this, 'log_decryption_failure'), 10, 2);
    }
    /**
     * Hook callback for `ameliastay_pii_decryption_failed`.
     *
     * @param string    $column Guest column that failed.
     * @param Throwable $error  Decryption error.
     */
    public function log_decryption_failure(string $column, Throwable $error): void
    {
        if ($this->decryption_failure_logged) {
            return;
        }
        $this->decryption_failure_logged = \true;
        $this->logger->warning('Guest PII value could not be decrypted.', array('column' => $column, 'exception_class' => get_class($error)));
    }
    /**
     * Administrator-facing explanation for an unusable key.
     *
     * @param PiiKeyState $state Unusable key state.
     */
    private static function message(PiiKeyState $state): string
    {
        if (PiiKeyState::Unverified() === $state) {
            return \__('Amelia Stay: The guest data encryption key could not be checked because guest records could not be read. Guest changes are blocked until the check succeeds.', 'amelia-stay');
        }
        switch ($state) {
            case PiiKeyState::Missing():
                $cause = \__('The guest data encryption key is missing, but encrypted guest data exists.', 'amelia-stay');
                break;
            case PiiKeyState::Mismatch():
                $cause = \__('The stored guest data encryption key does not match the encrypted guest data.', 'amelia-stay');
                break;
            default:
                $cause = \__('The stored guest data encryption key is invalid.', 'amelia-stay');
                break;
        }
        return \sprintf(
            /* translators: 1: cause of the problem, 2: option name. */
            \__('Amelia Stay: %1$s Encrypted guest details cannot be shown and guest changes are blocked. Restore the original value of the %2$s option from a backup.', 'amelia-stay'),
            $cause,
            'ameliastay_pii_encryption_key'
        );
    }
}
