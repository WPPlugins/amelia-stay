<?php

/**
 * Contact and location fields for a guest.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Guest\Entity;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Guest\ValueObject\Address;
use AmeliaStay\Domain\Guest\ValueObject\Gender;
/**
 * Phone, street address lines, city, postal, countries, language, compliance fields.
 */
final class GuestContactProfile
{
    /**
     * @var string|null
     */
    private ?string $phone;
    /**
     * @var Address|null
     */
    private ?Address $address;
    /**
     * @var string|null
     */
    private ?string $city;
    /**
     * @var string|null
     */
    private ?string $postal_code;
    /**
     * @var string|null
     */
    private ?string $residence_country_code;
    /**
     * @var string|null
     */
    private ?string $nationality_code;
    /**
     * @var string|null
     */
    private ?string $language_code;
    /**
     * @var string|null
     */
    private ?string $date_of_birth;
    /**
     * @var Gender|null
     */
    private ?Gender $gender;
    /**
     * Constructor.
     *
     * @param string|null  $phone          Phone.
     * @param Address|null $address        Street lines only.
     * @param string|null  $city           City.
     * @param string|null  $postal_code    Postal code.
     * @param string|null  $residence_country_code ISO residence country.
     * @param string|null  $nationality_code        ISO nationality country.
     * @param string|null  $language_code           BCP-47.
     * @param string|null  $date_of_birth           Y-m-d.
     * @param Gender|null  $gender                  Gender.
     */
    public function __construct(?string $phone, ?Address $address, ?string $city, ?string $postal_code, ?string $residence_country_code, ?string $nationality_code, ?string $language_code, ?string $date_of_birth, ?Gender $gender)
    {
        $this->phone = $phone;
        $this->address = $address;
        $this->city = $city;
        $this->postal_code = $postal_code;
        $this->residence_country_code = $residence_country_code;
        $this->nationality_code = $nationality_code;
        $this->language_code = $language_code;
        $this->date_of_birth = $date_of_birth;
        $this->gender = $gender;
    }
    /**
     * Phone number when provided.
     *
     * @return string|null
     */
    public function get_phone(): ?string
    {
        return $this->phone;
    }
    /**
     * Street address lines when provided.
     *
     * @return Address|null
     */
    public function get_address(): ?Address
    {
        return $this->address;
    }
    /**
     * City when provided.
     *
     * @return string|null
     */
    public function get_city(): ?string
    {
        return $this->city;
    }
    /**
     * Postal code when provided.
     *
     * @return string|null
     */
    public function get_postal_code(): ?string
    {
        return $this->postal_code;
    }
    /**
     * ISO residence country code when provided.
     *
     * @return string|null
     */
    public function get_residence_country_code(): ?string
    {
        return $this->residence_country_code;
    }
    /**
     * ISO nationality country code when provided.
     *
     * @return string|null
     */
    public function get_nationality_code(): ?string
    {
        return $this->nationality_code;
    }
    /**
     * Language code when provided.
     *
     * @return string|null
     */
    public function get_language_code(): ?string
    {
        return $this->language_code;
    }
    /**
     * Date of birth when provided.
     *
     * @return string|null
     */
    public function get_date_of_birth(): ?string
    {
        return $this->date_of_birth;
    }
    /**
     * Gender when provided.
     *
     * @return Gender|null
     */
    public function get_gender(): ?Gender
    {
        return $this->gender;
    }
    /**
     * Compliance details snapshot.
     */
    public function get_compliance_details(): \AmeliaStay\Domain\Guest\Entity\GuestComplianceDetails
    {
        return new \AmeliaStay\Domain\Guest\Entity\GuestComplianceDetails($this->residence_country_code, $this->nationality_code, $this->date_of_birth, $this->gender);
    }
    /**
     * Replace contact-related scalars and address.
     *
     * @param string|null  $phone          Phone.
     * @param Address|null $address        Street lines.
     * @param string|null  $city           City.
     * @param string|null  $postal_code    Postal code.
     * @param string|null  $residence_country_code Residence country.
     * @param string|null  $nationality_code        Nationality country.
     * @param string|null  $language_code           Language.
     * @param string|null  $date_of_birth           Y-m-d.
     * @param Gender|null  $gender                  Gender.
     */
    public function with_contact(?string $phone, ?Address $address, ?string $city, ?string $postal_code, ?string $residence_country_code, ?string $nationality_code, ?string $language_code, ?string $date_of_birth, ?Gender $gender): self
    {
        return new self($phone, $address, $city, $postal_code, $residence_country_code, $nationality_code, $language_code, $date_of_birth, $gender);
    }
}
