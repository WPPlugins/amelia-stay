<?php

/**
 * Invalid AI apply plan token.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\AiSetup\Exception;

defined( 'ABSPATH' ) || exit;

use RuntimeException;
/**
 * An apply plan token that does not verify, is malformed, expired or belongs to another session.
 */
final class InvalidAiPlanTokenException extends RuntimeException
{
}
