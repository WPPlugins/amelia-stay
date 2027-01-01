<?php

/**
 * Guest aggregate root.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Guest\Entity;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Guest\ValueObject\Address;
use AmeliaStay\Domain\Guest\ValueObject\Email;
use AmeliaStay\Domain\Guest\ValueObject\Gender;
use AmeliaStay\Domain\Guest\ValueObject\GuestName;
/**
 * Guest profile.
 */
final class Guest
{
    /**
     * @var GuestIdentity
     */
    private \AmeliaStay\Domain\Guest\Entity\GuestIdentity $identity;
    /**
     * @var GuestContactProfile
     */
    private \AmeliaStay\Domain\Guest\Entity\GuestContactProfile $contact;
    /**
     * @var GuestNotesAndFlags
     */
    private \AmeliaStay\Domain\Guest\Entity\GuestNotesAndFlags $record;
    /**
     * @var GuestTimestamps
     */
    private \AmeliaStay\Domain\Guest\Entity\GuestTimestamps $timestamps;
    /**
     * Constructor.
     *
     * @param GuestIdentity       $identity    Id, user, name, email.
     * @param GuestContactProfile $contact     Phone and address fields.
     * @param GuestNotesAndFlags  $record      Notes, flags, soft delete.
     * @param GuestTimestamps     $timestamps  Created / updated.
     */
    public function __construct(\AmeliaStay\Domain\Guest\Entity\GuestIdentity $identity, \AmeliaStay\Domain\Guest\Entity\GuestContactProfile $contact, \AmeliaStay\Domain\Guest\Entity\GuestNotesAndFlags $record, \AmeliaStay\Domain\Guest\Entity\GuestTimestamps $timestamps)
    {
        $this->identity = $identity;
        $this->contact = $contact;
        $this->record = $record;
        $this->timestamps = $timestamps;
    }
    /**
     * Create a new unsaved guest.
     *
     * @param GuestData $data Input.
     *
     * @throws \AmeliaStay\Domain\Exception\GuestException          When email is invalid.
     */
    public static function create(\AmeliaStay\Domain\Guest\Entity\GuestData $data): self
    {
        return \AmeliaStay\Domain\Guest\Entity\GuestAggregateFactory::create_new($data);
    }
    /**
     * Rehydrate from persistence.
     *
     * @param array<string, mixed> $row Normalized scalar row (post-mapper).
     */
    public static function from_persistence(array $row): self
    {
        $identity = new \AmeliaStay\Domain\Guest\Entity\GuestIdentity((int) $row['id'], isset($row['wp_user_id']) ? (int) $row['wp_user_id'] : null, new GuestName((string) $row['first_name'], (string) $row['last_name']), new Email((string) $row['email']));
        $record = new \AmeliaStay\Domain\Guest\Entity\GuestNotesAndFlags(isset($row['notes']) ? (string) $row['notes'] : null, !empty($row['pii_encrypted']), self::deleted_at_from_row($row));
        $timestamps = new \AmeliaStay\Domain\Guest\Entity\GuestTimestamps((string) $row['created_at'], (string) $row['updated_at']);
        return new self($identity, self::contact_from_row($row), $record, $timestamps);
    }
    /**
     * Build contact profile from a persistence row.
     *
     * @param array<string, mixed> $row DB row.
     */
    private static function contact_from_row(array $row): \AmeliaStay\Domain\Guest\Entity\GuestContactProfile
    {
        return new \AmeliaStay\Domain\Guest\Entity\GuestContactProfile(isset($row['phone']) ? (string) $row['phone'] : null, self::address_from_row($row), isset($row['city']) ? (string) $row['city'] : null, isset($row['postal_code']) ? (string) $row['postal_code'] : null, isset($row['residence_country_code']) ? (string) $row['residence_country_code'] : null, isset($row['nationality_code']) ? (string) $row['nationality_code'] : null, isset($row['language_code']) ? (string) $row['language_code'] : null, isset($row['date_of_birth']) ? (string) $row['date_of_birth'] : null, Gender::from_optional($row['gender'] ?? null));
    }
    /**
     * Build optional street address from a persistence row.
     *
     * @param array<string, mixed> $row DB row.
     */
    private static function address_from_row(array $row): ?Address
    {
        $line1 = isset($row['address_line1']) ? \trim((string) $row['address_line1']) : '';
        $line2 = isset($row['address_line2']) ? \trim((string) $row['address_line2']) : '';
        $address = new Address('' !== $line1 ? $line1 : null, '' !== $line2 ? $line2 : null);
        if (null === $address->get_line1() && null === $address->get_line2()) {
            return null;
        }
        return $address;
    }
    /**
     * Normalize soft-delete column from a row.
     *
     * @param array<string, mixed> $row DB row.
     */
    private static function deleted_at_from_row(array $row): ?string
    {
        if (!isset($row['deleted_at'])) {
            return null;
        }
        $deleted_at_raw = (string) $row['deleted_at'];
        return '' !== $deleted_at_raw ? $deleted_at_raw : null;
    }
    /**
     * Primary key when persisted.
     *
     * @return int|null
     */
    public function get_id(): ?int
    {
        return $this->identity->get_id();
    }
    /**
     * Copy with primary key after insert.
     *
     * @param int $id New id.
     */
    public function with_id(int $id): self
    {
        return new self($this->identity->with_id($id), $this->contact, $this->record, $this->timestamps);
    }
    /**
     * Linked WordPress user id when set.
     *
     * @return int|null
     */
    public function get_wp_user_id(): ?int
    {
        return $this->identity->get_wp_user_id();
    }
    /**
     * Copy with linked WP user id.
     *
     * @param int|null $wp_user_id User id or null.
     */
    public function with_wp_user_id(?int $wp_user_id): self
    {
        return new self($this->identity->with_wp_user_id($wp_user_id), $this->contact, $this->record, $this->timestamps->with_updated_now());
    }
    /**
     * Guest name value object.
     *
     * @return GuestName
     */
    public function get_name(): GuestName
    {
        return $this->identity->get_name();
    }
    /**
     * Email value object.
     *
     * @return Email
     */
    public function get_email(): Email
    {
        return $this->identity->get_email();
    }
    /**
     * Phone when set.
     *
     * @return string|null
     */
    public function get_phone(): ?string
    {
        return $this->contact->get_phone();
    }
    /**
     * Street address lines when set.
     *
     * @return Address|null
     */
    public function get_address(): ?Address
    {
        return $this->contact->get_address();
    }
    /**
     * City when set.
     *
     * @return string|null
     */
    public function get_city(): ?string
    {
        return $this->contact->get_city();
    }
    /**
     * Postal code when set.
     *
     * @return string|null
     */
    public function get_postal_code(): ?string
    {
        return $this->contact->get_postal_code();
    }
    /**
     * Language code when set.
     *
     * @return string|null
     */
    public function get_language_code(): ?string
    {
        return $this->contact->get_language_code();
    }
    /**
     * Compliance details when set.
     */
    public function get_compliance_details(): \AmeliaStay\Domain\Guest\Entity\GuestComplianceDetails
    {
        return $this->contact->get_compliance_details();
    }
    /**
     * Internal notes when set.
     *
     * @return string|null
     */
    public function get_notes(): ?string
    {
        return $this->record->get_notes();
    }
    /**
     * Whether guest PII is encrypted at rest.
     *
     * @return bool
     */
    public function is_pii_encrypted(): bool
    {
        return $this->record->is_pii_encrypted();
    }
    /**
     * Soft-delete timestamp when set.
     *
     * @return string|null
     */
    public function get_deleted_at(): ?string
    {
        return $this->record->get_deleted_at();
    }
    /**
     * Created at (UTC MySQL datetime).
     *
     * @return string
     */
    public function get_created_at(): string
    {
        return $this->timestamps->get_created_at();
    }
    /**
     * Updated at (UTC MySQL datetime).
     *
     * @return string
     */
    public function get_updated_at(): string
    {
        return $this->timestamps->get_updated_at();
    }
    /**
     * Copy with a new name.
     *
     * @param GuestName $name Name.
     */
    public function with_name(GuestName $name): self
    {
        return new self($this->identity->with_name($name), $this->contact, $this->record, $this->timestamps->with_updated_now());
    }
    /**
     * Copy with a new email.
     *
     * @param Email $email Email.
     */
    public function with_email(Email $email): self
    {
        return new self($this->identity->with_email($email), $this->contact, $this->record, $this->timestamps->with_updated_now());
    }
    /**
     * Copy with contact fields.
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
        return new self($this->identity, $this->contact->with_contact($phone, $address, $city, $postal_code, $residence_country_code, $nationality_code, $language_code, $date_of_birth, $gender), $this->record, $this->timestamps->with_updated_now());
    }
    /**
     * Copy with notes.
     *
     * @param string|null $notes Notes.
     */
    public function with_notes(?string $notes): self
    {
        return new self($this->identity, $this->contact, $this->record->with_notes($notes), $this->timestamps->with_updated_now());
    }
    /**
     * Copy with explicit timestamps (tests).
     *
     * @param string $created_at Created at.
     * @param string $updated_at Updated at.
     */
    public function with_timestamps(string $created_at, string $updated_at): self
    {
        return new self($this->identity, $this->contact, $this->record, $this->timestamps->with_values($created_at, $updated_at));
    }
    /**
     * Copy with soft-delete timestamp.
     *
     * @param string|null $deleted_at Deleted at or null.
     */
    public function with_deleted_at(?string $deleted_at): self
    {
        return new self($this->identity, $this->contact, $this->record->with_deleted_at($deleted_at), $this->timestamps->with_updated_now());
    }
}
