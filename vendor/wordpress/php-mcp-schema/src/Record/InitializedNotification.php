<?php
// Modified by Melograno Ventures on 2027-01-01 for Amelia Stay (PHP scoping and direct access protection).


/**
 * This file is generated. Do not edit it directly.
 */
declare (strict_types=1);
namespace AmeliaStayVendor\WP\McpSchema\Record;

defined( 'ABSPATH' ) || exit;

final class InitializedNotification extends \AmeliaStayVendor\WP\McpSchema\Record implements \AmeliaStayVendor\WP\McpSchema\Contract\ClientNotification
{
    public const DEFINITION = 'InitializedNotification';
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
     * @return 'notifications/initialized'
     */
    public function getMethod(): string
    {
        /** @var 'notifications/initialized' $value */
        $value = $this->declaredValue('method');
        return $value;
    }
    /**
     * @return \WP\McpSchema\Record\NotificationParams|null
     */
    public function getParams(): ?\AmeliaStayVendor\WP\McpSchema\Record\NotificationParams
    {
        /** @var \WP\McpSchema\Record\NotificationParams|null $value */
        $value = $this->declaredValue('params');
        return $value;
    }
}
