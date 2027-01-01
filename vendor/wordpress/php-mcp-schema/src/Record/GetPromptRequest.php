<?php
// Modified by Melograno Ventures on 2027-01-01 for Amelia Stay (PHP scoping and direct access protection).


/**
 * This file is generated. Do not edit it directly.
 */
declare (strict_types=1);
namespace AmeliaStayVendor\WP\McpSchema\Record;

defined( 'ABSPATH' ) || exit;

final class GetPromptRequest extends \AmeliaStayVendor\WP\McpSchema\Record implements \AmeliaStayVendor\WP\McpSchema\Contract\ClientRequest
{
    public const DEFINITION = 'GetPromptRequest';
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
     * @return 'prompts/get'
     */
    public function getMethod(): string
    {
        /** @var 'prompts/get' $value */
        $value = $this->declaredValue('method');
        return $value;
    }
    /**
     * @return \WP\McpSchema\Record\GetPromptRequestParams
     */
    public function getParams(): \AmeliaStayVendor\WP\McpSchema\Record\GetPromptRequestParams
    {
        /** @var \WP\McpSchema\Record\GetPromptRequestParams $value */
        $value = $this->declaredValue('params');
        return $value;
    }
}
