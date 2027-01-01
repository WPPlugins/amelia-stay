<?php

/**
 * Builds new {@see Guest} aggregates from create payloads.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Guest\Entity;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\GuestException;
use AmeliaStay\Domain\Guest\ValueObject\Address;
use AmeliaStay\Domain\Guest\ValueObject\Email;
use AmeliaStay\Domain\Guest\ValueObject\GuestName;
use InvalidArgumentException;
/**
 * Factory extracted from {@see Guest} to satisfy PHPMD complexity limits.
 */
final class GuestAggregateFactory
{
    /**
     * Create a new unsaved guest from signup data.
     *
     * @param GuestData $data Input.
     *
     * @throws GuestException          When email is invalid.
     */
    public static function create_new(\AmeliaStay\Domain\Guest\Entity\GuestData $data): \AmeliaStay\Domain\Guest\Entity\Guest
    {
        $email = self::email_from_signup($data->email);
        $name = new GuestName($data->first_name, $data->last_name);
        $now = \gmdate('Y-m-d H:i:s');
        return new \AmeliaStay\Domain\Guest\Entity\Guest(self::identity_for_new($name, $email, $data->extras), self::contact_for_new($data->extras), self::record_for_new($data->extras), new \AmeliaStay\Domain\Guest\Entity\GuestTimestamps($now, $now));
    }
    /**
     * Parse signup email into a value object.
     *
     * @param string $raw Email string.
     *
     * @return Email
     *
     * @throws GuestException When email is invalid.
     */
    private static function email_from_signup(string $raw): Email
    {
        try {
            return new Email($raw);
        } catch (InvalidArgumentException $e) {
            throw GuestException::invalid_email();
        }
    }
    /**
     * Identity slice for a new guest row.
     *
     * @param GuestName        $name        Name.
     * @param Email            $email       Email.
     * @param GuestExtras|null $extras      Optional extras.
     */
    private static function identity_for_new(GuestName $name, Email $email, ?\AmeliaStay\Domain\Guest\Entity\GuestExtras $extras): \AmeliaStay\Domain\Guest\Entity\GuestIdentity
    {
        return new \AmeliaStay\Domain\Guest\Entity\GuestIdentity(null, ($nullsafeVariable1 = $extras) ? $nullsafeVariable1->wp_user_id : null, $name, $email);
    }
    /**
     * Contact slice for a new guest row.
     *
     * @param GuestExtras|null $extras Optional extras.
     */
    private static function contact_for_new(?\AmeliaStay\Domain\Guest\Entity\GuestExtras $extras): \AmeliaStay\Domain\Guest\Entity\GuestContactProfile
    {
        $address = new Address(($nullsafeVariable2 = $extras) ? $nullsafeVariable2->address_line1 : null, ($nullsafeVariable3 = $extras) ? $nullsafeVariable3->address_line2 : null);
        $addr = null !== $address->get_line1() || null !== $address->get_line2() ? $address : null;
        $residence = null;
        if (null !== $extras && null !== (($nullsafeVariable4 = $extras->compliance) ? $nullsafeVariable4->residence_country_code : null)) {
            $residence = \strtoupper(\trim($extras->compliance->residence_country_code));
            $residence = '' !== $residence ? $residence : null;
        }
        $nationality = null;
        if (null !== $extras && null !== (($nullsafeVariable5 = $extras->compliance) ? $nullsafeVariable5->nationality_code : null)) {
            $nationality = \strtoupper(\trim($extras->compliance->nationality_code));
            $nationality = '' !== $nationality ? $nationality : null;
        }
        return new \AmeliaStay\Domain\Guest\Entity\GuestContactProfile(($nullsafeVariable6 = $extras) ? $nullsafeVariable6->phone : null, $addr, ($nullsafeVariable7 = $extras) ? $nullsafeVariable7->city : null, ($nullsafeVariable8 = $extras) ? $nullsafeVariable8->postal_code : null, $residence, $nationality, ($nullsafeVariable9 = $extras) ? $nullsafeVariable9->language_code : null, ($nullsafeVariable10 = ($nullsafeVariable13 = $extras) ? $nullsafeVariable13->compliance : null) ? $nullsafeVariable10->date_of_birth : null, ($nullsafeVariable11 = ($nullsafeVariable14 = $extras) ? $nullsafeVariable14->compliance : null) ? $nullsafeVariable11->gender : null);
    }
    /**
     * Notes slice for a new guest row.
     *
     * @param GuestExtras|null $extras Optional extras.
     */
    private static function record_for_new(?\AmeliaStay\Domain\Guest\Entity\GuestExtras $extras): \AmeliaStay\Domain\Guest\Entity\GuestNotesAndFlags
    {
        return new \AmeliaStay\Domain\Guest\Entity\GuestNotesAndFlags(($nullsafeVariable12 = $extras) ? $nullsafeVariable12->notes : null, \false, null);
    }
}
