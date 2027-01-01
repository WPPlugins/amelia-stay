<?php
// Modified by Melograno Ventures on 2027-01-01 for Amelia Stay (PHP scoping and direct access protection).


/**
 * This file is generated. Do not edit it directly.
 */
declare (strict_types=1);
namespace AmeliaStayVendor\WP\McpSchema\Value;

defined( 'ABSPATH' ) || exit;

final class TaskStatus
{
    public const CANCELLED = 'cancelled';
    public const COMPLETED = 'completed';
    public const FAILED = 'failed';
    public const INPUT_REQUIRED = 'input_required';
    public const WORKING = 'working';
    private function __construct()
    {
    }
}
