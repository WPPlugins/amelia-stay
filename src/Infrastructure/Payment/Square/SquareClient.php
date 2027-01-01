<?php

/**
 * Square API calls on behalf of a connected seller.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Payment\Square;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\PaymentException;
use AmeliaStay\Infrastructure\Payment\Square\Connect\SquareConnection;
use AmeliaStay\Infrastructure\Payment\Square\Connect\SquareTokens;
/**
 * Calls the Square API with a seller's access token, refreshing it once when Square answers 401.
 */
class SquareClient
{
    /**
     * @var SquareApi
     */
    private \AmeliaStay\Infrastructure\Payment\Square\SquareApi $api;
    /**
     * @var SquareTokens
     */
    private SquareTokens $tokens;
    /**
     * Constructor.
     *
     * @param SquareApi    $api    Square API transport.
     * @param SquareTokens $tokens Access tokens of connected sellers.
     */
    public function __construct(\AmeliaStay\Infrastructure\Payment\Square\SquareApi $api, SquareTokens $tokens)
    {
        $this->api = $api;
        $this->tokens = $tokens;
    }
    /**
     * Send a request for a seller.
     *
     * @param SquareConnection          $connection Seller connection.
     * @param string                    $method     HTTP method.
     * @param string                    $path       Path below the host, e.g. `v2/locations`.
     * @param array<string, mixed>|null $body       JSON body.
     * @return array{status: int, body: array<string, mixed>|null}
     *
     * @throws PaymentException When the seller's token cannot be read; the property must connect Square again.
     */
    public function call(SquareConnection $connection, string $method, string $path, ?array $body = null): array
    {
        $token = $this->token($connection);
        $response = $this->api->request($method, $path, $body, $token['token'], $connection->test_mode);
        if (401 !== $response['status']) {
            return $response;
        }
        $refreshed = $this->tokens->refresh($token['connection']);
        if (null === $refreshed) {
            throw self::reconnect();
        }
        return $this->api->request($method, $path, $body, $refreshed['token'], $connection->test_mode);
    }
    /**
     * First error detail Square returned, for logs and messages.
     *
     * @param array{status: int, body: array<string, mixed>|null} $response Response.
     */
    public static function error_detail(array $response): string
    {
        $error = $response['body']['errors'][0] ?? null;
        if (\is_array($error)) {
            return (string) ($error['detail'] ?? $error['code'] ?? '');
        }
        if (0 === $response['status']) {
            return \__('Square could not be reached.', 'amelia-stay');
        }
        /* translators: %d: HTTP status code Square answered with. */
        return \sprintf(\__('Square answered HTTP %d.', 'amelia-stay'), $response['status']);
    }
    /**
     * Whether Square refused the payment because the amount is below its minimum for the source:
     * `AMOUNT_TOO_LOW`, or `VALUE_TOO_LOW` on the amount (Square API ErrorCode).
     *
     * @param array{status: int, body: array<string, mixed>|null} $response Square response.
     */
    public static function amount_too_low(array $response): bool
    {
        $error = $response['body']['errors'][0] ?? null;
        if (400 !== $response['status'] || !\is_array($error)) {
            return \false;
        }
        $code = (string) ($error['code'] ?? '');
        return 'AMOUNT_TOO_LOW' === $code || 'VALUE_TOO_LOW' === $code && strpos((string) ($error['field'] ?? ''), 'amount_money') !== \false;
    }
    /**
     * Access token of the seller.
     *
     * @param SquareConnection $connection Seller connection.
     * @return array{token: string, connection: SquareConnection}
     *
     * @throws PaymentException When it cannot be read.
     */
    private function token(SquareConnection $connection): array
    {
        $token = $this->tokens->token($connection);
        if (null === $token) {
            throw self::reconnect();
        }
        return $token;
    }
    /**
     * Error for a seller whose tokens no longer work.
     */
    private static function reconnect(): PaymentException
    {
        return new PaymentException(\esc_html__('Square cannot be reached for this property. Connect Square again in Settings > Payments.', 'amelia-stay'), 'ameliastay_payment_square_reconnect', 503);
    }
}
