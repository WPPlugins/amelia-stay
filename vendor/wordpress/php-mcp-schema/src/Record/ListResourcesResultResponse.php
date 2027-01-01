<?php
// Modified by Melograno Ventures on 2027-01-01 for Amelia Stay (PHP scoping and direct access protection).


/**
 * This file is generated. Do not edit it directly.
 */
declare (strict_types=1);
namespace AmeliaStayVendor\WP\McpSchema\Record;

defined( 'ABSPATH' ) || exit;

final class ListResourcesResultResponse extends \AmeliaStayVendor\WP\McpSchema\Record
{
    public const DEFINITION = 'ListResourcesResultResponse';
    /**
     * @return float|int|string
     */
    public function getId()
    {
        /** @var float|int|string $value */
        $value = $this->declaredValue('id');
        return $value;
    }
    /**
     * @return '2.0'
     */
    public function getJsonrpc(): string
    {
        /** @var '2.0' $value */
        $value = $this->declaredValue('jsonrpc');
        return $value;
    }
    /**
     * @return \WP\McpSchema\Record\ListResourcesResult
     */
    public function getResult(): \AmeliaStayVendor\WP\McpSchema\Record\ListResourcesResult
    {
        /** @var \WP\McpSchema\Record\ListResourcesResult $value */
        $value = $this->declaredValue('result');
        return $value;
    }
}
