<?php
// Modified by Melograno Ventures on 2027-01-01 for Amelia Stay (PHP scoping and direct access protection).


/**
 * This file is generated. Do not edit it directly.
 */
declare (strict_types=1);
namespace AmeliaStayVendor\WP\McpSchema\Record;

defined( 'ABSPATH' ) || exit;

final class SubscriptionsListenRequestParams extends \AmeliaStayVendor\WP\McpSchema\Record
{
    public const DEFINITION = 'SubscriptionsListenRequestParams';
    /**
     * @return \WP\McpSchema\Record\RequestMetaObject
     */
    public function getMeta(): \AmeliaStayVendor\WP\McpSchema\Record\RequestMetaObject
    {
        /** @var \WP\McpSchema\Record\RequestMetaObject $value */
        $value = $this->declaredValue('_meta');
        return $value;
    }
    /**
     * @return \WP\McpSchema\Record\SubscriptionFilter
     */
    public function getNotifications(): \AmeliaStayVendor\WP\McpSchema\Record\SubscriptionFilter
    {
        /** @var \WP\McpSchema\Record\SubscriptionFilter $value */
        $value = $this->declaredValue('notifications');
        return $value;
    }
}
