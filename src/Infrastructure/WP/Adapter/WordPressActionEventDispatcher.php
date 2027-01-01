<?php

/**
 * Bridges {@see EventDispatcherInterface} to WordPress actions.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Adapter;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Shared\Port\EventDispatcherInterface;
/**
 * Dispatches via `do_action` when available.
 *
 * Every event becomes a public WordPress action, so its name must carry the plugin prefix: an
 * unprefixed name is a programming error and is refused before anything is fired.
 */
final class WordPressActionEventDispatcher implements EventDispatcherInterface
{
    private const PREFIX = 'ameliastay_';
    /**
     * Dispatches a WordPress action with optional arguments.
     *
     * @param string $event   Hook name, starting with `ameliastay_`.
     * @param mixed  ...$payload Listener arguments.
     *
     * @throws \InvalidArgumentException When the hook name does not start with `ameliastay_`.
     */
    public function dispatch(string $event, ...$payload): void
    {
        if (strncmp($event, self::PREFIX, strlen(self::PREFIX)) !== 0) {
            throw new \InvalidArgumentException('Event names must start with "ameliastay_".');
        }
        if (!\function_exists('do_action') && !\function_exists('AmeliaStayVendor\do_action')) {
            return;
        }
        // The action fired is $event itself, written as its literal prefix plus the rest, so the
        // call reads as one of this plugin's hooks.
        $suffix = (string) \substr($event, \strlen(self::PREFIX));
        if (array() === $payload) {
            \do_action('ameliastay_' . $suffix);
            return;
        }
        \do_action('ameliastay_' . $suffix, ...$payload);
    }
}
