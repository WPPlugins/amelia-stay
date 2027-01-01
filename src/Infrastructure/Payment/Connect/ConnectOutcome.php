<?php

/**
 * How a connect flow through the Amelia middleware ended.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Payment\Connect;

defined( 'ABSPATH' ) || exit;

/**
 * Outcome of a connect flow, turned into the query the Settings page reads.
 *
 * Only known error codes reach the page; anything else is reported as connection_failed.
 */
final class ConnectOutcome
{
    /**
     * @var string
     * @readonly
     */
    public string $provider;
    /**
     * @var int|null
     * @readonly
     */
    public ?int $property_id;
    /**
     * @var string|null
     * @readonly
     */
    public ?string $error;
    /**
     * Error codes the Settings page explains.
     *
     * @var list<string>
     */
    public const ERRORS = array('access_denied', 'exchange_failed', 'expired', 'invalid', 'forbidden', 'mode_mismatch', 'no_location', 'connection_failed', 'save_failed');
    /**
     * Constructor.
     *
     * @param string      $provider    Provider the flow connected, e.g. `square`.
     * @param int|null    $property_id Property the flow was for, when known.
     * @param string|null $error       Error code; null when the account was connected.
     */
    private function __construct(string $provider, ?int $property_id, ?string $error)
    {
        $this->provider = $provider;
        $this->property_id = $property_id;
        $this->error = $error;
    }
    /**
     * The account was connected to the property.
     *
     * @param string $provider    Provider.
     * @param int    $property_id Property ID.
     */
    public static function connected(string $provider, int $property_id): self
    {
        return new self($provider, $property_id, null);
    }
    /**
     * The flow ended without a connection.
     *
     * @param string   $provider    Provider.
     * @param int|null $property_id Property ID, when known.
     * @param string   $error       Error code.
     */
    public static function failed(string $provider, ?int $property_id, string $error): self
    {
        return new self($provider, $property_id, \in_array($error, self::ERRORS, \true) ? $error : 'connection_failed');
    }
    /**
     * Query of the Settings page URL: `<provider>=connected` or `<provider>_error=<code>`, and the property.
     *
     * @return array<string, string>
     */
    public function query(): array
    {
        $query = null === $this->error ? array($this->provider => 'connected') : array($this->provider . '_error' => $this->error);
        if (null !== $this->property_id) {
            $query['property_id'] = (string) $this->property_id;
        }
        return $query;
    }
}
