<?php
// Modified by Melograno Ventures on 2027-01-01 for Amelia Stay (PHP scoping and direct access protection).


/**
 * This file is generated. Do not edit it directly.
 */
declare (strict_types=1);
namespace AmeliaStayVendor\WP\McpSchema\Record;

defined( 'ABSPATH' ) || exit;

final class DiscoverResult extends \AmeliaStayVendor\WP\McpSchema\Record implements \AmeliaStayVendor\WP\McpSchema\Contract\ServerResult
{
    public const DEFINITION = 'DiscoverResult';
    /**
     * @return \WP\McpSchema\Record\ResultMetaObject|null
     */
    public function getMeta(): ?\AmeliaStayVendor\WP\McpSchema\Record\ResultMetaObject
    {
        /** @var \WP\McpSchema\Record\ResultMetaObject|null $value */
        $value = $this->declaredValue('_meta');
        return $value;
    }
    /**
     * @return 'private'|'public'
     */
    public function getCacheScope(): string
    {
        /** @var 'private'|'public' $value */
        $value = $this->declaredValue('cacheScope');
        return $value;
    }
    /**
     * @return \WP\McpSchema\Record\ServerCapabilities
     */
    public function getCapabilities(): \AmeliaStayVendor\WP\McpSchema\Record\ServerCapabilities
    {
        /** @var \WP\McpSchema\Record\ServerCapabilities $value */
        $value = $this->declaredValue('capabilities');
        return $value;
    }
    /**
     * @return null|string
     */
    public function getInstructions(): ?string
    {
        /** @var null|string $value */
        $value = $this->declaredValue('instructions');
        return $value;
    }
    /**
     * @return string
     */
    public function getResultType(): string
    {
        /** @var string $value */
        $value = $this->declaredValue('resultType');
        return $value;
    }
    /**
     * @return array<int, string>
     */
    public function getSupportedVersions(): array
    {
        /** @var array<int, string> $value */
        $value = $this->declaredValue('supportedVersions');
        return $value;
    }
    /**
     * @return float|int
     */
    public function getTtlMs()
    {
        /** @var float|int $value */
        $value = $this->declaredValue('ttlMs');
        return $value;
    }
}
