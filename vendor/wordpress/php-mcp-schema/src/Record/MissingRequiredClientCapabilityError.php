<?php
// Modified by Melograno Ventures on 2027-01-01 for Amelia Stay (PHP scoping and direct access protection).


/**
 * This file is generated. Do not edit it directly.
 */
declare (strict_types=1);
namespace AmeliaStayVendor\WP\McpSchema\Record;

defined( 'ABSPATH' ) || exit;

final class MissingRequiredClientCapabilityError extends \AmeliaStayVendor\WP\McpSchema\Record
{
    public const DEFINITION = 'MissingRequiredClientCapabilityError';
    /**
     * @return \WP\McpSchema\Record\Error
     */
    public function getError(): \AmeliaStayVendor\WP\McpSchema\Record\Error
    {
        /** @var \WP\McpSchema\Record\Error $value */
        $value = $this->declaredValue('error');
        return $value;
    }
    /**
     * @return float|int|null|string
     */
    public function getId()
    {
        /** @var float|int|null|string $value */
        $value = $this->declaredValue('id');
        return $value;
    }
    /**
     * @return '2.0'
     */
    public function getJsonrpc(): string
    {
        /** @var '2.0' $value */
        $value = $this->declaredValue('jsonrpc');
        return $value;
    }
}
