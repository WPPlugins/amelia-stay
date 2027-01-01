<?php
// Modified by Melograno Ventures on 2027-01-01 for Amelia Stay (PHP scoping and direct access protection).


/**
 * This file is generated. Do not edit it directly.
 */
declare (strict_types=1);
namespace AmeliaStayVendor\WP\McpSchema\Record;

defined( 'ABSPATH' ) || exit;

final class ListRootsRequest extends \AmeliaStayVendor\WP\McpSchema\Record implements \AmeliaStayVendor\WP\McpSchema\Contract\InputRequest, \AmeliaStayVendor\WP\McpSchema\Contract\ServerRequest
{
    public const DEFINITION = 'ListRootsRequest';
    /**
     * Declared in: 2025-11-25.
     *
     * @return float|int|null|string
     */
    public function getId()
    {
        /** @var float|int|null|string $value */
        $value = $this->declaredValue('id');
        return $value;
    }
    /**
     * Declared in: 2025-11-25.
     *
     * @return '2.0'|null
     */
    public function getJsonrpc(): ?string
    {
        /** @var '2.0'|null $value */
        $value = $this->declaredValue('jsonrpc');
        return $value;
    }
    /**
     * @return 'roots/list'
     */
    public function getMethod(): string
    {
        /** @var 'roots/list' $value */
        $value = $this->declaredValue('method');
        return $value;
    }
    /**
     * @return \WP\McpSchema\Record\RequestParams|\stdClass|null
     */
    public function getParams()
    {
        /** @var \WP\McpSchema\Record\RequestParams|\stdClass|null $value */
        $value = $this->declaredValue('params');
        return $value;
    }
}
