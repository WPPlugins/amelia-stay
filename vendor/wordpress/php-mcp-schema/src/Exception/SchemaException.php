<?php
// Modified by Melograno Ventures on 2027-01-01 for Amelia Stay (PHP scoping and direct access protection).


declare (strict_types=1);
namespace AmeliaStayVendor\WP\McpSchema\Exception;

defined( 'ABSPATH' ) || exit;

/**
 * Base class for every failure raised by the schema runtime.
 *
 * Extends `\InvalidArgumentException` so that consumers, including the official
 * MCP PHP SDK, can map rejected input to a JSON-RPC invalid params error with
 * one catch clause.
 */
class SchemaException extends \InvalidArgumentException
{
}
