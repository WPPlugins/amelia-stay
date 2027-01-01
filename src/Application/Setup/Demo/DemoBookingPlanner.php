<?php

/**
 * The demo bookings, as a plan.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Setup\Demo;

defined( 'ABSPATH' ) || exit;

use DateTimeImmutable;
use InvalidArgumentException;
/**
 * A bookings plan is a list of stays given as offsets from the day it is seeded, so the same plan
 * fills the calendar on any day. The built-in plan has ten stays spread from today to three weeks
 * ahead, over the three demo room types, so the calendar, the dashboard and the guest list have
 * something to show; a demo site can bring its own. Pure. Every guest has an `example.com` address,
 * which is never delivered.
 *
 * A row: `type` (index into the property's room types, wrapping), `arrival` (days from today, 0 or
 * more: the booking form takes no arrival before today), `nights` (1 or more), `adults` (1 or
 * more), `children` (0 or more), `first_name`, `last_name` and `outcome` (one of the OUTCOME_*).
 */
final class DemoBookingPlanner
{
    /**
     * Accented forms of each ASCII letter, for guest e-mail addresses.
     */
    private const ACCENTED_LETTERS = array('a' => 'àáâãäåāą', 'A' => 'ÀÁÂÃÄÅĀĄ', 'c' => 'çćč', 'C' => 'ÇĆČ', 'd' => 'ďđ', 'D' => 'ĎĐ', 'e' => 'èéêëēęě', 'E' => 'ÈÉÊËĒĘĚ', 'i' => 'ìíîï', 'I' => 'ÌÍÎÏ', 'l' => 'ł', 'L' => 'Ł', 'n' => 'ñńň', 'N' => 'ÑŃŇ', 'o' => 'òóôõöøő', 'O' => 'ÒÓÔÕÖØŐ', 'r' => 'ř', 'R' => 'Ř', 's' => 'śš', 'S' => 'ŚŠ', 't' => 'ť', 'T' => 'Ť', 'u' => 'ùúûüůű', 'U' => 'ÙÚÛÜŮŰ', 'y' => 'ýÿ', 'Y' => 'Ý', 'z' => 'źżž', 'Z' => 'ŹŻŽ');
    /** What becomes of a stay once created: left as confirmed, checked in, or cancelled. */
    public const OUTCOME_CONFIRMED = 'confirmed';
    public const OUTCOME_CHECKED_IN = 'checked_in';
    public const OUTCOME_CANCELLED = 'cancelled';
    public const OUTCOMES = array(self::OUTCOME_CONFIRMED, self::OUTCOME_CHECKED_IN, self::OUTCOME_CANCELLED);
    /** Longest stay a row may ask for. */
    public const MAX_NIGHTS = 60;
    /** Furthest arrival a row may ask for, in days from today. */
    public const MAX_ARRIVAL = 365;
    /**
     * The built-in plan, in creation order.
     *
     * @param DateTimeImmutable $today The business date the demo is installed on (midnight UTC).
     *
     * @return list<array{type:int,check_in:DateTimeImmutable,check_out:DateTimeImmutable,adults:int,children:int,first_name:string,last_name:string,email:string,outcome:string}>
     */
    public static function plan(DateTimeImmutable $today): array
    {
        return self::stays($today, self::rows());
    }
    /**
     * The built-in plan as rows.
     *
     * @return list<array{type:int,arrival:int,nights:int,adults:int,children:int,first_name:string,last_name:string,outcome:string}>
     */
    public static function rows(): array
    {
        $stays = array(
            // type index, days from today, nights, adults, children, first name, last name, outcome.
            // The booking form takes no arrival before today: guests in house arrived today.
            array(0, 0, 3, 2, 0, 'Emma', 'Johnson', self::OUTCOME_CHECKED_IN),
            array(2, 0, 5, 2, 2, 'Sophie', 'Martin', self::OUTCOME_CHECKED_IN),
            array(1, 0, 2, 2, 1, 'Luca', 'Rossi', self::OUTCOME_CONFIRMED),
            array(0, 1, 2, 1, 0, 'Noah', 'Schmidt', self::OUTCOME_CONFIRMED),
            array(1, 2, 3, 2, 0, 'Olivia', 'Brown', self::OUTCOME_CONFIRMED),
            array(0, 3, 2, 2, 0, 'Mateo', 'García', self::OUTCOME_CANCELLED),
            array(2, 5, 4, 3, 1, 'Mia', 'Nielsen', self::OUTCOME_CONFIRMED),
            array(1, 9, 2, 2, 0, 'Liam', 'Wilson', self::OUTCOME_CONFIRMED),
            array(0, 14, 3, 1, 0, 'Ana', 'Petrović', self::OUTCOME_CONFIRMED),
            array(2, 19, 2, 2, 1, 'Hiroshi', 'Tanaka', self::OUTCOME_CONFIRMED),
        );
        return array_map(static fn(array $stay): array => array('type' => $stay[0], 'arrival' => $stay[1], 'nights' => $stay[2], 'adults' => $stay[3], 'children' => $stay[4], 'first_name' => $stay[5], 'last_name' => $stay[6], 'outcome' => $stay[7]), $stays);
    }
    /**
     * A plan's rows, checked and normalized; nothing is dated yet, so a plan can be checked before
     * anything is deleted.
     *
     * @param array<int|string,mixed> $rows Rows as read from a plan file.
     *
     * @return list<array{type:int,arrival:int,nights:int,adults:int,children:int,first_name:string,last_name:string,outcome:string}>
     *
     * @throws InvalidArgumentException When a row is malformed; the message names the row.
     */
    public static function validate(array $rows): array
    {
        $valid = array();
        foreach (array_values($rows) as $index => $row) {
            if (!is_array($row)) {
                throw new InvalidArgumentException(\esc_html(sprintf('Bookings plan row %d is not an object.', $index)));
            }
            $valid[] = array('type' => self::whole($row, 'type', $index, 0, \PHP_INT_MAX), 'arrival' => self::whole($row, 'arrival', $index, 0, self::MAX_ARRIVAL), 'nights' => self::whole($row, 'nights', $index, 1, self::MAX_NIGHTS), 'adults' => self::whole($row, 'adults', $index, 1, 50), 'children' => self::whole($row, 'children', $index, 0, 50), 'first_name' => self::name($row, 'first_name', $index), 'last_name' => self::name($row, 'last_name', $index), 'outcome' => self::outcome($row, $index));
        }
        return $valid;
    }
    /**
     * A plan's rows dated from today, in creation order.
     *
     * @param DateTimeImmutable       $today The business date the plan is seeded on (midnight UTC).
     * @param array<int|string,mixed> $rows  Rows; see {@see self::validate()}.
     *
     * @return list<array{type:int,check_in:DateTimeImmutable,check_out:DateTimeImmutable,adults:int,children:int,first_name:string,last_name:string,email:string,outcome:string}>
     *
     * @throws InvalidArgumentException When a row is malformed.
     */
    public static function stays(DateTimeImmutable $today, array $rows): array
    {
        return array_map(static function (array $row) use ($today): array {
            $check_in = $today->modify(sprintf('+%d days', $row['arrival']));
            return array('type' => $row['type'], 'check_in' => $check_in, 'check_out' => $check_in->modify(sprintf('+%d days', $row['nights'])), 'adults' => $row['adults'], 'children' => $row['children'], 'first_name' => $row['first_name'], 'last_name' => $row['last_name'], 'email' => self::email($row['first_name'], $row['last_name']), 'outcome' => $row['outcome']);
        }, self::validate($rows));
    }
    /**
     * A whole number field within bounds.
     *
     * @param array<int|string,mixed> $row   Row.
     * @param string                  $key   Field.
     * @param int                     $index Row index, for the message.
     * @param int                     $min   Smallest allowed.
     * @param int                     $max   Largest allowed.
     *
     * @throws InvalidArgumentException When missing, not whole or out of bounds.
     */
    private static function whole(array $row, string $key, int $index, int $min, int $max): int
    {
        $value = $row[$key] ?? null;
        if (!is_int($value) || $value < $min || $value > $max) {
            throw new InvalidArgumentException(\esc_html(sprintf('Bookings plan row %d: "%s" must be a whole number from %d to %d.', $index, $key, $min, $max)));
        }
        return $value;
    }
    /**
     * A non-empty name field.
     *
     * @param array<int|string,mixed> $row   Row.
     * @param string                  $key   Field.
     * @param int                     $index Row index, for the message.
     *
     * @throws InvalidArgumentException When missing or empty.
     */
    private static function name(array $row, string $key, int $index): string
    {
        $value = $row[$key] ?? null;
        if (!is_string($value) || '' === trim($value)) {
            throw new InvalidArgumentException(\esc_html(sprintf('Bookings plan row %d: "%s" must be a non-empty string.', $index, $key)));
        }
        return trim($value);
    }
    /**
     * The outcome field.
     *
     * @param array<int|string,mixed> $row   Row.
     * @param int                     $index Row index, for the message.
     *
     * @throws InvalidArgumentException When not one of the outcomes.
     */
    private static function outcome(array $row, int $index): string
    {
        $value = $row['outcome'] ?? null;
        if (!in_array($value, self::OUTCOMES, \true)) {
            throw new InvalidArgumentException(\esc_html(sprintf('Bookings plan row %d: "outcome" must be one of %s.', $index, implode(', ', self::OUTCOMES))));
        }
        return (string) $value;
    }
    /**
     * `emma.johnson@example.com`: ASCII only, so every mailer accepts the address.
     *
     * @param string $first_name First name.
     * @param string $last_name  Last name.
     */
    private static function email(string $first_name, string $last_name): string
    {
        // iconv transliterates only under a UTF-8 LC_CTYPE, which PHP 8 sets and PHP 7.4 does not
        // (there "ć" becomes "?"), so common accented letters are mapped first.
        $ascii = strtr($first_name . '.' . $last_name, self::ascii_letters());
        $local = strtolower((string) preg_replace('/[^a-z.]/i', '', (string) iconv('UTF-8', 'ASCII//TRANSLIT', $ascii)));
        return $local . '@example.com';
    }
    /**
     * Accented Latin letters mapped to their ASCII spelling, independent of the process locale.
     *
     * @return array<string, string>
     */
    private static function ascii_letters(): array
    {
        $map = array('ß' => 'ss');
        foreach (self::ACCENTED_LETTERS as $ascii => $letters) {
            foreach ((array) preg_split('//u', $letters, -1, \PREG_SPLIT_NO_EMPTY) as $letter) {
                $map[(string) $letter] = $ascii;
            }
        }
        return $map;
    }
}
