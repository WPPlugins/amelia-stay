<?php

/**
 * Find-or-create by email fingerprint (extracted from WpdbGuestRepository for PHPMD).
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Guest;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\GuestException;
use AmeliaStay\Domain\Guest\Entity\Guest;
use AmeliaStay\Domain\Guest\Entity\GuestData;
use AmeliaStay\Domain\Guest\Entity\GuestExtras;
use AmeliaStay\Domain\Guest\ValueObject\Email;
use Closure;
/**
 * Coordinates fingerprint lookup, merge, and insert paths.
 */
final class GuestFindOrCreateService
{
    /**
     * @var WpdbGuestRepository
     */
    private \AmeliaStay\Infrastructure\Persistence\Guest\WpdbGuestRepository $repo;
    /**
     * @var Closure
     */
    private Closure $map_row;
    /**
     * Constructor.
     *
     * @param WpdbGuestRepository $repo    Owning repository.
     * @param Closure             $map_row Maps DB row to entity.
     */
    public function __construct(\AmeliaStay\Infrastructure\Persistence\Guest\WpdbGuestRepository $repo, Closure $map_row)
    {
        $this->repo = $repo;
        $this->map_row = $map_row;
    }
    /**
     * Find or insert by email fingerprint; merges sparse fields when existing.
     *
     * @param GuestData $data Payload.
     * @param int|null  $expected_guest_id Reviewed match; zero requires a new guest.
     *
     * @throws GuestException          When email is invalid.
     */
    public function execute(GuestData $data, ?int $expected_guest_id = null): Guest
    {
        $email_plain = $this->validated_email_plain($data->email);
        if ('' === $email_plain) {
            return $this->repo->save($this->new_guest_entity($data, $email_plain));
        }
        $row = $this->repo->guest_row_by_email_fingerprint($email_plain);
        if (null !== $expected_guest_id && (int) ($row['id'] ?? 0) !== $expected_guest_id) {
            throw new GuestException('The guest matching this email has changed. Check the guest details again before saving.', 'ameliastay_booking_guest_match_changed', 409);
        }
        if (null !== $row) {
            return $this->repo->save($this->guest_from_existing_row($row, $data, $email_plain));
        }
        return $this->repo->save($this->new_guest_entity($data, $email_plain));
    }
    /**
     * Validate email and return normalized plain string.
     *
     * @param string $email Email input.
     *
     * @return string
     *
     * @throws GuestException When email is invalid.
     */
    private function validated_email_plain(string $email): string
    {
        try {
            $email_vo = new Email($email);
        } catch (\InvalidArgumentException $e) {
            throw GuestException::invalid_email();
        }
        return $email_vo->get_value();
    }
    /**
     * Hydrate and merge an existing guest row for find-or-create.
     *
     * @param array<string, mixed> $row         DB row.
     * @param GuestData            $data        Incoming payload.
     * @param string               $email_plain Normalized email.
     *
     * @return Guest
     */
    private function guest_from_existing_row(array $row, GuestData $data, string $email_plain): Guest
    {
        $map = $this->map_row;
        $guest = $map($row);
        $guest = \AmeliaStay\Infrastructure\Persistence\Guest\GuestSparseFieldMerge::merge($guest, $data);
        $wp = \AmeliaStay\Infrastructure\Persistence\Guest\GuestWpUserResolver::resolve($data, $email_plain);
        if (null !== $wp && $wp !== $guest->get_wp_user_id()) {
            return $guest->with_wp_user_id($wp);
        }
        return $guest;
    }
    /**
     * Build a new unsaved guest for the insert path.
     *
     * @param GuestData $data        Payload.
     * @param string    $email_plain Normalized email.
     *
     * @return Guest
     */
    private function new_guest_entity(GuestData $data, string $email_plain): Guest
    {
        $wp_user = \AmeliaStay\Infrastructure\Persistence\Guest\GuestWpUserResolver::resolve($data, $email_plain);
        $create = new GuestData($data->first_name, $data->last_name, $data->email, GuestExtras::for_find_or_create($data->extras, $wp_user));
        return Guest::create($create);
    }
}
