<?php
// Modified by Melograno Ventures on 2027-01-01 for Amelia Stay (PHP scoping and direct access protection).


/**
 * This file is generated. Do not edit it directly.
 */
declare (strict_types=1);
namespace AmeliaStayVendor\WP\McpSchema\Record;

defined( 'ABSPATH' ) || exit;

final class ResultMetaObject extends \AmeliaStayVendor\WP\McpSchema\Record
{
    public const DEFINITION = 'ResultMetaObject';
    /**
     * @return \WP\McpSchema\Record\Implementation|null
     */
    public function getIoModelcontextprotocolServerInfo(): ?\AmeliaStayVendor\WP\McpSchema\Record\Implementation
    {
        /** @var \WP\McpSchema\Record\Implementation|null $value */
        $value = $this->declaredValue('io.modelcontextprotocol/serverInfo');
        return $value;
    }
}
