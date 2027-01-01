<?php

/**
 * Server-rendered fragments contributed by registered modules.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Frontend;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Container\ContainerFactory;
/**
 * Collects `ProModuleInterface::payment_fragments()` by slot name for the guest templates.
 *
 * `View/payment-section.php` renders its slots from `all()` (`subtitle_<method>` replaces the
 * subtitle of that method's card, `fields_<method>` fills it); `View/booking/details.php` renders
 * `details_promo` (between the check-in card and Payment), and the room and rate cards their
 * `room_card_*` and `rate_card_*` slots, with `render()`.
 */
final class ModuleFragments
{
    /**
     * Every registered renderer, by slot; numeric keys render after the payment methods.
     *
     * @return array<string, list<callable(array<string,mixed>):void>>
     */
    public static function all(): array
    {
        $fragments = array();
        foreach (ContainerFactory::get_module_registry()->all() as $module) {
            foreach ($module->payment_fragments() as $slot => $fragment) {
                $fragments[\is_int($slot) ? 'after_methods' : $slot][] = $fragment;
            }
        }
        return $fragments;
    }
    /**
     * Render one slot's fragments.
     *
     * @param string              $slot Slot name.
     * @param array<string,mixed> $view Template data passed to each fragment.
     */
    public static function render(string $slot, array $view): void
    {
        foreach (self::all()[$slot] ?? array() as $fragment) {
            $fragment($view);
        }
    }
}
