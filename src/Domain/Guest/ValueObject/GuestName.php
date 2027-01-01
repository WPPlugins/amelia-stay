<?php

/**
 * Guest first and last name value object.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Guest\ValueObject;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\GuestException;
use AmeliaStay\Domain\Shared\ValueObject\ValueObject;
/**
 * Required first and last name (max 100 chars each).
 */
final class GuestName implements ValueObject
{
    /** Maximum length of each name part, in characters. */
    public const MAX_LEN = 100;
    /**
     * Trimmed first name.
     *
     * @var string
     */
    private string $first_name;
    /**
     * Trimmed last name.
     *
     * @var string
     */
    private string $last_name;
    /**
     * Constructor.
     *
     * @param string $first_name First name.
     * @param string $last_name  Last name.
     *
     * @throws GuestException When empty or too long.
     */
    public function __construct(string $first_name, string $last_name)
    {
        $first_name = \trim($first_name);
        $last_name = \trim($last_name);
        self::validate_part($first_name, 'first_name');
        self::validate_part($last_name, 'last_name');
        $this->first_name = $first_name;
        $this->last_name = $last_name;
    }
    /**
     * Validate one name part and identify the field for API clients.
     *
     * @param string $value Trimmed name part.
     * @param string $field Payload field.
     * @throws GuestException When empty or too long.
     */
    private static function validate_part(string $value, string $field): void
    {
        $reason = '' === $value ? 'required' : 'too_long';
        if ('' !== $value && self::MAX_LEN >= \mb_strlen($value, 'UTF-8')) {
            return;
        }
        throw new GuestException('required' === $reason ? 'First and last name are required.' : 'Name parts may not exceed 100 characters.', 'ameliastay_guest_validation_failed', 422, array('field' => \esc_html($field), 'reason' => \esc_html($reason)));
    }
    /**
     * First name.
     *
     * @return string
     */
    public function get_first_name(): string
    {
        return $this->first_name;
    }
    /**
     * Last name.
     *
     * @return string
     */
    public function get_last_name(): string
    {
        return $this->last_name;
    }
    /**
     * Combined full name for display.
     *
     * @return string
     */
    public function get_full_name(): string
    {
        return \trim($this->first_name . ' ' . $this->last_name);
    }
    /**
     * Structural equality.
     *
     * @param object $other Other.
     */
    public function equals(object $other): bool
    {
        return $other instanceof self && $this->first_name === $other->first_name && $this->last_name === $other->last_name;
    }
}
