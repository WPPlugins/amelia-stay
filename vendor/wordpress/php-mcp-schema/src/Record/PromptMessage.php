<?php
// Modified by Melograno Ventures on 2027-01-01 for Amelia Stay (PHP scoping and direct access protection).


/**
 * This file is generated. Do not edit it directly.
 */
declare (strict_types=1);
namespace AmeliaStayVendor\WP\McpSchema\Record;

defined( 'ABSPATH' ) || exit;

final class PromptMessage extends \AmeliaStayVendor\WP\McpSchema\Record
{
    public const DEFINITION = 'PromptMessage';
    /**
     * @return \WP\McpSchema\Contract\ContentBlock
     */
    public function getContent(): \AmeliaStayVendor\WP\McpSchema\Contract\ContentBlock
    {
        /** @var \WP\McpSchema\Contract\ContentBlock $value */
        $value = $this->declaredValue('content');
        return $value;
    }
    /**
     * @return 'assistant'|'user'
     */
    public function getRole(): string
    {
        /** @var 'assistant'|'user' $value */
        $value = $this->declaredValue('role');
        return $value;
    }
}
