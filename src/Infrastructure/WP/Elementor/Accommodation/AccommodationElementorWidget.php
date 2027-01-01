<?php

/**
 * Elementor widget for the Amelia Stay single accommodation page.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Elementor\Accommodation;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\WP\Bootstrap\BookingElementorBootstrap;
use AmeliaStay\Infrastructure\WP\Elementor\Booking\BookingElementorRenderer;
use AmeliaStay\Infrastructure\WP\Translations\Block\BookingBlockLabels;
use Elementor\Controls_Manager;
use Elementor\Plugin;
use Elementor\Utils;
use Elementor\Widget_Base;
/**
 * Exposes `ameliastay_accommodation` in Elementor while keeping DI lazy.
 */
final class AccommodationElementorWidget extends Widget_Base
{
    /**
     * Elementor widget slug.
     */
    public function get_name(): string
    {
        return \AmeliaStay\Infrastructure\WP\Elementor\Accommodation\AccommodationElementorRenderer::NAME;
    }
    /**
     * Localized widget title shown in the Elementor panel.
     */
    public function get_title(): string
    {
        return BookingBlockLabels::all()['accommodationBlockTitle'];
    }
    /**
     * Elementor panel icon class.
     */
    public function get_icon(): string
    {
        return BookingElementorRenderer::ICON;
    }
    /**
     * Elementor widget categories.
     *
     * @return list<string>
     */
    public function get_categories(): array
    {
        return array(BookingElementorRenderer::CATEGORY);
    }
    /**
     * Localized Elementor widget search keywords.
     *
     * @return list<string>
     */
    public function get_keywords(): array
    {
        return BookingBlockLabels::keywords();
    }
    /**
     * Frontend and editor preview stylesheet dependencies.
     *
     * @return list<string>
     */
    public function get_style_depends(): array
    {
        return BookingElementorBootstrap::style_depends();
    }
    /**
     * Disable Elementor static element caching because availability and pricing are dynamic.
     */
    protected function is_dynamic_content(): bool
    {
        return \true;
    }
    /**
     * Match Elementor's optimized markup experiment like core dynamic widgets.
     */
    public function has_widget_inner_wrapper(): bool
    {
        if (\class_exists(Plugin::class) && null !== Plugin::$instance && null !== Plugin::$instance->experiments) {
            return !Plugin::$instance->experiments->is_feature_active('e_optimized_markup');
        }
        return \false;
    }
    /**
     * Register hidden persisted target attributes and the TypeScript-driven controls mount.
     */
    protected function register_controls(): void
    {
        $labels = BookingBlockLabels::all();
        $this->start_controls_section('section_accommodation_target', array('label' => $labels['accommodationSettingsPanelTitle'], 'tab' => Controls_Manager::TAB_CONTENT));
        $this->add_control('property_id', array('type' => Controls_Manager::HIDDEN, 'default' => '0'));
        $this->add_control('accommodation_type_id', array('type' => Controls_Manager::HIDDEN, 'default' => '0'));
        $this->add_control('rate_plan_id', array('type' => Controls_Manager::HIDDEN, 'default' => '0'));
        $this->add_control('accommodation_target_controls', array('type' => Controls_Manager::RAW_HTML, 'raw' => '<div class="amst-elementor-booking-controls" data-amst-elementor-accommodation-controls></div>'));
        $this->end_controls_section();
    }
    /**
     * Render the accommodation page on the frontend and inside the Elementor editor preview.
     */
    protected function render(): void
    {
        $settings = $this->get_settings_for_display();
        $html = BookingElementorBootstrap::render_accommodation(\is_array($settings) ? $settings : array());
        if ('' !== $html) {
            Utils::print_unescaped_internal_string($html);
        }
    }
    /**
     * Persist the canonical `[ameliastay_accommodation]` shortcode into `post_content` on Elementor save.
     */
    public function render_plain_content(): void
    {
        $settings = $this->get_settings_for_display();
        Utils::print_unescaped_internal_string(\AmeliaStay\Infrastructure\WP\Elementor\Accommodation\AccommodationElementorRenderer::plain_shortcode(\is_array($settings) ? $settings : array()));
    }
    /**
     * Force server-rendered preview updates in the Elementor editor.
     */
    protected function content_template(): void
    {
    }
}
