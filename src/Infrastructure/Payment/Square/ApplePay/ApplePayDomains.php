<?php

/**
 * Apple Pay domain registration for Square sellers.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Payment\Square\ApplePay;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\PaymentException;
use AmeliaStay\Infrastructure\Payment\Settings\GatewaySettingsRepository;
use AmeliaStay\Infrastructure\Payment\Square\Connect\SquareConnection;
use AmeliaStay\Infrastructure\Payment\Square\SquareClient;
use AmeliaStay\Infrastructure\Payment\Square\SquarePaymentConfiguration;
use AmeliaStayVendor\Psr\Log\LoggerInterface;
/**
 * Registers this site's domain for Apple Pay with Square on behalf of a connected seller
 * and remembers the result.
 *
 * Apple checks the domain association file while the domain is registered, so the site
 * serves it (ApplePayDomainBootstrap) before this is called. Apple Pay needs HTTPS and the
 * file at the root of the domain: a site served over HTTP or from a subdirectory cannot be
 * registered and reports `unavailable`.
 */
class ApplePayDomains
{
    /**
     * @var SquareClient
     */
    private SquareClient $client;
    /**
     * @var GatewaySettingsRepository
     */
    private GatewaySettingsRepository $repository;
    /**
     * @var LoggerInterface
     */
    private LoggerInterface $logger;
    /**
     * Apple Pay can be offered on this domain.
     */
    public const VERIFIED = 'verified';
    /**
     * Apple has not finished verifying the domain.
     */
    public const PENDING = 'pending';
    /**
     * Square or Apple refused the domain.
     */
    public const FAILED = 'failed';
    /**
     * The site cannot be registered: no HTTPS, or WordPress is not at the root of the domain.
     */
    public const UNAVAILABLE = 'unavailable';
    /**
     * Option with the result per environment, seller and domain.
     */
    private const OPTION = 'ameliastay_square_apple_pay_domains';
    /**
     * Constructor.
     *
     * @param SquareClient              $client     Square API client.
     * @param GatewaySettingsRepository $repository Property rows.
     * @param LoggerInterface           $logger     Logger; never receives a token.
     */
    public function __construct(SquareClient $client, GatewaySettingsRepository $repository, LoggerInterface $logger)
    {
        $this->client = $client;
        $this->repository = $repository;
        $this->logger = $logger;
    }
    /**
     * Domain Apple Pay would be registered for.
     *
     * @return string|null Null when the site is not on HTTPS or not at the root of its domain.
     */
    public static function domain(): ?string
    {
        $home = (string) \home_url('/');
        $host = \wp_parse_url($home, \PHP_URL_HOST);
        $path = \trim((string) \wp_parse_url($home, \PHP_URL_PATH), '/');
        if ('https' !== \wp_parse_url($home, \PHP_URL_SCHEME) || !\is_string($host) || '' === $host || '' !== $path) {
            return null;
        }
        return \strtolower($host);
    }
    /**
     * Last registration result for the seller on this domain.
     *
     * @param SquareConnection $connection Seller connection.
     * @return string|null Null when the domain was never registered for the seller.
     */
    public function status(SquareConnection $connection): ?string
    {
        $domain = self::domain();
        if (null === $domain) {
            return self::UNAVAILABLE;
        }
        $results = \get_option(self::OPTION, array());
        $status = \is_array($results) ? $results[self::key($connection, $domain)] ?? null : null;
        return \is_string($status) ? $status : null;
    }
    /**
     * Register this site's domain for the seller and remember the result.
     *
     * @param SquareConnection $connection Seller connection.
     * @return string VERIFIED, PENDING, FAILED or UNAVAILABLE.
     *
     * @throws PaymentException When the seller's token cannot be read.
     */
    public function register(SquareConnection $connection): string
    {
        $domain = self::domain();
        if (null === $domain) {
            return self::UNAVAILABLE;
        }
        $response = $this->client->call($connection, 'POST', 'v2/apple-pay/domains', array('domain_name' => $domain));
        switch (200 === $response['status'] ? $response['body']['status'] ?? null : null) {
            case 'VERIFIED':
                $status = self::VERIFIED;
                break;
            case 'PENDING':
            case 'VERIFICATION_PENDING':
                $status = self::PENDING;
                break;
            default:
                $status = self::FAILED;
                break;
        }
        $results = \get_option(self::OPTION, array());
        $results = \is_array($results) ? $results : array();
        $results[self::key($connection, $domain)] = $status;
        \update_option(self::OPTION, $results, \false);
        return $status;
    }
    /**
     * Register the domain for a property's seller.
     *
     * @param int $property_id Property ID.
     * @return string|null VERIFIED, PENDING, FAILED or UNAVAILABLE; null when the property does not exist.
     *
     * @throws PaymentException When no seller is connected or the seller's token cannot be read.
     */
    public function register_for_property(int $property_id): ?string
    {
        $row = $this->repository->find($property_id, SquarePaymentConfiguration::PROPERTY_COLUMNS);
        if (null === $row) {
            return null;
        }
        $connection = SquareConnection::from_row($row);
        if (null === $connection) {
            throw new PaymentException(\esc_html__('Connect a Square account first.', 'amelia-stay'), 'ameliastay_square_not_connected', 409);
        }
        return $this->register($connection);
    }
    /**
     * Register the domain without failing the caller, for example right after a connect.
     *
     * @param SquareConnection $connection Seller connection.
     * @return string|null The result; null when the seller's token could not be read.
     */
    public function register_quietly(SquareConnection $connection): ?string
    {
        try {
            return $this->register($connection);
        } catch (PaymentException $exception) {
            $this->logger->warning('ApplePayDomains: the domain was not registered for Apple Pay.', array('property_id' => $connection->property_id, 'error' => $exception->getMessage()));
            return null;
        }
    }
    /**
     * Result key: Square registers a domain per seller and environment.
     *
     * @param SquareConnection $connection Seller connection.
     * @param string           $domain     Domain.
     */
    private static function key(SquareConnection $connection, string $domain): string
    {
        return ($connection->test_mode ? 'sandbox' : 'production') . ':' . $connection->merchant_id . ':' . $domain;
    }
}
