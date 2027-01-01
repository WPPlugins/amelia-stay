<?php

/**
 * Dispatches integration events without binding the application to WordPress hooks.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Shared\Port;

defined( 'ABSPATH' ) || exit;

/**
 * Fire-and-forget hooks for side effects (email, analytics, etc.).
 */
interface EventDispatcherInterface
{
    /**
     * Dispatch an event to listeners.
     *
     * @param string $event Event name.
     * @param mixed  ...$payload Arbitrary listener arguments.
     */
    public function dispatch(string $event, ...$payload): void;
}
