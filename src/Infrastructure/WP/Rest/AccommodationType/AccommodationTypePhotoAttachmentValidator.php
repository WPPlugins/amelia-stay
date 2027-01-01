<?php

/**
 * Validates accommodation type photo attachment references.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Rest\AccommodationType;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\AccommodationTypeException;
/**
 * Ensures media payload attachment ids point to WordPress attachments.
 */
final class AccommodationTypePhotoAttachmentValidator
{
    /**
     * Ensure photo attachment ids reference existing attachments.
     *
     * @param mixed $photos Photos payload or null.
     *
     * @throws AccommodationTypeException When an attachment is missing.
     */
    public static function assert_exist($photos): void
    {
        if (null === $photos || !\is_array($photos)) {
            return;
        }
        foreach ($photos as $row) {
            self::assert_row_attachment_exists($row);
        }
    }
    /**
     * Validate one photo row.
     *
     * @param mixed $row Photo row.
     *
     * @throws AccommodationTypeException When an attachment is missing.
     */
    private static function assert_row_attachment_exists($row): void
    {
        if (!\is_array($row)) {
            return;
        }
        $attachment_id = isset($row['attachment_id']) ? (int) $row['attachment_id'] : 0;
        if ($attachment_id < 1) {
            return;
        }
        if ('attachment' !== \get_post_type($attachment_id)) {
            throw new AccommodationTypeException(\esc_html__('Invalid media attachment reference.', 'amelia-stay'), 'ameliastay_accommodation_type_invalid_field', 422, array('field' => 'photos', 'message' => \sprintf(
                /* translators: %s: WordPress attachment post ID. */
                \esc_html__('Attachment %s was not found.', 'amelia-stay'),
                \esc_html((string) \absint($attachment_id))
            )));
        }
    }
}
