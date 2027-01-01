<?php
// Modified by Melograno Ventures on 2027-01-01 for Amelia Stay (PHP scoping and direct access protection).


/**
 * This file is generated. Do not edit it directly.
 */
declare (strict_types=1);
namespace AmeliaStayVendor\WP\McpSchema\Record;

defined( 'ABSPATH' ) || exit;

final class Notification extends \AmeliaStayVendor\WP\McpSchema\Record
{
    public const DEFINITION = 'Notification';
    /**
     * @return string
     */
    public function getMethod(): string
    {
        /** @var string $value */
        $value = $this->declaredValue('method');
        return $value;
    }
    /**
     * @return \stdClass|null
     */
    public function getParams(): ?\stdClass
    {
        /** @var \stdClass|null $value */
        $value = $this->declaredValue('params');
        return $value;
    }
}
