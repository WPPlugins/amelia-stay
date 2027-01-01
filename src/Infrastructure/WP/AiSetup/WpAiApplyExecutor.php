<?php

/**
 * Applies apply-plan operations through the plugin's own services.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\AiSetup;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\AiSetup\Port\AiApplyExecutorInterface;
use AmeliaStay\Domain\AiSetup\ValueObject\AiOperationResult;
use AmeliaStay\Domain\Exception\DomainException;
use AmeliaStay\Domain\Property\Repository\PropertyRepositoryInterface;
use AmeliaStay\Infrastructure\WP\AiSetup\Apply\AiApplyContext;
use AmeliaStay\Infrastructure\WP\AiSetup\Apply\AiApplyHandlerInterface;
use AmeliaStay\Infrastructure\WP\Options\PluginSettings;
use RuntimeException;
/**
 * One handler per apply-plan entity, called directly rather than through `rest_do_request()`
 * (a server-side REST call carries no nonce). Operations run as the current user: each one
 * needs the capability its admin screen needs. The handlers share one {@see AiApplyContext},
 * reset at the start of every run.
 */
final class WpAiApplyExecutor implements AiApplyExecutorInterface
{
    /**
     * @var PropertyRepositoryInterface
     * @readonly
     */
    private PropertyRepositoryInterface $properties;
    /**
     * @var array<string, AiApplyHandlerInterface>
     * @readonly
     */
    private array $handlers;
    /**
     * @var AiApplyContext
     * @readonly
     */
    private AiApplyContext $context;
    /**
     * Constructor.
     *
     * @param PropertyRepositoryInterface            $properties Property lookup (one setup per site).
     * @param array<string, AiApplyHandlerInterface> $handlers   Entity => handler.
     * @param AiApplyContext                         $context    Run state the handlers share.
     */
    public function __construct(PropertyRepositoryInterface $properties, array $handlers, AiApplyContext $context)
    {
        $this->properties = $properties;
        $this->handlers = $handlers;
        $this->context = $context;
    }
    /**
     * {@inheritDoc}
     */
    public function begin_run(): void
    {
        $this->context->reset();
    }
    /**
     * {@inheritDoc}
     *
     * The settings and the setup state are written with update_option(), which caches the value:
     * the rollback takes the rows back but not the cache entries (their own, or `alloptions` when
     * autoloaded), and a cached `applied_plan_id` would read as a site that is set up.
     */
    public function discard_run(): void
    {
        \wp_cache_delete(PluginSettings::OPTION_KEY, 'options');
        \wp_cache_delete(\AmeliaStay\Infrastructure\WP\AiSetup\WpAiSetupStorage::OPTION, 'options');
        \wp_cache_delete('alloptions', 'options');
    }
    /**
     * {@inheritDoc}
     *
     * @param string $entity Entity.
     */
    public function knows(string $entity): bool
    {
        return isset($this->handlers[$entity]);
    }
    /**
     * {@inheritDoc}
     *
     * @param string $entity Entity.
     * @param string $op     Operation.
     */
    public function supports(string $entity, string $op): bool
    {
        $handler = $this->handlers[$entity] ?? null;
        return null !== $handler && $handler->supports($op);
    }
    /**
     * {@inheritDoc}
     *
     * @param string              $entity  Entity.
     * @param string              $op      Operation.
     * @param array<string,mixed> $payload Resolved payload.
     *
     * @throws RuntimeException When the operation is unknown, not permitted or fails.
     */
    public function execute(string $entity, string $op, array $payload): AiOperationResult
    {
        $handler = $this->handlers[$entity] ?? null;
        if (null === $handler || !$handler->supports($op)) {
            throw new RuntimeException(\esc_html(
                /* translators: 1: operation (create, update, toggle), 2: entity (property, rate_plan). */
                \sprintf(\__('Unsupported operation %1$s %2$s.', 'amelia-stay'), $op, $entity)
            ));
        }
        if (!\current_user_can($handler->capability())) {
            throw new RuntimeException(\esc_html(\sprintf(
                /* translators: 1: operation (create, update, toggle), 2: entity (property, rate_plan), 3: required capability. */
                \__('Sorry, you are not allowed to %1$s %2$s (%3$s).', 'amelia-stay'),
                $op,
                $entity,
                $handler->capability()
            )));
        }
        try {
            return $handler->execute($op, $payload);
        } catch (DomainException $exception) {
            $described = new RuntimeException(\esc_html(self::describe($exception)), 0, $exception);
            throw $described;
        }
    }
    /**
     * {@inheritDoc}
     */
    public function has_property(): bool
    {
        return $this->properties->count() > 0;
    }
    /**
     * A domain error with its code and the field / reason it carries (the messages alone are
     * often generic, e.g. "Pricing operation is invalid.").
     *
     * @param DomainException $exception Exception.
     */
    private static function describe(DomainException $exception): string
    {
        $data = $exception->get_data();
        $details = array($exception->get_error_code());
        foreach (array('field', 'reason', 'slug') as $key) {
            if (isset($data[$key]) && \is_scalar($data[$key])) {
                $details[] = $key . ': ' . $data[$key];
            }
        }
        return \trim($exception->getMessage()) . ' (' . \implode(', ', $details) . ')';
    }
}
