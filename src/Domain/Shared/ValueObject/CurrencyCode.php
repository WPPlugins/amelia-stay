<?php

/**
 * ISO 4217 currency code value object.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Shared\ValueObject;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\DomainException;
/**
 * Hardcoded allow-list (no external lookup).
 */
final class CurrencyCode implements \AmeliaStay\Domain\Shared\ValueObject\ValueObject
{
    /**
     * Default base currency when a property has no configured `base_currency`
     * (REST availability, admin previews, and other serializers must stay aligned).
     */
    public const DEFAULT_CURRENCY = 'EUR';
    /**
     * Supported ISO 4217 codes.
     *
     * @var array<string, true>
     */
    private const ALLOW = array('AED' => \true, 'AFN' => \true, 'ALL' => \true, 'AMD' => \true, 'ANG' => \true, 'AOA' => \true, 'ARS' => \true, 'AUD' => \true, 'AWG' => \true, 'AZN' => \true, 'BAM' => \true, 'BBD' => \true, 'BDT' => \true, 'BGN' => \true, 'BHD' => \true, 'BIF' => \true, 'BMD' => \true, 'BND' => \true, 'BOB' => \true, 'BRL' => \true, 'BSD' => \true, 'BTN' => \true, 'BWP' => \true, 'BYN' => \true, 'BZD' => \true, 'CAD' => \true, 'CDF' => \true, 'CHF' => \true, 'CLP' => \true, 'CNY' => \true, 'COP' => \true, 'CRC' => \true, 'CUP' => \true, 'CVE' => \true, 'CZK' => \true, 'DJF' => \true, 'DKK' => \true, 'DOP' => \true, 'DZD' => \true, 'EGP' => \true, 'ERN' => \true, 'ETB' => \true, 'EUR' => \true, 'FJD' => \true, 'FKP' => \true, 'GBP' => \true, 'GEL' => \true, 'GHS' => \true, 'GIP' => \true, 'GMD' => \true, 'GNF' => \true, 'GTQ' => \true, 'GYD' => \true, 'HKD' => \true, 'HNL' => \true, 'HTG' => \true, 'HUF' => \true, 'IDR' => \true, 'ILS' => \true, 'INR' => \true, 'IQD' => \true, 'IRR' => \true, 'ISK' => \true, 'JMD' => \true, 'JOD' => \true, 'JPY' => \true, 'KES' => \true, 'KGS' => \true, 'KHR' => \true, 'KMF' => \true, 'KPW' => \true, 'KRW' => \true, 'KWD' => \true, 'KYD' => \true, 'KZT' => \true, 'LAK' => \true, 'LBP' => \true, 'LKR' => \true, 'LRD' => \true, 'LSL' => \true, 'LYD' => \true, 'MAD' => \true, 'MDL' => \true, 'MGA' => \true, 'MKD' => \true, 'MMK' => \true, 'MNT' => \true, 'MOP' => \true, 'MRU' => \true, 'MUR' => \true, 'MVR' => \true, 'MWK' => \true, 'MXN' => \true, 'MYR' => \true, 'MZN' => \true, 'NAD' => \true, 'NGN' => \true, 'NIO' => \true, 'NOK' => \true, 'NPR' => \true, 'NZD' => \true, 'OMR' => \true, 'PAB' => \true, 'PEN' => \true, 'PGK' => \true, 'PHP' => \true, 'PKR' => \true, 'PLN' => \true, 'PYG' => \true, 'QAR' => \true, 'RON' => \true, 'RSD' => \true, 'RUB' => \true, 'RWF' => \true, 'SAR' => \true, 'SBD' => \true, 'SCR' => \true, 'SDG' => \true, 'SEK' => \true, 'SGD' => \true, 'SHP' => \true, 'SLE' => \true, 'SLL' => \true, 'SOS' => \true, 'SRD' => \true, 'SSP' => \true, 'STN' => \true, 'SVC' => \true, 'SYP' => \true, 'SZL' => \true, 'THB' => \true, 'TJS' => \true, 'TMT' => \true, 'TND' => \true, 'TOP' => \true, 'TRY' => \true, 'TTD' => \true, 'TWD' => \true, 'TZS' => \true, 'UAH' => \true, 'UGX' => \true, 'USD' => \true, 'UYU' => \true, 'UZS' => \true, 'VES' => \true, 'VND' => \true, 'VUV' => \true, 'WST' => \true, 'XAF' => \true, 'XCD' => \true, 'XOF' => \true, 'XPF' => \true, 'YER' => \true, 'ZAR' => \true, 'ZMW' => \true, 'ZWL' => \true);
    /**
     * Uppercase code.
     *
     * @var string
     * @readonly
     */
    private string $value;
    /**
     * Constructor.
     *
     * @param string $value Three-letter ISO 4217 code.
     *
     * @throws DomainException When currency code is invalid.
     */
    public function __construct(string $value)
    {
        $value = \strtoupper(\trim($value));
        if (3 !== \strlen($value) || !isset(self::ALLOW[$value])) {
            throw new DomainException('Invalid currency code.', 'ameliastay_domain_invalid_field', 422);
        }
        $this->value = $value;
    }
    /**
     * Code.
     */
    public function value(): string
    {
        return $this->value;
    }
    /**
     * Structural equality comparison.
     *
     * @param object $other Other object.
     *
     * @return bool
     */
    public function equals(object $other): bool
    {
        return $other instanceof self && $this->value === $other->value;
    }
}
