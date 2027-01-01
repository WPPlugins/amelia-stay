<?php

/**
 * Length-of-stay tiers as a booking snapshot keeps them.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Booking\ValueObject;

defined( 'ABSPATH' ) || exit;

use InvalidArgumentException;
/**
 * The record of the tiers a booking was priced with, read back exactly as stored. It checks the
 * stored shape only; the tier rules belong to the module that priced the booking.
 */
final class FrozenLosTiers
{
    /**
     * @var string
     */
    private string $type;
    /**
     * @var list<array{min_nights: int, value: int}>
     */
    private array $tiers;
    /**
     * Constructor.
     *
     * @param string                                   $type  `percentage` or `fixed`.
     * @param list<array{min_nights: int, value: int}> $tiers Tiers in stored order.
     */
    private function __construct(string $type, array $tiers)
    {
        $this->type = $type;
        $this->tiers = $tiers;
    }
    /**
     * Read the `type` and `tiers` keys of a stored configuration.
     *
     * @param array<string, mixed> $data Stored configuration.
     * @throws InvalidArgumentException When the shape is not a tier list.
     */
    public static function from_array(array $data): self
    {
        $type = $data['type'] ?? null;
        $tiers = $data['tiers'] ?? null;
        if (!in_array($type, array('percentage', 'fixed'), \true) || !is_array($tiers) || array() === $tiers) {
            throw new InvalidArgumentException('Invalid length-of-stay tiers.');
        }
        $rows = array();
        foreach ($tiers as $tier) {
            if (!is_array($tier) || !is_int($tier['min_nights'] ?? null) || !is_int($tier['value'] ?? null)) {
                throw new InvalidArgumentException('Invalid length-of-stay tier.');
            }
            $rows[] = array('min_nights' => $tier['min_nights'], 'value' => $tier['value']);
        }
        return new self($type, $rows);
    }
    /** Discount type. */
    public function type(): string
    {
        return $this->type;
    }
    /**
     * Stored configuration.
     *
     * @return array{type: string, tiers: list<array{min_nights: int, value: int}>}
     */
    public function to_array(): array
    {
        return array('type' => $this->type, 'tiers' => $this->tiers);
    }
}
