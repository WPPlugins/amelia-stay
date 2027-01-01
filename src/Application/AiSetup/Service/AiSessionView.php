<?php

/**
 * The session and review bodies the welcome page gets.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\AiSetup\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\AiSetup\ValueObject\AiPlatformResponse;
/**
 * Hands on the fields of a session, its draft and its review that the welcome page reads
 * (`packages/shared/src/schemas/ai-setup.ts`). An error answer stays as it is.
 */
final class AiSessionView
{
    /** Fields of a session and of a review. */
    private const FIELDS = array('session_id', 'status', 'context_version', 'current_step', 'steps', 'draft', 'transcript', 'suggestions', 'ready_for_review', 'resumed', 'apply_plan_id', 'expires_at', 'confirmation', 'receipt', 'ready', 'snapshot_hash', 'rows', 'warnings');
    /** Fields of the draft. */
    private const DRAFT_FIELDS = array('property', 'currency', 'room_types', 'rate_plan', 'cancellation', 'charges', 'extras', 'status', 'skipped');
    /**
     * The response with the fields the page reads.
     *
     * @param AiPlatformResponse $response Answer to a session, message or review call.
     */
    public static function of(AiPlatformResponse $response): AiPlatformResponse
    {
        if (!$response->is_success()) {
            return $response;
        }
        $body = array_intersect_key($response->body(), array_flip(self::FIELDS));
        if (is_array($body['draft'] ?? null)) {
            $body['draft'] = array_intersect_key($body['draft'], array_flip(self::DRAFT_FIELDS));
        }
        return new AiPlatformResponse($response->status(), $body);
    }
}
