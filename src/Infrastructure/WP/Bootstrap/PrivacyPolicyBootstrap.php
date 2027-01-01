<?php

/**
 * Suggested privacy policy text in Settings › Privacy › Policy Guide.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Bootstrap;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Container\ContainerFactory;
use AmeliaStay\Infrastructure\WP\Privacy\PrivacyPolicyGuide;
/**
 * Registers one "Amelia Stay" Policy Guide entry, with the paragraphs of the accepted modules.
 */
final class PrivacyPolicyBootstrap
{
    /**
     * Policy Guide entry name.
     *
     * @var string
     */
    public const POLICY_NAME = 'Amelia Stay';
    /**
     * Core accepts suggested text only in wp-admin, on admin_init or later.
     */
    public static function register_hooks(): void
    {
        \add_action('admin_init', array(self::class, 'add_policy_content'));
    }
    /**
     * Hand the suggested text to core; the module registry is read here, after module registration.
     */
    public static function add_policy_content(): void
    {
        if (!\function_exists('wp_add_privacy_policy_content') && !\function_exists('AmeliaStayVendor\wp_add_privacy_policy_content')) {
            return;
        }
        $guide = PrivacyPolicyGuide::for_modules(ContainerFactory::get_module_registry()->all());
        \wp_add_privacy_policy_content(self::POLICY_NAME, \wp_kses_post($guide->html()));
    }
}
