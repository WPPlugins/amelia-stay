<?php

/**
 * Whether guest data is encrypted in the database.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Options;

defined( 'ABSPATH' ) || exit;

/** Off by default; site code switches it on with a filter. */
final class GuestDataEncryption
{
    /**
     * Whether guest personal data and ID document numbers are encrypted when they are saved.
     *
     * Encrypted data stays readable when this is switched off again.
     */
    public static function enabled(): bool
    {
        /**
         * Filters whether guest personal data is encrypted in the database.
         *
         * Return true to encrypt names, contact details, addresses and ID document numbers each
         * time a guest is saved: `add_filter( 'ameliastay_encrypt_guest_data', '__return_true' );`
         * Back up the `ameliastay_pii_encryption_key` option: without it the data cannot be read.
         *
         * @param bool $encrypt False.
         */
        return (bool) \apply_filters('ameliastay_encrypt_guest_data', \false);
    }
}
