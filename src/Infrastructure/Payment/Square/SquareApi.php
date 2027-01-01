<?php

/**
 * Square REST API transport.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Payment\Square;

defined( 'ABSPATH' ) || exit;

/**
 * Sends one request to the Square API of an environment with a seller's access token.
 *
 * Kept apart from the token handling so tests can stand in for Square.
 */
class SquareApi
{
    /**
     * Square API version the requests are written against (the one the Square SDK in Amelia sends).
     */
    public const VERSION = '2026-09-16';
    /**
     * Production API host.
     */
    private const LIVE_URL = 'https://connect.squareup.com/';
    /**
     * Sandbox API host.
     */
    private const SANDBOX_URL = 'https://connect.squareupsandbox.com/';
    /**
     * Send a request.
     *
     * @param string                    $method       HTTP method.
     * @param string                    $path         Path below the host, e.g. `v2/locations`.
     * @param array<string, mixed>|null $body         JSON body.
     * @param string                    $access_token Seller access token.
     * @param bool                      $test_mode    Sandbox.
     * @return array{status: int, body: array<string, mixed>|null} Status 0 when Square could not be reached.
     */
    public function request(string $method, string $path, ?array $body, string $access_token, bool $test_mode): array
    {
        $args = array('method' => $method, 'timeout' => 20, 'redirection' => 0, 'headers' => array('Authorization' => 'Bearer ' . $access_token, 'Square-Version' => self::VERSION, 'Content-Type' => 'application/json', 'Accept' => 'application/json'));
        if (null !== $body) {
            $args['body'] = (string) \wp_json_encode($body);
        }
        $response = \wp_remote_request(($test_mode ? self::SANDBOX_URL : self::LIVE_URL) . $path, $args);
        $decoded = \json_decode((string) \wp_remote_retrieve_body($response), \true);
        return array('status' => (int) \wp_remote_retrieve_response_code($response), 'body' => \is_array($decoded) ? $decoded : null);
    }
}
