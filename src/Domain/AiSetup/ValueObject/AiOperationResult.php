<?php

/**
 * Result of one applied operation.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\AiSetup\ValueObject;

defined( 'ABSPATH' ) || exit;

/**
 * What one apply operation produced: the id it created (null for updates) and ids it created
 * alongside under their own client refs (a new property's default policy as `policy:default`).
 */
final class AiOperationResult
{
    /**
     * @var int|null
     * @readonly
     */
    public ?int $id = null;
    /**
     * @var array<string, int>
     * @readonly
     */
    public array $refs = array();
    /**
     * @var int
     * @readonly
     */
    public int $count = 1;
    /**
     * @var array<int, string>
     * @readonly
     */
    public array $not_applied = array();
    /**
     * Constructor.
     *
     * @param int|null          $id          Created id.
     * @param array<string,int> $refs        Extra client ref => id.
     * @param int               $count       Entities created (a bulk create makes several).
     * @param array<int,string> $not_applied Payload fields this site does not use.
     */
    public function __construct(?int $id = null, array $refs = array(), int $count = 1, array $not_applied = array())
    {
        $this->id = $id;
        $this->refs = $refs;
        $this->count = $count;
        $this->not_applied = $not_applied;
    }
    /**
     * An update: nothing created.
     *
     * @param array<int,string> $not_applied Payload fields this site does not use.
     */
    public static function updated(array $not_applied = array()): self
    {
        return new self(null, array(), 0, $not_applied);
    }
}
