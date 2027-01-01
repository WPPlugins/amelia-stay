<?php
// Modified by Melograno Ventures on 2027-01-01 for Amelia Stay (PHP scoping and direct access protection).


/**
 * This file is generated. Do not edit it directly.
 */
declare (strict_types=1);
namespace AmeliaStayVendor\WP\McpSchema\Record;

defined( 'ABSPATH' ) || exit;

final class CallToolRequestParams extends \AmeliaStayVendor\WP\McpSchema\Record
{
    public const DEFINITION = 'CallToolRequestParams';
    /**
     * @return \WP\McpSchema\Record\RequestMetaObject|\stdClass|null
     */
    public function getMeta()
    {
        /** @var \WP\McpSchema\Record\RequestMetaObject|\stdClass|null $value */
        $value = $this->declaredValue('_meta');
        return $value;
    }
    /**
     * @return \stdClass|null
     */
    public function getArguments(): ?\stdClass
    {
        /** @var \stdClass|null $value */
        $value = $this->declaredValue('arguments');
        return $value;
    }
    /**
     * Declared in: 2026-07-28.
     *
     * @return \WP\McpSchema\Record\InputResponses|null
     */
    public function getInputResponses(): ?\AmeliaStayVendor\WP\McpSchema\Record\InputResponses
    {
        /** @var \WP\McpSchema\Record\InputResponses|null $value */
        $value = $this->declaredValue('inputResponses');
        return $value;
    }
    /**
     * @return string
     */
    public function getName(): string
    {
        /** @var string $value */
        $value = $this->declaredValue('name');
        return $value;
    }
    /**
     * Declared in: 2026-07-28.
     *
     * @return null|string
     */
    public function getRequestState(): ?string
    {
        /** @var null|string $value */
        $value = $this->declaredValue('requestState');
        return $value;
    }
    /**
     * Declared in: 2025-11-25.
     *
     * @return \WP\McpSchema\Record\TaskMetadata|null
     */
    public function getTask(): ?\AmeliaStayVendor\WP\McpSchema\Record\TaskMetadata
    {
        /** @var \WP\McpSchema\Record\TaskMetadata|null $value */
        $value = $this->declaredValue('task');
        return $value;
    }
}
