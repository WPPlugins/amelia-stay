<?php

/**
 * Accommodation service-period workflow.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Accommodation\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Accommodation\DTO\ServicePeriodResult;
use AmeliaStay\Domain\Accommodation\Entity\AccommodationServicePeriod;
use AmeliaStay\Domain\Accommodation\Repository\AccommodationRepositoryInterface;
use AmeliaStay\Domain\Accommodation\Repository\AccommodationServicePeriodRepositoryInterface;
use AmeliaStay\Domain\Accommodation\ValueObject\ServicePeriodReason;
use AmeliaStay\Domain\Accommodation\ValueObject\ServiceStatus;
use AmeliaStay\Domain\Exception\AccommodationException;
use AmeliaStay\Domain\Shared\Port\TransactionManagerInterface;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use DateTimeImmutable;
use Throwable;
/**
 * Validates and persists OOO/OOS periods atomically.
 */
final class AccommodationServicePeriodService
{
    /**
     * @var AccommodationServicePeriodRepositoryInterface
     */
    private AccommodationServicePeriodRepositoryInterface $periods;
    /**
     * @var AccommodationRepositoryInterface
     */
    private AccommodationRepositoryInterface $accommodations;
    /**
     * @var TransactionManagerInterface
     */
    private TransactionManagerInterface $transactions;
    /**
     * Constructor.
     *
     * @param AccommodationServicePeriodRepositoryInterface $periods        OOO/OOS persistence.
     * @param AccommodationRepositoryInterface              $accommodations Physical rooms.
     * @param TransactionManagerInterface                   $transactions   Transaction boundary.
     */
    public function __construct(AccommodationServicePeriodRepositoryInterface $periods, AccommodationRepositoryInterface $accommodations, TransactionManagerInterface $transactions)
    {
        $this->periods = $periods;
        $this->accommodations = $accommodations;
        $this->transactions = $transactions;
    }
    /**
     * Create a service period and return affected assigned bookings.
     *
     * @param int                    $property_id     Property scope.
     * @param int                    $accommodation_id Physical room id.
     * @param string                 $status          Operational status.
     * @param string                 $reason          Structured reason.
     * @param string|null            $notes           Optional staff notes.
     * @param DateTimeImmutable      $start           Inclusive start date.
     * @param DateTimeImmutable|null $end             Exclusive end date.
     * @param int                    $actor_user_id    Creating WordPress user.
     */
    public function create(int $property_id, int $accommodation_id, string $status, string $reason, ?string $notes, DateTimeImmutable $start, ?DateTimeImmutable $end, int $actor_user_id): ServicePeriodResult
    {
        $period = AccommodationServicePeriod::create($property_id, $accommodation_id, $this->parse_status($status), $this->parse_reason($reason), $notes, $start, $end, $actor_user_id);
        return $this->persist($period);
    }
    /**
     * Update an existing service period.
     *
     * @param int                    $property_id Property scope.
     * @param int                    $id          Period id.
     * @param string                 $status      Operational status.
     * @param string                 $reason      Structured reason.
     * @param string|null            $notes       Optional staff notes.
     * @param DateTimeImmutable      $start       Inclusive start date.
     * @param DateTimeImmutable|null $end         Exclusive end date.
     * @param int|null               $accommodation_id Optional new physical room.
     * @param string|null            $expected_version Optional previewed entity version.
     *
     * @throws AccommodationException When period is absent or invalid.
     */
    public function update(int $property_id, int $id, string $status, string $reason, ?string $notes, DateTimeImmutable $start, ?DateTimeImmutable $end, ?int $accommodation_id = null, ?string $expected_version = null): ServicePeriodResult
    {
        $period = $this->periods->find_by_id($property_id, $id);
        if (null === $period) {
            throw new AccommodationException(\esc_html(\__('Service period not found.', 'amelia-stay')), 'ameliastay_service_period_not_found', 404);
        }
        $this->assert_version($period, $expected_version);
        $period->revise($this->parse_status($status), $this->parse_reason($reason), $notes, $start, $end);
        if (null !== $accommodation_id) {
            $period->reassign($accommodation_id);
        }
        return $this->persist($period, $expected_version);
    }
    /**
     * Preview a service-period change without persistence.
     *
     * @param int                    $property_id Property scope.
     * @param int                    $id Period identifier.
     * @param int                    $accommodation_id Requested room.
     * @param DateTimeImmutable      $start Inclusive start date.
     * @param DateTimeImmutable|null $end Exclusive end date.
     *
     * @return array<string,mixed>
     * @throws AccommodationException When the target is invalid.
     * @throws \Throwable When a persistence dependency fails.
     */
    public function preview_change(int $property_id, int $id, int $accommodation_id, DateTimeImmutable $start, ?DateTimeImmutable $end): array
    {
        $period = $this->periods->find_by_id($property_id, $id);
        if (null === $period) {
            throw new AccommodationException(\esc_html__('Service period not found.', 'amelia-stay'), 'ameliastay_service_period_not_found', 404);
        }
        $version = $period->updated_at->format('Y-m-d\TH:i:s\Z');
        $period->revise($period->service_status, $period->reason, $period->notes, $start, $end);
        $period->reassign($accommodation_id);
        $this->assert_accommodation_scope($period);
        $this->transactions->begin();
        try {
            $this->periods->lock_accommodation($property_id, $accommodation_id);
            if ($this->periods->has_overlapping_period($period)) {
                throw new AccommodationException(\esc_html__('This accommodation already has an overlapping service period.', 'amelia-stay'), 'ameliastay_service_period_overlap', 409);
            }
            $conflicts = $this->periods->find_booking_conflicts($period);
            $this->transactions->rollback();
        } catch (\Throwable $exception) {
            $this->transactions->rollback();
            throw $exception;
        }
        return array('period' => $period, 'conflicts' => $conflicts, 'version' => $version);
    }
    /**
     * Soft-delete a service period.
     *
     * @param int $property_id Property scope.
     * @param int $id          Period id.
     *
     * @throws AccommodationException When period does not exist.
     */
    public function delete(int $property_id, int $id): void
    {
        if (null === $this->periods->find_by_id($property_id, $id)) {
            throw new AccommodationException(\esc_html(\__('Service period not found.', 'amelia-stay')), 'ameliastay_service_period_not_found', 404);
        }
        $this->periods->soft_delete($property_id, $id);
    }
    /**
     * Persist inside a transaction with room locking and overlap checks.
     *
     * @param AccommodationServicePeriod $period Period to save.
     * @param string|null                $expected_version Optional previewed entity version.
     *
     * @throws AccommodationException When persistence or validation fails.
     */
    private function persist(AccommodationServicePeriod $period, ?string $expected_version = null): ServicePeriodResult
    {
        $this->assert_accommodation_scope($period);
        $this->transactions->begin();
        try {
            $this->periods->lock_accommodation($period->property_id, $period->accommodation_id);
            if (null !== $expected_version && null !== $period->id) {
                $current = $this->periods->find_by_id($period->property_id, $period->id);
                if (null === $current) {
                    throw new AccommodationException(\esc_html__('Service period not found.', 'amelia-stay'), 'ameliastay_service_period_not_found', 404);
                }
                $this->assert_version($current, $expected_version);
            }
            if ($this->periods->has_overlapping_period($period)) {
                throw new AccommodationException(\esc_html(\__('This accommodation already has an overlapping service period.', 'amelia-stay')), 'ameliastay_service_period_overlap', 409);
            }
            $this->periods->save($period);
            $conflicts = $this->periods->find_booking_conflicts($period);
            $this->transactions->commit();
        } catch (AccommodationException $exception) {
            $this->transactions->rollback();
            throw $exception;
        } catch (Throwable $cause) {
            $this->transactions->rollback();
            $exception = AccommodationException::for_service_period_persistence_failure(\esc_html(\__('Could not save service period.', 'amelia-stay')), $cause);
            throw $exception;
        }
        $warnings = ServiceStatus::OutOfService() === $period->service_status ? array(array('code' => 'ameliastay_accommodation_out_of_service', 'message' => \esc_html(\__('The accommodation remains sellable but staff should review it before assignment.', 'amelia-stay')))) : array();
        return new ServicePeriodResult($period, $conflicts, $warnings);
    }
    /**
     * Require a service period to match its previewed version.
     *
     * @param AccommodationServicePeriod $period Current period.
     * @param string|null                $expected_version Previewed updated timestamp.
     *
     * @throws AccommodationException When another request changed the period.
     */
    private function assert_version(AccommodationServicePeriod $period, ?string $expected_version): void
    {
        $current_version = $period->updated_at->format('Y-m-d\TH:i:s\Z');
        if (null !== $expected_version && $expected_version !== $current_version) {
            throw new AccommodationException(\esc_html__('The room status changed after preview. Review the latest calendar state.', 'amelia-stay'), 'ameliastay_calendar_change_stale', 409);
        }
    }
    /**
     * Require the accommodation to belong to the property.
     *
     * @param AccommodationServicePeriod $period Period being validated.
     *
     * @throws AccommodationException When room is outside property scope.
     */
    private function assert_accommodation_scope(AccommodationServicePeriod $period): void
    {
        $accommodation = $this->accommodations->find_by_id(new EntityId($period->accommodation_id));
        $row = null !== $accommodation ? $accommodation->to_array() : array();
        if (null === $accommodation || (int) ($row['property_id'] ?? 0) !== $period->property_id) {
            throw new AccommodationException(\esc_html(\__('Accommodation not found for this property.', 'amelia-stay')), 'ameliastay_accommodation_not_found', 404);
        }
    }
    /**
     * Parse service status.
     *
     * @param string $status Raw status.
     *
     * @throws AccommodationException When status is invalid.
     */
    private function parse_status(string $status): ServiceStatus
    {
        $parsed = ServiceStatus::tryFrom($status);
        if (null === $parsed) {
            throw new AccommodationException(\esc_html(\__('Invalid service status.', 'amelia-stay')), 'ameliastay_service_period_invalid_field', 422, array('field' => 'service_status'));
        }
        return $parsed;
    }
    /**
     * Parse structured service reason.
     *
     * @param string $reason Raw reason.
     *
     * @throws AccommodationException When reason is invalid.
     */
    private function parse_reason(string $reason): ServicePeriodReason
    {
        $parsed = ServicePeriodReason::tryFrom($reason);
        if (null === $parsed) {
            throw new AccommodationException(\esc_html(\__('Invalid service-period reason.', 'amelia-stay')), 'ameliastay_service_period_invalid_field', 422, array('field' => 'reason'));
        }
        return $parsed;
    }
}
