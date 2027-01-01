<?php
// Modified by Melograno Ventures on 2027-01-01 for Amelia Stay (PHP scoping and direct access protection).


/**
 * This file is generated. Do not edit it directly.
 */
declare (strict_types=1);
namespace AmeliaStayVendor\WP\McpSchema\Record;

defined( 'ABSPATH' ) || exit;

final class ModelPreferences extends \AmeliaStayVendor\WP\McpSchema\Record
{
    public const DEFINITION = 'ModelPreferences';
    /**
     * @return float|int|null
     */
    public function getCostPriority()
    {
        /** @var float|int|null $value */
        $value = $this->declaredValue('costPriority');
        return $value;
    }
    /**
     * @return array<int, \WP\McpSchema\Record\ModelHint>|null
     */
    public function getHints(): ?array
    {
        /** @var array<int, \WP\McpSchema\Record\ModelHint>|null $value */
        $value = $this->declaredValue('hints');
        return $value;
    }
    /**
     * @return float|int|null
     */
    public function getIntelligencePriority()
    {
        /** @var float|int|null $value */
        $value = $this->declaredValue('intelligencePriority');
        return $value;
    }
    /**
     * @return float|int|null
     */
    public function getSpeedPriority()
    {
        /** @var float|int|null $value */
        $value = $this->declaredValue('speedPriority');
        return $value;
    }
}
