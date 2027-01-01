<?php

/**
 * Contract for a single WordPress Ability definition.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Abilities\Contract;

defined( 'ABSPATH' ) || exit;

use WP_Error;
/**
 * Transport-neutral contract implemented by every Amelia Stay ability, resource, and prompt.
 */
interface AbilityDefinitionInterface
{
    public const MCP_TYPE_TOOL = 'tool';
    public const MCP_TYPE_RESOURCE = 'resource';
    public const MCP_TYPE_PROMPT = 'prompt';
    /**
     * Namespaced ability identifier (e.g. `ameliastay/get-property-overview`).
     */
    public function id(): string;
    /**
     * MCP primitive projection type (`tool`, `resource`, or `prompt`).
     */
    public function mcp_type(): string;
    /**
     * Arguments passed to {@see \wp_register_ability()}.
     *
     * @return array<string, mixed>
     */
    public function registration_args(): array;
    /**
     * Check whether the current WordPress user may discover and execute this ability.
     *
     * @param mixed $_input Optional ability input.
     *
     * @return bool|WP_Error
     */
    public function check_permission($_input = null);
}
