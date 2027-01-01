<?php

/**
 * Applies validated JSON patches to a {@see Guest} entity.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Rest\Guest\Support;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\GuestException;
use AmeliaStay\Domain\Guest\Entity\Guest;
use AmeliaStay\Domain\Guest\ValueObject\Address;
use AmeliaStay\Domain\Guest\ValueObject\Email;
use AmeliaStay\Domain\Guest\ValueObject\GuestName;
use InvalidArgumentException;
/**
 * Reduces cyclomatic complexity on the REST controller.
 */
final class GuestPatchApplier
{
    /**
     * Apply a partial update from validated JSON.
     *
     * @param Guest                $guest Current guest.
     * @param array<string, mixed> $patch Patch from builder.
     *
     * @return Guest
     *
     * @throws GuestException When email is invalid.
     */
    public function apply(Guest $guest, array $patch): Guest
    {
        $guest = $this->apply_name($guest, $patch);
        $guest = $this->apply_email($guest, $patch);
        $guest = $this->apply_contact_block($guest, $patch);
        $guest = $this->apply_notes($guest, $patch);
        return $this->apply_wp_user($guest, $patch);
    }
    /**
     * Apply optional first and last name from patch.
     *
     * @param Guest                $guest Guest.
     * @param array<string, mixed> $patch Patch.
     *
     * @return Guest
     */
    private function apply_name(Guest $guest, array $patch): Guest
    {
        $first = $guest->get_name()->get_first_name();
        $last = $guest->get_name()->get_last_name();
        if (isset($patch['first_name'])) {
            $first = (string) $patch['first_name'];
        }
        if (isset($patch['last_name'])) {
            $last = (string) $patch['last_name'];
        }
        return $guest->with_name(new GuestName($first, $last));
    }
    /**
     * Apply email change when present in patch.
     *
     * @param Guest                $guest Guest.
     * @param array<string, mixed> $patch Patch.
     *
     * @return Guest
     *
     * @throws GuestException When email is invalid.
     */
    private function apply_email(Guest $guest, array $patch): Guest
    {
        if (!isset($patch['email'])) {
            return $guest;
        }
        try {
            return $guest->with_email(new Email((string) $patch['email']));
        } catch (InvalidArgumentException $e) {
            throw GuestException::invalid_email();
        }
    }
    /**
     * Merge phone, address, and location fields from patch.
     *
     * @param Guest                $guest Guest.
     * @param array<string, mixed> $patch Patch.
     *
     * @return Guest
     */
    private function apply_contact_block(Guest $guest, array $patch): Guest
    {
        $addr = $this->patch_address_from_guest($guest->get_address(), $patch);
        $compliance = $guest->get_compliance_details();
        return $guest->with_contact($this->patch_optional_field($guest->get_phone(), $patch, 'phone'), $addr, $this->patch_optional_field($guest->get_city(), $patch, 'city'), $this->patch_optional_field($guest->get_postal_code(), $patch, 'postal_code'), $this->patch_optional_field($compliance->residence_country_code, $patch, 'residence_country_code'), $this->patch_optional_field($compliance->nationality_code, $patch, 'nationality_code'), $this->patch_optional_field($guest->get_language_code(), $patch, 'language_code'), $this->patch_optional_field($compliance->date_of_birth, $patch, 'date_of_birth'), $this->patch_optional_field($compliance->gender, $patch, 'gender'));
    }
    /**
     * Replace a scalar contact field when present in patch.
     *
     * @param mixed                $current Current value.
     * @param array<string, mixed> $patch   Patch.
     * @param string               $key     Field key.
     *
     * @return mixed
     */
    private function patch_optional_field($current, array $patch, string $key)
    {
        if (!\array_key_exists($key, $patch)) {
            return $current;
        }
        return $patch[$key];
    }
    /**
     * Merge address lines from patch into an Address value object.
     *
     * @param Address|null         $addr  Current address.
     * @param array<string, mixed> $patch Patch.
     */
    private function patch_address_from_guest(?Address $addr, array $patch): ?Address
    {
        if (!\array_key_exists('address_line1', $patch) && !\array_key_exists('address_line2', $patch)) {
            return $addr;
        }
        $l1 = \array_key_exists('address_line1', $patch) ? $patch['address_line1'] : (null !== $addr ? $addr->get_line1() : null);
        $l2 = \array_key_exists('address_line2', $patch) ? $patch['address_line2'] : (null !== $addr ? $addr->get_line2() : null);
        $next = new Address($l1, $l2);
        if (null === $next->get_line1() && null === $next->get_line2()) {
            return null;
        }
        return $next;
    }
    /**
     * Apply notes when the key is present in patch.
     *
     * @param Guest                $guest Guest.
     * @param array<string, mixed> $patch Patch.
     *
     * @return Guest
     */
    private function apply_notes(Guest $guest, array $patch): Guest
    {
        if (!\array_key_exists('notes', $patch)) {
            return $guest;
        }
        return $guest->with_notes($patch['notes']);
    }
    /**
     * Apply linked WordPress user id when present in patch.
     *
     * @param Guest                $guest Guest.
     * @param array<string, mixed> $patch Patch.
     *
     * @return Guest
     */
    private function apply_wp_user(Guest $guest, array $patch): Guest
    {
        if (!\array_key_exists('wp_user_id', $patch)) {
            return $guest;
        }
        $wp = $patch['wp_user_id'];
        return $guest->with_wp_user_id(null !== $wp && $wp > 0 ? (int) $wp : null);
    }
}
