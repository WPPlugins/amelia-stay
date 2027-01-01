<?php
// Modified by Melograno Ventures on 2027-01-01 for Amelia Stay (PHP scoping and direct access protection).


/**
 * This file is generated. Do not edit it directly.
 */
declare (strict_types=1);
namespace AmeliaStayVendor\WP\McpSchema\Record;

defined( 'ABSPATH' ) || exit;

final class NotificationMetaObject extends \AmeliaStayVendor\WP\McpSchema\Record
{
    public const DEFINITION = 'NotificationMetaObject';
    /**
     * @return float|int|null|string
     */
    public function getIoModelcontextprotocolSubscriptionId()
    {
        /** @var float|int|null|string $value */
        $value = $this->declaredValue('io.modelcontextprotocol/subscriptionId');
        return $value;
    }
}
