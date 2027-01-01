<?php
// Modified by Melograno Ventures on 2027-01-01 for Amelia Stay (PHP scoping and direct access protection).


/**
 * This file is generated. Do not edit it directly.
 */
declare (strict_types=1);
namespace AmeliaStayVendor\WP\McpSchema\Record;

defined( 'ABSPATH' ) || exit;

final class PromptReference extends \AmeliaStayVendor\WP\McpSchema\Record
{
    public const DEFINITION = 'PromptReference';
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
     * @return null|string
     */
    public function getTitle(): ?string
    {
        /** @var null|string $value */
        $value = $this->declaredValue('title');
        return $value;
    }
    /**
     * @return 'ref/prompt'
     */
    public function getType(): string
    {
        /** @var 'ref/prompt' $value */
        $value = $this->declaredValue('type');
        return $value;
    }
}
