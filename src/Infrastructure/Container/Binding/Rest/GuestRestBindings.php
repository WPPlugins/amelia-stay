<?php

/**
 * Guest REST container registrations.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Container\Binding\Rest;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Property\Repository\PropertyRepositoryInterface;
use AmeliaStay\Domain\Shared\Port\TransactionManagerInterface;
use AmeliaStay\Infrastructure\Persistence\Guest\WpdbGuestIdDocumentRepository;
use AmeliaStay\Domain\Guest\Repository\GuestIdDocumentRepositoryInterface;
use AmeliaStay\Application\Guest\Service\GuestIdDocumentService;
use AmeliaStay\Domain\Guest\Repository\GuestRepositoryInterface;
use AmeliaStay\Infrastructure\Encryption\OpenSslPiiEncryptor;
use AmeliaStay\Infrastructure\Persistence\Guest\GuestMapper;
use AmeliaStay\Infrastructure\Persistence\Guest\GuestPiiKeyInspector;
use AmeliaStay\Infrastructure\Persistence\Guest\WpdbGuestRepository;
use AmeliaStay\Infrastructure\WP\Bootstrap\PiiEncryptionOptionBootstrap;
use AmeliaStay\Infrastructure\WP\Bootstrap\PiiKeyAlert;
use AmeliaStay\Infrastructure\WP\Options\GuestDataEncryption;
use AmeliaStay\Infrastructure\WP\Plugin;
use AmeliaStay\Infrastructure\WP\Rest\Guest\GuestController;
use AmeliaStayVendor\League\Container\Container;
use AmeliaStayVendor\Psr\Log\LoggerInterface;
use AmeliaStayVendor\Psr\Log\NullLogger;
/**
 * Registers guest mapper, repository, and controller.
 */
final class GuestRestBindings
{
    /**
     * Register guest dependencies.
     *
     * @param Container $container League container.
     */
    public static function register(Container $container): void
    {
        $container->addShared(GuestMapper::class, static fn(): GuestMapper => self::build_guest_mapper($container));
        $container->addShared(GuestRepositoryInterface::class, function () use ($container): GuestRepositoryInterface {
            global $wpdb;
            return new WpdbGuestRepository($wpdb, $container->get(GuestMapper::class));
        });
        $container->addShared(GuestIdDocumentRepositoryInterface::class, static function () use ($container): GuestIdDocumentRepositoryInterface {
            global $wpdb;
            return new WpdbGuestIdDocumentRepository($wpdb, $container->get(GuestMapper::class)->value_cipher());
        });
        $container->addShared(GuestIdDocumentService::class)->addArgument(GuestIdDocumentRepositoryInterface::class)->addArgument(GuestRepositoryInterface::class)->addArgument(PropertyRepositoryInterface::class)->addArgument(TransactionManagerInterface::class);
        $container->add(GuestController::class, static fn(): GuestController => new GuestController($container->get(GuestRepositoryInterface::class), null, null, null, null, $container->get(GuestIdDocumentService::class)));
    }
    /**
     * Shared {@see GuestMapper} with PII options from WordPress.
     *
     * Never fails on a bad key: encrypted guests render with placeholders and guest writes are
     * blocked until the original key is restored (see {@see PiiKeyAlert}).
     *
     * @param Container $container League container.
     *
     * @throws \RuntimeException When OpenSSL init fails for a usable key.
     */
    private static function build_guest_mapper(Container $container): GuestMapper
    {
        global $wpdb;
        Plugin::ensure_pii_encryption_options();
        $key_hex = PiiEncryptionOptionBootstrap::stored_key_hex();
        $state = (new GuestPiiKeyInspector($wpdb))->state($key_hex);
        $logger = $container->get(LoggerInterface::class);
        $alert = new PiiKeyAlert($logger instanceof LoggerInterface ? $logger : new NullLogger());
        $alert->report($state, $key_hex);
        $alert->listen_for_decryption_failures();
        $key_bin = GuestPiiKeyInspector::is_well_formed($key_hex) ? (string) \hex2bin($key_hex) : '';
        $fp_secret = '' !== $key_bin ? $key_bin : \hash('sha256', \wp_salt('auth') . '|ameliastay_guest_fp', \true);
        $encryptor = $state->is_usable() ? self::open_ssl_pii_encryptor_from_key_or_throw($key_bin) : null;
        return new GuestMapper(GuestDataEncryption::enabled(), $encryptor, $fp_secret, !$state->is_usable());
    }
    /**
     * Build the encryptor for a usable key.
     *
     * @param string $key_bin 32-byte key.
     *
     * @throws \RuntimeException When OpenSSL init fails.
     */
    private static function open_ssl_pii_encryptor_from_key_or_throw(string $key_bin): OpenSslPiiEncryptor
    {
        try {
            return new OpenSslPiiEncryptor($key_bin);
        } catch (\Throwable $e) {
            // Avoid appending $e->getMessage() to RuntimeException (PHPCS ExceptionNotEscaped).
            if (\function_exists('do_action')) {
                \do_action('ameliastay_pii_encryptor_init_failed', $e);
            }
            throw new \RuntimeException(\esc_html(\__('Guest PII encryptor initialization failed.', 'amelia-stay')));
        }
    }
}
