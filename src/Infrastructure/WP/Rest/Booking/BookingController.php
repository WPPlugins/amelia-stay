<?php

/**
 * Public booking endpoints: initiate, confirm, confirmation.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Rest\Booking;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\WP\Rest\Booking\Request\BookingRequestField;
use AmeliaStay\Infrastructure\WP\Rest\Booking\Request\BookingRequestFields;
use AmeliaStay\Infrastructure\WP\Rest\Booking\Support\PublicGuestIdDocumentInput;
use AmeliaStay\Application\Booking\DTO\BookingCouponFields;
use AmeliaStay\Application\Booking\DTO\BookingLosDiscountFields;
use AmeliaStay\Application\Booking\Command\BookingRequest;
use AmeliaStay\Application\Booking\Command\GuestPriceTerms;
use AmeliaStay\Infrastructure\Payment\PropertyPaymentMethods;
use AmeliaStay\Application\Booking\Command\EnabledPaymentMethods;
use AmeliaStay\Application\Booking\Command\SquareBookingOptions;
use AmeliaStay\Application\Booking\DTO\BookingInitiationRequest;
use AmeliaStay\Application\Booking\DTO\BookingInitiationQuoteOptions;
use AmeliaStay\Application\Booking\DTO\PreviousCheckout;
use AmeliaStay\Application\Booking\Service\PublicBookingConfirmation;
use AmeliaStay\Application\Booking\Service\BookingConfirmationReader;
use AmeliaStay\Infrastructure\WP\Frontend\BookingReturnUrl;
use AmeliaStay\Infrastructure\WP\Frontend\ReturnPageUrl;
use AmeliaStay\Infrastructure\WP\Translations\Emails\EmailLocaleScope;
use AmeliaStay\Application\Booking\Service\BookingInitiationService;
use AmeliaStay\Application\Payment\Service\BankTransferInstructionsService;
use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Application\Booking\DTO\BookingCreationResult;
use AmeliaStay\Application\Booking\DTO\ConfirmAnswer;
use AmeliaStay\Domain\Booking\ValueObject\IdempotencyKey;
use AmeliaStay\Domain\Booking\ValueObject\BookingConfirmationToken;
use AmeliaStay\Domain\Booking\ValueObject\RequestFingerprint;
use AmeliaStay\Domain\Exception\DomainException;
use AmeliaStay\Domain\Booking\ValueObject\BookingSource;
use AmeliaStay\Domain\Guest\Entity\GuestData;
use AmeliaStay\Domain\Guest\Entity\GuestExtras;
use AmeliaStay\Infrastructure\Logger\ChannelLoggerInterface;
use AmeliaStay\Infrastructure\WP\Rest\AbstractController;
use AmeliaStay\Infrastructure\WP\Rest\Guest\Support\GuestContactValidator;
use AmeliaStay\Infrastructure\WP\Rest\RouteDefinition;
use AmeliaStay\Infrastructure\WP\Rest\Middleware\RateLimiter;
use AmeliaStay\Infrastructure\WP\Rest\RequestValidation;
use DateTimeImmutable;
use DateTimeZone;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;
/**
 * Public endpoints under `/public/booking`.
 */
