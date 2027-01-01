<?php

/**
 * Booking lifecycle status.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Booking\ValueObject;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\BookingException;
use AmeliaStay\Domain\Shared\ValueObject\ValueObject;
use InvalidArgumentException;
/**
 * Backed enum for booking status (DB/API string values).
 */
final class BookingStatus extends \AmeliaStay\Support\BackedEnum implements ValueObject
{
    public static function Pending()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('Pending', 'pending');
        }
        return $instance;
    }
    public static function Tentative()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('Tentative', 'tentative');
        }
        return $instance;
    }
    public static function Confirmed()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('Confirmed', 'confirmed');
        }
        return $instance;
    }
    public static function CheckedIn()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('CheckedIn', 'checked_in');
        }
        return $instance;
    }
    public static function CheckedOut()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('CheckedOut', 'checked_out');
        }
        return $instance;
    }
    public static function Cancelled()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('Cancelled', 'cancelled');
        }
        return $instance;
    }
    public static function NoShow()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('NoShow', 'no_show');
        }
        return $instance;
    }
    public static function cases(): array
    {
        return [self::Pending(), self::Tentative(), self::Confirmed(), self::CheckedIn(), self::CheckedOut(), self::Cancelled(), self::NoShow()];
    }
    /**
     * Allowed transitions keyed by current status value.
     *
     * @var array<string, list<string>>
     */
    private const TRANSITIONS = array('pending' => array('tentative', 'confirmed', 'cancelled'), 'tentative' => array('confirmed', 'cancelled'), 'confirmed' => array('checked_in', 'cancelled', 'no_show'), 'checked_in' => array('checked_out'), 'checked_out' => array(), 'cancelled' => array(), 'no_show' => array());
    /**
     * Create from a raw string value.
     *
     * @param string $value Raw booking status string.
     *
     * @throws InvalidArgumentException When the value is not valid.
     */
    public static function from_string(string $value): self
    {
        $v = self::tryFrom(\trim($value));
        if (null === $v) {
            throw new InvalidArgumentException('Invalid booking status: ' . \esc_html($value));
        }
        return $v;
    }
    /**
     * Checked-in booking status.
     *
     * @return self
     */
    public static function checked_in(): self
    {
        return self::CheckedIn();
    }
    /**
     * Checked-out booking status.
     *
     * @return self
     */
    public static function checked_out(): self
    {
        return self::CheckedOut();
    }
    /**
     * No-show booking status.
     *
     * @return self
     */
    public static function no_show(): self
    {
        return self::NoShow();
    }
    /**
     * Validated status slug for persistence/API.
     */
    public function value(): string
    {
        return $this->value;
    }
    /**
     * Whether the given target status is reachable from this status.
     *
     * @param self $target Target status.
     *
     * @return bool
     */
    public function can_transition_to(self $target): bool
    {
        return \in_array($target->value, self::TRANSITIONS[$this->value], \true);
    }
    /**
     * Whether staff may record money received for this booking (AMST-117 / AMST-181).
     *
     * Active stays collect their balance; cancelled and no-show bookings collect an unpaid fee.
     */
    public function accepts_recorded_payment(): bool
    {
        return \in_array($this, array(self::Confirmed(), self::CheckedIn(), self::Cancelled(), self::NoShow()), \true);
    }
    /**
     * Guard a transition before any work that depends on it.
     *
     * @param self $target Target status.
     *
     * @throws BookingException When the target is not reachable from this status.
     */
    public function assert_can_transition_to(self $target): void
    {
        if ($this->can_transition_to($target)) {
            return;
        }
        throw new BookingException(\sprintf('Cannot transition booking from "%s" to "%s".', \esc_html($this->value), \esc_html($target->value)), 'ameliastay_booking_invalid_transition', 422);
    }
    /**
     * List of reachable status slugs from the current one.
     *
     * @return list<string>
     */
    public function transitions(): array
    {
        return self::TRANSITIONS[$this->value];
    }
    /**
     * Structural equality comparison.
     *
     * @param object $other Other value.
     *
     * @return bool
     */
    public function equals(object $other): bool
    {
        return $other instanceof self && $this === $other;
    }
}
