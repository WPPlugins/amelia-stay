<?php
// Modified by Melograno Ventures on 2027-01-01 for Amelia Stay (PHP scoping and direct access protection).


/**
 * This file is generated. Do not edit it directly.
 */
declare (strict_types=1);
namespace AmeliaStayVendor\WP\McpSchema\Record;

defined( 'ABSPATH' ) || exit;

final class InputResponseRequestParams extends \AmeliaStayVendor\WP\McpSchema\Record
{
    public const DEFINITION = 'InputResponseRequestParams';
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
     * @return \WP\McpSchema\Record\InputResponses|null
     */
    public function getInputResponses(): ?\AmeliaStayVendor\WP\McpSchema\Record\InputResponses
    {
        /** @var \WP\McpSchema\Record\InputResponses|null $value */
        $value = $this->declaredValue('inputResponses');
        return $value;
    }
    /**
     * @return null|string
     */
    public function getRequestState(): ?string
    {
        /** @var null|string $value */
        $value = $this->declaredValue('requestState');
        return $value;
    }
}
