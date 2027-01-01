<?php
// Modified by Melograno Ventures on 2027-01-01 for Amelia Stay (PHP scoping and direct access protection).


/**
 * This file is generated. Do not edit it directly.
 */
declare (strict_types=1);
namespace AmeliaStayVendor\WP\McpSchema\Record;

defined( 'ABSPATH' ) || exit;

final class Annotations extends \AmeliaStayVendor\WP\McpSchema\Record
{
    public const DEFINITION = 'Annotations';
    /**
     * @return array<int, 'assistant'|'user'>|null
     */
    public function getAudience(): ?array
    {
        /** @var array<int, 'assistant'|'user'>|null $value */
        $value = $this->declaredValue('audience');
        return $value;
    }
    /**
     * @return null|string
     */
    public function getLastModified(): ?string
    {
        /** @var null|string $value */
        $value = $this->declaredValue('lastModified');
        return $value;
    }
    /**
     * @return float|int|null
     */
    public function getPriority()
    {
        /** @var float|int|null $value */
        $value = $this->declaredValue('priority');
        return $value;
    }
}
