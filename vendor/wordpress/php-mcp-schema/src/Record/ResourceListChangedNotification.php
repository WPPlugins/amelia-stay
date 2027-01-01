<?php
// Modified by Melograno Ventures on 2027-01-01 for Amelia Stay (PHP scoping and direct access protection).


/**
 * This file is generated. Do not edit it directly.
 */
declare (strict_types=1);
namespace AmeliaStayVendor\WP\McpSchema\Record;

defined( 'ABSPATH' ) || exit;

final class ResourceListChangedNotification extends \AmeliaStayVendor\WP\McpSchema\Record implements \AmeliaStayVendor\WP\McpSchema\Contract\ServerNotification
{
    public const DEFINITION = 'ResourceListChangedNotification';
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
     * @return 'notifications/resources/list_changed'
     */
    public function getMethod(): string
    {
        /** @var 'notifications/resources/list_changed' $value */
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
