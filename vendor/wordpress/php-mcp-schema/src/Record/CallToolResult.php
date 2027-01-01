<?php
// Modified by Melograno Ventures on 2027-01-01 for Amelia Stay (PHP scoping and direct access protection).


/**
 * This file is generated. Do not edit it directly.
 */
declare (strict_types=1);
namespace AmeliaStayVendor\WP\McpSchema\Record;

defined( 'ABSPATH' ) || exit;

final class CallToolResult extends \AmeliaStayVendor\WP\McpSchema\Record implements \AmeliaStayVendor\WP\McpSchema\Contract\ServerResult
{
    public const DEFINITION = 'CallToolResult';
    /**
     * @return \WP\McpSchema\Record\ResultMetaObject|\stdClass|null
     */
    public function getMeta()
    {
        /** @var \WP\McpSchema\Record\ResultMetaObject|\stdClass|null $value */
        $value = $this->declaredValue('_meta');
        return $value;
    }
    /**
     * @return array<int, \WP\McpSchema\Contract\ContentBlock>
     */
    public function getContent(): array
    {
        /** @var array<int, \WP\McpSchema\Contract\ContentBlock> $value */
        $value = $this->declaredValue('content');
        return $value;
    }
    /**
     * @return bool|null
     */
    public function getIsError(): ?bool
    {
        /** @var bool|null $value */
        $value = $this->declaredValue('isError');
        return $value;
    }
    /**
     * Declared in: 2026-07-28.
     *
     * @return null|string
     */
    public function getResultType(): ?string
    {
        /** @var null|string $value */
        $value = $this->declaredValue('resultType');
        return $value;
    }
    /**
     * @return \stdClass|mixed|null
     */
    public function getStructuredContent()
    {
        /** @var \stdClass|mixed|null $value */
        $value = $this->declaredValue('structuredContent');
        return $value;
    }
}
