<?php

/**
 * Resolves accommodation type photo references to WordPress media.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Rest\AccommodationType;

defined( 'ABSPATH' ) || exit;

/**
 * One media lookup for the admin detail payload and the public catalog (AMST-290).
 */
final class AccommodationTypePhotoResolver
{
    /** Image size used for the main URL and its srcset. */
    private const MAIN_SIZE = 'large';
    /**
     * Load attachment posts and their meta in one query each, before many photos are resolved.
     *
     * @param array<int, mixed> $attachment_ids Attachment ids.
     */
    public function prime(array $attachment_ids): void
    {
        $ids = \array_values(\array_unique(\array_filter(\array_map('intval', $attachment_ids), static fn(int $id): bool => $id > 0)));
        if (array() !== $ids) {
            \_prime_post_caches($ids, \false, \true);
        }
    }
    /**
     * Photos in display order with their media URLs; references to deleted media are left out.
     *
     * @param mixed $photos Stored photo references.
     *
     * @return list<array{attachment_id: int, sort_order: int, caption: string|null, url: string, thumbnail_url: string, alt: string, width: int|null, height: int|null, srcset: string}>
     */
    public function resolve($photos): array
    {
        $ordered = self::ordered($photos);
        $this->prime(\array_column($ordered, 'attachment_id'));
        $resolved = array();
        foreach ($ordered as $photo) {
            $attachment_id = $photo['attachment_id'];
            if ($attachment_id < 1 || 'attachment' !== \get_post_type($attachment_id)) {
                continue;
            }
            $resolved[] = $photo + $this->media($attachment_id);
        }
        return $resolved;
    }
    /**
     * Media URLs and dimensions of one attachment.
     *
     * @param int $attachment_id Attachment id.
     *
     * @return array{url: string, thumbnail_url: string, alt: string, width: int|null, height: int|null, srcset: string}
     */
    private function media(int $attachment_id): array
    {
        $main = $this->main_image($attachment_id);
        $thumbnail = \wp_get_attachment_image_url($attachment_id, 'thumbnail');
        $srcset = \wp_get_attachment_image_srcset($attachment_id, self::MAIN_SIZE);
        return array('url' => $main['url'], 'thumbnail_url' => \false === $thumbnail ? $main['url'] : (string) $thumbnail, 'alt' => (string) \get_post_meta($attachment_id, '_wp_attachment_image_alt', \true), 'width' => $main['width'], 'height' => $main['height'], 'srcset' => \is_string($srcset) ? $srcset : '');
    }
    /**
     * Main image with the dimensions WordPress reports for it.
     *
     * For an image smaller than the size WordPress returns the original file and its own
     * dimensions. Only a file without image dimensions (an SVG, for example) has none here.
     *
     * @param int $attachment_id Attachment id.
     *
     * @return array{url: string, width: int|null, height: int|null}
     */
    private function main_image(int $attachment_id): array
    {
        $image = \wp_get_attachment_image_src($attachment_id, self::MAIN_SIZE);
        if (!\is_array($image) || '' === (string) ($image[0] ?? '')) {
            return array('url' => (string) \wp_get_attachment_url($attachment_id), 'width' => null, 'height' => null);
        }
        $width = (int) ($image[1] ?? 0);
        $height = (int) ($image[2] ?? 0);
        return array('url' => (string) $image[0], 'width' => $width > 0 ? $width : null, 'height' => $height > 0 ? $height : null);
    }
    /**
     * Stored references by sort order; equal sort orders keep their stored position.
     *
     * @param mixed $photos Stored photo references.
     *
     * @return list<array{attachment_id: int, sort_order: int, caption: string|null}>
     */
    private static function ordered($photos): array
    {
        $rows = array();
        foreach (\is_array($photos) ? \array_values($photos) : array() as $position => $photo) {
            if (!\is_array($photo)) {
                continue;
            }
            $caption = $photo['caption'] ?? null;
            $rows[] = array('position' => $position, 'photo' => array('attachment_id' => (int) ($photo['attachment_id'] ?? 0), 'sort_order' => (int) ($photo['sort_order'] ?? 0), 'caption' => null === $caption ? null : (string) $caption));
        }
        \usort($rows, static fn(array $a, array $b): int => array($a['photo']['sort_order'], $a['position']) <=> array($b['photo']['sort_order'], $b['position']));
        return \array_column($rows, 'photo');
    }
}
