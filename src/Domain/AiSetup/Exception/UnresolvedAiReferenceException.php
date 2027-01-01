<?php

/**
 * Unresolved apply plan reference.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\AiSetup\Exception;

defined( 'ABSPATH' ) || exit;

use RuntimeException;
/**
 * A `{ "$ref": "<client_ref>" }` that points at no operation applied before it.
 */
final class UnresolvedAiReferenceException extends RuntimeException
{
}
