<?php

/**
 * A property's Square seller connection.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Payment\Square\Connect;

defined( 'ABSPATH' ) || exit;

/**
 * A Square seller connected through the Amelia middleware.
 *
 * The access and refresh tokens are kept as the middleware encrypted them: only the
 * middleware that issued them can decrypt them, and only for this site. The environment
 * (sandbox or production) decides both that middleware and the Square API host.
 */
final class SquareConnection
{
    /**
     * @var int
     * @readonly
     */
    public int $property_id;
    /**
     * @var string
     * @readonly
     */
    public string $merchant_id;
    /**
     * @var string
     * @readonly
     */
    public string $access_token;
    /**
     * @var string
     * @readonly
     */
    public string $refresh_token;
    /**
     * @var string
     * @readonly
     */
    public string $expires_at;
    /**
     * @var bool
     * @readonly
     */
    public bool $test_mode;
    /**
     * @var string|null
     * @readonly
     */
    public ?string $location_id = null;
    /**
     * @var string|null
     * @readonly
     */
    public ?string $currency = null;
    /**
     * Constructor.
     *
     * @param int         $property_id   Property the seller is connected to.
     * @param string      $merchant_id   Square merchant ID.
     * @param string      $access_token  Access token, encrypted by the middleware.
     * @param string      $refresh_token Refresh token, encrypted by the middleware.
     * @param string      $expires_at    When the access token expires, UTC `Y-m-d H:i:s`; empty when unknown.
     * @param bool        $test_mode     Sandbox seller.
     * @param string|null $location_id   Location payments are taken for.
     * @param string|null $currency      Lowercase currency of that location.
     */
    public function __construct(int $property_id, string $merchant_id, string $access_token, string $refresh_token, string $expires_at, bool $test_mode, ?string $location_id = null, ?string $currency = null)
    {
        $this->property_id = $property_id;
        $this->merchant_id = $merchant_id;
        $this->access_token = $access_token;
        $this->refresh_token = $refresh_token;
        $this->expires_at = $expires_at;
        $this->test_mode = $test_mode;
        $this->location_id = $location_id;
        $this->currency = $currency;
    }
    /**
     * Connection stored on a property row.
     *
     * @param array<string,mixed> $row Property row with `id` and the `square_*` columns.
     * @return self|null Null when no seller is connected.
     */
    public static function from_row(array $row): ?self
    {
        $merchant = (string) ($row['square_merchant_id'] ?? '');
        $access = (string) ($row['square_access_token'] ?? '');
        $refresh = (string) ($row['square_refresh_token'] ?? '');
        $property = (int) ($row['id'] ?? 0);
        if ($property <= 0 || '' === $merchant || '' === $access || '' === $refresh) {
            return null;
        }
        $location = (string) ($row['square_location_id'] ?? '');
        $currency = \strtolower((string) ($row['square_currency'] ?? ''));
        return new self($property, $merchant, $access, $refresh, (string) ($row['square_token_expires_at'] ?? ''), 1 === (int) ($row['square_test_mode'] ?? 0), '' === $location ? null : $location, '' === $currency ? null : $currency);
    }
    /**
     * Credentials payload a SquareAdapter accepts, from a property row.
     *
     * @param array<string,mixed> $row Property row.
     * @return string JSON payload; empty when no seller is connected.
     */
    public static function credentials_from_row(array $row): string
    {
        return (($nullsafeVariable1 = self::from_row($row)) ? $nullsafeVariable1->credentials() : null) ?? '';
    }
    /**
     * Connection from a credentials payload.
     *
     * @param string $credentials JSON payload from credentials().
     */
    public static function from_credentials(string $credentials): ?self
    {
        $data = \json_decode($credentials, \true);
        if (!\is_array($data)) {
            return null;
        }
        return self::from_row(array('id' => $data['property_id'] ?? 0, 'square_merchant_id' => $data['merchant_id'] ?? '', 'square_access_token' => $data['access_token'] ?? '', 'square_refresh_token' => $data['refresh_token'] ?? '', 'square_token_expires_at' => $data['expires_at'] ?? '', 'square_test_mode' => empty($data['test_mode']) ? 0 : 1, 'square_location_id' => $data['location_id'] ?? '', 'square_currency' => $data['currency'] ?? ''));
    }
    /**
     * Credentials payload; tokens stay encrypted.
     */
    public function credentials(): string
    {
        return (string) \wp_json_encode(array('property_id' => $this->property_id, 'merchant_id' => $this->merchant_id, 'access_token' => $this->access_token, 'refresh_token' => $this->refresh_token, 'expires_at' => $this->expires_at, 'test_mode' => $this->test_mode, 'location_id' => $this->location_id, 'currency' => $this->currency));
    }
    /**
     * The same connection with tokens the middleware issued on a refresh.
     *
     * @param string $access_token  New encrypted access token.
     * @param string $refresh_token New encrypted refresh token.
     * @param string $expires_at    New expiry, UTC `Y-m-d H:i:s`.
     */
    public function with_tokens(string $access_token, string $refresh_token, string $expires_at): self
    {
        return new self($this->property_id, $this->merchant_id, $access_token, $refresh_token, $expires_at, $this->test_mode, $this->location_id, $this->currency);
    }
    /**
     * Whether the access token expires within the given number of seconds.
     *
     * An unknown expiry counts as expiring, so the token is refreshed.
     *
     * @param int $seconds Window in seconds.
     * @param int $now     Current Unix time.
     */
    public function expires_within(int $seconds, int $now): bool
    {
        $expires = \strtotime($this->expires_at . ' UTC');
        return '' === $this->expires_at || \false === $expires || $expires - $now <= $seconds;
    }
    /**
     * Fields the middleware's decrypt call takes.
     *
     * @return array{access_token: string, refresh_token: string}
     */
    public function middleware_fields(): array
    {
        return array('access_token' => $this->access_token, 'refresh_token' => $this->refresh_token);
    }
    /**
     * Token columns to store on the property.
     *
     * @return array{square_merchant_id: string, square_access_token: string, square_refresh_token: string, square_token_expires_at: string|null, square_test_mode: int}
     */
    public function columns(): array
    {
        return array('square_merchant_id' => $this->merchant_id, 'square_access_token' => $this->access_token, 'square_refresh_token' => $this->refresh_token, 'square_token_expires_at' => '' === $this->expires_at ? null : $this->expires_at, 'square_test_mode' => $this->test_mode ? 1 : 0);
    }
    /**
     * Whether a handed-off seller has a well-formed merchant ID and a readable expiry.
     *
     * The middleware always sends the expiry; without it the location read at connect would
     * refresh, and store the new seller's tokens on the property before it is connected.
     *
     * @param string $merchant_id Merchant ID.
     * @param mixed  $expires_at  Expiry from the middleware.
     */
    public static function is_handoff(string $merchant_id, $expires_at): bool
    {
        return 1 === \preg_match('/^[A-Za-z0-9_-]{1,64}$/', $merchant_id) && '' !== self::expiry($expires_at);
    }
    /**
     * Expiry the middleware sends (ISO 8601) as a UTC column value.
     *
     * @param mixed $value Expiry from Square, e.g. `2026-12-14T10:00:00Z`.
     * @return string UTC `Y-m-d H:i:s`; empty when it cannot be read.
     */
    public static function expiry($value): string
    {
        $time = \is_string($value) ? \strtotime($value) : \false;
        return \false === $time ? '' : \gmdate('Y-m-d H:i:s', $time);
    }
}
