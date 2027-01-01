<?php

/**
 * Guest REST controller helper utilities.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Rest\Guest\Support;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Guest\Entity\Guest;
/**
 * Shared helper utilities to keep GuestController focused on endpoint orchestration.
 */
final class GuestControllerHelper
{
    /**
     * Extract persisted guest ids from a list.
     *
     * @param array<int, Guest> $guests Guests.
     *
     * @return list<int>
     */
    public static function guest_ids(array $guests): array
    {
        $ids = array();
        foreach ($guests as $guest) {
            $id = $guest->get_id();
            if (null !== $id) {
                $ids[] = (int) $id;
            }
        }
        return $ids;
    }
    /**
     * Parse optional positive integer from query/body scalar.
     *
     * @param mixed $value Raw value.
     */
    public static function optional_positive_int($value): ?int
    {
        if (null === $value || '' === $value) {
            return null;
        }
        $parsed = (int) $value;
        return $parsed > 0 ? $parsed : null;
    }
    /**
     * Resolve WP user id from explicit body or email lookup.
     *
     * @param string   $email    Email.
     * @param int|null $explicit Explicit user id from payload.
     *
     * @return int|null
     */
    public static function resolve_wp_user_for_email(string $email, ?int $explicit): ?int
    {
        if (null !== $explicit && $explicit > 0) {
            return $explicit;
        }
        if (!\function_exists('get_user_by') && !\function_exists('AmeliaStayVendor\get_user_by')) {
            return null;
        }
        $user = \get_user_by('email', \trim(\strtolower($email)));
        if ($user instanceof \WP_User && $user->ID > 0) {
            return (int) $user->ID;
        }
        return null;
    }
}
