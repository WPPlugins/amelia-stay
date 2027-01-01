<?php
// Modified by Melograno Ventures on 2027-01-01 for Amelia Stay (PHP scoping and direct access protection).


/**
 * This file is generated. Do not edit it directly.
 */
declare (strict_types=1);
namespace AmeliaStayVendor\WP\McpSchema\Record;

defined( 'ABSPATH' ) || exit;

final class RelatedTaskMetadata extends \AmeliaStayVendor\WP\McpSchema\Record
{
    public const DEFINITION = 'RelatedTaskMetadata';
    /**
     * @return string
     */
    public function getTaskId(): string
    {
        /** @var string $value */
        $value = $this->declaredValue('taskId');
        return $value;
    }
}
