<?php
// Modified by Melograno Ventures on 2027-01-01 for Amelia Stay (PHP scoping and direct access protection).


/**
 * This file is generated. Do not edit it directly.
 */
declare (strict_types=1);
namespace AmeliaStayVendor\WP\McpSchema\Record;

defined( 'ABSPATH' ) || exit;

final class ToolUseContent extends \AmeliaStayVendor\WP\McpSchema\Record implements \AmeliaStayVendor\WP\McpSchema\Contract\SamplingMessageContentBlock
{
    public const DEFINITION = 'ToolUseContent';
    /**
     * @return \WP\McpSchema\Record\MetaObject|\stdClass|null
     */
    public function getMeta()
    {
        /** @var \WP\McpSchema\Record\MetaObject|\stdClass|null $value */
        $value = $this->declaredValue('_meta');
        return $value;
    }
    /**
     * @return string
     */
    public function getId(): string
    {
        /** @var string $value */
        $value = $this->declaredValue('id');
        return $value;
    }
    /**
     * @return \stdClass
     */
    public function getInput(): \stdClass
    {
        /** @var \stdClass $value */
        $value = $this->declaredValue('input');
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
     * @return 'tool_use'
     */
    public function getType(): string
    {
        /** @var 'tool_use' $value */
        $value = $this->declaredValue('type');
        return $value;
    }
}
