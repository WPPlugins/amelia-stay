<?php
// Modified by Melograno Ventures on 2027-01-01 for Amelia Stay (PHP scoping and direct access protection).


/**
 * libphonenumber-for-php-lite data file
 * This file has been @generated from libphonenumber data
 * Do not modify!
 * @internal
 */
declare (strict_types=1);
namespace AmeliaStayVendor\libphonenumber\data;

defined( 'ABSPATH' ) || exit;

use AmeliaStayVendor\libphonenumber\PhoneMetadata;
use AmeliaStayVendor\libphonenumber\PhoneNumberDesc;
/**
 * @internal
 */
class ShortNumberMetadata_PE extends PhoneMetadata
{
    protected const ID = 'PE';
    protected const COUNTRY_CODE = 0;
    protected ?string $internationalPrefix = '';
    public function __construct()
    {
        $this->generalDesc = (new PhoneNumberDesc())->setNationalNumberPattern('1\d\d')->setPossibleLength([3]);
        $this->premiumRate = PhoneNumberDesc::empty();
        $this->tollFree = (new PhoneNumberDesc())->setNationalNumberPattern('1(?:05|1[67])')->setExampleNumber('105');
        $this->emergency = (new PhoneNumberDesc())->setNationalNumberPattern('1(?:05|1[67])')->setExampleNumber('105');
        $this->short_code = (new PhoneNumberDesc())->setNationalNumberPattern('1(?:05|1[67])')->setExampleNumber('105');
        $this->standard_rate = PhoneNumberDesc::empty();
        $this->carrierSpecific = PhoneNumberDesc::empty();
        $this->smsServices = PhoneNumberDesc::empty();
    }
}
