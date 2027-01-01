<?php

/**
 * Resolves linked WordPress user for guest payloads.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Guest;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Guest\Entity\GuestData;
/**
 * Explicit wp_user_id or email lookup fallback.
 */
final class GuestWpUserResolver
{
    /**
     * Resolve linked WordPress user from explicit id or email match.
     *
     * @param GuestData $data        Payload.
     * @param string    $email_plain Normalized email.
     *
     * @return int|null
     */
    public static function resolve(GuestData $data, string $email_plain): ?int
    {
        $explicit = null !== $data->extras ? $data->extras->wp_user_id : null;
        if (null !== $explicit && $explicit > 0) {
            return $explicit;
        }
        if ('' === $email_plain || !\function_exists('get_user_by') && !\function_exists('AmeliaStayVendor\get_user_by')) {
            return null;
        }
        $user = \get_user_by('email', $email_plain);
        if ($user instanceof \WP_User && $user->ID > 0) {
            return (int) $user->ID;
        }
        return null;
    }
}
