<?php

/**
 * Photo references for an accommodation type.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\AccommodationType\ValueObject;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\AccommodationTypeException;
use AmeliaStay\Domain\Shared\ValueObject\ValueObject;
/**
 * Validates photo structure (attachment ids, sort order, captions).
 */
final class Photos implements ValueObject
{
    /**
     * Normalized photo entries.
     *
     * @var list<array{attachment_id: int, sort_order: int, caption: string|null}>
     */
    private array $photos;
    /**
     * Constructor.
     *
     * @param mixed $raw Null or array of photo objects.
     *
     * @throws AccommodationTypeException When invalid.
     */
    public function __construct($raw)
    {
        if (null === $raw) {
            $this->photos = array();
            return;
        }
        if (!\is_array($raw)) {
            throw new AccommodationTypeException('Photos must be an array or null.', 'ameliastay_accommodation_type_invalid_field', 422, array('field' => 'photos'));
        }
        $this->photos = self::normalize_list($raw);
    }
    /**
     * Normalize a list of photo rows.
     *
     * @param array<int, mixed> $raw Raw list.
     *
     * @return list<array{attachment_id: int, sort_order: int, caption: string|null}>
     *
     * @throws AccommodationTypeException When invalid.
     */
    private static function normalize_list(array $raw): array
    {
        $seen = array();
        $out = array();
        foreach ($raw as $item) {
            $out[] = self::parse_item($item, $seen);
        }
        return $out;
    }
    /**
     * Parse and validate one photo row.
     *
     * @param mixed            $item Raw row.
     * @param array<int, true> $seen Attachment ids already used.
     *
     * @return array{attachment_id: int, sort_order: int, caption: string|null}
     *
     * @throws AccommodationTypeException When invalid.
     */
    private static function parse_item($item, array &$seen): array
    {
        if (!\is_array($item)) {
            throw new AccommodationTypeException('Each photo must be an object.', 'ameliastay_accommodation_type_invalid_field', 422, array('field' => 'photos'));
        }
        $attachment_id = isset($item['attachment_id']) ? (int) $item['attachment_id'] : 0;
        if ($attachment_id < 1) {
            throw new AccommodationTypeException('Photo attachment_id must be a positive integer.', 'ameliastay_accommodation_type_invalid_field', 422, array('field' => 'photos'));
        }
        if (isset($seen[$attachment_id])) {
            throw new AccommodationTypeException('Duplicate photo attachment_id.', 'ameliastay_accommodation_type_invalid_field', 422, array('field' => 'photos'));
        }
        $seen[$attachment_id] = \true;
        $sort_order = isset($item['sort_order']) ? (int) $item['sort_order'] : 0;
        if ($sort_order < 0) {
            throw new AccommodationTypeException('Photo sort_order cannot be negative.', 'ameliastay_accommodation_type_invalid_field', 422, array('field' => 'photos'));
        }
        return array('attachment_id' => $attachment_id, 'sort_order' => $sort_order, 'caption' => self::normalize_caption($item));
    }
    /**
     * Normalize optional caption.
     *
     * @param array<string, mixed> $item Photo row.
     *
     * @return string|null
     *
     * @throws AccommodationTypeException When invalid.
     */
    private static function normalize_caption(array $item): ?string
    {
        if (!\array_key_exists('caption', $item) || null === $item['caption']) {
            return null;
        }
        if (!\is_string($item['caption'])) {
            throw new AccommodationTypeException('Photo caption must be a string or null.', 'ameliastay_accommodation_type_invalid_field', 422, array('field' => 'photos'));
        }
        $cap = \trim((string) $item['caption']);
        if (\mb_strlen($cap, 'UTF-8') > 500) {
            throw new AccommodationTypeException('Photo caption is too long.', 'ameliastay_accommodation_type_invalid_field', 422, array('field' => 'photos'));
        }
        return '' === $cap ? null : $cap;
    }
    /**
     * Encodable list for JSON persistence.
     *
     * @return list<array{attachment_id: int, sort_order: int, caption: string|null}>
     */
    public function to_array(): array
    {
        return $this->photos;
    }
    /**
     * Whether empty.
     */
    public function is_empty(): bool
    {
        return array() === $this->photos;
    }
    /**
     * {@inheritDoc}
     *
     * @param object $other Other value object.
     */
    public function equals(object $other): bool
    {
        return $other instanceof self && $this->photos === $other->photos;
    }
}
