<?php

/**
 * Body of a request that writes a custom amenity.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest\Amenity;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\AmenityException;
use AmeliaStay\Infrastructure\WP\Support\RequestText;
use WP_REST_Request;
/** The name, the category and the icon of an amenity can be set; the plugin sets everything else. */
final class AmenityRequestBody
{
    /**
     * Read the fields of a custom amenity; the slug, the order and where it applies are not among them.
     *
     * @param WP_REST_Request $request REST request.
     * @return array<string, mixed>
     * @throws AmenityException When the body carries another field.
     */
    public static function read(WP_REST_Request $request): array
    {
        $body = (array) $request->get_json_params();
        foreach (\array_keys($body) as $field) {
            if (!\in_array($field, array('name', 'category_id', 'icon_name'), \true)) {
                throw new AmenityException(
                    /* translators: %s is an unknown request field name. */
                    \sprintf(\esc_html__('Unknown field: %s.', 'amelia-stay'), \esc_html((string) $field)),
                    'ameliastay_amenity_invalid_field',
                    400,
                    array('field' => \esc_html((string) $field))
                );
            }
        }
        return RequestText::sanitize($body, array('name', 'icon_name'));
    }
}
