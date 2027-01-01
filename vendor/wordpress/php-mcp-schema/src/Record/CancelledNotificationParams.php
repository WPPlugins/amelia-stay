<?php
// Modified by Melograno Ventures on 2027-01-01 for Amelia Stay (PHP scoping and direct access protection).


/**
 * This file is generated. Do not edit it directly.
 */
declare (strict_types=1);
namespace AmeliaStayVendor\WP\McpSchema\Record;

defined( 'ABSPATH' ) || exit;

final class CancelledNotificationParams extends \AmeliaStayVendor\WP\McpSchema\Record
{
    public const DEFINITION = 'CancelledNotificationParams';
    /**
     * @return \WP\McpSchema\Record\NotificationMetaObject|\stdClass|null
     */
    public function getMeta()
    {
        /** @var \WP\McpSchema\Record\NotificationMetaObject|\stdClass|null $value */
        $value = $this->declaredValue('_meta');
        return $value;
    }
    /**
     * @return null|string
     */
    public function getReason(): ?string
    {
        /** @var null|string $value */
        $value = $this->declaredValue('reason');
        return $value;
    }
    /**
     * @return float|int|null|string
     */
    public function getRequestId()
    {
        /** @var float|int|null|string $value */
        $value = $this->declaredValue('requestId');
        return $value;
    }
}
