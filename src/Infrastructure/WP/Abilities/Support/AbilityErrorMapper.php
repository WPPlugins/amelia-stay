<?php

/**
 * Standardized WP_Error mapper for WordPress Abilities.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Abilities\Support;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\DomainException;
use AmeliaStay\Infrastructure\WP\Error\DomainExceptionConverter;
use AmeliaStayVendor\Psr\Log\LoggerInterface;
use Throwable;
use WP_Error;
/**
 * Produces consistent machine-readable WP_Error codes across all Amelia Stay abilities.
 */
final class AbilityErrorMapper
{
    /**
     * Convert a caught exception into a WP_Error.
     *
     * @param Throwable            $exception  Caught exception.
     * @param LoggerInterface|null $logger     Optional logger for unexpected failures.
     * @param string               $ability_id Ability identifier for log context.
     */
    public static function from_throwable(Throwable $exception, ?LoggerInterface $logger = null, string $ability_id = ''): WP_Error
    {
        if ($exception instanceof DomainException) {
            return DomainExceptionConverter::to_wp_error($exception);
        }
        if (null !== $logger) {
            $logger->error('Amelia Stay ability execution failed', array('ability_id' => $ability_id, 'error' => $exception->getMessage()));
        }
        return new WP_Error('ameliastay_internal_error', \__('An unexpected error occurred while executing the ability.', 'amelia-stay'), array('status' => 500));
    }
    /**
     * Bootstrap or container failure error.
     */
    public static function not_initialized(): WP_Error
    {
        return new WP_Error('ameliastay_not_initialized', \__('Amelia Stay is not initialized.', 'amelia-stay'), array('status' => 503));
    }
    /**
     * Required input field missing error.
     *
     * @param string $field   Normalized snake_case field name.
     * @param string $message Translated explanation.
     */
    public static function missing_field(string $field, string $message): WP_Error
    {
        return new WP_Error('ameliastay_missing_' . $field, $message, array('status' => 400, 'field' => $field));
    }
    /**
     * Malformed or out-of-range input field error.
     *
     * @param string $field   Normalized snake_case field name.
     * @param string $message Translated explanation.
     */
    public static function invalid_field(string $field, string $message): WP_Error
    {
        return new WP_Error('ameliastay_invalid_' . $field, $message, array('status' => 422, 'field' => $field));
    }
    /**
     * Cross-property access error.
     */
    public static function cross_property(): WP_Error
    {
        return new WP_Error('ameliastay_cross_property_access', \__('The requested resource does not belong to the specified property.', 'amelia-stay'), array('status' => 403));
    }
    /**
     * Write refused because the site's own code allows AI assistants only to read.
     */
    public static function readonly_mode(): WP_Error
    {
        return new WP_Error('ameliastay_mcp_readonly_mode', \__('Nothing was changed. Custom code on this site (the ameliastay_mcp_readonly_mode filter) allows AI assistants only to read Amelia Stay data.', 'amelia-stay'), array('status' => 403));
    }
    /**
     * Serialized read payload exceeded the MCP context-window safety limit.
     */
    public static function payload_too_large(): WP_Error
    {
        return new WP_Error('ameliastay_payload_too_large', \__('The result is too large for the AI client. Narrow the filters or date range and try again.', 'amelia-stay'), array('status' => 413));
    }
}
