<?php
// Modified by Melograno Ventures on 2027-01-01 for Amelia Stay (PHP scoping and direct access protection).


/**
 * This file is generated. Do not edit it directly.
 */
declare (strict_types=1);
namespace AmeliaStayVendor\WP\McpSchema\Record;

defined( 'ABSPATH' ) || exit;

final class SubscriptionsListenResult extends \AmeliaStayVendor\WP\McpSchema\Record implements \AmeliaStayVendor\WP\McpSchema\Contract\ServerResult
{
    public const DEFINITION = 'SubscriptionsListenResult';
    /**
     * @return \WP\McpSchema\Record\SubscriptionsListenResultMetaObject
     */
    public function getMeta(): \AmeliaStayVendor\WP\McpSchema\Record\SubscriptionsListenResultMetaObject
    {
        /** @var \WP\McpSchema\Record\SubscriptionsListenResultMetaObject $value */
        $value = $this->declaredValue('_meta');
        return $value;
    }
    /**
     * @return string
     */
    public function getResultType(): string
    {
        /** @var string $value */
        $value = $this->declaredValue('resultType');
        return $value;
    }
}
