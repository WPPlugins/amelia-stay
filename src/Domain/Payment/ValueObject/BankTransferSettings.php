<?php

/**
 * Bank transfer details a property stores for its guests.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Payment\ValueObject;

defined( 'ABSPATH' ) || exit;

use DateInterval;
use DateTimeImmutable;
use DateTimeZone;
/**
 * Account details, payment deadline rule and optional instructions (AMST-160).
 *
 * Stored in the property settings map under the `bank_transfer_` prefix. A field
 * name is the stored key without that prefix.
 */
final class BankTransferSettings
{
    /**
     * @var bool
     * @readonly
     */
    public bool $enabled = \false;
    /**
     * @var string
     * @readonly
     */
    public string $account_holder = '';
    /**
     * @var string
     * @readonly
     */
    public string $bank_name = '';
    /**
     * @var string
     * @readonly
     */
    public string $account_number = '';
    /**
     * @var int
     * @readonly
     */
    public int $deadline_days = self::DEFAULT_DEADLINE_DAYS;
    /**
     * @var string
     * @readonly
     */
    public string $deadline_basis = self::BASIS_AFTER_BOOKING;
    /**
     * @var string
     * @readonly
     */
    public string $instructions = '';
    public const KEY_PREFIX = 'bank_transfer_';
    public const BASIS_AFTER_BOOKING = 'after_booking';
    public const BASIS_BEFORE_ARRIVAL = 'before_arrival';
    public const DEADLINE_BASES = array(self::BASIS_AFTER_BOOKING, self::BASIS_BEFORE_ARRIVAL);
    public const DEFAULT_DEADLINE_DAYS = 7;
    public const MIN_DEADLINE_DAYS = 1;
    public const MAX_DEADLINE_DAYS = 365;
    public const MAX_NAME_LENGTH = 100;
    public const MAX_ACCOUNT_NUMBER_LENGTH = 64;
    public const MAX_INSTRUCTIONS_LENGTH = 1000;
    /**
     * Constructor.
     *
     * @param bool   $enabled        Whether guests may choose bank transfer in the public checkout.
     * @param string $account_holder Account holder name.
     * @param string $bank_name      Optional bank name.
     * @param string $account_number IBAN or local account number.
     * @param int    $deadline_days  Days in the deadline rule.
     * @param string $deadline_basis One of {@see DEADLINE_BASES}.
     * @param string $instructions   Optional extra text for the guest.
     */
    public function __construct(bool $enabled = \false, string $account_holder = '', string $bank_name = '', string $account_number = '', int $deadline_days = self::DEFAULT_DEADLINE_DAYS, string $deadline_basis = self::BASIS_AFTER_BOOKING, string $instructions = '')
    {
        $this->enabled = $enabled;
        $this->account_holder = $account_holder;
        $this->bank_name = $bank_name;
        $this->account_number = $account_number;
        $this->deadline_days = $deadline_days;
        $this->deadline_basis = $deadline_basis;
        $this->instructions = $instructions;
    }
    /**
     * Read the stored keys of a property settings map; missing or broken values fall back to defaults.
     *
     * @param array<string, mixed> $settings Property settings map.
     */
    public static function from_settings(array $settings): self
    {
        $days = (int) ($settings[self::KEY_PREFIX . 'deadline_days'] ?? self::DEFAULT_DEADLINE_DAYS);
        $basis = (string) ($settings[self::KEY_PREFIX . 'deadline_basis'] ?? self::BASIS_AFTER_BOOKING);
        return new self(\true === ($settings[self::KEY_PREFIX . 'enabled'] ?? \false), self::text($settings, 'account_holder'), self::text($settings, 'bank_name'), self::text($settings, 'account_number'), $days >= self::MIN_DEADLINE_DAYS && $days <= self::MAX_DEADLINE_DAYS ? $days : self::DEFAULT_DEADLINE_DAYS, \in_array($basis, self::DEADLINE_BASES, \true) ? $basis : self::BASIS_AFTER_BOOKING, self::text($settings, 'instructions'));
    }
    /**
     * Same settings with some fields replaced.
     *
     * @param array<string, mixed> $fields Already validated values keyed by field name.
     */
    public function with_fields(array $fields): self
    {
        $merged = \array_merge($this->to_fields(), \array_intersect_key($fields, $this->to_fields()));
        return new self((bool) $merged['enabled'], (string) $merged['account_holder'], (string) $merged['bank_name'], (string) $merged['account_number'], (int) $merged['deadline_days'], (string) $merged['deadline_basis'], (string) $merged['instructions']);
    }
    /**
     * Values keyed by field name.
     *
     * @return array{enabled: bool, account_holder: string, bank_name: string, account_number: string, deadline_days: int, deadline_basis: string, instructions: string}
     */
    public function to_fields(): array
    {
        return array('enabled' => $this->enabled, 'account_holder' => $this->account_holder, 'bank_name' => $this->bank_name, 'account_number' => $this->account_number, 'deadline_days' => $this->deadline_days, 'deadline_basis' => $this->deadline_basis, 'instructions' => $this->instructions);
    }
    /**
     * Values keyed by the stored settings key.
     *
     * @return array<string, bool|int|string>
     */
    public function to_settings(): array
    {
        $settings = array();
        foreach ($this->to_fields() as $field => $value) {
            $settings[self::KEY_PREFIX . $field] = $value;
        }
        return $settings;
    }
    /**
     * A guest can make the transfer only with the account holder and the account number.
     */
    public function is_complete(): bool
    {
        return '' !== $this->account_holder && '' !== $this->account_number;
    }
    /**
     * Whether the public checkout offers bank transfer.
     */
    public function is_offered(): bool
    {
        return $this->enabled && $this->is_complete();
    }
    /**
     * Date a transfer is due under the deadline rule, kept between the booking date and check-in.
     *
     * A rule that would land before the booking was made means the money is due at once;
     * a rule that would land after arrival means it is due on arrival.
     *
     * @param string $booking_date Calendar date the booking was made (Y-m-d, property timezone).
     * @param string $check_in     Check-in date (Y-m-d).
     *
     * @return string Y-m-d.
     */
    public function due_date(string $booking_date, string $check_in): string
    {
        $utc = new DateTimeZone('UTC');
        $days = new DateInterval('P' . $this->deadline_days . 'D');
        $date = self::BASIS_BEFORE_ARRIVAL === $this->deadline_basis ? (new DateTimeImmutable($check_in, $utc))->sub($days) : (new DateTimeImmutable($booking_date, $utc))->add($days);
        return \max($booking_date, \min($date->format('Y-m-d'), $check_in));
    }
    /**
     * Read one stored text value.
     *
     * @param array<string, mixed> $settings Property settings map.
     * @param string               $field    Field name.
     */
    private static function text(array $settings, string $field): string
    {
        $value = $settings[self::KEY_PREFIX . $field] ?? '';
        return \is_string($value) ? \trim($value) : '';
    }
}
