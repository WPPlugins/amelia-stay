<?php
// Modified by Melograno Ventures on 2027-01-01 for Amelia Stay (PHP scoping and direct access protection).


/**
 * This file is generated. Do not edit it directly.
 */
declare (strict_types=1);
namespace AmeliaStayVendor\WP\McpSchema\Record;

defined( 'ABSPATH' ) || exit;

final class ToolExecution extends \AmeliaStayVendor\WP\McpSchema\Record
{
    public const DEFINITION = 'ToolExecution';
    /**
     * @return 'forbidden'|'optional'|'required'|null
     */
    public function getTaskSupport(): ?string
    {
        /** @var 'forbidden'|'optional'|'required'|null $value */
        $value = $this->declaredValue('taskSupport');
        return $value;
    }
}
