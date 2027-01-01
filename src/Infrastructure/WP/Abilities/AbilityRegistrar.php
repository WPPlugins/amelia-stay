<?php

/**
 * Registers Amelia Stay domain abilities with WordPress Core.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Abilities;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\WP\Abilities\Contract\AbilityDefinitionInterface;
/**
 * Holds the ordered collection of {@see AbilityDefinitionInterface} services and registers them on `wp_abilities_api_init`.
 */
final class AbilityRegistrar
{
    /**
     * Registered ability definitions.
     *
     * @var list<AbilityDefinitionInterface>
     */
    private array $abilities;
    /**
     * Constructor.
     *
     * @param array<int, AbilityDefinitionInterface> $abilities Ability definitions in registration order.
     */
    public function __construct(array $abilities)
    {
        $this->abilities = \array_values($abilities);
    }
    /**
     * Register every ability in WordPress Core's Abilities Registry.
     */
    public function register_all(): void
    {
        if (!\function_exists('wp_register_ability') && !\function_exists('AmeliaStayVendor\wp_register_ability')) {
            return;
        }
        foreach ($this->abilities as $ability) {
            \wp_register_ability($ability->id(), $ability->registration_args());
        }
    }
    /**
     * Return ability IDs matching the requested MCP primitive type (`tool`, `resource`, or `prompt`).
     *
     * @param string $mcp_type One of `AbilityDefinitionInterface::MCP_TYPE_*`.
     *
     * @return list<string>
     */
    public function ids_by_mcp_type(string $mcp_type): array
    {
        $ids = array();
        foreach ($this->abilities as $ability) {
            if ($mcp_type === $ability->mcp_type()) {
                $ids[] = $ability->id();
            }
        }
        return $ids;
    }
    /**
     * Return all configured ability definitions.
     *
     * @return list<AbilityDefinitionInterface>
     */
    public function all(): array
    {
        return $this->abilities;
    }
}
