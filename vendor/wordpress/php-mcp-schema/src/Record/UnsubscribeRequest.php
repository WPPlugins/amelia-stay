<?php
// Modified by Melograno Ventures on 2027-01-01 for Amelia Stay (PHP scoping and direct access protection).


/**
 * This file is generated. Do not edit it directly.
 */
declare (strict_types=1);
namespace AmeliaStayVendor\WP\McpSchema\Record;

defined( 'ABSPATH' ) || exit;

final class UnsubscribeRequest extends \AmeliaStayVendor\WP\McpSchema\Record implements \AmeliaStayVendor\WP\McpSchema\Contract\ClientRequest
{
    public const DEFINITION = 'UnsubscribeRequest';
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
     * @return 'resources/unsubscribe'
     */
    public function getMethod(): string
    {
        /** @var 'resources/unsubscribe' $value */
        $value = $this->declaredValue('method');
        return $value;
    }
    /**
     * @return \WP\McpSchema\Record\UnsubscribeRequestParams
     */
    public function getParams(): \AmeliaStayVendor\WP\McpSchema\Record\UnsubscribeRequestParams
    {
        /** @var \WP\McpSchema\Record\UnsubscribeRequestParams $value */
        $value = $this->declaredValue('params');
        return $value;
    }
}
