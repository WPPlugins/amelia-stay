<?php
// Modified by Melograno Ventures on 2027-01-01 for Amelia Stay (PHP scoping and direct access protection).


declare (strict_types=1);
namespace AmeliaStayVendor\WP\McpSchema\Exception;

defined( 'ABSPATH' ) || exit;

final class UnsupportedRevisionException extends SchemaException
{
    /**
     * @param array<int, string> $supported
     */
    public static function forRevision(string $revision, array $supported): self
    {
        return new self(sprintf('Unsupported MCP revision "%s". Supported revisions: %s.', $revision, implode(', ', $supported)));
    }
}
