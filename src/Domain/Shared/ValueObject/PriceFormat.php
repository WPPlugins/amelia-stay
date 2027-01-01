<?php

/**
 * Global price display format (AMST-234).
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Shared\ValueObject;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\DomainException;
/**
 * How an amount is printed: separators, decimal places and where the currency symbol goes.
 *
 * The symbol itself is never part of the format; it always comes from the currency of
 * the amount ({@see \AmeliaStay\Domain\Shared\Service\CurrencySymbols}).
 */
final class PriceFormat implements \AmeliaStay\Domain\Shared\ValueObject\ValueObject
{
    /**
     * @var string
     * @readonly
     */
    public string $decimal_separator;
    /**
     * @var string
     * @readonly
     */
    public string $thousand_separator;
    /**
     * @var int
     * @readonly
     */
    public int $decimal_places;
    /**
     * @var string
     * @readonly
     */
    public string $symbol_position;
    /**
     * Allowed decimal separators; the first entry is the default.
     *
     * @var list<string>
     */
    public const DECIMAL_SEPARATORS = array('.', ',');
    /**
     * Allowed thousand separators; the first entry is the default.
     *
     * @var list<string>
     */
    public const THOUSAND_SEPARATORS = array(',', '.', ' ');
    public const SYMBOL_BEFORE = 'before';
    public const SYMBOL_BEFORE_WITH_SPACE = 'before_with_space';
    public const SYMBOL_AFTER = 'after';
    public const SYMBOL_AFTER_WITH_SPACE = 'after_with_space';
    /**
     * Allowed symbol positions; the first entry is the default.
     *
     * @var list<string>
     */
    public const SYMBOL_POSITIONS = array(self::SYMBOL_BEFORE, self::SYMBOL_BEFORE_WITH_SPACE, self::SYMBOL_AFTER, self::SYMBOL_AFTER_WITH_SPACE);
    public const MIN_DECIMAL_PLACES = 0;
    public const MAX_DECIMAL_PLACES = 4;
    public const DEFAULT_DECIMAL_PLACES = 2;
    /**
     * Constructor.
     *
     * @param string $decimal_separator  One of {@see DECIMAL_SEPARATORS}.
     * @param string $thousand_separator One of {@see THOUSAND_SEPARATORS}, different from the decimal separator.
     * @param int    $decimal_places     Between {@see MIN_DECIMAL_PLACES} and {@see MAX_DECIMAL_PLACES}.
     * @param string $symbol_position    One of {@see SYMBOL_POSITIONS}.
     *
     * @throws DomainException When a value is not allowed or both separators are the same character.
     */
    public function __construct(string $decimal_separator, string $thousand_separator, int $decimal_places, string $symbol_position)
    {
        $this->decimal_separator = $decimal_separator;
        $this->thousand_separator = $thousand_separator;
        $this->decimal_places = $decimal_places;
        $this->symbol_position = $symbol_position;
        $valid = \in_array($decimal_separator, self::DECIMAL_SEPARATORS, \true) && \in_array($thousand_separator, self::THOUSAND_SEPARATORS, \true) && \in_array($symbol_position, self::SYMBOL_POSITIONS, \true) && $decimal_places >= self::MIN_DECIMAL_PLACES && $decimal_places <= self::MAX_DECIMAL_PLACES && $decimal_separator !== $thousand_separator;
        if (!$valid) {
            throw new DomainException('Invalid price format.', 'ameliastay_domain_invalid_field', 422);
        }
    }
    /**
     * Format used before anything is configured: `$1,234.50`.
     */
    public static function standard(): self
    {
        return new self(self::DECIMAL_SEPARATORS[0], self::THOUSAND_SEPARATORS[0], self::DEFAULT_DECIMAL_PLACES, self::SYMBOL_POSITIONS[0]);
    }
    /**
     * Thousand separator to use when the wanted one equals the decimal separator.
     *
     * @param string $decimal_separator Decimal separator in use.
     */
    public static function fallback_thousand_separator(string $decimal_separator): string
    {
        foreach (self::THOUSAND_SEPARATORS as $candidate) {
            if ($candidate !== $decimal_separator) {
                return $candidate;
            }
        }
        return self::THOUSAND_SEPARATORS[0];
    }
    /**
     * Whether the symbol is printed before the amount.
     */
    public function symbol_is_before(): bool
    {
        return self::SYMBOL_BEFORE === $this->symbol_position || self::SYMBOL_BEFORE_WITH_SPACE === $this->symbol_position;
    }
    /**
     * Whether a space separates the symbol and the amount.
     */
    public function symbol_has_space(): bool
    {
        return self::SYMBOL_BEFORE_WITH_SPACE === $this->symbol_position || self::SYMBOL_AFTER_WITH_SPACE === $this->symbol_position;
    }
    /**
     * Structural equality comparison.
     *
     * @param object $other Other object.
     */
    public function equals(object $other): bool
    {
        return $other instanceof self && $this->decimal_separator === $other->decimal_separator && $this->thousand_separator === $other->thousand_separator && $this->decimal_places === $other->decimal_places && $this->symbol_position === $other->symbol_position;
    }
}
