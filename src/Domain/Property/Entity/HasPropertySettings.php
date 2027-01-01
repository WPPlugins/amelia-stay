<?php

/**
 * Property settings behavior.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Property\Entity;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Property\Service\PropertyPayloadNormalizer;
/**
 * Keeps settings merging and operational setting access together on the aggregate.
 */
trait HasPropertySettings
{
    /**
     * Decoded settings map.
     *
     * @var array<string, mixed>
     */
    private array $settings;
    /**
     * Merge normalized settings into current settings map.
     *
     * @param array<string, mixed> $settings Normalized settings.
     *
     * @return void
     */
    public function merge_settings(array $settings): void
    {
        $normalized = PropertyPayloadNormalizer::normalize_settings_array($settings);
        $this->settings = \array_merge($this->settings, $normalized);
    }
    /**
     * Whether confirmation should assign a free room of the booked type.
     */
    public function auto_assigns_room_on_confirmation(): bool
    {
        return \true === ($this->settings[self::SETTING_AUTO_ASSIGN_ROOM_ON_CONFIRMATION] ?? \false);
    }
    /** Whether reception should ask for a document. */
    public function collects_guest_id_documents(): bool
    {
        return \true === ($this->settings[self::SETTING_COLLECT_GUEST_ID_DOCUMENTS] ?? \false);
    }
    /** Keep the configured mode dormant while registration is disabled. */
    public function guest_id_document_booking_form(): string
    {
        $mode = $this->settings[self::SETTING_GUEST_ID_DOCUMENT_BOOKING_FORM] ?? 'off';
        return $this->collects_guest_id_documents() && in_array($mode, array('optional', 'required'), \true) ? $mode : 'off';
    }
}
