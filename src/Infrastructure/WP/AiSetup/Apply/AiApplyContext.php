<?php

/**
 * State shared by the operations of one apply run.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\AiSetup\Apply;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Availability\Port\ClockProviderInterface;
use DateTimeZone;
use RuntimeException;
use Throwable;
/**
 * The property the run created. Most apply-plan payloads (units, rate plans, restrictions) carry
 * no `property_id`: they belong to the property created by the run's `create property`.
 *
 * The context is shared by the handlers for the lifetime of the request, so the executor resets
 * it when a run begins; a second run in the same request must not see the first one's property.
 */
final class AiApplyContext
{
    /**
     * @var ClockProviderInterface
     * @readonly
     */
    private ClockProviderInterface $clock;
    /**
     * Nights covered by the initial prices and restrictions.
     */
    public const NIGHTS = 365;
    /**
     * Property created by this run.
     *
     * @var int|null
     */
    private ?int $property_id = null;
    /**
     * The property's IANA timezone.
     *
     * @var string
     */
    private string $timezone = 'UTC';
    /**
     * Constructor.
     *
     * @param ClockProviderInterface $clock Current instant.
     */
    public function __construct(ClockProviderInterface $clock)
    {
        $this->clock = $clock;
    }
    /**
     * Forget the property of the last run; the next `create property` starts the new one.
     */
    public function reset(): void
    {
        $this->property_id = null;
        $this->timezone = 'UTC';
    }
    /**
     * Remember the property a run created; every later operation belongs to it.
     *
     * @param int    $property_id Property id.
     * @param string $timezone    Property timezone.
     */
    public function start(int $property_id, string $timezone): void
    {
        $this->property_id = $property_id;
        $this->timezone = '' !== $timezone ? $timezone : 'UTC';
    }
    /**
     * Property of this run; a payload's own `property_id` must name the same property.
     *
     * @param array<string,mixed> $payload Resolved payload.
     *
     * @throws RuntimeException When no property was created in this run, or the payload names another.
     */
    public function property_id(array $payload = array()): int
    {
        if (null === $this->property_id) {
            throw new RuntimeException(\esc_html__('No property was created in this setup.', 'amelia-stay'));
        }
        if (isset($payload['property_id']) && (int) $payload['property_id'] !== $this->property_id) {
            throw new RuntimeException(\esc_html__('The operation belongs to another property.', 'amelia-stay'));
        }
        return $this->property_id;
    }
    /**
     * Whether a property was created in this run.
     */
    public function has_property(): bool
    {
        return null !== $this->property_id;
    }
    /**
     * The next 365 nights, from the property's today: first and last night (Y-m-d, inclusive).
     *
     * @return array{0:string,1:string}
     */
    public function nights(): array
    {
        try {
            $zone = new DateTimeZone($this->timezone);
        } catch (Throwable $exception) {
            unset($exception);
            $zone = new DateTimeZone('UTC');
        }
        $today = $this->clock->now()->setTimezone($zone)->setTime(0, 0);
        return array($today->format('Y-m-d'), $today->modify('+' . (self::NIGHTS - 1) . ' days')->format('Y-m-d'));
    }
}
