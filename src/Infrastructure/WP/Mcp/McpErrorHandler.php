<?php

/**
 * Monolog-backed error handler for the Amelia Stay MCP server.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Mcp;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Container\ContainerFactory;
use AmeliaStayVendor\Psr\Log\LoggerInterface;
use Throwable;
use AmeliaStayVendor\WP\MCP\Infrastructure\ErrorHandling\Contracts\McpErrorHandlerInterface;
/**
 * Routes MCP transport and protocol log events into Amelia Stay's PSR-3 logger.
 */
final class McpErrorHandler implements McpErrorHandlerInterface
{
    /**
     * {@inheritDoc}
     *
     * @param string                   $message Log message.
     * @param array<int|string, mixed> $context Additional context data.
     * @param string                   $type    Severity (`error`, `warning`, `info`, `debug`).
     */
    public function log(string $message, array $context = array(), string $type = 'error'): void
    {
        try {
            $logger = ContainerFactory::get_container()->get(LoggerInterface::class);
            if (!$logger instanceof LoggerInterface) {
                return;
            }
            $normalized_context = array('mcp_context' => $context);
            switch ($type) {
                case 'warning':
                    $logger->warning($message, $normalized_context);
                    break;
                case 'info':
                    $logger->info($message, $normalized_context);
                    break;
                case 'debug':
                    $logger->debug($message, $normalized_context);
                    break;
                default:
                    $logger->error($message, $normalized_context);
                    break;
            }
        } catch (Throwable $_) {
            return;
        }
    }
}
