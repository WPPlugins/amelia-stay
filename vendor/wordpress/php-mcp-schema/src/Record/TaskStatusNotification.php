<?php
// Modified by Melograno Ventures on 2027-01-01 for Amelia Stay (PHP scoping and direct access protection).


/**
 * This file is generated. Do not edit it directly.
 */
declare (strict_types=1);
namespace AmeliaStayVendor\WP\McpSchema\Record;

defined( 'ABSPATH' ) || exit;

final class TaskStatusNotification extends \AmeliaStayVendor\WP\McpSchema\Record implements \AmeliaStayVendor\WP\McpSchema\Contract\ClientNotification, \AmeliaStayVendor\WP\McpSchema\Contract\ServerNotification
{
    public const DEFINITION = 'TaskStatusNotification';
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
     * @return 'notifications/tasks/status'
     */
    public function getMethod(): string
    {
        /** @var 'notifications/tasks/status' $value */
        $value = $this->declaredValue('method');
        return $value;
    }
    /**
     * @return \WP\McpSchema\Record\TaskStatusNotificationParams
     */
    public function getParams(): \AmeliaStayVendor\WP\McpSchema\Record\TaskStatusNotificationParams
    {
        /** @var \WP\McpSchema\Record\TaskStatusNotificationParams $value */
        $value = $this->declaredValue('params');
        return $value;
    }
}
