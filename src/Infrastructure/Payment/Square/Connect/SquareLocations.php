<?php

/**
 * Square locations a property can take payments for.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Payment\Square\Connect;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\PaymentException;
use AmeliaStay\Infrastructure\Payment\Square\SquareClient;
/**
 * Lists a seller's locations that are active and can process cards.
 *
 * Every Square payment belongs to a location, and a location charges in one currency.
 */
class SquareLocations
{
    /**
     * @var SquareClient
     */
    private SquareClient $client;
    /**
     * Constructor.
     *
     * @param SquareClient $client Square API client.
     */
    public function __construct(SquareClient $client)
    {
        $this->client = $client;
    }
    /**
     * Locations payments can be taken for, in Square's order (the main location first).
     *
     * @param SquareConnection $connection Seller connection.
     * @return list<array{id: string, name: string, currency: string}> Currency is lowercase.
     *
     * @throws PaymentException When Square cannot be reached or refuses.
     */
    public function usable(\AmeliaStay\Infrastructure\Payment\Square\Connect\SquareConnection $connection): array
    {
        $response = $this->client->call($connection, 'GET', 'v2/locations');
        if (200 !== $response['status']) {
            throw new PaymentException(\esc_html(SquareClient::error_detail($response)), 'ameliastay_square_locations_failed', 502);
        }
        $locations = array();
        foreach ((array) ($response['body']['locations'] ?? array()) as $location) {
            $usable = self::usable_location($location);
            if (null !== $usable) {
                $locations[] = $usable;
            }
        }
        return $locations;
    }
    /**
     * One location from Square, when it can take card payments.
     *
     * @param mixed $location Location object from Square.
     * @return array{id: string, name: string, currency: string}|null
     */
    public static function usable_location($location): ?array
    {
        if (!\is_array($location) || 'ACTIVE' !== ($location['status'] ?? null)) {
            return null;
        }
        $capabilities = (array) ($location['capabilities'] ?? array());
        $id = $location['id'] ?? null;
        $currency = $location['currency'] ?? null;
        if (!\in_array('CREDIT_CARD_PROCESSING', $capabilities, \true) || !\is_string($id) || '' === $id || !\is_string($currency) || 3 !== \strlen($currency)) {
            return null;
        }
        return array('id' => $id, 'name' => \is_string($location['name'] ?? null) ? $location['name'] : $id, 'currency' => \strtolower($currency));
    }
    /**
     * The location among those given, by ID.
     *
     * @param list<array{id: string, name: string, currency: string}> $locations Usable locations.
     * @param string                                                  $id        Location ID.
     * @return array{id: string, name: string, currency: string}|null
     */
    public static function find(array $locations, string $id): ?array
    {
        foreach ($locations as $location) {
            if ($location['id'] === $id) {
                return $location;
            }
        }
        return null;
    }
}
