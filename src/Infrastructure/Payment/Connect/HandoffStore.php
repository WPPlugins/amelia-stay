<?php

/**
 * One-time handoff IDs of connect flows started on this site.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Payment\Connect;

defined( 'ABSPATH' ) || exit;

/**
 * Remembers who started a connect flow and for which property, keyed by a random handoff ID.
 *
 * The middleware sends the ID back with the token. A handoff is stored only for a flow an
 * authorized user started and can be taken once, so a token can neither be pushed into
 * this site by someone else nor replayed.
 */
class HandoffStore
{
    /**
     * Lifetime in seconds; matches the middleware's state lifetime.
     */
    public const TTL = 600;
    /**
     * Transient key prefix.
     */
    private const PREFIX = 'ameliastay_oauth_handoff_';
    /**
     * Store a new handoff.
     *
     * @param string $provider    Provider the flow connects, e.g. `square`.
     * @param int    $property_id Property the account is for.
     * @param int    $user_id     User who started the flow.
     * @param bool   $test_mode   Whether a test-mode account is connected.
     * @return string Handoff ID, 64 hex characters.
     */
    public function issue(string $provider, int $property_id, int $user_id, bool $test_mode): string
    {
        $handoff = \bin2hex(\random_bytes(32));
        \set_transient(self::PREFIX . $handoff, array('provider' => $provider, 'property_id' => $property_id, 'user_id' => $user_id, 'test_mode' => $test_mode), self::TTL);
        return $handoff;
    }
    /**
     * Take a handoff; it cannot be taken again.
     *
     * @param string $provider Provider the flow must connect.
     * @param string $handoff  Handoff ID sent back by the middleware.
     * @return array{property_id: int, user_id: int, test_mode: bool}|null Null when unknown, expired, taken or for another provider.
     */
    public function take(string $provider, string $handoff): ?array
    {
        if (1 !== \preg_match('/^[a-f0-9]{64}$/', $handoff)) {
            return null;
        }
        $context = \get_transient(self::PREFIX . $handoff);
        // Deleting decides which request gets the handoff when two arrive together.
        if (!\is_array($context) || !\delete_transient(self::PREFIX . $handoff)) {
            return null;
        }
        if (($context['provider'] ?? null) !== $provider || (int) ($context['property_id'] ?? 0) <= 0) {
            return null;
        }
        return array('property_id' => (int) $context['property_id'], 'user_id' => (int) ($context['user_id'] ?? 0), 'test_mode' => \true === ($context['test_mode'] ?? null));
    }
}
