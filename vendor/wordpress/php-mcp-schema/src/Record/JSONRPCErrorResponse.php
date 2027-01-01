<?php
// Modified by Melograno Ventures on 2027-01-01 for Amelia Stay (PHP scoping and direct access protection).


/**
 * This file is generated. Do not edit it directly.
 */
declare (strict_types=1);
namespace AmeliaStayVendor\WP\McpSchema\Record;

defined( 'ABSPATH' ) || exit;

final class JSONRPCErrorResponse extends \AmeliaStayVendor\WP\McpSchema\Record implements \AmeliaStayVendor\WP\McpSchema\Contract\JSONRPCMessage, \AmeliaStayVendor\WP\McpSchema\Contract\JSONRPCResponse
{
    public const DEFINITION = 'JSONRPCErrorResponse';
    /**
     * @return \WP\McpSchema\Record\Error
     */
    public function getError(): \AmeliaStayVendor\WP\McpSchema\Record\Error
    {
        /** @var \WP\McpSchema\Record\Error $value */
        $value = $this->declaredValue('error');
        return $value;
    }
    /**
     * @return float|int|null|string
     */
    public function getId()
    {
        /** @var float|int|null|string $value */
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
}
