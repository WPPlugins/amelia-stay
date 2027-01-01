<?php

/**
 * Property scope and filters for Transactions requests.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest\Finance;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\PaymentException;
use AmeliaStay\Domain\Payment\ReadModel\TransactionCriteria;
use AmeliaStay\Domain\Property\Repository\PropertyRepositoryInterface;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use AmeliaStay\Infrastructure\WP\Rest\AbstractController;
use InvalidArgumentException;
use WP_REST_Request;
/**
 * Reads the property's timezone and currency and turns request parameters into criteria.
 */
final class TransactionScope
{
    /**
     * @var PropertyRepositoryInterface
     */
    private PropertyRepositoryInterface $properties;
    /**
     * Constructor.
     *
     * @param PropertyRepositoryInterface $properties Properties.
     */
    public function __construct(PropertyRepositoryInterface $properties)
    {
        $this->properties = $properties;
    }
    /**
     * Filter arguments shared by list and summary.
     *
     * @return array<string,array<string,mixed>>
     */
    public static function list_args(): array
    {
        $list = static fn(array $values): array => array('type' => 'array', 'default' => array(), 'items' => array('type' => 'string', 'enum' => $values));
        $date = array('type' => 'string', 'default' => '', 'pattern' => '^(\d{4}-\d{2}-\d{2})?$');
        return array('property_id' => AbstractController::property_id_param_schema(\true), 'search' => array('type' => 'string', 'default' => '', 'maxLength' => 200, 'sanitize_callback' => 'sanitize_text_field'), 'date_from' => $date, 'date_to' => $date, 'types' => $list(TransactionCriteria::TYPES), 'methods' => $list(TransactionCriteria::METHODS), 'statuses' => $list(TransactionCriteria::STATUSES), 'order_by' => array('type' => 'string', 'default' => 'transaction_date', 'enum' => array('transaction_date', 'amount')), 'order' => array('type' => 'string', 'default' => 'desc', 'enum' => array('asc', 'desc')));
    }
    /**
     * Filter of the list and summary only: payments of the last 30 days that could not be
     * verified, the page notice's link.
     *
     * @return array<string,array<string,mixed>>
     */
    public static function unverified_arg(): array
    {
        return array('unverified' => array('type' => 'boolean', 'default' => \false));
    }
    /**
     * Criteria for the request's property and filters.
     *
     * @param WP_REST_Request $request Request.
     *
     * @throws PaymentException When the property is missing or a filter is invalid.
     */
    public function criteria(WP_REST_Request $request): TransactionCriteria
    {
        $property_id = (int) $request->get_param('property_id');
        try {
            return new TransactionCriteria($property_id, (string) $this->property_value($property_id, 'timezone'), array('date_from' => (string) ($request->get_param('date_from') ?? ''), 'date_to' => (string) ($request->get_param('date_to') ?? ''), 'types' => self::strings($request->get_param('types')), 'methods' => self::strings($request->get_param('methods')), 'statuses' => self::strings($request->get_param('statuses')), 'search' => (string) ($request->get_param('search') ?? ''), 'order_by' => (string) ($request->get_param('order_by') ?? 'transaction_date'), 'order' => (string) ($request->get_param('order') ?? 'desc'), 'unverified' => \true === $request->get_param('unverified')));
        } catch (InvalidArgumentException $exception) {
            throw new PaymentException(\esc_html__('Check the selected dates and filters.', 'amelia-stay'), 'ameliastay_transaction_filter_invalid', 422);
        }
    }
    /**
     * Property base currency.
     *
     * @param int $property_id Property id.
     *
     * @throws PaymentException When the property does not exist.
     */
    public function currency(int $property_id): string
    {
        return \strtoupper((string) $this->property_value($property_id, 'base_currency'));
    }
    /**
     * One value from the property's API representation.
     *
     * @param int    $property_id Property id.
     * @param string $key         Field.
     *
     * @throws PaymentException When the property does not exist.
     * @return mixed
     */
    private function property_value(int $property_id, string $key)
    {
        $property = $property_id > 0 ? $this->properties->find_by_id(new EntityId($property_id)) : null;
        if (null === $property) {
            throw new PaymentException(\esc_html__('Property not found.', 'amelia-stay'), 'ameliastay_property_not_found', 404);
        }
        return $property->to_api_array()[$key] ?? null;
    }
    /**
     * String list from an array parameter.
     *
     * @param mixed $value Parameter value.
     * @return string[]
     */
    private static function strings($value): array
    {
        return \is_array($value) ? \array_values(\array_map('strval', $value)) : array();
    }
}
