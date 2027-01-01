<?php

/**
 * Property operational and policy settings.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Property\Entity;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\DomainException;
use AmeliaStay\Domain\Exception\PropertyException;
use AmeliaStay\Domain\Property\Service\PropertyPayloadNormalizer;
use AmeliaStay\Domain\Property\Service\PropertyValidation;
use AmeliaStay\Domain\Shared\ValueObject\CurrencyCode;
use AmeliaStay\Domain\Shared\ValueObject\LifecycleStatus;
use AmeliaStay\Domain\Shared\ValueObject\Timezone;
/**
 * Holds operational fields (timezone, currency, check-in/out, status).
 */
final class PropertyOperations
{
    /**
     * IANA timezone value object.
     *
     * @var Timezone
     */
    private Timezone $timezone;
    /**
     * Base currency for the property.
     *
     * @var CurrencyCode
     */
    private CurrencyCode $base_currency;
    /**
     * Check-in time in HH:MM format.
     *
     * @var string
     */
    private string $check_in_time;
    /**
     * Check-out time in HH:MM format.
     *
     * @var string
     */
    private string $check_out_time;
    /**
     * Current status value.
     *
     * @var LifecycleStatus
     */
    private LifecycleStatus $status;
    /**
     * Utility constructor.
     */
    private function __construct()
    {
    }
    /**
     * Build operations data from create/update payload.
     *
     * @param array<string, mixed> $data Source payload.
     *
     * @return self
     */
    public static function from_input(array $data): self
    {
        $self = new self();
        $self->timezone = self::timezone_from_input((string) ($data['timezone'] ?? ''));
        $self->base_currency = self::currency_from_input((string) ($data['base_currency'] ?? ''));
        $self->check_in_time = PropertyValidation::assert_check_in_time((string) ($data['check_in_time'] ?? ''));
        $self->check_out_time = PropertyValidation::assert_check_out_time((string) ($data['check_out_time'] ?? ''));
        $self->status = PropertyValidation::assert_status((string) ($data['status'] ?? LifecycleStatus::Active()->value));
        return $self;
    }
    /**
     * Build operations fields from a persisted row.
     *
     * @param array<string, mixed> $row Database row.
     *
     * @return self
     */
    public static function from_row(array $row): self
    {
        return self::from_input(array('timezone' => $row['timezone'] ?? '', 'base_currency' => $row['base_currency'] ?? '', 'check_in_time' => $row['check_in_time'] ?? '', 'check_out_time' => $row['check_out_time'] ?? '', 'status' => $row['status'] ?? LifecycleStatus::Active()->value));
    }
    /**
     * Apply partial updates to operations fields.
     *
     * @param array<string, mixed> $data Partial update payload.
     *
     * @return void
     */
    public function apply_update(array $data): void
    {
        if (isset($data['timezone'])) {
            $this->timezone = self::timezone_from_input((string) $data['timezone']);
        }
        if (isset($data['base_currency'])) {
            $this->base_currency = self::currency_from_input((string) $data['base_currency']);
        }
        if (isset($data['check_in_time'])) {
            $this->check_in_time = PropertyValidation::assert_check_in_time((string) $data['check_in_time']);
        }
        if (isset($data['check_out_time'])) {
            $this->check_out_time = PropertyValidation::assert_check_out_time((string) $data['check_out_time']);
        }
        if (isset($data['status'])) {
            $this->status = PropertyValidation::assert_status((string) $data['status']);
        }
    }
    /**
     * Return current status value.
     *
     * @return string
     */
    public function status(): string
    {
        return $this->status->value;
    }
    /**
     * Convert operations fields for DB persistence.
     *
     * @return array<string, mixed>
     */
    public function to_db_array(): array
    {
        return array('timezone' => $this->timezone->value(), 'base_currency' => $this->base_currency->value(), 'check_in_time' => $this->check_in_time, 'check_out_time' => $this->check_out_time, 'status' => $this->status->value);
    }
    /**
     * Convert operations fields for API responses.
     *
     * @return array<string, mixed>
     */
    public function to_api_array(): array
    {
        return array('timezone' => $this->timezone->value(), 'base_currency' => $this->base_currency->value(), 'check_in_time' => PropertyPayloadNormalizer::normalize_time_for_api($this->check_in_time), 'check_out_time' => PropertyPayloadNormalizer::normalize_time_for_api($this->check_out_time), 'status' => $this->status->value);
    }
    /**
     * Build timezone value object and remap shared domain exceptions to property exceptions.
     *
     * @param string $value Raw timezone value.
     *
     * @return Timezone
     *
     * @throws PropertyException When the value is invalid.
     */
    private static function timezone_from_input(string $value): Timezone
    {
        try {
            return new Timezone($value);
        } catch (DomainException $exception) {
            throw new PropertyException('Invalid timezone value.', 'ameliastay_property_invalid_field', 422, array('field' => 'timezone'));
        }
    }
    /**
     * Build currency value object and remap shared domain exceptions to property exceptions.
     *
     * @param string $value Raw currency value.
     *
     * @return CurrencyCode
     *
     * @throws PropertyException When the value is invalid.
     */
    private static function currency_from_input(string $value): CurrencyCode
    {
        try {
            return new CurrencyCode($value);
        } catch (DomainException $exception) {
            throw new PropertyException('Invalid base currency value.', 'ameliastay_property_invalid_field', 422, array('field' => 'base_currency'));
        }
    }
}
