<?php

/**
 * Optional filters for guest search.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Guest\Repository;

defined( 'ABSPATH' ) || exit;

/**
 * Extended guest list filter set.
 */
final class GuestSearchFilters
{
    /**
     * @var string|null
     */
    public ?string $residence_country_code = null;
    /**
     * @var string|null
     */
    public ?string $nationality_code = null;
    /**
     * @var bool|null
     */
    public ?bool $is_repeat = null;
    /**
     * @var string|null
     */
    public ?string $check_in_from = null;
    /**
     * @var string|null
     */
    public ?string $check_in_to = null;
    /**
     * @var string|null
     */
    public ?string $check_out_from = null;
    /**
     * @var string|null
     */
    public ?string $check_out_to = null;
    /**
     * Constructor.
     *
     * @param string|null $residence_country_code Residence ISO2.
     * @param string|null $nationality_code        Nationality ISO2.
     * @param bool|null   $is_repeat               Repeat filter.
     * @param string|null $check_in_from           Check-in lower bound.
     * @param string|null $check_in_to             Check-in upper bound.
     * @param string|null $check_out_from          Check-out lower bound.
     * @param string|null $check_out_to            Check-out upper bound.
     */
    public function __construct(?string $residence_country_code = null, ?string $nationality_code = null, ?bool $is_repeat = null, ?string $check_in_from = null, ?string $check_in_to = null, ?string $check_out_from = null, ?string $check_out_to = null)
    {
        $this->residence_country_code = $residence_country_code;
        $this->nationality_code = $nationality_code;
        $this->is_repeat = $is_repeat;
        $this->check_in_from = $check_in_from;
        $this->check_in_to = $check_in_to;
        $this->check_out_from = $check_out_from;
        $this->check_out_to = $check_out_to;
    }
}
