<?php

/**
 * Channel-aware logger contract.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Logger;

defined( 'ABSPATH' ) || exit;

use AmeliaStayVendor\Psr\Log\LoggerInterface;
/**
 * Extends PSR-3 logger with channel selection.
 */
interface ChannelLoggerInterface extends LoggerInterface
{
    /**
     * Return a logger instance bound to the given channel.
     *
     * @param string $channel Logical channel name (booking, pricing, etc.).
     */
    public function channel(string $channel): self;
}
