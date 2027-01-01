<?php

/**
 * Complete public confirm response, ready for persistence or replay.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Application\Booking\DTO;

defined( 'ABSPATH' ) || exit;

/** HTTP status and the whole JSON envelope. */
final class ConfirmAnswer
{
    /**
     * @var int
     * @readonly
     */
    public int $status;
    /**
     * @var array<string, mixed>
     * @readonly
     */
    public array $body;
    /**
     * Constructor.
     *
     * @param int                 $status HTTP status.
     * @param array<string,mixed> $body   Whole JSON envelope.
     */
    public function __construct(int $status, array $body)
    {
        $this->status = $status;
        $this->body = $body;
    }
}
