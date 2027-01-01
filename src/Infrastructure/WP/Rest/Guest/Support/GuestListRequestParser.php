<?php

/**
 * Parses guest list REST query into domain criteria (PHPMD split from controller).
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Rest\Guest\Support;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Guest\Repository\GuestSearchCriteria;
use AmeliaStay\Domain\Guest\Repository\GuestSearchFilters;
use WP_REST_Request;
/**
 * Guest collection list query normalization.
 */
final class GuestListRequestParser
{
    /**
     * Build search criteria and normalize pagination from a list request.
     *
     * @param WP_REST_Request $request Request.
     */
    public static function criteria_from_request(WP_REST_Request $request): GuestSearchCriteria
    {
        $property_id_raw = $request->get_param('property_id');
        $property_id = self::optional_positive_int($property_id_raw);
        $page = (int) $request->get_param('page');
        $per_page = (int) $request->get_param('per_page');
        list($page, $per_page) = self::normalize_pagination($page, $per_page);
        $search = $request->get_param('search');
        $search = \is_string($search) && '' !== $search ? $search : null;
        $residence = self::optional_string_param($request, 'residence_country_code');
        $nationality = self::optional_string_param($request, 'nationality_code');
        $order_by = self::optional_string_param($request, 'order_by') ?? 'created_at';
        $order_dir = self::optional_string_param($request, 'order') ?? 'desc';
        return new GuestSearchCriteria($property_id, $search, new GuestSearchFilters($residence, $nationality, self::optional_bool_param($request, 'is_repeat'), self::optional_string_param($request, 'check_in_from'), self::optional_string_param($request, 'check_in_to'), self::optional_string_param($request, 'check_out_from'), self::optional_string_param($request, 'check_out_to')), $page, $per_page, $order_by, $order_dir);
    }
    /**
     * Clamp page and per_page to supported bounds.
     *
     * @param int $page     Requested page.
     * @param int $per_page Requested page size.
     *
     * @return array{0: int, 1: int}
     */
    public static function normalize_pagination(int $page, int $per_page): array
    {
        if ($page < 1) {
            $page = 1;
        }
        if ($per_page < 1) {
            $per_page = 20;
        }
        if ($per_page > 100) {
            $per_page = 100;
        }
        return array($page, $per_page);
    }
    /**
     * Optional string query parameter.
     *
     * @param WP_REST_Request $request Request.
     * @param string          $key     Parameter key.
     */
    private static function optional_string_param(WP_REST_Request $request, string $key): ?string
    {
        $value = $request->get_param($key);
        return \is_string($value) && '' !== $value ? $value : null;
    }
    /**
     * Optional bool query parameter.
     *
     * @param WP_REST_Request $request Request.
     * @param string          $key     Parameter key.
     */
    private static function optional_bool_param(WP_REST_Request $request, string $key): ?bool
    {
        $value = $request->get_param($key);
        if (null === $value || '' === $value) {
            return null;
        }
        return \filter_var($value, \FILTER_VALIDATE_BOOLEAN, \FILTER_NULL_ON_FAILURE);
    }
    /**
     * Optional positive int parameter from a mixed scalar.
     *
     * @param mixed $value Raw request value.
     */
    private static function optional_positive_int($value): ?int
    {
        if (null === $value || '' === $value) {
            return null;
        }
        $parsed = (int) $value;
        return $parsed > 0 ? $parsed : null;
    }
}