final class BookingController extends AbstractController
{
    /**
     * @var BookingConfirmationReader
     * @readonly
     */
    private BookingConfirmationReader $reader;
    /**
     * @var BookingReturnUrl
     * @readonly
     */
    private BookingReturnUrl $return_urls;
    /**
     * @var BankTransferInstructionsService
     * @readonly
     */
    private BankTransferInstructionsService $bank_transfer;
    /**
     * @var PublicGuestIdDocumentInput|null
     */
    private ?PublicGuestIdDocumentInput $documents = null;
    /**
     * REST base path.
     *
     * @var string
     */
    protected const REST_BASE = 'booking';
    /**
     * Transport identity, single-use Square tokens and the accepted total are not payload identity:
     * the total only guards the first attempt, and forms of earlier versions do not send it.
     */
    private const FINGERPRINT_EXCLUDED = array('idempotency_key', 'square_source_id', 'square_verification_token', 'return_page_url', 'accepted_total_cents');
    /**
     * Booking initiation service.
     *
     * @var BookingInitiationService
     */
    private BookingInitiationService $initiation;
    /**
     * Booking creation service.
     *
     * @var PublicBookingConfirmation
     */
    private PublicBookingConfirmation $confirmation;
    /**
     * Constructor.
     *
     * @param BookingInitiationService        $initiation   Lock creation.
     * @param PublicBookingConfirmation       $confirmation     Atomic booking creation.
     * @param BookingConfirmationReader       $reader       Public confirmation lookup.
     * @param BookingReturnUrl                $return_urls  Gateway destination.
     * @param BankTransferInstructionsService $bank_transfer Instructions for a booking paid by bank transfer.
     * @param RateLimiter|null                $rate_limiter Rate limiter.
     * @param ChannelLoggerInterface|null     $logger       Logger.
     * @param PublicGuestIdDocumentInput|null $documents Public registration.
     */
    public function __construct(BookingInitiationService $initiation, PublicBookingConfirmation $confirmation, BookingConfirmationReader $reader, BookingReturnUrl $return_urls, BankTransferInstructionsService $bank_transfer, ?RateLimiter $rate_limiter = null, ?ChannelLoggerInterface $logger = null, ?PublicGuestIdDocumentInput $documents = null)
    {
        $this->reader = $reader;
        $this->return_urls = $return_urls;
        $this->bank_transfer = $bank_transfer;
        $this->documents = $documents;
        parent::__construct($rate_limiter, $logger);
        $this->initiation = $initiation;
        $this->confirmation = $confirmation;
    }
    /**
     * {@inheritDoc}
     *
     * @param RouteDefinition $routes Route metadata and deferred callbacks.
     */
    public static function register_route_definitions(RouteDefinition $routes): void
    {
        $routes->register_public_route('initiate', array('methods' => WP_REST_Server::CREATABLE, 'callback' => $routes->callback('initiate'), 'args' => self::initiate_args()), \true, 'booking_initiate');
        $routes->register_public_route('confirm', array('methods' => WP_REST_Server::CREATABLE, 'callback' => $routes->callback('confirm'), 'args' => self::confirm_args()), \true, 'booking_confirm');
        $routes->register_public_route('confirmation', array('methods' => WP_REST_Server::READABLE, 'callback' => $routes->callback('confirmation'), 'args' => array('token' => array('type' => 'string', 'required' => \true))), \true, 'booking_confirmation');
    }
    /**
     * POST /public/booking/initiate — validate availability and create a lock.
     *
     * @param WP_REST_Request $request REST request.
     *
     * @return WP_REST_Response JSON response.
     */
    public function initiate(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request) {
            $utc = new DateTimeZone('UTC');
            $check_in = $this->parse_date((string) $request->get_param('check_in'), $utc);
            $check_out = $this->parse_date((string) $request->get_param('check_out'), $utc);
            $inputs = BookingRequestFields::read($request, BookingRequestField::ROUTE_INITIATE, \array_keys(self::initiate_args()));
            return $this->initiation->initiate(new BookingInitiationRequest((int) $request->get_param('property_id'), \AmeliaStay\Infrastructure\WP\Rest\Booking\BookingAccommodationTypeIdResolver::resolve($request), (int) $request->get_param('rate_plan_id'), $check_in, $check_out, (int) $request->get_param('adults'), (int) ($request->get_param('children') ?? 0), new BookingInitiationQuoteOptions($this->optional_currency_param($request), $inputs->coupon_code, $inputs->guest_email, $inputs->extensions), $this->previous_checkout($request)));
        }, 'booking');
    }
    /**
     * POST /public/booking/confirm — create the booking within a transaction.
     *
     * @param WP_REST_Request $request REST request.
     *
     * @return WP_REST_Response JSON response.
     */
    public function confirm(WP_REST_Request $request): WP_REST_Response
    {
        $response = $this->execute_with_error_handling(function () use ($request) {
            global $wpdb;
            $utc = new DateTimeZone('UTC');
            $check_in = $this->parse_date((string) $request->get_param('check_in'), $utc);
            $check_out = $this->parse_date((string) $request->get_param('check_out'), $utc);
            $phone = (string) $request->get_param('phone');
            $guest_data = new GuestData(\sanitize_text_field((string) $request->get_param('first_name')), \sanitize_text_field((string) $request->get_param('last_name')), \sanitize_email((string) $request->get_param('email')), new GuestExtras('' !== $phone ? $phone : null));
            $key = IdempotencyKey::from((string) $request->get_param('idempotency_key'));
            $fingerprint = self::confirm_fingerprint($request);
            $property_id = (int) $request->get_param('property_id');
            $booking_request = new BookingRequest();
            try {
                $inputs = BookingRequestFields::read($request, BookingRequestField::ROUTE_CONFIRM, \array_keys(self::confirm_args()));
                $booking_request->id_document = ($nullsafeVariable1 = $this->documents) ? $nullsafeVariable1->from_request($request, $property_id) : null;
            } catch (DomainException $error) {
                // Registration rules or the modules of the site may have changed since the first attempt.
                $answer = $this->confirmation->existing($key, $fingerprint);
                if (null === $answer) {
                    throw $error;
                }
                return new WP_REST_Response($answer->body, $answer->status);
            }
            $booking_request->property_id = $property_id;
            $booking_request->accommodation_type_id = \AmeliaStay\Infrastructure\WP\Rest\Booking\BookingAccommodationTypeIdResolver::resolve($request);
            $booking_request->rate_plan_id = (int) $request->get_param('rate_plan_id');
            $booking_request->check_in = $check_in;
            $booking_request->check_out = $check_out;
            $booking_request->adults = (int) $request->get_param('adults');
            $booking_request->children = (int) ($request->get_param('children') ?? 0);
            $booking_request->guest_data = $guest_data;
            $booking_request->session_token = \sanitize_text_field((string) $request->get_param('session_token'));
            $booking_request->source = BookingSource::online();
            $booking_request->special_requests = $request->get_param('special_requests') ? \sanitize_textarea_field((string) $request->get_param('special_requests')) : null;
            $currency_param = $this->optional_currency_param($request);
            $booking_request->currency = $currency_param;
            $booking_request->extensions = $inputs->extensions;
            $accepted_total = $request->get_param('accepted_total_cents');
            $booking_request->price_terms = new GuestPriceTerms($inputs->coupon_code, null === $accepted_total ? null : (int) $accepted_total);
            $booking_request->payment_methods = PropertyPaymentMethods::for_property($wpdb, $property_id) ?? new EnabledPaymentMethods();
            $booking_request->payment_method = $this->optional_text_param($request, 'payment_method');
            $booking_request->payment_methods = $this->with_square_token($booking_request->payment_methods, $request);
            $return_input = $request->get_param('return_page_url');
            $return_page_url = ReturnPageUrl::from_input(is_string($return_input) ? $return_input : null);
            $page = $this->return_urls->page_url($return_page_url);
            $answer = $this->confirmation->confirm($booking_request, $key, $fingerprint, fn(BookingCreationResult $result, BookingConfirmationToken $token): ConfirmAnswer => self::answer_of($this->success($this->confirm_response($result, $token, $page))), fn(DomainException $exception, ?BookingConfirmationToken $token): ConfirmAnswer => self::answer_of($this->confirm_error_response($exception, $token, $page)), $return_page_url);
            return new WP_REST_Response($answer->body, $answer->status);
        }, 'booking');
        $response->header('Cache-Control', 'no-store');
        return $response;
    }
    /**
     * Build the first success answer; resends use its stored envelope unchanged.
     *
     * @param BookingCreationResult    $result Created checkout.
     * @param BookingConfirmationToken $token Secret of the first attempt.
     * @param string                   $page Resolved destination.
     * @return array<string,mixed> Booking and payment start data.
     */
    private function confirm_response(BookingCreationResult $result, BookingConfirmationToken $token, string $page): array
    {
        $response = $this->format_booking($result->booking);
        $response['extras'] = (($nullsafeVariable2 = $result->extras) ? $nullsafeVariable2->to_response() : null)['extras'] ?? array();
        $response['payment_method'] = $result->payment_method;
        $response['confirmation_token'] = $token->value();
        $response['return_url'] = $this->return_urls->with_token($page, $token);
        if (null !== $result->payment_hold_expires_at && 'pending' === $result->booking->status->value()) {
            // Until when the unit is kept for this booking while the guest pays.
            $response['payment_hold_expires_at'] = $result->payment_hold_expires_at->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d\TH:i:s\Z');
        }
        if (null !== $result->payment_intent) {
            $response['client_secret'] = $result->payment_intent->client_secret;
            $response['payment_intent_id'] = $result->payment_intent->payment_intent_id;
            if (null !== $result->payment_intent->redirect_url) {
                // The guest pays on this page of the gateway.
                $response['redirect_url'] = $result->payment_intent->redirect_url;
            }
        }
        return $response;
    }
    /**
     * Keep confirmation access on an error only when the booking survived.
     *
     * @param DomainException               $exception Checkout failure.
     * @param BookingConfirmationToken|null $token Kept booking secret.
     * @param string                        $page Resolved destination.
     */
    private function confirm_error_response(DomainException $exception, ?BookingConfirmationToken $token, string $page): WP_REST_Response
    {
        $response = $this->domain_exception_response($exception);
        if (null !== $token) {
            $body = $response->get_data();
            $body['errors'][0]['data']['confirmation_token'] = $token->value();
            $body['errors'][0]['data']['return_url'] = $this->return_urls->with_token($page, $token);
            $response->set_data($body);
        }
        return $response;
    }
    /**
     * Fingerprint every registered argument, including future additions, and what else the form sent.
     *
     * @param WP_REST_Request $request Sanitized request.
     */
    private static function confirm_fingerprint(WP_REST_Request $request): RequestFingerprint
    {
        $fields = array();
        $known = array_keys(self::confirm_args());
        foreach ($known as $name) {
            if (!in_array($name, self::FINGERPRINT_EXCLUDED, \true)) {
                $fields[$name] = $request->get_param($name);
            }
        }
        return RequestFingerprint::of(\array_merge($fields, BookingRequestFields::fingerprint($request, $known)));
    }
    /**
     * Preserve the status and whole JSON envelope from the existing response builders.
     *
     * @param WP_REST_Response $response Built first answer.
     */
    private static function answer_of(WP_REST_Response $response): ConfirmAnswer
    {
        return new ConfirmAnswer($response->get_status(), $response->get_data());
    }
    /**
     * GET /public/booking/confirmation?token=... — fetch confirmation details.
     *
     * @param WP_REST_Request $request REST request.
     *
     * @return WP_REST_Response JSON response.
     */
    public function confirmation(WP_REST_Request $request): WP_REST_Response
    {
        $response = $this->execute_with_error_handling(function () use ($request) {
            $view = EmailLocaleScope::run(fn() => $this->reader->read((string) $request->get_param('token')));
            return null === $view ? $this->error('ameliastay_booking_verification_failed', \__('Booking not found or verification failed.', 'amelia-stay'), 404) : $this->success($view->to_array());
        }, 'booking');
        $response->header('Cache-Control', 'no-store');
        return $response;
    }
    /**
     * Serialize a Booking entity for the public API response.
     *
     * @param Booking $booking Booking entity.
     *
     * @return array<string, mixed>
     */
    private function format_booking(Booking $booking): array
    {
        $items = array();
        foreach ($booking->items as $item) {
            $items[] = array('stay_date' => $item->stay_date->format('Y-m-d'), 'rate_amount_cents' => $item->rate_amount_cents, 'rate_plan_id' => $item->rate_plan_id);
        }
        return array_merge(BookingLosDiscountFields::from_booking($booking), BookingCouponFields::from_booking($booking), array(
            'id' => $booking->id,
            'booking_number' => $booking->booking_number,
            'property_id' => $booking->property_id,
            'accommodation_type_id' => $booking->accommodation_type_id,
            'room_type_id' => $booking->accommodation_type_id,
            'rate_plan_id' => $booking->rate_plan_id,
            'check_in' => $booking->stay->check_in->format('Y-m-d'),
            'check_out' => $booking->stay->check_out->format('Y-m-d'),
            'adults' => $booking->stay->adults,
            'children' => $booking->stay->children,
            'status' => $booking->status->value(),
            'source' => $booking->source->value(),
            'total_amount_cents' => $booking->financials->get_total_amount_cents(),
            'tax_amount_cents' => $booking->financials->get_tax_amount_cents(),
            'fee_amount_cents' => $booking->financials->get_fee_amount_cents(),
            'extras_amount_cents' => $booking->financials->get_extras_amount_cents(),
            'deposit_amount_cents' => $booking->financials->get_deposit_amount_cents(),
            'currency' => $booking->financials->get_currency(),
            'special_requests' => $booking->notes->special_requests(),
            'items' => $items,
            'charge_lines' => \AmeliaStay\Infrastructure\WP\Rest\Booking\BookingChargeLineSnapshotMapper::from_json($booking->snapshots->charge),
            'confirmed_at' => null !== $booking->timestamps->confirmed_at ? $booking->timestamps->confirmed_at->format('Y-m-d\TH:i:s\Z') : null,
            'created_at' => $booking->timestamps->created_at->format('Y-m-d\TH:i:s\Z'),
            // Instructions while the booking waits for a bank transfer; null otherwise (AMST-160).
            'bank_transfer' => ($nullsafeVariable3 = $this->bank_transfer->for_booking($booking)) ? $nullsafeVariable3->to_array() : null,
        ));
    }
    /**
     * Enabled methods with the guest's Square token, when Square is enabled.
     *
     * The token is opaque and single-use; Square rejects anything that is not one.
     *
     * @param EnabledPaymentMethods $methods Enabled methods.
     * @param WP_REST_Request       $request Request.
     */
    private function with_square_token(EnabledPaymentMethods $methods, WP_REST_Request $request): EnabledPaymentMethods
    {
        $square = $methods->get('square');
        if (!$square instanceof SquareBookingOptions) {
            return $methods;
        }
        $online = $methods->all_online();
        $online['square'] = $square->with_token($this->optional_text_param($request, 'square_source_id'), $this->optional_text_param($request, 'square_verification_token'));
        return new EnabledPaymentMethods($online, $methods->bank_transfer);
    }
    /**
     * Optional sanitized text request param.
     *
     * @param WP_REST_Request $request Request.
     * @param string          $key     Parameter key.
     */
    private function optional_text_param(WP_REST_Request $request, string $key): ?string
    {
        if (!$request->has_param($key)) {
            return null;
        }
        $value = \sanitize_text_field((string) $request->get_param($key));
        return '' !== $value ? $value : null;
    }
    /**
     * The session's previous token and the pending booking it abandons, if the request names one.
     *
     * @param WP_REST_Request $request Request.
     */
    private function previous_checkout(WP_REST_Request $request): ?PreviousCheckout
    {
        $token = $this->optional_text_param($request, 'session_token');
        if (null === $token) {
            return null;
        }
        $abandoned = $this->optional_text_param($request, 'abandon_confirmation_token');
        return new PreviousCheckout($token, null === $abandoned ? null : BookingConfirmationToken::from_string($abandoned));
    }
    /**
     * Optional explicit currency request param.
     *
     * @param WP_REST_Request $request Request.
     */
    private function optional_currency_param(WP_REST_Request $request): ?string
    {
        if (!$request->has_param('currency')) {
            return null;
        }
        return RequestValidation::currency_code((string) $request->get_param('currency'));
    }
    /**
     * Parse a date string into DateTimeImmutable safely.
     *
     * @param string       $value Raw date string from the request.
     * @param DateTimeZone $tz    Timezone to use.
     *
     * @return DateTimeImmutable Parsed date (time portion normalized to midnight).
     *
     * @throws \InvalidArgumentException When the date string is invalid.
     */
    private function parse_date(string $value, DateTimeZone $tz): DateTimeImmutable
    {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $value, $tz);
        $errors = DateTimeImmutable::getLastErrors();
        $has_issues = \is_array($errors) && ($errors['warning_count'] > 0 || $errors['error_count'] > 0);
        if (\false === $parsed || $has_issues || $parsed->format('Y-m-d') !== $value) {
            throw new \InvalidArgumentException(\sprintf('Invalid date format: %s. Expected Y-m-d.', \esc_html($value)));
        }
        return $parsed->setTime(0, 0);
    }
    // ------------------------------------------------------------------
    // Argument schemas
    // ------------------------------------------------------------------
    /**
     * Argument schema for the initiate endpoint.
     *
     * @return array<string, mixed>
     */
    private static function initiate_args(): array
    {
        return \array_merge(self::stay_args(), BookingRequestFields::args(BookingRequestField::ROUTE_INITIATE));
    }
    /**
     * Arguments of a stay without the fields of modules.
     *
     * @return array<string, mixed>
     */
    private static function stay_args(): array
    {
        return array('property_id' => self::property_id_param_schema(\true), 'accommodation_type_id' => array('description' => \__('Accommodation type ID.', 'amelia-stay'), 'type' => 'integer', 'minimum' => 1, 'required' => \false, 'sanitize_callback' => 'absint', 'validate_callback' => array(RequestValidation::class, 'optional_positive_int')), 'room_type_id' => array('description' => \__('Deprecated room type ID alias.', 'amelia-stay'), 'type' => 'integer', 'minimum' => 1, 'required' => \false, 'sanitize_callback' => 'absint', 'validate_callback' => array(RequestValidation::class, 'optional_positive_int')), 'rate_plan_id' => array('description' => \__('Rate plan ID.', 'amelia-stay'), 'type' => 'integer', 'minimum' => 1, 'required' => \false, 'sanitize_callback' => 'absint', 'validate_callback' => array(RequestValidation::class, 'optional_positive_int')), 'check_in' => array('description' => \__('Arrival date (Y-m-d).', 'amelia-stay'), 'type' => 'string', 'required' => \true, 'validate_callback' => array(RequestValidation::class, 'date')), 'check_out' => array('description' => \__('Departure date (Y-m-d).', 'amelia-stay'), 'type' => 'string', 'required' => \true, 'validate_callback' => array(RequestValidation::class, 'date')), 'adults' => array('description' => \__('Number of adults.', 'amelia-stay'), 'type' => 'integer', 'minimum' => 1, 'required' => \true, 'sanitize_callback' => 'absint', 'validate_callback' => array(RequestValidation::class, 'positive_int')), 'children' => array('description' => \__('Number of children.', 'amelia-stay'), 'type' => 'integer', 'default' => 0, 'minimum' => 0, 'sanitize_callback' => 'absint'), 'currency' => array('description' => \__('Optional ISO 4217 currency code.', 'amelia-stay'), 'type' => 'string', 'required' => \false, 'maxLength' => 3, 'pattern' => '^[A-Z]{3}$', 'sanitize_callback' => array(RequestValidation::class, 'currency_code'), 'validate_callback' => array(RequestValidation::class, 'optional_iso_4217')), 'session_token' => array('description' => \__('Session token from an earlier initiate; its session hold is replaced by the new one.', 'amelia-stay'), 'type' => 'string', 'required' => \false, 'maxLength' => 64, 'sanitize_callback' => 'sanitize_text_field'), 'abandon_confirmation_token' => array(
            'description' => \__('Confirmation token of the pending booking created with session_token. Its payment hold is released too; without it the payment hold stays.', 'amelia-stay'),
            'type' => 'string',
            'required' => \false,
            // No sanitize_callback: WordPress then checks the type and pattern (rest_parse_request_arg).
            'pattern' => '^[0-9a-f]{64}$',
        ));
    }
    /**
     * Argument schema for the confirm endpoint.
     *
     * @return array<string, mixed>
     */
    private static function confirm_args(): array
    {
        return \array_merge(
            PublicGuestIdDocumentInput::args(),
            // Abandoning a booking is part of a new quote only; confirm consumes a session hold.
            \array_diff_key(self::stay_args(), array('abandon_confirmation_token' => \true)),
            array('return_page_url' => array('type' => 'string', 'required' => \false), 'payment_method' => array('description' => \__('Selected payment method.', 'amelia-stay'), 'type' => 'string', 'required' => \false, 'enum' => self::payment_method_names(), 'sanitize_callback' => 'sanitize_text_field'), 'square_source_id' => array('description' => \__('Square payment token from the Square Web Payments SDK; required for Square.', 'amelia-stay'), 'type' => 'string', 'required' => \false, 'sanitize_callback' => 'sanitize_text_field'), 'square_verification_token' => array('description' => \__('Square buyer verification token, when the Web Payments SDK verified the buyer.', 'amelia-stay'), 'type' => 'string', 'required' => \false, 'sanitize_callback' => 'sanitize_text_field'), 'idempotency_key' => array('description' => \__('Lowercase UUID, one per checkout attempt; send the same value when the request is resent.', 'amelia-stay'), 'type' => 'string', 'format' => 'uuid', 'required' => \true), 'session_token' => array('description' => \__('Session token from initiate.', 'amelia-stay'), 'type' => 'string', 'required' => \true, 'sanitize_callback' => 'sanitize_text_field'), 'first_name' => array('description' => \__('Guest first name.', 'amelia-stay'), 'type' => 'string', 'required' => \true, 'validate_callback' => array(GuestContactValidator::class, 'required_name_arg'), 'sanitize_callback' => 'sanitize_text_field'), 'last_name' => array('description' => \__('Guest last name.', 'amelia-stay'), 'type' => 'string', 'required' => \true, 'validate_callback' => array(GuestContactValidator::class, 'required_name_arg'), 'sanitize_callback' => 'sanitize_text_field'), 'email' => array('description' => \__('Guest email address.', 'amelia-stay'), 'type' => 'string', 'format' => 'email', 'required' => \true, 'validate_callback' => array(GuestContactValidator::class, 'required_email_arg'), 'sanitize_callback' => 'sanitize_email'), 'phone' => array('description' => \__('Guest phone number in international format with the country calling code, e.g. +381611234001.', 'amelia-stay'), 'type' => 'string', 'required' => \true, 'validate_callback' => array(GuestContactValidator::class, 'required_phone_arg'), 'sanitize_callback' => array(GuestContactValidator::class, 'sanitize_phone_arg')), 'special_requests' => array('description' => \__('Guest special requests.', 'amelia-stay'), 'type' => 'string', 'default' => '', 'sanitize_callback' => 'sanitize_textarea_field'), 'currency' => array('description' => \__('ISO 4217 currency code.', 'amelia-stay'), 'type' => 'string', 'required' => \false, 'maxLength' => 3, 'pattern' => '^[A-Z]{3}$', 'sanitize_callback' => array(RequestValidation::class, 'currency_code'), 'validate_callback' => array(RequestValidation::class, 'optional_iso_4217')), 'accepted_total_cents' => array('description' => \__('Total the guest accepted, in minor units; without it, the total quoted with session_token. When the stay now costs something else, nothing is booked and the stay must be quoted again.', 'amelia-stay'), 'type' => 'integer', 'minimum' => 0, 'required' => \false)),
            BookingRequestFields::args(BookingRequestField::ROUTE_CONFIRM)
        );
    }
    /**
     * Persist the existing REST choice order independently of card display order.
     *
     * @return list<string>
     */
    private static function payment_method_names(): array
    {
        $registry = \AmeliaStay\Infrastructure\Container\ContainerFactory::get_container()->get(\AmeliaStay\Application\Payment\Service\PaymentGatewayRegistry::class);
        $order = array('bank_transfer' => 3);
        foreach ($registry->all() as $descriptor) {
            $order[$descriptor->id()] = $descriptor->metadata->request_order;
        }
        asort($order);
        return array_keys($order);
    }
}
