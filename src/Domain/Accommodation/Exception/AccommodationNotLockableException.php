<?php

/**
 * Accommodation lock exception.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Accommodation\Exception;

defined( 'ABSPATH' ) || exit;

use RuntimeException;
/**
 * Thrown when an active accommodation cannot be locked in the requested property scope.
 */
final class AccommodationNotLockableException extends RuntimeException
{
}
