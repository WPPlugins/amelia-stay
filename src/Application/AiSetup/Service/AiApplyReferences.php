<?php

/**
 * Apply plan references.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\AiSetup\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\AiSetup\Exception\UnresolvedAiReferenceException;
/**
 * The ids an apply run created, by client ref, and the `{ "$ref": "<client_ref>" }` placeholders
 * (at any depth of a payload) that point at them.
 */
final class AiApplyReferences
{
    /**
     * Client ref => created id.
     *
     * @var array<string,int>
     */
    private array $ids = array();
    /**
     * Remember the id an operation created.
     *
     * @param string $ref Client ref.
     * @param int    $id  Created id.
     */
    public function register(string $ref, int $id): void
    {
        $this->ids[$ref] = $id;
    }
    /**
     * Replace every `{ "$ref": "<client_ref>" }` (at any depth) with the created id.
     *
     * @param mixed $value Payload or part of it.
     *
     * @throws UnresolvedAiReferenceException When a reference points at nothing created.
     * @return mixed
     */
    public function resolve($value)
    {
        if (!is_array($value)) {
            return $value;
        }
        if (1 === count($value) && array_key_exists('$ref', $value)) {
            $ref = $value['$ref'];
            if (!is_string($ref) || !isset($this->ids[$ref])) {
                throw new UnresolvedAiReferenceException(\esc_html('Unknown reference ' . (is_string($ref) ? $ref : '(invalid)') . '.'));
            }
            return $this->ids[$ref];
        }
        foreach ($value as $key => $item) {
            $value[$key] = $this->resolve($item);
        }
        return $value;
    }
}
