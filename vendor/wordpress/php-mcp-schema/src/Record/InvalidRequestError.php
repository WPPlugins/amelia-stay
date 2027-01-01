<?php
// Modified by Melograno Ventures on 2027-01-01 for Amelia Stay (PHP scoping and direct access protection).


/**
 * This file is generated. Do not edit it directly.
 */
declare (strict_types=1);
namespace AmeliaStayVendor\WP\McpSchema\Record;

defined( 'ABSPATH' ) || exit;

final class InvalidRequestError extends \AmeliaStayVendor\WP\McpSchema\Record
{
    public const DEFINITION = 'InvalidRequestError';
    /**
     * @return -32600
     */
    public function getCode()
    {
        /** @var -32600 $value */
        $value = $this->declaredValue('code');
        return $value;
    }
    /**
     * @return mixed|null
     */
    public function getData()
    {
        /** @var mixed|null $value */
        $value = $this->declaredValue('data');
        return $value;
    }
    /**
     * @return string
     */
    public function getMessage(): string
    {
        /** @var string $value */
        $value = $this->declaredValue('message');
        return $value;
    }
}
