<?php

/**
 * Requested fields of a block.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Availability\DTO;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Availability\Entity\AvailabilityBlock;
use AmeliaStay\Domain\Availability\ValueObject\BlockPlacement;
use AmeliaStay\Domain\Exception\AccommodationException;
use DateTimeImmutable;
use DateTimeZone;
/**
 * Reads accommodation_type_id, accommodation_id, start_date, end_date and notes from a request.
 * For a change, omitted fields keep the block's stored value. Only an explicit null, or no room at
 * all in a new block, means a block of the type: a malformed value is refused, never replaced.
 */
final class AvailabilityBlockRequest
{
    /**
     * @var array<string, mixed>
     */
    private array $fields;
    /**
     * Constructor.
     *
     * @param array<string,mixed> $fields Requested fields.
     */
    public function __construct(array $fields)
    {
        $this->fields = $fields;
    }
    /**
     * Placement of a new block, or of a changed one when its stored block is given.
     *
     * @param AvailabilityBlock|null $block Stored block; omitted fields keep its values.
     * @throws AccommodationException When a field is invalid.
     */
    public function placement(?AvailabilityBlock $block = null): BlockPlacement
    {
        $stored = null !== $block ? $block->placement() : null;
        return BlockPlacement::of($this->has('accommodation_type_id', $stored) ? (int) $this->id('accommodation_type_id') : (int) (($nullsafeVariable1 = $stored) ? $nullsafeVariable1->accommodation_type_id : null), $this->has('accommodation_id', $stored) ? $this->id('accommodation_id') : (($nullsafeVariable2 = $stored) ? $nullsafeVariable2->accommodation_id : null), $this->has('start_date', $stored) ? $this->date('start_date') : $stored->check_in, $this->has('end_date', $stored) ? $this->date('end_date') : $stored->check_out);
    }
    /**
     * Requested notes, or the block's notes when they are not part of the change.
     *
     * @param AvailabilityBlock|null $block Stored block.
     * @throws AccommodationException When the notes are not text.
     */
    public function notes(?AvailabilityBlock $block = null): ?string
    {
        if (null !== $block && !\array_key_exists('notes', $this->fields)) {
            return $block->notes();
        }
        $notes = $this->fields['notes'] ?? null;
        if (null !== $notes && !\is_string($notes)) {
            throw new AccommodationException(\esc_html__('Invalid field value.', 'amelia-stay'), 'ameliastay_block_invalid_field', 422, array('field' => 'notes'));
        }
        return null !== $notes && '' !== \trim($notes) ? $notes : null;
    }
    /**
     * Requested id: null when it is null or missing, 0 (which no placement accepts) for anything but an integer.
     *
     * @param string $field Field name.
     */
    private function id(string $field): ?int
    {
        $id = $this->fields[$field] ?? null;
        return null === $id || \is_int($id) ? $id : 0;
    }
    /**
     * Whether the request sets the field; a new block (no stored placement) reads every field.
     *
     * @param string              $field Field name.
     * @param BlockPlacement|null $stored Stored placement of a changed block.
     */
    private function has(string $field, ?BlockPlacement $stored): bool
    {
        return null === $stored || \array_key_exists($field, $this->fields);
    }
    /**
     * Parse an exact Y-m-d date.
     *
     * @param string $field Field name.
     * @throws AccommodationException When the date is invalid.
     */
    private function date(string $field): DateTimeImmutable
    {
        $raw = \is_string($this->fields[$field] ?? null) ? $this->fields[$field] : '';
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $raw, new DateTimeZone('UTC'));
        if (\false === $date || $date->format('Y-m-d') !== $raw) {
            $exception = new AccommodationException(\esc_html__('Dates must use the YYYY-MM-DD format.', 'amelia-stay'), 'ameliastay_block_invalid_dates', 422, array('field' => $field));
            throw $exception;
        }
        return $date;
    }
}
