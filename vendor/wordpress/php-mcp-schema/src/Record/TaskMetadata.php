<?php
// Modified by Melograno Ventures on 2027-01-01 for Amelia Stay (PHP scoping and direct access protection).


/**
 * This file is generated. Do not edit it directly.
 */
declare (strict_types=1);
namespace AmeliaStayVendor\WP\McpSchema\Record;

defined( 'ABSPATH' ) || exit;

final class TaskMetadata extends \AmeliaStayVendor\WP\McpSchema\Record
{
    public const DEFINITION = 'TaskMetadata';
    /**
     * @return float|int|null
     */
    public function getTtl()
    {
        /** @var float|int|null $value */
        $value = $this->declaredValue('ttl');
        return $value;
    }
}
