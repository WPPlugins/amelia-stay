<?php

/**
 * Free slug lookup for apply-plan creates.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\AiSetup\Apply;

defined( 'ABSPATH' ) || exit;

/**
 * The first free slug among `<slug>`, `<slug>-2` … `<slug>-5`. Two names of a plan may share a
 * slug ("Double Room" / "Double-Room", "Soba" / "Šoba"), and a soft-deleted property keeps its
 * slug while the column is unique.
 *
 * The repository is asked up front rather than the create retried on its conflict error: the
 * creating services answer an error with a rollback, and the transaction manager's rollback ends
 * the whole apply transaction, not only the service's part. When every candidate is taken the
 * last one is returned and the create reports the conflict.
 */
final class FreeSlug
{
    /**
     * Candidates tried before giving up.
     */
    public const ATTEMPTS = 5;
    /**
     * The first candidate the repository does not have.
     *
     * @param string                $slug  Slug derived from the name.
     * @param callable(string):bool $taken Whether a slug is in use.
     */
    public static function find(string $slug, callable $taken): string
    {
        $candidate = $slug;
        $attempt = 1;
        while ($attempt < self::ATTEMPTS && $taken($candidate)) {
            ++$attempt;
            $candidate = $slug . '-' . $attempt;
        }
        return $candidate;
    }
}
