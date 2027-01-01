<?php
// Modified by Melograno Ventures on 2027-01-01 for Amelia Stay (PHP scoping and direct access protection).


declare (strict_types=1);
namespace AmeliaStayVendor\WP\McpSchema\Exception;

defined( 'ABSPATH' ) || exit;

final class UnavailableTypeException extends SchemaException
{
    public static function unsupportedRoot(string $class): self
    {
        return new self(sprintf('%s is not a supported schema construction root.', $class));
    }
    public static function forRevision(string $class, string $revision): self
    {
        return new self(sprintf('%s is not available in MCP revision %s.', $class, $revision));
    }
}
