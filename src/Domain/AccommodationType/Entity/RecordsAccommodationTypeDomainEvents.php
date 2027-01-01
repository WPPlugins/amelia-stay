<?php

/**
 * Domain event buffer for accommodation type aggregates.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\AccommodationType\Entity;

defined( 'ABSPATH' ) || exit;

/**
 * Records and drains accommodation type domain events.
 */
trait RecordsAccommodationTypeDomainEvents
{
    /**
     * Buffered domain events.
     *
     * @var list<object>
     */
    private array $domain_events = array();
    /**
     * Record a domain event.
     *
     * @param object $event Domain event.
     */
    private function record_domain_event(object $event): void
    {
        $this->domain_events[] = $event;
    }
    /**
     * Drain recorded domain events.
     *
     * @return list<object>
     */
    public function pull_domain_events(): array
    {
        $events = $this->domain_events;
        $this->domain_events = array();
        return $events;
    }
}
