<?php
// Modified by Melograno Ventures on 2027-01-01 for Amelia Stay (PHP scoping and direct access protection).


declare (strict_types=1);
namespace AmeliaStayVendor\WP\McpSchema\Exception;

defined( 'ABSPATH' ) || exit;

final class UnknownFieldException extends SchemaException
{
    public static function forField(string $recordClass, string $field): self
    {
        return new self(sprintf('Field "%s" is not declared or present on %s.', $field, $recordClass));
    }
}
