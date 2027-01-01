<?php

/**
 * Resolves the guest record for a staff-created booking.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\Command\AdminBookingCommand;
use AmeliaStay\Domain\Exception\GuestException;
use AmeliaStay\Domain\Exception\BookingException;
use AmeliaStay\Domain\Guest\Entity\Guest;
use AmeliaStay\Domain\Guest\Entity\GuestData;
use AmeliaStay\Domain\Guest\Repository\GuestRepositoryInterface;
use AmeliaStay\Domain\Guest\ValueObject\Email;
use AmeliaStay\Domain\Guest\ValueObject\GuestName;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use InvalidArgumentException;
/**
 * Links an existing guest picked in the booking form, or finds-or-creates one by email.
 */
final class AdminBookingGuestResolver
{
    /**
     * @var GuestRepositoryInterface
     */
    private GuestRepositoryInterface $guests;
    /**
     * Constructor.
     *
     * @param GuestRepositoryInterface $guests Guest persistence.
     */
    public function __construct(GuestRepositoryInterface $guests)
    {
        $this->guests = $guests;
    }
    /**
     * Return the guest the booking belongs to.
     *
     * When staff picked an existing guest, the name, email and phone from the form
     * are saved to that guest record. Otherwise the guest is found or created by email.
     *
     * @param AdminBookingCommand $cmd Booking command.
     *
     * @throws GuestException When the picked guest is missing or the new email belongs to another guest.
     */
    public function resolve(AdminBookingCommand $cmd): Guest
    {
        if (null === $cmd->guest_id && null !== $cmd->guest_match_id) {
            return $this->resolve_reviewed_email($cmd);
        }
        if (null === $cmd->guest_id) {
            return $this->guests->find_or_create_by_email($cmd->guest_data);
        }
        $guest = $this->guests->find_by_id(new EntityId($cmd->guest_id));
        if (null === $guest) {
            throw GuestException::not_found();
        }
        $updated = $this->with_booking_details($guest, $cmd->guest_data);
        return $updated === $guest ? $guest : $this->guests->save($updated);
    }
    /**
     * Recheck the dialog's email decision inside the booking transaction.
     *
     * @param AdminBookingCommand $cmd Reviewed payload.
     * @throws BookingException When the reviewed match changed or the email is reserved.
     */
    private function resolve_reviewed_email(AdminBookingCommand $cmd): Guest
    {
        $email = \strtolower(\trim($cmd->guest_data->email));
        $guest = '' !== $email ? $this->guests->find_by_email($email) : null;
        if (((($nullsafeVariable1 = $guest) ? $nullsafeVariable1->get_id() : null) ?? 0) !== $cmd->guest_match_id) {
            throw new BookingException('The guest matching this email has changed. Check the guest details again before saving.', 'ameliastay_booking_guest_match_changed');
        }
        if (null !== $guest) {
            return $guest;
        }
        try {
            $guest = $this->guests->find_or_create_by_email($cmd->guest_data, 0);
        } catch (GuestException $exception) {
            $failure = new BookingException($exception->getMessage(), $exception->get_error_code(), $exception->get_http_status(), $exception->get_data(), $exception);
            throw $failure;
        }
        return $guest;
    }
    /**
     * Apply the name, email and phone entered in the booking form.
     *
     * Blank email or phone keeps the stored value, so a booking never erases guest contact data.
     *
     * @param Guest     $guest Existing guest.
     * @param GuestData $data  Guest details from the booking form.
     *
     * @throws GuestException When the new email belongs to another guest.
     */
    private function with_booking_details(Guest $guest, GuestData $data): Guest
    {
        $name = $guest->get_name();
        if ($name->get_first_name() !== $data->first_name || $name->get_last_name() !== $data->last_name) {
            $guest = $guest->with_name(new GuestName($data->first_name, $data->last_name));
        }
        $guest = $this->with_email($guest, $data->email);
        return $this->with_phone($guest, ($nullsafeVariable2 = $data->extras) ? $nullsafeVariable2->phone : null);
    }
    /**
     * Apply a changed email after checking it is not used by another guest.
     *
     * @param Guest  $guest Guest.
     * @param string $email Email from the booking form.
     *
     * @throws GuestException When the email is invalid or belongs to another guest.
     */
    private function with_email(Guest $guest, string $email): Guest
    {
        $email = \trim($email);
        if ('' === $email || \strtolower($email) === \strtolower($guest->get_email()->get_value())) {
            return $guest;
        }
        $other = $this->guests->find_by_email($email);
        if (null !== $other && $other->get_id() !== $guest->get_id()) {
            throw GuestException::email_exists();
        }
        try {
            return $guest->with_email(new Email($email));
        } catch (InvalidArgumentException $exception) {
            throw GuestException::invalid_email();
        }
    }
    /**
     * Apply a changed phone, keeping every other contact field.
     *
     * @param Guest       $guest Guest.
     * @param string|null $phone Phone from the booking form.
     */
    private function with_phone(Guest $guest, ?string $phone): Guest
    {
        $phone = null !== $phone ? \trim($phone) : '';
        if ('' === $phone || $phone === $guest->get_phone()) {
            return $guest;
        }
        $compliance = $guest->get_compliance_details();
        return $guest->with_contact($phone, $guest->get_address(), $guest->get_city(), $guest->get_postal_code(), $compliance->residence_country_code, $compliance->nationality_code, $guest->get_language_code(), $compliance->date_of_birth, $compliance->gender);
    }
}
