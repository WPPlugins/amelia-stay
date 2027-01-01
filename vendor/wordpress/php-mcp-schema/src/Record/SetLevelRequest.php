<?php
// Modified by Melograno Ventures on 2027-01-01 for Amelia Stay (PHP scoping and direct access protection).


/**
 * This file is generated. Do not edit it directly.
 */
declare (strict_types=1);
namespace AmeliaStayVendor\WP\McpSchema\Record;

defined( 'ABSPATH' ) || exit;

final class SetLevelRequest extends \AmeliaStayVendor\WP\McpSchema\Record implements \AmeliaStayVendor\WP\McpSchema\Contract\ClientRequest
{
    public const DEFINITION = 'SetLevelRequest';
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
     * @return 'logging/setLevel'
     */
    public function getMethod(): string
    {
        /** @var 'logging/setLevel' $value */
        $value = $this->declaredValue('method');
        return $value;
    }
    /**
     * @return \WP\McpSchema\Record\SetLevelRequestParams
     */
    public function getParams(): \AmeliaStayVendor\WP\McpSchema\Record\SetLevelRequestParams
    {
        /** @var \WP\McpSchema\Record\SetLevelRequestParams $value */
        $value = $this->declaredValue('params');
        return $value;
    }
}
