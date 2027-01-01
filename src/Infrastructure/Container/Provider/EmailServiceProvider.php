<?php

/**
 * Email templating, sending, and queue services (AMST-24).
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Container\Provider;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Email\DefaultEmailTemplateSource;
use AmeliaStay\Infrastructure\Email\EmailQueueProcessor;
use AmeliaStay\Infrastructure\Email\EmailRenderer;
use AmeliaStay\Infrastructure\Email\EmailService;
use AmeliaStay\Infrastructure\Email\Port\EmailQueueRepositoryInterface;
use AmeliaStay\Infrastructure\Email\Port\EmailTemplateSourceInterface;
use AmeliaStay\Infrastructure\Email\PropertyEmailBrandingResolver;
use AmeliaStay\Infrastructure\Email\QueuedEmailTypes;
use AmeliaStay\Infrastructure\Persistence\Email\WpdbEmailQueueRepository;
use AmeliaStayVendor\League\Container\Container;
use AmeliaStayVendor\Psr\Log\LoggerInterface;
/**
 * Registers email infrastructure services.
 */
final class EmailServiceProvider extends \AmeliaStay\Infrastructure\Container\Provider\ListedServiceProvider
{
    /**
     * Services provided by this provider.
     *
     * @var array<int, string>
     */
    protected $provides = array(EmailQueueProcessor::class, EmailQueueRepositoryInterface::class, EmailRenderer::class, EmailService::class, EmailTemplateSourceInterface::class, PropertyEmailBrandingResolver::class);
    /**
     * {@inheritDoc}
     */
    public function register(): void
    {
        $container = $this->resolve_container();
        $container->addShared(EmailTemplateSourceInterface::class, DefaultEmailTemplateSource::class);
        $container->addShared(EmailQueueRepositoryInterface::class, static function (): WpdbEmailQueueRepository {
            global $wpdb;
            return new WpdbEmailQueueRepository($wpdb);
        });
        $container->addShared(PropertyEmailBrandingResolver::class, static function (): PropertyEmailBrandingResolver {
            global $wpdb;
            return new PropertyEmailBrandingResolver($wpdb);
        });
        $container->addShared(EmailRenderer::class)->addArgument(EmailTemplateSourceInterface::class)->addArgument(PropertyEmailBrandingResolver::class);
        $container->addShared(EmailService::class)->addArgument(EmailRenderer::class)->addArgument(EmailQueueRepositoryInterface::class);
        $container->addShared(EmailQueueProcessor::class, static fn(): EmailQueueProcessor => new EmailQueueProcessor($container->get(EmailQueueRepositoryInterface::class), $container->get(EmailService::class), $container->get(LoggerInterface::class), QueuedEmailTypes::all()));
    }
    /**
     * Resolve the League container instance from the service provider.
     *
     * @throws \RuntimeException When container is not League implementation.
     */
    private function resolve_container(): Container
    {
        $container = $this->getContainer();
        if (!$container instanceof Container) {
            throw new \RuntimeException('Expected League container instance.');
        }
        return $container;
    }
}
