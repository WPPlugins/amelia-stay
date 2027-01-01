<?php

/**
 * Optional guest fields beyond identity (keeps {@see GuestData} constructor small).
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Guest\Entity;

defined( 'ABSPATH' ) || exit;

/**
 * Contact, address, and linkage fields for create / find-or-create payloads.
 */
final class GuestExtras
{
    /**
     * @var string|null
     */
    public ?string $phone = null;
    /**
     * @var string|null
     */
    public ?string $address_line1 = null;
    /**
     * @var string|null
     */
    public ?string $address_line2 = null;
    /**
     * @var string|null
     */
    public ?string $city = null;
    /**
     * @var string|null
     */
    public ?string $postal_code = null;
    /**
     * @var string|null
     */
    public ?string $language_code = null;
    /**
     * @var GuestComplianceDetails|null
     */
    public ?\AmeliaStay\Domain\Guest\Entity\GuestComplianceDetails $compliance = null;
    /**
     * @var string|null
     */
    public ?string $notes = null;
    /**
     * @var int|null
     */
    public ?int $wp_user_id = null;
    /**
     * Constructor.
     *
     * @param string|null                 $phone          Phone.
     * @param string|null                 $address_line1  Street line 1.
     * @param string|null                 $address_line2  Street line 2.
     * @param string|null                 $city           City.
     * @param string|null                 $postal_code    Postal code.
     * @param string|null                 $language_code           BCP-47 language.
     * @param GuestComplianceDetails|null $compliance Compliance fields.
     * @param string|null                 $notes                   Internal notes.
     * @param int|null                    $wp_user_id              Linked WP user id.
     */
    public function __construct(?string $phone = null, ?string $address_line1 = null, ?string $address_line2 = null, ?string $city = null, ?string $postal_code = null, ?string $language_code = null, ?\AmeliaStay\Domain\Guest\Entity\GuestComplianceDetails $compliance = null, ?string $notes = null, ?int $wp_user_id = null)
    {
        $this->phone = $phone;
        $this->address_line1 = $address_line1;
        $this->address_line2 = $address_line2;
        $this->city = $city;
        $this->postal_code = $postal_code;
        $this->language_code = $language_code;
        $this->compliance = $compliance;
        $this->notes = $notes;
        $this->wp_user_id = $wp_user_id;
    }
    /**
     * Copy optional fields from an existing extras blob and set resolved WP user id.
     *
     * @param GuestExtras|null $from        Prior extras or null.
     * @param int|null         $wp_user_id  Resolved user id.
     */
    public static function for_find_or_create(?\AmeliaStay\Domain\Guest\Entity\GuestExtras $from, ?int $wp_user_id): self
    {
        $residence = null;
        if (null !== $from && null !== (($nullsafeVariable1 = $from->compliance) ? $nullsafeVariable1->residence_country_code : null)) {
            $normalized = \strtoupper(\trim($from->compliance->residence_country_code));
            $residence = '' === $normalized ? null : $normalized;
        }
        $nationality = null;
        if (null !== $from && null !== (($nullsafeVariable2 = $from->compliance) ? $nullsafeVariable2->nationality_code : null)) {
            $normalized = \strtoupper(\trim($from->compliance->nationality_code));
            $nationality = '' === $normalized ? null : $normalized;
        }
        $compliance = new \AmeliaStay\Domain\Guest\Entity\GuestComplianceDetails($residence, $nationality, ($nullsafeVariable3 = ($nullsafeVariable12 = $from) ? $nullsafeVariable12->compliance : null) ? $nullsafeVariable3->date_of_birth : null, ($nullsafeVariable4 = ($nullsafeVariable13 = $from) ? $nullsafeVariable13->compliance : null) ? $nullsafeVariable4->gender : null);
        return new self(($nullsafeVariable5 = $from) ? $nullsafeVariable5->phone : null, ($nullsafeVariable6 = $from) ? $nullsafeVariable6->address_line1 : null, ($nullsafeVariable7 = $from) ? $nullsafeVariable7->address_line2 : null, ($nullsafeVariable8 = $from) ? $nullsafeVariable8->city : null, ($nullsafeVariable9 = $from) ? $nullsafeVariable9->postal_code : null, ($nullsafeVariable10 = $from) ? $nullsafeVariable10->language_code : null, $compliance, ($nullsafeVariable11 = $from) ? $nullsafeVariable11->notes : null, $wp_user_id);
    }
}
