<?php

/**
 * Apply plan runner.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\AiSetup\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\AiSetup\Exception\UnresolvedAiReferenceException;
use AmeliaStay\Domain\AiSetup\Port\AiApplyExecutorInterface;
use AmeliaStay\Domain\AiSetup\ValueObject\AiOperationResult;
use Throwable;
/**
 * Runs the operations of an apply plan in array order, replacing `{ "$ref": "<client_ref>" }`
 * placeholders (at any depth) with the ids earlier operations created ({@see AiApplyReferences}),
 * checking `depends_on`.
 *
 * All or nothing: the run stops at the first failure and reports `failed` with nothing created,
 * because {@see AiPlanApplyService} runs it inside one transaction and rolls a stopped run back.
 * An operation on something this site does not know is skipped with an `INVALID_OPERATION` entry and
 * does not stop the run; an operation depending on a skipped one is skipped too, while an
 * operation depending on one that is simply missing still stops the run. What an applied
 * operation carried but this site does not use is listed in `not_applied`.
 */
final class AiApplyPlanRunner
{
    /**
     * @var AiApplyExecutorInterface
     * @readonly
     */
    private AiApplyExecutorInterface $executor;
    public const OUTCOME_APPLIED = 'applied';
    public const OUTCOME_FAILED = 'failed';
    public const ERROR_INVALID_OPERATION = 'INVALID_OPERATION';
    public const ERROR_DEPENDENCY = 'DEPENDENCY_MISSING';
    public const ERROR_UNRESOLVED_REF = 'UNRESOLVED_REF';
    public const ERROR_EXECUTION = 'EXECUTION_FAILED';
    /** Every code an error entry of a run can carry. */
    public const ERROR_CODES = array(self::ERROR_INVALID_OPERATION, self::ERROR_DEPENDENCY, self::ERROR_UNRESOLVED_REF, self::ERROR_EXECUTION);
    /** Message of a skipped operation. */
    public const NOT_SUPPORTED_MESSAGE = 'Not created: this item is not supported on this site.';
    /**
     * Client ref of an error that belongs to the run as a whole, not to one operation.
     */
    public const RUN_REF = 'plan';
    private const MAX_MESSAGE_LENGTH = 300;
    /**
     * Ids created so far, by client ref.
     *
     * @var AiApplyReferences
     */
    private \AmeliaStay\Application\AiSetup\Service\AiApplyReferences $references;
    /**
     * Client ref => applied (also operations that create no id).
     *
     * @var array<string,bool>
     */
    private array $done = array();
    /**
     * Client ref => skipped as not supported, or as depending on such an operation.
     *
     * @var array<string,bool>
     */
    private array $skipped = array();
    /**
     * Entity => created count.
     *
     * @var array<string,int>
     */
    private array $created = array();
    /**
     * Entity => updated count.
     *
     * @var array<string,int>
     */
    private array $updated = array();
    /**
     * Fields of applied operations this site does not use.
     *
     * @var list<string>
     */
    private array $not_applied = array();
    /**
     * Errors and skipped operations.
     *
     * @var list<array{client_ref:string,code:string,message:string}>
     */
    private array $errors = array();
    /**
     * Constructor.
     *
     * @param AiApplyExecutorInterface $executor Executor.
     */
    public function __construct(AiApplyExecutorInterface $executor)
    {
        $this->executor = $executor;
        $this->references = new \AmeliaStay\Application\AiSetup\Service\AiApplyReferences();
    }
    /**
     * Run the operations.
     *
     * @param array<int,mixed> $operations Decoded `operations` of a verified plan.
     *
     * @return array{outcome:string,created:array<string,int>,updated:array<string,int>,not_applied:list<string>,errors:list<array{client_ref:string,code:string,message:string}>}
     */
    public function run(array $operations): array
    {
        $this->references = new \AmeliaStay\Application\AiSetup\Service\AiApplyReferences();
        $this->done = array();
        $this->skipped = array();
        $this->created = array();
        $this->updated = array();
        $this->not_applied = array();
        $this->errors = array();
        $this->executor->begin_run();
        foreach (array_values($operations) as $index => $operation) {
            if (!$this->run_operation($operation, $index)) {
                // Nothing is kept: the caller rolls the transaction back.
                return self::result(self::OUTCOME_FAILED, array(), array(), $this->errors);
            }
        }
        return self::result(self::OUTCOME_APPLIED, $this->created, $this->updated, $this->errors, $this->not_applied);
    }
    /**
     * A `failed` result for an error of the run as a whole (the transaction could not be
     * committed): nothing was kept.
     *
     * @param string $message Message.
     *
     * @return array{outcome:string,created:array<string,int>,updated:array<string,int>,not_applied:list<string>,errors:list<array{client_ref:string,code:string,message:string}>}
     */
    public static function failed(string $message): array
    {
        return self::result(self::OUTCOME_FAILED, array(), array(), array(self::error(self::RUN_REF, self::ERROR_EXECUTION, $message)));
    }
    /**
     * The result shape.
     *
     * @param string                                                    $outcome Outcome.
     * @param array<string,int>                                         $created Entity => created count.
     * @param array<string,int>                                         $updated Entity => updated count.
     * @param list<array{client_ref:string,code:string,message:string}> $errors  Errors and skipped operations.
     * @param array<int,string>                                         $not_applied Fields this site does not use.
     *
     * @return array{outcome:string,created:array<string,int>,updated:array<string,int>,not_applied:list<string>,errors:list<array{client_ref:string,code:string,message:string}>}
     */
    private static function result(string $outcome, array $created, array $updated, array $errors, array $not_applied = array()): array
    {
        return array('outcome' => $outcome, 'created' => $created, 'updated' => $updated, 'not_applied' => $not_applied, 'errors' => $errors);
    }
    /**
     * Run one operation.
     *
     * @param mixed $operation Operation.
     * @param int   $index     Position.
     *
     * @return bool False when the run must stop.
     */
    private function run_operation($operation, int $index): bool
    {
        $ref = self::client_ref($operation, $index);
        if (!self::is_well_formed($operation)) {
            return $this->fail($ref, self::ERROR_INVALID_OPERATION, 'Unsupported operation.');
        }
        if (!$this->executor->knows($operation['entity'])) {
            return $this->skip($ref, self::NOT_SUPPORTED_MESSAGE);
        }
        if (!$this->executor->supports($operation['entity'], $operation['op'])) {
            return $this->fail($ref, self::ERROR_INVALID_OPERATION, 'Unsupported operation.');
        }
        $dependencies = (array) ($operation['depends_on'] ?? array());
        $skipped = $this->skipped_dependency($dependencies);
        if (null !== $skipped) {
            return $this->skip($ref, self::not_supported_message($skipped));
        }
        if (!$this->dependencies_met($dependencies)) {
            return $this->fail($ref, self::ERROR_DEPENDENCY, 'Depends on an operation that was not applied.');
        }
        try {
            $payload = $this->references->resolve($operation['payload'] ?? array());
        } catch (UnresolvedAiReferenceException $exception) {
            return $this->fail($ref, self::ERROR_UNRESOLVED_REF, $exception->getMessage());
        }
        return $this->execute($ref, $operation['entity'], $operation['op'], $payload);
    }
    /**
     * The operation's client ref, or `operation_<index>` when it has none.
     *
     * @param mixed $operation Operation.
     * @param int   $index     Position.
     */
    private static function client_ref($operation, int $index): string
    {
        $ref = is_array($operation) ? $operation['client_ref'] ?? null : null;
        return is_string($ref) && '' !== $ref ? $ref : 'operation_' . $index;
    }
    /**
     * Message of an operation skipped because it is not supported here, or because it depends on one.
     *
     * @param string|null $dependency Client ref of the skipped operation it depends on.
     */
    public static function not_supported_message(?string $dependency = null): string
    {
        return null === $dependency ? self::NOT_SUPPORTED_MESSAGE : 'Not created: depends on ' . $dependency . '.';
    }
    /**
     * The first client ref in `depends_on` that was skipped, or null.
     *
     * @param array<mixed> $depends_on `depends_on` of the operation.
     */
    private function skipped_dependency(array $depends_on): ?string
    {
        foreach ($depends_on as $dependency) {
            if (is_string($dependency) && isset($this->skipped[$dependency])) {
                return $dependency;
            }
        }
        return null;
    }
    /**
     * Whether every client ref in `depends_on` was applied before.
     *
     * @param array<mixed> $depends_on `depends_on` of the operation.
     */
    private function dependencies_met(array $depends_on): bool
    {
        foreach ($depends_on as $dependency) {
            if (!is_string($dependency) || empty($this->done[$dependency])) {
                return \false;
            }
        }
        return \true;
    }
    /**
     * Execute a resolved operation and remember what it produced.
     *
     * @param string              $ref     Client ref.
     * @param string              $entity  Entity.
     * @param string              $op      Operation.
     * @param array<string,mixed> $payload Resolved payload.
     *
     * @return bool False when the run must stop.
     */
    private function execute(string $ref, string $entity, string $op, array $payload): bool
    {
        try {
            $result = $this->executor->execute($entity, $op, $payload);
        } catch (Throwable $exception) {
            return $this->fail($ref, self::ERROR_EXECUTION, '' !== $exception->getMessage() ? $exception->getMessage() : 'The operation failed.');
        }
        return $this->record($ref, $entity, $op, $result);
    }
    /**
     * Whether the operation has the shape of one.
     *
     * @param mixed $operation Operation.
     */
    private static function is_well_formed($operation): bool
    {
        return is_array($operation) && is_string($operation['entity'] ?? null) && is_string($operation['op'] ?? null) && is_string($operation['client_ref'] ?? null) && '' !== $operation['client_ref'] && (!isset($operation['payload']) || is_array($operation['payload']));
    }
    /**
     * Remember what an operation produced.
     *
     * @param string            $ref    Client ref.
     * @param string            $entity Entity.
     * @param string            $op     Operation.
     * @param AiOperationResult $result Result.
     */
    private function record(string $ref, string $entity, string $op, AiOperationResult $result): bool
    {
        if ('create' === $op) {
            if (null === $result->id || $result->id <= 0) {
                return $this->fail($ref, self::ERROR_EXECUTION, 'The operation returned no id.');
            }
            $this->references->register($ref, $result->id);
            $this->created[$entity] = ($this->created[$entity] ?? 0) + max(1, $result->count);
        } else {
            $this->updated[$entity] = ($this->updated[$entity] ?? 0) + 1;
        }
        foreach ($result->refs as $extra_ref => $id) {
            $this->references->register($extra_ref, $id);
            $this->done[$extra_ref] = \true;
        }
        $this->done[$ref] = \true;
        $this->not_applied = array_values(array_unique(array_merge($this->not_applied, $result->not_applied)));
        return \true;
    }
    /**
     * Skip an operation on something this site does not know (or that depends on one): the run goes on.
     *
     * @param string $ref     Client ref.
     * @param string $message Message.
     */
    private function skip(string $ref, string $message): bool
    {
        $this->skipped[$ref] = \true;
        $this->errors[] = self::error($ref, self::ERROR_INVALID_OPERATION, $message);
        return \true;
    }
    /**
     * Record a fatal error.
     *
     * @param string $ref     Client ref.
     * @param string $code    Code.
     * @param string $message Message.
     */
    private function fail(string $ref, string $code, string $message): bool
    {
        $this->errors[] = self::error($ref, $code, $message);
        return \false;
    }
    /**
     * An error entry with a bounded, single-line message.
     *
     * @param string $ref     Client ref.
     * @param string $code    Code.
     * @param string $message Message.
     *
     * @return array{client_ref:string,code:string,message:string}
     */
    private static function error(string $ref, string $code, string $message): array
    {
        $message = trim((string) preg_replace('/\s+/', ' ', $message));
        return array('client_ref' => $ref, 'code' => $code, 'message' => mb_substr($message, 0, self::MAX_MESSAGE_LENGTH));
    }
}
