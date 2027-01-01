<?php

/**
 * Reads that run after a write is already committed.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest;

defined( 'ABSPATH' ) || exit;

use Throwable;
/**
 * A failed optional read after a committed write must not answer as if the write had failed.
 */
final class AfterCommitRead
{
    /**
     * Result of `$read`, or of `$fallback` after reporting a failed read to `$on_failure`.
     *
     * @param callable $read       Read made after the commit.
     * @param callable $fallback   Result used when the read fails.
     * @param callable $on_failure Receives the failure, for logging.
     * @return mixed
     */
    public static function or_fallback(callable $read, callable $fallback, callable $on_failure)
    {
        try {
            return $read();
        } catch (Throwable $exception) {
            $on_failure($exception);
            return $fallback();
        }
    }
}
