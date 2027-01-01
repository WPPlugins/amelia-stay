<?php

/**
 * Divi 5 module dependency registration and frontend shell renderer.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Divi\Booking;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\WP\Bootstrap\BookingDiviBootstrap;
use ET\Builder\Framework\DependencyManagement\Interfaces\DependencyInterface;
use ET\Builder\FrontEnd\BlockParser\BlockParserStore;
use ET\Builder\FrontEnd\Module\Style;
use ET\Builder\Packages\Module\Layout\Components\ModuleElements\ModuleElements;
use ET\Builder\Packages\Module\Module;
use ET\Builder\Packages\Module\Options\Element\ElementClassnames;
use WP_Block;
/**
 * Registers the Divi 5 booking module with Divi's dependency tree and wraps rendered output in `Module::render()`.
 */
final class BookingDiviDependency implements DependencyInterface
{
    /**
     * Hook module registration onto WordPress `init` when Divi 5 loads dependencies.
     */
    public function load(): void
    {
        \add_action('init', array(BookingDiviBootstrap::class, 'register_module'));
    }
    /**
     * Wrap booking HTML inside Divi 5's `Module::render()` container when Divi block context is available.
     *
     * @param array<string, mixed> $attrs    Module attributes.
     * @param string               $html     Inner booking form HTML.
     * @param mixed                $block    Parsed WP_Block instance.
     * @param mixed                $elements Divi ModuleElements helper.
     */
    public static function render_shell(array $attrs, string $html, $block = null, $elements = null): string
    {
        if ('' === $html) {
            return '';
        }
        if (!$block instanceof WP_Block || !$elements instanceof ModuleElements || !\class_exists(Module::class)) {
            return $html;
        }
        $parsed_block = $block->parsed_block;
        $module_id = (string) ($parsed_block['id'] ?? '');
        $order_index = $parsed_block['orderIndex'] ?? 0;
        $store_instance = $parsed_block['storeInstance'] ?? null;
        $parent = self::parent_block($module_id, $store_instance);
        $inner_content = $elements->style_components(array('attrName' => 'module')) . '<div class="et_pb_module_inner amst-divi-booking__inner">' . $html . '</div>';
        return (string) Module::render(array('orderIndex' => $order_index, 'storeInstance' => $store_instance, 'attrs' => $attrs, 'elements' => $elements, 'id' => $module_id, 'name' => self::block_type_prop($block, 'name', \AmeliaStay\Infrastructure\WP\Divi\Booking\BookingDiviModule::NAME), 'classnamesFunction' => array(self::class, 'module_classnames'), 'moduleCategory' => self::block_type_prop($block, 'category', 'module'), 'stylesComponent' => array(self::class, 'module_styles'), 'scriptDataComponent' => array(self::class, 'module_script_data'), 'parentAttrs' => self::parent_attrs($parent), 'parentId' => self::parent_string($parent, 'id'), 'parentName' => self::parent_string($parent, 'blockName'), 'children' => $inner_content));
    }
    /**
     * Register Divi 5 decoration classnames for the module wrapper.
     *
     * @param array<string, mixed> $args Render callback arguments.
     */
    public static function module_classnames(array $args): void
    {
        $classnames_instance = $args['classnamesInstance'] ?? null;
        if (!\is_object($classnames_instance) || !\method_exists($classnames_instance, 'add') || !\class_exists(ElementClassnames::class)) {
            return;
        }
        $attrs = \is_array($args['attrs'] ?? null) ? $args['attrs'] : array();
        $decoration = \is_array($attrs['module']['decoration'] ?? null) ? $attrs['module']['decoration'] : array();
        $classnames_instance->add(ElementClassnames::classnames(array('attrs' => $decoration)));
    }
    /**
     * Register Divi 5 frontend styles for the module wrapper.
     *
     * @param array<string, mixed> $args Render callback arguments.
     */
    public static function module_styles(array $args): void
    {
        $elements = $args['elements'] ?? null;
        if (!$elements instanceof ModuleElements || !\class_exists(Style::class)) {
            return;
        }
        $settings = \is_array($args['settings'] ?? null) ? $args['settings'] : array();
        $visibility = $settings['disabledModuleVisibility'] ?? null;
        Style::add(array('id' => $args['id'] ?? '', 'name' => $args['name'] ?? \AmeliaStay\Infrastructure\WP\Divi\Booking\BookingDiviModule::NAME, 'orderIndex' => $args['orderIndex'] ?? 0, 'storeInstance' => $args['storeInstance'] ?? null, 'styles' => array($elements->style(array('attrName' => 'module', 'styleProps' => array('disabledOn' => array('disabledModuleVisibility' => $visibility)))))));
    }
    /**
     * Register Divi 5 script data for the module wrapper.
     *
     * @param array<string, mixed> $args Render callback arguments.
     */
    public static function module_script_data(array $args): void
    {
        $elements = $args['elements'] ?? null;
        if ($elements instanceof ModuleElements) {
            $elements->script_data(array('attrName' => 'module'));
        }
    }
    /**
     * Read parent block metadata when `BlockParserStore` is available.
     *
     * @param string $module_id      Current module ID.
     * @param mixed  $store_instance Divi block parser store instance.
     * @return object|null
     */
    private static function parent_block(string $module_id, $store_instance)
    {
        if ('' === $module_id || !\class_exists(BlockParserStore::class)) {
            return null;
        }
        $parent = BlockParserStore::get_parent($module_id, $store_instance);
        return \is_object($parent) ? $parent : null;
    }
    /**
     * Read a string property on `$block->block_type` with a safe fallback.
     *
     * @param WP_Block $block    Block instance.
     * @param string   $property Property name.
     * @param string   $fallback Fallback value.
     */
    private static function block_type_prop(WP_Block $block, string $property, string $fallback): string
    {
        if (!isset($block->block_type->{$property})) {
            return $fallback;
        }
        $value = (string) $block->block_type->{$property};
        return '' === $value ? $fallback : $value;
    }
    /**
     * Extract parent attributes array safely.
     *
     * @param object|null $parent_block Parent block record.
     * @return array<string, mixed>
     */
    private static function parent_attrs($parent_block): array
    {
        if (!\is_object($parent_block) || !isset($parent_block->attrs) || !\is_array($parent_block->attrs)) {
            return array();
        }
        return $parent_block->attrs;
    }
    /**
     * Extract a string property on the parent block record.
     *
     * @param object|null $parent_block Parent block record.
     * @param string      $property     Property name.
     */
    private static function parent_string($parent_block, string $property): string
    {
        if (!\is_object($parent_block) || !isset($parent_block->{$property})) {
            return '';
        }
        return (string) $parent_block->{$property};
    }
}
