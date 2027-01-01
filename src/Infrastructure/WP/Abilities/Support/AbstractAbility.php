<?php

/**
 * Base class for Amelia Stay WordPress Abilities.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Abilities\Support;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\WP\Abilities\Contract\AbilityDefinitionInterface;
use AmeliaStay\Infrastructure\WP\Options\McpPluginSettings;
use AmeliaStayVendor\Psr\Log\LoggerInterface;
use Throwable;
use WP_Error;
/**
 * Centralizes permission gating, read-only checks, exception mapping, and payload size guards.
 */
abstract class AbstractAbility implements AbilityDefinitionInterface
{
    /**
     * @var LoggerInterface|null
     * @readonly
     */
    private ?LoggerInterface $logger = null;
    /**
     * Maximum serialized JSON payload bytes returned from read abilities (~800 KB).
     */
    public const MAX_PAYLOAD_BYTES = 819200;
    /**
     * Constructor.
     *
     * @param LoggerInterface|null $logger Optional logger for unexpected ability errors.
     */
    public function __construct(?LoggerInterface $logger = null)
    {
        $this->logger = $logger;
    }
    /**
     * {@inheritDoc}
     */
    public function mcp_type(): string
    {
        return self::MCP_TYPE_TOOL;
    }
    /**
     * {@inheritDoc}
     */
    public function registration_args(): array
    {
        $annotations = $this->annotations();
        $mcp_meta = \array_merge(array('public' => \true, 'type' => $this->mcp_type()), $this->extra_mcp_meta());
        $args = array('label' => $this->label(), 'description' => $this->description(), 'category' => $this->category(), 'execute_callback' => array($this, 'execute_guarded'), 'permission_callback' => array($this, 'check_permission'), 'meta' => array('show_in_rest' => \true, 'mcp' => $mcp_meta, 'annotations' => array('readonly' => $annotations['readonly'], 'destructive' => $annotations['destructive'], 'idempotent' => $annotations['idempotent'])));
        $input_schema = $this->input_schema();
        if (array() !== $input_schema) {
            $args['input_schema'] = $input_schema;
        }
        $output_schema = $this->output_schema();
        if (array() !== $output_schema) {
            $args['output_schema'] = $output_schema;
        }
        return $args;
    }
    /**
     * Check whether the current WordPress user may discover and execute this ability.
     *
     * @param mixed $_input Ability input (unused by default capability gates).
     *
     * @return bool|WP_Error
     */
    public function check_permission($_input = null)
    {
        unset($_input);
        if (!\is_user_logged_in()) {
            return \false;
        }
        if (!McpPluginSettings::is_enabled()) {
            return \false;
        }
        $gate_error = $this->check_mode_and_refusal();
        if ($gate_error instanceof WP_Error) {
            return $gate_error;
        }
        foreach ($this->required_capabilities() as $capability) {
            if (\current_user_can($capability)) {
                return \true;
            }
        }
        return \false;
    }
    /**
     * Execute the ability safely, normalizing input and converting exceptions to WP_Error.
     *
     * @param mixed $raw_input Raw ability input.
     *
     * @return mixed
     */
    public function execute_guarded($raw_input = null)
    {
        $gate_error = $this->check_mode_and_refusal();
        if ($gate_error instanceof WP_Error) {
            return $gate_error;
        }
        try {
            $input = \AmeliaStay\Infrastructure\WP\Abilities\Support\AbilityInputReader::to_array($raw_input);
            $result = $this->handle($input);
            if ($result instanceof WP_Error || !$this->is_readonly()) {
                return $result;
            }
            return $this->guard_payload_size($result);
        } catch (Throwable $exception) {
            return \AmeliaStay\Infrastructure\WP\Abilities\Support\AbilityErrorMapper::from_throwable($exception, $this->logger, $this->id());
        }
    }
    /**
     * Human-readable short title.
     */
    abstract protected function label(): string;
    /**
     * Concise agent-facing description explaining when and how to invoke the ability.
     */
    abstract protected function description(): string;
    /**
     * Registered category slug from {@see \AmeliaStay\Infrastructure\WP\Abilities\AbilityCategoryRegistrar}.
     */
    abstract protected function category(): string;
    /**
     * Explicit behavioral annotations (`readonly`, `destructive`, `idempotent`).
     *
     * @return array{readonly: bool, destructive: bool, idempotent: bool}
     */
    abstract protected function annotations(): array;
    /**
     * WordPress capabilities that authorize this ability (any one suffices).
     *
     * @return list<string>
     */
    abstract protected function required_capabilities(): array;
    /**
     * Execute domain/application logic with normalized array input.
     *
     * @param array<string, mixed> $input Normalized input map.
     *
     * @return mixed
     */
    abstract protected function handle(array $input);
    /**
     * Reason this ability answers no call at the moment, or null when it does.
     */
    protected function refusal(): ?WP_Error
    {
        return null;
    }
    /**
     * Optional JSON Schema for input parameters.
     *
     * @return array<string, mixed>
     */
    protected function input_schema(): array
    {
        return array();
    }
    /**
     * Optional JSON Schema for returned output.
     *
     * @return array<string, mixed>
     */
    protected function output_schema(): array
    {
        return array();
    }
    /**
     * Extra `meta.mcp` keys (for example `uri` and `mimeType` on resources).
     *
     * @return array<string, mixed>
     */
    protected function extra_mcp_meta(): array
    {
        return array();
    }
    /**
     * Build a zero-arg-friendly object `input_schema` (`default: {}` as `stdClass`).
     *
     * @param array<string, array<string, mixed>> $properties Schema properties.
     * @param array<int, string>                  $required   Required property keys.
     *
     * @return array<string, mixed>
     */
    protected static function object_input_schema(array $properties, array $required = array()): array
    {
        $schema = array('type' => 'object', 'properties' => $properties, 'additionalProperties' => \false);
        if (array() === $required) {
            $schema['default'] = (object) array();
        } else {
            $schema['required'] = $required;
        }
        return $schema;
    }
    /**
     * Whether this ability declares `readonly: true`.
     */
    private function is_readonly(): bool
    {
        return \true === $this->annotations()['readonly'];
    }
    /**
     * Refuse a write in read-only AI mode, and any call the ability itself refuses.
     */
    private function check_mode_and_refusal(): ?WP_Error
    {
        if (!$this->is_readonly() && McpPluginSettings::is_readonly_mode()) {
            return \AmeliaStay\Infrastructure\WP\Abilities\Support\AbilityErrorMapper::readonly_mode();
        }
        return $this->refusal();
    }
    /**
     * Ensure serialized read payloads do not overflow AI client context limits.
     *
     * @param mixed $result Ability output.
     *
     * @return mixed
     */
    private function guard_payload_size($result)
    {
        $encoded = \wp_json_encode($result);
        if (\false === $encoded) {
            return new WP_Error('ameliastay_payload_encode_failed', \__('Unable to serialize ability response.', 'amelia-stay'), array('status' => 500));
        }
        if (\strlen($encoded) > self::MAX_PAYLOAD_BYTES) {
            return \AmeliaStay\Infrastructure\WP\Abilities\Support\AbilityErrorMapper::payload_too_large();
        }
        return $result;
    }
}
