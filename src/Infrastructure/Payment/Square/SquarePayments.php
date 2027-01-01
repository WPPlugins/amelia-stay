<?php

/**
 * Reads Square payments of a connected seller.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Payment\Square;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Payment\Service\SquareAmountPolicy;
use AmeliaStay\Domain\Exception\PaymentException;
use AmeliaStay\Infrastructure\Payment\Square\Connect\SquareConnection;
use DateTimeImmutable;
use DateTimeZone;
/**
 * One payment by ID, and the payments of a booking for a charge attempt stored without its
 * Square payment ID (find()).
 *
 * ListPayments has no reference ID filter and the payment object carries no idempotency key,
 * so the location, the creation window and the total narrow the list, and the booking ID (the
 * payment's reference_id), amount and currency are matched here. Every page is read; a page
 * Square does not answer fails the whole search, so an empty result always means Square has
 * no such payment.
 *
 * @see https://developer.squareup.com/reference/square/payments-api/list-payments
 */
final class SquarePayments
{
    /**
     * @var SquareClient
     */
    private \AmeliaStay\Infrastructure\Payment\Square\SquareClient $client;
    /**
     * @var SquareConnection
     */
    private SquareConnection $connection;
    /**
     * Square's limit on reference IDs.
     */
    private const REFERENCE_LENGTH = 40;
    /**
     * Characters of the site hash in a reference.
     */
    private const SITE_LENGTH = 12;
    /**
     * Start of the window before the stored attempt: the charge is sent seconds after the row
     * is written, but clocks differ.
     */
    private const BEFORE = '-10 minutes';
    /**
     * End of the window after the stored attempt (a retried charge and its void included).
     */
    private const AFTER = '+1 hour';
    /**
     * Most ListPayments pages read for one booking; more means the window is not complete.
     */
    private const PAGES = 20;
    /**
     * Constructor.
     *
     * @param SquareClient     $client     Square API client.
     * @param SquareConnection $connection Seller connection.
     */
    public function __construct(\AmeliaStay\Infrastructure\Payment\Square\SquareClient $client, SquareConnection $connection)
    {
        $this->client = $client;
        $this->connection = $connection;
    }
    /**
     * The reference_id a booking's payments carry: `amst-{site}-{booking ID}`.
     *
     * Booking IDs are only unique on one site, and several sites can charge the same Square
     * location, so the site is part of the reference: a search for a lost charge never matches
     * another site's payment for a booking with the same ID and amount.
     *
     * @param string $booking_id Booking ID.
     */
    public static function reference(string $booking_id): string
    {
        $site = \substr(\hash('sha256', (string) \home_url()), 0, self::SITE_LENGTH);
        return \substr('amst-' . $site . '-' . $booking_id, 0, self::REFERENCE_LENGTH);
    }
    /**
     * One Square payment.
     *
     * @param string $payment_id Payment ID.
     * @return array<string, mixed>
     *
     * @throws PaymentException When Square cannot be reached.
     */
    public function payment(string $payment_id): array
    {
        $response = $this->client->call($this->connection, 'GET', 'v2/payments/' . \rawurlencode($payment_id));
        $payment = $response['body']['payment'] ?? null;
        if (200 !== $response['status'] || !\is_array($payment)) {
            throw new PaymentException(\esc_html(\AmeliaStay\Infrastructure\Payment\Square\SquareClient::error_detail($response)), 'ameliastay_square_retrieve_payment_failed', 502);
        }
        return $payment;
    }
    /**
     * State the cleanup task acts on for a payment (SquarePaymentState::reconciled()).
     *
     * @param string $payment_id Square payment ID.
     * @return array{payment_id: string, status: string, amount: int|null, currency: string|null, charge_id: string|null}
     *
     * @throws PaymentException When Square cannot be reached.
     */
    public function reconciled(string $payment_id): array
    {
        return \AmeliaStay\Infrastructure\Payment\Square\SquarePaymentState::reconciled($this->payment($payment_id));
    }
    /**
     * Payments of a booking made around a stored attempt, at the connection's location.
     *
     * @param string            $booking_id   Booking ID.
     * @param int               $amount_cents Attempted amount.
     * @param string            $currency     Attempted currency.
     * @param DateTimeImmutable $attempted_at When the attempt was stored.
     * @return list<array{payment_id: string, status: string, amount: int|null, currency: string|null, charge_id: string|null}>
     *         SquarePaymentState::reconciled() of each match.
     *
     * @throws PaymentException When Square cannot be reached, returns too many pages, or the location is not set.
     */
    public function find(string $booking_id, int $amount_cents, string $currency, DateTimeImmutable $attempted_at): array
    {
        if (null === $this->connection->location_id) {
            throw new PaymentException(\esc_html__('Square is not set up for this property.', 'amelia-stay'), 'ameliastay_square_no_config', 422);
        }
        $query = self::query($this->connection->location_id, SquareAmountPolicy::for_currency($currency)->to_gateway($amount_cents), $attempted_at);
        $matches = array();
        for ($page = 0; $page < self::PAGES; $page++) {
            $body = $this->page($query);
            $matches = \array_merge($matches, self::matches($body['payments'] ?? array(), self::reference($booking_id), $amount_cents, \strtolower($currency)));
            $cursor = $body['cursor'] ?? null;
            if (!\is_string($cursor) || '' === $cursor) {
                return $matches;
            }
            $query['cursor'] = $cursor;
        }
        throw new PaymentException(\esc_html__('Square returned too many payments to search.', 'amelia-stay'), 'ameliastay_square_retrieve_payment_failed', 502);
    }
    /**
     * ListPayments query for one location, total and window.
     *
     * @param string            $location_id  Location.
     * @param int               $amount_cents Total, in Square's unit (smallest denomination).
     * @param DateTimeImmutable $attempted_at Attempt time.
     * @return array<string, string|int>
     */
    private static function query(string $location_id, int $amount_cents, DateTimeImmutable $attempted_at): array
    {
        $at = $attempted_at->setTimezone(new DateTimeZone('UTC'));
        return array('begin_time' => $at->modify(self::BEFORE)->format('Y-m-d\TH:i:s\Z'), 'end_time' => $at->modify(self::AFTER)->format('Y-m-d\TH:i:s\Z'), 'location_id' => $location_id, 'total' => $amount_cents, 'sort_order' => 'ASC', 'limit' => 100);
    }
    /**
     * One ListPayments page.
     *
     * @param array<string, string|int> $query Query.
     * @return array<string, mixed>
     *
     * @throws PaymentException When Square does not answer the page.
     */
    private function page(array $query): array
    {
        $response = $this->client->call($this->connection, 'GET', 'v2/payments?' . \http_build_query($query, '', '&', \PHP_QUERY_RFC3986));
        if (200 !== $response['status'] || !\is_array($response['body'])) {
            throw new PaymentException(\esc_html(\AmeliaStay\Infrastructure\Payment\Square\SquareClient::error_detail($response)), 'ameliastay_square_retrieve_payment_failed', 502);
        }
        return $response['body'];
    }
    /**
     * Payments of the booking among a page.
     *
     * @param mixed  $payments     Page payments.
     * @param string $reference    Booking reference.
     * @param int    $amount_cents Amount in plugin hundredths.
     * @param string $currency     Lowercase currency.
     * @return list<array{payment_id: string, status: string, amount: int|null, currency: string|null, charge_id: string|null}>
     */
    private static function matches($payments, string $reference, int $amount_cents, string $currency): array
    {
        $matches = array();
        foreach (\is_array($payments) ? $payments : array() as $payment) {
            if (!\is_array($payment) || !\is_string($payment['id'] ?? null) || ($payment['reference_id'] ?? null) !== $reference) {
                continue;
            }
            $state = \AmeliaStay\Infrastructure\Payment\Square\SquarePaymentState::reconciled($payment);
            if (null !== $state['amount'] && $currency === $state['currency'] && SquareAmountPolicy::for_currency($currency)->same_charge($amount_cents, $state['amount'])) {
                $matches[] = $state;
            }
        }
        return $matches;
    }
}
