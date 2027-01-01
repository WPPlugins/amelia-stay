<?php

/**
 * The stay a stored charge calculation was made for.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Finance\ValueObject;

defined( 'ABSPATH' ) || exit;

use DateTimeImmutable;
/**
 * Property, accommodation type, hotel dates and guest counts of a stored calculation. A guest-only
 * edit keeps all of them except the counts.
 */
final class ChargeReplayStay
{
    /**
     * @var int
     * @readonly
     */
    public int $property_id;
    /**
     * @var int
     * @readonly
     */
    public int $accommodation_type_id;
    /**
     * @var DateTimeImmutable
     * @readonly
     */
    public DateTimeImmutable $check_in;
    /**
     * @var DateTimeImmutable
     * @readonly
     */
    public DateTimeImmutable $check_out;
    /**
     * @var int
     * @readonly
     */
    public int $adults;
    /**
     * @var int
     * @readonly
     */
    public int $children;
    /**
     * Constructor.
     *
     * @param int               $property_id           Property.
     * @param int               $accommodation_type_id Accommodation type.
     * @param DateTimeImmutable $check_in              Arrival (hotel date).
     * @param DateTimeImmutable $check_out             Departure (hotel date).
     * @param int               $adults                Adults the calculation was made for.
     * @param int               $children              Children the calculation was made for.
     */
    public function __construct(int $property_id, int $accommodation_type_id, DateTimeImmutable $check_in, DateTimeImmutable $check_out, int $adults, int $children)
    {
        $this->property_id = $property_id;
        $this->accommodation_type_id = $accommodation_type_id;
        $this->check_in = $check_in;
        $this->check_out = $check_out;
        $this->adults = $adults;
        $this->children = $children;
    }
    /**
     * Hotel dates of the stay, in order.
     *
     * @return list<string>
     */
    public function dates(): array
    {
        $dates = array();
        $date = new DateTimeImmutable($this->check_in->format('Y-m-d'));
        $out = $this->check_out->format('Y-m-d');
        while ($date->format('Y-m-d') < $out) {
            $dates[] = $date->format('Y-m-d');
            $date = $date->modify('+1 day');
        }
        return $dates;
    }
}
