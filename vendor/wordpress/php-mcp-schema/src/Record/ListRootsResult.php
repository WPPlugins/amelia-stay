<?php
// Modified by Melograno Ventures on 2027-01-01 for Amelia Stay (PHP scoping and direct access protection).


/**
 * This file is generated. Do not edit it directly.
 */
declare (strict_types=1);
namespace AmeliaStayVendor\WP\McpSchema\Record;

defined( 'ABSPATH' ) || exit;

final class ListRootsResult extends \AmeliaStayVendor\WP\McpSchema\Record implements \AmeliaStayVendor\WP\McpSchema\Contract\ClientResult, \AmeliaStayVendor\WP\McpSchema\Contract\InputResponse
{
    public const DEFINITION = 'ListRootsResult';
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
     * @return array<int, \WP\McpSchema\Record\Root>
     */
    public function getRoots(): array
    {
        /** @var array<int, \WP\McpSchema\Record\Root> $value */
        $value = $this->declaredValue('roots');
        return $value;
    }
}
