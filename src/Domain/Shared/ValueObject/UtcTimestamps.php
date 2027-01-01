<?php

/**
 * UTC created/updated timestamps (MySQL datetime strings).
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Shared\ValueObject;

defined( 'ABSPATH' ) || exit;

/**
 * Pairs created_at and updated_at for aggregates.
 */
final class UtcTimestamps
{
    /**
     * UTC created timestamp.
     *
     * @var string
     */
    private string $created_at = '';
    /**
     * UTC updated timestamp.
     *
     * @var string
     */
    private string $updated_at = '';
    /**
     * Created timestamp (UTC mysql).
     */
    public function created(): string
    {
        return $this->created_at;
    }
    /**
     * Updated timestamp (UTC mysql).
     */
    public function updated(): string
    {
        return $this->updated_at;
    }
    /**
     * Replace both timestamps (e.g. after persistence).
     *
     * @param string $created Created at.
     * @param string $updated Updated at.
     *
     * @return self
     */
    public function stamp(string $created, string $updated): self
    {
        $stamped = clone $this;
        $stamped->created_at = $created;
        $stamped->updated_at = $updated;
        return $stamped;
    }
}
