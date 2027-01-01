<?php

/**
 * Gateway-neutral administration of middleware connections.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Payment\Connect;

defined( 'ABSPATH' ) || exit;

/** Shared connection actions exposed by the core payment admin controller. */
interface ConnectAdministration extends \AmeliaStay\Infrastructure\Payment\Connect\ConnectFlow
{
    /** The middleware could not disconnect the existing connection. */
    public const FAILED = 'failed';
    /**
     * Build the middleware URL for a connection started by this user.
     *
     * @param int  $property_id Property ID.
     * @param bool $test_mode   Whether to connect the sandbox account.
     * @param int  $user_id     User who starts the flow.
     */
    public function start_url(int $property_id, bool $test_mode, int $user_id): string;
    /**
     * Disconnect a property; null means that the property does not exist.
     *
     * @param int $property_id Property ID.
     */
    public function disconnect(int $property_id): ?string;
}
