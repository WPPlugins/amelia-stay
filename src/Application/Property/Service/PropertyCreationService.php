<?php

/**
 * Creates a property together with its default booking policy.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Property\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Finance\Service\PropertyDefaultPolicyService;
use AmeliaStay\Domain\Exception\PropertyException;
use AmeliaStay\Domain\Property\Entity\Property;
use AmeliaStay\Domain\Property\Repository\PropertyRepositoryInterface;
use AmeliaStay\Domain\Shared\Port\TransactionManagerInterface;
/**
 * Property and "Free cancellation" default are written in one transaction; a failure leaves neither.
 */
final class PropertyCreationService
{
    /**
     * @var PropertyRepositoryInterface
     * @readonly
     */
    private PropertyRepositoryInterface $properties;
    /**
     * @var PropertyDefaultPolicyService
     * @readonly
     */
    private PropertyDefaultPolicyService $defaults;
    /**
     * @var TransactionManagerInterface
     * @readonly
     */
    private TransactionManagerInterface $transactions;
    /**
     * Constructor.
     *
     * @param PropertyRepositoryInterface  $properties   Property persistence.
     * @param PropertyDefaultPolicyService $defaults     Default booking policy provisioning.
     * @param TransactionManagerInterface  $transactions Transaction boundaries.
     */
    public function __construct(PropertyRepositoryInterface $properties, PropertyDefaultPolicyService $defaults, TransactionManagerInterface $transactions)
    {
        $this->properties = $properties;
        $this->defaults = $defaults;
        $this->transactions = $transactions;
    }
    /**
     * Validate, persist and provision the default booking policy.
     *
     * @param array<string, mixed> $payload Normalized create payload.
     *
     * @throws \Throwable PropertyException on invalid input; persistence errors roll back both writes.
     */
    public function create(array $payload): Property
    {
        $property = Property::create($payload);
        $this->transactions->begin();
        try {
            $this->properties->save($property);
            $this->defaults->ensure_default(self::require_id($property));
            $this->transactions->commit();
        } catch (\Throwable $e) {
            $this->transactions->rollback();
            throw $e;
        }
        return $property;
    }
    /**
     * Id assigned on insert.
     *
     * @param Property $property Saved property.
     *
     * @throws PropertyException When the repository did not assign an id.
     */
    private static function require_id(Property $property): int
    {
        $id = $property->id();
        if (null === $id) {
            throw new PropertyException('Property could not be saved.', 'ameliastay_property_save_failed', 500);
        }
        return $id;
    }
}
