<?php

/**
 * Read, save and remove the gateway settings of a property.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Payment\Settings;

defined( 'ABSPATH' ) || exit;

use AmeliaStayVendor\Psr\Log\LoggerInterface;
use AmeliaStayVendor\Psr\Container\ContainerInterface;
use AmeliaStay\Application\Payment\Service\PaymentGatewayRegistry;
use Throwable;
/**
 * One flow for every gateway: load the stored columns, apply the request, let the
 * gateway follow the stored credentials, answer with the settings as stored.
 * Secrets leave this class masked only.
 */
final class GatewaySettingsService
{
    /**
     * @var GatewaySettingsRepository
     */
    private \AmeliaStay\Infrastructure\Payment\Settings\GatewaySettingsRepository $repository;
    /**
     * @var array<string, GatewaySettings>|PaymentGatewayRegistry
     */
    private $gateways;
    /**
     * @var LoggerInterface
     */
    private LoggerInterface $logger;
    /**
     * @var ContainerInterface|null
     */
    private ?ContainerInterface $container = null;
    /**
     * Constructor.
     *
     * @param GatewaySettingsRepository                             $repository Gateway columns of a property.
     * @param array<string, GatewaySettings>|PaymentGatewayRegistry $gateways   Settings contract per gateway name.
     * @param LoggerInterface                                       $logger     Logger; never receives a credential.
     * @param ContainerInterface|null                               $container Lazy settings resolver.
     */
    public function __construct(\AmeliaStay\Infrastructure\Payment\Settings\GatewaySettingsRepository $repository, $gateways, LoggerInterface $logger, ?ContainerInterface $container = null)
    {
        $this->repository = $repository;
        $this->gateways = $gateways;
        $this->logger = $logger;
        $this->container = $container;
    }
    /**
     * Stored settings with the secret masked.
     *
     * @param string $gateway     Gateway name.
     * @param int    $property_id Property ID.
     */
    public function read(string $gateway, int $property_id): \AmeliaStay\Infrastructure\Payment\Settings\GatewaySettingsResult
    {
        $settings = $this->settings($gateway);
        $row = $this->repository->find($property_id, $settings->property_columns());
        if (null === $row) {
            return \AmeliaStay\Infrastructure\Payment\Settings\GatewaySettingsResult::not_found();
        }
        return \AmeliaStay\Infrastructure\Payment\Settings\GatewaySettingsResult::ok($settings->payload($row, $settings->stored_secret($row)));
    }
    /**
     * Partial write: only the sent fields are stored, and only when all of them are valid.
     *
     * @param string               $gateway     Gateway name.
     * @param int                  $property_id Property ID.
     * @param array<string, mixed> $input       Request fields; null means not sent.
     */
    public function save(string $gateway, int $property_id, array $input): \AmeliaStay\Infrastructure\Payment\Settings\GatewaySettingsResult
    {
        $settings = $this->settings($gateway);
        $row = $this->repository->find($property_id, $settings->property_columns());
        if (null === $row) {
            return \AmeliaStay\Infrastructure\Payment\Settings\GatewaySettingsResult::not_found();
        }
        $secret = $settings->stored_secret($row);
        $validation = $settings->validate($input, $row, $secret);
        if (!$validation->is_valid()) {
            return \AmeliaStay\Infrastructure\Payment\Settings\GatewaySettingsResult::invalid($validation->errors);
        }
        $columns = $settings->columns($validation->values, $row);
        if (array() !== $columns && !$this->repository->update($property_id, $columns)) {
            return \AmeliaStay\Infrastructure\Payment\Settings\GatewaySettingsResult::failed();
        }
        $sent_secret = $validation->values[$settings->secret_field()] ?? null;
        return $this->written($settings, $property_id, \array_merge($row, $columns), $secret, \is_string($sent_secret) ? $sent_secret : $secret);
    }
    /**
     * Remove the stored credentials of a gateway and switch it off.
     *
     * @param string $gateway     Gateway name.
     * @param int    $property_id Property ID.
     */
    public function disconnect(string $gateway, int $property_id): \AmeliaStay\Infrastructure\Payment\Settings\GatewaySettingsResult
    {
        $settings = $this->settings($gateway);
        $row = $this->repository->find($property_id, $settings->property_columns());
        if (null === $row) {
            return \AmeliaStay\Infrastructure\Payment\Settings\GatewaySettingsResult::not_found();
        }
        $columns = $settings->disconnect_columns();
        if (!$this->repository->update($property_id, $columns)) {
            return \AmeliaStay\Infrastructure\Payment\Settings\GatewaySettingsResult::failed();
        }
        return $this->written($settings, $property_id, \array_merge($row, $columns), $settings->stored_secret($row), null);
    }
    /**
     * Let the gateway follow the stored credentials, then answer with the settings as stored.
     *
     * What after_write() returns is a second write. When the database rejects it the
     * answer shows the row without it; the gateway decides from that row again on the next save.
     *
     * @param GatewaySettings      $settings    Settings contract of the gateway.
     * @param int                  $property_id Property ID.
     * @param array<string, mixed> $row         Gateway columns as stored after the write.
     * @param string|null          $previous    Plaintext secret before the write, when readable.
     * @param string|null          $current     Plaintext secret after the write; empty or null when there is none.
     */
    private function written(\AmeliaStay\Infrastructure\Payment\Settings\GatewaySettings $settings, int $property_id, array $row, ?string $previous, ?string $current): \AmeliaStay\Infrastructure\Payment\Settings\GatewaySettingsResult
    {
        $current = '' === $current ? null : $current;
        $columns = $this->columns_after_write($settings, $property_id, $row, $previous, $current);
        if (array() !== $columns && $this->repository->update($property_id, $columns)) {
            $row = \array_merge($row, $columns);
        }
        return \AmeliaStay\Infrastructure\Payment\Settings\GatewaySettingsResult::ok($settings->payload($row, $current));
    }
    /**
     * Columns the gateway wants stored after the write; none when that step failed.
     *
     * The credentials are stored by the time this runs. An error raised here must not
     * become the answer: the page would report settings as not saved that are saved.
     * It is logged, and the gateway decides from the stored row again on the next save.
     *
     * @param GatewaySettings      $settings    Settings contract of the gateway.
     * @param int                  $property_id Property ID.
     * @param array<string, mixed> $row         Gateway columns as stored after the write.
     * @param string|null          $previous    Plaintext secret before the write, when readable.
     * @param string|null          $current     Plaintext secret after the write; null when there is none.
     * @return array<string, int|string>
     */
    private function columns_after_write(\AmeliaStay\Infrastructure\Payment\Settings\GatewaySettings $settings, int $property_id, array $row, ?string $previous, ?string $current): array
    {
        try {
            return $settings->after_write($property_id, $row, $previous, $current);
        } catch (Throwable $exception) {
            $this->logger->error('GatewaySettingsService: the step after the settings write failed; the settings are stored.', array('property_id' => $property_id, 'gateway' => get_class($settings), 'exception_class' => get_class($exception), 'error' => $exception->getMessage()));
            return array();
        }
    }
    /**
     * Resolve only the requested settings contributor.
     *
     * @param string $gateway Persisted identity.
     * @throws \InvalidArgumentException When settings are not registered.
     */
    private function settings(string $gateway): \AmeliaStay\Infrastructure\Payment\Settings\GatewaySettings
    {
        if (is_array($this->gateways)) {
            return $this->gateways[$gateway];
        }
        $service = ($nullsafeVariable1 = $this->gateways->get($gateway)) ? $nullsafeVariable1->metadata->settings_service : null;
        $settings = null === $service ? null : (($nullsafeVariable2 = $this->container) ? $nullsafeVariable2->get($service) : null);
        if (!$settings instanceof \AmeliaStay\Infrastructure\Payment\Settings\GatewaySettings) {
            throw new \InvalidArgumentException('Payment gateway settings are not configured.');
        }
        return $settings;
    }
}
