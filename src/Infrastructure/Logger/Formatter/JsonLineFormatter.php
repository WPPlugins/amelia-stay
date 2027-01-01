<?php

/**
 * JSON formatter for structured log entries.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Logger\Formatter;

defined( 'ABSPATH' ) || exit;

use AmeliaStayVendor\Monolog\Formatter\FormatterInterface;
/**
 * Formats Monolog records into one-line JSON entries.
 */
final class JsonLineFormatter implements FormatterInterface
{
    /**
     * Format a single log record.
     *
     * @param array<string,mixed> $record Monolog record.
     */
    public function format(array $record): string
    {
        $timestamp = isset($record['datetime']) && $record['datetime'] instanceof \DateTimeInterface ? $record['datetime']->format(\DATE_ATOM) : \gmdate(\DATE_ATOM);
        $context = array();
        if (isset($record['context']) && \is_array($record['context'])) {
            $context = $record['context'];
        }
        $payload = array('timestamp' => $timestamp, 'level' => isset($record['level_name']) ? \strtoupper((string) $record['level_name']) : 'INFO', 'message' => isset($record['message']) ? (string) $record['message'] : '', 'context' => array() === $context ? new \stdClass() : $context);
        $encoded = \wp_json_encode($payload, \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE);
        if (\false === $encoded) {
            $encoded = '{"timestamp":"' . \gmdate(\DATE_ATOM) . '","level":"ERROR","message":"Failed to encode log entry","context":{}}';
        }
        return $encoded . \PHP_EOL;
    }
    /**
     * Format a batch of records.
     *
     * @param array<int,array<string,mixed>> $records Batch records.
     */
    public function formatBatch(array $records): string
    {
        $formatted = '';
        foreach ($records as $record) {
            $formatted .= $this->format($record);
        }
        return $formatted;
    }
}
