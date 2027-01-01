<?php

/**
 * Demo data record in a WordPress option.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Setup;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Setup\Port\DemoStateStorageInterface;
use RuntimeException;
/**
 * The `ameliastay_demo` option, not autoloaded (read on the setup and dashboard pages only).
 * Removed with every other `ameliastay_*` option on uninstall.
 */
final class WpDemoStateStorage implements DemoStateStorageInterface
{
    public const OPTION = 'ameliastay_demo';
    /**
     * {@inheritDoc}
     *
     * @return array{property_id:int,guest_ids:list<int>,booking_ids:list<int>,installed_at:string}|null
     */
    public function load(): ?array
    {
        $state = \get_option(self::OPTION, null);
        if (!\is_array($state) || (int) ($state['property_id'] ?? 0) < 1) {
            return null;
        }
        return array('property_id' => (int) $state['property_id'], 'guest_ids' => self::ids($state['guest_ids'] ?? null), 'booking_ids' => self::ids($state['booking_ids'] ?? null), 'installed_at' => (string) ($state['installed_at'] ?? ''));
    }
    /**
     * {@inheritDoc}
     *
     * @param array{property_id:int,guest_ids:list<int>,booking_ids:list<int>,installed_at:string} $state Record.
     *
     * @throws RuntimeException When the record does not read back as saved.
     */
    public function save(array $state): void
    {
        \update_option(self::OPTION, $state, \false);
        // `update_option` is false for a failed write and for an unchanged value alike: read back.
        $saved = $this->load();
        $expected_guests = self::ids($state['guest_ids']);
        $expected_books = self::ids($state['booking_ids']);
        if (null === $saved || $saved['property_id'] !== $state['property_id'] || $saved['guest_ids'] !== $expected_guests || $saved['booking_ids'] !== $expected_books) {
            throw new RuntimeException('The demo data record could not be saved.');
        }
    }
    /**
     * {@inheritDoc}
     *
     * @throws RuntimeException When the record is still there afterwards.
     */
    public function clear(): void
    {
        \delete_option(self::OPTION);
        // `delete_option` is false for a failed delete and for an absent option alike: read back.
        if (null !== $this->load()) {
            throw new RuntimeException('The demo data record could not be removed.');
        }
    }
    /**
     * Positive integers of a stored list.
     *
     * @param mixed $value Stored value.
     *
     * @return list<int>
     */
    private static function ids($value): array
    {
        if (!\is_array($value)) {
            return array();
        }
        return \array_values(\array_filter(\array_map('intval', $value), static fn(int $id): bool => $id > 0));
    }
}
