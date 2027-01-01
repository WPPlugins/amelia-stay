<?php
// Modified by Melograno Ventures on 2027-01-01 for Amelia Stay (PHP scoping and direct access protection).


/**
 * This file is generated. Do not edit it directly.
 */
declare (strict_types=1);
namespace AmeliaStayVendor\WP\McpSchema\Record;

defined( 'ABSPATH' ) || exit;

final class ElicitRequestFormParams extends \AmeliaStayVendor\WP\McpSchema\Record implements \AmeliaStayVendor\WP\McpSchema\Contract\ElicitRequestParams
{
    public const DEFINITION = 'ElicitRequestFormParams';
    /**
     * Declared in: 2025-11-25.
     *
     * @return \stdClass|null
     */
    public function getMeta(): ?\stdClass
    {
        /** @var \stdClass|null $value */
        $value = $this->declaredValue('_meta');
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
    /**
     * @return 'form'|null
     */
    public function getMode(): ?string
    {
        /** @var 'form'|null $value */
        $value = $this->declaredValue('mode');
        return $value;
    }
    /**
     * @return \stdClass
     */
    public function getRequestedSchema(): \stdClass
    {
        /** @var \stdClass $value */
        $value = $this->declaredValue('requestedSchema');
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
