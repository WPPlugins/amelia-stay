<?php
// Modified by Melograno Ventures on 2027-01-01 for Amelia Stay (PHP scoping and direct access protection).


/**
 * System method handlers for MCP requests.
 *
 * @package McpAdapter
 */
declare (strict_types=1);
namespace AmeliaStayVendor\WP\MCP\Handlers\System;

defined( 'ABSPATH' ) || exit;

use AmeliaStayVendor\WP\MCP\Core\McpRequestContext;
use AmeliaStayVendor\WP\McpSchema\Record\PingRequest;
/**
 * Handles system-related MCP methods.
 */
class SystemHandler
{
    /**
     * Handles the ping request.
     *
     * @param \WP\McpSchema\Record\PingRequest $request Validated request.
     * @param \WP\MCP\Core\McpRequestContext $request_context Exact request context.
     * @return array<string, mixed> Logical empty result.
     * @since 0.7.0
     */
    public function ping(PingRequest $request, McpRequestContext $request_context): array
    {
        unset($request, $request_context);
        return array();
    }
}
