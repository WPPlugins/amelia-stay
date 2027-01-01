<?php
// Modified by Melograno Ventures on 2027-01-01 for Amelia Stay (PHP scoping and direct access protection).


declare (strict_types=1);
namespace AmeliaStayVendor\WP\McpSchema\Exception;

defined( 'ABSPATH' ) || exit;

final class ValidationException extends SchemaException
{
    private const MAX_DIAGNOSTIC_POINTER_SEGMENT_LENGTH = 80;
    /** @var string */
    private $pointer;
    public function __construct(string $pointer, string $message)
    {
        $this->pointer = $pointer;
        parent::__construct(sprintf('%s: %s', self::renderPointer($pointer), $message));
    }
    public function getPointer(): string
    {
        return $this->pointer;
    }
    private static function renderPointer(string $pointer): string
    {
        if ($pointer === '') {
            return '/';
        }
        $segments = explode('/', $pointer);
        foreach ($segments as $index => $segment) {
            $segment = str_replace(array('~1', '~0'), array('/', '~'), $segment);
            if (strlen($segment) > self::MAX_DIAGNOSTIC_POINTER_SEGMENT_LENGTH) {
                $segment = substr($segment, 0, self::MAX_DIAGNOSTIC_POINTER_SEGMENT_LENGTH) . '...';
            }
            $segment = addcslashes($segment, "\x00..\x1f..\xff");
            $segments[$index] = str_replace(array('~', '/'), array('~0', '~1'), $segment);
        }
        return implode('/', $segments);
    }
}
