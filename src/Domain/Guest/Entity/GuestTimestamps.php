<?php

/**
 * Created / updated audit timestamps for a guest row.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Guest\Entity;

defined( 'ABSPATH' ) || exit;

/**
 * UTC MySQL-style created_at and updated_at.
 */
final class GuestTimestamps
{
    /**
     * @var string
     */
    private string $created_at;
    /**
     * @var string
     */
    private string $updated_at;
    /**
     * Constructor.
     *
     * @param string $created_at Created at.
     * @param string $updated_at Updated at.
     */
    public function __construct(string $created_at, string $updated_at)
    {
        $this->created_at = $created_at;
        $this->updated_at = $updated_at;
    }
    /**
     * Row created at (UTC MySQL datetime).
     *
     * @return string
     */
    public function get_created_at(): string
    {
        return $this->created_at;
    }
    /**
     * Row updated at (UTC MySQL datetime).
     *
     * @return string
     */
    public function get_updated_at(): string
    {
        return $this->updated_at;
    }
    /**
     * Copy with a new updated_at (now).
     */
    public function with_updated_now(): self
    {
        return new self($this->created_at, \gmdate('Y-m-d H:i:s'));
    }
    /**
     * Copy with explicit timestamps (tests / rehydration).
     *
     * @param string $created_at Created at.
     * @param string $updated_at Updated at.
     */
    public function with_values(string $created_at, string $updated_at): self
    {
        return new self($created_at, $updated_at);
    }
}
