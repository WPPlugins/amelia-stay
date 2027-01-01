<?php

/**
 * Guest contact input validation before persistence.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Rest\Guest\Support;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\GuestException;
use AmeliaStay\Domain\Guest\ValueObject\GuestName;
use AmeliaStay\Domain\Guest\ValueObject\Email;
use InvalidArgumentException;
use AmeliaStay\Infrastructure\WP\Rest\RequestValidation;
use WP_Error;
use WP_REST_Request;
use AmeliaStayVendor\libphonenumber\NumberParseException;
use AmeliaStayVendor\libphonenumber\PhoneNumberUtil;
/**
 * Reject invalid guest identity and contact values with field-level errors.
 */
final class GuestContactValidator
{
    /**
     * Remove the separators people type in phone numbers: spaces, parentheses, dots and hyphens.
     *
     * @param string $value Sanitized phone.
     */
    public static function normalize_phone(string $value): string
    {
        return (string) \preg_replace('/[\s().-]+/', '', $value);
    }
    /**
     * Validate callback for a required phone REST arg (public booking confirm).
     *
     * @param mixed           $value   Raw value.
     * @param WP_REST_Request $request Request.
     * @param string          $param   Arg name.
     *
     * @return true|WP_Error
     */
    public static function required_phone_arg($value, WP_REST_Request $request, string $param)
    {
        unset($request, $param);
        if (!\is_string($value)) {
            return new WP_Error('ameliastay_guest_invalid_phone', self::invalid_phone_message());
        }
        $phone = self::normalize_phone(RequestValidation::text($value));
        if ('' === $phone) {
            return new WP_Error('ameliastay_guest_phone_required', \__('Enter a phone number.', 'amelia-stay'));
        }
        return self::valid_phone($phone) ? \true : new WP_Error('ameliastay_guest_invalid_phone', self::invalid_phone_message());
    }
    /**
     * Sanitize callback for the phone REST arg: the number as it is stored.
     *
     * @param mixed $value Raw value, already validated.
     */
    public static function sanitize_phone_arg($value): string
    {
        return self::normalize_phone(RequestValidation::text(\is_string($value) ? $value : ''));
    }
    /** Message for a phone that fails the rules. */
    private static function invalid_phone_message(): string
    {
        return \__('Enter a valid international phone number.', 'amelia-stay');
    }
    /**
     * Validate callback for a required guest name part (`first_name`, `last_name`) on public booking confirm.
     *
     * Checks the value the controller stores: sanitize_text_field(), then the domain GuestName rule.
     *
     * @param mixed           $value   Raw value.
     * @param WP_REST_Request $request Request.
     * @param string          $param   Arg name.
     *
     * @return true|WP_Error
     */
    public static function required_name_arg($value, WP_REST_Request $request, string $param)
    {
        unset($request);
        $name = \is_string($value) ? RequestValidation::text($value) : '';
        if ('' === $name) {
            $message = 'last_name' === $param ? \__('Enter a last name.', 'amelia-stay') : \__('Enter a first name.', 'amelia-stay');
            return new WP_Error('ameliastay_guest_name_required', $message);
        }
        if (\mb_strlen($name, 'UTF-8') > GuestName::MAX_LEN) {
            return new WP_Error('ameliastay_guest_name_too_long', \sprintf(
                /* translators: %d: maximum number of characters. */
                \__('Use %d characters or fewer.', 'amelia-stay'),
                GuestName::MAX_LEN
            ));
        }
        return \true;
    }
    /**
     * Validate callback for the required guest email REST arg (public booking confirm).
     *
     * Valid when the trimmed value passes the domain Email rule and sanitize_email() returns it
     * unchanged, so the sanitizer can never turn it into another address.
     *
     * @param mixed           $value   Raw value.
     * @param WP_REST_Request $request Request.
     * @param string          $param   Arg name.
     *
     * @return true|WP_Error
     */
    public static function required_email_arg($value, WP_REST_Request $request, string $param)
    {
        unset($request, $param);
        if (!\is_string($value)) {
            return self::invalid_email_error();
        }
        $email = \trim($value);
        if ('' === $email) {
            return new WP_Error('ameliastay_guest_email_required', \__('Enter an email address.', 'amelia-stay'));
        }
        return self::valid_email($email) ? \true : self::invalid_email_error();
    }
    /**
     * Domain email rule, and no change by the WordPress sanitizer.
     *
     * @param string $email Trimmed, non-empty email.
     */
    private static function valid_email(string $email): bool
    {
        try {
            new Email($email);
        } catch (InvalidArgumentException $exception) {
            return \false;
        }
        return \sanitize_email($email) === $email;
    }
    /** Error for an email that fails the rules; same code as the admin guest form. */
    private static function invalid_email_error(): WP_Error
    {
        return new WP_Error('ameliastay_guest_invalid_email', \__('The email address is not valid.', 'amelia-stay'));
    }
    /**
     * Validate a sanitized optional contact field.
     *
     * @param string $field Field name.
     * @param string $value Sanitized value.
     * @throws GuestException When the value cannot be stored.
     */
    public static function validate(string $field, string $value): void
    {
        if ('phone' === $field && '' !== $value && !self::valid_phone($value)) {
            throw new GuestException(\esc_html__('Enter a valid international phone number.', 'amelia-stay'), 'ameliastay_guest_invalid_phone', 422, array('field' => \esc_html($field)));
        }
        if (\in_array($field, array('address_line1', 'address_line2'), \true) && \mb_strlen($value) > 255) {
            throw new GuestException(\esc_html__('Use 255 characters or fewer.', 'amelia-stay'), 'ameliastay_guest_field_too_long', 422, array('field' => \esc_html($field)));
        }
    }
    /**
     * Check international phone syntax and, from PHP 8.1, country numbering metadata.
     *
     * The metadata library (libphonenumber-for-php-lite) requires PHP 8.1, and the plugin ships
     * it unconverted, while the plugin itself runs on PHP 7.4. Below PHP 8.1 it must never be
     * loaded, so the E.164 syntax check is the whole validation there.
     *
     * @param string $value          Phone number.
     * @param int    $php_version_id PHP version as PHP_VERSION_ID; a parameter so tests cover both paths.
     */
    private static function valid_phone(string $value, int $php_version_id = \PHP_VERSION_ID): bool
    {
        if (1 !== \preg_match('/^\+[1-9][0-9]{6,14}$/D', $value)) {
            return \false;
        }
        if ($php_version_id < 80100) {
            return \true;
        }
        try {
            $parser = PhoneNumberUtil::getInstance();
            return $parser->isValidNumber($parser->parse($value));
        } catch (NumberParseException $exception) {
            return \false;
        }
    }
}
