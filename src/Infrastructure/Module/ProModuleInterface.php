<?php

/**
 * Core extension contract for optional modules.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Module;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Scheduler\AbstractScheduledTask;
use AmeliaStay\Infrastructure\WP\Rest\AbstractController;
use AmeliaStay\Infrastructure\WP\Abilities\Contract\AbilityDefinitionInterface;
use AmeliaStay\Infrastructure\WP\Privacy\PrivacyPolicyGuide;
use AmeliaStay\Infrastructure\WP\Privacy\PrivacyPolicyParagraph;
use AmeliaStayVendor\League\Container\ServiceProvider\ServiceProviderInterface;
use AmeliaStayVendor\Psr\Container\ContainerInterface;
/** Contributions are definitions only; service construction belongs in lazy factories. */
interface ProModuleInterface
{
    /** Key of the feature this module adds, in capitals: letters, digits and underscores. */
    public function feature(): string;
    /**
     * Module classes which must be accepted before this module.
     *
     * @return list<class-string<ProModuleInterface>>
     */
    public function depends_on(): array;
    /**
     * Providers whose definitions precede every core provider.
     *
     * @return list<ServiceProviderInterface>
     */
    public function service_providers(): array;
    /**
     * REST controllers resolved through the container.
     *
     * @return list<class-string<AbstractController>>
     */
    public function rest_controllers(): array;
    /**
     * Ability contributions, evaluated only when the registrar is resolved.
     *
     * @param ContainerInterface $container Current blog container.
     * @return list<AbilityDefinitionInterface>
     */
    public function ability_definitions(ContainerInterface $container): array;
    /**
     * Scheduled tasks resolved through the container.
     *
     * @return list<class-string<AbstractScheduledTask>>
     */
    public function container_tasks(): array;
    /**
     * Admin submenu contributions; each page loads the admin app.
     *
     * Core registers each page under the Amelia Stay menu and uses the hook suffix
     * add_submenu_page() returns to load assets, so modules do not declare hooks. `after` is the
     * slug of the submenu the page follows; without it, or when that submenu is missing, the page
     * is appended.
     *
     * @return list<array{slug:string,title:string,capability:string,callback:callable,after?:string}>
     */
    public function admin_pages(): array;
    /**
     * Translated admin labels grouped like the core label map.
     *
     * @return array<string,mixed>
     */
    public function admin_labels(): array;
    /**
     * Translated guest labels keyed like the core label map.
     *
     * @return array<string,string>
     */
    public function guest_labels(): array;
    /**
     * Table column defaults grouped like the core settings map.
     *
     * @return array<string,list<array<string,mixed>>>
     */
    public function page_column_defaults(): array;
    /**
     * SSR renderers keyed by placement. Numeric entries render after the methods.
     *
     * @return array<int|string,callable(array<string,mixed>):void>
     */
    public function payment_fragments(): array;
    /**
     * Suggested privacy policy paragraphs for what only this module sends or stores.
     *
     * Keys are {@see PrivacyPolicyGuide::SECTIONS}; the guide escapes the text and adds the markup.
     *
     * @return array<string,list<PrivacyPolicyParagraph>>
     */
    public function privacy_policy_paragraphs(): array;
    /**
     * Register runtime hooks after all definitions are available.
     *
     * @param ContainerInterface $container Current blog container.
     */
    public function boot(ContainerInterface $container): void;
}
