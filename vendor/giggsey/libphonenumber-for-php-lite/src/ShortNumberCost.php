<?php
// Modified by Melograno Ventures on 2027-01-01 for Amelia Stay (PHP scoping and direct access protection).


declare (strict_types=1);
namespace AmeliaStayVendor\libphonenumber;

defined( 'ABSPATH' ) || exit;

/**
 * Cost categories of short numbers
 * @package libphonenumber
 */
enum ShortNumberCost : int
{
    case TOLL_FREE = 3;
    case PREMIUM_RATE = 4;
    case STANDARD_RATE = 30;
    case UNKNOWN_COST = 10;
}
