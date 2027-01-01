<?php
// Modified by Melograno Ventures on 2027-01-01 for Amelia Stay (PHP scoping and direct access protection).


/**
 * This file is generated. Do not edit it directly.
 */
declare (strict_types=1);
namespace AmeliaStayVendor\WP\McpSchema\Record;

defined( 'ABSPATH' ) || exit;

final class ElicitationCompleteNotification extends \AmeliaStayVendor\WP\McpSchema\Record implements \AmeliaStayVendor\WP\McpSchema\Contract\ServerNotification
{
    public const DEFINITION = 'ElicitationCompleteNotification';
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
     * @return 'notifications/elicitation/complete'
     */
    public function getMethod(): string
    {
        /** @var 'notifications/elicitation/complete' $value */
        $value = $this->declaredValue('method');
        return $value;
    }
    /**
     * @return \stdClass
     */
    public function getParams(): \stdClass
    {
        /** @var \stdClass $value */
        $value = $this->declaredValue('params');
        return $value;
    }
}
