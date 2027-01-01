<?php

/**
 * Bank transfer settings of a property.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest\Payment;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Payment\ValueObject\BankTransferSettings;
use AmeliaStay\Domain\Property\Entity\Property;
use AmeliaStay\Domain\Property\Repository\PropertyRepositoryInterface;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use AmeliaStay\Infrastructure\Persistence\Booking\WpdbBookingNumberGenerator;
use AmeliaStay\Infrastructure\WP\Rest\AbstractController;
use AmeliaStay\Infrastructure\WP\Rest\FieldErrorEnvelope;
use AmeliaStay\Infrastructure\WP\Rest\RouteDefinition;
use DateTimeImmutable;
use DateTimeZone;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;
/**
 * Handles (AMST-160):
 *  GET|PUT /admin/payment/properties/{id}/bank-transfer-settings — account details, deadline rule, instructions.
 *
 * The only writer of the `bank_transfer_*` keys in the property settings map.
 */
final class BankTransferSettingsController extends AbstractController
{
    /**
     * @var PropertyRepositoryInterface
     * @readonly
     */
    private PropertyRepositoryInterface $properties;
    /**
     * @var BankTransferSettingsValidator
     * @readonly
     */
    private \AmeliaStay\Infrastructure\WP\Rest\Payment\BankTransferSettingsValidator $validator;
    /**
     * REST base path.
     *
     * @var string
     */
    protected const REST_BASE = 'payment';
    /**
     * Constructor.
     *
     * @param PropertyRepositoryInterface   $properties Property storage.
     * @param BankTransferSettingsValidator $validator  Field rules.
     */
    public function __construct(PropertyRepositoryInterface $properties, \AmeliaStay\Infrastructure\WP\Rest\Payment\BankTransferSettingsValidator $validator)
    {
        $this->properties = $properties;
        $this->validator = $validator;
        parent::__construct();
    }
    /**
     * {@inheritDoc}
     *
     * @param RouteDefinition $routes Route metadata and deferred callbacks.
     */
    public static function register_route_definitions(RouteDefinition $routes): void
    {
        $routes->register_admin_routes('properties/(?P<property_id>[0-9]+)/bank-transfer-settings', array(array('methods' => WP_REST_Server::READABLE, 'callback' => $routes->callback('get_settings')), array('methods' => WP_REST_Server::EDITABLE, 'callback' => $routes->callback('save_settings'))));
    }
    /**
     * GET /admin/payment/properties/{id}/bank-transfer-settings.
     *
     * @param WP_REST_Request $request REST request.
     */
    public function get_settings(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request) {
            $property = $this->properties->find_by_id(new EntityId((int) $request->get_param('property_id')));
            if (null === $property) {
                return $this->property_not_found();
            }
            return self::body($property, BankTransferSettings::from_settings($property->to_array()['settings']));
        }, 'payment');
    }
    /**
     * PUT /admin/payment/properties/{id}/bank-transfer-settings — omitted fields keep their value.
     *
     * @param WP_REST_Request $request REST request.
     */
    public function save_settings(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request) {
            $property = $this->properties->find_by_id(new EntityId((int) $request->get_param('property_id')));
            if (null === $property) {
                return $this->property_not_found();
            }
            $current = BankTransferSettings::from_settings($property->to_array()['settings']);
            $input = array();
            foreach (\array_keys($current->to_fields()) as $field) {
                $input[$field] = $request->get_param($field);
            }
            $result = $this->validator->validate($current, $input);
            if (array() !== $result['errors']) {
                return $this->invalid_fields_response($result['errors']);
            }
            $property->merge_settings($result['settings']->to_settings());
            $this->properties->save($property);
            return self::body($property, $result['settings']);
        }, 'payment');
    }
    /**
     * Response body shared by GET and PUT.
     *
     * The payment reference is always the booking number; the example shows its real format.
     *
     * @param Property             $property Property the settings belong to.
     * @param BankTransferSettings $settings Settings to return.
     *
     * @return array<string, bool|int|string>
     */
    private static function body(Property $property, BankTransferSettings $settings): array
    {
        $today = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        return \array_merge($settings->to_fields(), array('payment_reference' => 'booking_number', 'payment_reference_example' => WpdbBookingNumberGenerator::format((int) $property->id(), $today, 1)));
    }
    /**
     * 404 for a missing or deleted property.
     */
    private function property_not_found(): WP_REST_Response
    {
        return $this->error('ameliastay_property_not_found', \__('Property not found.', 'amelia-stay'), 404);
    }
    /**
     * 422 envelope shared by every settings form endpoint.
     *
     * @param list<array{field: string, message: string}> $errors Collected field errors (non-empty).
     */
    private function invalid_fields_response(array $errors): WP_REST_Response
    {
        list($first, $rest) = FieldErrorEnvelope::split($errors);
        return $this->error(FieldErrorEnvelope::CODE, \__('Some settings are invalid.', 'amelia-stay'), 422, $rest, $first);
    }
}
