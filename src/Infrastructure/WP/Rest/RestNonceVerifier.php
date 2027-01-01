<?php

/**
 * REST nonce verification helper for admin routes.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Rest;

defined( 'ABSPATH' ) || exit;

use WP_Error;
use WP_REST_Request;
/**
 * Encapsulates nonce extraction and verification logic.
 */
final class RestNonceVerifier
{
    /**
     * Verify REST nonce from request header/body when request context exists.
     *
     * @param WP_REST_Request|null $request REST request.
     *
     * @return true|WP_Error
     */
    public static function verify(?WP_REST_Request $request)
    {
        if (null === $request) {
            return \true;
        }
        $nonce = \sanitize_text_field((string) $request->get_header('X-WP-Nonce'));
        if ('' === $nonce) {
            $nonce_param = $request->get_param('_wpnonce');
            $nonce = \is_string($nonce_param) ? \sanitize_text_field($nonce_param) : '';
        }
        if ('' === $nonce) {
            return new WP_Error('ameliastay_invalid_nonce', \__('Invalid or missing REST nonce.', 'amelia-stay'), array('status' => 403));
        }
        $verified = \function_exists('wp_verify_nonce') ? \wp_verify_nonce($nonce, 'wp_rest') : \false;
        if (\false === $verified) {
            return new WP_Error('ameliastay_invalid_nonce', \__('Invalid or missing REST nonce.', 'amelia-stay'), array('status' => 403));
        }
        return \true;
    }
}
