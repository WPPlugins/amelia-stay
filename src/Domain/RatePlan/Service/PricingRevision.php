<?php

/**
 * Pricing snapshot fingerprints.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\RatePlan\Service;

defined( 'ABSPATH' ) || exit;

/**
 * Includes missing rows, dependency settings and date scope, never inventory.
 */
final class PricingRevision
{
    /**
     * Fingerprint the source snapshot and requested interval.
     *
     * @param array<string, mixed> $snapshot Batched source data.
     * @param string               $from Inclusive date.
     * @param string               $to Inclusive date.
     * @return string
     */
    public static function of(array $snapshot, string $from, string $to): string
    {
        return hash('sha256', json_encode(array($from, $to, $snapshot), \JSON_THROW_ON_ERROR));
    }
    /**
     * Bind a retry identity to normalized intent and its reviewed sources.
     *
     * @param array<string, mixed> $command Editor command.
     * @param string               $revision Source fingerprint.
     * @return string
     */
    public static function request_hash(array $command, string $revision): string
    {
        return hash('sha256', json_encode(array($command, $revision), \JSON_THROW_ON_ERROR));
    }
}
