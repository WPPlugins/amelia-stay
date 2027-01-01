<?php

/**
 * Creates and manages the dedicated Amelia Stay MCP server instance.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Mcp;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\WP\Abilities\AbilityRegistrar;
use AmeliaStay\Infrastructure\WP\Abilities\Contract\AbilityDefinitionInterface;
use AmeliaStayVendor\WP\MCP\Core\McpServer;
use AmeliaStayVendor\WP\MCP\Domain\Utils\McpNameSanitizer;
use AmeliaStayVendor\WP\MCP\Infrastructure\Observability\NullMcpObservabilityHandler;
use AmeliaStayVendor\WP\MCP\Transport\HttpTransport;
use AmeliaStayVendor\WP\McpSchema\Record\Tool as ToolRecord;
use AmeliaStayVendor\WP\McpSchema\Schema;
/**
 * Instantiates `ameliastay-mcp-server` (`/wp-json/ameliastay/mcp`, under the plugin's own REST prefix) directly
 * without invoking `DefaultServerFactory` so `mcp-adapter/*` meta-abilities are never duplicated.
 */
final class AmeliaStayMcpServerRegistrar
{
    public const SERVER_ID = 'ameliastay-mcp-server';
    public const ROUTE_NAMESPACE = 'ameliastay';
    public const ROUTE_PATH = 'mcp';
    /**
     * Singleton server instance for the current request or CLI process.
     *
     * @var McpServer|null
     */
    private static ?McpServer $server = null;
    /**
     * Registered tool abilities indexed by sanitized MCP tool name (`ameliastay-*`).
     *
     * @var array<string, AbilityDefinitionInterface>
     */
    private static array $tool_abilities = array();
    /**
     * Build (or return cached) MCP server instance and register capability-aware list filters.
     *
     * @param AbilityRegistrar $abilities       Registered Amelia Stay abilities.
     * @param bool             $with_http_route Whether to attach `HttpTransport` (true on REST, false on pure CLI).
     */
    public static function boot_server(AbilityRegistrar $abilities, bool $with_http_route = \true): ?McpServer
    {
        if (!\class_exists('WP_Ability') || !\class_exists(McpServer::class)) {
            return null;
        }
        if (self::$server instanceof McpServer) {
            return self::$server;
        }
        self::$tool_abilities = self::index_tool_abilities($abilities);
        \add_filter('ameliastay_mcp_adapter_tools_list', array(self::class, 'filter_tools_list'), 10, 3);
        $transports = $with_http_route ? array(HttpTransport::class) : array();
        self::$server = new McpServer(self::SERVER_ID, self::ROUTE_NAMESPACE, self::ROUTE_PATH, \__('Amelia Stay Hotel Management', 'amelia-stay'), \__('Amelia Stay MCP server for hotel properties, availability, pricing, reservations, and guests.', 'amelia-stay'), \defined('AMELIA_STAY_VERSION') ? (string) \constant('AMELIA_STAY_VERSION') : '1.3.1', $transports, \AmeliaStay\Infrastructure\WP\Mcp\McpErrorHandler::class, NullMcpObservabilityHandler::class, $abilities->ids_by_mcp_type(AbilityDefinitionInterface::MCP_TYPE_TOOL), $abilities->ids_by_mcp_type(AbilityDefinitionInterface::MCP_TYPE_RESOURCE), $abilities->ids_by_mcp_type(AbilityDefinitionInterface::MCP_TYPE_PROMPT), array(\AmeliaStay\Infrastructure\WP\Mcp\McpTransportPermissionGate::class, 'can_access_transport'));
        return self::$server;
    }
    /**
     * Hide tools the current user cannot execute (capability, switched-off feature, or read-only mode)
     * from `tools/list` responses on `ameliastay-mcp-server`.
     *
     * Checks `AbilityDefinitionInterface::check_permission()` directly rather than
     * `McpTool::check_permission( array() )` because `AbilityPermissionChecker` in MCP Adapter 0.7.2+
     * validates required tool input fields prior to permission callbacks.
     *
     * @param array<int, mixed> $tools  Protocol Tool records.
     * @param McpServer         $server Active MCP server instance.
     * @param Schema            $schema Selected MCP protocol revision schema.
     *
     * @return list<mixed>
     */
    public static function filter_tools_list(array $tools, McpServer $server, Schema $schema): array
    {
        if (self::SERVER_ID !== $server->get_server_id()) {
            return \array_values($tools);
        }
        $visible = array();
        foreach ($tools as $tool) {
            if (!$tool instanceof ToolRecord) {
                $visible[] = $tool;
                continue;
            }
            $ability = self::$tool_abilities[$tool->getName()] ?? null;
            if ($ability instanceof AbilityDefinitionInterface && \true !== $ability->check_permission(null)) {
                continue;
            }
            $visible[] = self::strip_empty_array_default($tool, $schema);
        }
        return $visible;
    }
    /**
     * Index tool abilities by sanitized MCP tool name for fast capability checks during `tools/list`.
     *
     * @param AbilityRegistrar $abilities Registered abilities.
     *
     * @return array<string, AbilityDefinitionInterface>
     */
    private static function index_tool_abilities(AbilityRegistrar $abilities): array
    {
        $indexed = array();
        foreach ($abilities->all() as $ability) {
            if (AbilityDefinitionInterface::MCP_TYPE_TOOL !== $ability->mcp_type()) {
                continue;
            }
            $sanitized = McpNameSanitizer::sanitize_name($ability->id());
            if (\is_string($sanitized) && '' !== $sanitized) {
                $indexed[$sanitized] = $ability;
            }
        }
        return $indexed;
    }
    /**
     * Remove `"default": []` produced when `SchemaTransformer` casts `(object) array()` to `array()`
     * on object input schemas so strict MCP JSON Schema validators never see an array default on `type: object`.
     *
     * @param ToolRecord $tool   Tool protocol record.
     * @param Schema     $schema Selected MCP protocol revision schema.
     */
    private static function strip_empty_array_default(ToolRecord $tool, Schema $schema): ToolRecord
    {
        $input_schema = \get_object_vars($tool->getInputSchema());
        if (\array_key_exists('default', $input_schema) && array() === $input_schema['default']) {
            unset($input_schema['default']);
            $raw = \get_object_vars($tool->jsonSerialize());
            $raw['inputSchema'] = (object) $input_schema;
            return $schema->fromValue(ToolRecord::class, (object) $raw);
        }
        return $tool;
    }
    /**
     * Reset cached server instance for unit tests and multisite blog switches.
     */
    public static function reset(): void
    {
        self::$server = null;
        self::$tool_abilities = array();
    }
}
