<?php
// Modified by Melograno Ventures on 2027-01-01 for Amelia Stay (PHP scoping and direct access protection).


/**
 * This file is generated. Do not edit it directly.
 */
declare (strict_types=1);
namespace AmeliaStayVendor\WP\McpSchema\Record;

defined( 'ABSPATH' ) || exit;

final class ResourceTemplateReference extends \AmeliaStayVendor\WP\McpSchema\Record
{
    public const DEFINITION = 'ResourceTemplateReference';
    /**
     * @return 'ref/resource'
     */
    public function getType(): string
    {
        /** @var 'ref/resource' $value */
        $value = $this->declaredValue('type');
        return $value;
    }
    /**
     * @return string
     */
    public function getUri(): string
    {
        /** @var string $value */
        $value = $this->declaredValue('uri');
        return $value;
    }
}
