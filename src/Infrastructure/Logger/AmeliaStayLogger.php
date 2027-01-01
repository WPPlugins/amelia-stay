<?php

/**
 * PSR-3 logger adapter for Amelia Stay.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Logger;

defined( 'ABSPATH' ) || exit;

use AmeliaStayVendor\Psr\Log\LoggerTrait;
/**
 * Channel-aware logger facade built on top of LoggerFactory.
 */
final class AmeliaStayLogger implements \AmeliaStay\Infrastructure\Logger\ChannelLoggerInterface
{
    use LoggerTrait;
    /**
     * Factory that provides channel-specific Monolog instances.
     *
     * @var LoggerFactory
     */
    private \AmeliaStay\Infrastructure\Logger\LoggerFactory $logger_factory;
    /**
     * Active channel.
     *
     * @var string
     */
    private string $channel;
    /**
     * Constructor.
     *
     * @param LoggerFactory $logger_factory Logger factory.
     * @param string        $channel        Initial channel.
     */
    public function __construct(\AmeliaStay\Infrastructure\Logger\LoggerFactory $logger_factory, string $channel = 'default')
    {
        $this->logger_factory = $logger_factory;
        $this->channel = '' !== $channel ? $channel : 'default';
    }
    /**
     * Return a logger view scoped to one channel.
     *
     * @param string $channel Logical channel name.
     */
    public function channel(string $channel): \AmeliaStay\Infrastructure\Logger\ChannelLoggerInterface
    {
        $channel = '' !== $channel ? $channel : 'default';
        if ($channel === $this->channel) {
            return $this;
        }
        return new self($this->logger_factory, $channel);
    }
    /**
     * Logs with an arbitrary level.
     *
     * A record that cannot be written is dropped: logging reports on the work of a
     * request and must never be the reason that request fails.
     *
     * @param mixed               $level   Log level.
     * @param string|\Stringable  $message Log message.
     * @param array<string,mixed> $context Context payload.
     */
    public function log($level, $message, array $context = array()): void
    {
        try {
            $this->logger_factory->get_logger($this->channel)->log($level, (string) $message, $context);
        } catch (\Throwable $exception) {
            unset($exception);
        }
    }
}
