<?php
// Modified by Melograno Ventures on 2027-01-01 for Amelia Stay (PHP scoping and direct access protection).


/**
 * This file is generated. Do not edit it directly.
 */
declare (strict_types=1);
namespace AmeliaStayVendor\WP\McpSchema\Record;

defined( 'ABSPATH' ) || exit;

final class ListTasksResult extends \AmeliaStayVendor\WP\McpSchema\Record implements \AmeliaStayVendor\WP\McpSchema\Contract\ClientResult, \AmeliaStayVendor\WP\McpSchema\Contract\ServerResult
{
    public const DEFINITION = 'ListTasksResult';
    /**
     * @return \stdClass|null
     */
    public function getMeta(): ?\stdClass
    {
        /** @var \stdClass|null $value */
        $value = $this->declaredValue('_meta');
        return $value;
    }
    /**
     * @return null|string
     */
    public function getNextCursor(): ?string
    {
        /** @var null|string $value */
        $value = $this->declaredValue('nextCursor');
        return $value;
    }
    /**
     * @return array<int, \WP\McpSchema\Record\Task>
     */
    public function getTasks(): array
    {
        /** @var array<int, \WP\McpSchema\Record\Task> $value */
        $value = $this->declaredValue('tasks');
        return $value;
    }
}
