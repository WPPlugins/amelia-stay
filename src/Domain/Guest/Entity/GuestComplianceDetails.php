<?php

/**
 * Guest compliance fields.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Guest\Entity;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Guest\ValueObject\Gender;
/**
 * Residence, nationality, date of birth, and gender values.
 */
final class GuestComplianceDetails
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
     * @var string|null
     */
    public ?string $date_of_birth = null;
    /**
     * @var Gender|null
     */
    public ?Gender $gender = null;
    /**
     * Constructor.
     *
     * @param string|null $residence_country_code ISO residence country.
     * @param string|null $nationality_code        ISO nationality country.
     * @param string|null $date_of_birth           Y-m-d.
     * @param Gender|null $gender                  Gender.
     */
    public function __construct(?string $residence_country_code = null, ?string $nationality_code = null, ?string $date_of_birth = null, ?Gender $gender = null)
    {
        $this->residence_country_code = $residence_country_code;
        $this->nationality_code = $nationality_code;
        $this->date_of_birth = $date_of_birth;
        $this->gender = $gender;
    }
}
