<?php

/**
 * Lines a module adds to an MCP prompt.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Abilities\Prompt;

defined( 'ABSPATH' ) || exit;

/**
 * The core prompts name only abilities core registers. A module that registers more abilities adds
 * the lines that name them.
 */
final class PromptExtraSteps
{
    /**
     * Added lines, each one ended by a line break, or an empty string.
     *
     * @param string $prompt_id Ability id of the prompt.
     */
    public static function text(string $prompt_id): string
    {
        /**
         * Filters the lines added to an MCP prompt.
         *
         * @param list<string> $lines     Added lines, in English like the prompt itself.
         * @param string       $prompt_id Ability id of the prompt.
         */
        $lines = \apply_filters('ameliastay_mcp_prompt_extra_steps', array(), $prompt_id);
        $lines = \is_array($lines) ? \array_filter($lines, static fn($line): bool => \is_string($line) && '' !== \trim($line)) : array();
        return \implode('', \array_map(static fn(string $line): string => \rtrim($line) . "\n", $lines));
    }
}
